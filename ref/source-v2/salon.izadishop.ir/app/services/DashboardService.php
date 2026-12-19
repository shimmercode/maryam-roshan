<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Format;
use App\Helpers\Jalali;

/**
 * Data behind the admin dashboard (پیشخوان) — the exact blocks and charts of
 * the client-approved mockup, every number read from the live database.
 *
 * Nothing here invents a figure: when a table is empty the block receives
 * zeros / empty lists and the view shows an honest empty state.
 *
 * Periods: today | week | month | year
 *   today → hourly buckets (08–22) of today
 *   week  → last 7 days, labelled by Persian weekday (mockup default)
 *   month → last 30 days, labelled by Jalali day/month
 *   year  → last 12 Jalali months
 */
final class DashboardService
{
    public const PERIODS = ['today' => 1, 'week' => 7, 'month' => 30, 'year' => 365];

    private const CATEGORY_COLORS = ['#384381', '#4690BF', '#C3D2C3', '#E8D0CF', '#b87d7b', '#8a95a5'];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    public static function normalisePeriod(?string $p): string
    {
        return array_key_exists((string)$p, self::PERIODS) ? (string)$p : 'week';
    }

    /* ================================================================ KPIs */

    /**
     * The six mockup tiles. Each carries its value and the change against
     * the previous equal period (null when there is nothing to compare).
     */
    public function kpis(?int $branchId): array
    {
        $today = date('Y-m-d');
        $prev  = date('Y-m-d', strtotime('-1 day'));
        [$ab, $abp] = $this->branch($branchId, 'a');
        [$ib, $ibp] = $this->branch($branchId, 'i');

        $bookings = fn (string $d): int => (int)$this->db->scalar(
            "SELECT COUNT(*) FROM appointments a WHERE a.appointment_date = :d AND a.status <> 'CANCELLED'{$ab}",
            ['d' => $d] + $abp
        );
        $newCustomers = fn (string $d): int => (int)$this->db->scalar(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND DATE(created_at) = :d',
            ['d' => $d]
        );
        $revenue = fn (string $d): float => (float)$this->db->scalar(
            "SELECT COALESCE(SUM(i.total - i.refunded_amount),0) FROM invoices i
             WHERE i.issue_date = :d AND i.status <> 'CANCELLED'{$ib}",
            ['d' => $d] + $ibp
        );
        $done = fn (string $d): int => (int)$this->db->scalar(
            "SELECT COALESCE(SUM(ai.quantity),0) FROM appointment_items ai
             JOIN appointments a ON a.id = ai.appointment_id
             WHERE a.appointment_date = :d AND a.status = 'COMPLETED'{$ab}",
            ['d' => $d] + $abp
        );

        // Return rate: of the customers seen in the last 90 days, how many
        // have visited more than once (same definition as BI).
        $seen = (int)$this->db->scalar(
            "SELECT COUNT(DISTINCT a.customer_id) FROM appointments a
             WHERE a.status = 'COMPLETED' AND a.appointment_date >= :f{$ab}",
            ['f' => date('Y-m-d', strtotime('-90 days'))] + $abp
        );
        $returning = (int)$this->db->scalar(
            "SELECT COUNT(*) FROM (
                SELECT a.customer_id FROM appointments a
                WHERE a.status = 'COMPLETED' AND a.appointment_date >= :f{$ab}
                GROUP BY a.customer_id HAVING COUNT(*) > 1) t",
            ['f' => date('Y-m-d', strtotime('-90 days'))] + $abp
        );

        $rb  = $branchId ? ' AND r.branch_id = :branch' : '';
        $rbp = $branchId ? ['branch' => $branchId] : [];
        $rating = $this->db->selectOne(
            "SELECT AVG(r.rating) AS avg_rating, COUNT(*) AS n FROM reviews r
             WHERE r.status <> 'REJECTED' AND r.created_at >= :f{$rb}",
            ['f' => date('Y-m-d', strtotime('-90 days'))] + $rbp
        ) ?? ['avg_rating' => null, 'n' => 0];

