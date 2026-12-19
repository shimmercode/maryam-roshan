<?php
declare(strict_types=1);

namespace App\Services\Import;

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Services\InstallerService;
use RuntimeException;

/**
 * جادوگر ورود اطلاعات قدیمی (اکسل/CSV) — /admin/import/legacy
 *
 * سه ورودی با نقشه‌برداری از ساختار واقعی SOURCE A:
 *  1) CUSTOMER_BEHAVIOR     → جدول customers        (کلید منطقی: mobile)
 *  2) TRANSACTIONS           → invoices (+payments)  (کلید: invoice_number یا mobile+date+total)
 *  3) TRANSACTION_DETAILS    → invoice_items         (کلید: invoice_id+title+unit_price)
 *
 * قوانین خدشه‌ناپذیر:
 *  - هرگز حذف/بازنویسی مشتری، تاریخچه یا موجودی کیف پول؛ فقط INSERT.
 *  - جلوگیری از تکرار دو سطحی: SHA-256 فایل + کلید منطقی رکورد.
 *  - رکوردهای مبهم به قرنطینه می‌روند (فایل jsonl خصوصی)، نه حذف و نه حدس.
 *  - استریم: CSV با fgetcsv و XLSX با XMLReader؛ هرگز کل فایل در حافظه.
 *  - چک‌پوینت هر CHUNK ردیف؛ ازسرگیری پس از رفرش/قطع.
 *  - اجرای گروهی فقط با تأیید صریح مدیر (confirm).
 */
final class LegacyImportService
{
    public const CHUNK_ROWS = 400;
    public const SAMPLE_ROWS = 25;
    public const ALLOWED_EXT = ['xlsx', 'xlsm', 'csv'];
    public const QUARANTINE_CAP = 5000;

    /** نگاشت مسیرها + فیلدهای هر ورودی بر پایه ساختار واقعی دیتابیس */
    public const INPUTS = [
        'CUSTOMER_BEHAVIOR' => [
            'label' => 'رفتار مشتریان',
            'order' => 1,
            'target' => 'customers',
            'description' => 'فهرست مشتریان با موبایل، نام و شاخص‌های رفتاری (تعداد بازدید، مجموع خرید). رکورد تکراری هرگز بازنویسی نمی‌شود.',
            'fields' => [
                'mobile'        => ['label' => 'موبایل', 'required' => true, 'syn' => ['mobile', 'شماره موبایل', 'موبایل', 'تلفن', 'شماره تلفن', 'شماره تماس', 'tel', 'phone', 'telephone', 'همراه', 'شماره']],
                'first_name'    => ['label' => 'نام', 'required' => true, 'syn' => ['firstname', 'first name', 'نام', 'نام مشتری', 'نام و نام خانوادگی', 'name', 'مشتری']],
                'last_name'     => ['label' => 'نام خانوادگی', 'required' => false, 'syn' => ['lastname', 'last name', 'نام خانوادگی', 'نام خانواده', 'surname', 'family']],
                'gender'        => ['label' => 'جنسیت', 'required' => false, 'syn' => ['gender', 'جنسیت', 'sex']],
                'birth_date'    => ['label' => 'تاریخ تولد', 'required' => false, 'syn' => ['birth', 'birthdate', 'birth date', 'تاریخ تولد', 'زادروز']],
                'source'        => ['label' => 'منبع', 'required' => false, 'syn' => ['source', 'منبع', 'کانال', 'مراجعه از']],
                'visits_count'  => ['label' => 'تعداد بازدید', 'required' => false, 'syn' => ['visits', 'تعداد بازدید', 'تعداد مراجعه', 'تعداد نوبت', 'visit count']],
                'total_spent'   => ['label' => 'مجموع خرید', 'required' => false, 'syn' => ['total spent', 'spent', 'مجموع خرید', 'مجموع پرداخت', 'مبلغ کل', 'گردش']],
                'last_visit_at' => ['label' => 'آخرین بازدید', 'required' => false, 'syn' => ['last visit', 'آخرین بازدید', 'آخرین مراجعه', 'آخرین نوبت']],
            ],
        ],
        'TRANSACTIONS' => [
            'label' => 'تراکنش‌های تاریخی (فاکتور)',
            'order' => 2,
            'target' => 'invoices + payments',
            'description' => 'فاکتورهای گذشته + پرداخت‌های ثبت‌شده. مشتری با موبایل پیدا می‌شود؛ در صورت نبودِ نام، ردیف قرنطینه می‌شود.',
            'fields' => [
                'invoice_number'  => ['label' => 'شماره فاکتور', 'required' => false, 'syn' => ['invoice', 'invoice no', 'invoice number', 'شماره فاکتور', 'شماره مدرک', 'فاکتور']],
                'issue_date'      => ['label' => 'تاریخ', 'required' => true, 'syn' => ['date', 'تاریخ', 'تاریخ صورتحساب', 'تاریخ فاکتور', 'روز']],
                'customer_mobile' => ['label' => 'موبایل مشتری', 'required' => true, 'syn' => ['mobile', 'موبایل', 'شماره موبایل', 'تلفن', 'شماره تماس', 'همراه']],
                'customer_name'   => ['label' => 'نام مشتری', 'required' => false, 'syn' => ['customer', 'مشتری', 'نام مشتری', 'نام']],
                'staff_name'      => ['label' => 'اپراتور', 'required' => false, 'syn' => ['staff', 'اپراتور', 'کارشناس', 'خدمت‌دهنده', 'پرسنل']],
                'branch_name'     => ['label' => 'شعبه', 'required' => false, 'syn' => ['branch', 'شعبه', 'شعبه محل', 'سالن']],
                'subtotal'        => ['label' => 'جمع قبل از تخفیف', 'required' => false, 'syn' => ['subtotal', 'جمع', 'مبلغ قبل از تخفیف']],
                'discount_amount' => ['label' => 'تخفیف', 'required' => false, 'syn' => ['discount', 'تخفیف', 'مبلغ تخفیف']],
                'total'           => ['label' => 'مبلغ کل', 'required' => true, 'syn' => ['total', 'مبلغ کل', 'مبلغ نهایی', 'مبلغ', 'جمع کل', 'amount']],
                'paid_amount'     => ['label' => 'پرداخت‌شده', 'required' => false, 'syn' => ['paid', 'پرداخت', 'پرداخت‌شده', 'مبلغ پرداختی']],
                'payment_status'  => ['label' => 'وضعیت پرداخت', 'required' => false, 'syn' => ['status', 'وضعیت', 'وضعیت پرداخت']],
                'payment_method'  => ['label' => 'روش پرداخت', 'required' => false, 'syn' => ['method', 'روش پرداخت', 'نوع پرداخت', 'پرداخت اینترنتی', 'آنلاین', 'online', 'درگاه', 'کارت']],
                'notes'           => ['label' => 'یادداشت', 'required' => false, 'syn' => ['notes', 'یادداشت', 'توضیح']],
            ],
        ],
        'TRANSACTION_DETAILS' => [
            'label' => 'جزئیات تراکنش',
            'order' => 3,
            'target' => 'invoice_items',
            'description' => 'اقلام داخل فاکتورها. فاکتور باید از قبل وجود داشته باشد (اول تراکنش‌ها را وارد کنید)؛ در غیر این صورت ردیف قرنطینه می‌شود.',
            'fields' => [
                'invoice_number' => ['label' => 'شماره فاکتور', 'required' => true, 'syn' => ['invoice', 'invoice no', 'شماره فاکتور', 'فاکتور']],
                'title'          => ['label' => 'شرح آیتم', 'required' => true, 'syn' => ['title', 'item', 'شرح', 'شرح آیتم', 'نام خدمت', 'خدمت', 'آیتم']],
                'quantity'       => ['label' => 'تعداد', 'required' => false, 'syn' => ['qty', 'quantity', 'تعداد', 'تعداد واحد']],
                'unit_price'     => ['label' => 'قیمت واحد', 'required' => false, 'syn' => ['price', 'unit price', 'قیمت', 'قیمت واحد', 'نرخ']],
                'discount'       => ['label' => 'تخفیف', 'required' => false, 'syn' => ['discount', 'تخفیف']],
                'total'          => ['label' => 'جمع', 'required' => false, 'syn' => ['total', 'جمع', 'جمع کل', 'مبلغ']],
                'item_type'      => ['label' => 'نوع', 'required' => false, 'syn' => ['type', 'نوع', 'نوع آیتم']],
                'staff_name'     => ['label' => 'اپراتور', 'required' => false, 'syn' => ['staff', 'اپراتور', 'کارشناس', 'پرسنل']],
            ],
        ],
    ];

