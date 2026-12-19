<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Database;
use App\Core\Logger;

/**
 * اجرای فایل‌های SQL ارتقا — تنها نقطه اجرای migration در کل برنامه.
 *
 * هم CoreUpgrade (ارتقای خودکار هنگام بالا آمدن) و هم جادوگر ارتقای وب
 * (UpgradeOrchestrator) از همین کلاس استفاده می‌کنند تا منطق اجرا، تفکیک
 * دستورها و ثبت خطا یک‌جا باشد و دوباره‌کاری نشود.
 *
 * قواعد:
 *  - DDL داخل تراکنش نمی‌رود (تراکنش را می‌شکند).
 *  - هر فایل باید idempotent باشد؛ اجرای دوباره نباید خطا بدهد.
 *  - خطا متوقف‌کننده است: آمار همان فایل با موفقیت false برمی‌گردد.
 */
final class MigrationRunner
{
    /**
     * @return array{ok:bool, statements:int, duration_ms:int, error:?string}
     */
    public static function runFile(string $path): array
    {
        $t0 = microtime(true);
        $result = ['ok' => false, 'statements' => 0, 'duration_ms' => 0, 'error' => null];

        if (!is_file($path)) {
            $result['error'] = 'فایل مهاجرت پیدا نشد: ' . basename($path);
            $result['duration_ms'] = (int)round((microtime(true) - $t0) * 1000);
            return $result;
        }

        try {
            $db = Database::instance();
            if ($db->inTransaction()) {
                $result['error'] = 'تراکنش باز است؛ اجرای migration در این وضعیت ممکن نیست.';
                $result['duration_ms'] = (int)round((microtime(true) - $t0) * 1000);
                return $result;
            }

            $sql = (string)file_get_contents($path);
            $clean = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
            $statements = array_values(array_filter(array_map('trim', explode(';', $clean)), static fn ($s) => $s !== ''));

            foreach ($statements as $stmt) {
                $db->pdo()->exec($stmt);
                $result['statements']++;
            }

            $result['ok'] = true;
            Logger::info('Migration applied', ['file' => basename($path), 'statements' => $result['statements']]);
        } catch (\Throwable $e) {
            $result['error'] = mb_substr($e->getMessage(), 0, 480);
            Logger::error('Migration failed', ['file' => basename($path), 'message' => $e->getMessage()]);
        }

        $result['duration_ms'] = (int)round((microtime(true) - $t0) * 1000);
        return $result;
    }

    public static function checksum(string $path): string
    {
        return hash_file('sha256', $path) ?: '';
    }

    /**
     * همه فایل‌های ارتقا به ترتیب الفبا (نسخه‌های قدیمی‌تر اول).
     *
     * @return array<string, string> نام بدون پیشوند/پسوند => مسیر کامل
     */
    public static function upgradeFiles(string $databaseDir): array
    {
        $files = glob($databaseDir . '/upgrade_*.sql') ?: [];
        sort($files, SORT_STRING);
        $map = [];
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            $name = preg_replace('/^upgrade_/', '', $name) ?? $name;
            $map[$name] = $file;
        }
        return $map;
    }
}
