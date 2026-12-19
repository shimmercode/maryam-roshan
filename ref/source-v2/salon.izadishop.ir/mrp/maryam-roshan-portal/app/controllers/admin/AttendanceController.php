<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Helpers\Jalali;
use App\Services\AttendanceService;
use App\Services\ExportService;
use App\Services\OperationsSchemaService;

/**
 * حضور و غیاب — /admin/attendance
 *
 * Reads the `attendance` rows the staff work panel writes, next to the rota
 * (staff_shifts / staff_weekly_shifts) and approved leaves, so a manager can
 * see who was where, correct a wrong record and export the month.
 */
final class AttendanceController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('staff.view');
        OperationsSchemaService::ensure();

        $filters = $this->filters($request);
        $service = new AttendanceService();

        $rows = $service->rows($filters['branch_id'], $filters['from'], $filters['to'], $filters['staff_id']);

        return $this->view('admin/attendance/index', [
            'title'    => 'حضور و غیاب',
            'rows'     => $rows,
            'missing'  => $service->missing($filters['branch_id'], $filters['to']),
            'summary'  => $service->monthlySummary($filters['branch_id'], $filters['month']),
            'totals'   => $this->totals($rows),
            'filters'  => $filters,
            'statuses' => AttendanceService::STATUSES,
            'branches' => $this->branches(),
            'staff'    => $this->staffList($filters['branch_id']),
            'canChooseBranch' => $this->scopedBranchId() === null,
            'canEdit'  => can('staff.edit'),
        ]);
    }

    /** Administrative correction of one staff member's day. */
    public function save(Request $request): Response
    {
        $this->authorize('staff.edit');

        $staffId = (int)$request->int('staff_id', 0);
        $date    = Format::toEnglishDigits($request->str('work_date'));
        if ($staffId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->back('error', 'پرسنل یا تاریخ انتخاب‌شده معتبر نیست.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            $branch = (int)Database::instance()->scalar('SELECT branch_id FROM staff WHERE id = :s', ['s' => $staffId]);
            if ($branch !== $scoped) {
                return $this->back('error', 'این پرسنل در شعبه شما نیست.');
            }
        }

        try {
            (new AttendanceService())->saveRecord($staffId, $date, [
                'check_in'  => $request->str('check_in'),
                'check_out' => $request->str('check_out'),
                'status'    => strtoupper($request->str('status')),
                'notes'     => $request->str('notes'),
            ]);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        return $this->back('success', 'رکورد حضور و غیاب ذخیره شد.');
    }

    public function export(Request $request): Response
    {
        $this->authorize('staff.view');

        $filters = $this->filters($request);
        $rows    = (new AttendanceService())->rows($filters['branch_id'], $filters['from'], $filters['to'], $filters['staff_id']);

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                Jalali::format((string)$row['work_date'], 'Y/m/d'),
                (string)$row['staff_name'],
                (string)($row['branch_name'] ?? ''),
                $row['check_in'] ? date('H:i', strtotime((string)$row['check_in'])) : '',
                $row['check_out'] ? date('H:i', strtotime((string)$row['check_out'])) : '',
                AttendanceService::hours((int)$row['worked_minutes']),
                (string)(int)$row['late_minutes'],
                AttendanceService::STATUSES[$row['status']] ?? (string)$row['status'],
                (string)($row['notes'] ?? ''),
            ];
        }

        $csv = ExportService::csv($data, [
            'تاریخ', 'پرسنل', 'شعبه', 'ورود', 'خروج', 'کارکرد (ساعت:دقیقه)', 'تأخیر (دقیقه)', 'وضعیت', 'یادداشت',
        ]);

        return Response::download($csv, ExportService::filename('attendance'), 'text/csv; charset=UTF-8');
    }

    /* ------------------------------------------------------------------ */

    private function filters(Request $request): array
    {
        $from = Format::toEnglishDigits($request->str('from'));
        $to   = Format::toEnglishDigits($request->str('to'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d', strtotime('-6 days'));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if (strtotime($to) < strtotime($from)) {
            [$from, $to] = [$to, $from];
        }

        $month = $request->str('month');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m', strtotime($to));
        }

        $staffId = $request->int('staff_id');
        $branch  = $this->scopedBranchId();
        if ($branch === null) {
            $requested = $request->int('branch');
            $branch    = $requested !== null && $requested > 0 ? $requested : null;
        }

        return [
            'from'      => $from,
            'to'        => $to,
            'month'     => $month,
            'staff_id'  => $staffId !== null && $staffId > 0 ? $staffId : null,
            'branch_id' => $branch,
        ];
    }

    private function totals(array $rows): array
    {
        $worked = $late = $present = $absent = 0;
        foreach ($rows as $row) {
            $worked += (int)$row['worked_minutes'];
            $late   += (int)$row['late_minutes'];
            if (in_array($row['status'], ['PRESENT', 'LATE'], true)) {
                $present++;
            }
            if ($row['status'] === 'ABSENT') {
                $absent++;
            }
        }
        return [
            'records'        => count($rows),
            'worked_minutes' => $worked,
            'late_minutes'   => $late,
            'present'        => $present,
            'absent'         => $absent,
        ];
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }

    private function staffList(?int $branchId): array
    {
        $where  = 'deleted_at IS NULL';
        $params = [];
        if ($branchId !== null) {
            $where .= ' AND branch_id = :b';
            $params['b'] = $branchId;
        }
        return Database::instance()->select(
            "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staff WHERE {$where} ORDER BY first_name",
            $params
        );
    }
}
