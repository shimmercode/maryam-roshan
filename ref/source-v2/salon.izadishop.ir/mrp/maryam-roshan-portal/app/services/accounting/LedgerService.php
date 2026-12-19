<?php
declare(strict_types=1);

namespace App\Services\Accounting;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * دفتر کل — موتور ثبت سند دوطرفه.
 *
 * یک قاعده، بدون استثنا:
 *     مجموع بدهکار هر سند = مجموع بستانکار همان سند
 *
 * این قاعده اینجا و فقط اینجا تضمین می‌شود. هیچ کد دیگری اجازه ندارد
 * مستقیماً در `acc_entry_lines` بنویسد — چون آن‌وقت ترازِ نخوردن دفتر
 * ماه‌ها بعد و در بدترین لحظه کشف می‌شود.
 *
 * سه تصمیم طراحی که ارزش توضیح دارند:
 *
 *   ۱. سند ثبت‌شده هرگز ویرایش یا حذف نمی‌شود. اصلاح فقط با «سند معکوس»
 *      انجام می‌شود. این کندتر است ولی تنها راهی است که تاریخچه مالی
 *      قابل دفاع بماند — حسابرس باید بتواند ببیند چه چیزی اشتباه بود و
 *      چه کسی اصلاحش کرد.
 *
 *   ۲. ثبت تکراری با کلید یکتای `(source, source_table, source_id)` در
 *      سطح پایگاه داده مسدود می‌شود، نه با بررسی در کد. کد ممکن است دو
 *      بار اجرا شود (دو کلیک، دو درخواست همزمان)؛ محدودیت پایگاه داده نه.
 *
 *   ۳. هر ثبت داخل تراکنش است. سندی که نیمه‌کاره بماند، دفتر را خراب‌تر
 *      از سندی می‌کند که اصلاً ثبت نشده.
 */
final class LedgerService
{
    /**
     * ثبت یک سند حسابداری.
     *
     * @param array{
     *   date?:string, description:string, source?:string,
     *   source_table?:string|null, source_id?:int|null, branch_id?:int|null,
     *   lines:array<int,array{account:string, debit?:float, credit?:float,
     *                         description?:string, customer_id?:int|null,
     *                         staff_id?:int|null, branch_id?:int|null}>
     * } $entry
     *
     * @return int شناسه سند
     */
    public static function post(array $entry): int
    {
        ModuleSchema::ensure('accounting');
        $db = Database::instance();

        $date        = (string)($entry['date'] ?? date('Y-m-d'));
        $description = trim((string)($entry['description'] ?? ''));
        $source      = (string)($entry['source'] ?? 'MANUAL');
        $sourceTable = $entry['source_table'] ?? null;
        $sourceId    = isset($entry['source_id']) ? (int)$entry['source_id'] : null;

        if ($description === '') {
            throw new BusinessException('شرح سند الزامی است.', 'ACC_DESC_REQUIRED', 422);
        }

        $lines = self::normaliseLines($entry['lines'] ?? []);
        if (count($lines) < 2) {
            throw new BusinessException(
                'سند حسابداری حداقل به دو آرتیکل نیاز دارد.',
                'ACC_TOO_FEW_LINES',
                422
            );
        }

        $totalDebit  = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);

        // تراز نبودن یک خطای برنامه‌نویسی است، نه خطای کاربر — پس با پیام
        // دقیق و مبلغ اختلاف برمی‌گردد تا فوراً قابل ردیابی باشد.
        if (abs($totalDebit - $totalCredit) > 0.009) {
            throw new BusinessException(
                sprintf(
                    'سند تراز نیست: بدهکار %s، بستانکار %s، اختلاف %s.',
                    number_format($totalDebit),
                    number_format($totalCredit),
                    number_format(abs($totalDebit - $totalCredit))
                ),
                'ACC_UNBALANCED',
                422
            );
        }

        if ($totalDebit <= 0) {
            throw new BusinessException('سند با مبلغ صفر ثبت نمی‌شود.', 'ACC_ZERO_ENTRY', 422);
        }

