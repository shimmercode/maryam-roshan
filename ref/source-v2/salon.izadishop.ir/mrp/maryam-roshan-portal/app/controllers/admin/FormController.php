<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;
use App\Services\Forms\EvaluationRanking;
use App\Services\Forms\FormCalculator;
use App\Services\Forms\FormChainService;
use App\Services\Forms\FormSchema;
use App\Services\Forms\FormService;
use App\Services\Forms\FormWorkflowService;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * مدیریت فرم‌ها — /admin/forms
 *
 * Two audiences share these screens, separated by scope rather than by
 * duplicate code:
 *   - managers (forms.approve) see every submission and can review them
 *   - specialists see only rows whose staff_id is their own
 *
 * The scope is applied in SQL (`scopeClause()`), never by hiding buttons —
 * a specialist who guesses another submission's id still gets a 403.
 */
final class FormController extends BaseController
{
    /* ------------------------------------------------------- فهرست فرم‌ها */

    public function index(Request $request): Response
    {
        $this->authorize('forms.view');
        ModuleSchema::ensure('forms');

        $db       = Database::instance();
        $category = strtoupper($request->str('category'));
        $valid    = ['EVALUATION', 'CONTRACT', 'HR', 'FINANCE', 'OPERATIONS', 'OTHER'];
        if (!in_array($category, $valid, true)) {
            $category = '';
        }

        $where  = 'f.deleted_at IS NULL';
        $params = [];
        if ($category !== '') {
            $where .= ' AND f.category = :cat';
            $params['cat'] = $category;
        }

        [$scopeSql, $scopeParams] = $this->scopeClause('s');

        $forms = $db->select(
            "SELECT f.*,
                    (SELECT COUNT(*) FROM form_submissions s
                      WHERE s.form_id = f.id AND s.deleted_at IS NULL {$scopeSql}) AS submission_count,
                    (SELECT COUNT(*) FROM form_submissions s
                      WHERE s.form_id = f.id AND s.deleted_at IS NULL
                        AND s.status IN ('SUBMITTED','UNDER_REVIEW') {$scopeSql}) AS pending_count,
                    (SELECT COUNT(*) FROM form_versions v WHERE v.form_id = f.id) AS version_count
               FROM forms f
              WHERE {$where}
              ORDER BY f.sort_order, f.id",
            $params + $scopeParams
        );

        $grouped = [];
        foreach ($forms as $f) {
            $grouped[(string)$f['category']][] = $f;
        }

        return $this->view('admin/forms/index', [
            'title'      => 'فرم‌ها',
            'forms'      => $forms,
            'grouped'    => $grouped,
            'category'   => $category,
            'categories' => self::CATEGORIES,
            'canDesign'  => AuthService::can('forms.design'),
            'canApprove' => AuthService::can('forms.approve'),
            'canCreate'  => AuthService::can('forms.create'),
            'staff'      => $this->staffOptions(),
            'inboxCount' => $this->inboxCount(),
        ]);
    }

    /** کارتابل: نمونه‌هایی که منتظر اقدام این کاربر هستند. */
    public function inbox(Request $request): Response
    {
        $this->authorize('forms.view');
        ModuleSchema::ensure('forms');

        [$scopeSql, $scopeParams] = $this->scopeClause('s');

        // Reviewers wait on submitted work; owners wait on their own drafts
        // and anything sent back for correction.
        $statuses = AuthService::can('forms.approve')
            ? ['SUBMITTED', 'UNDER_REVIEW']
            : ['DRAFT', 'IN_PROGRESS', 'NEEDS_REVISION'];

        $in = implode(',', array_map(static fn ($i) => ':st' . $i, array_keys($statuses)));
        $params = $scopeParams;
        foreach ($statuses as $i => $st) {
            $params['st' . $i] = $st;
        }

        $rows = Database::instance()->select(
            "SELECT s.*, f.title AS form_title, f.category, f.icon,
                    CONCAT(st.first_name, ' ', st.last_name) AS staff_name
               FROM form_submissions s
               JOIN forms f      ON f.id = s.form_id
               LEFT JOIN staff st ON st.id = s.staff_id
              WHERE s.deleted_at IS NULL AND s.status IN ({$in}) {$scopeSql}
              ORDER BY FIELD(s.status,'NEEDS_REVISION','SUBMITTED','UNDER_REVIEW','DRAFT','IN_PROGRESS'),
                       s.updated_at DESC",
            $params
        );

        return $this->view('admin/forms/inbox', [
            'title'      => 'کارتابل فرم‌ها',
            'rows'       => $rows,
            'isReviewer' => AuthService::can('forms.approve'),
            'statuses'   => FormWorkflowService::STATUSES,
        ]);
    }