        $bT = $bookings($today);   $bY = $bookings($prev);
        $nT = $newCustomers($today); $nY = $newCustomers($prev);
        $rT = $revenue($today);    $rY = $revenue($prev);
        $dT = $done($today);       $dY = $done($prev);

        return [
            'bookings'      => ['value' => $bT, 'change' => $this->change($bT, $bY)],
            'new_customers' => ['value' => $nT, 'change' => $this->change($nT, $nY)],
            'revenue'       => ['value' => $rT, 'change' => $this->change($rT, $rY)],
            'services_done' => ['value' => $dT, 'change' => $this->change($dT, $dY)],
            'return_rate'   => ['value' => $seen > 0 ? round($returning / $seen * 100) : null, 'base' => $seen],
            'satisfaction'  => [
                'value' => $rating['avg_rating'] !== null ? round((float)$rating['avg_rating'], 1) : null,
                'count' => (int)$rating['n'],
            ],
        ];
    }

    /* ============================================================== charts */

    /** Every dataset of the five mockup charts, for one period. */
    public function charts(string $period, ?int $branchId): array
    {
        $period = self::normalisePeriod($period);
        return [
            'period'   => $period,
            'revenue'  => $this->revenueTrend($period, $branchId),
            'services' => $this->categoryShare($period, $branchId),
            'week'     => $this->weekBookings($branchId),
            'staff'    => $this->staffSales($period, $branchId),
            'branches' => $branchId === null ? $this->branchSales($period) : [],
        ];
    }

    /** ch1 — روند درآمد */
    public function revenueTrend(string $period, ?int $branchId): array
    {
        [$ib, $ibp] = $this->branch($branchId, 'i');

        if ($period === 'today') {
            $rows = $this->db->select(
                "SELECT HOUR(i.created_at) AS h, SUM(i.total - i.refunded_amount) AS v FROM invoices i
                 WHERE i.issue_date = :d AND i.status <> 'CANCELLED'{$ib} GROUP BY HOUR(i.created_at)",
                ['d' => date('Y-m-d')] + $ibp
            );
            $by = array_column($rows, 'v', 'h');
            $labels = $values = [];
            for ($h = 8; $h <= 22; $h++) {
                $labels[] = Format::digits(sprintf('%02d:00', $h));
                $values[] = (float)($by[$h] ?? 0);
            }
            return ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
        }

        $days = self::PERIODS[$period];
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->db->select(
            "SELECT i.issue_date AS d, SUM(i.total - i.refunded_amount) AS v FROM invoices i
             WHERE i.issue_date >= :f AND i.status <> 'CANCELLED'{$ib} GROUP BY i.issue_date",
            ['f' => $from] + $ibp
        );
        $by = [];
        foreach ($rows as $r) {
            $by[(string)$r['d']] = (float)$r['v'];
        }

        if ($period === 'year') {
            $buckets = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $d   = date('Y-m-d', strtotime("-{$i} days"));
                $key = Jalali::format($d, 'Y/m');
                $buckets[$key] ??= ['label' => Jalali::format($d, 'F'), 'v' => 0.0];
                $buckets[$key]['v'] += $by[$d] ?? 0;
            }
            $buckets = array_slice($buckets, -12, 12, true); // exactly 12 Jalali months
            $values = array_map(static fn ($b) => $b['v'], array_values($buckets));
            return [
                'labels' => array_map(static fn ($b) => $b['label'], array_values($buckets)),
                'values' => $values,
                'total'  => array_sum($values),
            ];
        }

        $labels = $values = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = $period === 'week' ? Jalali::format($d, 'l') : Format::digits(Jalali::format($d, 'j F'));
            $values[] = $by[$d] ?? 0.0;
        }
        return ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
    }

    /** ch2 — توزیع خدمات (booked services per category, top 5 + سایر) */
    public function categoryShare(string $period, ?int $branchId): array
    {
        [$ab, $abp] = $this->branch($branchId, 'a');
        $rows = $this->db->select(
            "SELECT sc.name AS name, SUM(ai.quantity) AS n
             FROM appointment_items ai
             JOIN appointments a ON a.id = ai.appointment_id
             JOIN services sv ON sv.id = ai.service_id
             JOIN service_categories sc ON sc.id = sv.category_id
             WHERE a.status <> 'CANCELLED' AND a.appointment_date >= :f AND a.appointment_date <= :t{$ab}
             GROUP BY sc.id, sc.name ORDER BY n DESC",
            ['f' => $this->periodStart($period), 't' => date('Y-m-d')] + $abp
        );
        $top   = array_slice($rows, 0, 5);
        $other = array_sum(array_map(static fn ($r) => (int)$r['n'], array_slice($rows, 5)));
        $labels = array_map(static fn ($r) => (string)$r['name'], $top);
        $values = array_map(static fn ($r) => (int)$r['n'], $top);
        if ($other > 0) {
            $labels[] = 'سایر';
            $values[] = $other;
        }
        return [
            'labels' => $labels,
            'values' => $values,
            'colors' => array_slice(self::CATEGORY_COLORS, 0, max(1, count($values))),
        ];
    }

    /** ch3 — رزرو هفته: bookings of the current Persian week (شنبه → جمعه). */
    public function weekBookings(?int $branchId): array
    {
        [$ab, $abp] = $this->branch($branchId, 'a');
        // PHP: 0=Sunday … 6=Saturday. Persian week starts on Saturday.
        $offset   = ((int)date('w') + 1) % 7;
        $saturday = date('Y-m-d', strtotime("-{$offset} days"));
        $friday   = date('Y-m-d', strtotime($saturday . ' +6 days'));

        $rows = $this->db->select(
            "SELECT a.appointment_date AS d, COUNT(*) AS n FROM appointments a
             WHERE a.appointment_date BETWEEN :f AND :t AND a.status <> 'CANCELLED'{$ab}
             GROUP BY a.appointment_date",
            ['f' => $saturday, 't' => $friday] + $abp
        );
        $by = array_column($rows, 'n', 'd');
        $names  = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
        $values = [];
        for ($i = 0; $i < 7; $i++) {
            $values[] = (int)($by[date('Y-m-d', strtotime($saturday . " +{$i} days"))] ?? 0);
        }
        return ['labels' => $names, 'values' => $values, 'today_index' => $offset];
    }

    /** ch4 — عملکرد پرسنل (sales per staff, top 5) */
    public function staffSales(string $period, ?int $branchId): array
    {
        [$ib, $ibp] = $this->branch($branchId, 'i');
        $rows = $this->db->select(
            "SELECT s.id, s.first_name, s.last_name, s.color,
                    COALESCE(SUM(ii.total),0) AS revenue, COUNT(ii.id) AS services
             FROM staff s
             JOIN invoice_items ii ON ii.staff_id = s.id
             JOIN invoices i ON i.id = ii.invoice_id
             WHERE s.deleted_at IS NULL AND i.status <> 'CANCELLED'
               AND i.issue_date >= :f{$ib}
             GROUP BY s.id, s.first_name, s.last_name, s.color
             ORDER BY revenue DESC LIMIT 5",
            ['f' => $this->periodStart($period)] + $ibp
        );
        return [
            'labels'   => array_map(static fn ($r) => (string)$r['first_name'], $rows),
            'values'   => array_map(static fn ($r) => (float)$r['revenue'], $rows),
            'services' => array_map(static fn ($r) => (int)$r['services'], $rows),
            'colors'   => array_slice(self::CATEGORY_COLORS, 0, max(1, count($rows))),
        ];
    }

    /** ch5 — مقایسه شعب */
    public function branchSales(string $period): array
    {
        $rows = $this->db->select(
            "SELECT b.id, b.name, COALESCE(SUM(i.total - i.refunded_amount),0) AS revenue
             FROM branches b
             LEFT JOIN invoices i ON i.branch_id = b.id AND i.status <> 'CANCELLED' AND i.issue_date >= :f
             WHERE b.deleted_at IS NULL
             GROUP BY b.id, b.name ORDER BY revenue DESC",
            ['f' => $this->periodStart($period)]
        );
        return [
            'labels' => array_map(static fn ($r) => trim(str_replace('شعبه', '', (string)$r['name'])) ?: (string)$r['name'], $rows),
            'values' => array_map(static fn ($r) => (float)$r['revenue'], $rows),
        ];
    }

    /* ============================================================== lists */

    /** فعالیت‌ها — the latest real events across the salon, newest first. */
    public function activities(?int $branchId, int $limit = 6): array
    {
        [$ab, $abp] = $this->branch($branchId, 'a');
        [$pb, $pbp] = $this->branch($branchId, 'p');
        $since = date('Y-m-d H:i:s', strtotime('-14 days'));
        $events = [];

        foreach ($this->db->select(
            "SELECT a.id, a.created_at AS at, a.cancelled_at, a.status, c.first_name, c.last_name
             FROM appointments a JOIN customers c ON c.id = a.customer_id
             WHERE (a.created_at >= :s1 OR a.cancelled_at >= :s2){$ab}
             ORDER BY GREATEST(a.created_at, COALESCE(a.cancelled_at, a.created_at)) DESC LIMIT 8",
            ['s1' => $since, 's2' => $since] + $abp
        ) as $r) {
            $name = trim($r['first_name'] . ' ' . $r['last_name']);
            if ($r['status'] === 'CANCELLED' && $r['cancelled_at']) {
                $events[] = ['t' => 'danger', 'ic' => 'bi-x-circle', 'title' => 'لغو نوبت — ' . $name,
                             'at' => $r['cancelled_at'], 'link' => '/admin/appointments/' . $r['id']];
            }
            $events[] = ['t' => 'info', 'ic' => 'bi-calendar-check', 'title' => 'رزرو — ' . $name,
                         'at' => $r['at'], 'link' => '/admin/appointments/' . $r['id']];
        }

        foreach ($this->db->select(
            "SELECT p.id, p.paid_at AS at, p.type, p.amount, i.invoice_number
             FROM payments p LEFT JOIN invoices i ON i.id = p.invoice_id
             WHERE p.status = 'SUCCESS' AND p.paid_at >= :s{$pb}
             ORDER BY p.paid_at DESC LIMIT 6",
            ['s' => $since] + $pbp
        ) as $r) {
            $refund   = $r['type'] === 'REFUND';
            $events[] = [
                't'     => $refund ? 'warning' : 'success',
                'ic'    => $refund ? 'bi-arrow-counterclockwise' : 'bi-cash',
                'title' => ($refund ? 'بازپرداخت ' : 'پرداخت ') . ($r['invoice_number'] ?: '') . ' · ' . money($r['amount']),
                'at'    => $r['at'],
                'link'  => '/admin/payments',
            ];
        }

        foreach ($this->db->select(
            'SELECT id, first_name, last_name, created_at AS at FROM customers
             WHERE deleted_at IS NULL AND created_at >= :s ORDER BY created_at DESC LIMIT 5',
            ['s' => $since]
        ) as $r) {
            $events[] = ['t' => 'info', 'ic' => 'bi-person-plus', 'title' => 'مشتری جدید — ' . trim($r['first_name'] . ' ' . $r['last_name']),
                         'at' => $r['at'], 'link' => '/admin/customers/' . $r['id']];
        }

        foreach ($this->db->select(
            'SELECT id, rating, created_at AS at FROM reviews WHERE created_at >= :s ORDER BY created_at DESC LIMIT 4',
            ['s' => $since]
        ) as $r) {
            $events[] = ['t' => 'warning', 'ic' => 'bi-star', 'title' => 'نظر جدید — ' . fa((int)$r['rating']) . ' از ۵',
                         'at' => $r['at'], 'link' => '/admin/reputation'];
        }

        usort($events, static fn ($x, $y) => strcmp((string)$y['at'], (string)$x['at']));
        $events = array_slice($events, 0, $limit);
        foreach ($events as &$e) {
            $e['ago'] = Format::digits(Jalali::ago($e['at']));
        }
        return $events;
    }

    /** خدمات محبوب — most-booked services in the period. */
    public function popularServices(string $period, ?int $branchId, int $limit = 5): array
    {
        [$ab, $abp] = $this->branch($branchId, 'a');
        $rows = $this->db->select(
            "SELECT sv.id, sv.name, SUM(ai.quantity) AS n
             FROM appointment_items ai
             JOIN appointments a ON a.id = ai.appointment_id
             JOIN services sv ON sv.id = ai.service_id
             WHERE a.status <> 'CANCELLED' AND a.appointment_date >= :f AND a.appointment_date <= :t{$ab}
             GROUP BY sv.id, sv.name ORDER BY n DESC LIMIT {$limit}",
            ['f' => $this->periodStart($period === 'today' ? 'month' : $period), 't' => date('Y-m-d')] + $abp
        );
        $max = $rows === [] ? 1 : max(1, (int)$rows[0]['n']);
        return array_map(static fn ($r) => [
            'id' => (int)$r['id'], 'name' => (string)$r['name'], 'count' => (int)$r['n'],
            'pct' => (int)round((int)$r['n'] / $max * 100),
        ], $rows);
    }

    /** مشتریان جدید */
    public function newCustomers(int $limit = 5): array
    {
        return array_map(static function ($r) {
            $r['ago'] = Format::digits(Jalali::ago($r['created_at']));
            return $r;
        }, $this->db->select(
            "SELECT c.id, c.first_name, c.last_name, c.created_at, c.visits_count, lt.name AS tier_name, lt.slug AS tier_slug
             FROM customers c LEFT JOIN loyalty_tiers lt ON lt.id = c.loyalty_tier_id
             WHERE c.deleted_at IS NULL ORDER BY c.created_at DESC, c.id DESC LIMIT {$limit}"
        ));
    }

    /** اعلان‌ها — the signed-in user's latest notifications. */
    public function notifications(?int $userId, int $limit = 4): array
    {
        if (!$userId) {
            return [];
        }
        return array_map(static function ($r) {
            $type = strtolower((string)$r['type']);
            $r['tone'] = match (true) {
                str_contains($type, 'danger'), str_contains($type, 'error') => 'danger',
                str_contains($type, 'warn')    => 'warning',
                str_contains($type, 'success') => 'success',
                default                        => 'info',
            };
            $r['ago'] = Format::digits(Jalali::ago($r['created_at']));
            return $r;
        }, $this->db->select(
            "SELECT n.id, n.title, n.type, n.icon, n.link, un.status, n.created_at
             FROM user_notifications un JOIN notifications n ON n.id = un.notification_id
             WHERE un.user_id = :u AND un.status <> 'ARCHIVED'
             ORDER BY n.created_at DESC LIMIT {$limit}",
            ['u' => $userId]
        ));
    }

    /* ============================================================ helpers */

    private function periodStart(string $period): string
    {
        $days = self::PERIODS[self::normalisePeriod($period)];
        return date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    }

    private function change(float|int $now, float|int $before): ?float
    {
        if ($before <= 0) {
            return null;
        }
        return round(($now - $before) / $before * 100, 1);
    }

    /** @return array{0:string,1:array} */
    private function branch(?int $branchId, string $alias): array
    {
        return $branchId ? [" AND {$alias}.branch_id = :branch", ['branch' => $branchId]] : ['', []];
    }
}
