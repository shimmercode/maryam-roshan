<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * سودآوری — period P&L for /admin/profitability.
 *
 *   revenue            invoices.total of non-cancelled invoices issued in the period
 * − material cost      per invoice line: invoice_items.cost when the line carried
 *                      one, otherwise the ACTIVE service recipe cost, otherwise
 *                      services.cost
 * − commissions        commissions.amount of non-cancelled rows on those invoices
 * = net contribution
 *
 * This is contribution margin, not accounting profit — rent, salaries and other
 * fixed overhead are not in this database, so they are deliberately not guessed.
 *
 * Every named parameter is unique inside each statement (ATTR_EMULATE_PREPARES
 * is off, so a placeholder can never appear twice).
 */
final class ProfitabilityService
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /**
     * Per-line unit cost, resolved once as a reusable SQL fragment.
     * Referenced as `unit_cost` below.
     */
    private const UNIT_COST = "CASE
            WHEN ii.cost > 0 THEN ii.cost
            WHEN rec.material_cost IS NOT NULL THEN rec.material_cost
            ELSE COALESCE(sv.cost, 0)
        END";

    private const RECIPE_JOIN = "LEFT JOIN (
            SELECT r.service_id, SUM(ri.quantity * p.purchase_price) AS material_cost
              FROM service_recipes r
              JOIN recipe_items ri ON ri.recipe_id = r.id
              JOIN products p      ON p.id = ri.product_id AND p.deleted_at IS NULL
             WHERE r.status = 'ACTIVE'
             GROUP BY r.service_id
        ) rec ON rec.service_id = ii.service_id";

    /**
     * Invoice-level filter. $suffix keeps placeholder names unique when the
     * same filter appears twice in one statement; $alias names the invoices
     * table inside the fragment (a correlated sub-select uses its own alias).
     *
     * @return array{0:string,1:array}
     */
    private function invoiceScope(array $f, string $suffix = '', string $alias = 'i'): array
    {
        $where  = [
            "{$alias}.status <> 'CANCELLED'",
            "{$alias}.issue_date >= :from{$suffix}",
            "{$alias}.issue_date <= :to{$suffix}",
        ];
        $params = ["from{$suffix}" => $f['from'], "to{$suffix}" => $f['to']];
        if (!empty($f['branch_id'])) {
            $where[] = "{$alias}.branch_id = :branch{$suffix}";
            $params["branch{$suffix}"] = (int)$f['branch_id'];
        }
        return [implode(' AND ', $where), $params];
    }

    /** Headline P&L for the period. */
    public function summary(array $f): array
    {
        [$where, $params] = $this->invoiceScope($f);

        $rev = $this->db->selectOne(
            "SELECT COUNT(*) AS invoices_count,
                    COALESCE(SUM(i.total), 0)            AS revenue,
                    COALESCE(SUM(i.discount_amount), 0)  AS discounts,
                    COALESCE(SUM(i.tax_amount), 0)       AS tax,
                    COALESCE(SUM(i.paid_amount), 0)      AS collected,
                    COALESCE(SUM(i.due_amount), 0)       AS outstanding,
                    COALESCE(SUM(i.refunded_amount), 0)  AS refunded
               FROM invoices i WHERE {$where}",
            $params
        ) ?? [];

        $cost = $this->db->selectOne(
            "SELECT COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS material_cost,
                    COUNT(ii.id) AS line_count
               FROM invoice_items ii
               JOIN invoices i  ON i.id = ii.invoice_id
               LEFT JOIN services sv ON sv.id = ii.service_id
               " . self::RECIPE_JOIN . "
              WHERE {$where}",
            $params
        ) ?? [];

        $comm = $this->db->selectOne(
            "SELECT COALESCE(SUM(c.amount), 0) AS commission_cost, COUNT(c.id) AS commission_rows
               FROM commissions c
               JOIN invoices i ON i.id = c.invoice_id
              WHERE {$where} AND c.status <> 'CANCELLED'",
            $params
        ) ?? [];

        $revenue  = (float)($rev['revenue'] ?? 0);
        $material = (float)($cost['material_cost'] ?? 0);
        $comms    = (float)($comm['commission_cost'] ?? 0);
        $net      = $revenue - $material - $comms;

        return array_merge($rev, $cost, $comm, [
            'revenue'       => $revenue,
            'material_cost' => $material,
            'commission_cost' => $comms,
            'net'           => $net,
            'net_pct'       => $revenue > 0 ? round($net / $revenue * 100, 2) : 0.0,
            'avg_ticket'    => (int)($rev['invoices_count'] ?? 0) > 0
                ? round($revenue / (int)$rev['invoices_count'], 2) : 0.0,
        ]);
    }

    /** Revenue / cost / net split by service category. */
    public function byCategory(array $f): array
    {
        [$where, $params] = $this->invoiceScope($f);

        return $this->db->select(
            "SELECT COALESCE(cat.name, 'سایر اقلام') AS category_name,
                    COUNT(ii.id) AS lines_count,
                    COALESCE(SUM(ii.total), 0) AS revenue,
                    COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS material_cost,
                    COALESCE(SUM(ii.total), 0) - COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS gross
               FROM invoice_items ii
               JOIN invoices i ON i.id = ii.invoice_id
               LEFT JOIN services sv          ON sv.id = ii.service_id
               LEFT JOIN service_categories cat ON cat.id = sv.category_id
               " . self::RECIPE_JOIN . "
              WHERE {$where}
              GROUP BY cat.id, cat.name
              ORDER BY revenue DESC",
            $params
        );
    }

    /** Same P&L, split by branch. */
    public function byBranch(array $f): array
    {
        [$where, $params] = $this->invoiceScope($f);
        // The commission sub-select has its own invoices alias (i2) and its own
        // placeholder suffix, so no name is bound twice inside the statement.
        [$where2, $params2] = $this->invoiceScope($f, '2', 'i2');

        return $this->db->select(
            "SELECT b.id, b.name AS branch_name,
                    COUNT(DISTINCT i.id) AS invoices_count,
                    COALESCE(SUM(ii.total), 0) AS revenue,
                    COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS material_cost,
                    COALESCE((SELECT SUM(c.amount) FROM commissions c
                               JOIN invoices i2 ON i2.id = c.invoice_id
                              WHERE c.status <> 'CANCELLED' AND i2.branch_id = b.id AND {$where2}), 0) AS commission_cost
               FROM invoices i
               JOIN branches b        ON b.id = i.branch_id
               JOIN invoice_items ii  ON ii.invoice_id = i.id
               LEFT JOIN services sv  ON sv.id = ii.service_id
               " . self::RECIPE_JOIN . "
              WHERE {$where}
              GROUP BY b.id, b.name
              ORDER BY revenue DESC",
            array_merge($params, $params2)
        );
    }

    /** Daily revenue / cost / net series that feeds the Chart.js canvas. */
    public function daily(array $f): array
    {
        [$where, $params] = $this->invoiceScope($f);

        $rows = $this->db->select(
            "SELECT i.issue_date AS d,
                    COALESCE(SUM(ii.total), 0) AS revenue,
                    COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS material_cost
               FROM invoices i
               JOIN invoice_items ii ON ii.invoice_id = i.id
               LEFT JOIN services sv ON sv.id = ii.service_id
               " . self::RECIPE_JOIN . "
              WHERE {$where}
              GROUP BY i.issue_date ORDER BY i.issue_date",
            $params
        );

        [$where2, $params2] = $this->invoiceScope($f, '2');
        $commByDay = [];
        foreach ($this->db->select(
            "SELECT i.issue_date AS d, COALESCE(SUM(c.amount), 0) AS commission_cost
               FROM commissions c JOIN invoices i ON i.id = c.invoice_id
              WHERE {$where2} AND c.status <> 'CANCELLED'
              GROUP BY i.issue_date",
            $params2
        ) as $c) {
            $commByDay[(string)$c['d']] = (float)$c['commission_cost'];
        }

        $out = [];
        foreach ($rows as $r) {
            $day      = (string)$r['d'];
            $revenue  = (float)$r['revenue'];
            $material = (float)$r['material_cost'];
            $comm     = $commByDay[$day] ?? 0.0;
            $out[] = [
                'date'            => $day,
                'label'           => \App\Helpers\Jalali::format($day, 'm/d'),
                'revenue'         => round($revenue, 2),
                'material_cost'   => round($material, 2),
                'commission_cost' => round($comm, 2),
                'net'             => round($revenue - $material - $comm, 2),
            ];
        }
        return $out;
    }

    /** Top services of the period by contribution. */
    public function topServices(array $f, int $limit = 10): array
    {
        [$where, $params] = $this->invoiceScope($f);

        return $this->db->select(
            "SELECT sv.id, sv.name,
                    COALESCE(SUM(ii.quantity), 0) AS qty,
                    COALESCE(SUM(ii.total), 0) AS revenue,
                    COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS material_cost,
                    COALESCE(SUM(ii.total), 0) - COALESCE(SUM(ii.quantity * (" . self::UNIT_COST . ")), 0) AS gross
               FROM invoice_items ii
               JOIN invoices i       ON i.id = ii.invoice_id
               JOIN services sv      ON sv.id = ii.service_id
               " . self::RECIPE_JOIN . "
              WHERE {$where}
              GROUP BY sv.id, sv.name
              ORDER BY gross DESC LIMIT " . (int)$limit,
            $params
        );
    }

    /**
     * Whatever the nightly job stored in daily_metrics for this period.
     * Shown next to the live figures so a drift between the two is visible
     * rather than hidden.
     */
    public function storedMetrics(array $f): array
    {
        $where  = ['m.metric_date >= :from', 'm.metric_date <= :to'];
        $params = ['from' => $f['from'], 'to' => $f['to']];
        if (!empty($f['branch_id'])) {
            $where[] = 'm.branch_id = :branch';
            $params['branch'] = (int)$f['branch_id'];
        }
        return $this->db->selectOne(
            'SELECT COUNT(*) AS days,
                    COALESCE(SUM(m.revenue), 0)       AS revenue,
                    COALESCE(SUM(m.invoices_count), 0) AS invoices_count,
                    COALESCE(SUM(m.new_customers), 0)  AS new_customers,
                    COALESCE(AVG(NULLIF(m.average_ticket, 0)), 0) AS average_ticket
               FROM daily_metrics m WHERE ' . implode(' AND ', $where),
            $params
        ) ?? ['days' => 0, 'revenue' => 0, 'invoices_count' => 0, 'new_customers' => 0, 'average_ticket' => 0];
    }
}