        $period = self::periodFor($date);
        if ($period !== null && $period['status'] !== 'OPEN'
            && (bool)SettingsService::get('accounting_lock_closed_periods', true)) {
            throw new BusinessException(
                sprintf('دوره مالی «%s» بسته شده و سند جدید نمی‌پذیرد.', (string)$period['title']),
                'ACC_PERIOD_CLOSED',
                422
            );
        }

        // نگاشت کد حساب به شناسه — و رد کردن حساب کل. ثبت روی سرفصل،
        // خطای رایجی است که گزارش‌ها را بی‌معنی می‌کند.
        $accounts = self::resolveAccounts(array_column($lines, 'account'));

        $db->begin();
        try {
            $entryId = $db->insert('acc_entries', [
                'entry_no'     => self::nextEntryNo($date),
                'entry_date'   => $date,
                'period_id'    => $period['id'] ?? null,
                'branch_id'    => $entry['branch_id'] ?? null,
                'source'       => $source,
                'source_table' => $sourceTable,
                'source_id'    => $sourceId,
                'description'  => mb_substr($description, 0, 400),
                'total_debit'  => $totalDebit,
                'total_credit' => $totalCredit,
                'status'       => 'POSTED',
                'created_by'   => AuthService::id(),
            ]);

            $no = 1;
            foreach ($lines as $line) {
                $db->insert('acc_entry_lines', [
                    'entry_id'    => $entryId,
                    'account_id'  => $accounts[$line['account']],
                    'debit'       => $line['debit'],
                    'credit'      => $line['credit'],
                    'description' => $line['description'] !== '' ? mb_substr($line['description'], 0, 300) : null,
                    'customer_id' => $line['customer_id'],
                    'staff_id'    => $line['staff_id'],
                    'branch_id'   => $line['branch_id'] ?? ($entry['branch_id'] ?? null),
                    'line_no'     => $no++,
                ]);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();

            // برخورد با کلید یکتا یعنی این رویداد قبلاً سند خورده. این
            // خطا نیست — نتیجه درست است و نباید عملیات فراخواننده را
            // بشکند؛ شناسه سند موجود برگردانده می‌شود.
            if (self::isDuplicate($e) && $sourceTable !== null && $sourceId !== null) {
                $existing = $db->scalar(
                    'SELECT id FROM acc_entries
                      WHERE source = :s AND source_table = :t AND source_id = :i',
                    ['s' => $source, 't' => $sourceTable, 'i' => $sourceId]
                );
                if ($existing !== null) {
                    return (int)$existing;
                }
            }
            throw $e;
        }

        AuditService::log('ACC_ENTRY_POSTED', 'acc_entries', $entryId, null, [
            'source'      => $source,
            'amount'      => $totalDebit,
            'description' => $description,
        ]);

        return $entryId;
    }

    /**
     * ثبت سند بر پایه یک «قاعده ثبت» تعریف‌شده در پایگاه داده.
     *
     * این متد راه ترجیحی ثبت خودکار است: کدام حساب بدهکار و کدام بستانکار
     * شود، تصمیم حسابدار است نه ثابت برنامه. حسابدار می‌تواند از
     * `/admin/accounting/rules` آن را عوض کند بدون اینکه کد تغییر کند.
     *
     * @param array<string,mixed> $context
     */
    public static function postByRule(string $eventCode, float $amount, array $context = []): ?int
    {
        if ($amount <= 0) {
            return null;
        }
        ModuleSchema::ensure('accounting');

        $rule = Database::instance()->selectOne(
            'SELECT * FROM acc_posting_rules WHERE event_code = :e AND is_active = 1',
            ['e' => $eventCode]
        );
        if ($rule === null || empty($rule['debit_code']) || empty($rule['credit_code'])) {
            // قاعده‌ای که تعریف نشده، سند تولید نمی‌کند — ولی سکوت هم
            // نمی‌کند، چون یعنی یک رویداد مالی از دفتر جا مانده.
            \App\Core\Logger::error('Posting rule missing or incomplete', [
                'event' => $eventCode,
            ]);
            return null;
        }

        return self::post([
            'date'         => (string)($context['date'] ?? date('Y-m-d')),
            'description'  => (string)($context['description'] ?? $rule['title']),
            'source'       => (string)($context['source'] ?? 'MANUAL'),
            'source_table' => $context['source_table'] ?? null,
            'source_id'    => $context['source_id'] ?? null,
            'branch_id'    => $context['branch_id'] ?? null,
            'lines'        => [
                [
                    'account'     => (string)$rule['debit_code'],
                    'debit'       => $amount,
                    'description' => (string)($context['description'] ?? ''),
                    'customer_id' => $context['customer_id'] ?? null,
                    'staff_id'    => $context['staff_id'] ?? null,
                ],
                [
                    'account'     => (string)$rule['credit_code'],
                    'credit'      => $amount,
                    'description' => (string)($context['description'] ?? ''),
                    'customer_id' => $context['customer_id'] ?? null,
                    'staff_id'    => $context['staff_id'] ?? null,
                ],
            ],
        ]);
    }

