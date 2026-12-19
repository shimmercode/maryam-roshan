<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Database;
use App\Core\Logger;
use App\Services\SettingsService;

/**
 * Per-user UI preferences (theme, table density, pinned columns, ...).
 *
 * Deliberately fail-soft everywhere: a preference is a nicety, never a reason
 * to break a page. If the table is missing or the DB hiccups, callers get the
 * system default back and the request continues.
 */
final class UserPreferenceService
{
    public const THEME_KEY   = 'theme';
    public const THEME_MODES = ['light', 'dark', 'system'];

    /** @var array<int,array<string,string|null>> per-request cache */
    private static array $cache = [];

    /** @return array<string,string|null> */
    public static function all(int $userId): array
    {
        if (isset(self::$cache[$userId])) {
            return self::$cache[$userId];
        }
        ModuleSchema::ensure('platform');

        $out = [];
        try {
            $rows = Database::instance()->select(
                'SELECT pref_key, pref_value FROM user_preferences WHERE user_id = :u',
                ['u' => $userId]
            );
            foreach ($rows as $r) {
                $out[(string)$r['pref_key']] = $r['pref_value'] === null ? null : (string)$r['pref_value'];
            }
        } catch (\Throwable $e) {
            Logger::error('Reading user preferences failed', ['user' => $userId, 'message' => $e->getMessage()]);
        }

        return self::$cache[$userId] = $out;
    }

    public static function get(int $userId, string $key, ?string $default = null): ?string
    {
        $all = self::all($userId);
        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public static function set(int $userId, string $key, ?string $value): bool
    {
        ModuleSchema::ensure('platform');
        try {
            Database::instance()->execute(
                'INSERT INTO user_preferences (user_id, pref_key, pref_value)
                 VALUES (:u, :k, :v)
                 ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)',
                ['u' => $userId, 'k' => $key, 'v' => $value]
            );
            self::$cache[$userId][$key] = $value;
            return true;
        } catch (\Throwable $e) {
            Logger::error('Writing user preference failed', [
                'user' => $userId, 'key' => $key, 'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /* ----------------------------------------------------------- theme --- */

    /** The salon-wide default, used for a user who has never chosen. */
    public static function defaultTheme(): string
    {
        $v = (string)SettingsService::get('ui_default_theme', 'system');
        return in_array($v, self::THEME_MODES, true) ? $v : 'system';
    }

    public static function theme(?int $userId): string
    {
        if ($userId === null) {
            return self::defaultTheme();
        }
        $v = self::get($userId, self::THEME_KEY);
        return $v !== null && in_array($v, self::THEME_MODES, true) ? $v : self::defaultTheme();
    }

    /** @return array{ok:bool,theme:string} */
    public static function setTheme(int $userId, string $mode): array
    {
        if (!in_array($mode, self::THEME_MODES, true)) {
            return ['ok' => false, 'theme' => self::theme($userId)];
        }
        return ['ok' => self::set($userId, self::THEME_KEY, $mode), 'theme' => $mode];
    }

    public static function flush(?int $userId = null): void
    {
        if ($userId === null) {
            self::$cache = [];
            return;
        }
        unset(self::$cache[$userId]);
    }
}
