<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;

/**
 * Generic, idempotent schema installer for feature modules.
 *
 * Why this exists: the web installer only runs database/schema.sql +
 * seeds.sql, and the production target is shared cPanel hosting with no shell
 * access — so a module cannot rely on anyone running a migration by hand.
 * Each module ships database/modules/<name>.sql written to be re-runnable, and
 * the first page of that module calls ModuleSchema::ensure('<name>').
 *
 * The existing OperationsSchemaService / EnterpriseSchemaService / CrmSchemaService
 * each re-implemented this. New modules use this one instead of copying it a
 * fourth time; the old three keep working untouched.
 *
 * Cost after the first run: one is_file() per request, per module.
 */
final class ModuleSchema
{
    /** @var array<string,bool> modules already handled in this request */
    private static array $done = [];

    /**
     * Modules whose SQL must be applied together, in order. `forms` creates the
     * tables; `forms_seed` fills in the salon's standard paperwork and depends
     * on those tables existing first.
     *
     * @var array<string,array<int,string>>
     */
    private const BUNDLES = [
        'forms' => ['forms', 'forms_seed', 'forms_chain'],
    ];

    public static function ensure(string $module): void
    {
        if (isset(self::BUNDLES[$module]) && !isset(self::$done[$module . ':bundle'])) {
            self::$done[$module . ':bundle'] = true;
            foreach (self::BUNDLES[$module] as $part) {
                self::apply($part);
            }
            self::$done[$module] = true;
            return;
        }
        self::apply($module);
    }