    /**
     * سند معکوس — تنها راه مجاز اصلاح یک سند ثبت‌شده.
     *
     * سند اصلی دست‌نخورده می‌ماند و یک سند تازه با بدهکار/بستانکارِ
     * جابه‌جاشده ثبت می‌شود. دفتر پس از این عملیات همچنان تراز است و
     * حسابرس هر دو سند را می‌بیند.
     */
    public static function reverse(int $entryId, string $reason): int
    {
        ModuleSchema::ensure('accounting');
        $db = Database::instance();

        $entry = $db->selectOne('SELECT * FROM acc_entries WHERE id = :i', ['i' => $entryId]);
        if ($entry === null) {
            throw new BusinessException('سند یافت نشد.', 'ACC_ENTRY_NOT_FOUND', 404);
        }
        if ((string)$entry['status'] === 'REVERSED') {
            throw new BusinessException('این سند قبلاً خنثی شده است.', 'ACC_ALREADY_REVERSED', 422);
        }
        if (!empty($entry['reverses_id'])) {
            throw new BusinessException(
                'سند معکوس را نمی‌توان دوباره معکوس کرد.',
                'ACC_CANNOT_REVERSE_REVERSAL',
                422
            );
        }

        $lines = $db->select(
            'SELECT l.*, a.code FROM acc_entry_lines l
               JOIN acc_accounts a ON a.id = l.account_id
              WHERE l.entry_id = :i ORDER BY l.line_no',
            ['i' => $entryId]
        );

        $flipped = [];
        foreach ($lines as $l) {
            $flipped[] = [
                'account'     => (string)$l['code'],
                'debit'       => (float)$l['credit'],   // جابه‌جایی عمدی
                'credit'      => (float)$l['debit'],
                'description' => (string)($l['description'] ?? ''),
                'customer_id' => $l['customer_id'] !== null ? (int)$l['customer_id'] : null,
                'staff_id'    => $l['staff_id'] !== null ? (int)$l['staff_id'] : null,
                'branch_id'   => $l['branch_id'] !== null ? (int)$l['branch_id'] : null,
            ];
        }

        $newId = self::post([
            'date'        => date('Y-m-d'),
            'description' => 'خنثی‌سازی سند ' . $entry['entry_no'] . ' — ' . $reason,
            'source'      => 'ADJUSTMENT',
            'branch_id'   => $entry['branch_id'] !== null ? (int)$entry['branch_id'] : null,
            'lines'       => $flipped,
        ]);

        $db->update('acc_entries', ['reverses_id' => $entryId], 'id = :i', ['i' => $newId]);
        $db->update('acc_entries',
            ['status' => 'REVERSED', 'reversed_by_id' => $newId],
            'id = :i', ['i' => $entryId]);

        AuditService::log('ACC_ENTRY_REVERSED', 'acc_entries', $entryId,
            ['status' => $entry['status']],
            ['status' => 'REVERSED', 'reversal_id' => $newId, 'reason' => $reason]);

        return $newId;
    }

    /* ------------------------------------------------------- گزارش‌ها --- */

