<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * بهای تمام‌شده — per-service costing for /admin/cost.
 *
 * Material cost is the sum over the service's ACTIVE recipes of
 *   recipe_items.quantity × products.purchase_price
 * When a service has no recipe at all we fall back to the flat
 * services.cost figure that was entered by hand, and say so in the UI, so a
 * missing recipe never silently reads as "zero cost, 100٪ margin".
 *
 * service_costs rows (written per invoice line by the costing job) are read
 * back as the observed average, to compare the recipe against reality.
 */
final class CostingService
{
    /** Sortable columns → SQL expression. Whitelisted; never interpolated raw. */
    private const SORTS = [
        'name'       => 't.name',
        'category'   => 't.category_name',
        'price'      => 't.price',
        'cost'       => 't.effective_cost',
        'margin'     => 't.margin',
        'margin_pct' => 't.margin_pct',
    ];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /**
     * @param string $search     name/slug fragment
     * @param int|null $category service_categories.id
     * @param string $sort       one of self::SORTS keys
     * @param string $dir        ASC|DESC
     */
    public function breakdown(string $search, ?int $categoryId, string $sort, string $dir, bool $onlyBelowCost = false): array
    {
        $orderBy = self::SORTS[$sort] ?? self::SORTS['margin_pct'];
        $dir     = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        $where  = ['s.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $where[] = 's.name LIKE :q';
            $params['q'] = '%' . $search . '%';
        }
        if ($categoryId !== null) {
            $where[] = 's.category_id = :cat';
            $params['cat'] = $categoryId;
        }
        $whereSql = implode(' AND ', $where);

        // effective_cost / margin / margin_pct are computed once in a derived
        // table so ORDER BY can use them without repeating the expression.
        $rows = $this->db->select(
            "SELECT * FROM (
                SELECT s.id, s.name, s.price, s.cost AS listed_cost, s.status, s.duration_minutes,
                       s.category_id, cat.name AS category_name,
                       COALESCE(rec.material_cost, 0)  AS material_cost,
                       COALESCE(rec.recipe_count, 0)   AS recipe_count,
                       COALESCE(rec.item_count, 0)     AS item_count,
                       COALESCE(obs.avg_total, 0)      AS observed_cost,
                       COALESCE(obs.samples, 0)        AS observed_samples,
                       CASE WHEN COALESCE(rec.recipe_count, 0) > 0
                            THEN COALESCE(rec.material_cost, 0) ELSE s.cost END AS effective_cost,
                       s.price - (CASE WHEN COALESCE(rec.recipe_count, 0) > 0
                                       THEN COALESCE(rec.material_cost, 0) ELSE s.cost END) AS margin,
                       CASE WHEN s.price > 0
                            THEN ROUND((s.price - (CASE WHEN COALESCE(rec.recipe_count, 0) > 0
                                                        THEN COALESCE(rec.material_cost, 0) ELSE s.cost END))
                                       / s.price * 100, 2)
                            ELSE 0 END AS margin_pct
                  FROM services s
                  JOIN service_categories cat ON cat.id = s.category_id
                  LEFT JOIN (
                        SELECT r.service_id,
                               SUM(ri.quantity * p.purchase_price) AS material_cost,
                               COUNT(DISTINCT r.id)  AS recipe_count,
                               COUNT(ri.id)          AS item_count
                          FROM service_recipes r
                          JOIN recipe_items ri ON ri.recipe_id = r.id
                          JOIN products p      ON p.id = ri.product_id AND p.deleted_at IS NULL
                         WHERE r.status = 'ACTIVE'
                         GROUP BY r.service_id
                  ) rec ON rec.service_id = s.id
                  LEFT JOIN (
                        SELECT service_id,
                               AVG(material_cost + labor_cost + overhead_cost) AS avg_total,
                               COUNT(*) AS samples
                          FROM service_costs GROUP BY service_id
                  ) obs ON obs.service_id = s.id
                 WHERE {$whereSql}
             ) t
             ORDER BY {$orderBy} {$dir}, t.name ASC",
            $params
        );

        if ($onlyBelowCost) {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => (float)$r['margin'] <= 0));
        }
        return $rows;
    }

    /** Portfolio-level numbers for the KPI tiles. */
    public function totals(array $rows): array
    {
        $price = 0.0;
        $cost  = 0.0;
        $below = 0;
        $noRecipe = 0;
        foreach ($rows as $r) {
            $price += (float)$r['price'];
            $cost  += (float)$r['effective_cost'];
            if ((float)$r['margin'] <= 0) {
                $below++;
            }
            if ((int)$r['recipe_count'] === 0) {
                $noRecipe++;
            }
        }
        return [
            'services'   => count($rows),
            'price'      => $price,
            'cost'       => $cost,
            'margin'     => $price - $cost,
            'margin_pct' => $price > 0 ? round(($price - $cost) / $price * 100, 2) : 0.0,
            'below_cost' => $below,
            'no_recipe'  => $noRecipe,
        ];
    }

    public function service(int $serviceId): ?array
    {
        return $this->db->selectOne(
            "SELECT s.id, s.name, s.price, s.cost, s.duration_minutes, s.status,
                    s.commission_type, s.commission_value, cat.name AS category_name
               FROM services s
               JOIN service_categories cat ON cat.id = s.category_id
              WHERE s.id = :s AND s.deleted_at IS NULL",
            ['s' => $serviceId]
        );
    }

    /** Line-by-line recipe of one service. */
    public function recipeItems(int $serviceId): array
    {
        return $this->db->select(
            "SELECT r.id AS recipe_id, r.name AS recipe_name, r.status AS recipe_status,
                    ri.id AS item_id, ri.quantity, ri.unit,
                    p.id AS product_id, p.sku, p.name AS product_name,
                    p.unit AS product_unit, p.purchase_price,
                    ROUND(ri.quantity * p.purchase_price, 2) AS line_cost
               FROM service_recipes r
               JOIN recipe_items ri ON ri.recipe_id = r.id
               JOIN products p      ON p.id = ri.product_id AND p.deleted_at IS NULL
              WHERE r.service_id = :s
              ORDER BY r.id, ri.id",
            ['s' => $serviceId]
        );
    }

    /** The last computed service_costs samples for one service. */
    public function observed(int $serviceId, int $limit = 20): array
    {
        return $this->db->select(
            "SELECT sc.id, sc.material_cost, sc.labor_cost, sc.overhead_cost, sc.computed_at,
                    sc.material_cost + sc.labor_cost + sc.overhead_cost AS total_cost,
                    i.invoice_number
               FROM service_costs sc
               LEFT JOIN invoice_items ii ON ii.id = sc.invoice_item_id
               LEFT JOIN invoices i       ON i.id = ii.invoice_id
              WHERE sc.service_id = :s
              ORDER BY sc.id DESC LIMIT " . (int)$limit,
            ['s' => $serviceId]
        );
    }

    public function categories(): array
    {
        return $this->db->select(
            "SELECT id, name FROM service_categories WHERE status = 'ACTIVE' ORDER BY sort_order, name"
        );
    }
}
