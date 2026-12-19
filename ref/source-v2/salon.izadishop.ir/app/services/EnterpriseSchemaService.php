<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;

/**
 * Self-installing schema for the enterprise module (workflow / approvals).
 *
 * Same contract as OperationsSchemaService: the web installer only runs
 * database/schema.sql + database/seeds.sql, and a shared cPanel host gives no
 * console access, so this module applies its own idempotent SQL file
 * (database/modules/enterprise.sql) the first time one of its screens is
 * opened. A marker file in storage/cache keeps the cost at a single is_file()
 * call on every later request.
 */
final class EnterpriseSchemaService
{
    private static bool $checkedThisRequest = false;

    public static function ensure(): void
    {
        if (self::$checkedThisRequest) {
            return;
        }
        self::$checkedThisRequest = true;

        $marker = self::markerPath();
        if (is_file($marker)) {
            return;
        }

        $file = dirname(__DIR__, 2) . '/database/modules/enterprise.sql';
        if (!is_file($file)) {
            return;
        }

        try {
            $pdo = Database::instance()->pdo();
            foreach (self::statements((string)file_get_contents($file)) as $sql) {
                $pdo->exec($sql);
            }
            @mkdir(dirname($marker), 0775, true);
            @file_put_contents($marker, date('c'), LOCK_EX);
        } catch (\Throwable $e) {
            // Never take a page down because of the migration; the screens
            // degrade to whatever already exists and the error is logged.
            Logger::error('Enterprise module schema failed', ['message' => $e->getMessage()]);
        }
    }

    /** Force a re-run (used by tests / after a manual DB restore). */
    public static function forget(): void
    {
        self::$checkedThisRequest = false;
        @unlink(self::markerPath());
    }

    private static function markerPath(): string
    {
        $storage = (string)Config::get('app.storage_path', dirname(__DIR__, 2) . '/storage');
        return $storage . '/cache/enterprise-schema-' . md5((string)Config::get('app.version', '0')) . '.lock';
    }

    /** Split on semicolons outside quotes and comments. */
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
