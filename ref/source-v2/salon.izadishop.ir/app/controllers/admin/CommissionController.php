<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Helpers\Jalali;
use App\Services\CommissionPeriodService;
use App\Services\ExportService;

/**
 * پورسانت — /admin/commission
 *
 * Reads back the commission rows that CommissionService already stored when
 * each invoice was issued (amount + calc_type + calc_value are frozen on the
 * row, so later rule edits never rewrite history), grouped per staff member
 * per YYYY-MM period, and lets a manager settle a period.
 */
final class CommissionController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('finance.view');

        $service  = new CommissionPeriodService();
        $period   = $this->period($request, $service);
        $branchId = $this->branchFilter($request);

        return $this->view('admin/commission/index', [
            'title'      => 'پورسانت',
            'period'     => $period,
            'periods'    => $service->periods(),
            'branchId'   => $branchId,
            'branches'   => $this->branches(),
            'rows'       => $service->staffRows($period, $branchId),
            'totals'     => $service->totals($period, $branchId),
            'rules'      => $service->activeRules(),
            'canSettle'  => can('commissions.manage'),
            'canChooseBranch' => $this->scopedBranchId() === null,
        ]);
    }

    /** One staff member's line items for the period. */
    public function show(Request $request, string $id): Response
    {
        $this->authorize('finance.view');

        $service = new CommissionPeriodService();
        $staff   = $service->staff((int)$id);
        if ($staff === null) {
            $this->notFound('پرسنل موردنظر یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        $period = $this->period($request, $service);

        return $this->view('admin/commission/show', [
            'title'     => 'پورسانت ' . trim((string)$staff['first_name'] . ' ' . (string)$staff['last_name']),
            'staff'     => $staff,
            'period'    => $period,
            'periods'   => $service->periods(),
            'summary'   => $service->staffSummary((int)$staff['id'], $period),
            'lines'     => $service->lines((int)$staff['id'], $period),
            'canSettle' => can('commissions.manage') && $scoped === null,
        ]);
    }

    /** Mark every unsettled commission row of one staff/period as PAID. */
    public function settle(Request $request): Response
    {
        $this->authorize('commissions.manage');

        $service = new CommissionPeriodService();
        $staffId = (int)($request->int('staff_id') ?? 0);
        $period  = Format::toEnglishDigits(trim($request->str('period')));

        if ($staffId <= 0 || !preg_match('/^\d{4}-\d{2}$/', $period)) {
            return $this->back('error', 'پرسنل یا دوره انتخاب‌شده معتبر نیست.');
        }
        if ($service->staff($staffId) === null) {
            return $this->back('error', 'پرسنل موردنظر یافت نشد.');
        }

        $settled = $service->settle($staffId, $period);
        if ($settled === 0) {
            return $this->back('warning', 'در این دوره پورسانت تسویه‌نشده‌ای برای این پرسنل وجود ندارد.');
        }

        return $this->back('success', 'تعداد ' . fa($settled) . ' ردیف پورسانت این دوره تسویه شد.');
    }

    public function export(Request $request): Response
    {
        $this->authorize('finance.view');

        $service = new CommissionPeriodService();
        $period  = $this->period($request, $service);
        $rows    = $service->staffRows($period, $this->branchFilter($request));

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                (string)$r['code'],
                trim((string)$r['first_name'] . ' ' . (string)$r['last_name']),
                (string)($r['branch_name'] ?? ''),
                Jalali::format($period . '-01', 'Y/m'),
                (string)(int)$r['items'],
                number_format((float)$r['sales'], 0, '.', ''),
                number_format((float)$r['commission'], 0, '.', ''),
                number_format((float)$r['paid'], 0, '.', ''),
                number_format((float)$r['unsettled'], 0, '.', ''),
                (string)$r['rate'],
            ];
        }

        $csv = ExportService::csv($data, [
            'کد پرسنلی', 'پرسنل', 'شعبه', 'دوره', 'تعداد ردیف',
            'فروش (تومان)', 'پورسانت (تومان)', 'تسویه‌شده', 'تسویه‌نشده', 'نرخ مؤثر (٪)',
        ]);

        return Response::download($csv, ExportService::filename('commission-' . $period), 'text/csv; charset=UTF-8');
    }

    /* ------------------------------------------------------------------ */

    /** Requested YYYY-MM, else the newest period that has data, else now. */
    private function period(Request $request, CommissionPeriodService $service): string
    {
        $period = Format::toEnglishDigits(trim($request->str('period')));
        if (preg_match('/^\d{4}-\d{2}$/', $period)) {
            return $period;
        }
        $known = $service->periods(1);
        return $known[0] ?? date('Y-m');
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
