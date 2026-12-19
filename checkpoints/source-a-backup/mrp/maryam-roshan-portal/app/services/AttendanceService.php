<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;

/**
 * حضور و غیاب — attendance built on the (previously unused) `attendance`
 * table, the staff rota (`staff_shifts` / `staff_weekly_shifts`) and `leaves`.
 *
 * The staff work panel writes here; the live board reads from here to tell
 * «بیکار» (on shift, present, free) apart from «حاضر نشده» (on shift, never
 * checked in). All timestamps use PHP's clock so they stay consistent with
 * appointment_status_history written in the same request.
 */
final class AttendanceService
{
    public const STATUSES = [
        'PRESENT' => 'حاضر',
        'LATE'    => 'با تأخیر',
        'ABSENT'  => 'غایب',
        'LEAVE'   => 'مرخصی',
        'HOLIDAY' => 'تعطیل',
    ];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /* ------------------------------------------------------------------ */
    /* Shift lookup                                                        */
    /* ------------------------------------------------------------------ */

    /** @return array{start:string, end:string, break_start:?string, break_end:?string}|null */
    public function shiftFor(int $staffId, string $date): ?array
    {
        $shift = $this->db->selectOne(
            "SELECT start_time, end_time, break_start, break_end FROM staff_shifts
              WHERE staff_id = :s AND shift_date = :d AND status = 'SCHEDULED'
              ORDER BY start_time LIMIT 1",
            ['s' => $staffId, 'd' => $date]
        );
        if ($shift === null) {
            $shift = $this->db->selectOne(
                'SELECT start_time, end_time, break_start, break_end FROM staff_weekly_shifts
                  WHERE staff_id = :s AND weekday = :w AND is_active = 1 LIMIT 1',
                ['s' => $staffId, 'w' => AppointmentService::weekdayIndex($date)]
            );
        }
        if ($shift === null) {
            return null;
        }
        return [
            'start'       => substr((string)$shift['start_time'], 0, 5),
            'end'         => substr((string)$shift['end_time'], 0, 5),
            'break_start' => $shift['break_start'] ? substr((string)$shift['break_start'], 0, 5) : null,
            'break_end'   => $shift['break_end'] ? substr((string)$shift['break_end'], 0, 5) : null,
        ];
    }

    public function todayRecord(int $staffId, ?string $date = null): ?array
    {
        return $this->db->selectOne(
            'SELECT * FROM attendance WHERE staff_id = :s AND work_date = :d',
            ['s' => $staffId, 'd' => $date ?? date('Y-m-d')]
        );
    }

    /* ------------------------------------------------------------------ */
    /* Check-in / check-out                                                */
    /* ------------------------------------------------------------------ */

    public function checkIn(int $staffId, ?string $date = null, ?string $note = null): array
    {
        $date  = $date ?? date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $shift = $this->shiftFor($staffId, $date);

        return $this->db->transaction(function () use ($staffId, $date, $now, $shift, $note): array {
            $existing = $this->db->selectOne(
                'SELECT * FROM attendance WHERE staff_id = :s AND work_date = :d' . $this->db->forUpdate(),
                ['s' => $staffId, 'd' => $date]
            );
            if ($existing !== null && !empty($existing['check_in'])) {
                throw new BusinessException('ورود شما برای امروز قبلاً ثبت شده است.', 'ALREADY_CHECKED_IN', 422);
            }

            $late = 0;
            if ($shift !== null) {
                $late = max(0, (int)floor((strtotime($now) - strtotime($date . ' ' . $shift['start'])) / 60));
            }
            // Cap to the SMALLINT UNSIGNED column so a forgotten shift can
            // never blow up the insert with a strict-mode error.
            $late = min(65535, $late);

            $data = [
                'check_in'     => $now,
                'late_minutes' => $late,
                'status'       => $late > 0 ? 'LATE' : 'PRESENT',
                'notes'        => $note !== null ? mb_substr($note, 0, 255) : ($existing['notes'] ?? null),
            ];

            if ($existing === null) {
                $this->db->insert('attendance', array_merge($data, [
                    'staff_id' => $staffId, 'work_date' => $date, 'worked_minutes' => 0,
                ]));
            } else {
                $this->db->update('attendance', $data, 'id = :id', ['id' => (int)$existing['id']]);
            }

            AuditService::log('attendance_check_in', 'attendance', $staffId, null, ['work_date' => $date, 'at' => $now]);
            return $this->todayRecord($staffId, $date) ?? [];
        });
    }

