<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Services\AuditService;
use App\Services\BackupService;

/**
 * جادوگر ارتقای وب — /admin/system/upgrade
 *
 * ۱۴ مرحله به ترتیب: بررسی نسخه‌ها → پیش‌شرط‌ها → پشتیبان و اعتبارسنجی →
 * مهاجرت‌های ترتیبی → یکپارچگی → ثبت نسخه → گزارش.
 *
 * قوانین:
 *  - پیشرفت، مرحله جاری، وضعیت هر مرحله، رویدادنگار و «ازسرگیری» همگی در
 *    stateFile روی دیسک می‌مانند؛ رفرش صفحه کار را از بین نمی‌برد.
 *  - قفل همزمانی: فقط یک اجرا در لحظه؛ اجرای کهنه (stale) دزدیده می‌شود.
 *  - مهاجرت موفق هرگز دوباره اجرا نمی‌شود (دفتر schema_migrations).
 *  - تلاش مجدد کنترل‌شده: فقط مرحله شکست‌خورده دوباره می‌رود.
 *  - نسخه جدید (installed.lock) فقط پس از موفقیت کامل مرحله‌های اصلی ثبت می‌شود.
 *  - هیچ رازی (رمز دیتابیس، مقادیر .env) وارد state یا گزارش نمی‌شود.
 */
final class UpgradeOrchestrator
{
    public const LOCK_STALE_SECONDS = 600;

    /** @var array<int, array{key:string, label:string}> */
    public const STAGES = [
        ['key' => 'version_current', 'label' => 'بررسی نسخه نصب‌شده'],
        ['key' => 'version_target', 'label' => 'بررسی نسخه هدف'],
        ['key' => 'php_version', 'label' => 'نسخه PHP'],
        ['key' => 'extensions', 'label' => 'پسوندهای الزامی'],
        ['key' => 'disk_writable', 'label' => 'فضای دیسک و دسترسی نوشتن'],
        ['key' => 'database_conn', 'label' => 'اتصال و مجوزهای دیتابیس'],
        ['key' => 'lock', 'label' => 'قفل همزمانی'],
        ['key' => 'backup_create', 'label' => 'تهیه پشتیبان'],
        ['key' => 'backup_validate', 'label' => 'اعتبارسنجی پشتیبان'],
        ['key' => 'migration_plan', 'label' => 'برنامه مهاجرت‌ها'],
        ['key' => 'migrations_run', 'label' => 'اجرای مهاجرت‌ها'],
        ['key' => 'integrity', 'label' => 'بررسی یکپارچگی'],
        ['key' => 'record_version', 'label' => 'ثبت نسخه جدید'],
        ['key' => 'report', 'label' => 'گزارش نهایی'],
    ];

    private const REQUIRED_EXTENSIONS = [
        'pdo', 'pdo_mysql', 'mbstring', 'json', 'fileinfo',
        'openssl', 'zip', 'xml', 'xmlreader', 'libxml',
    ];

    private string $stateFile;
    private string $lockFile;
    private string $backupPath = '';

    public function __construct()
    {
        $cache = self::cacheDir();
        $this->stateFile = $cache . '/upgrade-wizard-state.json';
        $this->lockFile  = $cache . '/upgrade-wizard.lock';
    }

    /* ------------------------------------------------------------------ */
    /* وضعیت و کنترل                                                      */
    /* ------------------------------------------------------------------ */

    public function state(): array
    {
        if (is_file($this->stateFile)) {
            $raw = json_decode((string)file_get_contents($this->stateFile), true);
            if (is_array($raw) && isset($raw['stages'])) {
                return $raw;
            }
        }
        return $this->freshState();
    }

