<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\StaffRepository;
use App\Services\AttendanceService;
use App\Services\LiveBoardService;
use App\Services\OperationsSchemaService;
use App\Services\WorkSessionService;

/**
 * پنل کار پرسنل — /staff/work
 *
 * This screen is the source of truth for تخته وضعیت زنده: check-in/out writes
 * `attendance`, «شروع کار» writes appointments.status = IN_PROGRESS plus a
 * `resource_allocations` row, «پایان کار» closes both — and that closing is
 * exactly what turns the chair green on the owner's board.
 *
 * Every query and every write is scoped to the signed-in user's own staff
 * record; the service layer re-checks ownership before it touches a row.
 */
final class WorkController extends BaseController
{
    private StaffRepository $staff;

    public function __construct()
    {
        $this->staff = new StaffRepository();
    }

    public function index(Request $request): Response
    {
        OperationsSchemaService::ensure();

        $me         = $this->me();
        $today      = date('Y-m-d');
        $attendance = new AttendanceService();
        $work       = new WorkSessionService();

        $record = $attendance->todayRecord((int)$me['id'], $today);
        $shift  = $attendance->shiftFor((int)$me['id'], $today);
        $list   = $work->todayFor((int)$me['id'], $today);

        $leave = Database::instance()->selectOne(
            "SELECT type, start_date, end_date FROM leaves
              WHERE staff_id = :s AND status = 'APPROVED' AND :d BETWEEN start_date AND end_date LIMIT 1",
            ['s' => $me['id'], 'd' => $today]
        );

        $running = null;
        foreach ($list as $row) {
            if ($row['status'] === 'IN_PROGRESS') {
                $running = $row;
            }
        }

        return $this->view('staff/work', [
            'title'      => 'پنل کار من',
            'me'         => $me,
            'today'      => $today,
            'attendance' => $record,
            'shift'      => $shift,
            'leave'      => $leave,
            'leaveLabel' => $leave !== null ? LiveBoardService::leaveLabel((string)$leave['type']) : null,
            'list'       => $list,
            'running'    => $running,
            'resources'  => $me['branch_id'] !== null ? $work->resourcesFor((int)$me['branch_id']) : [],
            'types'      => LiveBoardService::RESOURCE_TYPES,
            'workedLabel' => AttendanceService::hours((int)($record['worked_minutes'] ?? 0)),
        ]);
    }

    public function checkIn(Request $request): Response
    {
        $me = $this->me();
        try {
            (new AttendanceService())->checkIn((int)$me['id'], date('Y-m-d'), $request->str('note') ?: null);
        } catch (BusinessException $e) {
            return $this->respond($request, $e);
        }
        return $this->done($request, 'ورود شما ثبت شد. روز خوبی داشته باشید.');
    }

    public function checkOut(Request $request): Response
    {
        $me = $this->me();
        try {
            (new AttendanceService())->checkOut((int)$me['id'], date('Y-m-d'), $request->str('note') ?: null);
        } catch (BusinessException $e) {
            return $this->respond($request, $e);
        }
        return $this->done($request, 'خروج شما ثبت شد. خسته نباشید.');
    }

    public function arrive(Request $request, string $id): Response
    {
        $me = $this->me();
        try {
            (new WorkSessionService())->markArrived((int)$id, (int)$me['id'], $this->userId());
        } catch (BusinessException $e) {
            return $this->respond($request, $e);
        }
        return $this->done($request, 'حضور مشتری ثبت شد.');
    }

    public function start(Request $request, string $id): Response
    {
        $me         = $this->me();
        $resourceId = $request->int('resource_id');
        try {
            (new WorkSessionService())->start(
                (int)$id,
                (int)$me['id'],
                $resourceId !== null && $resourceId > 0 ? $resourceId : null,
                $this->userId()
            );
        } catch (BusinessException $e) {
            return $this->respond($request, $e);
        }
        return $this->done($request, 'کار شروع شد. تخته وضعیت زنده بروزرسانی شد.');
    }

    public function finish(Request $request, string $id): Response
    {
        $me = $this->me();
        try {
            (new WorkSessionService())->finish((int)$id, (int)$me['id'], $this->userId());
        } catch (BusinessException $e) {
            return $this->respond($request, $e);
        }
        return $this->done($request, 'کار پایان یافت و صندلی آزاد شد.');
    }

    /* ------------------------------------------------------------------ */

    private function respond(Request $request, BusinessException $e): Response
    {
        if ($request->wantsJson()) {
            return $this->fail($e->errorCode(), $e->getMessage(), 422);
        }
        return $this->back('error', $e->getMessage());
    }

    private function done(Request $request, string $message): Response
    {
        if ($request->wantsJson()) {
            return $this->json(['message' => $message]);
        }
        return $this->redirect('/staff/work', 'success', $message);
    }

    private function me(): array
    {
        $record = $this->staff->findByUserId((int)$this->userId());
        if ($record === null) {
            $this->notFound('برای حساب شما پرونده پرسنلی ثبت نشده است. با مدیر سالن تماس بگیرید.');
        }
        return $record;
    }
}