    /**
     * تراز آزمایشی — مجموع بدهکار و بستانکار هر حساب در یک بازه.
     *
     * @return array{rows:array<int,array<string,mixed>>, debit:float, credit:float, balanced:bool}
     */
    public static function trialBalance(string $from, string $to, ?int $branchId = null): array
    {
        ModuleSchema::ensure('accounting');

        $params = ['f' => $from, 't' => $to];
        $branchSql = '';
        if ($branchId !== null) {
            $branchSql = ' AND e.branch_id = :b';
            $params['b'] = $branchId;
        }

        $rows = Database::instance()->select(
            "SELECT a.id, a.code, a.name, a.type, a.normal_side,
                    COALESCE(SUM(l.debit), 0)  AS debit,
                    COALESCE(SUM(l.credit), 0) AS credit
               FROM acc_accounts a
               JOIN acc_entry_lines l ON l.account_id = a.id
               JOIN acc_entries e     ON e.id = l.entry_id
              WHERE e.status = 'POSTED'
                AND e.entry_date BETWEEN :f AND :t {$branchSql}
              GROUP BY a.id, a.code, a.name, a.type, a.normal_side
              HAVING debit <> 0 OR credit <> 0
              ORDER BY a.code",
            $params
        );

        $totalDebit = $totalCredit = 0.0;
        foreach ($rows as &$r) {
            $d = (float)$r['debit'];
            $c = (float)$r['credit'];
            $totalDebit  += $d;
            $totalCredit += $c;
            // مانده بر پایه ماهیت طبیعی حساب
            $r['balance'] = $r['normal_side'] === 'DEBIT' ? $d - $c : $c - $d;
        }
        unset($r);

        return [
            'rows'     => $rows,
            'debit'    => round($totalDebit, 2),
            'credit'   => round($totalCredit, 2),
            'balanced' => abs($totalDebit - $totalCredit) < 0.01,
        ];
    }

    /**
     * صورت سود و زیان.
     *
     * @return array<string,mixed>
     */
    public static function incomeStatement(string $from, string $to, ?int $branchId = null): array
    {
        $tb = self::trialBalance($from, $to, $branchId);

        $group = ['REVENUE' => [], 'COGS' => [], 'EXPENSE' => []];
        $sum   = ['REVENUE' => 0.0, 'COGS' => 0.0, 'EXPENSE' => 0.0];

        foreach ($tb['rows'] as $r) {
            $t = (string)$r['type'];
            if (!isset($group[$t])) {
                continue;
            }
            $group[$t][] = $r;
            $sum[$t] += (float)$r['balance'];
        }

        $gross = $sum['REVENUE'] - $sum['COGS'];

        return [
            'revenue'       => $group['REVENUE'],
            'cogs'          => $group['COGS'],
            'expense'       => $group['EXPENSE'],
            'total_revenue' => round($sum['REVENUE'], 2),
            'total_cogs'    => round($sum['COGS'], 2),
            'total_expense' => round($sum['EXPENSE'], 2),
            'gross_profit'  => round($gross, 2),
            'net_profit'    => round($gross - $sum['EXPENSE'], 2),
            'margin'        => $sum['REVENUE'] > 0
                ? round(($gross - $sum['EXPENSE']) / $sum['REVENUE'] * 100, 1) : 0.0,
        ];
    }

