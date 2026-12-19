<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AppointmentService;
use App\Services\AuditService;
use App\Services\CrmSchemaService;
use App\Services\NotificationService;
use App\Validators\Validator;

/**
 * صف انتظار — /admin/waitlist
 *
 * Customers waiting for a slot: what they asked for, when they can come, how
 * long they have been waiting. Converting an entry books a real appointment
 * through AppointmentService (the one booking engine — working hours, leave,
 * double-booking and resource rules all still apply); this screen only records
 * the outcome on the waitlist row.
 */
final class WaitlistController extends BaseController
{
    public const STATUSES = [
        'WAITING'  => 'در انتظار',
        'NOTIFIED' => 'اطلاع داده شده',
        'BOOKED'   => 'نوبت گرفت',
        'EXPIRED'  => 'منقضی شده',
    ];

    public const PRIORITIES = [
        'LOW'    => 'کم',
        'NORMAL' => 'عادی',
        'HIGH'   => 'زیاد',
        'URGENT' => 'فوری',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('appointments.view');
        CrmSchemaService::ensure();

        $db  = Database::instance();
        $now = date('Y-m-d H:i:s');

        $filters = [
            'status'   => strtoupper($request->str('status', 'WAITING')),
            'priority' => strtoupper($request->str('priority')),
            'branch_id' => $this->scopedBranchId() ?? $request->int('branch_id'),
        ];
        if ($filters['status'] !== 'ALL' && !array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = 'WAITING';
        }
        if (!array_key_exists($filters['priority'], self::PRIORITIES)) {
            $filters['priority'] = '';
        }

        $where  = '1 = 1';
        $params = ['now1' => $now];
        if ($filters['status'] !== 'ALL') {
            $where .= ' AND w.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['priority'] !== '') {
            $where .= ' AND w.priority = :pr';
            $params['pr'] = $filters['priority'];
        }
        if (!empty($filters['branch_id'])) {
            $where .= ' AND w.branch_id = :br';
            $params['br'] = (int)$filters['branch_id'];
        }

        $entries = $db->select(
            "SELECT w.id, w.customer_id, w.service_id, w.staff_id, w.branch_id, w.appointment_id,
                    w.preferred_date, w.preferred_time_from, w.preferred_time_to,
                    w.status, w.priority, w.notes, w.created_at, w.notified_at,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile, c.marketing_opt_in,
                    sv.name AS service_name, sv.duration_minutes, sv.price,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color AS staff_color,
                    b.name AS branch_name,
                    a.code AS appointment_code, a.appointment_date AS booked_date, a.start_time AS booked_time,
                    TIMESTAMPDIFF(MINUTE, w.created_at, :now1) AS waiting_minutes
               FROM waitlist w
               JOIN customers c ON c.id = w.customer_id
               LEFT JOIN services sv ON sv.id = w.service_id
               LEFT JOIN staff s ON s.id = w.staff_id
               LEFT JOIN branches b ON b.id = w.branch_id
               LEFT JOIN appointments a ON a.id = w.appointment_id
              WHERE {$where}
              ORDER BY FIELD(w.status,'WAITING','NOTIFIED','BOOKED','EXPIRED'),
                       FIELD(w.priority,'URGENT','HIGH','NORMAL','LOW'), w.created_at
              LIMIT 200",
            $params
        );

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'WAITING') AS waiting,
                    SUM(status = 'NOTIFIED') AS notified,
                    SUM(status = 'BOOKED') AS booked,
                    SUM(status = 'EXPIRED') AS expired,
                    SUM(status = 'WAITING' AND priority IN ('HIGH','URGENT')) AS urgent_waiting
               FROM waitlist"
        ) ?? [];

        $avgWait = $db->scalar(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, :now2))
               FROM waitlist WHERE status = 'WAITING'",
            ['now2' => $now]
        );

        return $this->view('admin/waitlist/index', [
            'title'      => 'صف انتظار',
            'entries'    => $entries,
            'filters'    => $filters,
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'summary'    => $summary,
            'avgWaitMinutes' => $avgWait !== null ? (int)round((float)$avgWait) : null,
            'branches'   => $db->select("SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"),
            'services'   => $db->select("SELECT id, name, duration_minutes FROM services WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"),
            'staff'      => $db->select("SELECT id, first_name, last_name, branch_id FROM staff WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY first_name"),
            'canChooseBranch' => $this->scopedBranchId() === null,
        ]);
    }

    /** Put a customer on the list. */
    public function store(Request $request): Response
    {
        $this->authorize('appointments.create');
        CrmSchemaService::ensure();

        $db         = Database::instance();
        $customerId = (int)$request->int('customer_id', 0);
        if ($db->scalar('SELECT id FROM customers WHERE id = :c AND deleted_at IS NULL', ['c' => $customerId]) === null) {
            return $this->back('error', 'مشتری انتخاب‌شده معتبر نیست.');
        }

        $priority = strtoupper($request->str('priority', 'NORMAL'));
        if (!array_key_exists($priority, self::PRIORITIES)) {
            $priority = 'NORMAL';
        }

        // The shared `date` / `time` rules accept both Jalali and Gregorian input.
        $data = Validator::validate(
            $request->only(['preferred_date', 'preferred_time_from', 'preferred_time_to']),
            [
                'preferred_date'      => 'nullable|date',
                'preferred_time_from' => 'nullable|time',
                'preferred_time_to'   => 'nullable|time',
            ],
            [
                'preferred_date'      => 'تاریخ مورد نظر',
                'preferred_time_from' => 'از ساعت',
                'preferred_time_to'   => 'تا ساعت',
            ]
        );

        $id = $db->insert('waitlist', [
            'customer_id'         => $customerId,
            'service_id'          => $request->int('service_id') ?: null,
            'staff_id'            => $request->int('staff_id') ?: null,
            'branch_id'           => $this->scopedBranchId() ?? ($request->int('branch_id') ?: null),
            'preferred_date'      => $data['preferred_date'] ?: null,
            'preferred_time_from' => $data['preferred_time_from'] ?: null,
            'preferred_time_to'   => $data['preferred_time_to'] ?: null,
            'status'              => 'WAITING',
            'priority'            => $priority,
            'notes'               => mb_substr(trim($request->str('notes')), 0, 255) ?: null,
        ]);
        AuditService::log('waitlist_created', 'waitlist', $id, null, ['customer_id' => $customerId]);

        return $this->back('success', 'مشتری به صف انتظار اضافه شد.');
    }

    /**
     * Turn one waitlist entry into a real appointment.
     * Booking itself is delegated to AppointmentService — no rule is re-implemented here.
     */
    public function convert(Request $request, string $id): Response
    {
        $this->authorize('appointments.create');
        CrmSchemaService::ensure();

        $db    = Database::instance();
        $entry = $this->entry((int)$id);

        if ($entry['status'] === 'BOOKED') {
            return $this->back('error', 'برای این مورد قبلاً نوبت ثبت شده است.');
        }

        $serviceId = $request->int('service_id') ?: ($entry['service_id'] !== null ? (int)$entry['service_id'] : 0);
        if ($serviceId <= 0) {
            return $this->back('error', 'برای ثبت نوبت باید خدمت مشخص شود.');
        }
        $branchId = $request->int('branch_id') ?: ($entry['branch_id'] !== null ? (int)$entry['branch_id'] : 0);
        if ($branchId <= 0) {
            return $this->back('error', 'برای ثبت نوبت باید شعبه مشخص شود.');
        }

        $data = Validator::validate(
            $request->only(['date', 'time']),
            ['date' => 'required|date', 'time' => 'required|time'],
            ['date' => 'تاریخ نوبت', 'time' => 'ساعت نوبت']
        );
        $date = (string)$data['date'];
        $time = (string)$data['time'];

        try {
            $appointment = (new AppointmentService())->create([
                'customer_id' => (int)$entry['customer_id'],
                'staff_id'    => $request->int('staff_id') ?: (int)($entry['staff_id'] ?? 0),
                'branch_id'   => $branchId,
                'date'        => $date,
                'time'        => substr($time, 0, 5),
                'service_ids' => [$serviceId],
                'source'      => 'ADMIN',
                'created_by'  => $this->userId(),
                'notes'       => 'ثبت از صف انتظار #' . (int)$entry['id'],
            ]);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        $appointmentId = (int)($appointment['id'] ?? $appointment['appointment']['id'] ?? 0);
        $db->update(
            'waitlist',
            ['status' => 'BOOKED', 'appointment_id' => $appointmentId ?: null],
            'id = :w',
            ['w' => (int)$entry['id']]
        );
        AuditService::log('waitlist_converted', 'waitlist', (int)$entry['id'], $entry, [
            'appointment_id' => $appointmentId,
        ]);

        return $appointmentId > 0
            ? $this->redirect('/admin/appointments/' . $appointmentId, 'success', 'نوبت از صف انتظار ثبت شد.')
            : $this->back('success', 'نوبت از صف انتظار ثبت شد.');
    }

    /** Tell the customer a slot opened — a real SMS row in communication_logs. */
    public function notify(Request $request, string $id): Response
    {
        $this->authorize('appointments.create');
        CrmSchemaService::ensure();

        $entry = $this->entry((int)$id);
        $customer = Database::instance()->selectOne(
            'SELECT id, first_name, last_name, mobile FROM customers WHERE id = :c AND deleted_at IS NULL',
            ['c' => (int)$entry['customer_id']]
        );
        if ($customer === null) {
            return $this->back('error', 'مشتری این مورد یافت نشد.');
        }

        $message = trim($request->str('message'));
        if ($message === '') {
            $message = 'وقت آزاد شد! برای رزرو نوبت خود با ما تماس بگیرید.';
        }

        $result = NotificationService::sendSms(
            (string)$customer['mobile'],
            mb_substr($message, 0, 400),
            (int)$customer['id'],
            'waitlist',
            (int)$entry['id']
        );

        if ($result['success']) {
            Database::instance()->update(
                'waitlist',
                ['status' => 'NOTIFIED', 'notified_at' => date('Y-m-d H:i:s')],
                'id = :w',
                ['w' => (int)$entry['id']]
            );
        }
        AuditService::log('waitlist_notified', 'waitlist', (int)$entry['id'], $entry, ['success' => $result['success']]);

        return $result['success']
            ? $this->back('success', 'پیام اطلاع‌رسانی ارسال و در گزارش ارتباطات ثبت شد.')
            : $this->back('error', 'ارسال پیام ناموفق بود: ' . (string)$result['error']);
    }

    /** Drop an entry off the list. */
    public function drop(Request $request, string $id): Response
    {
        $this->authorize('appointments.create');
        CrmSchemaService::ensure();

        $entry = $this->entry((int)$id);
        Database::instance()->update('waitlist', ['status' => 'EXPIRED'], 'id = :w', ['w' => (int)$entry['id']]);
        AuditService::log('waitlist_dropped', 'waitlist', (int)$entry['id'], $entry, ['status' => 'EXPIRED']);

        return $this->back('success', 'مورد از صف انتظار خارج شد.');
    }

    /* ------------------------------------------------------------------ */

    private function entry(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM waitlist WHERE id = :w', ['w' => $id]);
        if ($row === null) {
            $this->notFound('مورد صف انتظار یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null && $row['branch_id'] !== null && (int)$row['branch_id'] !== $scoped) {
            $this->notFound('مورد صف انتظار یافت نشد.');
        }
        return $row;
    }
}
