<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\Platform\UpgradeOrchestrator;

/**
 * جادوگر ارتقای وب — /admin/system/upgrade
 *
 * صفحه فقط وضعیت را نشان می‌دهد؛ اجرا مرحله‌به‌مرحله با POST انجام می‌شود
 * تا درخواست‌ها کوتاه بمانند، پیشرفت زنده بماند و رفرش صفحه از میانه کار
 * چیزی را از بین نبرد (state روی دیسک است، نه در حافظه درخواست).
 */
final class SystemUpgradeController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');
        $orch = new UpgradeOrchestrator();

        return $this->view('admin/system/upgrade', [
            'title'    => 'جادوگر ارتقا',
            'stages'   => UpgradeOrchestrator::STAGES,
            'state'    => $orch->state(),
        ]);
    }

    public function state(Request $request): Response
    {
        $this->authorize('settings.manage');
        $orch = new UpgradeOrchestrator();
        return Response::success(['state' => $orch->state()]);
    }

    public function run(Request $request): Response
    {
        $this->authorize('settings.manage');
        $orch = new UpgradeOrchestrator();
        $res = $orch->runNext();
        return Response::success($res);
    }

    public function retry(Request $request): Response
    {
        $this->authorize('settings.manage');
        $orch = new UpgradeOrchestrator();
        $res = $orch->retry();
        return $res['ok']
            ? Response::success($res)
            : Response::error('NO_FAILED_STAGE', (string)($res['message'] ?? 'قابل تلاش مجدد نیست.'), 409);
    }

    public function reset(Request $request): Response
    {
        $this->authorize('settings.manage');
        $orch = new UpgradeOrchestrator();
        $res = $orch->reset();
        return $res['ok']
            ? Response::success($res)
            : Response::error('RUN_IN_PROGRESS', (string)($res['message'] ?? 'در حال اجرا است.'), 409);
    }
}