    /**
     * ترازنامه در یک تاریخ.
     *
     * @return array<string,mixed>
     */
    public static function balanceSheet(string $asOf, ?int $branchId = null): array
    {
        // ترازنامه انباشته است: از ابتدای تاریخ تا تاریخ مورد نظر.
        $tb = self::trialBalance('1900-01-01', $asOf, $branchId);

        $group = ['ASSET' => [], 'LIABILITY' => [], 'EQUITY' => []];
        $sum   = ['ASSET' => 0.0, 'LIABILITY' => 0.0, 'EQUITY' => 0.0];
        $pl    = ['REVENUE' => 0.0, 'COGS' => 0.0, 'EXPENSE' => 0.0];

        foreach ($tb['rows'] as $r) {
            $t = (string)$r['type'];
            if (isset($group[$t])) {
                $group[$t][] = $r;
                $sum[$t] += (float)$r['balance'];
            } elseif (isset($pl[$t])) {
                $pl[$t] += (float)$r['balance'];
            }
        }

        // سود دوره جاری هنوز به «سود انباشته» منتقل نشده، اما در ترازنامه
        // باید دیده شود وگرنه دو طرف برابر نمی‌شوند.
        $currentProfit = $pl['REVENUE'] - $pl['COGS'] - $pl['EXPENSE'];
        $totalEquity   = $sum['EQUITY'] + $currentProfit;

        return [
            'assets'          => $group['ASSET'],
            'liabilities'     => $group['LIABILITY'],
            'equity'          => $group['EQUITY'],
            'total_assets'    => round($sum['ASSET'], 2),
            'total_liabilities' => round($sum['LIABILITY'], 2),
            'current_profit'  => round($currentProfit, 2),
            'total_equity'    => round($totalEquity, 2),
            'balanced'        => abs($sum['ASSET'] - ($sum['LIABILITY'] + $totalEquity)) < 0.01,
        ];
    }

    /**
     * دفتر معین یک حساب — گردش و مانده تجمعی.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function ledger(int $accountId, string $from, string $to): array
    {
        ModuleSchema::ensure('accounting');

        $account = Database::instance()->selectOne(
            'SELECT * FROM acc_accounts WHERE id = :i', ['i' => $accountId]
        );
        if ($account === null) {
            throw new BusinessException('حساب یافت نشد.', 'ACC_ACCOUNT_NOT_FOUND', 404);
        }

        // مانده ابتدای دوره: هر چه پیش از تاریخ شروع ثبت شده.
        $opening = Database::instance()->selectOne(
            "SELECT COALESCE(SUM(l.debit), 0) AS d, COALESCE(SUM(l.credit), 0) AS c
               FROM acc_entry_lines l
               JOIN acc_entries e ON e.id = l.entry_id
              WHERE l.account_id = :a AND e.status = 'POSTED' AND e.entry_date < :f",
            ['a' => $accountId, 'f' => $from]
        ) ?: ['d' => 0, 'c' => 0];

        $running = $account['normal_side'] === 'DEBIT'
            ? (float)$opening['d'] - (float)$opening['c']
            : (float)$opening['c'] - (float)$opening['d'];

        $rows = Database::instance()->select(
            "SELECT l.*, e.entry_no, e.entry_date, e.description AS entry_description, e.source
               FROM acc_entry_lines l
               JOIN acc_entries e ON e.id = l.entry_id
              WHERE l.account_id = :a AND e.status = 'POSTED'
                AND e.entry_date BETWEEN :f AND :t
              ORDER BY e.entry_date, e.id, l.line_no",
            ['a' => $accountId, 'f' => $from, 't' => $to]
        );

        foreach ($rows as &$r) {
            $running += $account['normal_side'] === 'DEBIT'
                ? (float)$r['debit'] - (float)$r['credit']
                : (float)$r['credit'] - (float)$r['debit'];
            $r['running_balance'] = round($running, 2);
        }
        unset($r);

        return $rows;
    }

    /* --------------------------------------------------------- کمکی‌ها --- */

    /**
     * پاک‌سازی و اعتبارسنجی آرتیکل‌ها.
     *
     * @param  array<int,mixed> $input
     * @return array<int,array<string,mixed>>
     */
    private static function normaliseLines(array $input): array
    {
        $out = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                continue;
            }
            $account = trim((string)($row['account'] ?? ''));
            $debit   = round((float)($row['debit'] ?? 0), 2);
            $credit  = round((float)($row['credit'] ?? 0), 2);

            if ($account === '' || ($debit <= 0 && $credit <= 0)) {
                continue;
            }

