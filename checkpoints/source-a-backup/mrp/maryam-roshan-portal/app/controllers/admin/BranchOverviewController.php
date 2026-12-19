<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

/**
 * نمای چندشعبه — /admin/branches-overview
 *
 * Branch-by-branch comparison over a chosen window. Every column is a real
 * query against the same tables the single-branch screens use:
 *
 *   پرسنل      → staff rows attached to the branch (not soft-deleted)
 *   نوبت‌ها     → appointments in the window, cancellations excluded
 *   درآمد      → invoices.paid_amount in the window, cancelled invoices excluded
 *   اشغال      → booked minutes ÷ (active staff × open minutes × working days)
 *   ارزش انبار → inventory.quantity × products.purchase_price for that branch
 *
 * The occupancy denominator uses the branch's own opening/closing times and
 * working_days list, so a branch that is shut two days a week is not punished
 * for it.
 */
final class BranchOverviewController extends BaseController
{
    public const RANGES = [7 => '۷ روز', 30 => '۳۰ روز', 90 => '۹۰ روز'];

    public function index(Request $request): Response
    {
        $this->authorize('settings.manage');

        $days     = $this->days($request);
        [$from, $to] = $this->window($days);
        $rows     = $this->rows($from, $to, $days);

        $totals = [
            'branches'     => count($rows),
            'staff'        => 0,
            'appointments' => 0,
            'revenue'      => 0.0,
            'inventory'    => 0.0,
            'customers'    => 0,
        ];
        foreach ($rows as $r) {
            $totals['staff']        += (int)$r['staff_count'];
            $totals['appointments'] += (int)$r['appointment_count'];
            $totals['revenue']      += (float)$r['revenue'];
            $totals['inventory']    += (float)$r['inventory_value'];
            $totals['customers']    += (int)$r['customer_count'];
        }
        $totals['occupancy'] = $rows === []
            ? 0.0
            : round(array_sum(array_map(static fn ($r) => (float)$r['occupancy'], $rows)) / count($rows), 1);

        return $this->view('admin/branches_overview/index', [
            'title'   => 'نمای چندشعبه',
            'rows'    => $rows,
            'totals'  => $totals,
            'days'    => $days,
            'ranges'  => self::RANGES,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    /** JSON the Chart.js comparison chart reads — same numbers as the table. */
    public function chart(Request $request): Response
    {
        $this->authorize('settings.manage');

        $days        = $this->days($request);
        [$from, $to] = $this->window($days);
        $rows        = $this->rows($from, $to, $days);

        return $this->json([
            'days'         => $days,
            'labels'       => array_map(static fn ($r) => (string)$r['name'], $rows),
            'revenue'      => array_map(static fn ($r) => (float)$r['revenue'], $rows),
            'appointments' => array_map(static fn ($r) => (int)$r['appointment_count'], $rows),
            'occupancy'    => array_map(static fn ($r) => (float)$r['occupancy'], $rows),
            'inventory'    => array_map(static fn ($r) => (float)$r['inventory_value'], $rows),
        ])->withHeader('Cache-Control', 'no-store, max-age=0');
    }

    /* ================================================================== */

    private function days(Request $request): int
    {
        $d = (int)($request->int('days') ?? 30);
        return array_key_exists($d, self::RANGES) ? $d : 30;
    }

    /** @return array{0:string,1:string} inclusive date window */
    private function window(int $days): array
    {
        $to   = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return [$from, $to];
    }

    /** @return array<int, array<string,mixed>> */
    private function rows(string $from, string $to, int $days): array
    {
        $db     = Database::instance();
        $scoped = $this->scopedBranchId();

        $where  = 'b.deleted_at IS NULL';
        $params = [
            'f1' => $from, 't1' => $to,
            'f2' => $from, 't2' => $to,
            'f3' => $from, 't3' => $to,
            'f4' => $from, 't4' => $to,
            'f5' => $from, 't5' => $to,
        ];
        if ($scoped !== null) {
            $where .= ' AND b.id = :br';
            $params['br'] = $scoped;
        }

        $rows = $db->select(
            "SELECT b.id, b.name, b.city, b.phone, b.status, b.opening_time, b.closing_time, b.working_days,
                    CONCAT(m.first_name, ' ', m.last_name) AS manager_name,
                    (SELECT COUNT(*) FROM staff s
                      WHERE s.branch_id = b.id AND s.deleted_at IS NULL) AS staff_count,
                    (SELECT COUNT(*) FROM staff s2
                      WHERE s2.branch_id = b.id AND s2.deleted_at IS NULL AND s2.status = 'ACTIVE') AS active_staff,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.branch_id = b.id AND a.appointment_date BETWEEN :f1 AND :t1
                        AND a.status NOT IN ('CANCELLED','NO_SHOW')) AS appointment_count,
                    (SELECT COUNT(*) FROM appointments a2
                      WHERE a2.branch_id = b.id AND a2.appointment_date BETWEEN :f2 AND :t2
                        AND a2.status = 'CANCELLED') AS cancelled_count,
                    (SELECT COALESCE(SUM(a3.duration_minutes), 0) FROM appointments a3
                      WHERE a3.branch_id = b.id AND a3.appointment_date BETWEEN :f3 AND :t3
                        AND a3.status NOT IN ('CANCELLED','NO_SHOW')) AS booked_minutes,
                    (SELECT COALESCE(SUM(i.paid_amount), 0) FROM invoices i
                      WHERE i.branch_id = b.id AND i.issue_date BETWEEN :f4 AND :t4
                        AND i.status <> 'CANCELLED') AS revenue,
                    (SELECT COUNT(DISTINCT i2.customer_id) FROM invoices i2
                      WHERE i2.branch_id = b.id AND i2.issue_date BETWEEN :f5 AND :t5
                        AND i2.status <> 'CANCELLED') AS customer_count,
                    (SELECT COALESCE(SUM(inv.quantity * p.purchase_price), 0)
                       FROM inventory inv JOIN products p ON p.id = inv.product_id
                      WHERE inv.branch_id = b.id AND p.deleted_at IS NULL) AS inventory_value,
                    (SELECT COALESCE(SUM(inv2.quantity), 0) FROM inventory inv2
                      WHERE inv2.branch_id = b.id) AS inventory_units
               FROM branches b
               LEFT JOIN users m ON m.id = b.manager_id
              WHERE {$where}
              ORDER BY b.status, b.name",
            $params
        );

        foreach ($rows as $i => $b) {
            $rows[$i]['occupancy']    = $this->occupancy($b, $from, $to, $days);
            $rows[$i]['avg_ticket']   = (int)$b['appointment_count'] > 0
                ? round((float)$b['revenue'] / (int)$b['appointment_count'])
                : 0.0;
            $rows[$i]['open_minutes'] = $this->openMinutes($b);
        }
        return $rows;
    }

    /** Minutes the branch is open on one working day. */
    private function openMinutes(array $branch): int
    {
        $open  = strtotime('1970-01-01 ' . (string)$branch['opening_time']);
        $close = strtotime('1970-01-01 ' . (string)$branch['closing_time']);
        if ($open === false || $close === false || $close <= $open) {
            return 0;
        }
        return (int)round(($close - $open) / 60);
    }

    /**
     * Booked minutes ÷ available minutes, as a percentage. Available minutes =
     * active staff × open minutes × the branch's working days inside the window.
     */
    private function occupancy(array $branch, string $from, string $to, int $days): float
    {
        $staff = (int)$branch['active_staff'];
        $open  = $this->openMinutes($branch);
        if ($staff === 0 || $open === 0) {
            return 0.0;
        }

        // branches.working_days is a comma list of 0..6 where 0 = شنبه.
        $working = array_values(array_filter(
            array_map('intval', explode(',', (string)$branch['working_days'])),
            static fn ($d) => $d >= 0 && $d <= 6
        ));
        if ($working === []) {
            $working = [0, 1, 2, 3, 4, 5, 6];
        }

        $openDays = 0;
        $cursor   = strtotime($from);
        $end      = strtotime($to);
        while ($cursor !== false && $cursor <= $end) {
            // PHP 'w': 0=Sunday .. 6=Saturday. Saturday (6) is Persian day 0.
            $persianDay = ((int)date('w', $cursor) + 1) % 7;
            if (in_array($persianDay, $working, true)) {
                $openDays++;
            }
            $cursor = strtotime('+1 day', $cursor);
        }
        if ($openDays === 0) {
            return 0.0;
        }

        $available = $staff * $open * $openDays;
        return $available > 0
            ? round(min(100.0, (float)$branch['booked_minutes'] / $available * 100), 1)
            : 0.0;
    }
}