    /** فهرست نمونه‌های یک فرم. */
    public function submissions(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $formId = (int)$id;
        $form   = FormService::find($formId);
        if ($form === null) {
            $this->notFound('فرم موردنظر یافت نشد.');
        }

        $status = strtoupper($request->str('status'));
        if (!array_key_exists($status, FormWorkflowService::STATUSES)) {
            $status = '';
        }

        [$scopeSql, $params] = $this->scopeClause('s');
        $params['f'] = $formId;
        $extra = '';
        if ($status !== '') {
            $extra = ' AND s.status = :st';
            $params['st'] = $status;
        }

        $rows = Database::instance()->select(
            "SELECT s.*, CONCAT(st.first_name, ' ', st.last_name) AS staff_name,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
                    v.version
               FROM form_submissions s
               LEFT JOIN staff st     ON st.id = s.staff_id
               LEFT JOIN customers c  ON c.id = s.customer_id
               JOIN form_versions v   ON v.id = s.version_id
              WHERE s.form_id = :f AND s.deleted_at IS NULL {$scopeSql}{$extra}
              ORDER BY s.created_at DESC, s.id DESC",
            $params
        );

        return $this->view('admin/forms/submissions', [
            'title'      => $form['title'],
            'form'       => $form,
            'rows'       => $rows,
            'status'     => $status,
            'statuses'   => FormWorkflowService::STATUSES,
            'staff'      => $this->staffOptions(),
            'canCreate'  => AuthService::can('forms.create'),
        ]);
    }

    /* --------------------------------------------------- ایجاد نمونه جدید */

    public function startSubmission(Request $request, string $id): Response
    {
        $this->authorize('forms.create');
        $formId = (int)$id;

        $staffId = $request->int('staff_id');
        // A specialist may only ever open a form against their own record.
        $own = $this->currentStaffId();
        if ($own !== null && !AuthService::can('forms.approve')) {
            $staffId = $own;
        }

        $submission = FormService::startSubmission(
            $formId,
            $staffId,
            $request->int('customer_id'),
            $this->scopedBranchId() ?? $request->int('branch_id'),
            $this->userId(),
            $request
        );

        // درخواست AJAX از روی کارت فرم: به‌جای پرش به صفحه، آدرس پنل برگردد
        // تا فرم در همان کشو باز شود (الزام «فرم در یک پنل جدا باز شود»).
        if ($request->wantsJson()) {
            return $this->json([
                'id'        => (int)$submission['id'],
                'panel_url' => url('/admin/forms/submissions/' . (int)$submission['id'] . '/panel'),
                'page_url'  => url('/admin/forms/submissions/' . (int)$submission['id']),
            ]);
        }

        return $this->redirect(
            '/admin/forms/submissions/' . (int)$submission['id'],
            'success',
            'فرم ایجاد شد. اکنون می‌توانید آن را تکمیل کنید.'
        );
    }

    /* ------------------------------------------------------ Form Workspace */

