<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\CostingService;
use App\Services\ExportService;

/**
 * بهای تمام‌شده — /admin/cost
 *
 * Sale price vs. material cost per service. Material cost is summed from the
 * service's ACTIVE recipes (recipe_items × products.purchase_price); services
 * without a recipe fall back to the hand-entered services.cost and are flagged
 * as such, so "no recipe" never masquerades as "no cost".
 */
final class CostController extends BaseController
{
    private const SORTS = ['name', 'category', 'price', 'cost', 'margin', 'margin_pct'];

    public function index(Request $request): Response
    {
        $this->authorize('reports.view');

        $service = new CostingService();
        $filters = $this->filters($request);

        $rows = $service->breakdown(
            $filters['search'],
            $filters['category_id'],
            $filters['sort'],
            $filters['dir'],
            $filters['below']
        );

        return $this->view('admin/cost/index', [
            'title'      => 'بهای تمام‌شده',
            'rows'       => $rows,
            'totals'     => $service->totals($rows),
            'categories' => $service->categories(),
            'filters'    => $filters,
            'sorts'      => self::SORTS,
        ]);
    }

    /** Recipe-level breakdown of one service. */
    public function show(Request $request, string $id): Response
    {
        $this->authorize('reports.view');

        $costing = new CostingService();
        $service = $costing->service((int)$id);
        if ($service === null) {
            $this->notFound('خدمت موردنظر یافت نشد.');
        }

        $items    = $costing->recipeItems((int)$service['id']);
        $material = 0.0;
        foreach ($items as $item) {
            $material += (float)$item['line_cost'];
        }
        $effective = $items === [] ? (float)$service['cost'] : $material;
        $price     = (float)$service['price'];

        return $this->view('admin/cost/show', [
            'title'     => 'بهای تمام‌شده — ' . (string)$service['name'],
            'service'   => $service,
            'items'     => $items,
            'observed'  => $costing->observed((int)$service['id']),
            'material'  => $material,
            'effective' => $effective,
            'margin'    => $price - $effective,
            'marginPct' => $price > 0 ? round(($price - $effective) / $price * 100, 2) : 0.0,
        ]);
    }

    public function export(Request $request): Response
    {
        $this->authorize('reports.view');

        $filters = $this->filters($request);
        $rows    = (new CostingService())->breakdown(
            $filters['search'],
            $filters['category_id'],
            $filters['sort'],
            $filters['dir'],
            $filters['below']
        );

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                (string)$r['name'],
                (string)$r['category_name'],
                number_format((float)$r['price'], 0, '.', ''),
                number_format((float)$r['material_cost'], 0, '.', ''),
                number_format((float)$r['listed_cost'], 0, '.', ''),
                number_format((float)$r['effective_cost'], 0, '.', ''),
                number_format((float)$r['margin'], 0, '.', ''),
                (string)$r['margin_pct'],
                (int)$r['recipe_count'] > 0 ? 'دارد' : 'ندارد',
            ];
        }

        $csv = ExportService::csv($data, [
            'خدمت', 'دسته', 'قیمت فروش', 'بهای مواد (رسپی)', 'بهای ثبت‌شده',
            'بهای مؤثر', 'حاشیه سود', 'حاشیه (٪)', 'رسپی',
        ]);

        return Response::download($csv, ExportService::filename('service-costs'), 'text/csv; charset=UTF-8');
    }

    /* ------------------------------------------------------------------ */

    private function filters(Request $request): array
    {
        $sort = trim($request->str('sort'));
        $dir  = strtoupper(trim($request->str('dir')));
        $cat  = $request->int('category');

        return [
            'search'      => mb_substr(trim($request->str('search')), 0, 80),
            'category_id' => $cat !== null && $cat > 0 ? $cat : null,
            'sort'        => in_array($sort, self::SORTS, true) ? $sort : 'margin_pct',
            'dir'         => $dir === 'ASC' ? 'ASC' : 'DESC',
            'below'       => $request->bool('below'),
        ];
    }
}
