<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Validators\Validator;

/**
 * نقش‌ها و دسترسی‌ها — /admin/roles
 *
 * Roles with their real user counts, and a permission matrix per role that
 * writes straight to role_permissions. Two rules are enforced server-side, not
 * just hidden in the UI: SUPER_ADMIN keeps every permission and can never be
 * deleted, and nobody may strip the role that gives their own account admin
 * access (they would lock themselves out of this very screen).
 */
final class RoleController extends BaseController
{
    /** Persian headings for the permissions.module values in the DB. */
    public const MODULES = [
        'dashboard'    => 'داشبورد',
        'customers'    => 'مشتریان',
        'appointments' => 'نوبت‌دهی',
        'services'     => 'خدمات',
        'staff'        => 'پرسنل',
        'finance'      => 'مالی',
        'inventory'    => 'انبار',
        'marketing'    => 'بازاریابی',
        'reports'      => 'گزارش‌ها',
        'system'       => 'سامانه',
    ];

    /** Roles whose permission set is absolute and not editable. */
    private const LOCKED = ['SUPER_ADMIN'];

    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');

        $db = Database::instance();

        $roles = $db->select(
            "SELECT r.id, r.slug, r.name, r.description, r.is_system, r.created_at,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS user_count,
                    (SELECT COUNT(*) FROM user_roles ur2
                       JOIN users u ON u.id = ur2.user_id
                      WHERE ur2.role_id = r.id AND u.deleted_at IS NULL AND u.status = 'ACTIVE') AS active_users,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
               FROM roles r
              ORDER BY r.is_system DESC, r.id"
        );

        $permissionTotal = (int)$db->scalar('SELECT COUNT(*) FROM permissions');