    public function workspace(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $submission = $this->loadSubmissionOrFail((int)$id);

        $schema   = json_decode((string)$submission['schema_json'], true) ?: [];
        $data     = json_decode((string)$submission['data_json'], true) ?: [];
        $computed = json_decode((string)($submission['computed_json'] ?? ''), true) ?: [];

        $actorStaffId = $this->currentStaffId();
        $isOwner = $submission['staff_id'] !== null
            && $actorStaffId !== null
            && (int)$submission['staff_id'] === $actorStaffId;

        return $this->view('admin/forms/workspace', [
            'title'       => (string)$submission['form_title'],
            'submission'  => $submission,
            'schema'      => $schema,
            'sections'    => FormSchema::sections($schema),
            'data'        => $data,
            'computed'    => $computed,
            'history'     => FormService::historyOf((int)$submission['id']),
            'transitions' => FormWorkflowService::availableFor($submission, $this->userId(), $actorStaffId),
            'canEdit'     => $this->canEdit($submission, $isOwner),
            'isOwner'     => $isOwner,
            'statuses'    => FormWorkflowService::STATUSES,
            'autosave'    => (int)SettingsService::get('forms_autosave_seconds', 45),
            'ranking'     => $this->rankingFor($submission, $computed),
            // زنجیره: مرحله قبل، مراحل بعدِ ممکن، مراحل ساخته‌شده و بسته‌ها.
            'chainSource' => FormChainService::sourceOf($submission),
            'chainNext'   => FormChainService::linksFrom((string)$submission['form_code'], (string)$submission['status']),
            'chainDone'   => FormChainService::descendantsOf((int)$submission['id']),
            'chainPacks'  => FormChainService::instancesOf((int)$submission['id']),
        ]);
    }

    /** ذخیره پاسخ‌ها — هم برای «ذخیره پیش‌نویس» و هم ذخیره کامل. */
    public function save(Request $request, string $id): Response
    {
        $this->authorize('forms.edit');
        $submission = $this->loadSubmissionOrFail((int)$id);

        $isOwner = $this->isOwner($submission);
        if (!$this->canEdit($submission, $isOwner)) {
            throw new BusinessException(
                'این فرم در وضعیت «' . FormWorkflowService::label((string)$submission['status'])
                . '» قابل ویرایش نیست.',
                'FORM_NOT_EDITABLE',
                403
            );
        }

        $draft  = $request->bool('draft', true);
        $schema = json_decode((string)$submission['schema_json'], true) ?: [];

        // Only known field keys are read; anything else in the payload is ignored.
        $input = [];
        foreach ($schema as $field) {
            $key = (string)$field['key'];
            if (($field['type'] ?? '') === 'checklist') {
                $input[$key] = $request->arr($key);
            } else {
                $input[$key] = $request->input($key);
            }
        }

        $clean = FormService::saveData((int)$submission['id'], $input, $draft, $this->userId(), $request);

        if ($request->wantsJson()) {
            return $this->json([
                'saved'    => true,
                'data'     => $clean,
                'computed' => FormCalculator::summary($schema, $clean),
                'saved_at' => date('H:i'),
            ]);
        }
        return $this->redirect('/admin/forms/submissions/' . (int)$submission['id'], 'success', 'اطلاعات فرم ذخیره شد.');
    }

    /** اجرای یک انتقال گردش کار. */
    public function transition(Request $request, string $id): Response
    {
        $this->authorize('forms.view'); // the real gate is inside the workflow engine
        $submission = $this->loadSubmissionOrFail((int)$id);

        $to = strtoupper($request->str('to_status'));
        FormService::transition(
            (int)$submission['id'],
            $to,
            $request->str('comment') ?: null,
            $this->userId(),
            $this->currentStaffId(),
            $request
        );

        return $this->redirect(
            '/admin/forms/submissions/' . (int)$submission['id'],
            'success',
            'وضعیت فرم به «' . FormWorkflowService::label($to) . '» تغییر کرد.'
        );
    }

    /* ----------------------------------------------- زنجیره و بسته فرم‌ها */

