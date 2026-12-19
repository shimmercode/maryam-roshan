<?php
declare(strict_types=1);

namespace App\Services\Accounting;

use App\Core\Database;
use App\Core\Logger;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * پل میان عملیات روزمره و دفتر کل.
 *
 * هر رویداد مالی سالن — فاکتور، پرداخت، استرداد، پورسانت، خرید، مصرف
 * انبار — اینجا به سند حسابداری ترجمه می‌شود.
 *
 * چرا یک کلاس جدا و نه فراخوانی مستقیم `LedgerService` از دل
 * `InvoiceService`: حسابداری نباید در مسیر بحرانی فروش بنشیند. اگر ثبت
 * سند به هر دلیلی شکست بخورد، **فاکتور باید صادر شود**. پذیرشی که وسط
 * تسویه با خطای حسابداری روبه‌رو شود، مشتری را معطل می‌کند.
 *
 * بنابراین هر متد اینجا:
 *   - خطا را می‌بلعد و در لاگ ثبت می‌کند (هرگز throw نمی‌کند)
 *   - در برابر فراخوانی دوباره ایمن است (کلید یکتای منبع در دفتر کل)
 *   - اگر حسابداری خاموش باشد، بی‌سروصدا کاری نمی‌کند
 *
 * اسناد جامانده با `backfill()` بعداً قابل ثبت‌اند — دفتر ناقص بهتر از
 * فروش ازدست‌رفته است، و هیچ‌کدام دائمی نیست.
 */
