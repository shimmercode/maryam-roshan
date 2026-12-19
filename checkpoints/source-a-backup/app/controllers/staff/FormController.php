<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\Forms\FormService;
use App\Services\Forms\FormWorkflowService;
use App\Services\Platform\ModuleSchema;

/**
 * «فرم‌های من» در پرتال پرسنل — بند ۱۲ و ۳۵.
 *
 * Mobile-first: a specialist opens this between clients, on a phone. It is a
 * thin, read-and-continue surface — the actual filling reuses the same Form
 * Workspace as the admin panel, because maintaining two renderers for the same
 * schema is how the two drift apart.
 *
 * Scope is absolute here: this controller only ever queries by the logged-in
 * user's own staff id. There is no id parameter that could widen it.
 */
final class FormController extends BaseController
{
    public function index(Request $request): Response
    {
        ModuleSchema::ensure('forms');

        $staffId = $this->requireStaffId();
        $db      = Database::instance();

        $rows = $db->select(
            "SELECT s.id, s.submission_no, s.status, s.updated_at, s.created_at,
                    s.review_comment, f.title AS form_title, f.icon, f.category
               FROM form_submissions s
               JOIN forms f ON f.id = s.form_id
              WHERE s.staff_id = :s AND s.deleted_at IS NULL
              ORDER BY FIELD(s.status,'NEEDS_REVISION','DRAFT','IN_PROGRESS','SUBMITTED',
                                      'UNDER_REVIEW','APPROVED','REJECTED','ARCHIVED'),
                       s.updated_at DESC",
            ['s' => $staffId]
        );

        // Forms the specialist is allowed to open for themselves.
        $available = $db->select(
            "SELECT f.id, f.title, f.icon, f.category, f.allow_multiple
               FROM forms f
              WHERE f.deleted_at IS NULL AND f.is_active = 1
                AND f.subject_type = 'STAFF'
              ORDER BY f.sort_order, f.id"
        );

        $counts = ['open' => 0, 'waiting' => 0, 'done' => 0];
        foreach ($rows as $r) {
            $status = (string)$r['status'];
            if (in_array($status, ['DRAFT', 'IN_PROGRESS', 'NEEDS_REVISION'], true)) {
                $counts['open']++;
            } elseif (in_array($status, ['SUBMITTED', 'UNDER_REVIEW'], true)) {
                $counts['waiting']++;
            } else {
                $counts['done']++;
            }
        }

        return $this->view('staff/forms', [
            'title'     => 'فرم‌های من',
            'rows'      => $rows,
            'available' => $available,
            'counts'    => $counts,
            'statuses'  => FormWorkflowService::STATUSES,
        ]);
    }

    /** ایجاد نمونه تازه از یک فرم، همیشه به نام خودِ پرسنل. */
    public function start(Request $request, string $id): Response
    {
        ModuleSchema::ensure('forms');
        $staffId = $this->requireStaffId();

        $submission = FormService::startSubmission(
            (int)$id,
            $staffId,          // never taken from the request
            null,
            $this->scopedBranchId(),
            $this->userId(),
            $request
        );

        // پرتال پرسنل فرم را در همان کشو باز می‌کند تا بین دو مشتری، کار
        // با یک ضربه تمام شود و صفحه از دست نرود.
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

    /**
     * The staff row for the logged-in user.
     *
     * A user with a staff-portal role but no staff record is a data problem,
     * not a 404 — say so plainly instead of showing an empty page.
     */
    private function requireStaffId(): int
    {
        $userId = $this->userId();
        $id = $userId === null ? null : Database::instance()->scalar(
            'SELECT id FROM staff WHERE user_id = :u AND deleted_at IS NULL LIMIT 1',
            ['u' => $userId]
        );

        if ($id === null) {
            throw new BusinessException(
                'برای حساب کاربری شما پرونده پرسنلی ثبت نشده است. لطفاً با مدیر سالن تماس بگیرید.',
                'STAFF_RECORD_MISSING',
                409
            );
        }
        return (int)$id;
    }
}
