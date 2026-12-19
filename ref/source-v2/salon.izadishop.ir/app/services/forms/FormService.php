<?php
declare(strict_types=1);

namespace App\Services\Forms;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\ValidationException;
use App\Core\Logger;
use App\Core\Request;
use App\Helpers\Jalali;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * Forms Engine — definitions, versions, submissions and their history.
 *
 * Design decisions worth knowing:
 *  - A version's schema becomes immutable the moment it has one submission.
 *    Editing a "live" form creates version N+1; old submissions keep rendering
 *    against the schema they were filled with. Contracts depend on this.
 *  - Every mutation writes a row to form_submission_history AND to audit_logs.
 *    History is the user-facing trail (Version History in the Workspace);
 *    audit_logs is the security trail. They answer different questions.
 *  - Numbering uses the Jalali year so the salon's paperwork matches their
 *    filing convention (FRM-1405-000123) and resets naturally each year.
 */
final class FormService
{
    /** Create or update a form definition; returns the form id. */
    public static function saveDefinition(array $input, ?int $formId, ?int $actorId): int
    {
        ModuleSchema::ensure('forms');
        $db = Database::instance();

        $code = FormSchema::slugKey((string)($input['code'] ?? ''));
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '') {
            throw new ValidationException(['title' => 'عنوان فرم الزامی است.']);
        }
        if ($code === '') {
            $code = 'form_' . substr(md5($title . microtime()), 0, 8);
        }

        $clash = $db->scalar(
            'SELECT id FROM forms WHERE code = :c AND deleted_at IS NULL' . ($formId ? ' AND id <> :id' : ''),
            $formId ? ['c' => $code, 'id' => $formId] : ['c' => $code]
        );
        if ($clash) {
            throw new ValidationException(['code' => 'فرمی با این شناسه از قبل وجود دارد.']);
        }

        $row = [
            'code'              => $code,
            'title'             => $title,
            'description'       => trim((string)($input['description'] ?? '')) ?: null,
            'category'          => in_array($input['category'] ?? '', ['EVALUATION', 'CONTRACT', 'HR', 'FINANCE', 'OPERATIONS', 'OTHER'], true)
                ? (string)$input['category'] : 'OTHER',
            'subject_type'      => in_array($input['subject_type'] ?? '', ['STAFF', 'CUSTOMER', 'BRANCH', 'NONE'], true)
                ? (string)$input['subject_type'] : 'STAFF',
            'is_active'         => !empty($input['is_active']) ? 1 : 0,
            'allow_multiple'    => !empty($input['allow_multiple']) ? 1 : 0,
            'requires_approval' => !empty($input['requires_approval']) ? 1 : 0,
            'icon'              => trim((string)($input['icon'] ?? '')) ?: null,
            'sort_order'        => (int)($input['sort_order'] ?? 100),
        ];

        if ($formId) {
            $before = $db->selectOne('SELECT * FROM forms WHERE id = :id', ['id' => $formId]);
            $row['updated_by'] = $actorId;
            $db->update('forms', $row, 'id = :id', ['id' => $formId]);
            AuditService::log('FORM_UPDATED', 'forms', $formId, $before, $row);
            return $formId;
        }

