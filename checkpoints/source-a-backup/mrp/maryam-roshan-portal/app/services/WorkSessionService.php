<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;

/**
 * The write side of the live board: what a specialist actually does in
 * /staff/work — «مشتری رسید» → CHECKED_IN, «شروع کار» → IN_PROGRESS + chair
 * allocated, «پایان کار» → COMPLETED + chair released.
 *
 * Everything is guarded server-side (ownership, legal state, resource
 * occupancy) and every multi-table write runs inside one transaction, so the
 * board can never show a chair that is busy in one table and free in another.
 * Status changes are delegated to AppointmentService::changeStatus() so
 * history, audit and automations stay identical to the rest of the app.
 */
final class WorkSessionService
{
    private Database $db;
    private AppointmentService $appointments;

    public function __construct(?Database $db = null)
    {
        $this->db           = $db ?? Database::instance();
        $this->appointments = new AppointmentService($this->db);
    }

    /** Today's list for one specialist, with everything the panel needs. */
    public function todayFor(int $staffId, ?string $date = null): array
    {
        $date = $date ?? date('Y-m-d');
        $rows = $this->db->select(
            "SELECT a.id, a.code, a.status, a.start_time, a.end_time, a.appointment_date,
                    a.starts_at, a.ends_at, a.duration_minutes, a.total_price, a.notes,
                    a.resource_id, a.customer_id, a.branch_id, a.completed_at,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile,
                    r.name AS resource_name, r.type AS resource_type,
                    (SELECT GROUP_CONCAT(sv.name SEPARATOR '، ')
                       FROM appointment_items ai JOIN services sv ON sv.id = ai.service_id
                      WHERE ai.appointment_id = a.id) AS services,
                    (SELECT MAX(h.created_at) FROM appointment_status_history h
                      WHERE h.appointment_id = a.id AND h.to_status = 'IN_PROGRESS') AS started_at,
                    (SELECT MIN(ra.starts_at) FROM resource_allocations ra
                      WHERE ra.appointment_id = a.id) AS alloc_start
               FROM appointments a
               JOIN customers c ON c.id = a.customer_id
               LEFT JOIN resources r ON r.id = a.resource_id
              WHERE a.staff_id = :s AND (a.appointment_date = :d OR a.status = 'IN_PROGRESS')
                AND a.status <> 'CANCELLED'
              ORDER BY FIELD(a.status,'IN_PROGRESS','CHECKED_IN','CONFIRMED','PENDING','COMPLETED','NO_SHOW'), a.start_time",
            ['s' => $staffId, 'd' => $date]
        );

        $now = time();
        foreach ($rows as &$row) {
            $row['elapsed_minutes'] = null;
            $row['overrun_minutes'] = 0;
            if ($row['status'] === 'IN_PROGRESS') {
                // Same clock rules as the live board: allocation (app clock)
                // first, then the DB-stamped history row, then the booked time.
                $start = !empty($row['alloc_start'])
                    ? (int)strtotime((string)$row['alloc_start'])
                    : (LiveBoardService::dbTime($row['started_at'] ?? null) ?? (int)strtotime((string)$row['starts_at']));
                $row['started_label']   = date('H:i', $start);
                $row['elapsed_minutes'] = max(0, (int)floor(($now - $start) / 60));
                $row['overrun_minutes'] = max(0, (int)floor(($now - ($start + (int)$row['duration_minutes'] * 60)) / 60));
            }
        }
        unset($row);
        return $rows;
    }

    /** Chairs/rooms/devices of a branch with their real-time occupancy. */
    public function resourcesFor(int $branchId): array
    {
        return $this->db->select(
            "SELECT r.id, r.name, r.type, r.status,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.resource_id = r.id AND a.status = 'IN_PROGRESS') AS busy
               FROM resources r
              WHERE r.branch_id = :b AND r.status = 'ACTIVE'
              ORDER BY FIELD(r.type,'CHAIR','ROOM','DEVICE','OTHER'), r.name",
            ['b' => $branchId]
        );
    }

    /* ------------------------------------------------------------------ */
    /* Actions                                                             */
    /* ------------------------------------------------------------------ */

