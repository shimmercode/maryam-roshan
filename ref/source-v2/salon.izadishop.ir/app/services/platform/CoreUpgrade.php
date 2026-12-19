<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;

/**
 * Brings an existing installation up to the current core schema without the
 * owner touching phpMyAdmin.
 *
 * Production incident this fixes: «آیین‌نامه و اسناد» and the staff-profile
 * form tabs answered «۵۰۰ خطای داخلی سرور» because upgrade_0.1.4.sql had never
 * been run on the host, so the `documents` (and sibling) tables did not exist.
 * The same was true of the 0.1.5 live-operations tables used by the staff
 * panel heartbeat.
 *
 * - database/modules/core.sql holds only CREATE TABLE IF NOT EXISTS
 *   statements and is applied through ModuleSchema (one is_file() per request
 *   afterwards).
 * - The two columns 0.1.4 added to performance_evaluations are added here
 *   after an information_schema check, because "ADD COLUMN IF NOT EXISTS"
 *   is not available on MySQL < 8.0.29.
 * - Storage folders the app writes into are recreated if the host lost them.
 */
final class CoreUpgrade
{
    private static bool $ran = false;

    public static function ensure(): void
    {
        if (self::$ran) {
            return;
        }
        self::$ran = true;

        ModuleSchema::ensure('core');

        $marker = self::storage() . '/cache/core-columns-021.lock';
        if (is_file($marker)) {
            return;
        }
        try {
            self::addColumn('performance_evaluations', 'special_score', "DECIMAL(4,2) NOT NULL DEFAULT 0.00 AFTER total_score");
            self::addColumn('performance_evaluations', 'rank_label', "VARCHAR(20) NULL AFTER level");
            foreach (['documents', 'backups', 'exports', 'invoices', 'logs', 'cache'] as $dir) {
                $path = self::storage() . '/' . $dir;
                if (!is_dir($path)) {
                    @mkdir($path, 0775, true);
                }
            }
            @file_put_contents($marker, date('c'), LOCK_EX);
        } catch (\Throwable $e) {
            Logger::error('Core upgrade failed', ['message' => $e->getMessage()]);
        }

        // همه فایل‌های ارتقا (به‌ترتیب نسخه) یک‌بار و با نشانگر دیسکی اجرا می‌شوند؛
        // فایل‌های idempotent جدید (مثل 0.3.0_wizards) خودبه‌خود سر جایشان می‌آیند.
        foreach (array_keys(MigrationRunner::upgradeFiles(dirname(__DIR__, 3) . '/database')) as $name) {
            self::applyUpgradeFile($name);
        }
    }

    /**
     * اجرای یک فایل ارتقا، یک‌بار برای همیشه.
     *
     * برخلاف فایل‌های ماژول که فقط CREATE TABLE IF NOT EXISTS دارند، فایل‌های
     * ارتقا دستور UPDATE هم دارند و نباید دوبار اجرا شوند. نشانگر روی دیسک
     * همین را تضمین می‌کند.
     *
     * دلیل وجودش: مالک سالن نباید برای رفع یک ایراد، دستی وارد phpMyAdmin
     * شود. نمونه‌ی واقعی همین نسخه است — نشانی سرویس هوش مصنوعی روی
     * نصب‌های قدیمی هنوز به OpenAI اشاره می‌کرد و کلید OpenRouter را رد
     * می‌کرد.
     */
    private static function applyUpgradeFile(string $name): void
    {
        $marker = self::storage() . '/cache/upgrade-' . $name . '.lock';
        if (is_file($marker)) {
            return;
        }

        $file = dirname(__DIR__, 3) . '/database/upgrade_' . $name . '.sql';
        if (!is_file($file)) {
            return;
        }

        try {
            $db = Database::instance();
            if ($db->inTransaction()) {
                return; // DDL داخل تراکنش، تراکنش را می‌شکند
            }

            $sql = (string)file_get_contents($file);
            // حذف توضیحات خط به خط، سپس جدا کردن دستورها
            $clean = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
            foreach (array_filter(array_map('trim', explode(';', $clean))) as $stmt) {
                $db->pdo()->exec($stmt);
            }

            @file_put_contents($marker, date('c'), LOCK_EX);
            Logger::info('Upgrade applied', ['upgrade' => $name]);
        } catch (\Throwable $e) {
            Logger::error('Upgrade failed', [
                'upgrade' => $name,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private static function addColumn(string $table, string $column, string $definition): void
    {
        $db = Database::instance();
        $tableExists = (int)$db->scalar(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t',
            ['t' => $table]
        );
        if ($tableExists === 0) {
            return;
        }
        $exists = (int)$db->scalar(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c',
            ['t' => $table, 'c' => $column]
        );
        if ($exists === 0) {
            $db->pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private static function storage(): string
    {
        return (string)Config::get('app.storage_path', dirname(__DIR__, 3) . '/storage');
    }
}