        return $this->view('admin/roles/index', [
            'title'           => 'نقش‌ها و دسترسی',
            'roles'           => $roles,
            'permissionTotal' => $permissionTotal,
            'locked'          => self::LOCKED,
            'userTotal'       => (int)$db->scalar('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');

        $db   = Database::instance();
        $role = $this->role((int)$id);

        $grouped = [];
        foreach ($db->select('SELECT id, slug, name, module FROM permissions ORDER BY module, slug') as $p) {
            $grouped[(string)$p['module']][] = $p;
        }

        $assigned = array_map(
            static fn ($r) => (int)$r['permission_id'],
            $db->select('SELECT permission_id FROM role_permissions WHERE role_id = :r', ['r' => (int)$role['id']])
        );

        $users = $db->select(
            "SELECT u.id, u.first_name, u.last_name, u.mobile, u.status, b.name AS branch_name
               FROM user_roles ur
               JOIN users u ON u.id = ur.user_id
               LEFT JOIN branches b ON b.id = u.branch_id
              WHERE ur.role_id = :r AND u.deleted_at IS NULL
              ORDER BY u.first_name, u.last_name",
            ['r' => (int)$role['id']]
        );

        return $this->view('admin/roles/show', [
            'title'       => 'دسترسی‌های نقش ' . $role['name'],
            'role'        => $role,
            'grouped'     => $grouped,
            'modules'     => self::MODULES,
            'assigned'    => $assigned,
            'users'       => $users,
            'isLocked'    => in_array((string)$role['slug'], self::LOCKED, true),
            'canDelete'   => $this->deletable($role),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('settings.manage');

        $data = Validator::validate(
            [
                'slug'        => strtoupper(str_replace([' ', '-'], '_', $request->str('slug'))),
                'name'        => $request->str('name'),
                'description' => $request->str('description'),
            ],
            [
                'slug'        => 'required|string|max:50|regex:/^[A-Z][A-Z0-9_]*$/|unique:roles,slug',
                'name'        => 'required|string|max:100',
                'description' => 'nullable|string|max:255',
            ],
            [
                'slug'        => 'شناسهٔ نقش',
                'name'        => 'نام نقش',
                'description' => 'توضیح',
            ]
        );

        $id = Database::instance()->insert('roles', [
            'slug'        => $data['slug'],
            'name'        => $data['name'],
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'is_system'   => 0,
        ]);
        AuditService::log('role_created', 'roles', $id, null, $data);

        return $this->redirect('/admin/roles/' . $id, 'success', 'نقش «' . $data['name'] . '» ساخته شد. اکنون دسترسی‌ها را انتخاب کنید.');
    }

    /** Save the checkbox grid into role_permissions. */
    public function savePermissions(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');

        $db   = Database::instance();
        $role = $this->role((int)$id);

        if (in_array((string)$role['slug'], self::LOCKED, true)) {
            return $this->back('error', 'دسترسی‌های نقش «مدیر ارشد» ثابت است و قابل تغییر نیست.');
        }

        $requested = array_values(array_unique(array_filter(array_map('intval', $request->arr('permissions')))));
        $valid     = [];
        if ($requested !== []) {
            $ids = implode(',', $requested);
            foreach ($db->select("SELECT id FROM permissions WHERE id IN ({$ids})") as $row) {
                $valid[] = (int)$row['id'];
            }
        }

        // Never let the acting user strip the permission that gates this page
        // from a role that is their own only source of it.
        if ($this->wouldLockMeOut($role, $valid)) {
            return $this->back('error', 'با این تغییر دسترسی «مدیریت تنظیمات» را از حساب خودتان می‌گیرید؛ عملیات انجام نشد.');
        }

        $before = array_map(
            static fn ($r) => (int)$r['permission_id'],
            $db->select('SELECT permission_id FROM role_permissions WHERE role_id = :r', ['r' => (int)$role['id']])
        );

        $db->transaction(function () use ($db, $role, $valid): void {
            $db->delete('role_permissions', 'role_id = :r', ['r' => (int)$role['id']]);
            foreach ($valid as $pid) {
                $db->insert('role_permissions', ['role_id' => (int)$role['id'], 'permission_id' => $pid]);
            }
        });

        AuditService::log(
            'role_permissions_updated',
            'roles',
            (int)$role['id'],
            ['permissions' => $before],
            ['permissions' => $valid]
        );

        return $this->redirect(
            '/admin/roles/' . (int)$role['id'],
            'success',
            'دسترسی‌های نقش ذخیره شد (' . count($valid) . ' مورد). کاربران پس از ورود بعدی تغییر را می‌بینند.'
        );
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->authorize('settings.manage');

        $db   = Database::instance();
        $role = $this->role((int)$id);

        if (!$this->deletable($role)) {
            return $this->back('error', 'این نقش سیستمی یا دارای کاربر است و حذف نمی‌شود.');
        }

        $db->transaction(function () use ($db, $role): void {
            $db->delete('role_permissions', 'role_id = :r', ['r' => (int)$role['id']]);
            $db->delete('roles', 'id = :r', ['r' => (int)$role['id']]);
        });
        AuditService::log('role_deleted', 'roles', (int)$role['id'], $role, null);

        return $this->redirect('/admin/roles', 'success', 'نقش حذف شد.');
    }

    /* ================================================================== */

    /** @param array<string,mixed> $role */
    private function deletable(array $role): bool
    {
        if ((int)$role['is_system'] === 1 || in_array((string)$role['slug'], self::LOCKED, true)) {
            return false;
        }
        $users = (int)Database::instance()->scalar(
            'SELECT COUNT(*) FROM user_roles WHERE role_id = :r',
            ['r' => (int)$role['id']]
        );
        return $users === 0;
    }

    /**
     * Would saving $permissionIds on $role leave the acting user without
     * settings.manage? SUPER_ADMIN bypasses permissions entirely, so it is
     * never at risk.
     *
     * @param array<string,mixed> $role
     * @param array<int,int>      $permissionIds
     */
    private function wouldLockMeOut(array $role, array $permissionIds): bool
    {
        $roles = (array)($this->user()['roles'] ?? []);
        if (in_array('SUPER_ADMIN', $roles, true)) {
            return false;
        }
        $db     = Database::instance();
        $userId = (int)$this->userId();

        $gate = (int)$db->scalar("SELECT id FROM permissions WHERE slug = 'settings.manage'");
        if ($gate === 0 || in_array($gate, $permissionIds, true)) {
            // The gate stays on this role — nothing to lose.
            return false;
        }

        $mine = (int)$db->scalar(
            'SELECT COUNT(*) FROM user_roles WHERE user_id = :u AND role_id = :r',
            ['u' => $userId, 'r' => (int)$role['id']]
        );
        if ($mine === 0) {
            return false; // not one of my roles
        }

        $elsewhere = (int)$db->scalar(
            'SELECT COUNT(*) FROM user_roles ur
               JOIN role_permissions rp ON rp.role_id = ur.role_id
              WHERE ur.user_id = :u AND ur.role_id <> :r AND rp.permission_id = :p',
            ['u' => $userId, 'r' => (int)$role['id'], 'p' => $gate]
        );
        return $elsewhere === 0;
    }

    private function role(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM roles WHERE id = :r', ['r' => $id]);
        if ($row === null) {
            $this->notFound('نقش موردنظر یافت نشد.');
        }
        return $row;
    }
}
