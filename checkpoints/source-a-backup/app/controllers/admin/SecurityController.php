<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;

/**
 * مرکز امنیت — /admin/security
 *
 * Everything here is read straight from the security tables the app already
 * writes on every request: login_attempts (success and failure, with IP and
 * user agent), sessions (the live session store), two_factor_auth (the real
 * enrolment/verification rows) and audit_logs. Nothing is sampled or
 * estimated; "حساب قفل‌شده" counts users whose status is SUSPENDED, and the
 * failed-attempt tiles count actual rows in today's window.
 */
final class SecurityController extends BaseController
{
    /** A session with no activity for this long is treated as idle. */
    private const IDLE_MINUTES = 30;

    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');

        $db        = Database::instance();
        $now       = date('Y-m-d H:i:s');
        $todayFrom = date('Y-m-d') . ' 00:00:00';

        $kpis = $db->selectOne(
            "SELECT
                (SELECT COUNT(*) FROM login_attempts
                  WHERE successful = 0 AND attempted_at >= :from1) AS failed_today,
                (SELECT COUNT(*) FROM login_attempts
                  WHERE successful = 1 AND attempted_at >= :from2) AS success_today,
                (SELECT COUNT(DISTINCT ip_address) FROM login_attempts
                  WHERE successful = 0 AND attempted_at >= :from3) AS failed_ips,
                (SELECT COUNT(*) FROM sessions WHERE user_id IS NOT NULL) AS active_sessions,
                (SELECT COUNT(*) FROM users
                  WHERE deleted_at IS NULL AND two_factor_enabled = 0) AS without_2fa,
                (SELECT COUNT(*) FROM users
                  WHERE deleted_at IS NULL AND status = 'SUSPENDED') AS locked_accounts,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS user_count",
            ['from1' => $todayFrom, 'from2' => $todayFrom, 'from3' => $todayFrom]
        ) ?? [];

        $logins = $db->select(
            "SELECT a.id, a.identifier, a.ip_address, a.user_agent, a.successful, a.attempted_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.id AS user_id
               FROM login_attempts a
               LEFT JOIN users u ON u.mobile = a.identifier OR u.email = a.identifier
              ORDER BY a.attempted_at DESC, a.id DESC
              LIMIT 40"
        );

        $sessions = $db->select(
            "SELECT s.id, s.user_id, s.ip_address, s.user_agent, s.last_activity, s.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.mobile, u.status AS user_status,
                    TIMESTAMPDIFF(MINUTE, s.last_activity, :now1) AS idle_minutes
               FROM sessions s
               JOIN users u ON u.id = s.user_id
              WHERE s.user_id IS NOT NULL
              ORDER BY s.last_activity DESC
              LIMIT 50",
            ['now1' => $now]
        );

        $users = $db->select(
            "SELECT u.id, u.first_name, u.last_name, u.mobile, u.email, u.status,
                    u.two_factor_enabled, u.last_login_at, u.last_login_ip,
                    b.name AS branch_name,
                    (SELECT GROUP_CONCAT(r.name SEPARATOR '، ') FROM user_roles ur
                       JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id) AS role_names,
                    (SELECT COUNT(*) FROM two_factor_auth t WHERE t.user_id = u.id) AS twofa_rows,
                    (SELECT MAX(t2.consumed_at) FROM two_factor_auth t2
                      WHERE t2.user_id = u.id AND t2.consumed_at IS NOT NULL) AS twofa_last_used,
                    (SELECT t3.channel FROM two_factor_auth t3
                      WHERE t3.user_id = u.id ORDER BY t3.id DESC LIMIT 1) AS twofa_channel,
                    (SELECT COUNT(*) FROM sessions s2 WHERE s2.user_id = u.id) AS session_count
               FROM users u
               LEFT JOIN branches b ON b.id = u.branch_id
              WHERE u.deleted_at IS NULL
              ORDER BY u.two_factor_enabled, u.first_name, u.last_name"
        );

        $audit = $db->select(
            "SELECT a.id, a.action, a.entity, a.entity_id, a.ip_address, a.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS user_name
               FROM audit_logs a
               LEFT JOIN users u ON u.id = a.user_id
              ORDER BY a.id DESC
              LIMIT 30"
        );

