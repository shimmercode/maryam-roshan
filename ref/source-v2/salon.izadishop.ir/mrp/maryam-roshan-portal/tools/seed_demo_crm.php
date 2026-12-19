#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * داده نمونه CRM برای آزمودن موتور پیشنهاد و تحلیل ریزش.
 *
 * مشتری‌ها عمداً طوری ساخته می‌شوند که هر شاخه موتور پیشنهاد فعال شود:
 * یکی غایب، یکی وفادار، یکی نزدیک تولد، یکی تازه‌وارد بدون سابقه.
 * بدون این تنوع، آزمون موتور فقط یک مسیر را می‌بیند.
 *
 * idempotent: با موبایل تشخیص می‌دهد و دوباره نمی‌سازد.
 */

require __DIR__ . '/../bootstrap_cli.php';

use App\Core\Database;

$db = Database::instance();

/** @return array<int,int> شناسه خدمات */
$services = $db->select('SELECT id, name FROM services WHERE deleted_at IS NULL LIMIT 8');
$serviceIds = array_column($services, 'id');
$serviceName = array_column($services, 'name', 'id');
if ($serviceIds === []) {
    fwrite(STDERR, "هیچ خدمتی در پایگاه داده نیست.\n");
    exit(1);
}

$staffId = (int)$db->scalar('SELECT id FROM staff WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
$branchId = (int)$db->scalar('SELECT id FROM branches ORDER BY id LIMIT 1');

/**
 * هر ردیف: نام، موبایل، روزهای گذشته از هر مراجعه، روز تا تولد.
 * آرایه visits تاریخ هر خرید را نسبت به امروز می‌دهد.
 */
$people = [
    // غایب: ۹۵ روز از آخرین مراجعه — باید WINBACK بگیرد
    ['مریم', 'رضایی',  '09121110001', [95, 160, 220], null],
    // وفادار: ۷ مراجعه منظم — باید LOYALTY بگیرد
    ['زهرا', 'کاظمی',  '09121110002', [8, 40, 72, 104, 136, 168, 200], null],
    // تولد نزدیک + مشتری فعال
    ['سارا', 'موسوی',  '09121110003', [15, 75], 6],
    // پرارزش: خرید بالا با مراجعه کم
    ['نگار', 'حسینی',  '09121110004', [20, 90], null],
    // تازه‌وارد بدون هیچ خریدی — باید WELCOME بگیرد
    ['الهام', 'نوری',  '09121110005', [], null],
];

$created = 0;
$skipped = 0;

foreach ($people as [$first, $last, $mobile, $visits, $daysToBirthday]) {
    /*
     * idempotent، ولی با توجه به اجرای ناقص.
     *
     * نسخه اول فقط وجود مشتری را بررسی می‌کرد. اگر اجرای قبلی وسط کار شکست
     * می‌خورد (مثلاً روی نام ستون)، مشتری ساخته شده بود ولی فاکتورهایش نه —
     * و اجرای بعدی او را «موجود» می‌دید و برای همیشه بدون فاکتور رها می‌کرد.
     * پس شرط پرش، کامل بودن داده است نه صرفِ وجود ردیف.
     */
    $existing = $db->scalar('SELECT id FROM customers WHERE mobile = :m', ['m' => $mobile]);
    if ($existing !== null) {
        $have = (int)$db->scalar(
            'SELECT COUNT(*) FROM invoices WHERE customer_id = :c', ['c' => (int)$existing]
        );
        if ($have >= count($visits)) {
            $skipped++;
            continue;
        }
        // ردیف ناقص: فاکتورهای نیم‌بند پاک و از نو ساخته می‌شوند.
        $db->execute(
            'DELETE ii FROM invoice_items ii
               JOIN invoices i ON i.id = ii.invoice_id
              WHERE i.customer_id = :c', ['c' => (int)$existing]
        );
        $db->execute('DELETE FROM invoices WHERE customer_id = :c', ['c' => (int)$existing]);
        $db->execute('DELETE FROM customers WHERE id = :c', ['c' => (int)$existing]);
        printf("ردیف ناقص بازسازی شد: %s\n", $mobile);
    }

    $birth = null;
    if ($daysToBirthday !== null) {
        // تاریخ تولدی که امسال، در فاصله خواسته‌شده قرار بگیرد
        $target = (new DateTimeImmutable('today'))->modify("+{$daysToBirthday} days");
        $birth  = (1370 + 620) . '-' . $target->format('m-d'); // سال میلادی ~۱۹۹۰
        $birth  = '1990-' . $target->format('m-d');
    }

    $customerId = $db->insert('customers', [
        'code'       => 'CUS-' . substr($mobile, -4),
        'first_name' => $first,
        'last_name'  => $last,
        'mobile'     => $mobile,
        'birth_date' => $birth,
        'preferred_branch_id' => $branchId ?: null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-1 year')),
    ]);

    foreach ($visits as $daysAgo) {
        $when = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days"));

        // مبلغ بین ۸۰۰ هزار تا ۳.۵ میلیون تومان — دامنه واقع‌گرایانه سالن
        $amount = random_int(800_000, 3_500_000);

        $invoiceId = $db->insert('invoices', [
            'invoice_number' => 'DEMO-' . $mobile . '-' . $daysAgo,
            'customer_id'    => $customerId,
            'staff_id'       => $staffId ?: null,
            'branch_id'      => $branchId ?: null,
            'issue_date'     => substr($when, 0, 10),
            'subtotal'       => $amount,
            'total'          => $amount,
            'paid_amount'    => $amount,
            'due_amount'     => 0,
            'status'         => 'ISSUED',
            'payment_status' => 'PAID',
            'created_at'     => $when,
            'updated_at'     => $when,
        ]);

        // یک تا دو خدمت در هر فاکتور
        $picked = (array)array_rand(array_flip($serviceIds), min(2, count($serviceIds)));
        foreach ($picked as $sid) {
            $line = (int)round($amount / count($picked));
            $db->insert('invoice_items', [
                'invoice_id' => $invoiceId,
                'item_type'  => 'SERVICE',
                'service_id' => (int)$sid,
                'staff_id'   => $staffId ?: null,
                'title'      => (string)($serviceName[(int)$sid] ?? 'خدمت'),
                'quantity'   => 1,
                'unit_price' => $line,
                'discount'   => 0,
                'total'      => $line,
            ]);
        }
    }

    $created++;
    printf("%s %s (%s) — %d فاکتور\n", $first, $last, $mobile, count($visits));
}

printf("\nساخته شد: %d · از قبل موجود: %d\n", $created, $skipped);
