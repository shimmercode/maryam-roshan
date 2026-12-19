<?php
declare(strict_types=1);

namespace App\Services\Forms;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Services\AuthService;
use App\Services\Platform\ModuleSchema;

/**
 * Data-driven form workflow (بند ۴۰).
 *
 * The allowed moves live in form_workflow_transitions, not in PHP. Adding a
 * status or a new path for one specific form is an INSERT — no deploy. The
 * code here only answers three questions:
 *   - which moves exist from this status?
 *   - is this particular user allowed to make this move?
 *   - what does the move imply (timestamps, locking)?
 *
 * Permission is checked in two dimensions, matching the RBAC design: the
 * transition's own `permission`, and whether the actor owns the submission
 * (a specialist may submit their own form but never approve it).
 */
final class FormWorkflowService
{
    public const STATUSES = [
        'DRAFT'          => 'پیش‌نویس',
        'IN_PROGRESS'    => 'در حال تکمیل',
        'SUBMITTED'      => 'ارسال‌شده',
        'UNDER_REVIEW'   => 'در حال بررسی',
        'APPROVED'       => 'تأییدشده',
        'REJECTED'       => 'ردشده',
        'NEEDS_REVISION' => 'نیازمند اصلاح',
        'ARCHIVED'       => 'بایگانی',
    ];

    /** Badge tone per status, so every screen colours them identically. */
    public const TONES = [
        'DRAFT'          => 'muted',
        'IN_PROGRESS'    => 'info',
        'SUBMITTED'      => 'primary',
        'UNDER_REVIEW'   => 'warning',
        'APPROVED'       => 'success',
        'REJECTED'       => 'danger',
        'NEEDS_REVISION' => 'warning',
        'ARCHIVED'       => 'muted',
    ];

    /** Statuses after which the payload is frozen (edits need a new version). */
    public const LOCKED_STATUSES = ['APPROVED', 'ARCHIVED'];

    /** Statuses where the owner may still edit their own answers. */
    public const OWNER_EDITABLE = ['DRAFT', 'IN_PROGRESS', 'NEEDS_REVISION'];

    public static function label(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public static function tone(string $status): string
    {
        return self::TONES[$status] ?? 'muted';
    }

    /**
     * Transitions defined for a form, falling back to the global defaults.
     *
     * A form-specific row (form_id = X) overrides the global row (form_id NULL)
     * for the same from→to pair, which is how one form can require a comment
     * that others don't.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function transitionsFor(?int $formId, string $fromStatus): array
    {
        ModuleSchema::ensure('forms');

        $rows = Database::instance()->select(
            'SELECT * FROM form_workflow_transitions
              WHERE is_active = 1 AND from_status = :st AND (form_id = :fid OR form_id IS NULL)
              ORDER BY sort_order, id',
            ['st' => $fromStatus, 'fid' => $formId]
        );

        // Specific beats global for the same destination.
        $byTarget = [];
        foreach ($rows as $r) {
            $to = (string)$r['to_status'];
            if (!isset($byTarget[$to]) || $r['form_id'] !== null) {
                $byTarget[$to] = $r;
            }
        }
        return array_values($byTarget);
    }

    /**
     * Transitions this user may actually perform on this submission.
     *
     * @param array<string,mixed> $submission row from form_submissions
     * @return array<int,array<string,mixed>>
     */
    public static function availableFor(array $submission, ?int $userId, ?int $actorStaffId): array
    {
        $from  = (string)$submission['status'];
        $isOwner = $actorStaffId !== null
            && $submission['staff_id'] !== null
            && (int)$submission['staff_id'] === $actorStaffId;

        $out = [];
        foreach (self::transitionsFor((int)$submission['form_id'], $from) as $t) {
            if (self::userMay($t, $isOwner)) {
                $out[] = $t;
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $transition */
    private static function userMay(array $transition, bool $isOwner): bool
    {
        $permission = $transition['permission'] !== null ? (string)$transition['permission'] : null;

        // A permissioned transition is for reviewers: ownership never substitutes for it.
        if ($permission !== null && $permission !== '') {
            return AuthService::can($permission);
        }
        // Unpermissioned transitions are the owner's own path through the form;
        // managers with edit rights can also drive them (e.g. filling on behalf).
        if (!empty($transition['owner_allowed']) && $isOwner) {
            return true;
        }
        return AuthService::can('forms.edit');
    }

    /**
     * Assert a move is legal, then hand back the matching transition row.
     *
     * @param array<string,mixed> $submission
     * @return array<string,mixed>
     * @throws BusinessException with a message that tells the user what to do
     */
    public static function assertCan(array $submission, string $toStatus, ?int $userId, ?int $actorStaffId): array
    {
        $from = (string)$submission['status'];

        if ($from === $toStatus) {
            throw new BusinessException(
                'این فرم هم‌اکنون در وضعیت «' . self::label($from) . '» است.',
                'FORM_SAME_STATUS',
                409
            );
        }

        foreach (self::availableFor($submission, $userId, $actorStaffId) as $t) {
            if ((string)$t['to_status'] === $toStatus) {
                return $t;
            }
        }

        // Distinguish "not possible" from "not allowed" — the user needs to know which.
        $defined = array_column(self::transitionsFor((int)$submission['form_id'], $from), 'to_status');
        if (in_array($toStatus, $defined, true)) {
            throw new BusinessException(
                'شما دسترسی لازم برای «' . self::label($toStatus) . '» کردن این فرم را ندارید.',
                'FORM_TRANSITION_FORBIDDEN',
                403
            );
        }
        throw new BusinessException(
            'انتقال از «' . self::label($from) . '» به «' . self::label($toStatus) . '» تعریف نشده است.',
            'FORM_TRANSITION_UNDEFINED',
            409
        );
    }

    /** Does reaching this status freeze the submission's data? */
    public static function locksData(string $status): bool
    {
        return in_array($status, self::LOCKED_STATUSES, true);
    }

    /** May the owning staff member still change their answers in this status? */
    public static function ownerCanEdit(string $status): bool
    {
        return in_array($status, self::OWNER_EDITABLE, true);
    }
}