    /**
     * ساخت مرحله بعدی زنجیره از روی این فرم.
     *
     * الزام کارفرما: «خروجی جدول مدیریت مشتریان می‌نشیند توی فرم ارزیابی
     * عملکرد، خروجی این می‌رود برای جدول امتیازبندی و رتبه‌بندی و در نهایت
     * برای صورتجلسه». اینجا آن انتقال یک کلیک است، نه تایپ دوباره.
     */
    public function advance(Request $request, string $id): Response
    {
        $this->authorize('forms.create');
        $submission = $this->loadSubmissionOrFail((int)$id);

        $target = trim($request->str('target_form'));
        if ($target === '') {
            throw new BusinessException('فرم مقصد مشخص نشده است.', 'CHAIN_TARGET_MISSING', 422);
        }

        $next = FormChainService::advance(
            (int)$submission['id'],
            $target,
            $this->userId(),
            $request
        );

        return $this->redirect(
            '/admin/forms/submissions/' . (int)$next['id'],
            'success',
            'مرحله بعد ایجاد شد و مقادیر مشترک از فرم قبلی پیش‌خوان شدند.'
        );
    }

    /**
     * محتوای فرم برای پنل کشویی (بدون چیدمان صفحه).
     *
     * الزام کارفرما: «وقتی روش کلیک می‌شود فرم در یک پنل جدا باز شود». پنل
     * همان Workspace را می‌بیند، فقط بدون منو و ستون کناری — و دقیقاً همان
     * partial را رندر می‌کند تا رفتار فیلدها در هر دو حالت یکی باشد.
     */
    public function panel(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $submission = $this->loadSubmissionOrFail((int)$id);

        $schema  = json_decode((string)$submission['schema_json'], true) ?: [];
        $data    = json_decode((string)$submission['data_json'], true) ?: [];
        $isOwner = $this->isOwner($submission);

        return $this->view('admin/forms/panel', [
            'submission'  => $submission,
            'sections'    => FormSchema::sections($schema),
            'data'        => $data,
            'computed'    => json_decode((string)($submission['computed_json'] ?? ''), true) ?: [],
            'transitions' => FormWorkflowService::availableFor($submission, $this->userId(), $this->currentStaffId()),
            'canEdit'     => $this->canEdit($submission, $isOwner),
            'chainNext'   => FormChainService::linksFrom((string)$submission['form_code'], (string)$submission['status']),
            'autosave'    => (int)SettingsService::get('forms_autosave_seconds', 45),
        ]);
    }

    /** فهرست بسته‌ها و زنجیره‌ها. */
    public function packages(Request $request): Response
    {
        $this->authorize('forms.view');
        ModuleSchema::ensure('forms');

        [$scopeSql, $params] = $this->scopeClause('i');

        $rows = Database::instance()->select(
            "SELECT i.*, c.title AS chain_title, c.kind, c.code AS chain_code,
                    CONCAT(st.first_name, ' ', st.last_name) AS staff_name,
                    (SELECT COUNT(*) FROM form_chain_items it WHERE it.instance_id = i.id) AS item_count
               FROM form_chain_instances i
               JOIN form_chains c ON c.id = i.chain_id
               LEFT JOIN staff st ON st.id = i.staff_id
              WHERE i.deleted_at IS NULL {$scopeSql}
              ORDER BY FIELD(i.status,'IN_PROGRESS','OPEN','COMPLETE','CANCELLED'), i.updated_at DESC",
            $params
        );

        return $this->view('admin/forms/packages', [
            'title'     => 'بسته‌ها و زنجیره‌های فرم',
            'rows'      => $rows,
            'chains'    => FormChainService::chains(),
            'staff'     => $this->staffOptions(),
            'canCreate' => AuthService::can('forms.create'),
        ]);
    }