final class AutoPostService
{
    public static function enabled(): bool
    {
        try {
            return (bool)SettingsService::get('accounting_enabled', true)
                && (bool)SettingsService::get('accounting_auto_post', true);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * آماده‌سازی امن پیش از هر ثبت خودکار.
     *
     * دو شرط باید برقرار باشد و هیچ‌کدام نباید عملیات فروش را بشکند:
     *   ۱. ماژول فعال باشد؛
     *   ۲. جداول حسابداری واقعاً ساخته شده باشند.
     *
     * شرط دوم اهمیت دارد چون ensure() داخل تراکنش عمداً کاری نمی‌کند (DDL
     * در MySQL تراکنش را می‌شکند). در آن حالت اینجا false برمی‌گردد، فاکتور
     * سالم صادر می‌شود، و سند بعداً با backfill() ثبت می‌گردد.
     */
    private static function preflight(): bool
    {
        if (!self::enabled()) {
            return false;
        }
        try {
            ModuleSchema::ensure('accounting');
            return ModuleSchema::isReady('accounting');
        } catch (\Throwable $e) {
            Logger::warning('Accounting preflight failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * صدور فاکتور → شناسایی درآمد.
     *
     * سند چند سطری است چون یک فاکتور چند جزء دارد که هرکدام حساب خودش را
     * می‌خواهد: درآمد، تخفیف (کاهنده درآمد، نه هزینه) و مالیات (بدهی به
     * سازمان مالیاتی، نه درآمد سالن).
     *
     *   بدهکار: حساب دریافتنی مشتری      = مبلغ کل فاکتور
     *   بدهکار: تخفیفات اعطایی           = تخفیف
     *   بستانکار: درآمد خدمات            = جمع پیش از تخفیف
     *   بستانکار: مالیات پرداختنی        = مالیات
     */
    public static function invoice(int $invoiceId): ?int
    {
        if (!self::preflight()) {
            return null;
        }

        try {
            $inv = Database::instance()->selectOne(
                'SELECT * FROM invoices WHERE id = :i', ['i' => $invoiceId]
            );
            if ($inv === null || (string)$inv['status'] !== 'ISSUED') {
                return null;
            }

            $subtotal = (float)$inv['subtotal'];
            $discount = (float)$inv['discount_amount'] + (float)$inv['loyalty_discount'];
            $tax      = (float)$inv['tax_amount'];
            $total    = (float)$inv['total'];

            if ($total <= 0) {
                return null;
            }

            $lines = [
                [
                    'account'     => '1110',   // حساب‌های دریافتنی
                    'debit'       => $total,
                    'description' => 'فاکتور ' . $inv['invoice_number'],
                    'customer_id' => (int)$inv['customer_id'],
                ],
            ];

            if ($discount > 0) {
                $lines[] = [
                    'account'     => '4190',   // تخفیفات اعطایی
                    'debit'       => $discount,
                    'description' => 'تخفیف فاکتور ' . $inv['invoice_number'],
                    'customer_id' => (int)$inv['customer_id'],
                ];
            }

            $lines[] = [
                'account'     => '4101',       // درآمد خدمات
                'credit'      => $subtotal,
                'description' => 'درآمد فاکتور ' . $inv['invoice_number'],
                'customer_id' => (int)$inv['customer_id'],
                'staff_id'    => $inv['staff_id'] !== null ? (int)$inv['staff_id'] : null,
            ];

            if ($tax > 0) {
                $lines[] = [
                    'account'     => '2103',   // مالیات پرداختنی
                    'credit'      => $tax,
                    'description' => 'مالیات فاکتور ' . $inv['invoice_number'],
                ];
            }

            return LedgerService::post([
                'date'         => (string)$inv['issue_date'],
                'description'  => 'صدور فاکتور ' . $inv['invoice_number'],
                'source'       => 'INVOICE',
                'source_table' => 'invoices',
                'source_id'    => $invoiceId,
                'branch_id'    => (int)$inv['branch_id'],
                'lines'        => $lines,
            ]);
        } catch (\Throwable $e) {
            return self::swallow('invoice', $invoiceId, $e);
        }
    }

    /**
     * دریافت وجه → تسویه حساب دریافتنی.
     *
     * حساب بدهکار به روش پرداخت بستگی دارد: صندوق، بانک، کارت‌خوان یا
     * درگاه. شارژ کیف پول استثناست — آنجا پول وارد شده اما خدمتی ارائه
     * نشده، پس درآمد نیست، **بدهی** است.
     */
    public static function payment(int $paymentId): ?int
    {
        if (!self::preflight()) {
            return null;
        }

        try {
            $pay = Database::instance()->selectOne(
                'SELECT * FROM payments WHERE id = :i', ['i' => $paymentId]
            );
            if ($pay === null || (string)$pay['status'] !== 'SUCCESS') {
                return null;
            }

            $amount = (float)$pay['amount'];
            if ($amount <= 0) {
                return null;
            }

            $type = (string)$pay['type'];
            $ctx  = [
                'date'         => date('Y-m-d', strtotime((string)$pay['paid_at'])),
                'source'       => $type === 'REFUND' ? 'REFUND' : 'PAYMENT',
                'source_table' => 'payments',
                'source_id'    => $paymentId,
                'branch_id'    => $pay['branch_id'] !== null ? (int)$pay['branch_id'] : null,
                'customer_id'  => (int)$pay['customer_id'],
            ];

            if ($type === 'REFUND') {
                $ctx['description'] = 'استرداد وجه ' . $pay['payment_number'];
                return LedgerService::postByRule('refund.cash', $amount, $ctx);
            }

            if ($type === 'WALLET_TOPUP') {
                $ctx['description'] = 'شارژ کیف پول ' . $pay['payment_number'];
                return LedgerService::postByRule('wallet.topup', $amount, $ctx);
            }

            $rule = match (strtoupper((string)$pay['method_slug'])) {
                'CARD', 'POS'       => 'payment.card',
                'TRANSFER', 'BANK'  => 'payment.transfer',
                'ONLINE', 'GATEWAY' => 'payment.online',
                'WALLET'            => 'payment.wallet',
                default             => 'payment.cash',
            };

            $ctx['description'] = 'دریافت وجه ' . $pay['payment_number'];
            return LedgerService::postByRule($rule, $amount, $ctx);
        } catch (\Throwable $e) {
            return self::swallow('payment', $paymentId, $e);
        }
    }

    /**
     * شناسایی سهم پرسنل.
     *
     * نکته حسابداری: سهم مشارکت پرسنل در لحظه **تعهد** شناسایی می‌شود، نه
     * در لحظه پرداخت. تا وقتی پرداخت نشده، بدهی سالن است. این تفاوت باعث
     * می‌شود سود دوره واقعی باشد نه خوش‌بینانه.
     */
    public static function commission(int $commissionId): ?int
    {
        if (!self::preflight()) {
            return null;
        }

        try {
            $com = Database::instance()->selectOne(
                'SELECT * FROM commissions WHERE id = :i', ['i' => $commissionId]
            );
            if ($com === null || (float)$com['amount'] <= 0) {
                return null;
            }
            if (!in_array((string)$com['status'], ['APPROVED', 'PAID'], true)) {
                return null;
            }

            return LedgerService::postByRule('commission.accrue', (float)$com['amount'], [
                'date'         => date('Y-m-d', strtotime((string)$com['created_at'])),
                'description'  => 'سهم پرسنل — دوره ' . (string)($com['period'] ?? ''),
                'source'       => 'COMMISSION',
                'source_table' => 'commissions',
                'source_id'    => $commissionId,
                'staff_id'     => (int)$com['staff_id'],
            ]);
        } catch (\Throwable $e) {
            return self::swallow('commission', $commissionId, $e);
        }
    }

    /** رسید کالا از تأمین‌کننده → افزایش موجودی و بدهی. */
    public static function goodsReceipt(int $receiptId): ?int
    {
        if (!self::preflight()) {
            return null;
        }

        try {
            $row = Database::instance()->selectOne(
                'SELECT gr.*, po.total, po.branch_id, po.supplier_id
                   FROM goods_receipts gr
                   JOIN purchase_orders po ON po.id = gr.po_id
                  WHERE gr.id = :i',
                ['i' => $receiptId]
            );
            if ($row === null || (float)$row['total'] <= 0) {
                return null;
            }

            return LedgerService::postByRule('purchase.receive', (float)$row['total'], [
                'date'         => date('Y-m-d', strtotime((string)$row['received_at'])),
                'description'  => 'رسید کالا — سفارش خرید ' . (string)$row['po_id'],
                'source'       => 'PURCHASE',
                'source_table' => 'goods_receipts',
                'source_id'    => $receiptId,
                'branch_id'    => $row['branch_id'] !== null ? (int)$row['branch_id'] : null,
            ]);
        } catch (\Throwable $e) {
            return self::swallow('goods_receipt', $receiptId, $e);
        }
    }

    /**
     * مصرف مواد در خدمت → انتقال از موجودی به بهای تمام‌شده.
     *
     * این همان چیزی است که «سود ناخالص» را واقعی می‌کند: بدون آن، مواد
     * مصرف‌شده هنوز به‌عنوان دارایی در ترازنامه می‌ماند و سود بیش از
     * واقع نشان داده می‌شود.
     */
    public static function inventoryConsumption(int $transactionId): ?int
    {
        if (!self::preflight()) {
            return null;
        }

        try {
            $tx = Database::instance()->selectOne(
                'SELECT * FROM inventory_transactions WHERE id = :i', ['i' => $transactionId]
            );
            if ($tx === null) {
                return null;
            }

            $type = (string)$tx['type'];
            if (!in_array($type, ['CONSUME', 'OUT', 'WASTE'], true)) {
                return null;
            }

            // ارزش مصرف = تعداد × بهای واحد. اگر بهای واحد ثبت نشده باشد،
            // سند تولید نمی‌کنیم — سند با مبلغ حدسی بدتر از نبود سند است.
            $cost = (float)($tx['unit_cost'] ?? 0) * abs((float)($tx['quantity'] ?? 0));
            if ($cost <= 0) {
                return null;
            }

            $rule = $type === 'WASTE' ? 'inventory.waste' : 'inventory.consume';

            return LedgerService::postByRule($rule, $cost, [
                'date'         => date('Y-m-d', strtotime((string)$tx['created_at'])),
                'description'  => $type === 'WASTE' ? 'ضایعات انبار' : 'مصرف مواد در خدمت',
                'source'       => 'INVENTORY',
                'source_table' => 'inventory_transactions',
                'source_id'    => $transactionId,
                'branch_id'    => $tx['branch_id'] !== null ? (int)$tx['branch_id'] : null,
            ]);
        } catch (\Throwable $e) {
            return self::swallow('inventory', $transactionId, $e);
        }
    }

    /**
     * ثبت اسناد جامانده.
     *
     * لازم است چون: (الف) حسابداری ممکن است بعداً روشن شده باشد،
     * (ب) یک ثبت خودکار ممکن است به‌خاطر خطای گذرا نرسیده باشد.
     * تکرار بی‌خطر است — کلید یکتای منبع در دفتر کل مانع سند دوباره است.
     *
     * @return array<string,int> تعداد اسناد ثبت‌شده به تفکیک نوع
     */
    public static function backfill(string $from, string $to): array
    {
        ModuleSchema::ensure('accounting');
        $db = Database::instance();
        $result = ['invoices' => 0, 'payments' => 0, 'commissions' => 0];

        $invoices = $db->select(
            "SELECT i.id FROM invoices i
               LEFT JOIN acc_entries e
                      ON e.source_table = 'invoices' AND e.source_id = i.id
              WHERE i.status = 'ISSUED' AND i.issue_date BETWEEN :f AND :t
                AND e.id IS NULL
              ORDER BY i.issue_date LIMIT 2000",
            ['f' => $from, 't' => $to]
        );
        foreach ($invoices as $r) {
            if (self::invoice((int)$r['id']) !== null) {
                $result['invoices']++;
            }
        }

        $payments = $db->select(
            "SELECT p.id FROM payments p
               LEFT JOIN acc_entries e
                      ON e.source_table = 'payments' AND e.source_id = p.id
              WHERE p.status = 'SUCCESS' AND DATE(p.paid_at) BETWEEN :f AND :t
                AND e.id IS NULL
              ORDER BY p.paid_at LIMIT 2000",
            ['f' => $from, 't' => $to]
        );
        foreach ($payments as $r) {
            if (self::payment((int)$r['id']) !== null) {
                $result['payments']++;
            }
        }

        $commissions = $db->select(
            "SELECT c.id FROM commissions c
               LEFT JOIN acc_entries e
                      ON e.source_table = 'commissions' AND e.source_id = c.id
              WHERE c.status IN ('APPROVED', 'PAID')
                AND DATE(c.created_at) BETWEEN :f AND :t
                AND e.id IS NULL
              ORDER BY c.created_at LIMIT 2000",
            ['f' => $from, 't' => $to]
        );
        foreach ($commissions as $r) {
            if (self::commission((int)$r['id']) !== null) {
                $result['commissions']++;
            }
        }

        return $result;
    }

    /**
     * رویدادهای مالی که سند نخورده‌اند.
     *
     * صفحه حسابداری این عدد را نشان می‌دهد تا «دفتر ناقص» پنهان نماند.
     *
     * @return array<string,int>
     */
    public static function pendingCount(): array
    {
        try {
            ModuleSchema::ensure('accounting');
            $db = Database::instance();

            return [
                'invoices' => (int)$db->scalar(
                    "SELECT COUNT(*) FROM invoices i
                       LEFT JOIN acc_entries e ON e.source_table = 'invoices' AND e.source_id = i.id
                      WHERE i.status = 'ISSUED' AND e.id IS NULL"
                ),
                'payments' => (int)$db->scalar(
                    "SELECT COUNT(*) FROM payments p
                       LEFT JOIN acc_entries e ON e.source_table = 'payments' AND e.source_id = p.id
                      WHERE p.status = 'SUCCESS' AND e.id IS NULL"
                ),
            ];
        } catch (\Throwable) {
            return ['invoices' => 0, 'payments' => 0];
        }
    }

    /**
     * ثبت خطا بدون شکستن عملیات اصلی.
     *
     * این متد عمداً همیشه null برمی‌گرداند: فراخواننده (صدور فاکتور،
     * دریافت وجه) نباید به‌خاطر مشکل حسابداری متوقف شود.
     */
    private static function swallow(string $kind, int $id, \Throwable $e): null
    {
        Logger::error('Auto-post failed', [
            'kind'    => $kind,
            'id'      => $id,
            'message' => $e->getMessage(),
        ]);
        return null;
    }
}
