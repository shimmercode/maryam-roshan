<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\Accounting\AutoPostService;
use App\Services\Accounting\LedgerService;
use App\Services\AuditService;
use App\Services\Platform\ModuleSchema;

/**
 * حسابداری دوطرفه — /admin/accounting
 *
 * پنج صفحه: داشبورد، دفتر روزنامه، دفتر معین، تراز آزمایشی و صورت‌های
 * مالی — به‌علاوه مدیریت دفتر حساب‌ها و دوره‌های مالی.
 *
 * قاعده‌ای که این کنترلر نمی‌شکند: هیچ مسیری سند ثبت‌شده را ویرایش یا حذف
 * نمی‌کند. اصلاح فقط از راه «سند معکوس» ممکن است.
 */
final class AccountingController extends BaseController
{
    /** داشبورد مالی. */
    public function index(Request $request): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        [$from, $to] = $this->range($request);
        $branch = $this->scopedBranchId();

        return $this->view('admin/accounting/index', [
            'title'    => 'حسابداری',
            'from'     => $from,
            'to'       => $to,
            'income'   => LedgerService::incomeStatement($from, $to, $branch),
            'balance'  => LedgerService::balanceSheet($to, $branch),
            'trial'    => LedgerService::trialBalance($from, $to, $branch),
            'pending'  => AutoPostService::pendingCount(),
            'recent'   => $this->recentEntries(10),
            'canPost'  => can('accounting.post'),
            'canManage' => can('accounting.manage'),
        ]);
    }

    /** دفتر روزنامه — فهرست اسناد. */
    public function entries(Request $request): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        [$from, $to] = $this->range($request);
        $source = strtoupper($request->str('source'));

        $where  = ["e.entry_date BETWEEN :f AND :t"];
        $params = ['f' => $from, 't' => $to];

        if ($source !== '') {
            $where[] = 'e.source = :s';
            $params['s'] = $source;
        }
        $branch = $this->scopedBranchId();
        if ($branch !== null) {
            $where[] = '(e.branch_id = :b OR e.branch_id IS NULL)';
            $params['b'] = $branch;
        }

        $sql = implode(' AND ', $where);
        $rows = Database::instance()->select(
            "SELECT e.*, TRIM(CONCAT(u.first_name, ' ', u.last_name)) AS creator_name
               FROM acc_entries e
               LEFT JOIN users u ON u.id = e.created_by
              WHERE {$sql}
              ORDER BY e.entry_date DESC, e.id DESC
              LIMIT 300",
            $params
        );

        return $this->view('admin/accounting/entries', [
            'title'   => 'دفتر روزنامه',
            'rows'    => $rows,
            'from'    => $from,
            'to'      => $to,
            'source'  => $source,
            'canPost' => can('accounting.post'),
        ]);
    }

    /** نمایش یک سند با آرتیکل‌هایش. */
    public function showEntry(Request $request, string $id): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        $db = Database::instance();
        $entry = $db->selectOne(
            "SELECT e.*, TRIM(CONCAT(u.first_name, ' ', u.last_name)) AS creator_name
               FROM acc_entries e
               LEFT JOIN users u ON u.id = e.created_by
              WHERE e.id = :i",
            ['i' => (int)$id]
        );
        if ($entry === null) {
            throw new BusinessException('سند یافت نشد.', 'ACC_ENTRY_NOT_FOUND', 404);
        }

        $lines = $db->select(
            "SELECT l.*, a.code, a.name AS account_name,
                    TRIM(CONCAT(COALESCE(c.first_name,''),' ',COALESCE(c.last_name,''))) AS customer_name,
                    TRIM(CONCAT(COALESCE(s.first_name,''),' ',COALESCE(s.last_name,''))) AS staff_name
               FROM acc_entry_lines l
               JOIN acc_accounts a ON a.id = l.account_id
               LEFT JOIN customers c ON c.id = l.customer_id
               LEFT JOIN staff s     ON s.id = l.staff_id
              WHERE l.entry_id = :i
              ORDER BY l.line_no",
            ['i' => (int)$id]
        );

        return $this->view('admin/accounting/entry', [
            'title'   => 'سند ' . (string)$entry['entry_no'],
            'entry'   => $entry,
            'lines'   => $lines,
            'canPost' => can('accounting.post'),
        ]);
    }

    /** فرم ثبت سند دستی. */
    public function createEntry(Request $request): Response
    {
        $this->authorize('accounting.post');
        ModuleSchema::ensure('accounting');

        return $this->view('admin/accounting/create', [
            'title'    => 'ثبت سند دستی',
            'accounts' => $this->postableAccounts(),
        ]);
    }

    /** ذخیره سند دستی. */
    public function storeEntry(Request $request): Response
    {
        $this->authorize('accounting.post');

        $lines = [];
        foreach ($request->arr('lines') as $row) {
            if (!is_array($row) || trim((string)($row['account'] ?? '')) === '') {
                continue;
            }
            $lines[] = [
                'account'     => (string)$row['account'],
                'debit'       => (float)str_replace(',', '', (string)($row['debit'] ?? 0)),
                'credit'      => (float)str_replace(',', '', (string)($row['credit'] ?? 0)),
                'description' => (string)($row['description'] ?? ''),
            ];
        }

        $id = LedgerService::post([
            'date'        => $request->str('entry_date', date('Y-m-d')),
            'description' => $request->str('description'),
            'source'      => 'MANUAL',
            'branch_id'   => $this->scopedBranchId(),
            'lines'       => $lines,
        ]);

        return $this->redirect('/admin/accounting/entries/' . $id, 'success', 'سند ثبت شد.');
    }

    /** خنثی‌سازی سند. */
    public function reverseEntry(Request $request, string $id): Response
    {
        $this->authorize('accounting.post');

        $reason = trim($request->str('reason'));
        if ($reason === '') {
            throw new BusinessException('دلیل خنثی‌سازی را وارد کنید.', 'ACC_REASON_REQUIRED', 422);
        }

        $newId = LedgerService::reverse((int)$id, $reason);

        return $this->redirect('/admin/accounting/entries/' . $newId, 'success',
            'سند معکوس ثبت شد. سند اصلی برای حسابرسی دست‌نخورده باقی ماند.');
    }

    /** دفتر معین یک حساب. */
    public function ledger(Request $request, string $id): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        [$from, $to] = $this->range($request);
        $account = Database::instance()->selectOne(
            'SELECT * FROM acc_accounts WHERE id = :i', ['i' => (int)$id]
        );
        if ($account === null) {
            throw new BusinessException('حساب یافت نشد.', 'ACC_ACCOUNT_NOT_FOUND', 404);
        }

        return $this->view('admin/accounting/ledger', [
            'title'    => 'دفتر معین — ' . (string)$account['name'],
            'account'  => $account,
            'rows'     => LedgerService::ledger((int)$id, $from, $to),
            'from'     => $from,
            'to'       => $to,
            'accounts' => $this->postableAccounts(),
        ]);
    }

    /** تراز آزمایشی. */
    public function trialBalance(Request $request): Response
    {
        $this->authorize('accounting.view');
        [$from, $to] = $this->range($request);

        return $this->view('admin/accounting/trial_balance', [
            'title' => 'تراز آزمایشی',
            'trial' => LedgerService::trialBalance($from, $to, $this->scopedBranchId()),
            'from'  => $from,
            'to'    => $to,
        ]);
    }

    /** صورت سود و زیان و ترازنامه. */
    public function statements(Request $request): Response
    {
        $this->authorize('accounting.view');
        [$from, $to] = $this->range($request);
        $branch = $this->scopedBranchId();

        return $this->view('admin/accounting/statements', [
            'title'   => 'صورت‌های مالی',
            'income'  => LedgerService::incomeStatement($from, $to, $branch),
            'balance' => LedgerService::balanceSheet($to, $branch),
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    /** دفتر حساب‌ها. */
    public function accounts(Request $request): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        return $this->view('admin/accounting/accounts', [
            'title'     => 'دفتر حساب‌ها',
            'accounts'  => Database::instance()->select(
                'SELECT * FROM acc_accounts ORDER BY code'
            ),
            'rules'     => Database::instance()->select(
                'SELECT * FROM acc_posting_rules ORDER BY event_code'
            ),
            'canManage' => can('accounting.manage'),
        ]);
    }

    /** افزودن حساب تازه. */
    public function storeAccount(Request $request): Response
    {
        $this->authorize('accounting.manage');
        ModuleSchema::ensure('accounting');

        $code = trim($request->str('code'));
        $name = trim($request->str('name'));
        $type = strtoupper($request->str('type'));

        if ($code === '' || $name === '') {
            throw new BusinessException('کد و نام حساب الزامی است.', 'ACC_FIELDS_REQUIRED', 422);
        }
        if (!in_array($type, ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'COGS', 'EXPENSE'], true)) {
            throw new BusinessException('نوع حساب نامعتبر است.', 'ACC_BAD_TYPE', 422);
        }

        $exists = Database::instance()->scalar(
            'SELECT id FROM acc_accounts WHERE code = :c', ['c' => $code]
        );
        if ($exists !== null) {
            throw new BusinessException('حسابی با این کد وجود دارد.', 'ACC_CODE_EXISTS', 422);
        }

        // ماهیت طبیعی از نوع حساب استنتاج می‌شود، نه از انتخاب کاربر —
        // دارایی بستانکار یا درآمد بدهکار، خطای مفهومی است.
        $normal = in_array($type, ['ASSET', 'COGS', 'EXPENSE'], true) ? 'DEBIT' : 'CREDIT';

        $id = Database::instance()->insert('acc_accounts', [
            'code'        => $code,
            'name'        => $name,
            'type'        => $type,
            'normal_side' => $normal,
            'is_postable' => $request->bool('is_postable', true) ? 1 : 0,
            'is_system'   => 0,
            'is_active'   => 1,
            'description' => $request->str('description') ?: null,
        ]);

        AuditService::log('ACC_ACCOUNT_CREATED', 'acc_accounts', $id, null,
            ['code' => $code, 'name' => $name, 'type' => $type]);

        return $this->back('success', 'حساب افزوده شد.');
    }

    /** ویرایش قاعده ثبت خودکار. */
    public function saveRule(Request $request, string $id): Response
    {
        $this->authorize('accounting.manage');
        ModuleSchema::ensure('accounting');

        Database::instance()->update('acc_posting_rules', [
            'debit_code'  => $request->str('debit_code') ?: null,
            'credit_code' => $request->str('credit_code') ?: null,
            'is_active'   => $request->bool('is_active') ? 1 : 0,
        ], 'id = :i', ['i' => (int)$id]);

        AuditService::log('ACC_RULE_UPDATED', 'acc_posting_rules', (int)$id, null,
            $request->only(['debit_code', 'credit_code', 'is_active']));

        return $this->back('success', 'قاعده ثبت به‌روزرسانی شد.');
    }

    /** ثبت اسناد جامانده. */
    public function backfill(Request $request): Response
    {
        $this->authorize('accounting.post');

        [$from, $to] = $this->range($request);
        $result = AutoPostService::backfill($from, $to);

        return $this->back('success', sprintf(
            'ثبت شد — فاکتور: %d، پرداخت: %d، سهم پرسنل: %d',
            $result['invoices'], $result['payments'], $result['commissions']
        ));
    }

    /* ------------------------------------------------------- دوره مالی --- */

    public function periods(Request $request): Response
    {
        $this->authorize('accounting.view');
        ModuleSchema::ensure('accounting');

        return $this->view('admin/accounting/periods', [
            'title'    => 'دوره‌های مالی',
            'periods'  => Database::instance()->select(
                'SELECT * FROM acc_periods ORDER BY start_date DESC'
            ),
            'canClose' => can('accounting.close'),
        ]);
    }

    public function storePeriod(Request $request): Response
    {
        $this->authorize('accounting.close');
        ModuleSchema::ensure('accounting');

        $code  = trim($request->str('code'));
        $start = $request->str('start_date');
        $end   = $request->str('end_date');

        if ($code === '' || $start === '' || $end === '') {
            throw new BusinessException('کد و بازه دوره الزامی است.', 'ACC_PERIOD_FIELDS', 422);
        }
        if (strtotime($end) < strtotime($start)) {
            throw new BusinessException('پایان دوره نمی‌تواند پیش از شروع آن باشد.', 'ACC_PERIOD_RANGE', 422);
        }

        $id = Database::instance()->insert('acc_periods', [
            'code'       => $code,
            'title'      => $request->str('title', $code),
            'start_date' => $start,
            'end_date'   => $end,
            'status'     => 'OPEN',
        ]);

        AuditService::log('ACC_PERIOD_CREATED', 'acc_periods', $id, null, ['code' => $code]);

        return $this->back('success', 'دوره مالی ایجاد شد.');
    }

    /**
     * بستن دوره.
     *
     * پیش از بستن، تراز بررسی می‌شود. بستن دوره‌ای که تراز نیست یعنی
     * قفل کردن یک خطا — دقیقاً کاری که نباید کرد.
     */
    public function closePeriod(Request $request, string $id): Response
    {
        $this->authorize('accounting.close');
        ModuleSchema::ensure('accounting');

        $period = Database::instance()->selectOne(
            'SELECT * FROM acc_periods WHERE id = :i', ['i' => (int)$id]
        );
        if ($period === null) {
            throw new BusinessException('دوره یافت نشد.', 'ACC_PERIOD_NOT_FOUND', 404);
        }

        $trial = LedgerService::trialBalance(
            (string)$period['start_date'],
            (string)$period['end_date']
        );
        if (!$trial['balanced']) {
            throw new BusinessException(
                'دفتر این دوره تراز نیست و بستن آن مجاز نیست. ابتدا اختلاف را پیدا کنید.',
                'ACC_PERIOD_UNBALANCED',
                422
            );
        }

        Database::instance()->update('acc_periods', [
            'status'    => 'CLOSED',
            'closed_at' => date('Y-m-d H:i:s'),
            'closed_by' => $this->userId(),
        ], 'id = :i', ['i' => (int)$id]);

        AuditService::log('ACC_PERIOD_CLOSED', 'acc_periods', (int)$id,
            ['status' => $period['status']], ['status' => 'CLOSED']);

        return $this->back('success', 'دوره مالی بسته شد و دیگر سند نمی‌پذیرد.');
    }

    /* --------------------------------------------------------- کمکی‌ها --- */

    /** @return array{0:string,1:string} */
    private function range(Request $request): array
    {
        $from = $request->str('from') ?: date('Y-m-01');
        $to   = $request->str('to')   ?: date('Y-m-d');
        return [$from, $to];
    }

    /** @return array<int,array<string,mixed>> */
    private function postableAccounts(): array
    {
        return Database::instance()->select(
            'SELECT id, code, name, type FROM acc_accounts
              WHERE is_postable = 1 AND is_active = 1 ORDER BY code'
        );
    }

    /** @return array<int,array<string,mixed>> */
    private function recentEntries(int $limit): array
    {
        try {
            return Database::instance()->select(
                'SELECT * FROM acc_entries ORDER BY id DESC LIMIT ' . max(1, $limit)
            );
        } catch (\Throwable) {
            return [];
        }
    }
}