    /** نمای یک بسته: مراحل، پیشرفت و فرم‌های هر مرحله. */
    public function package(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $view = FormChainService::instanceView((int)$id);

        // همان محدوده سطری فهرست‌ها: متخصص فقط بسته خودش را می‌بیند.
        if (!AuthService::can('forms.approve')) {
            $own = $this->currentStaffId();
            if ($own === null || (int)($view['instance']['staff_id'] ?? 0) !== $own) {
                throw new BusinessException(
                    'این بسته متعلق به شما نیست و دسترسی به آن مجاز نیست.',
                    'CHAIN_FORBIDDEN',
                    403
                );
            }
        }

        return $this->view('admin/forms/package', [
            'title'     => (string)($view['instance']['title'] ?? 'بسته فرم'),
            'instance'  => $view['instance'],
            'steps'     => $view['steps'],
            'progress'  => $view['progress'],
            'complete'  => $view['complete'],
            'canCreate' => AuthService::can('forms.create'),
        ]);
    }

    /** ایجاد یک بسته/زنجیره تازه برای یک پرسنل. */
    public function startPackage(Request $request): Response
    {
        $this->authorize('forms.create');

        $staffId = $request->int('staff_id');
        $own     = $this->currentStaffId();
        if ($own !== null && !AuthService::can('forms.approve')) {
            $staffId = $own;
        }

        $instance = FormChainService::startInstance(
            trim($request->str('chain_code')),
            $staffId,
            $request->int('customer_id'),
            $this->scopedBranchId() ?? $request->int('branch_id'),
            $this->userId(),
            trim($request->str('title')) ?: null
        );

        return $this->redirect(
            '/admin/forms/packages/' . (int)$instance['id'],
            'success',
            'بسته ایجاد شد. اکنون می‌توانید مراحل آن را تکمیل کنید.'
        );
    }

    /** ایجاد یک فرم درون یک بسته (مرحله‌ای از زنجیره). */
    public function startStep(Request $request, string $id): Response
    {
        $this->authorize('forms.create');
        $view     = FormChainService::instanceView((int)$id);
        $instance = $view['instance'];

        $formCode = trim($request->str('form_code'));
        $step = null;
        foreach ($view['steps'] as $s) {
            if ((string)$s['form_code'] === $formCode) {
                $step = $s;
                break;
            }
        }
        if ($step === null || empty($step['form_id'])) {
            throw new BusinessException('این مرحله در بسته تعریف نشده است.', 'CHAIN_STEP_UNKNOWN', 422);
        }
        if ((int)$step['allow_many'] === 0 && $step['submissions'] !== []) {
            throw new BusinessException(
                'برای این مرحله از قبل فرمی ثبت شده است؛ همان را باز کنید.',
                'CHAIN_STEP_EXISTS',
                409
            );
        }

        $submission = FormService::startSubmission(
            (int)$step['form_id'],
            $instance['staff_id'] !== null ? (int)$instance['staff_id'] : null,
            $instance['customer_id'] !== null ? (int)$instance['customer_id'] : null,
            $instance['branch_id'] !== null ? (int)$instance['branch_id'] : null,
            $this->userId(),
            $request
        );

        FormChainService::attach((int)$id, (int)$submission['id'], (int)$step['id']);

        return $this->redirect(
            '/admin/forms/submissions/' . (int)$submission['id'],
            'success',
            'فرم این مرحله ایجاد شد.'
        );
    }

    /* ----------------------------------------- تنظیمات جدول رتبه‌بندی --- */

    /**
     * صفحه ویرایش جدول امتیازبندی و رتبه‌بندی.
     *
     * آستانه‌ها و اقدام‌های مدیریتی در آیین‌نامه آذر ۱۴۰۴ آمده‌اند، اما
     * آیین‌نامه بازنگری می‌شود. اگر این اعداد در کد بمانند، هر بازنگری یعنی
     * انتشار نسخه جدید نرم‌افزار — به همین دلیل اینجا داده‌اند، نه کد.
     */
    public function ranking(Request $request): Response
    {
        $this->authorize('forms.design');

        return $this->view('admin/forms/ranking', [
            'title'      => 'جدول امتیازبندی و رتبه‌بندی',
            'bands'      => EvaluationRanking::bands(),
            'defaults'   => EvaluationRanking::BANDS,
            'customised' => EvaluationRanking::isCustomised(),
            'triggers'   => EvaluationRanking::terminationTriggers(),
            'window'     => EvaluationRanking::terminationWindowDays(),
        ]);
    }

