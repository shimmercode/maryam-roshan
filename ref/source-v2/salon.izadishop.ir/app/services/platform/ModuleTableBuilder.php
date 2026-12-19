<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Database;
use App\Core\Logger;

/**
 * ساخت جدول هر ماژول اختصاصی از روی توصیف آن.
 *
 * جدول‌ها به‌جای یک فایل SQL بزرگ، از روی ModuleRegistry ساخته می‌شوند تا
 * توصیف و ساختار هرگز از هم جدا نیفتند: افزودن یک فیلد به توصیف، ستون آن
 * را هم می‌سازد.
 *
 * دو قاعده‌ی مهم:
 *
 *   ۱. مثل ModuleSchema، هرگز داخل تراکنش اجرا نمی‌شود — CREATE TABLE در
 *      MySQL تراکنش باز را می‌بندد.
 *
 *   ۲. فقط ستون اضافه می‌کند، هرگز حذف نمی‌کند. اگر فیلدی از توصیف برداشته
 *      شود، ستونش با داده‌هایش سر جایش می‌ماند؛ حذف داده باید تصمیم آگاهانه
 *      باشد نه اثر جانبی یک ویرایش.
 */
final class ModuleTableBuilder
{
    /** @var array<string,bool> */
    private static array $done = [];

    /** نگاشت نوع فیلد به نوع ستون. */
    private static function columnType(string $type): string
    {
        return match ($type) {
            'number'   => 'DECIMAL(14,2) NULL',
            'money'    => 'DECIMAL(14,2) NULL',
            'date'     => 'DATE NULL',
            'datetime' => 'DATETIME NULL',
            'bool'     => 'TINYINT(1) NOT NULL DEFAULT 0',
            'textarea' => 'TEXT NULL',
            default    => 'VARCHAR(255) NULL',
        };
    }

    /**
     * اطمینان از وجود جدول ماژول.
     *
     * @return bool آیا جدول آماده است؟ در صورت false، فراخوان باید صرف‌نظر کند.
     */
    public static function ensure(string $key): bool
    {
        if (isset(self::$done[$key])) {
            return self::$done[$key];
        }

        $module = ModuleRegistry::get($key);
        if ($module === null) {
            return false;
        }

        try {
            $db = Database::instance();

            // DDL داخل تراکنش، تراکنش را می‌شکند — بگذار دفعه بعد ساخته شود
            if ($db->inTransaction()) {
                return false;
            }

            $table = ModuleRegistry::table($key);
            $cols  = [];
            foreach ($module['fields'] as [$name, , $type]) {
                $cols[] = sprintf('  `%s` %s', $name, self::columnType((string)$type));
            }

            $sql = sprintf(
                "CREATE TABLE IF NOT EXISTS `%s` (\n"
                . "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,\n"
                . "  branch_id INT UNSIGNED NULL,\n"
                . "%s,\n"
                . "  created_by INT UNSIGNED NULL,\n"
                . "  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n"
                . "  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n"
                . "  deleted_at DATETIME NULL,\n"
                . "  PRIMARY KEY (id),\n"
                . "  KEY idx_%s_deleted (deleted_at),\n"
                . "  KEY idx_%s_branch (branch_id)\n"
                . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                $table,
                implode(",\n", $cols),
                $key,
                $key
            );

            $db->pdo()->exec($sql);

            // ستون‌های تازه‌ی توصیف را به جدول موجود اضافه کن
            $existing = [];
            foreach ($db->select(sprintf('SHOW COLUMNS FROM `%s`', $table)) as $row) {
                $existing[(string)($row['Field'] ?? '')] = true;
            }
            foreach ($module['fields'] as [$name, , $type]) {
                if (!isset($existing[$name])) {
                    $db->pdo()->exec(sprintf(
                        'ALTER TABLE `%s` ADD COLUMN `%s` %s',
                        $table,
                        $name,
                        self::columnType((string)$type)
                    ));
                }
            }

            self::$done[$key] = true;
            return true;
        } catch (\Throwable $e) {
            Logger::error('Module table build failed', [
                'module'  => $key,
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /** برای آزمون و بازیابی پشتیبان. */
    public static function forget(?string $key = null): void
    {
        if ($key === null) {
            self::$done = [];
            return;
        }
        unset(self::$done[$key]);
    }
}