    /** Reception did not do it: the specialist marks the customer as arrived. */
    public function markArrived(int $appointmentId, int $staffId, ?int $userId): array
    {
        $appointment = $this->ownedAppointment($appointmentId, $staffId);
        if (in_array($appointment['status'], ['CANCELLED', 'COMPLETED', 'NO_SHOW'], true)) {
            throw new BusinessException('این نوبت دیگر قابل تغییر نیست.', 'INVALID_STATE', 422);
        }
        if (in_array($appointment['status'], ['CHECKED_IN', 'IN_PROGRESS'], true)) {
            return $appointment;
        }
        return $this->appointments->changeStatus($appointmentId, 'CHECKED_IN', 'ثبت حضور توسط متخصص', $userId);
    }

    /**
     * «شروع کار» — take the chair and flip the appointment to IN_PROGRESS.
     */
    public function start(int $appointmentId, int $staffId, ?int $resourceId, ?int $userId): array
    {
        return $this->db->transaction(function () use ($appointmentId, $staffId, $resourceId, $userId): array {
            $appointment = $this->ownedAppointment($appointmentId, $staffId, true);
            $status      = (string)$appointment['status'];

            if ($status === 'IN_PROGRESS') {
                throw new BusinessException('این نوبت هم‌اکنون در حال انجام است.', 'ALREADY_RUNNING', 422);
            }
            if (in_array($status, ['CANCELLED', 'COMPLETED', 'NO_SHOW'], true)) {
                throw new BusinessException(
                    'نوبت ' . AppointmentService::statusLabel($status) . ' را نمی‌توان شروع کرد.',
                    'INVALID_STATE',
                    422
                );
            }

            $attendance = $this->db->selectOne(
                'SELECT check_in, check_out FROM attendance WHERE staff_id = :s AND work_date = :d',
                ['s' => $staffId, 'd' => date('Y-m-d')]
            );
            if ($attendance === null || empty($attendance['check_in'])) {
                throw new BusinessException('برای شروع کار ابتدا ورود خود را ثبت کنید.', 'NOT_CHECKED_IN', 422);
            }
            if (!empty($attendance['check_out'])) {
                throw new BusinessException('شما امروز خروج زده‌اید؛ برای شروع کار با مدیر سالن هماهنگ کنید.', 'ALREADY_CHECKED_OUT', 422);
            }

            $otherRunning = (int)$this->db->scalar(
                "SELECT COUNT(*) FROM appointments
                  WHERE staff_id = :s AND status = 'IN_PROGRESS' AND id <> :a",
                ['s' => $staffId, 'a' => $appointmentId]
            );
            $maxConcurrent = max(1, (int)($this->appointments->bookingRules((int)$appointment['branch_id'])['max_concurrent_per_staff'] ?? 1));
            if ($otherRunning >= $maxConcurrent) {
                throw new BusinessException(
                    'شما هم‌اکنون کار دیگری در حال انجام دارید. ابتدا آن را پایان دهید.',
                    'STAFF_BUSY',
                    422
                );
            }

            $resourceId = $resourceId ?: ($appointment['resource_id'] !== null ? (int)$appointment['resource_id'] : null);
            if ($resourceId !== null) {
                $this->claimResource($resourceId, (int)$appointment['branch_id'], $appointmentId);
            }

            // PENDING has no legal direct edge to IN_PROGRESS — step through
            // CHECKED_IN so appointment_status_history stays a real audit trail.
            if ($status === 'PENDING') {
                $this->appointments->changeStatus($appointmentId, 'CHECKED_IN', 'ثبت حضور هنگام شروع کار', $userId);
            }

            if ($resourceId !== null && (int)($appointment['resource_id'] ?? 0) !== $resourceId) {
                $this->db->update('appointments', ['resource_id' => $resourceId], 'id = :a', ['a' => $appointmentId]);
            }

            $result = $this->appointments->changeStatus($appointmentId, 'IN_PROGRESS', 'شروع کار توسط متخصص', $userId);

            if ($resourceId !== null) {
                $now      = date('Y-m-d H:i:s');
                $duration = max(1, (int)$appointment['duration_minutes']);
                $this->db->delete('resource_allocations', 'appointment_id = :a', ['a' => $appointmentId]);
                $this->db->insert('resource_allocations', [
                    'resource_id'    => $resourceId,
                    'appointment_id' => $appointmentId,
                    'starts_at'      => $now,
                    'ends_at'        => date('Y-m-d H:i:s', strtotime($now) + $duration * 60),
                ]);
                // Mark the tile busy immediately so the very next poll can
                // detect the busy → free transition when the work ends.
                OperationsSchemaService::ensure();
                $this->db->execute(
                    "INSERT INTO ops_resource_state (resource_id, state, appointment_id, staff_id, changed_at)
                     VALUES (:r, 'BUSY', :a, :s, :c)
                     ON DUPLICATE KEY UPDATE state = 'BUSY', appointment_id = VALUES(appointment_id),
                                             staff_id = VALUES(staff_id), changed_at = VALUES(changed_at)",
                    ['r' => $resourceId, 'a' => $appointmentId, 's' => $staffId, 'c' => $now]
                );
            }

            return $result;
        });
    }