    private static function apply(string $module): void
    {
        if (isset(self::$done[$module])) {
            return;
        }

        $marker = self::markerPath($module);
        if (is_file($marker)) {
            self::$done[$module] = true;
            return;
        }

        /*
         * هرگز داخل یک تراکنش باز، DDL اجرا نکن.
         *
         * در MySQL دستور CREATE TABLE باعث «commit ضمنی» می‌شود: تراکنشِ در
         * جریان بی‌سروصدا بسته می‌شود و rollBack بعدی با خطای «تراکنشی فعال
         * نیست» می‌شکند. این دقیقاً همان چیزی بود که صدور فاکتور را خراب
         * می‌کرد — AutoPostService داخل تراکنشِ فاکتور، ساخت جداول حسابداری
         * را صدا می‌زد.
         *
         * پس در این حالت کاری انجام نمی‌دهیم و ماژول را «انجام‌شده» هم علامت
         * نمی‌زنیم تا در نخستین درخواستِ بیرون از تراکنش، درست ساخته شود.
         */
        try {
            if (Database::instance()->inTransaction()) {
                Logger::warning('Module schema skipped inside transaction', [
                    'module' => $module,
                ]);
                return;
            }
        } catch (\Throwable) {
            return; // پایگاه داده در دسترس نیست؛ فراخوان باید تاب بیاورد
        }

        self::$done[$module] = true;

        $file = self::root() . '/database/modules/' . $module . '.sql';
        if (!is_file($file)) {
            Logger::error('Module schema file missing', ['module' => $module]);
            return;
        }

        // سازگاری با نصب‌های قدیمی: اگر جدول integrations با طرح قدیمی
        // (name/provider — بدون ستون code) ساخته شده، با حفظ کامل داده‌ها
        // کنار برود تا CREATE/seed طرح جدید اجرا شود. (audit مرحله ۵)
        if ($module === 'integrations') {
            self::retireLegacyIntegrations();
        }

        try {
            $pdo = Database::instance()->pdo();
            foreach (self::statements((string)file_get_contents($file)) as $sql) {
                $pdo->exec($sql);
            }
            @mkdir(dirname($marker), 0775, true);
            @file_put_contents($marker, date('c'), LOCK_EX);
        } catch (\Throwable $e) {
            // A migration problem must never take a page down: the screen
            // degrades to whatever already exists and the cause is logged.
            Logger::error('Module schema failed', [
                'module'  => $module,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * جدول integrations با طرح قدیمی (name/provider/type) را — در صورت وجود
     * و نبود ستون code — با نام جدیدی کنار می‌گذارد (RENAME = بدون حذف داده).
     * طرح قدیمی با هیچ‌کدی از برنامه خواندنی نبود، اما داده‌های احتمالی آن
     * نگه داشته می‌شود تا مدیر بتواند در صورت نیاز مهاجرت دستی کند.
     */
    private static function retireLegacyIntegrations(): void
    {
        try {
            $db = Database::instance();
            $exists = (int)$db->scalar(
                "SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'integrations'"
            );
            if ($exists === 0) {
                return;
            }
            $hasCode = (int)$db->scalar(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'integrations' AND COLUMN_NAME = 'code'"
            );
            if ($hasCode > 0) {
                return; // طرح جدید — کاری لازم نیست
            }
            $backup = 'integrations_legacy_' . date('YmdHis');
            $db->run('RENAME TABLE `integrations` TO `' . $backup . '`');
            Logger::warning('Legacy integrations table set aside', ['renamed_to' => $backup]);
        } catch (\Throwable $e) {
            Logger::error('Legacy integrations retire failed', ['message' => $e->getMessage()]);
        }
    }

    /**
     * آیا جداول این ماژول واقعاً ساخته شده‌اند؟
     *
     * ensure() ممکن است عمداً کاری نکند (مثلاً داخل تراکنش). کدی که بلافاصله
     * روی جدول می‌نویسد باید بتواند این را بفهمد و بی‌سروصدا صرف‌نظر کند،
     * به‌جای اینکه با «table doesn't exist» بشکند.
     */
    public static function isReady(string $module): bool
    {
        return is_file(self::markerPath($module));
    }

    /** Ensure several modules at once (controllers that span two domains). */
    public static function ensureAll(string ...$modules): void
    {
        foreach ($modules as $m) {
            self::ensure($m);
        }
    }

    /** Force a re-run — used by the test-suite and after a manual DB restore. */
    public static function forget(?string $module = null): void
    {
        if ($module === null) {
            self::$done = [];
            foreach (glob(self::cacheDir() . '/module-*.lock') ?: [] as $f) {
                @unlink($f);
            }
            return;
        }
        unset(self::$done[$module]);
        @unlink(self::markerPath($module));
    }

    /* ------------------------------------------------------------------ */

    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function cacheDir(): string
    {
        return (string)Config::get('app.storage_path', self::root() . '/storage') . '/cache';
    }

    /**
     * The marker is keyed by app version AND file content hash, so editing a
     * module's SQL (adding a column in a later release) re-applies it without
     * anyone having to remember to clear the cache.
     */
    private static function markerPath(string $module): string
    {
        $file = self::root() . '/database/modules/' . $module . '.sql';
        $hash = is_file($file) ? substr(md5_file($file) ?: '', 0, 12) : 'missing';
        return self::cacheDir() . '/module-' . preg_replace('/[^a-z0-9_-]/i', '', $module) . '-' . $hash . '.lock';
    }

    /**
     * Split a SQL file into statements on semicolons that are outside quotes
     * and line comments. Module files deliberately avoid stored routines, so a
     * DELIMITER-aware parser is not needed.
     *
     * @return string[]
     */
    private static function statements(string $sql): array
    {
        $out      = [];
        $current  = '';
        $inSingle = false;
        $inDouble = false;
        $len      = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch   = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if (!$inSingle && !$inDouble && $ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            if ($ch === "'" && !$inDouble) {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle) {
                $inDouble = !$inDouble;
            }
            if ($ch === ';' && !$inSingle && !$inDouble) {
                $stmt = trim($current);
                if ($stmt !== '') {
                    $out[] = $stmt;
                }
                $current = '';
                continue;
            }
            $current .= $ch;
        }
        $stmt = trim($current);
        if ($stmt !== '') {
            $out[] = $stmt;
        }
        return $out;
    }
}