    public function checkOut(int $staffId, ?string $date = null, ?string $note = null): array
    {
        $date  = $date ?? date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $shift = $this->shiftFor($staffId, $date);

        return $this->db->transaction(function () use ($staffId, $date, $now, $shift, $note): array {
            $record = $this->db->selectOne(
                'SELECT * FROM attendance WHERE staff_id = :s AND work_date = :d' . $this->db->forUpdate(),
                ['s' => $staffId, 'd' => $date]
            );
            if ($record === null || empty($record['check_in'])) {
                throw new BusinessException('ابتدا باید ورود خود را ثبت کنید.', 'NOT_CHECKED_IN', 422);
            }
            if (!empty($record['check_out'])) {
                throw new BusinessException('خروج شما برای امروز قبلاً ثبت شده است.', 'ALREADY_CHECKED_OUT', 422);
            }
            $running = (int)$this->db->scalar(
                "SELECT COUNT(*) FROM appointments
                  WHERE staff_id = :s AND status = 'IN_PROGRESS'",
                ['s' => $staffId]
            );
            if ($running > 0) {
                throw new BusinessException('ابتدا کار در حال انجام خود را پایان دهید.', 'WORK_IN_PROGRESS', 422);
            }

            $worked = self::workedMinutes((string)$record['check_in'], $now, $date, $shift);

            $this->db->update('attendance', [
                'check_out'      => $now,
                'worked_minutes' => $worked,
                'notes'          => $note !== null ? mb_substr($note, 0, 255) : ($record['notes'] ?? null),
            ], 'id = :id', ['id' => (int)$record['id']]);

            AuditService::log('attendance_check_out', 'attendance', $staffId, null, [
                'work_date' => $date, 'at' => $now, 'worked_minutes' => $worked,
            ]);
            return $this->todayRecord($staffId, $date) ?? [];
        });
    }

    /** Worked minutes, minus the part of the shift break that falls inside. */
    public static function workedMinutes(string $checkIn, string $checkOut, string $date, ?array $shift): int
    {
        $in  = strtotime($checkIn);
        $out = strtotime($checkOut);
        if ($in === false || $out === false || $out <= $in) {
            return 0;
        }
        $minutes = (int)floor(($out - $in) / 60);

        if ($shift !== null && $shift['break_start'] !== null && $shift['break_end'] !== null) {
            $bs = strtotime($date . ' ' . $shift['break_start']);
            $be = strtotime($date . ' ' . $shift['break_end']);
            $overlap = min($out, $be) - max($in, $bs);
            if ($overlap > 0) {
                $minutes -= (int)floor($overlap / 60);
            }
        }
        return max(0, min(65535, $minutes));
    }

    /* ------------------------------------------------------------------ */
    /* Admin side                                                          */
    /* ------------------------------------------------------------------ */

    /** Manual correction by an administrator. */
    public function saveRecord(int $staffId, string $date, array $input): void
    {
        $checkIn  = self::normaliseTime($input['check_in'] ?? null, $date);
        $checkOut = self::normaliseTime($input['check_out'] ?? null, $date);
        $status   = (string)($input['status'] ?? 'PRESENT');
        if (!array_key_exists($status, self::STATUSES)) {
            $status = 'PRESENT';
        }
        if ($checkIn !== null && $checkOut !== null && strtotime($checkOut) <= strtotime($checkIn)) {
            throw new BusinessException('ساعت خروج باید بعد از ساعت ورود باشد.', 'INVALID_RANGE', 422);
        }

        $shift = $this->shiftFor($staffId, $date);
        $late  = 0;
        if ($checkIn !== null && $shift !== null) {
            $late = min(65535, max(0, (int)floor((strtotime($checkIn) - strtotime($date . ' ' . $shift['start'])) / 60)));
        }
        $worked = ($checkIn !== null && $checkOut !== null)
            ? self::workedMinutes($checkIn, $checkOut, $date, $shift)
            : 0;

        $data = [
            'check_in'       => $checkIn,
            'check_out'      => $checkOut,
            'worked_minutes' => $worked,
            'late_minutes'   => $late,
            'status'         => $status,
            'notes'          => isset($input['notes']) && $input['notes'] !== '' ? mb_substr((string)$input['notes'], 0, 255) : null,
        ];

        $this->db->transaction(function () use ($staffId, $date, $data): void {
            $existing = $this->db->scalar(
                'SELECT id FROM attendance WHERE staff_id = :s AND work_date = :d',
                ['s' => $staffId, 'd' => $date]
            );
            if ($existing) {
                $this->db->update('attendance', $data, 'id = :id', ['id' => (int)$existing]);
            } else {
                $this->db->insert('attendance', array_merge($data, ['staff_id' => $staffId, 'work_date' => $date]));
            }
        });

        AuditService::log('attendance_corrected', 'attendance', $staffId, null, array_merge($data, ['work_date' => $date]));
    }