            // یک سطر یا بدهکار است یا بستانکار. سطری با هر دو مقدار،
            // نشانه خطای منطقی در کد فراخواننده است و پذیرفته نمی‌شود.
            if ($debit > 0 && $credit > 0) {
                throw new BusinessException(
                    'هر آرتیکل باید یا بدهکار باشد یا بستانکار، نه هر دو.',
                    'ACC_LINE_BOTH_SIDES',
                    422
                );
            }

            $out[] = [
                'account'     => $account,
                'debit'       => $debit,
                'credit'      => $credit,
                'description' => trim((string)($row['description'] ?? '')),
                'customer_id' => isset($row['customer_id']) && $row['customer_id'] !== null
                    ? (int)$row['customer_id'] : null,
                'staff_id'    => isset($row['staff_id']) && $row['staff_id'] !== null
                    ? (int)$row['staff_id'] : null,
                'branch_id'   => isset($row['branch_id']) && $row['branch_id'] !== null
                    ? (int)$row['branch_id'] : null,
            ];
        }
        return $out;
    }

    /**
     * کد حساب → شناسه، با رد کردن حساب کل و حساب غیرفعال.
     *
     * @param  array<int,string> $codes
     * @return array<string,int>
     */
    private static function resolveAccounts(array $codes): array
    {
        $codes = array_values(array_unique($codes));
        $in    = implode(',', array_fill(0, count($codes), '?'));

        $rows = Database::instance()->select(
            "SELECT id, code, is_postable, is_active FROM acc_accounts WHERE code IN ({$in})",
            $codes
        );

        $map = [];
        foreach ($rows as $r) {
            if ((int)$r['is_active'] !== 1) {
                throw new BusinessException(
                    sprintf('حساب %s غیرفعال است و سند نمی‌پذیرد.', (string)$r['code']),
                    'ACC_ACCOUNT_INACTIVE',
                    422
                );
            }
            if ((int)$r['is_postable'] !== 1) {
                throw new BusinessException(
                    sprintf('حساب %s یک سرفصل کل است و مستقیماً سند نمی‌پذیرد.', (string)$r['code']),
                    'ACC_ACCOUNT_NOT_POSTABLE',
                    422
                );
            }
            $map[(string)$r['code']] = (int)$r['id'];
        }

        foreach ($codes as $c) {
            if (!isset($map[$c])) {
                throw new BusinessException(
                    sprintf('حساب با کد %s در دفتر حساب‌ها تعریف نشده است.', $c),
                    'ACC_ACCOUNT_NOT_FOUND',
                    422
                );
            }
        }

        return $map;
    }

    /** شماره سند بعدی — JE-1405-000123 */
    private static function nextEntryNo(string $date): string
    {
        $prefix = (string)SettingsService::get('accounting_entry_prefix', 'JE');

        // سال شمسی در شماره سند می‌آید چون گزارش‌های مالی سالن با تقویم
        // جلالی بسته می‌شوند؛ خود تاریخ اما میلادی ذخیره می‌شود.
        $ts   = strtotime($date) ?: time();
        $year = \App\Helpers\Jalali::toJalali(
            (int)date('Y', $ts),
            (int)date('n', $ts),
            (int)date('j', $ts)
        )[0];

        $last = Database::instance()->scalar(
            "SELECT entry_no FROM acc_entries
              WHERE entry_no LIKE :p ORDER BY id DESC LIMIT 1",
            ['p' => $prefix . '-' . $year . '-%']
        );

        $seq = 1;
        if ($last !== null && preg_match('/-(\d+)$/', (string)$last, $m)) {
            $seq = (int)$m[1] + 1;
        }

        return sprintf('%s-%s-%06d', $prefix, $year, $seq);
    }

    /** دوره مالی شامل یک تاریخ. */
    private static function periodFor(string $date): ?array
    {
        return Database::instance()->selectOne(
            'SELECT * FROM acc_periods WHERE :d BETWEEN start_date AND end_date LIMIT 1',
            ['d' => $date]
        );
    }

    /** آیا این خطا، برخورد با کلید یکتاست؟ */
    private static function isDuplicate(\Throwable $e): bool
    {
        return str_contains($e->getMessage(), '1062')
            || stripos($e->getMessage(), 'duplicate') !== false;
    }
}
