<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Format;
use App\Helpers\Jalali;

/**
 * تخته وضعیت زنده — the live operations board.
 *
 * Every number here is read from real operational tables; nothing is
 * simulated. The chain is:
 *
 *   staff panel (/staff/work)  →  appointments.status = IN_PROGRESS
 *                              →  resource_allocations (chair actually taken)
 *                              →  appointment_status_history (when it started)
 *                              →  attendance (who is actually in the salon)
 *
 * A resource is BUSY *only* when an appointment sitting on it is IN_PROGRESS.
 * The moment a specialist presses «پایان کار» the appointment becomes
 * COMPLETED, its allocation is closed and the same query flips the tile to
 * آزاد — which is exactly the event the salon owner asked to be alerted about.
 *
 * All datetimes are produced with PHP's clock (Asia/Tehran per config) and
 * passed explicitly into SQL, so the board never mixes PHP time with the
 * database server's NOW().
 */
final class LiveBoardService
{
    public const STATE_FREE    = 'FREE';
    public const STATE_BUSY    = 'BUSY';
    public const STATE_OFFLINE = 'OFFLINE';

    public const STAFF_WORKING        = 'WORKING';
    public const STAFF_IDLE           = 'IDLE';
    public const STAFF_NOT_CHECKED_IN = 'NOT_CHECKED_IN';
    public const STAFF_ON_LEAVE       = 'ON_LEAVE';
    public const STAFF_OFF_SHIFT      = 'OFF_SHIFT';

    public const RESOURCE_TYPES = [
        'CHAIR'  => 'صندلی',
        'ROOM'   => 'اتاق',
        'DEVICE' => 'دستگاه',
        'OTHER'  => 'سایر',
    ];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /** Alert thresholds — settings, never literals scattered in the code. */
    public static function thresholds(): array
    {
        return [
            'poll_seconds'      => max(5, (int)SettingsService::get('ops_live_poll_seconds', 15)),
            'overrun_minutes'   => max(1, (int)SettingsService::get('ops_overrun_minutes', 10)),
            'idle_minutes'      => max(1, (int)SettingsService::get('ops_idle_minutes', 20)),
            'waiting_minutes'   => max(1, (int)SettingsService::get('ops_waiting_minutes', 15)),
            'no_checkin_minutes' => max(1, (int)SettingsService::get('ops_no_checkin_minutes', 15)),
            'notify_chair_free' => (int)SettingsService::get('ops_notify_chair_free', 1) === 1,
        ];
    }

    /* ================================================================== */
    /* Snapshot                                                            */
    /* ================================================================== */

    /**
     * The whole board in one call. Safe to run every few seconds.
     *
     * @param int|null $branchId null = every branch (SUPER_ADMIN / ADMIN)
     */
    public function snapshot(?int $branchId = null, bool $detectTransitions = true): array
    {
        $now   = time();
        $today = date('Y-m-d', $now);
        $rules = self::thresholds();

        $appointments = $this->relevantAppointments($branchId, $today);
        $resources    = $this->resourceTiles($branchId, $appointments, $now);
        $transitions  = $detectTransitions ? $this->syncResourceStates($resources, $now, $rules) : [];
        $staff        = $this->staffTiles($branchId, $appointments, $today, $now);
        $waiting      = $this->waitingCustomers($appointments, $now);

        $alerts = $this->buildAlerts($resources, $staff, $waiting, $transitions, $rules, $now);

        return [
            'generated_at'    => date('Y-m-d H:i:s', $now),
            'generated_at_fa' => Format::digits(date('H:i:s', $now)),
            'date_fa'         => Format::digits(Jalali::format($today, 'l j F Y')),
            'branch_id'       => $branchId,
            'poll_seconds'    => $rules['poll_seconds'],
            'resources'       => $resources,
            'staff'           => $staff,
            'waiting'         => $waiting,
            'alerts'          => $alerts,
            'kpis'            => $this->kpis($resources, $staff, $branchId, $today),
        ];
    }

    /* ================================================================== */
    /* Building blocks                                                     */
    /* ================================================================== */

