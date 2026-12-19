<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AppointmentRepository;
use App\Services\AuthService;
use App\Services\DashboardService;

/**
 * پیشخوان — the mockup dashboard, 1:1, fed from the live database.
 * First paint is server-rendered; the five charts come from /admin/dashboard/charts
 * so the period switch (امروز/هفته/ماه/سال) redraws them without a reload.
 */
final class DashboardController extends BaseController
{
    public function index(Request $request): Response
    {
        $branchId = $this->scopedBranchId();
        $period   = DashboardService::normalisePeriod((string)$request->query('period', 'week'));
        $svc      = new DashboardService();

        return $this->view('admin/dashboard', [
            'title'        => 'داشبورد',
            'period'       => $period,
            'branchId'     => $branchId,
            'kpis'         => $svc->kpis($branchId),
            'todayList'    => (new AppointmentRepository())->todayList($branchId, 6),
            'activities'   => $svc->activities($branchId, 6),
            'popular'      => $svc->popularServices($period, $branchId, 5),
            'newCustomers' => $svc->newCustomers(5),
            'notifs'       => $svc->notifications(AuthService::id(), 4),
        ]);
    }

    /** JSON feed for the five dashboard charts. */
    public function charts(Request $request): Response
    {
        $period = DashboardService::normalisePeriod((string)$request->query('period', 'week'));
        return $this->json((new DashboardService())->charts($period, $this->scopedBranchId()));
    }
}
