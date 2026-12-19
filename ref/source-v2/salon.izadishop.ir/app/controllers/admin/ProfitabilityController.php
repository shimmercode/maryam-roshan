<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Services\ProfitabilityService;

/**
 * سودآوری — /admin/profitability
 *
 * Period contribution statement: invoice revenue − material cost − commissions,
 * broken down by service category and by branch, with a daily Chart.js series.
 * Fixed overhead (rent, salaries) is not in this database and is therefore not
 * part of the figure — the page says so rather than inventing it.
 */
final class ProfitabilityController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('reports.view');

        $service = new ProfitabilityService();
        $filters = $this->filters($request);

        return $this->view('admin/profitability/index', [
            'title'       => 'سودآوری',
            'filters'     => $filters,
            'summary'     => $service->summary($filters),
            'byCategory'  => $service->byCategory($filters),
            'byBranch'    => $service->byBranch($filters),
            'daily'       => $service->daily($filters),
            'topServices' => $service->topServices($filters),
            'stored'      => $service->storedMetrics($filters),
            'branches'    => $this->branches(),
            'canChooseBranch' => $this->scopedBranchId() === null,
        ]);
    }

    /** Same series the page draws, as JSON — used to refresh the chart. */
    public function chart(Request $request): Response
    {
        $this->authorize('reports.view');

        $filters = $this->filters($request);
        return $this->json(['daily' => (new ProfitabilityService())->daily($filters)])
            ->withHeader('Cache-Control', 'no-store, max-age=0');
    }

    /* ------------------------------------------------------------------ */

    private function filters(Request $request): array
    {
        $from = Format::toEnglishDigits($request->str('from'));
        $to   = Format::toEnglishDigits($request->str('to'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d', strtotime('-29 days'));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if (strtotime($to) < strtotime($from)) {
            [$from, $to] = [$to, $from];
        }

        $branch = $this->scopedBranchId();
        if ($branch === null) {
            $requested = $request->int('branch');
            $branch    = $requested !== null && $requested > 0 ? $requested : null;
        }

        return ['from' => $from, 'to' => $to, 'branch_id' => $branch];
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