    /** «پایان کار» — release the chair; this is what fires the live alert. */
    public function finish(int $appointmentId, int $staffId, ?int $userId): array
    {
        return $this->db->transaction(function () use ($appointmentId, $staffId, $userId): array {
            $appointment = $this->ownedAppointment($appointmentId, $staffId, true);
            if ((string)$appointment['status'] !== 'IN_PROGRESS') {
                throw new BusinessException('فقط کاری که در حال انجام است را می‌توان پایان داد.', 'NOT_RUNNING', 422);
            }

            $now    = date('Y-m-d H:i:s');
            $result = $this->appointments->changeStatus($appointmentId, 'COMPLETED', 'پایان کار توسط متخصص', $userId);

            // Close the allocation at the real finishing time so the resource
            // timeline shows what happened, not what was planned.
            $this->db->execute(
                'UPDATE resource_allocations SET ends_at = :e WHERE appointment_id = :a',
                ['e' => $now, 'a' => $appointmentId]
            );

            return $result;
        });
    }

    /* ------------------------------------------------------------------ */
    /* Guards                                                              */
    /* ------------------------------------------------------------------ */

    private function ownedAppointment(int $appointmentId, int $staffId, bool $lock = false): array
    {
        $row = $this->db->selectOne(
            'SELECT * FROM appointments WHERE id = :a' . ($lock ? $this->db->forUpdate() : ''),
            ['a' => $appointmentId]
        );
        if ($row === null) {
            throw new BusinessException('نوبت یافت نشد.', 'APPOINTMENT_NOT_FOUND', 404);
        }
        if ((int)$row['staff_id'] !== $staffId) {
            throw new BusinessException('این نوبت متعلق به شما نیست.', 'FORBIDDEN', 403);
        }
        return $row;
    }

    /** Refuse to occupy a chair somebody else is already using right now. */
    private function claimResource(int $resourceId, int $branchId, int $appointmentId): void
    {
        $resource = $this->db->selectOne(
            'SELECT id, name, type, status, branch_id FROM resources WHERE id = :r' . $this->db->forUpdate(),
            ['r' => $resourceId]
        );
        if ($resource === null) {
            throw new BusinessException('صندلی/اتاق انتخاب‌شده یافت نشد.', 'RESOURCE_NOT_FOUND', 404);
        }
        if ($resource['status'] !== 'ACTIVE') {
            throw new BusinessException(
                LiveBoardService::RESOURCE_TYPES[$resource['type']] . ' «' . $resource['name'] . '» خارج از سرویس است.',
                'RESOURCE_INACTIVE',
                422
            );
        }
        if ((int)$resource['branch_id'] !== $branchId) {
            throw new BusinessException('این منبع متعلق به شعبه دیگری است.', 'RESOURCE_OTHER_BRANCH', 422);
        }

        $busy = $this->db->selectOne(
            "SELECT a.id, CONCAT(s.first_name, ' ', s.last_name) AS staff_name
               FROM appointments a JOIN staff s ON s.id = a.staff_id
              WHERE a.resource_id = :r AND a.status = 'IN_PROGRESS' AND a.id <> :a
              LIMIT 1",
            ['r' => $resourceId, 'a' => $appointmentId]
        );
        if ($busy !== null) {
            throw new BusinessException(
                LiveBoardService::RESOURCE_TYPES[$resource['type']] . ' «' . $resource['name'] . '» هم‌اکنون توسط '
                . $busy['staff_name'] . ' در حال استفاده است.',
                'RESOURCE_BUSY',
                409
            );
        }
    }
}
