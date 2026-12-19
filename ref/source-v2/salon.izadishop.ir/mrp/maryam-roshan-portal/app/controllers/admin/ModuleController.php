<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Platform\ModuleRegistry;
use App\Services\Platform\ModuleTableBuilder;

/**
 * کنترلر مشترک همه‌ی ماژول‌های اختصاصی.
 *
 * یک کنترلر برای سی‌وپنج ماژول: مجوز، اعتبارسنجی، حذف نرم و ثبت رویداد
 * یک‌بار نوشته شده و برای همه یکسان اجرا می‌شود. توصیف هر ماژول در
 * ModuleRegistry است.
 *
 * نکته امنیتی: نام ماژول همیشه در برابر فهرست ثبت‌شده بررسی می‌شود و نام
 * ستون‌ها فقط از همان توصیف می‌آید — هیچ نام جدول یا ستونی از ورودی کاربر
 * ساخته نمی‌شود، پس جای تزریق SQL باقی نمی‌ماند.
 */
final class ModuleController extends BaseController
{
    /** ماژول معتبر، وگرنه ۴۰۴. */
    private function module(string $key): array
    {
        $m = ModuleRegistry::get($key);
        if ($m === null) {
            $this->notFound('ماژول مورد نظر یافت نشد.');
        }
        return $m;
    }