        $row['created_by'] = $actorId;
        $row['updated_by'] = $actorId;
        $id = $db->insert('forms', $row);
        AuditService::log('FORM_CREATED', 'forms', $id, null, $row);
        return $id;
    }

    /**
     * Publish a schema. Creates version 1, or a NEW version when the current
     * one is already locked by a submission — never mutates signed paperwork.
     *
     * @param array<int,array<string,mixed>> $fields
     * @return array{version_id:int,version:int,created_new:bool}
     */
    public static function saveSchema(int $formId, array $fields, ?string $note, ?int $actorId): array
    {
        ModuleSchema::ensure('forms');
        $db     = Database::instance();
        $schema = FormSchema::normalise($fields);
        $json   = json_encode($schema, JSON_UNESCAPED_UNICODE);

        return $db->transaction(static function () use ($db, $formId, $schema, $json, $note, $actorId) {
            $current = $db->selectOne(
                'SELECT * FROM form_versions WHERE form_id = :f ORDER BY version DESC LIMIT 1',
                ['f' => $formId]
            );

            // An unlocked latest version can be edited in place (still being designed).
            if ($current !== null && (int)$current['is_locked'] === 0) {
                $db->update('form_versions', [
                    'schema_json' => $json,
                    'change_note' => $note,
                ], 'id = :id', ['id' => (int)$current['id']]);

                AuditService::log('FORM_SCHEMA_UPDATED', 'form_versions', (int)$current['id'], [
                    'fields' => count(json_decode((string)$current['schema_json'], true) ?: []),
                ], ['fields' => count($schema)]);

                return ['version_id' => (int)$current['id'], 'version' => (int)$current['version'], 'created_new' => false];
            }

            $version = $current === null ? 1 : (int)$current['version'] + 1;
            $id = $db->insert('form_versions', [
                'form_id'     => $formId,
                'version'     => $version,
                'schema_json' => $json,
                'change_note' => $note,
                'is_locked'   => 0,
                'created_by'  => $actorId,
            ]);
            $db->update('forms', ['current_version' => $version, 'updated_by' => $actorId], 'id = :id', ['id' => $formId]);

            AuditService::log('FORM_VERSION_CREATED', 'form_versions', $id, null, [
                'form_id' => $formId, 'version' => $version, 'fields' => count($schema),
            ]);

            return ['version_id' => $id, 'version' => $version, 'created_new' => true];
        });
    }

    /** @return array<string,mixed>|null */
    public static function find(int $formId): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT * FROM forms WHERE id = :id AND deleted_at IS NULL',
            ['id' => $formId]
        );
    }

    /** @return array<string,mixed>|null */
    public static function findByCode(string $code): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT * FROM forms WHERE code = :c AND deleted_at IS NULL',
            ['c' => $code]
        );
    }

    /** The version a new submission should use (the form's current one). */
    public static function currentVersion(int $formId): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT * FROM form_versions WHERE form_id = :f ORDER BY version DESC LIMIT 1',
            ['f' => $formId]
        );
    }

    /** @return array<int,array<string,mixed>> decoded schema of a version */
    public static function schemaOf(int $versionId): array
    {
        $row = Database::instance()->selectOne('SELECT schema_json FROM form_versions WHERE id = :id', ['id' => $versionId]);
        if ($row === null) {
            return [];
        }
        $decoded = json_decode((string)$row['schema_json'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /* ---------------------------------------------------------- submissions */

    /**
     * Open a submission: reuse the caller's existing draft when the form does
     * not allow duplicates, otherwise create one.
     *
     * @return array<string,mixed> the submission row
     */
    public static function startSubmission(
        int $formId,
        ?int $staffId,
        ?int $customerId,
        ?int $branchId,
        ?int $actorId,
        ?Request $request = null
    ): array {
        ModuleSchema::ensure('forms');
        $db   = Database::instance();
        $form = self::find($formId);

        if ($form === null) {
            throw new BusinessException('فرم موردنظر یافت نشد یا حذف شده است.', 'FORM_NOT_FOUND', 404);
        }
        if ((int)$form['is_active'] === 0) {
            throw new BusinessException('این فرم غیرفعال است و نمونه تازه‌ای از آن ساخته نمی‌شود.', 'FORM_INACTIVE', 409);
        }
        // بند ۳۵: پیش از تکمیل باید مشخص باشد فرم مربوط به کدام پرسنل است.
        if ($form['subject_type'] === 'STAFF' && $staffId === null) {
            throw new ValidationException(['staff_id' => 'پیش از تکمیل، پرسنل مربوط به این فرم را انتخاب کنید.']);
        }
        if ($form['subject_type'] === 'CUSTOMER' && $customerId === null) {
            throw new ValidationException(['customer_id' => 'پیش از تکمیل، مشتری مربوط به این فرم را انتخاب کنید.']);
        }

        $version = self::currentVersion($formId);
        if ($version === null) {
            throw new BusinessException(
                'برای این فرم هنوز هیچ نسخه‌ای طراحی نشده است. ابتدا فیلدهای فرم را تعریف کنید.',
                'FORM_NO_VERSION',
                409
            );
        }

        if ((int)$form['allow_multiple'] === 0) {
            $existing = $db->selectOne(
                "SELECT * FROM form_submissions
                  WHERE form_id = :f AND deleted_at IS NULL
                    AND (:s IS NULL OR staff_id = :s2)
                    AND status NOT IN ('REJECTED','ARCHIVED')
                  ORDER BY id DESC LIMIT 1",
                ['f' => $formId, 's' => $staffId, 's2' => $staffId]
            );
            if ($existing !== null) {
                return $existing; // reopen rather than silently duplicating
            }
        }

        $id = $db->insert('form_submissions', [
            'submission_no' => self::nextNumber(),
            'form_id'       => $formId,
            'version_id'    => (int)$version['id'],
            'staff_id'      => $staffId,
            'customer_id'   => $customerId,
            'branch_id'     => $branchId,
            'title'         => (string)$form['title'],
            'data_json'     => json_encode(new \stdClass(), JSON_UNESCAPED_UNICODE),
            'status'        => 'DRAFT',
            'created_by'    => $actorId,
            'updated_by'    => $actorId,
        ]);

        // First real use freezes the schema, so the record can never shift under it.
        if ((int)$version['is_locked'] === 0) {
            $db->update('form_versions', ['is_locked' => 1], 'id = :id', ['id' => (int)$version['id']]);
        }

        self::history($id, 'CREATED', null, 'DRAFT', null, null, $actorId, $request);
        AuditService::log('FORM_SUBMISSION_CREATED', 'form_submissions', $id, null, [
            'form_id' => $formId, 'staff_id' => $staffId,
        ]);

        return (array)$db->selectOne('SELECT * FROM form_submissions WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string,mixed>|null */
    public static function findSubmission(int $id): ?array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->selectOne(
            'SELECT s.*, f.title AS form_title, f.code AS form_code, f.category, f.subject_type,
                    f.requires_approval, v.version, v.schema_json
               FROM form_submissions s
               JOIN forms f         ON f.id = s.form_id
               JOIN form_versions v ON v.id = s.version_id
              WHERE s.id = :id AND s.deleted_at IS NULL',
            ['id' => $id]
        );
    }

    /**
     * Save answers (draft or full). Validation runs against the version the
     * submission was created with, never the form's newest one.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed> the stored clean data
     */
    public static function saveData(int $submissionId, array $input, bool $draft, ?int $actorId, ?Request $request = null): array
    {
        $db  = Database::instance();
        $sub = self::findSubmission($submissionId);
        if ($sub === null) {
            throw new BusinessException('این نمونه فرم یافت نشد.', 'SUBMISSION_NOT_FOUND', 404);
        }
        if ((int)$sub['locked'] === 1 || FormWorkflowService::locksData((string)$sub['status'])) {
            throw new BusinessException(
                'این فرم تأیید و قفل شده است. برای تغییر، نسخه جدیدی از آن ایجاد کنید.',
                'FORM_LOCKED',
                409
            );
        }

        $schema = json_decode((string)$sub['schema_json'], true) ?: [];
        $clean  = FormSchema::validate($schema, $input, $draft);
        $clean  = FormCalculator::apply($schema, $clean);

        $before = json_decode((string)$sub['data_json'], true) ?: [];

        $db->update('form_submissions', [
            'data_json'     => json_encode($clean, JSON_UNESCAPED_UNICODE),
            'computed_json' => json_encode(FormCalculator::summary($schema, $clean), JSON_UNESCAPED_UNICODE),
            'status'        => $sub['status'] === 'DRAFT' && !$draft ? 'IN_PROGRESS' : $sub['status'],
            'updated_by'    => $actorId,
        ], 'id = :id', ['id' => $submissionId]);

        self::history($submissionId, $draft ? 'SAVED_DRAFT' : 'SAVED', (string)$sub['status'], null, null, $clean, $actorId, $request);
        AuditService::log('FORM_SUBMISSION_SAVED', 'form_submissions', $submissionId, $before, $clean);

        return $clean;
    }

    /**
     * Run a workflow transition. All timestamp/lock side-effects live here so
     * no controller can half-apply a state change.
     */
    public static function transition(
        int $submissionId,
        string $toStatus,
        ?string $comment,
        ?int $actorId,
        ?int $actorStaffId,
        ?Request $request = null
    ): array {
        $db  = Database::instance();
        $sub = self::findSubmission($submissionId);
        if ($sub === null) {
            throw new BusinessException('این نمونه فرم یافت نشد.', 'SUBMISSION_NOT_FOUND', 404);
        }

        $transition = FormWorkflowService::assertCan($sub, $toStatus, $actorId, $actorStaffId);

        if (!empty($transition['requires_comment']) && trim((string)$comment) === '') {
            throw new ValidationException(['comment' => 'برای این اقدام ثبت توضیح الزامی است.']);
        }

        // Submitting means the answers must be complete, not just saved.
        if ($toStatus === 'SUBMITTED') {
            $schema = json_decode((string)$sub['schema_json'], true) ?: [];
            $data   = json_decode((string)$sub['data_json'], true) ?: [];
            FormSchema::validate($schema, $data, false);
        }

        $now    = date('Y-m-d H:i:s');
        $from   = (string)$sub['status'];
        $update = ['status' => $toStatus, 'updated_by' => $actorId];

        if ($comment !== null && trim($comment) !== '') {
            $update['review_comment'] = trim($comment);
        }
        if ($toStatus === 'SUBMITTED') {
            $update['submitted_at'] = $now;
            $update['submitted_by'] = $actorId;
        }
        if ($toStatus === 'UNDER_REVIEW') {
            $update['reviewed_at'] = $now;
            $update['reviewed_by'] = $actorId;
        }
        if ($toStatus === 'APPROVED') {
            $update['approved_at'] = $now;
            $update['approved_by'] = $actorId;
            $update['locked']      = 1;
        }
        if ($toStatus === 'DRAFT') {
            // Reopened for correction: unlock and clear the stale approval stamp.
            $update['locked']      = 0;
            $update['approved_at'] = null;
            $update['approved_by'] = null;
        }

        $db->update('form_submissions', $update, 'id = :id', ['id' => $submissionId]);

        self::history($submissionId, 'TRANSITION', $from, $toStatus, $comment, null, $actorId, $request);
        AuditService::log('FORM_STATUS_CHANGED', 'form_submissions', $submissionId,
            ['status' => $from], ['status' => $toStatus, 'comment' => $comment]);

        // زنجیره فرم‌ها: اگر مرحله بعدی «ایجاد خودکار» دارد، همین‌جا ساخته
        // می‌شود. عمداً بعد از ثبت وضعیت و خارج از مسیر بحرانی: خطای ساختِ
        // مرحله بعد نباید تأیید همین فرم را باطل کند.
        if (FormChainService::autoCreate()) {
            self::autoAdvance($submissionId, $toStatus, $actorId, $request);
        }

        // به‌روزرسانی درصد پیشرفت بسته‌ای که این فرم عضو آن است.
        foreach (FormChainService::instancesOf($submissionId) as $inst) {
            FormChainService::refreshStatus((int)$inst['id']);
        }

        return (array)self::findSubmission($submissionId);
    }

    /**
     * ساخت خودکار مراحل بعدیِ علامت‌خورده با auto_create.
     *
     * فقط پیوندهایی که صریحاً auto_create دارند و هنوز فرزندی از این
     * submission برایشان ساخته نشده — تا یک فرم تأییدشده که دوباره باز و
     * تأیید می‌شود، نسخه‌های تکراری تولید نکند.
     */
    private static function autoAdvance(int $submissionId, string $status, ?int $actorId, ?Request $request): void
    {
        try {
            $sub = self::findSubmission($submissionId);
            if ($sub === null) {
                return;
            }
            $existing = array_column(FormChainService::descendantsOf($submissionId), 'form_code');

            foreach (FormChainService::linksFrom((string)$sub['form_code'], $status) as $link) {
                if ((int)$link['auto_create'] !== 1) {
                    continue;
                }
                if (in_array((string)$link['target_form'], $existing, true)) {
                    continue;
                }
                FormChainService::advance($submissionId, (string)$link['target_form'], $actorId, $request);
            }
        } catch (\Throwable $e) {
            Logger::error('Form chain auto-advance failed', [
                'submission' => $submissionId,
                'message'    => $e->getMessage(),
            ]);
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function historyOf(int $submissionId): array
    {
        ModuleSchema::ensure('forms');
        return Database::instance()->select(
            'SELECT * FROM form_submission_history WHERE submission_id = :s ORDER BY created_at DESC, id DESC',
            ['s' => $submissionId]
        );
    }

    /* -------------------------------------------------------------- internals */

    /** Append-only trail. Failure to log must not break the user's action. */
    private static function history(
        int $submissionId,
        string $action,
        ?string $from,
        ?string $to,
        ?string $comment,
        ?array $snapshot,
        ?int $actorId,
        ?Request $request
    ): void {
        try {
            $user = AuthService::currentUser();
            Database::instance()->insert('form_submission_history', [
                'submission_id' => $submissionId,
                'action'        => $action,
                'from_status'   => $from,
                'to_status'     => $to,
                'comment'       => $comment !== null ? mb_substr($comment, 0, 1000) : null,
                'snapshot_json' => $snapshot !== null ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null,
                'actor_id'      => $actorId,
                'actor_name'    => $user ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : null,
                'ip'            => $request?->ip(),
                'user_agent'    => $request !== null ? mb_substr($request->userAgent(), 0, 255) : null,
            ]);
        } catch (\Throwable) {
            // Audit log still captures the change; the user's work is not lost.
        }
    }

    /**
     * FRM-1405-000123 — prefix from settings, Jalali year, zero-padded serial.
     * Uses MAX()+1 inside the caller's transaction; the UNIQUE index on
     * submission_no is the real guard against a race.
     */
    public static function nextNumber(): string
    {
        $prefix = (string)SettingsService::get('forms_number_prefix', 'FRM');
        $year   = Jalali::toJalali((int)date('Y'), (int)date('n'), (int)date('j'))[0];

        $last = Database::instance()->scalar(
            'SELECT submission_no FROM form_submissions
              WHERE submission_no LIKE :p ORDER BY id DESC LIMIT 1',
            ['p' => $prefix . '-' . $year . '-%']
        );

        $serial = 1;
        if (is_string($last) && preg_match('/-(\d+)$/', $last, $m)) {
            $serial = (int)$m[1] + 1;
        }
        return sprintf('%s-%d-%06d', $prefix, $year, $serial);
    }
}