    public function reset(): array
    {
        $old = $this->state();
        // وضعیت RUNNING بین چانک‌ها هم حفظ می‌شود؛ معیار مسدودیت فقط قفل
        // واقعی همزمانی است (همان چیزی که runNext هم نگه می‌دارد).
        $busy = false;
        $fh = @fopen($this->lockFile, 'c');
        if ($fh !== false) {
            if (!flock($fh, LOCK_EX | LOCK_NB)) {
                $age = @filemtime($this->lockFile);
                if ($age === false || (time() - $age) <= self::LOCK_STALE_SECONDS) {
                    $busy = true;
                }
            }
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
        if ($busy) {
            return ['ok' => false, 'message' => 'اجرای دیگری هم‌اکنون در جریان است؛ چند لحظه بعد دوباره تلاش کنید.', 'state' => $old];
        }
        if (is_file($this->stateFile)) {
            @copy($this->stateFile, $this->stateFile . '.prev');
        }
        $state = $this->freshState();
        $this->save($state);
        return ['ok' => true, 'state' => $state];
    }

    /** اجرای مرحله بعدی؛ تا وقتی وضعیت RUNNING است سمت کلاینت تکرار می‌شود. */
    public function runNext(): array
    {
        $state = $this->state();

        if (in_array($state['status'], ['COMPLETED', 'IDLE'], true) && $state['current_stage'] >= count(self::STAGES)) {
            return ['ok' => true, 'done' => true, 'state' => $state];
        }
        if ($state['status'] === 'FAILED') {
            return ['ok' => false, 'done' => true, 'state' => $state, 'message' => 'مرحله‌ای شکست خورده است؛ ابتدا «تلاش مجدد» را بزنید.'];
        }

        // پیدا کردن اولین مرحله PENDING
        $idx = null;
        foreach ($state['stages'] as $i => $st) {
            if ($st['status'] === 'PENDING') {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            $state['status'] = 'COMPLETED';
            $state['percent'] = 100;
            $this->save($state);
            return ['ok' => true, 'done' => true, 'state' => $state];
        }

        if (!$this->acquireLock($state)) {
            return ['ok' => false, 'done' => false, 'state' => $state, 'message' => 'اجرای دیگری در جریان است (قفل همزمانی).'];
        }

        try {
            $state = $this->state(); // تازه‌سازی پس از قفل
            $stage = self::STAGES[$idx];
            $state['status'] = 'RUNNING';
            $state['current_stage'] = $idx;
            $state['stages'][$idx]['status'] = 'RUNNING';
            $state['stages'][$idx]['started_at'] = date('c');
            $state['updated_at'] = date('c');
            $this->save($state);
            $this->event($state, 'info', $stage['key'], 'شروع: ' . $stage['label']);

            $t0 = microtime(true);
            $detail = '';
            $data = [];
            try {
                $res = $this->{'stage_' . $stage['key']}($state);
                $detail = (string)($res['detail'] ?? '');
                $data = (array)($res['data'] ?? []);
                $fail = (bool)($res['fail'] ?? false);
            } catch (\Throwable $e) {
                $fail = true;
                $detail = self::scrub($e->getMessage());
                Logger::error('Upgrade stage crashed', ['stage' => $stage['key'], 'message' => $e->getMessage()]);
            }

            $ms = (int)round((microtime(true) - $t0) * 1000);
            $state = $this->state();
            $state['stages'][$idx]['status'] = $fail ? 'FAILED' : 'OK';
            $state['stages'][$idx]['finished_at'] = date('c');
            $state['stages'][$idx]['duration_ms'] = $ms;
            $state['stages'][$idx]['detail'] = $detail;
            $state['stages'][$idx]['data'] = $data;
            $state['updated_at'] = date('c');
            $state['percent'] = (int)round($this->okCount($state) / count(self::STAGES) * 100);

            if ($fail) {
                $state['status'] = 'FAILED';
                $state['failed_stage'] = $stage['key'];
                $this->event($state, 'error', $stage['key'], 'شکست: ' . $detail);
                $this->save($state);
                AuditService::log('upgrade_stage_failed', 'system', null, null, ['stage' => $stage['key']]);
                return ['ok' => false, 'done' => true, 'state' => $state];
            }

            $this->event($state, 'info', $stage['key'], 'موفق (' . $ms . ' میلی‌ثانیه): ' . $detail);
            if ($idx === count(self::STAGES) - 1) {
                $state['status'] = 'COMPLETED';
                $state['percent'] = 100;
                AuditService::log('upgrade_completed', 'system', null, null, ['target' => $state['target_version']]);
            }
            $this->save($state);
            return ['ok' => true, 'done' => false, 'state' => $state];
        } finally {
            $this->releaseLock();
        }
    }

    public function retry(): array
    {
        $state = $this->state();
        if ($state['status'] !== 'FAILED') {
            return ['ok' => false, 'message' => 'مرحله شکست‌خورده‌ای برای تلاش مجدد نیست.', 'state' => $state];
        }
        foreach ($state['stages'] as $i => $st) {
            if ($st['status'] === 'FAILED') {
                $state['stages'][$i]['status'] = 'PENDING';
                $state['stages'][$i]['detail'] = '';
                break;
            }
        }
        $state['status'] = 'RUNNING';
        $state['failed_stage'] = null;
        $state['updated_at'] = date('c');
        $this->save($state);
        $this->event($state, 'info', 'retry', 'تلاش مجدد برای مرحله شکست‌خورده.');
        return ['ok' => true, 'state' => $state];
    }

    /* ------------------------------------------------------------------ */
    /* مرحله‌ها                                                            */
    /* ------------------------------------------------------------------ */

    private function stage_version_current(array $state): array
    {
        $installed = $this->installedVersion();
        $code = (string)Config::get('app.version', '0.0.0');
        return [
            'detail' => 'نسخه نصب‌شده: ' . ($installed ?: '—') . ' | نسخه کد: ' . $code,
            'data' => ['installed' => $installed, 'code' => $code],
        ];
    }

    private function stage_version_target(array $state): array
    {
        $target = (string)Config::get('app.version', '');
        if (!preg_match('/^\d+\.\d+\.\d+$/', $target)) {
            return ['fail' => true, 'detail' => 'نسخه هدف نامعتبر است: ' . $target];
        }
        $installed = $this->installedVersion();
        if ($installed !== '' && version_compare($target, $installed, '<')) {
            return ['fail' => true, 'detail' => 'کاهش نسخه پشتیبانی نمی‌شود (نصب‌شده ' . $installed . ' > هدف ' . $target . ').'];
        }
        // operator معتبر version_compare: '==' (نه '===' که در PHP8 TypeError می‌دهد)
        $same = ($installed !== '' && version_compare($target, $installed, '=='));
        return [
            'detail' => $same
                ? 'نسخه هدف ' . $target . ' هم‌سطح نسخه نصب‌شده است (اجرای مجدد برای بازبینی/ترمیم).'
                : 'هدف: ' . $target . ($installed !== '' ? ' (ارتقا از ' . $installed . ')' : ' (نصب تازه)'),
            'data' => ['target' => $target, 'already_current' => $same],
        ];
    }

    private function stage_php_version(array $state): array
    {
        $v = PHP_VERSION;
        if (version_compare($v, '8.2.0', '<')) {
            return ['fail' => true, 'detail' => 'PHP ' . $v . ' پایین‌تر از حداقل 8.2.0 است.'];
        }
        return ['detail' => 'PHP ' . $v . ' ✓ (حداقل 8.2.0)', 'data' => ['php' => $v]];
    }

    private function stage_extensions(array $state): array
    {
        $missing = [];
        $present = [];
        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            if (extension_loaded($ext)) {
                $present[] = $ext;
            } else {
                $missing[] = $ext;
            }
        }
        if ($missing !== []) {
            return ['fail' => true, 'detail' => 'پسوندهای غایب: ' . implode(', ', $missing), 'data' => ['missing' => $missing]];
        }
        return ['detail' => 'همه ' . count($present) . ' پسوند الزامی موجود است (GD الزامی نیست).', 'data' => ['present' => $present]];
    }

    private function stage_disk_writable(array $state): array
    {
        $storage = (string)Config::get('app.storage_path');
        $free = @disk_free_space($storage);
        if ($free !== false && $free < 512 * 1024 * 1024) {
            return ['fail' => true, 'detail' => 'فضای آزاد کمتر از ۵۱۲ مگابایت است.'];
        }
        $targets = [$storage, $storage . '/cache', $storage . '/backups'];
        $bad = [];
        foreach ($targets as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (!is_dir($dir) || !is_writable($dir)) {
                $bad[] = str_replace($storage, 'storage', $dir);
            }
        }
        $env = dirname(__DIR__, 3) . '/.env';
        if (is_file($env) && !is_readable($env)) {
            $bad[] = '.env (غیرقابل خواندن)';
        }
        if ($bad !== []) {
            return ['fail' => true, 'detail' => 'مسیرهای غیرقابل نوشتن: ' . implode('، ', $bad)];
        }
        $freeMb = $free === false ? 'نامشخص' : round($free / 1048576) . ' مگابایت';
        return ['detail' => 'فضای آزاد: ' . $freeMb . '؛ storage و .env سالم.', 'data' => ['free_bytes' => $free]];
    }

    private function stage_database_conn(array $state): array
    {
        try {
            $db = Database::instance();
            $db->pdo()->query('SELECT 1');
            $name = (string)$db->scalar('SELECT DATABASE()');
            $privs = $db->select(
                "SELECT PRIVILEGE_TYPE FROM information_schema.SCHEMA_PRIVILEGES WHERE TABLE_SCHEMA = DATABASE()"
            );
            $have = array_unique(array_map(static fn ($r) => (string)array_values($r)[0], $privs));
            $need = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER', 'INDEX', 'DROP'];
            $lack = array_values(array_diff($need, $have));
            if ($lack !== []) {
                return ['fail' => true, 'detail' => 'مجوزهای غایب روی دیتابیس «' . $name . '»: ' . implode(', ', $lack)];
            }
            return ['detail' => 'اتصال OK — دیتابیس «' . $name . '» با همه مجوزهای لازم.', 'data' => ['database' => $name]];
        } catch (\Throwable $e) {
            return ['fail' => true, 'detail' => 'اتصال دیتابیس ناموفق: ' . self::scrub($e->getMessage())];
        }
    }

    private function stage_lock(array $state): array
    {
        // قفل در runNext گرفته شده؛ این مرحله فقط سلامت فایل قفل را ثبت می‌کند.
        return ['detail' => 'قفل همزمانی برای این اجرا نگه داشته شد (run_id: ' . $state['run_id'] . ').'];
    }

    private function stage_backup_create(array $state): array
    {
        $info = BackupService::create();
        $this->backupPath = (string)($info['path'] ?? '');
        if ($this->backupPath === '' || !is_file($this->backupPath)) {
            return ['fail' => true, 'detail' => 'پشتیبان ساخته نشد.'];
        }
        return [
            'detail' => 'پشتیبان: ' . $info['name'] . ' (' . number_format((int)$info['size']) . ' بایت)',
            'data' => ['file' => $info['name'], 'size' => $info['size']],
        ];
    }

    private function stage_backup_validate(array $state): array
    {
        $prev = $state['stages'][7]['data']['file'] ?? null;
        if ($prev === null) {
            return ['fail' => true, 'detail' => 'نام فایل پشتیبان از مرحله قبل در دسترس نیست.'];
        }
        $path = BackupService::dir() . '/' . $prev;
        if (!is_file($path)) {
            return ['fail' => true, 'detail' => 'فایل پشتیبان پیدا نشد.'];
        }
        $size = (int)filesize($path);
        if ($size < 100) {
            return ['fail' => true, 'detail' => 'فایل پشتیبان خالی یا بسیار کوچک است.'];
        }
        // نمونه‌خوانی: وجود ساختار جدول‌ها
        $head = (string)file_get_contents($path, false, null, 0, 2 * 1024 * 1024);
        $creates = substr_count($head, 'CREATE TABLE');
        if ($creates < 1) {
            return ['fail' => true, 'detail' => 'فایل پشتیبان هیچ CREATE TABLE ندارد.'];
        }
        return [
            'detail' => 'اعتبارسنجی OK — ' . number_format($size) . ' بایت، دست‌کم ' . $creates . ' CREATE TABLE در نمونه خوانده شد.',
            'data' => ['file' => $prev, 'size' => $size, 'create_tables_sample' => $creates],
        ];
    }

    private function stage_migration_plan(array $state): array
    {
        $dbDir = dirname(__DIR__, 3) . '/database';
        $files = MigrationRunner::upgradeFiles($dbDir);
        if ($files === []) {
            return ['fail' => true, 'detail' => 'هیچ فایل upgrade_*.sql پیدا نشد.'];
        }

        $db = Database::instance();
        // بوت‌استرپ دفتر مهاجرت (خودِ فایل 0.3.0 idempotent است)
        $hasRegistry = (int)$db->scalar(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations'"
        ) > 0;
        if (!$hasRegistry) {
            $boot = $files['0.3.0_wizards'] ?? null;
            if ($boot === null) {
                return ['fail' => true, 'detail' => 'دفتر schema_migrations غایب و فایل 0.3.0_wizards هم نیست.'];
            }
            $run = MigrationRunner::runFile($boot);
            if (!$run['ok']) {
                return ['fail' => true, 'detail' => 'بوت‌استرپ دفتر مهاجرت ناموفق: ' . self::scrub((string)$run['error'])];
            }
            unset($files['0.3.0_wizards']); // خودش جدا ثبت می‌شود
            $this->event($state, 'info', 'migration_plan', 'دفتر schema_migrations ساخته شد.');
        }

        // انتقال نشانگرهای فایلی قدیمی به دفتر (بدون اجرای دوباره)
        foreach (array_keys($files) as $name) {
            $marker = self::cacheDir() . '/upgrade-' . $name . '.lock';
            if (is_file($marker)) {
                $exists = (int)$db->scalar('SELECT COUNT(*) FROM schema_migrations WHERE name = :n', ['n' => $name]);
                if ($exists === 0) {
                    $db->insert('schema_migrations', [
                        'name' => $name,
                        'checksum' => MigrationRunner::checksum($files[$name]),
                        'status' => 'APPLIED',
                        'applied_at' => date('Y-m-d H:i:s'),
                        'duration_ms' => 0,
                        'error' => null,
                    ]);
                    $this->event($state, 'info', 'migration_plan', 'نشانگر قدیمی «' . $name . '» به دفتر منتقل شد.');
                }
            }
        }

        $plan = [];
        foreach ($files as $name => $path) {
            $row = $db->selectOne('SELECT status, checksum FROM schema_migrations WHERE name = :n', ['n' => $name]);
            $sum = MigrationRunner::checksum($path);
            $status = 'PENDING';
            $note = '';
            if ($row !== null) {
                if ($row['status'] === 'APPLIED') {
                    $status = 'APPLIED';
                    $note = $row['checksum'] === $sum ? '' : ' checksum تغییر کرده است';
                } else {
                    $status = 'RETRY';
                    $note = 'قبلاً شکست خورده';
                }
            }
            $plan[] = ['name' => $name, 'file' => basename($path), 'checksum' => $sum, 'status' => $status, 'note' => $note];
        }

        $pending = count(array_filter($plan, static fn ($p) => $p['status'] !== 'APPLIED'));
        return [
            'detail' => count($plan) . ' مهاجرت در برنامه؛ ' . ($count = count($plan) - $pending) . ' قبلاً اعمال شده، ' . $pending . ' در انتظار.',
            'data' => ['plan' => $plan],
        ];
    }

    private function stage_migrations_run(array $state): array
    {
        $plan = $state['stages'][9]['data']['plan'] ?? null;
        if (!is_array($plan)) {
            return ['fail' => true, 'detail' => 'برنامه مهاجرت از مرحله قبل در دسترس نیست.'];
        }
        $dbDir = dirname(__DIR__, 3) . '/database';
        $db = Database::instance();
        $applied = [];
        $failed = null;

        foreach ($plan as $item) {
            if ($item['status'] === 'APPLIED') {
                continue;
            }
            $path = $dbDir . '/' . $item['file'];
            $run = MigrationRunner::runFile($path);
            $row = [
                'name' => $item['name'],
                'checksum' => $item['checksum'],
                'status' => $run['ok'] ? 'APPLIED' : 'FAILED',
                'applied_at' => date('Y-m-d H:i:s'),
                'duration_ms' => $run['duration_ms'],
                'error' => $run['error'] !== null ? mb_substr($run['error'], 0, 480) : null,
            ];
            $exists = (int)$db->scalar('SELECT COUNT(*) FROM schema_migrations WHERE name = :n', ['n' => $item['name']]);
            if ($exists === 0) {
                $db->insert('schema_migrations', $row);
            } else {
                $db->update('schema_migrations', $row, 'name = :n', ['n' => $item['name']]);
            }
            if (!$run['ok']) {
                $failed = $item['name'] . ' — ' . self::scrub((string)$run['error']);
                break;
            }
            $applied[] = $item['name'] . ' (' . $run['statements'] . ' دستور)';
        }

        if ($failed !== null) {
            return ['fail' => true, 'detail' => 'مهاجرت ناموفق: ' . $failed, 'data' => ['applied' => $applied]];
        }
        return [
            'detail' => $applied === []
                ? 'همه مهاجرت‌ها قبلاً اعمال شده بودند؛ چیزی دوباره اجرا نشد.'
                : 'اجرا شد: ' . implode('، ', $applied),
            'data' => ['applied' => $applied],
        ];
    }

    private function stage_integrity(array $state): array
    {
        $db = Database::instance();
        $dbDir = dirname(__DIR__, 3) . '/database';

        // ۰) جدول‌های ماژول در نصب تازه «تنبل» ساخته می‌شوند؛ پیش از مقایسه،
        //    همه ماژول‌ها را تضمین می‌کنیم (CREATE IF NOT EXISTS + نشانگر دیسک).
        $ensured = [];
        $ensureFailed = [];
        foreach (glob($dbDir . '/modules/*.sql') ?: [] as $sqlFile) {
            $mod = basename($sqlFile, '.sql');
            try {
                ModuleSchema::ensure($mod);
                $ensured[] = $mod;
            } catch (\Throwable $e) {
                $ensureFailed[] = $mod . ': ' . self::scrub($e->getMessage());
            }
        }

        // ۱) همه جدول‌های مورد انتظار (schema + ماژول‌ها) موجود باشند
        $expected = [];
        $scanCreate = static function (string $file): array {
            // کامنت‌های خط‌به‌خط حذف می‌شوند تا عبارت «CREATE TABLE IF NOT EXISTS»
            // داخل توضیحات، جدولِ خیالی نسازد (مثلاً capture = "if").
            $sql = preg_replace('/^\s*--.*$/m', '', (string)file_get_contents($file)) ?? '';
            if (preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-z0-9_]+)`?\s*\(/i', $sql, $m)) {
                return $m[1];
            }
            return [];
        };
        foreach (glob($dbDir . '/*.sql') ?: [] as $sqlFile) {
            if (str_contains(basename($sqlFile), 'rollback_') || str_contains(basename($sqlFile), 'dumps')) {
                continue;
            }
            $expected = array_merge($expected, $scanCreate($sqlFile));
        }
        foreach (glob($dbDir . '/modules/*.sql') ?: [] as $sqlFile) {
            $expected = array_merge($expected, $scanCreate($sqlFile));
        }
        $expected = array_unique(array_map('strtolower', $expected));
        $existing = array_map(
            static fn ($r) => strtolower((string)array_values($r)[0]),
            $db->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')
        );
        $missing = array_values(array_diff($expected, $existing));

        // ۲) دفتر مهاجرت: تطبیق checksum فایل‌های اعمال‌شده
        $changed = [];
        $rows = $db->select('SELECT name, checksum, status FROM schema_migrations');
        $files = MigrationRunner::upgradeFiles($dbDir);
        foreach ($rows as $row) {
            if ($row['status'] !== 'APPLIED') {
                continue;
            }
            $path = $files[$row['name']] ?? null;
            if ($path === null) {
                $changed[] = $row['name'] . ' (فایل غایب)';
                continue;
            }
            if (MigrationRunner::checksum($path) !== $row['checksum']) {
                $changed[] = $row['name'];
            }
        }

        if ($missing !== [] || $changed !== []) {
            $parts = [];
            if ($missing !== []) {
                $parts[] = count($missing) . ' جدول غایب: ' . implode('، ', array_slice($missing, 0, 8));
            }
            if ($changed !== []) {
                $parts[] = 'فایل تغییریافته پس از اعمال: ' . implode('، ', $changed);
            }
            if ($ensureFailed !== []) {
                $parts[] = 'خطای تضمین ماژول: ' . implode('، ', $ensureFailed);
            }
            return ['fail' => true, 'detail' => implode(' | ', $parts), 'data' => ['missing' => $missing, 'changed' => $changed]];
        }
        return [
            'detail' => 'همه ' . count($expected) . ' جدول انتظار موجود است؛ checksum مهاجرت‌های اعمال‌شده منطبق.',
            'data' => ['expected_tables' => count($expected)],
        ];
    }

    private function stage_record_version(array $state): array
    {
        // فقط پس از OK بودن مراحل ۸ تا ۱۲ (پشتیبان، مهاجرت، یکپارچگی)
        foreach ([7, 8, 9, 10, 11] as $i) {
            if (($state['stages'][$i]['status'] ?? '') !== 'OK') {
                return ['fail' => true, 'detail' => 'مرحله ' . self::STAGES[$i]['label'] . ' موفق نبوده؛ ثبت نسخه مجاز نیست.'];
            }
        }
        $target = (string)Config::get('app.version');
        $flag = (string)Config::get('app.installed_flag');
        $payload = [];
        if (is_file($flag)) {
            $payload = json_decode((string)file_get_contents($flag), true) ?: [];
        }
        $before = (string)($payload['version'] ?? '');
        $payload['version'] = $target;
        $payload['installed_at'] = $payload['installed_at'] ?? date('c');
        $payload['upgraded_at'] = date('c');
        $payload['upgrade_source'] = 'web-wizard';
        if (file_put_contents($flag, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            return ['fail' => true, 'detail' => 'نوشتن installed.lock ناموفق بود.'];
        }
        return [
            'detail' => 'نسخه ' . ($before ?: '—') . ' → ' . $target . ' در installed.lock ثبت شد.',
            'data' => ['from' => $before, 'to' => $target],
        ];
    }

    private function stage_report(array $state): array
    {
        // خودِ این مرحله هنوز OK نشده (پس از بازگشت موفق علامت می‌خورد)؛ +1
        // تا گزارش «۱۴ از ۱۴» بگوید نه «۱۳ از ۱۴».
        $ok = $this->okCount($state) + 1;
        $total = count(self::STAGES);
        $migrations = $state['stages'][10]['data']['applied'] ?? [];
        $backup = $state['stages'][7]['data']['file'] ?? null;
        $report = [
            'target_version' => $state['target_version'],
            'finished_at' => date('c'),
            'stages_ok' => $ok,
            'stages_total' => $total,
            'backup_file' => $backup,
            'migrations_applied' => $migrations,
            'version_recorded' => $state['stages'][12]['data']['to'] ?? null,
            'rollback' => [
                'sql' => 'database/rollback_*.sql (در صورت وجود) را با دقت اجرا کنید',
                'backup' => $backup !== null ? 'storage/backups/' . $backup : null,
                'note' => 'بازگردانی فایل پشتیبان: محتوای فایل .sql پشتیبان را از طریق phpMyAdmin اجرا کنید؛ .env و storage/documents و public/uploads دست‌نخورده می‌مانند.',
            ],
        ];
        $state['final_report'] = $report;
        $this->save($state);
        return ['detail' => 'گزارش نهایی آماده شد: ' . $ok . '/' . $total . ' مرحله موفق.', 'data' => $report];
    }

    /* ------------------------------------------------------------------ */
    /* قفل، state، رویداد                                                 */
    /* ------------------------------------------------------------------ */

    private function freshState(): array
    {
        $stages = [];
        foreach (self::STAGES as $s) {
            $stages[] = [
                'key' => $s['key'], 'label' => $s['label'], 'status' => 'PENDING',
                'started_at' => null, 'finished_at' => null, 'duration_ms' => null,
                'detail' => '', 'data' => [],
            ];
        }
        return [
            'run_id' => bin2hex(random_bytes(8)),
            'status' => 'IDLE',
            'current_stage' => -1,
            'percent' => 0,
            'target_version' => (string)Config::get('app.version', ''),
            'created_at' => date('c'),
            'updated_at' => date('c'),
            'stages' => $stages,
            'events' => [],
            'failed_stage' => null,
            'final_report' => null,
        ];
    }

    private function save(array $state): void
    {
        $state['updated_at'] = date('c');
        $tmp = $this->stateFile . '.' . getmypid() . '.tmp';
        file_put_contents($tmp, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        rename($tmp, $this->stateFile);
    }

    private function event(array &$state, string $level, string $stage, string $message): void
    {
        $state['events'][] = ['ts' => date('c'), 'level' => $level, 'stage' => $stage, 'message' => self::scrub($message)];
        if (count($state['events']) > 500) {
            $state['events'] = array_slice($state['events'], -500);
        }
        $this->save($state);
    }

    private function okCount(array $state): int
    {
        return count(array_filter($state['stages'], static fn ($s) => $s['status'] === 'OK'));
    }

    private function acquireLock(array &$state): bool
    {
        $fh = @fopen($this->lockFile, 'c');
        if ($fh === false) {
            return false;
        }
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            // قفل کهنه؟
            $age = @filemtime($this->lockFile);
            if ($age !== false && (time() - $age) > self::LOCK_STALE_SECONDS) {
                @unlink($this->lockFile);
                fclose($fh);
                return $this->acquireLock($state);
            }
            fclose($fh);
            return false;
        }
        ftruncate($fh, 0);
        fwrite($fh, json_encode(['pid' => getmypid(), 'run_id' => $state['run_id'], 'at' => date('c')]));
        fflush($fh);
        // نگه‌داشت هندل: در طول اجرای همین درخواست
        $this->lockHandle = $fh;
        return true;
    }

    /** @var resource|null */
    private $lockHandle = null;

    private function releaseLock(): void
    {
        if ($this->lockHandle !== null) {
            @flock($this->lockHandle, LOCK_UN);
            @fclose($this->lockHandle);
            $this->lockHandle = null;
        }
    }

    private function installedVersion(): string
    {
        $flag = (string)Config::get('app.installed_flag');
        if (is_file($flag)) {
            $data = json_decode((string)file_get_contents($flag), true);
            if (is_array($data) && !empty($data['version'])) {
                return (string)$data['version'];
            }
        }
        return '';
    }

    private static function cacheDir(): string
    {
        $dir = (string)Config::get('app.storage_path') . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** حذف هرگونه رمز/اسرار از پیام‌هایی که به state یا کاربر می‌رسند. */
    public static function scrub(string $text): string
    {
        $text = preg_replace('/(:\/\/[^:\s\/@]+:)[^@\s]+(@)/', '$1***$2', $text) ?? $text;
        $text = preg_replace('/((?:password|passwd|pwd|secret|token|api[_-]?key)\s*[=:]\s*)\S+/i', '$1***', $text) ?? $text;
        $dbPass = (string)Env::get('DB_PASSWORD', '');
        if ($dbPass !== '' && mb_strlen($dbPass) >= 4) {
            $text = str_replace($dbPass, '***', $text);
        }
        return mb_substr($text, 0, 600);
    }
}