    public function index(Request $request, string $key): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);

        if (!ModuleTableBuilder::ensure($key)) {
            return $this->view('admin/modules/index', [
                'title' => $m['title'], 'moduleKey' => $key, 'module' => $m, 'profile' => ModuleRegistry::profile($key),
                'rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1,
                'q' => '', 'unavailable' => true,
            ]);
        }

        $db    = Database::instance();
        $table = ModuleRegistry::table($key);
        $q     = trim((string)$request->input('q', ''));
        $page  = max(1, (int)$request->input('page', 1));
        $per   = 25;

        // جستجو فقط روی فیلدهای متنیِ خودِ توصیف
        $where  = ['deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $textCols = [];
            foreach ($m['fields'] as [$name, , $type]) {
                if (in_array($type, ['text', 'textarea', 'select'], true)) {
                    $textCols[] = sprintf('`%s` LIKE :q', $name);
                }
            }
            if ($textCols !== []) {
                $where[]     = '(' . implode(' OR ', $textCols) . ')';
                $params['q'] = '%' . $q . '%';
            }
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)$db->scalar(sprintf('SELECT COUNT(*) FROM `%s` WHERE %s', $table, $whereSql), $params);
        $pages = max(1, (int)ceil($total / $per));
        $page  = min($page, $pages);

        $rows = $db->select(
            sprintf(
                'SELECT * FROM `%s` WHERE %s ORDER BY id DESC LIMIT %d OFFSET %d',
                $table,
                $whereSql,
                $per,
                ($page - 1) * $per
            ),
            $params
        );

        return $this->view('admin/modules/index', [
            'title' => $m['title'], 'moduleKey' => $key, 'module' => $m,
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'q' => $q, 'unavailable' => false,
        ]);
    }

    public function create(Request $request, string $key): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);
        ModuleTableBuilder::ensure($key);

        return $this->view('admin/modules/form', [
            'title' => 'افزودن — ' . $m['title'],
            'moduleKey' => $key, 'module' => $m, 'profile' => ModuleRegistry::profile($key), 'row' => null,
        ]);
    }

    public function edit(Request $request, string $key, string $id): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);
        ModuleTableBuilder::ensure($key);

        $row = Database::instance()->selectOne(
            sprintf('SELECT * FROM `%s` WHERE id = :id AND deleted_at IS NULL', ModuleRegistry::table($key)),
            ['id' => (int)$id]
        );
        if ($row === null) {
            $this->notFound('رکورد یافت نشد.');
        }

        return $this->view('admin/modules/form', [
            'title' => 'ویرایش — ' . $m['title'],
            'moduleKey' => $key, 'module' => $m, 'profile' => ModuleRegistry::profile($key), 'row' => $row,
        ]);
    }

    public function store(Request $request, string $key): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);

        if (!ModuleTableBuilder::ensure($key)) {
            return $this->redirect('/admin/m/' . $key, 'error', 'جدول این ماژول هنوز آماده نیست. دوباره تلاش کنید.');
        }

        [$data, $errors] = $this->collect($request, $m);
        if ($errors !== []) {
            return $this->redirect('/admin/m/' . $key . '/create', 'error', reset($errors));
        }

        $user = AuthService::currentUser();
        $data['created_by'] = $user['id'] ?? null;
        $data['branch_id']  = $user['branch_id'] ?? null;

        $id = Database::instance()->insert(ModuleRegistry::table($key), $data);
        AuditService::log('MODULE_CREATE', 'module:' . $key, $id, null, $data);

        return $this->redirect('/admin/m/' . $key, 'success', 'رکورد ثبت شد.');
    }

    public function update(Request $request, string $key, string $id): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);
        ModuleTableBuilder::ensure($key);

        $table = ModuleRegistry::table($key);
        $db    = Database::instance();

        $before = $db->selectOne(
            sprintf('SELECT * FROM `%s` WHERE id = :id AND deleted_at IS NULL', $table),
            ['id' => (int)$id]
        );
        if ($before === null) {
            $this->notFound('رکورد یافت نشد.');
        }

        [$data, $errors] = $this->collect($request, $m);
        if ($errors !== []) {
            return $this->redirect('/admin/m/' . $key . '/' . $id . '/edit', 'error', reset($errors));
        }

        $sets   = [];
        $params = ['id' => (int)$id];
        foreach ($data as $col => $val) {
            $sets[] = sprintf('`%s` = :%s', $col, $col);
            $params[$col] = $val;
        }
        $db->execute(
            sprintf('UPDATE `%s` SET %s, updated_at = NOW() WHERE id = :id', $table, implode(', ', $sets)),
            $params
        );

        AuditService::log('MODULE_UPDATE', 'module:' . $key, (int)$id, $before, $data);

        return $this->redirect('/admin/m/' . $key, 'success', 'تغییرات ذخیره شد.');
    }

    public function destroy(Request $request, string $key, string $id): Response
    {
        $m = $this->module($key);
        $this->authorize($m['permission']);
        ModuleTableBuilder::ensure($key);

        // حذف نرم: رکورد از فهرست می‌رود ولی برای حسابرسی باقی می‌ماند
        Database::instance()->execute(
            sprintf('UPDATE `%s` SET deleted_at = NOW() WHERE id = :id', ModuleRegistry::table($key)),
            ['id' => (int)$id]
        );
        AuditService::log('MODULE_DELETE', 'module:' . $key, (int)$id, null, null);

        return $this->redirect('/admin/m/' . $key, 'success', 'رکورد حذف شد.');
    }

    /**
     * خواندن و اعتبارسنجی ورودی بر پایه توصیف ماژول.
     *
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    private function collect(Request $request, array $m): array
    {
        $data   = [];
        $errors = [];

        foreach ($m['fields'] as [$name, $label, $type, $opts]) {
            $raw = $request->input($name);

            if ($type === 'bool') {
                $data[$name] = $request->bool($name) ? 1 : 0;
                continue;
            }

            $val = is_string($raw) ? trim($raw) : $raw;

            if (($opts['required'] ?? false) && ($val === null || $val === '')) {
                $errors[$name] = sprintf('وارد کردن «%s» الزامی است.', $label);
                continue;
            }

            if ($val === null || $val === '') {
                $data[$name] = null;
                continue;
            }

            if ($type === 'number' || $type === 'money') {
                // ارقام فارسی و جداکننده هزارگان را کاربر می‌نویسد، پایگاه داده نمی‌فهمد
                $n = str_replace(
                    ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', ',', '٬', ' '],
                    ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '', '', ''],
                    (string)$val
                );
                if (!is_numeric($n)) {
                    $errors[$name] = sprintf('«%s» باید عدد باشد.', $label);
                    continue;
                }
                $data[$name] = (float)$n;
                continue;
            }

            if ($type === 'select') {
                $allowed = array_keys((array)($opts['options'] ?? []));
                if ($allowed !== [] && !in_array((string)$val, $allowed, true)) {
                    $errors[$name] = sprintf('مقدار «%s» معتبر نیست.', $label);
                    continue;
                }
            }

            $data[$name] = (string)$val;
        }

        return [$data, $errors];
    }
}