    /** ذخیره جدول رتبه‌بندی. */
    public function saveRanking(Request $request): Response
    {
        $this->authorize('forms.design');

        $rows = $request->arr('bands');
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            // اقدام‌ها در فرم به‌صورت یک متن چندخطی وارد می‌شوند؛ هر خط یک
            // پله تکرار است. این ساده‌ترین شکلی است که مدیر بدون آموزش JSON
            // می‌تواند پله‌ها را کم و زیاد کند.
            $lines = preg_split('/\r\n|\r|\n/', (string)($row['occurrences'] ?? '')) ?: [];
            $occ = [];
            $n = 1;
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $occ[$n++] = $line;
                }
            }
            $row['occurrences'] = $occ;
            $clean[] = $row;
        }

        EvaluationRanking::saveBands($clean);

        $triggers = [];
        foreach ($request->arr('triggers') as $key => $count) {
            if ((int)$count > 0) {
                $triggers[strtoupper((string)$key)] = (int)$count;
            }
        }
        SettingsService::set('evaluation_termination_triggers',
            json_encode($triggers, JSON_UNESCAPED_UNICODE), 'JSON', 'evaluation');
        SettingsService::set('evaluation_termination_window_days',
            (string)max(1, (int)$request->int('termination_window_days', 15)), 'INT', 'evaluation');
        SettingsService::flush();
        EvaluationRanking::forget();

        return $this->redirect('/admin/forms/ranking', 'success', 'جدول رتبه‌بندی ذخیره شد.');
    }

    /** بازگشت به جدول پیش‌فرض آیین‌نامه. */
    public function resetRanking(Request $request): Response
    {
        $this->authorize('forms.design');
        EvaluationRanking::resetBands();

        return $this->redirect('/admin/forms/ranking', 'success',
            'جدول به مقادیر پیش‌فرض آیین‌نامه بازگشت.');
    }

    /**
     * نسخه چاپی ترکیبی یک بسته — همه مدارک پشت سر هم در یک سند.
     *
     * دلیل وجودش صریح در الزامات آمده: «قرارداد مشارکت + الحاقیات +
     * آیین‌نامه» یک بسته قراردادی واحد است. کسی که این را امضا می‌کند باید
     * یک سند پیوسته با شماره‌گذاری صفحه در دست بگیرد، نه سه فایل جدا که
     * ممکن است یکی‌شان گم شود.
     *
     * فقط مدارک تأییدشده یا بایگانی‌شده چاپ می‌شوند مگر اینکه صراحتاً
     * درخواست پیش‌نویس شود: چاپ یک پیش‌نویس به‌عنوان قرارداد نهایی، خطایی
     * است که سامانه نباید ساده‌اش کند.
     */
    public function printPackage(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $view = FormChainService::instanceView((int)$id);

        // همان محدوده سطری بقیه صفحات: متخصص فقط بسته خودش را می‌بیند.
        if (!AuthService::can('forms.approve')) {
            $own = $this->currentStaffId();
            if ($own === null || (int)($view['instance']['staff_id'] ?? 0) !== $own) {
                throw new BusinessException(
                    'این بسته متعلق به شما نیست و دسترسی به آن مجاز نیست.',
                    'CHAIN_FORBIDDEN',
                    403
                );
            }
        }

        $includeDrafts = $request->bool('drafts');
        $documents = [];

        foreach ($view['steps'] as $step) {
            foreach ($step['submissions'] as $item) {
                $status = (string)$item['status'];
                if (!$includeDrafts && !in_array($status, ['APPROVED', 'ARCHIVED'], true)) {
                    continue;
                }

                $submission = $this->loadSubmissionOrFail((int)$item['id']);
                $schema = json_decode((string)$submission['schema_json'], true) ?: [];

                $documents[] = [
                    'submission' => $submission,
                    'schema'     => $schema,
                    'sections'   => FormSchema::sections($schema),
                    'data'       => json_decode((string)$submission['data_json'], true) ?: [],
                    'computed'   => json_decode((string)($submission['computed_json'] ?? ''), true) ?: [],
                    'step_title' => (string)($step['title'] ?? $item['form_title']),
                    'is_required' => (int)($step['is_required'] ?? 1) === 1,
                ];
            }
        }

        // مراحل اجباری که هنوز سندی ندارند: در برگه پوشش صریح فهرست می‌شوند
        // تا امضاکننده بداند بسته کامل نیست.
        $missing = [];
        foreach ($view['steps'] as $step) {
            if ((int)$step['is_required'] === 1 && empty($step['done'])) {
                $missing[] = (string)($step['title'] ?? $step['form_code']);
            }
        }

        return $this->view('admin/forms/print_package', [
            'title'      => (string)($view['instance']['title'] ?? 'بسته قرارداد'),
            'instance'   => $view['instance'],
            'documents'  => $documents,
            'missing'    => $missing,
            'progress'   => $view['progress'],
            'complete'   => $view['complete'],
            'drafts'     => $includeDrafts,
        ]);
    }

    /** نسخه چاپی — بدون منو و دکمه. */
    public function printView(Request $request, string $id): Response
    {
        $this->authorize('forms.view');
        $submission = $this->loadSubmissionOrFail((int)$id);
        $schema     = json_decode((string)$submission['schema_json'], true) ?: [];

        return $this->view('admin/forms/print', [
            'title'      => (string)$submission['form_title'],
            'submission' => $submission,
            'schema'     => $schema,
            'sections'   => FormSchema::sections($schema),
            'data'       => json_decode((string)$submission['data_json'], true) ?: [],
            'computed'   => json_decode((string)($submission['computed_json'] ?? ''), true) ?: [],
        ]);
    }

    /* ------------------------------------------------------------ internals */

    private const CATEGORIES = [
        'EVALUATION' => 'ارزیابی',
        'CONTRACT'   => 'قراردادها',
        'HR'         => 'منابع انسانی',
        'FINANCE'    => 'مالی',
        'OPERATIONS' => 'عملیات',
        'OTHER'      => 'سایر',
    ];

    /**
     * Row-level scope. Returns a SQL fragment appended to a WHERE that already
     * has a condition, plus its bindings.
     *
     * @return array{0:string,1:array<string,mixed>}
     */
    private function scopeClause(string $alias): array
    {
        // Reviewers and managers see everything within their branch scope.
        if (AuthService::can('forms.approve')) {
            $branch = $this->scopedBranchId();
            if ($branch !== null) {
                return [" AND ({$alias}.branch_id = :scope_branch OR {$alias}.branch_id IS NULL)",
                        ['scope_branch' => $branch]];
            }
            return ['', []];
        }

        // Everyone else is limited to their own staff record (بند ۳۵ / ۴۱).
        $staffId = $this->currentStaffId();
        if ($staffId === null) {
            return [' AND 1 = 0', []]; // no staff record → no submissions
        }
        return [" AND {$alias}.staff_id = :scope_staff", ['scope_staff' => $staffId]];
    }

    /** Load a submission, enforcing the same scope the lists use. */
    private function loadSubmissionOrFail(int $id): array
    {
        $submission = FormService::findSubmission($id);
        if ($submission === null) {
            $this->notFound('این نمونه فرم یافت نشد.');
        }
        if (!AuthService::can('forms.approve')) {
            $staffId = $this->currentStaffId();
            if ($staffId === null || (int)$submission['staff_id'] !== $staffId) {
                throw new BusinessException(
                    'این فرم متعلق به شما نیست و دسترسی به آن مجاز نیست.',
                    'FORM_FORBIDDEN',
                    403
                );
            }
        }
        return $submission;
    }

    private function isOwner(array $submission): bool
    {
        $staffId = $this->currentStaffId();
        return $staffId !== null
            && $submission['staff_id'] !== null
            && (int)$submission['staff_id'] === $staffId;
    }

    /**
     * Editability combines three rules: the data lock, the workflow status,
     * and who is asking.
     */
    /**
     * رتبه و اقدام مدیریتی متناظر با امتیاز این ارزیابی.
     *
     * فقط برای فرم‌هایی معنا دارد که شاخص وزنی دارند. سابقه رتبه دوره‌های
     * قبلِ همین پرسنل از فرم‌های تأییدشده پیشین خوانده می‌شود، چون اقدام
     * مدیریتی (ماده ۳۸) و حق فسخ (ماده ۳۹) به «چندمین بار متوالی» وابسته‌اند،
     * نه به خود عدد. ارزیاب باید این را هنگام تصمیم‌گیری ببیند، نه بعداً.
     *
     * ارزیابی‌های رد یا بایگانی‌شده در سابقه نمی‌آیند؛ تنها دوره‌ای که
     * رسماً تأیید شده، یک «مرتبه» به حساب می‌آید.
     *
     * @param  array<string,mixed> $submission
     * @param  array<string,mixed> $computed
     * @return array<string,mixed>|null
     */
    private function rankingFor(array $submission, array $computed): ?array
    {
        if (empty($computed['has_score']) || $submission['staff_id'] === null) {
            return null;
        }

        $previous = Database::instance()->select(
            "SELECT s.computed_json
               FROM form_submissions s
              WHERE s.form_id = :f AND s.staff_id = :s AND s.id <> :id
                AND s.status = 'APPROVED' AND s.deleted_at IS NULL
              ORDER BY COALESCE(s.approved_at, s.updated_at) DESC
              LIMIT 10",
            [
                'f'  => (int)$submission['form_id'],
                's'  => (int)$submission['staff_id'],
                'id' => (int)$submission['id'],
            ]
        );

        $ranks = [];
        foreach ($previous as $row) {
            $c = json_decode((string)$row['computed_json'], true);
            if (is_array($c) && isset($c['percent'])) {
                $ranks[] = EvaluationRanking::band((float)$c['percent'])['key'];
            }
        }

        return EvaluationRanking::evaluate((float)($computed['percent'] ?? 0), $ranks);
    }

    private function canEdit(array $submission, bool $isOwner): bool
    {
        if ((int)$submission['locked'] === 1) {
            return false;
        }
        $status = (string)$submission['status'];
        if (FormWorkflowService::locksData($status)) {
            return false;
        }
        if ($isOwner) {
            if (FormWorkflowService::ownerCanEdit($status)) {
                return true;
            }
            // After submitting, the owner only keeps editing when the salon allows it.
            return (bool)SettingsService::get('forms_staff_edit_after_submit', false);
        }
        return AuthService::can('forms.edit');
    }

    /** The staff row belonging to the logged-in user, if any. */
    private function currentStaffId(): ?int
    {
        $userId = $this->userId();
        if ($userId === null) {
            return null;
        }
        try {
            $id = Database::instance()->scalar(
                'SELECT id FROM staff WHERE user_id = :u AND deleted_at IS NULL LIMIT 1',
                ['u' => $userId]
            );
            return $id !== null ? (int)$id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function inboxCount(): int
    {
        try {
            [$scopeSql, $params] = $this->scopeClause('s');
            $statuses = AuthService::can('forms.approve')
                ? "('SUBMITTED','UNDER_REVIEW')"
                : "('DRAFT','IN_PROGRESS','NEEDS_REVISION')";
            return (int)Database::instance()->scalar(
                "SELECT COUNT(*) FROM form_submissions s
                  WHERE s.deleted_at IS NULL AND s.status IN {$statuses} {$scopeSql}",
                $params
            );
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array<int,array<string,mixed>> */
    private function staffOptions(): array
    {
        try {
            return Database::instance()->select(
                "SELECT id, CONCAT(first_name, ' ', last_name) AS name
                   FROM staff WHERE deleted_at IS NULL AND status = 'ACTIVE'
                  ORDER BY first_name, last_name"
            );
        } catch (\Throwable) {
            return [];
        }
    }
}