    private static function normaliseTime(mixed $value, string $date): ?string
    {
        $value = trim((string)($value ?? ''));
        if ($value === '') {
            return null;
        }
        $value = \App\Helpers\Format::toEnglishDigits($value);
        if (preg_match('/^\d{2}:\d{2}$/', $value)) {
            return $date . ' ' . $value . ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
            return $date . ' ' . $value;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }

    /**
     * Attendance rows for a date range, one per staff member per day that has
     * a record, a shift or an approved leave.
     */
    public function rows(?int $branchId, string $from, string $to, ?int $staffId = null): array
    {
        $where  = "s.deleted_at IS NULL";
        $params = ['f' => $from, 't' => $to];
        if ($branchId !== null) {
            $where .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }
        if ($staffId !== null) {
            $where .= ' AND s.id = :sid';
            $params['sid'] = $staffId;
        }

        $records = $this->db->select(
            "SELECT a.id, a.staff_id, a.work_date, a.check_in, a.check_out, a.worked_minutes,
                    a.late_minutes, a.status, a.notes,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color, s.job_title,
                    b.name AS branch_name
               FROM attendance a
               JOIN staff s ON s.id = a.staff_id
               LEFT JOIN branches b ON b.id = s.branch_id
              WHERE {$where} AND a.work_date BETWEEN :f AND :t
              ORDER BY a.work_date DESC, staff_name",
            $params
        );

        foreach ($records as &$row) {
            $row['shift'] = $this->shiftFor((int)$row['staff_id'], (string)$row['work_date']);
        }
        unset($row);
        return $records;
    }

    /** Staff who had a shift in the range but no attendance row at all. */
    public function missing(?int $branchId, string $date): array
    {
        $weekday = AppointmentService::weekdayIndex($date);
        $where   = "s.deleted_at IS NULL AND s.status = 'ACTIVE'";
        $params  = ['d1' => $date, 'd2' => $date, 'd3' => $date, 'w' => $weekday];
        if ($branchId !== null) {
            $where .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }

        return $this->db->select(
            "SELECT * FROM (
                SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color,
                       COALESCE(
                         (SELECT sh.start_time FROM staff_shifts sh
                           WHERE sh.staff_id = s.id AND sh.shift_date = :d1 AND sh.status = 'SCHEDULED' LIMIT 1),
                         (SELECT ws.start_time FROM staff_weekly_shifts ws
                           WHERE ws.staff_id = s.id AND ws.weekday = :w AND ws.is_active = 1 LIMIT 1)
                       ) AS shift_start,
                       (SELECT lv.type FROM leaves lv
                         WHERE lv.staff_id = s.id AND lv.status = 'APPROVED'
                           AND :d2 BETWEEN lv.start_date AND lv.end_date LIMIT 1) AS leave_type
                  FROM staff s
                 WHERE {$where}
                   AND NOT EXISTS (SELECT 1 FROM attendance at2 WHERE at2.staff_id = s.id AND at2.work_date = :d3)
             ) t
             WHERE t.shift_start IS NOT NULL
             ORDER BY t.staff_name",
            $params
        );
    }

    /** Per-staff totals for a month (Y-m). */
    public function monthlySummary(?int $branchId, string $month): array
    {
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        $where  = 's.deleted_at IS NULL';
        $params = ['f' => $from, 't' => $to];
        if ($branchId !== null) {
            $where .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }

        return $this->db->select(
            "SELECT s.id AS staff_id, CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color,
                    b.name AS branch_name,
                    COUNT(a.id) AS days_recorded,
                    COALESCE(SUM(a.worked_minutes), 0) AS worked_minutes,
                    COALESCE(SUM(a.late_minutes), 0) AS late_minutes,
                    SUM(CASE WHEN a.status = 'LATE' THEN 1 ELSE 0 END) AS late_days,
                    SUM(CASE WHEN a.status = 'ABSENT' THEN 1 ELSE 0 END) AS absent_days,
                    SUM(CASE WHEN a.status = 'LEAVE' THEN 1 ELSE 0 END) AS leave_days
               FROM staff s
               LEFT JOIN branches b ON b.id = s.branch_id
               LEFT JOIN attendance a ON a.staff_id = s.id AND a.work_date BETWEEN :f AND :t
              WHERE {$where}
              GROUP BY s.id, staff_name, s.color, b.name
              ORDER BY worked_minutes DESC, staff_name",
            $params
        );
    }

    public static function hours(int $minutes): string
    {
        $h = intdiv(max(0, $minutes), 60);
        $m = max(0, $minutes) % 60;
        return $h . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT);
    }
}
