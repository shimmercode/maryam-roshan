<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * پورسانت — period view on top of the existing CommissionService.
 *
 * CommissionService owns the *calculation* (rule resolution, tiers) and the
 * per-staff period report; that file is not ours to extend, so everything the
 * /admin/commission screen needs on top of it lives here and delegates back
 * into it (periodReport / summary / listFor / markPaid).
 */
final class CommissionPeriodService
{
    private Database $db;
    private CommissionService $commissions;

    public function __construct(?Database $db = null)
    {
        $this->db          = $db ?? Database::instance();
        $this->commissions = new CommissionService($this->db);
    }

    /** Periods (YYYY-MM) that actually have commission rows, newest first. */
    public function periods(int $limit = 24): array
    {
        $rows = $this->db->select(
            "SELECT period FROM commissions
              WHERE period IS NOT NULL AND period <> ''
              GROUP BY period ORDER BY period DESC LIMIT " . (int)$limit
        );
        return array_map(static fn (array $r): string => (string)$r['period'], $rows);
    }

    /**
     * Per-staff rows for the period. Delegates to CommissionService for the
     * staff/commission aggregate, then adds the status split this screen shows
     * (pending vs approved vs paid) in one extra grouped query.
     */
    public function staffRows(string $period, ?int $branchId): array
    {
        $rows = $this->commissions->periodReport($period, $branchId);

        $splits = [];
        foreach ($this->db->select(
            "SELECT staff_id,
                    COALESCE(SUM(CASE WHEN status = 'PENDING'   THEN amount ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status = 'APPROVED'  THEN amount ELSE 0 END), 0) AS approved,
                    COALESCE(SUM(CASE WHEN status = 'PAID'      THEN amount ELSE 0 END), 0) AS paid,
                    COALESCE(SUM(CASE WHEN status = 'CANCELLED' THEN amount ELSE 0 END), 0) AS cancelled,
                    COALESCE(SUM(CASE WHEN status <> 'CANCELLED' THEN 1 ELSE 0 END), 0) AS open_items
               FROM commissions WHERE period = :p GROUP BY staff_id",
            ['p' => $period]
        ) as $s) {
            $splits[(int)$s['staff_id']] = $s;
        }

        $out = [];
        foreach ($rows as $row) {
            $id    = (int)$row['id'];
            $split = $splits[$id] ?? ['pending' => 0, 'approved' => 0, 'paid' => 0, 'cancelled' => 0, 'open_items' => 0];

            $row['pending']   = (float)$split['pending'];
            $row['approved']  = (float)$split['approved'];
            $row['paid']      = (float)$split['paid'];
            $row['cancelled'] = (float)$split['cancelled'];
            $row['unsettled'] = (float)$split['pending'] + (float)$split['approved'];
            $row['settled']   = (int)$row['items'] > 0 && $row['unsettled'] <= 0.009;
            $row['rate']      = (float)$row['sales'] > 0
                ? round((float)$row['commission'] / (float)$row['sales'] * 100, 2)
                : 0.0;
            $out[] = $row;
        }
        return $out;
    }

    /** Grand totals of the period (all staff, cancelled rows excluded). */
    public function totals(string $period, ?int $branchId): array
    {
        $sql = "SELECT COUNT(c.id) AS items,
                       COUNT(DISTINCT c.staff_id) AS staff_count,
                       COALESCE(SUM(c.base_amount), 0) AS sales,
                       COALESCE(SUM(c.amount), 0) AS commission,
                       COALESCE(SUM(CASE WHEN c.status = 'PAID' THEN c.amount ELSE 0 END), 0) AS paid,
                       COALESCE(SUM(CASE WHEN c.status IN ('PENDING','APPROVED') THEN c.amount ELSE 0 END), 0) AS unsettled
                  FROM commissions c
                  JOIN staff s ON s.id = c.staff_id
                 WHERE c.period = :p AND c.status <> 'CANCELLED'";
        $params = ['p' => $period];
        if ($branchId !== null) {
            $sql .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }
        return $this->db->selectOne($sql, $params)
            ?? ['items' => 0, 'staff_count' => 0, 'sales' => 0, 'commission' => 0, 'paid' => 0, 'unsettled' => 0];
    }

    /** Line items of one staff member in one period — reuses CommissionService. */
    public function lines(int $staffId, string $period, int $limit = 200): array
    {
        return $this->commissions->listFor($staffId, $period, $limit);
    }

    public function staffSummary(int $staffId, string $period): array
    {
        return $this->commissions->summary($staffId, $period);
    }

    public function staff(int $staffId): ?array
    {
        return $this->db->selectOne(
            "SELECT s.id, s.code, s.first_name, s.last_name, s.job_title, s.commission_type,
                    s.commission_percent, s.status, b.name AS branch_name
               FROM staff s LEFT JOIN branches b ON b.id = s.branch_id
              WHERE s.id = :s AND s.deleted_at IS NULL",
            ['s' => $staffId]
        );
    }

    /**
     * Settle one staff member's period: every non-cancelled, not-yet-paid row
     * is handed to CommissionService::markPaid(), which stamps status + paid_at
     * and writes the audit entry.
     *
     * @return int number of rows settled
     */
    public function settle(int $staffId, string $period): int
    {
        $ids = array_map(
            static fn (array $r): int => (int)$r['id'],
            $this->db->select(
                "SELECT id FROM commissions
                  WHERE staff_id = :s AND period = :p AND status IN ('PENDING','APPROVED')",
                ['s' => $staffId, 'p' => $period]
            )
        );
        return $ids === [] ? 0 : $this->commissions->markPaid($ids);
    }

    /** Rules currently in force — shown so the numbers are explainable. */
    public function activeRules(): array
    {
        return $this->db->select(
            "SELECT id, name, scope, scope_id, calc_type, value, priority, valid_from, valid_to
               FROM commission_rules
              WHERE status = 'ACTIVE'
              ORDER BY priority ASC, id DESC LIMIT 20"
        );
    }
}