    /* ================================================================== */
    /* پیش‌شرط‌ها و ذخیره‌سازی                                             */
    /* ================================================================== */

    public static function maxBytes(): int
    {
        $mb = (int)Env::get('LEGACY_IMPORT_MAX_MB', 32);
        return max(1, $mb) * 1024 * 1024;
    }

    public static function importDir(): string
    {
        $dir = (string)Config::get('app.storage_path') . '/imports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            // مسیر کاملاً خصوصی: نه لیست‌شدن، نه اجرای php
            @file_put_contents($ht, "Require all denied\n");
        }
        $index = $dir . '/index.html';
        if (!is_file($index)) {
            @file_put_contents($index, '');
        }
        return $dir;
    }

    /** @return array<int, string> خطاهای پیش‌شرط (خالی = سالم) */
    public static function preflight(array $file, string $inputType): array
    {
        $errors = [];
        if (!isset(self::INPUTS[$inputType])) {
            $errors[] = 'نوع ورودی نامعتبر است.';
            return $errors;
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0) {
            $errors[] = 'فایل خالی است.';
        }
        $max = self::maxBytes();
        if ($size > $max) {
            $errors[] = 'حجم فایل (' . number_format($size) . ' بایت) از سقف ' . (int)round($max / 1048576) . ' مگابایت بیشتر است.';
        }
        // سقف‌های PHP (upload_max_filesize / post_max_size)
        foreach (['upload_max_filesize', 'post_max_size'] as $ini) {
            $raw = (string)ini_get($ini);
            $bytes = self::iniBytes($raw);
            if ($bytes > 0 && $size > $bytes) {
                $errors[] = 'سقف PHP «' . $ini . '» (' . $raw . ') کمتر از حجم فایل است؛ با مدیر هاست هماهنگ کنید.';
            }
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            $errors[] = 'پسوند مجاز نیست: ' . $ext . ' (مجاز: ' . implode('، ', self::ALLOWED_EXT) . ')';
            return $errors;
        }
        // پسونددهی با fileinfo: باید zip (xlsx/xlsm) یا متن/CSV باشد
        $finfo = class_exists(\finfo::class) ? new \finfo(FILEINFO_MIME_TYPE) : null;
        if ($finfo !== null) {
            $mime = (string)$finfo->file((string)$file['tmp_name']);
            // libmagic برای xlsx واقعی گاهی همان mime مشخص OOXML را برمی‌گرداند
            // نه application/zip — باید پذیرفته شود (ساختار zip در ادامه بررسی می‌شود).
            $okZip = in_array($mime, [
                'application/zip',
                'application/octet-stream',
                'application/x-zip-compressed',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-excel.sheet.macroenabled.12',
                'application/vnd.ms-excel',
            ], true);
            $okText = str_starts_with($mime, 'text/') || in_array($mime, ['application/csv', 'text/csv', 'application/vnd.ms-excel', 'application/x-empty', 'inode/x-empty'], true);
            if (in_array($ext, ['xlsx', 'xlsm'], true) && !$okZip) {
                $errors[] = 'محتوای فایل با پسوند ' . $ext . ' سازگار نیست (شناسایی: ' . $mime . ').';
            }
            if ($ext === 'csv' && !$okText && $mime !== 'application/octet-stream') {
                $errors[] = 'محتوای فایل CSV خوانده نشد (شناسایی: ' . $mime . ').';
            }
        }
        // سلامت zip برای xlsx/xlsm
        if ($errors === [] && in_array($ext, ['xlsx', 'xlsm'], true)) {
            $zip = new \ZipArchive();
            if ($zip->open((string)$file['tmp_name'], \ZipArchive::RDONLY) !== true) {
                $errors[] = 'فایل اکسل قابل باز شدن نیست.';
            } else {
                $hasSheet = $zip->locateName('xl/workbook.xml') !== false || $zip->locateName('xl/worksheets/sheet1.xml') !== false;
                $zip->close();
                if (!$hasSheet) {
                    $errors[] = 'ساختار داخلی فایل اکسل (workbook/sheet) پیدا نشد.';
                }
            }
        }
        // اعتبارسنجی واقعی آپلود (پس از بررسی‌های محتوایی تا پیام‌ها کامل شوند)
        if ($errors === [] && (!isset($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name']))) {
            $errors[] = 'فایل بارگذاری‌شده معتبر نیست.';
        }
        // پیش‌شرط دیتابیس: شعبه (برای فاکتور لازم است)
        if ($errors === [] && $inputType === 'TRANSACTIONS') {
            $db = Database::instance();
            $branches = (int)$db->scalar('SELECT COUNT(*) FROM branches WHERE deleted_at IS NULL');
            if ($branches === 0) {
                $errors[] = 'هیچ شعبه‌ای ثبت نشده است؛ پیش از ورود تراکنش، ابتدا شعبه بسازید.';
            }
        }
        return $errors;
    }

    /**
     * انتقال فایل به مسیر خصوصی + ساخت دسته (یا اتصال به دسته قبلی همان فایل).
     *
     * @return array{ok:bool, batch?:array, message?:string}
     */
    public static function store(array $file, string $inputType, int $userId): array
    {
        $db = Database::instance();
        $sha = hash_file('sha256', (string)$file['tmp_name']) ?: '';
        if ($sha === '') {
            return ['ok' => false, 'message' => 'محاسبه hash فایل ناموفق بود.'];
        }

        // سطح اول جلوگیری از تکرار: همان فایل قبلاً با موفقیت وارد شده؟
        $same = $db->selectOne(
            'SELECT * FROM legacy_import_batches WHERE file_sha256 = :s ORDER BY id DESC LIMIT 1',
            ['s' => $sha]
        );
        if ($same !== null) {
            if ($same['status'] === 'COMPLETED') {
                return ['ok' => false, 'message' => 'این فایل قبلاً با موفقیت وارد شده است (دسته #' . $same['id'] . ').'];
            }
            if ($same['input_type'] !== $inputType) {
                return ['ok' => false, 'message' => 'این فایل قبلاً به‌عنوان «' . self::INPUTS[$same['input_type']]['label'] . '» ثبت شده است.'];
            }
            // دسته نیمه‌کاره/متوقف → همان ادامه می‌یابد
            if (in_array($same['status'], ['UPLOADED', 'AWAITING_CONFIRMATION', 'RUNNING', 'PAUSED', 'FAILED'], true)) {
                return ['ok' => true, 'batch' => $same, 'message' => 'این فایل قبلاً بارگذاری شده؛ همان دسته ادامه می‌یابد.'];
            }
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $batchKey = self::uuid();
        $dest = self::importDir() . '/' . $batchKey . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
            return ['ok' => false, 'message' => 'انتقال فایل به مسیر خصوصی ناموفق بود.'];
        }
        @chmod($dest, 0600);

        $id = $db->insert('legacy_import_batches', [
            'batch_key'         => $batchKey,
            'input_type'        => $inputType,
            'original_filename' => mb_substr((string)$file['name'], 0, 250),
            'stored_path'       => $dest,
            'file_ext'          => $ext,
            'file_sha256'       => $sha,
            'file_size'         => (int)$file['size'],
            'status'            => 'UPLOADED',
            'created_by'        => $userId,
        ]);
        $batch = $db->selectOne('SELECT * FROM legacy_import_batches WHERE id = :i', ['i' => $id]);
        return ['ok' => true, 'batch' => $batch];
    }

    /* ================================================================== */
    /* پیش‌نمایش و نقشه‌برداری                                             */
    /* ================================================================== */

    public static function preview(int $batchId): array
    {
        $batch = self::batch($batchId);
        $reader = self::openReader($batch);
        try {
            $header = [];
            $sample = [];
            $n = 0;
            foreach ($reader['gen']() as $row) {
                if ($n === 0) {
                    $header = $row;
                } elseif (count($sample) < self::SAMPLE_ROWS) {
                    $sample[] = $row;
                }
                $n++;
                if ($n > self::SAMPLE_ROWS + 1) {
                    break;
                }
            }
            $fields = self::INPUTS[$batch['input_type']]['fields'];
            $auto = self::autoMap($header, $fields);
            $total = self::countTotal($batch);
            return [
                'batch'      => self::publicBatch($batch),
                'header'     => $header,
                'sample'     => $sample,
                'fields'     => array_map(static fn ($f) => ['label' => $f['label'], 'required' => $f['required']], $fields),
                'auto_map'   => $auto,
                'total_rows' => $total,
            ];
        } finally {
            $reader['close']();
        }
    }

    /**
     * تأیید صریح مدیر + شروع (یا ازسرگیری).
     *
     * @return array{ok:bool, message?:string, batch?:array}
     */
    public static function confirm(int $batchId, array $mapping, int $userId): array
    {
        $db = Database::instance();
        $batch = self::batch($batchId);
        if (in_array($batch['status'], ['RUNNING', 'COMPLETED'], true)) {
            return ['ok' => false, 'message' => 'این دسته در وضعیت ' . $batch['status'] . ' است.'];
        }
        $fields = self::INPUTS[$batch['input_type']]['fields'];
        // اعتبارسنجی نقشه: فیلدهای الزامی باید ستون داشته باشند
        $missing = [];
        foreach ($fields as $key => $def) {
            // توجه: empty(0) در PHP درست است — ستون ایندکس 0 (ستون نخست)
            // نباید «نگاشت‌نشده» تلقی شود؛ فقط نبودِ کلید یا مقدار خالی رد می‌شود.
            $mapped = array_key_exists($key, $mapping) && $mapping[$key] !== '' && $mapping[$key] !== null;
            if ($def['required'] && !$mapped) {
                $missing[] = $def['label'];
            }
        }
        if ($missing !== []) {
            return ['ok' => false, 'message' => 'ستون‌های الزامی نقشه‌برداری نشده‌اند: ' . implode('، ', $missing)];
        }
        // ثابت‌های محیطی: شعبه پیش‌فرض برای فاکتور
        $resolved = [];
        if ($batch['input_type'] === 'TRANSACTIONS') {
            $db = Database::instance();
            $branch = $db->selectOne('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
            if ($branch === null) {
                return ['ok' => false, 'message' => 'شعبه‌ای برای ثبت فاکتور وجود ندارد.'];
            }
            $resolved['branch_id'] = (int)$branch['id'];
            $resolved['branch_name'] = (string)$branch['name'];
        }

        $db->update('legacy_import_batches', [
            'mapping'      => json_encode(['columns' => $mapping, 'resolved' => $resolved], JSON_UNESCAPED_UNICODE),
            'status'       => 'RUNNING',
            'confirmed_by' => $userId,
            'confirmed_at' => date('Y-m-d H:i:s'),
            'started_at'   => $batch['started_at'] ?? date('Y-m-d H:i:s'),
            'error_summary'=> null,
        ], 'id = :i', ['i' => $batchId]);

        // چک‌پوینت اولیه
        if (empty($batch['checkpoint'])) {
            $total = self::countTotal($batch);
            $db->update('legacy_import_batches', [
                'checkpoint' => json_encode([
                    'rows_read' => 0, 'total' => $total, 'seq' => 0,
                    'counts' => ['imported' => 0, 'duplicate' => 0, 'invalid' => 0, 'quarantined' => 0, 'error' => 0],
                ], JSON_UNESCAPED_UNICODE),
            ], 'id = :i', ['i' => $batchId]);
        }

        Logger::info('Legacy import confirmed', ['batch' => $batchId, 'by' => $userId]);
        return ['ok' => true, 'batch' => self::batch($batchId)];
    }

    /* ================================================================== */
    /* اجرای گروهی (chunk) با چک‌پوینت                                     */
    /* ================================================================== */

    /**
     * @return array{ok:bool, done:bool, progress?:array, message?:string}
     */
    public static function runChunk(int $batchId): array
    {
        $db = Database::instance();
        $batch = self::batch($batchId);
        if ($batch['status'] !== 'RUNNING') {
            return ['ok' => false, 'done' => true, 'message' => 'دسته در وضعیت اجرا نیست (' . $batch['status'] . ').'];
        }
        $cp = json_decode((string)($batch['checkpoint'] ?: '{}'), true) ?: [];
        $skip = (int)($cp['rows_read'] ?? 0);
        $counts = (array)($cp['counts'] ?? ['imported' => 0, 'duplicate' => 0, 'invalid' => 0, 'quarantined' => 0, 'error' => 0]);
        $seq = (int)($cp['seq'] ?? 0);
        $total = (int)($cp['total'] ?? 0);

        $mappingCfg = json_decode((string)($batch['mapping'] ?: '{}'), true) ?: [];
        $columns = (array)($mappingCfg['columns'] ?? []);
        $resolved = (array)($mappingCfg['resolved'] ?? []);

        $reader = self::openReader($batch, $skip, true);
        $processed = 0;
        $fatal = null;
        $qPath = self::quarantinePath($batch);
        $qfh = null;

        try {
            foreach ($reader['gen']() as $row) {
                if ($processed >= self::CHUNK_ROWS) {
                    break; // سقف این نوبت — چک‌پوینت ذخیره می‌شود
                }
                $seq++;
                try {
                    $outcome = self::processRow($batch, $columns, $resolved, $row, $seq);
                    $counts[$outcome] = ($counts[$outcome] ?? 0) + 1;
                    if (in_array($outcome, ['invalid', 'quarantined'], true)) {
                        if ($qfh === null) {
                            $qfh = @fopen($qPath, 'ab');
                        }
                        if ($qfh !== false && $qfh !== null) {
                            fwrite($qfh, json_encode([
                                'seq' => $seq, 'row_no' => $skip + $processed + 2, // ردیف ۱ = سرعنوان
                                'reason' => $outcome, 'detail' => self::$lastReason,
                                'data' => array_slice($row, 0, 24, true),
                            ], JSON_UNESCAPED_UNICODE) . "\n");
                        }
                    }
                } catch (\Throwable $e) {
                    $counts['error'] = ($counts['error'] ?? 0) + 1;
                    Logger::warning('Legacy import row failed', ['batch' => $batchId, 'seq' => $seq, 'message' => $e->getMessage()]);
                }
                $processed++;
            }
        } finally {
            if (is_resource($qfh)) {
                fclose($qfh);
            }
            $reader['close']();
        }

        $skip += $processed;
        $done = ($total > 0 && $skip >= $total) || $processed === 0;

        $newCp = ['rows_read' => $skip, 'total' => $total, 'seq' => $seq, 'counts' => $counts];
        $update = [
            'checkpoint'       => json_encode($newCp, JSON_UNESCAPED_UNICODE),
            'rows_read'        => $skip,
            'rows_imported'    => (int)$counts['imported'],
            'rows_duplicate'   => (int)$counts['duplicate'],
            'rows_invalid'     => (int)$counts['invalid'],
            'rows_quarantined' => (int)$counts['quarantined'],
            'rows_error'       => (int)$counts['error'],
        ];
        if ($done) {
            $update['status'] = 'COMPLETED';
            $update['finished_at'] = date('Y-m-d H:i:s');
            if (is_file($qPath)) {
                $update['quarantine_path'] = $qPath;
            }
        }
        $db->update('legacy_import_batches', $update, 'id = :i', ['i' => $batchId]);

        $batch = self::batch($batchId);
        return [
            'ok'       => true,
            'done'     => $done,
            'progress' => self::progress($batch),
        ];
    }

    public static function cancel(int $batchId): array
    {
        $db = Database::instance();
        $batch = self::batch($batchId);
        if ($batch['status'] === 'COMPLETED') {
            return ['ok' => false, 'message' => 'دسته کامل‌شده را نمی‌توان لغو کرد.'];
        }
        $db->update('legacy_import_batches', [
            'status' => 'CANCELLED', 'finished_at' => date('Y-m-d H:i:s'),
        ], 'id = :i AND status != \'COMPLETED\'', ['i' => $batchId]);
        return ['ok' => true];
    }

    public static function status(int $batchId): array
    {
        return ['batch' => self::publicBatch(self::batch($batchId)), 'progress' => self::progress(self::batch($batchId))];
    }

    /* ================================================================== */
    /* پردازش یک ردیف                                                     */
    /* ================================================================== */

    private static string $lastReason = '';

    private static function processRow(array $batch, array $columns, array $resolved, array $row, int $seq): string
    {
        self::$lastReason = '';
        $get = static function (string $field) use ($columns, $row): string {
            $col = $columns[$field] ?? null;
            if ($col === null || $col === '') {
                return '';
            }
            // $col می‌تواند شاخص ستون یا نام ستون باشد (preview آن را عددی می‌فرستد)
            $idx = is_numeric($col) ? (int)$col : null;
            $val = $idx !== null ? ($row[$idx] ?? '') : '';
            return self::cleanValue((string)$val);
        };

        return match ($batch['input_type']) {
            'CUSTOMER_BEHAVIOR' => self::rowCustomer($get),
            'TRANSACTIONS' => self::rowTransaction($batch, $get, $resolved, $seq),
            'TRANSACTION_DETAILS' => self::rowDetail($get),
            default => 'invalid',
        };
    }

    private static function rowCustomer(callable $get): string
    {
        $mobile = self::normalizeMobile($get('mobile'));
        $first = $get('first_name');
        $last = $get('last_name');
        if ($mobile === '' || $first === '') {
            self::$lastReason = 'موبایل یا نام خالی است';
            return 'invalid';
        }
        if (!preg_match('/^09\d{9}$/', $mobile)) {
            self::$lastReason = 'موبایل نامعتبر: ' . $mobile;
            return 'invalid';
        }
        if ($first !== '' && $last === '' && str_contains($first, ' ')) {
            [$first, $last] = array_map('trim', explode(' ', $first, 2));
        }
        $db = Database::instance();
        $exists = $db->scalar('SELECT id FROM customers WHERE mobile = :m LIMIT 1', ['m' => $mobile]);
        if ($exists !== null && $exists !== false) {
            return 'duplicate'; // هرگز بازنویسی نمی‌شود
        }

        $gender = strtoupper($get('gender'));
        $genderMap = ['زن' => 'FEMALE', 'زنانه' => 'FEMALE', 'F' => 'FEMALE', 'FEMALE' => 'FEMALE', 'مرد' => 'MALE', 'M' => 'MALE', 'MALE' => 'MALE'];
        $gender = $genderMap[$gender] ?? ($genderMap[strtoupper(mb_substr($gender, 0, 1))] ?? 'FEMALE');

        $birth = self::parseDate($get('birth_date'));
        $lastVisit = self::parseDate($get('last_visit_at'));

        $db->insert('customers', [
            'code'           => 'L' . $mobile,
            'first_name'     => mb_substr($first, 0, 78),
            'last_name'      => mb_substr($last !== '' ? $last : '—', 0, 78),
            'mobile'         => $mobile,
            'gender'         => $gender,
            'birth_date'     => $birth,
            'source'         => $get('source') !== '' ? mb_substr($get('source'), 0, 48) : 'LEGACY_IMPORT',
            'status'         => 'ACTIVE',
            'visits_count'   => max(0, (int)self::num($get('visits_count'))),
            'total_spent'    => max(0, self::num($get('total_spent'))),
            'last_visit_at'  => $lastVisit,
            'first_visit_at' => $lastVisit,
            'marketing_opt_in' => 1,
        ]);
        return 'imported';
    }

    private static function rowTransaction(array $batch, callable $get, array $resolved, int $seq): string
    {
        $db = Database::instance();
        $mobile = self::normalizeMobile($get('customer_mobile'));
        $date = self::parseDate($get('issue_date'));
        $total = self::num($get('total'));
        $invoiceNo = $get('invoice_number');

        if ($date === null || $total <= 0) {
            self::$lastReason = $date === null ? 'تاریخ نامعتبر' : 'مبلغ کل نامعتبر';
            return 'invalid';
        }
        if ($mobile === '' && $invoiceNo === '') {
            self::$lastReason = 'هم موبایل و هم شماره فاکتور خالی است';
            return 'invalid';
        }

        // تکرار سطح دوم
        if ($invoiceNo !== '') {
            if ($db->scalar('SELECT id FROM invoices WHERE invoice_number = :n LIMIT 1', ['n' => $invoiceNo]) !== null) {
                return 'duplicate';
            }
        } else {
            $dup = $db->scalar(
                'SELECT i.id FROM invoices i JOIN customers c ON c.id = i.customer_id
                 WHERE c.mobile = :m AND i.issue_date = :d AND i.total = :t LIMIT 1',
                ['m' => $mobile, 'd' => $date, 't' => $total]
            );
            if ($dup !== null && $dup !== false) {
                return 'duplicate';
            }
        }

        // مشتری
        $customerId = null;
        if ($mobile !== '') {
            $customerId = $db->scalar('SELECT id FROM customers WHERE mobile = :m LIMIT 1', ['m' => $mobile]);
        }
        if ($customerId === null || $customerId === false) {
            $name = $get('customer_name');
            if ($mobile !== '' && $name !== '') {
                $parts = preg_split('/\s+/u', $name, 2) ?: [$name];
                $customerId = $db->insert('customers', [
                    'code'     => 'L' . ($mobile !== '' ? $mobile : substr(md5($name), 0, 10)),
                    'first_name' => mb_substr($parts[0], 0, 78),
                    'last_name'  => mb_substr($parts[1] ?? '—', 0, 78),
                    'mobile'     => $mobile,
                    'gender'     => 'FEMALE',
                    'status'     => 'ACTIVE',
                    'source'     => 'LEGACY_IMPORT',
                ]);
            } else {
                self::$lastReason = 'مشتری با موبایل ' . ($mobile ?: '(خالی)') . ' یافت نشد و نامی برای ساخت وجود ندارد';
                return 'quarantined';
            }
        }

        // شعبه / اپراتور
        $branchId = (int)($resolved['branch_id'] ?? 0);
        $branchName = $get('branch_name');
        if ($branchName !== '') {
            $b = $db->scalar('SELECT id FROM branches WHERE deleted_at IS NULL AND (name = :n OR slug = :n) LIMIT 1', ['n' => $branchName]);
            if ($b !== null && $b !== false) {
                $branchId = (int)$b;
            }
        }
        if ($branchId <= 0) {
            self::$lastReason = 'شعبه قابل تعیین نیست';
            return 'quarantined';
        }
        $staffId = null;
        $staffName = $get('staff_name');
        if ($staffName !== '') {
            $s = $db->scalar(
                "SELECT id FROM staff WHERE deleted_at IS NULL AND CONCAT(first_name,' ',last_name) = :n LIMIT 1",
                ['n' => $staffName]
            );
            if ($s !== null && $s !== false) {
                $staffId = (int)$s;
            }
        }

        $subtotal = self::num($get('subtotal'));
        $discount = self::num($get('discount_amount'));
        $paid = self::num($get('paid_amount'));
        if ($subtotal <= 0) {
            $subtotal = max($total + $discount, $total);
        }
        if ($paid <= 0 && $total > 0) {
            // وضعیت داده‌شده اگر پرداختی نیست
            $st = strtoupper($get('payment_status'));
            $paid = in_array($st, ['PAID', 'پرداخت شده', 'پرداختشده'], true) ? $total : 0.0;
        }
        $paid = min($paid, $total);
        $due = round($total - $paid, 2);
        $status = $due <= 0.009 ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'UNPAID');
        $givenStatus = strtoupper($get('payment_status'));
        $statusMap = ['PAID' => 'PAID', 'UNPAID' => 'UNPAID', 'PARTIAL' => 'PARTIAL', 'CANCELLED' => 'CANCELLED', 'REFUNDED' => 'REFUNDED'];
        if (isset($statusMap[$givenStatus])) {
            $status = $statusMap[$givenStatus];
        }

        $invoiceNumber = $invoiceNo !== ''
            ? mb_substr($invoiceNo, 0, 24)
            : (new \App\Services\InvoiceService())->nextNumber();

        $invoiceId = (int)$db->insert('invoices', [
            'invoice_number'  => $invoiceNumber,
            'customer_id'     => (int)$customerId,
            'staff_id'        => $staffId,
            'branch_id'       => $branchId,
            'issue_date'      => $date,
            'subtotal'        => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($discount, 2, '.', ''),
            'total'           => number_format($total, 2, '.', ''),
            'paid_amount'     => number_format($paid, 2, '.', ''),
            'due_amount'      => number_format($due, 2, '.', ''),
            'payment_status'  => $status,
            'status'          => 'ISSUED',
            'notes'           => $get('notes') !== '' ? mb_substr($get('notes'), 0, 490) : 'ورود اطلاعات قدیمی #' . $seq,
            'created_by'      => $batch['created_by'] ?? null,
        ]);

        if ($paid > 0) {
            $method = self::methodSlug($get('payment_method'));
            $db->insert('payments', [
                'payment_number' => 'IMP-' . substr((string)$batch['batch_key'], 0, 6) . '-' . $seq,
                'invoice_id'     => $invoiceId,
                'customer_id'    => (int)$customerId,
                'branch_id'      => $branchId,
                'method_slug'    => $method,
                'type'           => 'PAYMENT',
                'amount'         => number_format($paid, 2, '.', ''),
                'status'         => 'SUCCESS',
                'note'           => 'ورود اطلاعات قدیمی',
                'paid_at'        => $date . ' 12:00:00',
                'created_by'     => $batch['created_by'] ?? null,
            ]);
        }
        return 'imported';
    }

    private static function rowDetail(callable $get): string
    {
        $db = Database::instance();
        $invoiceNo = $get('invoice_number');
        $title = $get('title');
        if ($invoiceNo === '' || $title === '') {
            self::$lastReason = 'شماره فاکتور یا شرح آیتم خالی است';
            return 'invalid';
        }
        $invoice = $db->selectOne('SELECT id FROM invoices WHERE invoice_number = :n LIMIT 1', ['n' => $invoiceNo]);
        if ($invoice === null) {
            self::$lastReason = 'فاکتور ' . $invoiceNo . ' یافت نشد (ابتدا تراکنش‌ها را وارد کنید)';
            return 'quarantined';
        }
        $invoiceId = (int)$invoice['id'];
        $qty = max(0.01, self::num($get('quantity')) ?: 1.0);
        $price = max(0.0, self::num($get('unit_price')));
        $disc = max(0.0, self::num($get('discount')));
        $lineTotal = self::num($get('total'));
        if ($lineTotal <= 0) {
            $lineTotal = round($qty * $price - $disc, 2);
        }
        if ($price <= 0 && $lineTotal <= 0) {
            self::$lastReason = 'قیمت و جمع آیتم صفر است';
            return 'invalid';
        }

        $dup = $db->scalar(
            'SELECT id FROM invoice_items WHERE invoice_id = :i AND title = :t AND unit_price = :p LIMIT 1',
            ['i' => $invoiceId, 't' => $title, 'p' => number_format($price, 2, '.', '')]
        );
        if ($dup !== null && $dup !== false) {
            return 'duplicate';
        }

        $type = strtoupper($get('item_type'));
        $type = in_array($type, ['SERVICE', 'PRODUCT', 'PACKAGE', 'OTHER'], true) ? $type : 'SERVICE';
        $staffId = null;
        $staffName = $get('staff_name');
        if ($staffName !== '') {
            $s = $db->scalar(
                "SELECT id FROM staff WHERE deleted_at IS NULL AND CONCAT(first_name,' ',last_name) = :n LIMIT 1",
                ['n' => $staffName]
            );
            if ($s !== null && $s !== false) {
                $staffId = (int)$s;
            }
        }

        $db->insert('invoice_items', [
            'invoice_id' => $invoiceId,
            'item_type'  => $type,
            'title'      => mb_substr($title, 0, 178),
            'quantity'   => number_format($qty, 2, '.', ''),
            'unit_price' => number_format($price, 2, '.', ''),
            'discount'   => number_format($disc, 2, '.', ''),
            'total'      => number_format($lineTotal, 2, '.', ''),
            'staff_id'   => $staffId,
        ]);
        return 'imported';
    }

    /* ================================================================== */
    /* کمکی‌ها                                                            */
    /* ================================================================== */

    private static function batch(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM legacy_import_batches WHERE id = :i', ['i' => $id]);
        if ($row === null) {
            throw new RuntimeException('دسته ورود اطلاعات پیدا نشد.');
        }
        return $row;
    }

    private static function publicBatch(array $b): array
    {
        unset($b['stored_path']); // مسیر سرور افشا نشود
        return $b;
    }

    /** @return array{gen: \Closure, close: \Closure} */
    private static function openReader(array $batch, int $skip = 0, bool $skipHeader = false): array
    {
        $path = (string)$batch['stored_path'];
        if (!is_file($path)) {
            throw new RuntimeException('فایل دسته در مسیر خصوصی موجود نیست.');
        }
        $ext = (string)$batch['file_ext'];
        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            $r = new XlsxStreamingReader($path);
            // در اجرا، $skip تعداد «ردیف داده» پردازش‌شده است؛ سرعنوان (ردیف ۱)
            // باید جداگانه رد شود تا به‌عنوان داده خوانده نشود.
            $offset = $skipHeader ? $skip + 1 : $skip;
            return [
                'gen' => static fn () => $r->rows($offset),
                'close' => static fn () => $r->close(),
            ];
        }
        // CSV استریمی
        $gen = static function () use ($path, $skip) {
            $fh = fopen($path, 'rb');
            if ($fh === false) {
                return;
            }
            try {
                // BOM
                $bom = fread($fh, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($fh);
                }
                $first = fgets($fh);
                if ($first === false) {
                    return;
                }
                $delim = self::detectDelimiter($first);
                $encoding = mb_check_encoding($first, 'UTF-8') ? 'UTF-8' : 'Windows-1256';
                $rowNo = 0;
                while (($line = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
                    if ($line === [null] || $line === false) {
                        continue;
                    }
                    $rowNo++;
                    if ($rowNo <= $skip) {
                        continue;
                    }
                    $out = [];
                    foreach ($line as $i => $v) {
                        $v = (string)$v;
                        if ($encoding !== 'UTF-8') {
                            $v = mb_convert_encoding($v, 'UTF-8', $encoding);
                        }
                        if ($v !== '') {
                            $out[$i] = $v;
                        }
                    }
                    yield $out;
                }
            } finally {
                fclose($fh);
            }
        };
        return ['gen' => $gen, 'close' => static fn () => null];
    }

    private static function countTotal(array $batch): int
    {
        $cp = json_decode((string)($batch['checkpoint'] ?: '{}'), true) ?: [];
        if (!empty($cp['total'])) {
            return (int)$cp['total'];
        }
        $path = (string)$batch['stored_path'];
        $ext = (string)$batch['file_ext'];
        try {
            if (in_array($ext, ['xlsx', 'xlsm'], true)) {
                $r = new XlsxStreamingReader($path);
                $n = max(0, $r->countRows() - 1); // کم هدر
                $r->close();
                return $n;
            }
            $fh = fopen($path, 'rb');
            if ($fh === false) {
                return 0;
            }
            $n = -1; // هدر
            while (($line = fgets($fh)) !== false) {
                $n++;
            }
            fclose($fh);
            return max(0, $n);
        } catch (\Throwable $e) {
            Logger::warning('Legacy import count failed', ['message' => $e->getMessage()]);
            return 0;
        }
    }

    private static function progress(array $b): array
    {
        $cp = json_decode((string)($b['checkpoint'] ?: '{}'), true) ?: [];
        $total = (int)($cp['total'] ?? 0);
        $read = (int)($cp['rows_read'] ?? 0);
        return [
            'status'         => $b['status'],
            'rows_read'      => $read,
            'total_rows'     => $total,
            'percent'        => $total > 0 ? min(100, (int)floor($read / $total * 100)) : ($b['status'] === 'COMPLETED' ? 100 : 0),
            'counts'         => (array)($cp['counts'] ?? []),
            'rows_imported'  => (int)$b['rows_imported'],
            'rows_duplicate' => (int)$b['rows_duplicate'],
            'rows_invalid'   => (int)$b['rows_invalid'],
            'rows_quarantined' => (int)$b['rows_quarantined'],
            'rows_error'     => (int)$b['rows_error'],
            'finished_at'    => $b['finished_at'],
            'error_summary'  => $b['error_summary'],
        ];
    }

    private static function quarantinePath(array $b): string
    {
        $dir = self::importDir() . '/quarantine';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir . '/' . $b['batch_key'] . '.jsonl';
    }

    private static function autoMap(array $header, array $fields): array
    {
        $map = [];
        $normalized = [];
        foreach ($header as $i => $h) {
            $normalized[$i] = self::normalizeHeader((string)$h);
        }
        foreach ($fields as $key => $def) {
            foreach ($normalized as $i => $nh) {
                if ($nh === '') {
                    continue;
                }
                foreach ($def['syn'] as $syn) {
                    if ($nh === self::normalizeHeader($syn)) {
                        $map[$key] = $i;
                        continue 2;
                    }
                }
            }
            // تطابق جزئی
            foreach ($normalized as $i => $nh) {
                if ($nh === '') {
                    continue;
                }
                foreach ($def['syn'] as $syn) {
                    $ns = self::normalizeHeader($syn);
                    // فقط وقتی هدر شامل مترادف باشد (نه برعکس)؛ وگرنه هدر کوتاه
                    // مثل «نام» به مترادف بلند «نام خانوادگی» می‌چسبد.
                    if ($ns !== '' && str_contains($nh, $ns)) {
                        $map[$key] = $i;
                        continue 3;
                    }
                }
            }
        }
        return $map;
    }

    private static function normalizeHeader(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = str_replace(['ي', 'ك', 'ة', 'ى'], ['ی', 'ک', 'ه', 'ی'], $s);
        $s = preg_replace('/[\s_\-\.\/]+/u', '', $s) ?? $s;
        $s = self::faDigits($s);
        return $s;
    }

    private static function cleanValue(string $v): string
    {
        $v = str_replace(["\u{00A0}", "\u{200C}", "\r"], ' ', $v);
        return trim(preg_replace('/\s+/u', ' ', $v) ?? $v);
    }

    private static function faDigits(string $s): string
    {
        return strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    private static function normalizeMobile(string $v): string
    {
        // ابتدا ارقام فارسی/عربی → لاتین، سپس حذف نویسه‌های غیرdigit
        // (ترتیب مهم است: preg_replace بدون /u ارقام فارسی را نگه نمی‌دارد)
        $v = self::faDigits($v);
        $v = preg_replace('/[^\d+]/', '', $v) ?? '';
        $v = ltrim($v, '+');
        if (str_starts_with($v, '98')) {
            $v = '0' . substr($v, 2);
        }
        if (preg_match('/^9\d{9}$/', $v)) {
            $v = '0' . $v;
        }
        return $v;
    }

    private static function num(string $v): float
    {
        if ($v === '') {
            return 0.0;
        }
        $v = self::faDigits($v);
        $v = str_replace([" ", "\u{00A0}", "\u{200C}", ',', '٬', '،', 'تومان', 'ریال'], '', $v);
        return is_numeric($v) ? (float)$v : 0.0;
    }

    private static function parseDate(string $v): ?string
    {
        if ($v === '') {
            return null;
        }
        $v = self::faDigits(trim($v));
        $v = str_replace('،', '/', $v);
        // میلادی ISO
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:[ T](\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $v, $m)) {
            $y = (int)$m[1];
            if ($y >= 1700) {
                return sprintf('%04d-%02d-%02d', $y, (int)$m[2], (int)m3($m));
            }
            // شمسی
            $gy = InstallerService::jalaliToGregorian(sprintf('%04d/%02d/%02d', $y, (int)$m[2], (int)m3($m)));
            return $gy;
        }
        // میلادی با نام ماه
        $ts = strtotime($v);
        if ($ts !== false && !preg_match('/^\d{5,}$/', $v)) {
            return date('Y-m-d', $ts);
        }
        return null;
    }

    private static function methodSlug(string $v): string
    {
        $v = self::faDigits(mb_strtolower(trim($v)));
        if ($v === '') {
            return 'CASH';
        }
        $map = [
            'نقد' => 'CASH', 'نقدی' => 'CASH', 'cash' => 'CASH',
            'کارت' => 'CARD', 'کارت به کارت' => 'CARD', 'card' => 'CARD', 'اعتباری' => 'CARD',
            'درگاه' => 'GATEWAY', 'اینترنتی' => 'GATEWAY', 'آنلاین' => 'GATEWAY', 'online' => 'GATEWAY', 'gateway' => 'GATEWAY',
            'انتقال' => 'TRANSFER', 'حواله' => 'TRANSFER', 'transfer' => 'TRANSFER',
            'چک' => 'CHEQUE', 'cheque' => 'CHEQUE',
            'کیف پول' => 'WALLET', 'wallet' => 'WALLET',
        ];
        foreach ($map as $k => $slug) {
            if (str_contains($v, $k)) {
                return $slug;
            }
        }
        return 'CASH';
    }

    private static function detectDelimiter(string $headerLine): string
    {
        $counts = [',' => substr_count($headerLine, ','), ';' => substr_count($headerLine, ';'), "\t" => substr_count($headerLine, "\t")];
        arsort($counts);
        $best = array_key_first($counts);
        return ($best !== null && $counts[$best] > 0) ? (string)$best : ',';
    }

    private static function iniBytes(string $raw): int
    {
        $raw = trim($raw);
        if ($raw === '' || $raw === '0') {
            return 0;
        }
        $unit = strtolower(substr($raw, -1));
        $val = (float)$raw;
        return (int)($val * match ($unit) {
            'g' => 1073741824,
            'm' => 1048576,
            'k' => 1024,
            default => 1,
        });
    }

    private static function uuid(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}

/** helper کوچک برای گروه سوم regex تاریخ (خوانایی) */
function m3(array $m): string
{
    return $m[3];
}