    /**
     * Today's appointments + anything still IN_PROGRESS from an earlier date
     * (a session that ran past midnight must not disappear from the board).
     */
    private function relevantAppointments(?int $branchId, string $today): array
    {
        $where  = "(a.appointment_date = :d OR a.status = 'IN_PROGRESS')";
        $params = ['d' => $today];
        if ($branchId !== null) {
            $where .= ' AND a.branch_id = :b';
            $params['b'] = $branchId;
        }

        $rows = $this->db->select(
            "SELECT a.id, a.code, a.branch_id, a.staff_id, a.customer_id, a.resource_id,
                    a.appointment_date, a.start_time, a.end_time, a.starts_at, a.ends_at,
                    a.duration_minutes, a.status, a.completed_at, a.total_price,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color AS staff_color,
                    r.name AS resource_name, r.type AS resource_type,
                    (SELECT GROUP_CONCAT(sv.name SEPARATOR '، ')
                       FROM appointment_items ai JOIN services sv ON sv.id = ai.service_id
                      WHERE ai.appointment_id = a.id) AS services,
                    (SELECT MAX(h.created_at) FROM appointment_status_history h
                      WHERE h.appointment_id = a.id AND h.to_status = 'IN_PROGRESS') AS started_at,
                    (SELECT MAX(h2.created_at) FROM appointment_status_history h2
                      WHERE h2.appointment_id = a.id AND h2.to_status = 'CHECKED_IN') AS checked_in_at,
                    (SELECT MIN(ra.starts_at) FROM resource_allocations ra
                      WHERE ra.appointment_id = a.id) AS alloc_start
               FROM appointments a
               JOIN customers c ON c.id = a.customer_id
               JOIN staff s     ON s.id = a.staff_id
               LEFT JOIN resources r ON r.id = a.resource_id
              WHERE {$where} AND a.status <> 'CANCELLED'
              ORDER BY a.start_time",
            $params
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int)$row['id']] = $row;
        }
        return $out;
    }

    /** One tile per chair / room / device. */
    private function resourceTiles(?int $branchId, array $appointments, int $now): array
    {
        $where  = 'b.deleted_at IS NULL';
        $params = [];
        if ($branchId !== null) {
            $where .= ' AND r.branch_id = :b';
            $params['b'] = $branchId;
        }

        $rows = $this->db->select(
            "SELECT r.id, r.branch_id, r.name, r.type, r.capacity, r.status, b.name AS branch_name
               FROM resources r JOIN branches b ON b.id = r.branch_id
              WHERE {$where}
              ORDER BY b.name, FIELD(r.type,'CHAIR','ROOM','DEVICE','OTHER'), r.name",
            $params
        );

        // Which appointment currently occupies which resource.
        $busyBy = [];
        foreach ($appointments as $a) {
            if ($a['status'] === 'IN_PROGRESS' && $a['resource_id'] !== null) {
                $busyBy[(int)$a['resource_id']] = $a;
            }
        }

        $states = $this->storedStates(array_map(static fn ($r) => (int)$r['id'], $rows));

        $tiles = [];
        foreach ($rows as $row) {
            $id      = (int)$row['id'];
            $current = $busyBy[$id] ?? null;
            $stored  = $states[$id] ?? null;

            if ($row['status'] !== 'ACTIVE') {
                $state = self::STATE_OFFLINE;
            } elseif ($current !== null) {
                $state = self::STATE_BUSY;
            } else {
                $state = self::STATE_FREE;
            }

            $tile = [
                'id'          => $id,
                'branch_id'   => (int)$row['branch_id'],
                'branch_name' => (string)$row['branch_name'],
                'name'        => (string)$row['name'],
                'type'        => (string)$row['type'],
                'type_label'  => self::RESOURCE_TYPES[$row['type']] ?? (string)$row['type'],
                'capacity'    => (int)$row['capacity'],
                'raw_status'  => (string)$row['status'],
                'state'       => $state,
                'state_label' => self::stateLabel($state, (string)$row['status']),
                'appointment' => null,
                'free_since'  => null,
                'free_minutes' => null,
            ];

            if ($state === self::STATE_BUSY && $current !== null) {
                $startedAt = $this->actualStart($current);
                $elapsed   = max(0, (int)floor(($now - $startedAt) / 60));
                $expected  = $startedAt + max(1, (int)$current['duration_minutes']) * 60;
                $overrun   = max(0, (int)floor(($now - $expected) / 60));

                $tile['appointment'] = [
                    'id'            => (int)$current['id'],
                    'code'          => (string)$current['code'],
                    'staff_id'      => (int)$current['staff_id'],
                    'staff_name'    => (string)$current['staff_name'],
                    'staff_color'   => (string)($current['staff_color'] ?: '#C9A227'),
                    'customer_id'   => (int)$current['customer_id'],
                    'customer_name' => (string)$current['customer_name'],
                    'services'      => (string)($current['services'] ?? ''),
                    'started_at'    => date('H:i', $startedAt),
                    'expected_end'  => date('H:i', $expected),
                    'elapsed_minutes' => $elapsed,
                    'duration_minutes' => (int)$current['duration_minutes'],
                    'overrun_minutes'  => $overrun,
                    'is_overrun'       => $overrun > 0,
                ];
            } elseif ($state === self::STATE_FREE && $stored !== null && !empty($stored['last_freed_at'])) {
                $freed = strtotime((string)$stored['last_freed_at']);
                $tile['free_since']   = date('H:i', $freed);
                $tile['free_minutes'] = max(0, (int)floor(($now - $freed) / 60));
            }

            $tiles[] = $tile;
        }
        return $tiles;
    }

    /**
     * Real start of an in-progress appointment: the allocation row the staff
     * panel writes with the application clock, then the status-history row
     * (database clock — see dbTime()), then the booked time.
     */
    private function actualStart(array $appointment): int
    {
        foreach (['alloc_start', 'starts_at'] as $key) {
            if (!empty($appointment[$key])) {
                $ts = strtotime((string)$appointment[$key]);
                if ($ts !== false && $key === 'alloc_start') {
                    return $ts;
                }
            }
        }
        $fromHistory = self::dbTime($appointment['started_at'] ?? null);
        if ($fromHistory !== null) {
            return $fromHistory;
        }
        $booked = !empty($appointment['starts_at']) ? strtotime((string)$appointment['starts_at']) : false;
        return $booked === false ? time() : $booked;
    }

    /**
     * Some columns (appointment_status_history.created_at) are filled by the
     * database's own CURRENT_TIMESTAMP, which on shared hosting is often UTC
     * while the application runs in Asia/Tehran. Measure the difference once
     * per request and translate those values into application time, so the
     * board never reports a session that "started" hours ago.
     */
    public static function dbClockOffset(): int
    {
        static $offset = null;
        if ($offset === null) {
            try {
                $now    = (string)Database::instance()->scalar('SELECT NOW()');
                $parsed = strtotime($now);
                $offset = $parsed === false ? 0 : time() - $parsed;
            } catch (\Throwable) {
                $offset = 0;
            }
            if (abs($offset) < 60) {
                $offset = 0; // same clock, only query latency
            }
        }
        return $offset;
    }

    public static function dbTime(mixed $value): ?int
    {
        if (empty($value)) {
            return null;
        }
        $ts = strtotime((string)$value);
        return $ts === false ? null : $ts + self::dbClockOffset();
    }

    /** One row per staff member who is (or should be) in the salon today. */
    private function staffTiles(?int $branchId, array $appointments, string $today, int $now): array
    {
        $weekday = AppointmentService::weekdayIndex($today);

        $where  = "s.deleted_at IS NULL AND s.status <> 'INACTIVE'";
        // PDO runs with ATTR_EMULATE_PREPARES = false: every placeholder must
        // be unique, hence :d1..:d4 / :w1..:w2 for the same two values.
        $params = ['d1' => $today, 'd2' => $today, 'd3' => $today, 'd4' => $today, 'w1' => $weekday, 'w2' => $weekday];
        if ($branchId !== null) {
            $where .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }

        $rows = $this->db->select(
            "SELECT s.id, s.first_name, s.last_name, s.job_title, s.color, s.branch_id, s.status AS staff_status,
                    b.name AS branch_name,
                    (SELECT sh.start_time FROM staff_shifts sh
                      WHERE sh.staff_id = s.id AND sh.shift_date = :d1 AND sh.status = 'SCHEDULED'
                      ORDER BY sh.start_time LIMIT 1) AS shift_start,
                    (SELECT sh2.end_time FROM staff_shifts sh2
                      WHERE sh2.staff_id = s.id AND sh2.shift_date = :d2 AND sh2.status = 'SCHEDULED'
                      ORDER BY sh2.start_time LIMIT 1) AS shift_end,
                    (SELECT ws.start_time FROM staff_weekly_shifts ws
                      WHERE ws.staff_id = s.id AND ws.weekday = :w1 AND ws.is_active = 1 LIMIT 1) AS weekly_start,
                    (SELECT ws2.end_time FROM staff_weekly_shifts ws2
                      WHERE ws2.staff_id = s.id AND ws2.weekday = :w2 AND ws2.is_active = 1 LIMIT 1) AS weekly_end,
                    att.check_in, att.check_out, att.status AS attendance_status, att.late_minutes,
                    (SELECT lv.type FROM leaves lv
                      WHERE lv.staff_id = s.id AND lv.status = 'APPROVED'
                        AND :d3 BETWEEN lv.start_date AND lv.end_date LIMIT 1) AS leave_type
               FROM staff s
               LEFT JOIN branches b   ON b.id = s.branch_id
               LEFT JOIN attendance att ON att.staff_id = s.id AND att.work_date = :d4
              WHERE {$where}
              ORDER BY s.first_name, s.last_name",
            $params
        );

        // Group today's appointments per staff member.
        $byStaff = [];
        foreach ($appointments as $a) {
            $byStaff[(int)$a['staff_id']][] = $a;
        }

        $tiles = [];
        foreach ($rows as $row) {
            $id    = (int)$row['id'];
            $mine  = $byStaff[$id] ?? [];
            $start = $row['shift_start'] ?: $row['weekly_start'];
            $end   = $row['shift_end'] ?: $row['weekly_end'];

            $shiftStartTs = $start ? strtotime($today . ' ' . $start) : null;
            $shiftEndTs   = $end ? strtotime($today . ' ' . $end) : null;
            $onShiftNow   = $shiftStartTs !== null && $shiftEndTs !== null
                && $now >= $shiftStartTs && $now <= $shiftEndTs;

            $inProgress = null;
            $nextUp     = null;
            $lastDone   = null;
            $doneCount  = 0;
            foreach ($mine as $a) {
                if ($a['status'] === 'IN_PROGRESS') {
                    $inProgress = $a;
                }
                if ($a['status'] === 'COMPLETED') {
                    $doneCount++;
                    $ts = !empty($a['completed_at']) ? strtotime((string)$a['completed_at']) : null;
                    if ($ts !== null && ($lastDone === null || $ts > $lastDone)) {
                        $lastDone = $ts;
                    }
                }
                if (in_array($a['status'], ['PENDING', 'CONFIRMED', 'CHECKED_IN'], true)
                    && (string)$a['appointment_date'] === $today) {
                    $startTs = strtotime($today . ' ' . $a['start_time']);
                    if ($nextUp === null || $startTs < strtotime($today . ' ' . $nextUp['start_time'])) {
                        $nextUp = $a;
                    }
                }
            }

            $checkIn  = !empty($row['check_in']) ? strtotime((string)$row['check_in']) : null;
            $checkOut = !empty($row['check_out']) ? strtotime((string)$row['check_out']) : null;

            if (!empty($row['leave_type'])) {
                $state = self::STAFF_ON_LEAVE;
            } elseif ($inProgress !== null) {
                $state = self::STAFF_WORKING;
            } elseif ($shiftStartTs === null || $checkOut !== null || !$onShiftNow) {
                $state = self::STAFF_OFF_SHIFT;
            } elseif ($checkIn === null) {
                $state = self::STAFF_NOT_CHECKED_IN;
            } else {
                $state = self::STAFF_IDLE;
            }

            $idleSince = null;
            if ($state === self::STAFF_IDLE) {
                $idleSince = max((int)$checkIn, (int)($lastDone ?? 0), (int)$shiftStartTs);
            }

            $tile = [
                'id'          => $id,
                'name'        => trim($row['first_name'] . ' ' . $row['last_name']),
                'job_title'   => (string)($row['job_title'] ?? ''),
                'color'       => (string)($row['color'] ?: '#C9A227'),
                'branch_id'   => $row['branch_id'] !== null ? (int)$row['branch_id'] : null,
                'branch_name' => (string)($row['branch_name'] ?? ''),
                'state'       => $state,
                'state_label' => self::staffStateLabel($state),
                'leave_type'  => $row['leave_type'] !== null ? self::leaveLabel((string)$row['leave_type']) : null,
                'shift'       => $start && $end ? substr((string)$start, 0, 5) . ' — ' . substr((string)$end, 0, 5) : null,
                'shift_start' => $start ? substr((string)$start, 0, 5) : null,
                'shift_end'   => $end ? substr((string)$end, 0, 5) : null,
                'on_shift'    => $onShiftNow,
                'check_in'    => $checkIn !== null ? date('H:i', $checkIn) : null,
                'check_out'   => $checkOut !== null ? date('H:i', $checkOut) : null,
                'late_minutes' => (int)($row['late_minutes'] ?? 0),
                'done_today'  => $doneCount,
                'total_today' => count($mine),
                'idle_minutes' => $idleSince !== null && $idleSince > 0 ? max(0, (int)floor(($now - $idleSince) / 60)) : null,
                'idle_since'   => $idleSince !== null && $idleSince > 0 ? date('H:i', $idleSince) : null,
                'current'      => null,
                'next'         => null,
                'no_checkin_minutes' => null,
            ];

            if ($inProgress !== null) {
                $startedAt = $this->actualStart($inProgress);
                $expected  = $startedAt + max(1, (int)$inProgress['duration_minutes']) * 60;
                $tile['current'] = [
                    'id'              => (int)$inProgress['id'],
                    'customer_name'   => (string)$inProgress['customer_name'],
                    'services'        => (string)($inProgress['services'] ?? ''),
                    'resource_name'   => (string)($inProgress['resource_name'] ?? ''),
                    'started_at'      => date('H:i', $startedAt),
                    'elapsed_minutes' => max(0, (int)floor(($now - $startedAt) / 60)),
                    'overrun_minutes' => max(0, (int)floor(($now - $expected) / 60)),
                ];
            }
            if ($nextUp !== null) {
                $tile['next'] = [
                    'id'            => (int)$nextUp['id'],
                    'time'          => substr((string)$nextUp['start_time'], 0, 5),
                    'customer_name' => (string)$nextUp['customer_name'],
                    'services'      => (string)($nextUp['services'] ?? ''),
                    'status'        => (string)$nextUp['status'],
                    'minutes_away'  => (int)floor((strtotime($today . ' ' . $nextUp['start_time']) - $now) / 60),
                ];
            }
            if ($state === self::STAFF_NOT_CHECKED_IN && $shiftStartTs !== null) {
                $tile['no_checkin_minutes'] = max(0, (int)floor(($now - $shiftStartTs) / 60));
            }

            $tiles[] = $tile;
        }
        return $tiles;
    }

    /** Customers physically waiting (CHECKED_IN but nobody started them). */
    private function waitingCustomers(array $appointments, int $now): array
    {
        $out = [];
        foreach ($appointments as $a) {
            if ($a['status'] !== 'CHECKED_IN') {
                continue;
            }
            $since = self::dbTime($a['checked_in_at'] ?? null) ?? strtotime((string)$a['starts_at']);
            $out[] = [
                'id'            => (int)$a['id'],
                'customer_name' => (string)$a['customer_name'],
                'staff_name'    => (string)$a['staff_name'],
                'services'      => (string)($a['services'] ?? ''),
                'since'         => date('H:i', $since),
                'waiting_minutes' => max(0, (int)floor(($now - $since) / 60)),
            ];
        }
        usort($out, static fn ($x, $y) => $y['waiting_minutes'] <=> $x['waiting_minutes']);
        return $out;
    }

    /* ================================================================== */
    /* Transition detection (busy → free) + notification                   */
    /* ================================================================== */

    /** @param array<int, array> $resourceIds */
    private function storedStates(array $resourceIds): array
    {
        if ($resourceIds === []) {
            return [];
        }
        $ids = implode(',', array_map('intval', $resourceIds));
        try {
            $rows = $this->db->select(
                "SELECT resource_id, state, appointment_id, staff_id, changed_at, last_freed_at, freed_notified_at
                   FROM ops_resource_state WHERE resource_id IN ({$ids})"
            );
        } catch (\Throwable) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['resource_id']] = $r;
        }
        return $out;
    }

    /**
     * Persist the state of every tile and return the BUSY → FREE transitions
     * that happened since the previous poll.
     *
     * The UPDATE is conditional on the stored state still being BUSY, so two
     * simultaneous polls can never both "win" the transition — exactly one
     * gets rowCount() === 1 and exactly one notification is created.
     */
    private function syncResourceStates(array $tiles, int $now, array $rules): array
    {
        $stamp       = date('Y-m-d H:i:s', $now);
        $stored      = $this->storedStates(array_map(static fn ($t) => (int)$t['id'], $tiles));
        $transitions = [];

        foreach ($tiles as $tile) {
            $id    = (int)$tile['id'];
            $state = (string)$tile['state'];
            $appId = $tile['appointment']['id'] ?? null;
            $stfId = $tile['appointment']['staff_id'] ?? null;
            $row   = $stored[$id] ?? null;

            try {
                if ($row === null) {
                    $this->db->execute(
                        'INSERT INTO ops_resource_state (resource_id, state, appointment_id, staff_id, changed_at)
                         VALUES (:r, :s, :a, :st, :c)
                         ON DUPLICATE KEY UPDATE state = VALUES(state)',
                        ['r' => $id, 's' => $state, 'a' => $appId, 'st' => $stfId, 'c' => $stamp]
                    );
                    continue;
                }
                if ((string)$row['state'] === $state && (int)($row['appointment_id'] ?? 0) === (int)($appId ?? 0)) {
                    continue;
                }

                if ((string)$row['state'] === self::STATE_BUSY && $state === self::STATE_FREE) {
                    $affected = $this->db->execute(
                        "UPDATE ops_resource_state
                            SET state = 'FREE', appointment_id = NULL, changed_at = :c1, last_freed_at = :c2
                          WHERE resource_id = :r AND state = 'BUSY'",
                        ['c1' => $stamp, 'c2' => $stamp, 'r' => $id]
                    );
                    if ($affected === 1) {
                        $transitions[] = [
                            'resource_id'   => $id,
                            'resource_name' => (string)$tile['name'],
                            'type_label'    => (string)$tile['type_label'],
                            'branch_name'   => (string)$tile['branch_name'],
                            'staff_id'      => $row['staff_id'] !== null ? (int)$row['staff_id'] : null,
                            'freed_at'      => $stamp,
                        ];
                    }
                    continue;
                }

                $this->db->execute(
                    'UPDATE ops_resource_state SET state = :s, appointment_id = :a, staff_id = :st, changed_at = :c
                      WHERE resource_id = :r',
                    ['s' => $state, 'a' => $appId, 'st' => $stfId, 'c' => $stamp, 'r' => $id]
                );
            } catch (\Throwable) {
                // A missing module table must never break the board.
                return [];
            }
        }

        if ($transitions !== [] && $rules['notify_chair_free']) {
            $this->notifyFreed($transitions, $stamp);
        }
        return $transitions;
    }

    /** One in-app notification per transition — never one per poll. */
    private function notifyFreed(array $transitions, string $stamp): void
    {
        foreach ($transitions as $t) {
            try {
                $claimed = $this->db->execute(
                    'UPDATE ops_resource_state SET freed_notified_at = :n
                      WHERE resource_id = :r AND (freed_notified_at IS NULL OR freed_notified_at < last_freed_at)',
                    ['n' => $stamp, 'r' => (int)$t['resource_id']]
                );
                if ($claimed !== 1) {
                    continue; // another poll already sent it
                }

                $staffName = '';
                if ($t['staff_id'] !== null) {
                    $staffName = (string)$this->db->scalar(
                        "SELECT CONCAT(first_name, ' ', last_name) FROM staff WHERE id = :s",
                        ['s' => (int)$t['staff_id']]
                    );
                }

                $title = $t['type_label'] . ' «' . $t['resource_name'] . '» آزاد شد';
                $body  = 'کار روی ' . $t['type_label'] . ' «' . $t['resource_name'] . '»'
                    . ($t['branch_name'] !== '' ? ' در ' . $t['branch_name'] : '')
                    . ' در ساعت ' . Format::digits(date('H:i', strtotime($stamp))) . ' به پایان رسید'
                    . ($staffName !== '' ? ' و ' . $staffName . ' آماده پذیرش مشتری بعدی است.' : '.');

                NotificationService::notifyByPermission(
                    'appointments.view',
                    $title,
                    $body,
                    'SUCCESS',
                    '/admin/live'
                );
            } catch (\Throwable) {
                // notification failure must not break the board
            }
        }
    }

    /* ================================================================== */
    /* Alerts + KPIs                                                       */
    /* ================================================================== */

    private function buildAlerts(array $resources, array $staff, array $waiting, array $transitions, array $rules, int $now): array
    {
        $alerts    = [];
        $staffById = [];
        foreach ($staff as $s) {
            $staffById[(int)$s['id']] = $s;
        }

        /* 1. a chair just became free while its specialist is still on shift */
        foreach ($resources as $r) {
            if ($r['state'] !== self::STATE_FREE || $r['free_minutes'] === null) {
                continue;
            }
            if ($r['free_minutes'] > 60) {
                continue; // no longer "just"
            }
            $alerts[] = [
                'key'      => 'chair_freed:' . $r['id'],
                'type'     => 'CHAIR_FREED',
                'severity' => 2,
                'icon'     => '🪑',
                'title'    => $r['type_label'] . ' «' . $r['name'] . '» آزاد شد',
                'detail'   => 'از ساعت ' . Format::digits((string)$r['free_since']) . ' آزاد است ('
                    . Format::digits((string)$r['free_minutes']) . ' دقیقه).',
                'minutes'  => (int)$r['free_minutes'],
                'link'     => '/admin/appointments/create',
            ];
        }

        /* 2. a session running past its expected end */
        foreach ($resources as $r) {
            if ($r['state'] !== self::STATE_BUSY || $r['appointment'] === null) {
                continue;
            }
            $over = (int)$r['appointment']['overrun_minutes'];
            if ($over < $rules['overrun_minutes']) {
                continue;
            }
            $alerts[] = [
                'key'      => 'overrun:' . $r['appointment']['id'],
                'type'     => 'OVERRUN',
                'severity' => 1,
                'icon'     => '⏱',
                'title'    => $r['appointment']['staff_name'] . ' — ' . Format::digits((string)$over) . ' دقیقه بیش از زمان پیش‌بینی',
                'detail'   => $r['type_label'] . ' «' . $r['name'] . '» · مشتری ' . $r['appointment']['customer_name']
                    . ' · شروع ' . Format::digits((string)$r['appointment']['started_at']),
                'minutes'  => $over,
                'link'     => '/admin/appointments/' . $r['appointment']['id'],
            ];
        }

        /* 3. on shift but never checked in */
        foreach ($staff as $s) {
            if ($s['state'] !== self::STAFF_NOT_CHECKED_IN || $s['no_checkin_minutes'] === null) {
                continue;
            }
            if ($s['no_checkin_minutes'] < $rules['no_checkin_minutes']) {
                continue;
            }
            $alerts[] = [
                'key'      => 'no_checkin:' . $s['id'],
                'type'     => 'NO_CHECKIN',
                'severity' => 1,
                'icon'     => '🚫',
                'title'    => $s['name'] . ' هنوز ورود نزده است',
                'detail'   => 'شیفت از ' . Format::digits((string)$s['shift_start']) . ' شروع شده — '
                    . Format::digits((string)$s['no_checkin_minutes']) . ' دقیقه تأخیر.',
                'minutes'  => (int)$s['no_checkin_minutes'],
                'link'     => '/admin/attendance',
            ];
        }

        /* 4. a customer checked in and nobody started the service */
        foreach ($waiting as $w) {
            if ($w['waiting_minutes'] < $rules['waiting_minutes']) {
                continue;
            }
            $alerts[] = [
                'key'      => 'waiting:' . $w['id'],
                'type'     => 'WAITING',
                'severity' => 0,
                'icon'     => '🙍',
                'title'    => $w['customer_name'] . ' ' . Format::digits((string)$w['waiting_minutes']) . ' دقیقه منتظر است',
                'detail'   => 'حاضر شده از ساعت ' . Format::digits((string)$w['since'])
                    . ' · متخصص ' . $w['staff_name'] . ' هنوز کار را شروع نکرده است.',
                'minutes'  => (int)$w['waiting_minutes'],
                'link'     => '/admin/appointments/' . $w['id'],
            ];
        }

        /* 5. specialist idle on shift for too long */
        foreach ($staff as $s) {
            if ($s['state'] !== self::STAFF_IDLE || $s['idle_minutes'] === null) {
                continue;
            }
            if ($s['idle_minutes'] < $rules['idle_minutes']) {
                continue;
            }
            $next = $s['next'] !== null
                ? 'نوبت بعدی ساعت ' . Format::digits((string)$s['next']['time'])
                : 'تا پایان شیفت نوبتی ندارد';
            $alerts[] = [
                'key'      => 'idle:' . $s['id'],
                'type'     => 'STAFF_IDLE',
                'severity' => 2,
                'icon'     => '💤',
                'title'    => $s['name'] . ' ' . Format::digits((string)$s['idle_minutes']) . ' دقیقه بیکار است',
                'detail'   => 'از ساعت ' . Format::digits((string)$s['idle_since']) . ' · ' . $next,
                'minutes'  => (int)$s['idle_minutes'],
                'link'     => '/admin/staff/' . $s['id'],
            ];
        }

        // Most urgent first: severity, then how long the condition has lasted.
        usort($alerts, static function ($a, $b) {
            return [$a['severity'], -$a['minutes']] <=> [$b['severity'], -$b['minutes']];
        });
        return $alerts;
    }

    private function kpis(array $resources, array $staff, ?int $branchId, string $today): array
    {
        $free = $busy = $offline = 0;
        $overrun = 0;
        foreach ($resources as $r) {
            match ($r['state']) {
                self::STATE_BUSY    => $busy++,
                self::STATE_OFFLINE => $offline++,
                default             => $free++,
            };
            if ($r['state'] === self::STATE_BUSY && !empty($r['appointment']['is_overrun'])) {
                $overrun++;
            }
        }

        $working = $idle = $absent = 0;
        foreach ($staff as $s) {
            match ($s['state']) {
                self::STAFF_WORKING        => $working++,
                self::STAFF_IDLE           => $idle++,
                self::STAFF_NOT_CHECKED_IN => $absent++,
                default                    => null,
            };
        }

        return [
            'chairs_free'    => $free,
            'chairs_busy'    => $busy,
            'chairs_offline' => $offline,
            'chairs_total'   => count($resources),
            'staff_working'  => $working,
            'staff_idle'     => $idle,
            'staff_absent'   => $absent,
            'overrun_count'  => $overrun,
            'occupancy'      => $this->occupancyPercent($branchId, $today),
        ];
    }

    /**
     * Today's occupancy = minutes actually booked on resources ÷ minutes the
     * resources are available today (resource_availability when defined,
     * otherwise the branch's own opening hours).
     */
    public function occupancyPercent(?int $branchId, string $today): float
    {
        $weekday = AppointmentService::weekdayIndex($today);

        $where  = "b.deleted_at IS NULL AND r.status = 'ACTIVE'";
        $params = ['w' => $weekday];
        if ($branchId !== null) {
            $where .= ' AND r.branch_id = :b';
            $params['b'] = $branchId;
        }
        $rows = $this->db->select(
            "SELECT r.id, b.opening_time, b.closing_time,
                    (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, av.start_time, av.end_time)), 0)
                       FROM resource_availability av
                      WHERE av.resource_id = r.id AND av.weekday = :w) AS avail_minutes
               FROM resources r JOIN branches b ON b.id = r.branch_id
              WHERE {$where}",
            $params
        );
        if ($rows === []) {
            return 0.0;
        }

        $capacity = 0;
        foreach ($rows as $r) {
            $minutes = (int)$r['avail_minutes'];
            if ($minutes <= 0) {
                $minutes = max(0, (int)round(
                    (strtotime($today . ' ' . $r['closing_time']) - strtotime($today . ' ' . $r['opening_time'])) / 60
                ));
            }
            $capacity += $minutes;
        }
        if ($capacity <= 0) {
            return 0.0;
        }

        $bookedWhere  = "a.appointment_date = :d AND a.resource_id IS NOT NULL AND a.status NOT IN ('CANCELLED','NO_SHOW')";
        $bookedParams = ['d' => $today];
        if ($branchId !== null) {
            $bookedWhere .= ' AND a.branch_id = :b2';
            $bookedParams['b2'] = $branchId;
        }
        $booked = (int)$this->db->scalar(
            "SELECT COALESCE(SUM(a.duration_minutes), 0) FROM appointments a WHERE {$bookedWhere}",
            $bookedParams
        );

        return round(min(100, $booked / $capacity * 100), 1);
    }

    /* ================================================================== */
    /* Labels                                                              */
    /* ================================================================== */

    public static function stateLabel(string $state, string $rawStatus = 'ACTIVE'): string
    {
        return match ($state) {
            self::STATE_BUSY    => 'مشغول',
            self::STATE_OFFLINE => $rawStatus === 'MAINTENANCE' ? 'در تعمیر' : 'خارج از سرویس',
            default             => 'آزاد',
        };
    }

    public static function staffStateLabel(string $state): string
    {
        return match ($state) {
            self::STAFF_WORKING        => 'در حال کار',
            self::STAFF_IDLE           => 'بیکار',
            self::STAFF_NOT_CHECKED_IN => 'حاضر نشده',
            self::STAFF_ON_LEAVE       => 'مرخصی',
            default                    => 'خارج از شیفت',
        };
    }

    public static function leaveLabel(string $type): string
    {
        return match ($type) {
            'ANNUAL'  => 'مرخصی استحقاقی',
            'SICK'    => 'مرخصی استعلاجی',
            'UNPAID'  => 'مرخصی بدون حقوق',
            'MISSION' => 'مأموریت',
            default   => 'مرخصی',
        };
    }
}