        // Which IPs are hammering the login form (last 24h, failures only).
        $suspiciousIps = $db->select(
            "SELECT ip_address, COUNT(*) AS attempts, MAX(attempted_at) AS last_attempt,
                    COUNT(DISTINCT identifier) AS identifiers
               FROM login_attempts
              WHERE successful = 0 AND attempted_at >= :from4
              GROUP BY ip_address
             HAVING attempts >= 3
              ORDER BY attempts DESC
              LIMIT 10",
            ['from4' => date('Y-m-d H:i:s', strtotime('-24 hours'))]
        );

        return $this->view('admin/security/index', [
            'title'         => 'مرکز امنیت',
            'kpis'          => $kpis,
            'logins'        => $logins,
            'sessions'      => $sessions,
            'users'         => $users,
            'audit'         => $audit,
            'suspiciousIps' => $suspiciousIps,
            'idleMinutes'   => self::IDLE_MINUTES,
            'currentSessionId' => session_id(),
        ]);
    }

    /** Kill one stored session row — the user is signed out on their next hit. */
    public function revokeSession(Request $request): Response
    {
        $this->authorize('settings.manage');

        $sessionId = $request->str('session_id');
        if ($sessionId === '') {
            return $this->back('error', 'شناسهٔ نشست ارسال نشده است.');
        }

        $db      = Database::instance();
        $session = $db->selectOne('SELECT id, user_id, ip_address FROM sessions WHERE id = :s', ['s' => $sessionId]);
        if ($session === null) {
            return $this->back('error', 'نشست موردنظر یافت نشد یا پیش‌تر بسته شده است.');
        }
        if ($sessionId === session_id()) {
            return $this->back('error', 'نشست جاری خودتان را از این صفحه نمی‌توانید ببندید؛ از «خروج» استفاده کنید.');
        }

        $db->delete('sessions', 'id = :s', ['s' => $sessionId]);
        AuditService::log('session_revoked', 'sessions', null, $session, ['session_id' => $sessionId]);

        return $this->back('success', 'نشست بسته شد.');
    }

    /** Turn two-factor authentication on or off for one panel user. */
    public function twoFactor(Request $request): Response
    {
        $this->authorize('settings.manage');

        $db     = Database::instance();
        $userId = $request->int('user_id');
        $enable = $request->bool('enable');
        if ($userId === null || $userId <= 0) {
            return $this->back('error', 'کاربر انتخاب‌شده معتبر نیست.');
        }

        $user = $db->selectOne(
            'SELECT id, first_name, last_name, two_factor_enabled FROM users WHERE id = :u AND deleted_at IS NULL',
            ['u' => $userId]
        );
        if ($user === null) {
            return $this->back('error', 'کاربر موردنظر یافت نشد.');
        }
        if (!$enable && (int)$user['id'] === (int)$this->userId()) {
            return $this->back('error', 'ورود دومرحله‌ای حساب خودتان را از این صفحه نمی‌توانید غیرفعال کنید.');
        }

        $db->update('users', ['two_factor_enabled' => $enable ? 1 : 0], 'id = :u', ['u' => (int)$user['id']]);
        if (!$enable) {
            // Any code still outstanding is useless once 2FA is off.
            $db->execute(
                'UPDATE two_factor_auth SET consumed_at = :c WHERE user_id = :u AND consumed_at IS NULL',
                ['c' => date('Y-m-d H:i:s'), 'u' => (int)$user['id']]
            );
        }

        AuditService::log(
            $enable ? 'two_factor_enabled' : 'two_factor_disabled',
            'users',
            (int)$user['id'],
            ['two_factor_enabled' => (int)$user['two_factor_enabled']],
            ['two_factor_enabled' => $enable ? 1 : 0]
        );

        return $this->back(
            'success',
            'ورود دومرحله‌ای برای ' . $user['first_name'] . ' ' . $user['last_name']
            . ($enable ? ' فعال شد.' : ' غیرفعال شد.')
        );
    }
}
