<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\LiveBoardService;
use App\Services\OperationsSchemaService;

/**
 * تخته وضعیت زنده — /admin/live
 *
 * The board itself is a normal server-rendered page; it then keeps itself
 * current by polling /admin/live/feed (plain JSON, short interval, no
 * websockets — this runs on shared cPanel hosting).
 */
final class LiveBoardController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('appointments.view');
        OperationsSchemaService::ensure();

        $branchId = $this->branchFilter($request);
        $board    = (new LiveBoardService())->snapshot($branchId);

        return $this->view('admin/live/index', [
            'title'      => 'تخته وضعیت زنده',
            'board'      => $board,
            'branches'   => $this->branches(),
            'branchId'   => $branchId,
            'canChooseBranch' => $this->scopedBranchId() === null,
            'thresholds' => LiveBoardService::thresholds(),
        ]);
    }

    /** JSON feed the page polls. Same service, same numbers. */
    public function feed(Request $request): Response
    {
        $this->authorize('appointments.view');
        OperationsSchemaService::ensure();

        $branchId = $this->branchFilter($request);
        $board    = (new LiveBoardService())->snapshot($branchId);

        return $this->json($board)->withHeader('Cache-Control', 'no-store, max-age=0');
    }

    /* ------------------------------------------------------------------ */

    /** Managers/reception are pinned to their own branch; admins may pick. */
    private function branchFilter(Request $request): ?int
    {
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            return $scoped;
        }
        $requested = $request->int('branch');
        return $requested !== null && $requested > 0 ? $requested : null;
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
