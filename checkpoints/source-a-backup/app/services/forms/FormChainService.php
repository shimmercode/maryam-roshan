<?php
declare(strict_types=1);

namespace App\Services\Forms;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * زنجیره و بسته فرم‌ها — «فرم‌ها به همدیگر پیوسته هستند».
 *
 * الزام کارفرما دو شکل دارد و هر دو اینجا پیاده شده‌اند:
 *
 *   CHAIN   خروجی یک فرم ورودی فرم بعدی است:
 *           جدول مدیریت مشتریان → ارزیابی عملکرد → امتیازبندی/رتبه‌بندی → صورتجلسه
 *
 *   PACKAGE چند سند با هم یک سند مرکب می‌سازند:
 *           قرارداد مشارکت + الحاقیات + آیین‌نامه
 *
 * سه تصمیم طراحی که ارزش دانستن دارند:
 *
 *  ۱. پیوندها داده‌اند نه کد. field_map یک JSON در form_chain_links است، پس
 *     افزودن یک مرحله یا تغییر نگاشت یک فیلد، یک INSERT/UPDATE است نه دیپلوی.
 *
 *  ۲. مقدار «کپی» می‌شود، نه «ارجاع». این‌ها اسناد امضاشده‌اند؛ اگر صورتجلسه
 *     به ارزیابی ارجاع می‌داد و ارزیابی نسخه تازه می‌گرفت، متن صورتجلسهٔ
 *     امضاشده بی‌سروصدا عوض می‌شد. منشأ در linked_id ردیابی می‌ماند.
 *
 *  ۳. کلیدهای ویژه با __ شروع می‌شوند و از خود رکورد/محاسبه می‌آیند، نه از
 *     پاسخ‌ها: __percent، __rank، __outcome، __action، __submission_no،
 *     __staff_name، __period_label. این‌ها همان چیزی‌اند که «جدول امتیازبندی
 *     و رتبه‌بندی» تولید می‌کند و صورتجلسه مصرف می‌کند.
 */
final class FormChainService
{
    /* ------------------------------------------------------------ chains */

    /** @return array<int,array<string,mixed>> */
    public static function chains(?string $kind = null): array
    {
        ModuleSchema::ensure('forms');
        $sql = 'SELECT * FROM form_chains WHERE is_active = 1';
        $params = [];
        if ($kind !== null) {
            $sql .= ' AND kind = :k';
            $params['k'] = $kind;
        }
        return Database::instance()->select($sql . ' ORDER BY sort_order, id', $params);
    }

