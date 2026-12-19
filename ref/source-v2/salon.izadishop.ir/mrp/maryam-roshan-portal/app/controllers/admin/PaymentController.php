<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Helpers\Jalali;
use App\Services\ExportService;
use App\Services\PaymentLedgerService;

/**
 * پرداخت‌ها — /admin/payments
 *
 * A read-only ledger over the `payments` table: who paid, how much, by which
 * method, against which invoice, and who recorded it. Recording a payment
 * itself happens in POS/invoices via PaymentService; nothing here writes.
 */
final class PaymentController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('finance.view');

        $filters = $this->filters($request);
        $ledger  = new PaymentLedgerService();
        $page    = $ledger->paginate($filters, $request->page());

        return $this->view('admin/payments/index', [
            'title'     => 'پرداخت‌ها',
            'filters'   => $filters,
            'rows'      => $page['data'],
            'page'      => $page['page'],
            'lastPage'  => $page['last_page'],
            'total'     => $page['total'],
            'totals'    => $ledger->totals($filters),
            'byMethod'  => $ledger->byMethod($filters),
            'todayNet'  => $ledger->today($filters['branch_id']),
            'methods'   => $ledger->methods(),
            'branches'  => $this->branches(),
            'types'     => PaymentLedgerService::TYPES,
            'statuses'  => PaymentLedgerService::STATUSES,
            'canChooseBranch' => $this->scopedBranchId() === null,
        ]);
    }

    /** Same filters, whole result set, Excel-friendly UTF-8 CSV. */
    public function export(Request $request): Response
    {
        $this->authorize('finance.view');

        $filters = $this->filters($request);
        $rows    = (new PaymentLedgerService())->all($filters);

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                (string)$r['payment_number'],
                Jalali::format((string)$r['paid_at'], 'Y/m/d H:i'),
                (string)($r['invoice_number'] ?? ''),
                trim((string)$r['first_name'] . ' ' . (string)$r['last_name']),
                (string)$r['mobile'],
                (string)($r['branch_name'] ?? ''),
                (string)($r['method_name'] ?? $r['method_slug']),
                PaymentLedgerService::TYPES[$r['type']] ?? (string)$r['type'],
                PaymentLedgerService::STATUSES[$r['status']] ?? (string)$r['status'],
                number_format((float)$r['amount'], 0, '.', ''),
                (string)($r['reference'] ?? ''),
                (string)($r['recorded_by'] ?? ''),
            ];
        }

        $csv = ExportService::csv($data, [
            'شماره پرداخت', 'تاریخ', 'شماره فاکتور', 'مشتری', 'موبایل', 'شعبه',
            'روش پرداخت', 'نوع', 'وضعیت', 'مبلغ (تومان)', 'کد پیگیری', 'ثبت‌کننده',
        ]);

        return Response::download($csv, ExportService::filename('payments'), 'text/csv; charset=UTF-8');
    }

    /* ------------------------------------------------------------------ */

    private function filters(Request $request): array
    {
        $from = Format::toEnglishDigits($request->str('from'));
        $to   = Format::toEnglishDigits($request->str('to'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if (strtotime($to) < strtotime($from)) {
            [$from, $to] = [$to, $from];
        }

        $branch = $this->scopedBranchId();
        if ($branch === null) {
            $requested = $request->int('branch');
            $branch    = $requested !== null && $requested > 0 ? $requested : null;
        }

        $method = trim($request->str('method'));
        $status = strtoupper(trim($request->str('status')));
        $type   = strtoupper(trim($request->str('type')));

        return [
            'from'      => $from,
            'to'        => $to,
            'branch_id' => $branch,
            'method'    => $method !== '' ? $method : null,
            'status'    => array_key_exists($status, PaymentLedgerService::STATUSES) ? $status : null,
            'type'      => array_key_exists($type, PaymentLedgerService::TYPES) ? $type : null,
            'search'    => mb_substr(trim($request->str('search')), 0, 80),
        ];
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
