<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\LiveBoardService;
use App\Services\OperationsSchemaService;

/**
 * منابع و ظرفیت — /admin/resources
 *
 * CRUD for the chairs, rooms and devices the live board draws, plus their
 * weekly availability and today's real allocation timeline.
 */
final class ResourceController extends BaseController
{
    private const TYPES = LiveBoardService::RESOURCE_TYPES;

    private const STATUSES = [
        'ACTIVE'      => 'فعال',
        'MAINTENANCE' => 'در تعمیر',
        'INACTIVE'    => 'غیرفعال',
    ];

    public const WEEKDAYS = ['شنبه', 'یک‌شنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه'];

    public function index(Request $request): Response
    {
        $this->authorize('appointments.view');
        OperationsSchemaService::ensure();

        $db       = Database::instance();
        $branchId = $this->branchFilter($request);
        $today    = date('Y-m-d');

        $where  = 'b.deleted_at IS NULL';
        $params = ['d1' => $today, 'd2' => $today];
        if ($branchId !== null) {
            $where .= ' AND r.branch_id = :b';
            $params['b'] = $branchId;
        }

        $resources = $db->select(
            "SELECT r.id, r.branch_id, r.name, r.type, r.capacity, r.status, b.name AS branch_name,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.resource_id = r.id AND a.status = 'IN_PROGRESS') AS busy_now,
                    (SELECT COUNT(*) FROM appointments a2
                      WHERE a2.resource_id = r.id AND a2.appointment_date = :d1
                        AND a2.status NOT IN ('CANCELLED','NO_SHOW')) AS today_count,
                    (SELECT COALESCE(SUM(a3.duration_minutes), 0) FROM appointments a3
                      WHERE a3.resource_id = r.id AND a3.appointment_date = :d2
                        AND a3.status NOT IN ('CANCELLED','NO_SHOW')) AS today_minutes,
                    (SELECT COUNT(*) FROM resource_availability av WHERE av.resource_id = r.id) AS availability_rows
               FROM resources r JOIN branches b ON b.id = r.branch_id
              WHERE {$where}
              ORDER BY b.name, FIELD(r.type,'CHAIR','ROOM','DEVICE','OTHER'), r.name",
            $params
        );

        return $this->view('admin/resources/index', [
            'title'     => 'منابع و ظرفیت',
            'resources' => $resources,
            'branches'  => $this->branches(),
            'branchId'  => $branchId,
            'types'     => self::TYPES,
            'statuses'  => self::STATUSES,
            'occupancy' => (new LiveBoardService())->occupancyPercent($branchId, $today),
            'canChooseBranch' => $this->scopedBranchId() === null,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $this->authorize('appointments.view');
        OperationsSchemaService::ensure();

        $db       = Database::instance();
        $resource = $db->selectOne(
            'SELECT r.*, b.name AS branch_name, b.opening_time, b.closing_time
               FROM resources r JOIN branches b ON b.id = r.branch_id WHERE r.id = :r',
            ['r' => (int)$id]
        );
        if ($resource === null) {
            $this->notFound('منبع موردنظر یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null && (int)$resource['branch_id'] !== $scoped) {
            $this->notFound('منبع موردنظر یافت نشد.');
        }

        $today = date('Y-m-d');

        $availability = [];
        foreach ($db->select(
            'SELECT id, weekday, start_time, end_time FROM resource_availability
              WHERE resource_id = :r ORDER BY weekday, start_time',
            ['r' => (int)$resource['id']]
        ) as $row) {
            $availability[(int)$row['weekday']][] = $row;
        }

        $timeline = $db->select(
            "SELECT ra.id, ra.starts_at, ra.ends_at, a.id AS appointment_id, a.code, a.status,
                    a.duration_minutes,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color AS staff_color,
                    (SELECT GROUP_CONCAT(sv.name SEPARATOR '، ')
                       FROM appointment_items ai JOIN services sv ON sv.id = ai.service_id
                      WHERE ai.appointment_id = a.id) AS services
               FROM resource_allocations ra
               JOIN appointments a ON a.id = ra.appointment_id
               JOIN customers c ON c.id = a.customer_id
               JOIN staff s ON s.id = a.staff_id
              WHERE ra.resource_id = :r AND DATE(ra.starts_at) = :d
              ORDER BY ra.starts_at",
            ['r' => (int)$resource['id'], 'd' => $today]
        );

        // Appointments booked on this resource today that have no allocation
        // row yet (booked but not started) still belong on the timeline.
        $planned = $db->select(
            "SELECT a.id AS appointment_id, a.code, a.status, a.starts_at, a.ends_at, a.duration_minutes,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color AS staff_color,
                    (SELECT GROUP_CONCAT(sv.name SEPARATOR '، ')
                       FROM appointment_items ai JOIN services sv ON sv.id = ai.service_id
                      WHERE ai.appointment_id = a.id) AS services
               FROM appointments a
               JOIN customers c ON c.id = a.customer_id
               JOIN staff s ON s.id = a.staff_id
              WHERE a.resource_id = :r AND a.appointment_date = :d
                AND a.status NOT IN ('CANCELLED','NO_SHOW')
                AND NOT EXISTS (SELECT 1 FROM resource_allocations ra2 WHERE ra2.appointment_id = a.id)
              ORDER BY a.starts_at",
            ['r' => (int)$resource['id'], 'd' => $today]
        );

        return $this->view('admin/resources/show', [
            'title'        => $resource['name'],
            'resource'     => $resource,
            'branches'     => $this->branches(),
            'types'        => self::TYPES,
            'statuses'     => self::STATUSES,
            'weekdays'     => self::WEEKDAYS,
            'availability' => $availability,
            'timeline'     => $timeline,
            'planned'      => $planned,
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('settings.manage');
        OperationsSchemaService::ensure();

        try {
            $data = $this->validated($request);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        $id = Database::instance()->insert('resources', $data);
        AuditService::log('resource_created', 'resources', $id, null, $data);

        return $this->redirect('/admin/resources/' . $id, 'success', 'منبع جدید ثبت شد.');
    }

    public function update(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');
        $resourceId = (int)$id;
        $db         = Database::instance();

        $existing = $db->selectOne('SELECT * FROM resources WHERE id = :r', ['r' => $resourceId]);
        if ($existing === null) {
            $this->notFound('منبع موردنظر یافت نشد.');
        }

        try {
            $data = $this->validated($request);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        if ($data['status'] !== 'ACTIVE') {
            $busy = (int)$db->scalar(
                "SELECT COUNT(*) FROM appointments WHERE resource_id = :r AND status = 'IN_PROGRESS'",
                ['r' => $resourceId]
            );
            if ($busy > 0) {
                return $this->back('error', 'این منبع هم‌اکنون مشغول است و نمی‌توان آن را از سرویس خارج کرد.');
            }
        }

        $db->update('resources', $data, 'id = :r', ['r' => $resourceId]);
        AuditService::log('resource_updated', 'resources', $resourceId, $existing, $data);

        return $this->back('success', 'منبع بروزرسانی شد.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');
        $resourceId = (int)$id;
        $db         = Database::instance();

        $used = (int)$db->scalar(
            "SELECT COUNT(*) FROM appointments WHERE resource_id = :r AND status IN ('PENDING','CONFIRMED','CHECKED_IN','IN_PROGRESS')",
            ['r' => $resourceId]
        );
        if ($used > 0) {
            return $this->back('error', 'برای این منبع نوبت فعال ثبت شده است؛ ابتدا آن‌ها را جابه‌جا کنید.');
        }

        $db->delete('resources', 'id = :r', ['r' => $resourceId]);
        AuditService::log('resource_deleted', 'resources', $resourceId);

        return $this->redirect('/admin/resources', 'success', 'منبع حذف شد.');
    }

    /** Replace the whole weekly availability table of one resource. */
    public function saveAvailability(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');
        $resourceId = (int)$id;
        $db         = Database::instance();

        if ($db->scalar('SELECT id FROM resources WHERE id = :r', ['r' => $resourceId]) === null) {
            $this->notFound('منبع موردنظر یافت نشد.');
        }

        $starts = (array)$request->input('start_time', []);
        $ends   = (array)$request->input('end_time', []);
        $active = (array)$request->input('active', []);

        $rows = [];
        foreach (array_keys(self::WEEKDAYS) as $weekday) {
            if (!isset($active[$weekday])) {
                continue;
            }
            $start = \App\Helpers\Format::toEnglishDigits(trim((string)($starts[$weekday] ?? '')));
            $end   = \App\Helpers\Format::toEnglishDigits(trim((string)($ends[$weekday] ?? '')));
            if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
                return $this->back('error', 'ساعت ' . self::WEEKDAYS[$weekday] . ' معتبر نیست.');
            }
            if (strtotime('2000-01-01 ' . $end) <= strtotime('2000-01-01 ' . $start)) {
                return $this->back('error', 'ساعت پایان ' . self::WEEKDAYS[$weekday] . ' باید بعد از ساعت شروع باشد.');
            }
            $rows[] = ['weekday' => $weekday, 'start_time' => $start . ':00', 'end_time' => $end . ':00'];
        }

        $db->transaction(function () use ($db, $resourceId, $rows): void {
            $db->delete('resource_availability', 'resource_id = :r', ['r' => $resourceId]);
            foreach ($rows as $row) {
                $db->insert('resource_availability', array_merge($row, ['resource_id' => $resourceId]));
            }
        });
        AuditService::log('resource_availability_saved', 'resources', $resourceId, null, ['days' => count($rows)]);

        return $this->back('success', 'برنامه هفتگی منبع ذخیره شد.');
    }

    /* ------------------------------------------------------------------ */

    private function validated(Request $request): array
    {
        $name = trim($request->str('name'));
        if ($name === '') {
            throw new BusinessException('نام منبع الزامی است.', 'NAME_REQUIRED', 422);
        }
        $type = strtoupper($request->str('type'));
        if (!array_key_exists($type, self::TYPES)) {
            throw new BusinessException('نوع منبع معتبر نیست.', 'INVALID_TYPE', 422);
        }
        $status = strtoupper($request->str('status'));
        if (!array_key_exists($status, self::STATUSES)) {
            $status = 'ACTIVE';
        }

        $branchId = $this->scopedBranchId() ?? (int)$request->int('branch_id', 0);
        if ($branchId <= 0) {
            throw new BusinessException('انتخاب شعبه الزامی است.', 'BRANCH_REQUIRED', 422);
        }
        $exists = Database::instance()->scalar(
            'SELECT id FROM branches WHERE id = :b AND deleted_at IS NULL',
            ['b' => $branchId]
        );
        if ($exists === null) {
            throw new BusinessException('شعبه انتخاب‌شده معتبر نیست.', 'BRANCH_INVALID', 422);
        }

        return [
            'branch_id' => $branchId,
            'name'      => mb_substr($name, 0, 100),
            'type'      => $type,
            'capacity'  => max(1, min(255, (int)$request->int('capacity', 1))),
            'status'    => $status,
        ];
    }

    private function branchFilter(Request $request): ?int
    {
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            return $scoped;
        }
        $requested = $request->int('branch');
        return $requested !== null && $requested > 0 ? $requested : null;
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