    /** @return array<string,mixed>|null */
    public static function chain(string $code): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT * FROM form_chains WHERE code = :c',
            ['c' => $code]
        );
    }

    /**
     * مراحل یک زنجیره، همراه با شناسه و عنوان فرم واقعی.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function steps(int $chainId): array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->select(
            'SELECT s.*, f.id AS form_id, f.title AS form_title, f.icon, f.category,
                    f.subject_type, f.is_active AS form_active
               FROM form_chain_steps s
               LEFT JOIN forms f ON f.code = s.form_code AND f.deleted_at IS NULL
              WHERE s.chain_id = :c
              ORDER BY s.step_no',
            ['c' => $chainId]
        );
    }

    /* ------------------------------------------------------------- links */

    /**
     * پیوندهای خروجی یک فرم که در وضعیت فعلی آن قابل استفاده‌اند.
     *
     * trigger_status یعنی «زودتر از این وضعیت، انتقال بی‌معنی است» — نمی‌شود
     * از یک ارزیابی پیش‌نویس صورتجلسه ساخت، چون امتیازش هنوز نهایی نیست.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function linksFrom(string $formCode, string $currentStatus): array
    {
        ModuleSchema::ensure('forms');
        if (!self::enabled()) {
            return [];
        }

        $rows = Database::instance()->select(
            'SELECT l.*, f.id AS target_form_id, f.title AS target_title, f.icon AS target_icon,
                    f.subject_type AS target_subject
               FROM form_chain_links l
               JOIN forms f ON f.code = l.target_form AND f.deleted_at IS NULL AND f.is_active = 1
              WHERE l.source_form = :c AND l.is_active = 1
              ORDER BY l.sort_order, l.id',
            ['c' => $formCode]
        );

        $out = [];
        foreach ($rows as $r) {
            if (!self::statusSatisfies($currentStatus, (string)$r['trigger_status'])) {
                continue;
            }
            $perm = $r['permission'] !== null ? (string)$r['permission'] : '';
            if ($perm !== '' && !AuthService::can($perm)) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /**
     * آیا وضعیت فعلی به اندازه کافی «جلو» رفته است؟
     *
     * ترتیب پیشرفت، نه برابری دقیق: اگر پیوند از SUBMITTED فعال می‌شود، یک
     * فرم APPROVED هم باید بتواند آن را اجرا کند.
     */
    private static function statusSatisfies(string $current, string $required): bool
    {
        $order = ['DRAFT' => 1, 'IN_PROGRESS' => 2, 'NEEDS_REVISION' => 2,
                  'SUBMITTED' => 3, 'UNDER_REVIEW' => 4, 'APPROVED' => 5, 'ARCHIVED' => 6];
        // رد شده هرگز مرحله بعد نمی‌سازد، حتی اگر روزی تأیید شده بود.
        if ($current === 'REJECTED') {
            return false;
        }
        return ($order[$current] ?? 0) >= ($order[$required] ?? 99);
    }

    /** @return array<string,mixed>|null */
    public static function link(string $sourceForm, string $targetForm): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT * FROM form_chain_links
              WHERE source_form = :s AND target_form = :t AND is_active = 1',
            ['s' => $sourceForm, 't' => $targetForm]
        );
    }

    /* ---------------------------------------------------------- transfer */

    /**
     * مرحله بعد را بساز و مقادیر نگاشت‌شده را در آن پیش‌خوان کن.
     *
     * @return array<string,mixed> ردیف submission تازه
     */
    public static function advance(
        int $sourceSubmissionId,
        string $targetFormCode,
        ?int $actorId,
        ?Request $request = null
    ): array {
        ModuleSchema::ensure('forms');
        $db     = Database::instance();
        $source = FormService::findSubmission($sourceSubmissionId);

        if ($source === null) {
            throw new BusinessException('فرم مبدأ یافت نشد.', 'CHAIN_SOURCE_NOT_FOUND', 404);
        }

        $link = self::link((string)$source['form_code'], $targetFormCode);
        if ($link === null) {
            throw new BusinessException(
                'پیوندی بین این دو فرم تعریف نشده است.',
                'CHAIN_LINK_UNDEFINED',
                409
            );
        }
        if (!self::statusSatisfies((string)$source['status'], (string)$link['trigger_status'])) {
            throw new BusinessException(
                'تا زمانی که فرم مبدأ به وضعیت «'
                . FormWorkflowService::label((string)$link['trigger_status'])
                . '» نرسد، مرحله بعد ساخته نمی‌شود.',
                'CHAIN_STATUS_TOO_EARLY',
                409
            );
        }
        $perm = $link['permission'] !== null ? (string)$link['permission'] : '';
        if ($perm !== '' && !AuthService::can($perm)) {
            throw new BusinessException(
                'شما دسترسی لازم برای ایجاد مرحله بعد این زنجیره را ندارید.',
                'CHAIN_FORBIDDEN',
                403
            );
        }

        $target = FormService::findByCode($targetFormCode);
        if ($target === null) {
            throw new BusinessException('فرم مقصد یافت نشد.', 'CHAIN_TARGET_NOT_FOUND', 404);
        }

        return $db->transaction(static function () use ($db, $source, $target, $link, $actorId, $request) {
            $submission = FormService::startSubmission(
                (int)$target['id'],
                $source['staff_id'] !== null ? (int)$source['staff_id'] : null,
                $source['customer_id'] !== null ? (int)$source['customer_id'] : null,
                $source['branch_id'] !== null ? (int)$source['branch_id'] : null,
                $actorId,
                $request
            );

            $values = self::mapValues($source, (string)($link['field_map'] ?? ''), (string)$link['source']);

            // دوره مرجع همیشه منتقل می‌شود — گزارش دوره پاییز نباید در
            // صورتجلسه به دوره‌ای دیگر نسبت داده شود.
            $db->update('form_submissions', [
                'linked_type'  => 'form_submission',
                'linked_id'    => (int)$source['id'],
                'period_start' => $source['period_start'],
                'period_end'   => $source['period_end'],
                'updated_by'   => $actorId,
            ], 'id = :id', ['id' => (int)$submission['id']]);

            if ($values !== []) {
                // draft = true: فیلدهای اجباریِ هنوز خالی نباید مانع پیش‌خوان شوند.
                FormService::saveData((int)$submission['id'], $values, true, $actorId, $request);
            }

            // اگر مبدأ عضو یک نمونه زنجیره است، مقصد هم به همان نمونه بچسبد.
            self::attachToSameInstance((int)$source['id'], (int)$submission['id'], (string)$target['code']);

            AuditService::log('FORM_CHAIN_ADVANCED', 'form_submissions', (int)$submission['id'],
                ['source' => (int)$source['id'], 'source_form' => $source['form_code']],
                ['target_form' => $target['code'], 'prefilled' => array_keys($values)]);

            return (array)$db->selectOne(
                'SELECT * FROM form_submissions WHERE id = :id',
                ['id' => (int)$submission['id']]
            );
        });
    }

    /**
     * نگاشت مقادیر مبدأ به کلیدهای مقصد.
     *
     * @param array<string,mixed> $source ردیف کامل submission (شامل schema_json)
     * @return array<string,mixed>
     */
    public static function mapValues(array $source, string $fieldMapJson, string $mode = 'BOTH'): array
    {
        $map = json_decode($fieldMapJson !== '' ? $fieldMapJson : '{}', true);
        if (!is_array($map) || $map === []) {
            return [];
        }

        $data     = json_decode((string)($source['data_json'] ?? ''), true) ?: [];
        $computed = json_decode((string)($source['computed_json'] ?? ''), true) ?: [];
        $special  = self::specialValues($source, $computed);

        $out = [];
        foreach ($map as $from => $to) {
            $to = (string)$to;
            if ($to === '' || $to === '__none') {
                continue;
            }

            $value = null;
            if (str_starts_with((string)$from, '__')) {
                $value = $special[(string)$from] ?? null;
            } elseif ($mode !== 'COMPUTED' && array_key_exists($from, $data)) {
                $value = $data[$from];
            } elseif ($mode !== 'DATA' && array_key_exists($from, $computed)) {
                $value = $computed[$from];
            }

            if ($value !== null && $value !== '') {
                $out[$to] = $value;
            }
        }
        return $out;
    }

    /**
     * کلیدهای ویژه — همان خروجی «جدول امتیازبندی و رتبه‌بندی».
     *
     * اینجاست که زنجیره ارزیابی واقعاً بسته می‌شود: امتیاز وزنی فرم ارزیابی
     * از طریق EvaluationRanking به رتبه و اقدام مدیریتی ترجمه و آماده نشستن
     * در صورتجلسه می‌شود، بدون آنکه کسی عددی را دوباره تایپ کند.
     *
     * @param array<string,mixed> $source
     * @param array<string,mixed> $computed
     * @return array<string,mixed>
     */
    private static function specialValues(array $source, array $computed): array
    {
        $out = [
            '__submission_no' => (string)($source['submission_no'] ?? ''),
            '__form_title'    => (string)($source['form_title'] ?? ''),
            '__period_label'  => self::periodLabel($source),
            '__staff_name'    => self::staffName($source['staff_id'] ?? null),
        ];

        if (!empty($computed['has_score'])) {
            $percent = (float)($computed['percent'] ?? 0);
            $ranking = EvaluationRanking::evaluate($percent, self::previousRanks($source));

            $out['__percent']    = round($percent, 2);
            $out['__rank']       = $ranking['rank'];
            $out['__outcome']    = $ranking['outcome'];
            $out['__action']     = $ranking['action'];
            $out['__occurrence'] = $ranking['occurrence'];
            $out['__termination_note'] = $ranking['notes'];
        }

        return $out;
    }

    /**
     * رتبه دوره‌های تأییدشده قبلی همین پرسنل در همین فرم.
     *
     * @param array<string,mixed> $source
     * @return array<int,string>
     */
    private static function previousRanks(array $source): array
    {
        if (empty($source['staff_id'])) {
            return [];
        }
        try {
            $rows = Database::instance()->select(
                "SELECT computed_json FROM form_submissions
                  WHERE form_id = :f AND staff_id = :s AND id <> :id
                    AND status = 'APPROVED' AND deleted_at IS NULL
                  ORDER BY COALESCE(approved_at, updated_at) DESC LIMIT 10",
                ['f' => (int)$source['form_id'], 's' => (int)$source['staff_id'], 'id' => (int)$source['id']]
            );
        } catch (\Throwable) {
            return [];
        }

        $ranks = [];
        foreach ($rows as $row) {
            $c = json_decode((string)$row['computed_json'], true);
            if (is_array($c) && isset($c['percent'])) {
                $ranks[] = EvaluationRanking::band((float)$c['percent'])['key'];
            }
        }
        return $ranks;
    }

    private static function periodLabel(array $source): string
    {
        $from = $source['period_start'] ?? null;
        $to   = $source['period_end'] ?? null;
        if ($from === null && $to === null) {
            return '';
        }
        return trim(jdate((string)$from) . ' تا ' . jdate((string)$to), ' تا ');
    }

    private static function staffName(mixed $staffId): string
    {
        if (empty($staffId)) {
            return '';
        }
        try {
            $n = Database::instance()->scalar(
                "SELECT CONCAT(first_name,' ',last_name) FROM staff WHERE id = :i",
                ['i' => (int)$staffId]
            );
            return is_string($n) ? $n : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /* --------------------------------------------------------- instances */

    /**
     * یک نمونه زنجیره/بسته بساز (مثلاً «بسته قرارداد خانم الف»).
     */
    public static function startInstance(
        string $chainCode,
        ?int $staffId,
        ?int $customerId,
        ?int $branchId,
        ?int $actorId,
        ?string $title = null
    ): array {
        ModuleSchema::ensure('forms');
        $chain = self::chain($chainCode);
        if ($chain === null) {
            throw new BusinessException('این زنجیره تعریف نشده است.', 'CHAIN_NOT_FOUND', 404);
        }
        if ($chain['subject_type'] === 'STAFF' && $staffId === null) {
            throw new BusinessException(
                'پیش از شروع، پرسنل مربوط به این بسته را انتخاب کنید.',
                'CHAIN_SUBJECT_REQUIRED',
                422
            );
        }

        $db = Database::instance();
        $id = $db->insert('form_chain_instances', [
            'chain_id'    => (int)$chain['id'],
            'title'       => $title ?: (string)$chain['title'],
            'staff_id'    => $staffId,
            'customer_id' => $customerId,
            'branch_id'   => $branchId,
            'status'      => 'OPEN',
            'created_by'  => $actorId,
        ]);

        AuditService::log('FORM_CHAIN_INSTANCE_CREATED', 'form_chain_instances', $id, null, [
            'chain' => $chainCode, 'staff_id' => $staffId,
        ]);

        return (array)$db->selectOne('SELECT * FROM form_chain_instances WHERE id = :i', ['i' => $id]);
    }

    /** یک submission را عضو یک نمونه زنجیره کن. */
    public static function attach(int $instanceId, int $submissionId, ?int $stepId = null, ?int $sourceId = null): void
    {
        ModuleSchema::ensure('forms');
        try {
            Database::instance()->execute(
                'INSERT IGNORE INTO form_chain_items (instance_id, step_id, submission_id, source_id)
                 VALUES (:i, :st, :s, :src)',
                ['i' => $instanceId, 'st' => $stepId, 's' => $submissionId, 'src' => $sourceId]
            );
            self::refreshStatus($instanceId);
        } catch (\Throwable) {
            // عضویت در بسته یک قابلیت مرورِ کنار هم است؛ نبودش نباید ثبت فرم را بشکند.
        }
    }

    /** اگر مبدأ عضو بسته‌ای است، مقصد هم به همان بسته اضافه شود. */
    private static function attachToSameInstance(int $sourceId, int $targetId, string $targetFormCode): void
    {
        $db  = Database::instance();
        $row = $db->selectOne(
            'SELECT i.id AS instance_id, i.chain_id
               FROM form_chain_items it
               JOIN form_chain_instances i ON i.id = it.instance_id
              WHERE it.submission_id = :s AND i.deleted_at IS NULL
              ORDER BY it.id DESC LIMIT 1',
            ['s' => $sourceId]
        );
        if ($row === null) {
            return;
        }

        $step = $db->selectOne(
            'SELECT id FROM form_chain_steps WHERE chain_id = :c AND form_code = :f LIMIT 1',
            ['c' => (int)$row['chain_id'], 'f' => $targetFormCode]
        );

        self::attach((int)$row['instance_id'], $targetId, $step ? (int)$step['id'] : null, $sourceId);
    }

    /**
     * نمای کامل یک نمونه: هر مرحله با نمونه‌های ثبت‌شده‌اش و درصد پیشرفت.
     *
     * @return array<string,mixed>
     */
    public static function instanceView(int $instanceId): array
    {
        ModuleSchema::ensure('forms');
        $db = Database::instance();

        $instance = $db->selectOne(
            "SELECT i.*, c.code AS chain_code, c.title AS chain_title, c.kind, c.description,
                    TRIM(CONCAT(COALESCE(st.first_name, ''), ' ', COALESCE(st.last_name, ''))) AS staff_name
               FROM form_chain_instances i
               JOIN form_chains c ON c.id = i.chain_id
               LEFT JOIN staff st ON st.id = i.staff_id
              WHERE i.id = :i AND i.deleted_at IS NULL",
            ['i' => $instanceId]
        );
        if ($instance === null) {
            throw new BusinessException('این بسته یافت نشد.', 'CHAIN_INSTANCE_NOT_FOUND', 404);
        }

        $items = $db->select(
            'SELECT it.step_id, it.source_id, s.id, s.submission_no, s.status, s.updated_at,
                    s.computed_json, f.code AS form_code, f.title AS form_title
               FROM form_chain_items it
               JOIN form_submissions s ON s.id = it.submission_id AND s.deleted_at IS NULL
               JOIN forms f ON f.id = s.form_id
              WHERE it.instance_id = :i
              ORDER BY it.id',
            ['i' => $instanceId]
        );

        $steps = self::steps((int)$instance['chain_id']);
        $doneRequired = 0;
        $totalRequired = 0;

        foreach ($steps as &$step) {
            $step['submissions'] = array_values(array_filter(
                $items,
                static fn ($it) => (string)$it['form_code'] === (string)$step['form_code']
            ));
            $step['done'] = false;
            foreach ($step['submissions'] as $s) {
                if (in_array((string)$s['status'], ['APPROVED', 'ARCHIVED'], true)) {
                    $step['done'] = true;
                    break;
                }
            }
            if ((int)$step['is_required'] === 1) {
                $totalRequired++;
                if ($step['done']) {
                    $doneRequired++;
                }
            }
        }
        unset($step);

        return [
            'instance' => $instance,
            'steps'    => $steps,
            'items'    => $items,
            'progress' => $totalRequired > 0 ? (int)round($doneRequired / $totalRequired * 100) : 0,
            'complete' => $totalRequired > 0 && $doneRequired === $totalRequired,
        ];
    }

    /** وضعیت نمونه را از روی مراحل تأییدشده به‌روز کن. */
    public static function refreshStatus(int $instanceId): void
    {
        try {
            $view = self::instanceView($instanceId);
        } catch (\Throwable) {
            return;
        }
        if ((string)$view['instance']['status'] === 'CANCELLED') {
            return;
        }

        $status = $view['complete'] ? 'COMPLETE' : ($view['items'] === [] ? 'OPEN' : 'IN_PROGRESS');
        if ($status !== (string)$view['instance']['status']) {
            Database::instance()->update('form_chain_instances', ['status' => $status],
                'id = :i', ['i' => $instanceId]);
        }
    }

    /**
     * بسته‌هایی که یک submission در آن‌ها عضو است (برای نمایش در Workspace).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function instancesOf(int $submissionId): array
    {
        ModuleSchema::ensure('forms');
        try {
            return Database::instance()->select(
                'SELECT i.id, i.title, i.status, c.code AS chain_code, c.title AS chain_title, c.kind
                   FROM form_chain_items it
                   JOIN form_chain_instances i ON i.id = it.instance_id AND i.deleted_at IS NULL
                   JOIN form_chains c ON c.id = i.chain_id
                  WHERE it.submission_id = :s',
                ['s' => $submissionId]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * زنجیره‌ای که این فرم در آن نقش دارد (برای نمایش نوار مراحل).
     *
     * @return array<string,mixed>|null
     */
    public static function chainOfForm(string $formCode): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT c.* FROM form_chain_steps s
               JOIN form_chains c ON c.id = s.chain_id AND c.is_active = 1
              WHERE s.form_code = :f
              ORDER BY c.sort_order LIMIT 1',
            ['f' => $formCode]
        );
    }

    /** فرمی که این submission از آن آمده است (مرحله قبل). */
    public static function sourceOf(array $submission): ?array
    {
        if (($submission['linked_type'] ?? null) !== 'form_submission' || empty($submission['linked_id'])) {
            return null;
        }
        try {
            return Database::instance()->selectOne(
                'SELECT s.id, s.submission_no, s.status, f.title AS form_title, f.code AS form_code
                   FROM form_submissions s JOIN forms f ON f.id = s.form_id
                  WHERE s.id = :i',
                ['i' => (int)$submission['linked_id']]
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /** فرم‌هایی که از این submission ساخته شده‌اند (مراحل بعد). */
    public static function descendantsOf(int $submissionId): array
    {
        ModuleSchema::ensure('forms');
        try {
            return Database::instance()->select(
                "SELECT s.id, s.submission_no, s.status, f.title AS form_title, f.code AS form_code
                   FROM form_submissions s JOIN forms f ON f.id = s.form_id
                  WHERE s.linked_type = 'form_submission' AND s.linked_id = :i AND s.deleted_at IS NULL
                  ORDER BY s.id",
                ['i' => $submissionId]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public static function enabled(): bool
    {
        return (bool)SettingsService::get('forms_chain_enabled', true);
    }

    public static function autoCreate(): bool
    {
        return self::enabled() && (bool)SettingsService::get('forms_chain_autocreate', false);
    }
}
