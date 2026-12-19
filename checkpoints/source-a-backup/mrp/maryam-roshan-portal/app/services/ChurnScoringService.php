<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Format;

/**
 * مدیریت ریزش — churn / health scoring.
 *
 * Nothing here is read from a pre-filled column: the risk of every customer is
 * recomputed from their own real behaviour
 *
 *   appointments (COMPLETED / NO_SHOW)  →  recency, frequency, own typical gap
 *   invoices     (non-cancelled)        →  monetary trend
 *
 * and only then written back, exactly the way LiveBoardService persists the
 * resource-state transitions it derives: the screens read the persisted
 * snapshot, so what the salon owner sees is reproducible and can be compared
 * with yesterday's run.
 *
 * Persisted to:
 *   customer_health_scores  (score + r/f/m sub-scores, one row per run per customer)
 *   churn_predictions       (risk score, level, days since visit, Persian reasons)
 *   rfm_segments            (one row per customer, UNIQUE(customer_id) → upsert)
 *   customers.health_score / customers.churn_risk  (the denormalised copies the
 *                                                   rest of the app already reads)
 *
 * A run keeps at most one snapshot per customer per calendar day: re-running on
 * the same day replaces that day's rows instead of piling up history.
 */
final class ChurnScoringService
{
    public const LEVEL_LOW      = 'LOW';
    public const LEVEL_MEDIUM   = 'MEDIUM';
    public const LEVEL_HIGH     = 'HIGH';
    public const LEVEL_CRITICAL = 'CRITICAL';

    public const LEVELS = [
        self::LEVEL_LOW      => 'سالم',
        self::LEVEL_MEDIUM   => 'در معرض خطر',
        self::LEVEL_HIGH     => 'پرخطر',
        self::LEVEL_CRITICAL => 'بحرانی',
    ];

    /** Minimum gap (days) we are willing to treat as a customer's own rhythm. */
    private const MIN_GAP_DAYS = 14;

    /** Fallback rhythm for a customer with fewer than two visits. */
    private const DEFAULT_GAP_DAYS = 45;

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /** How stale a stored snapshot may be before index() recomputes it. */
    public static function refreshMinutes(): int
    {
        return max(5, (int)SettingsService::get('crm_churn_refresh_minutes', 360));
    }

    /* ================================================================== */
    /* Compute + persist                                                   */
    /* ================================================================== */

    /**
     * Recompute every customer and persist the result.
     *
     * @return array{customers:int, at_risk:int, critical:int, computed_at:string}
     */
    public function recompute(?int $branchId = null): array
    {
        $now     = time();
        $stamp   = date('Y-m-d H:i:s', $now);
        $today   = date('Y-m-d', $now);
        $metrics = $this->metrics($branchId, $today);

        $atRisk   = 0;
        $critical = 0;

        foreach ($metrics as $row) {
            $signal = self::score($row, $today);

            $this->persist((int)$row['id'], $signal, $stamp, $today);

            if ($signal['level'] === self::LEVEL_CRITICAL) {
                $critical++;
            } elseif ($signal['level'] !== self::LEVEL_LOW) {
                $atRisk++;
            }
        }

        return [
            'customers'   => count($metrics),
            'at_risk'     => $atRisk,
            'critical'    => $critical,
            'computed_at' => $stamp,
        ];
    }

    /** Timestamp of the newest stored prediction, or null when never run. */
    public function lastComputedAt(): ?string
    {
        $v = $this->db->scalar('SELECT MAX(computed_at) FROM churn_predictions');
        return $v === null ? null : (string)$v;
    }

    /** Recompute only when the stored snapshot is missing or stale. */
    public function refreshIfStale(?int $branchId = null): ?array
    {
        $last = $this->lastComputedAt();
        if ($last !== null && strtotime($last) > time() - self::refreshMinutes() * 60) {
            return null;
        }
        return $this->recompute($branchId);
    }

    /* ================================================================== */
    /* The model                                                           */
    /* ================================================================== */

    /**
     * Turn one customer's raw behaviour into a 0-100 risk score plus the plain
     * Persian reasons behind it. Pure function — no I/O, so it is trivially
     * checkable against the numbers shown on screen.
     *
     * @param array<string,mixed> $m one row of metrics()
     */
    public static function score(array $m, string $today): array
    {
        $visits      = (int)$m['visits_total'];
        $lastVisit   = $m['last_visit'] !== null ? (string)$m['last_visit'] : null;
        $firstVisit  = $m['first_visit'] !== null ? (string)$m['first_visit'] : null;
        $recent      = (int)$m['visits_recent'];
        $previous    = (int)$m['visits_prev'];
        $noShows     = (int)$m['no_shows'];
        $upcoming    = (int)$m['upcoming'];
        $spendNow    = (float)$m['spend_recent'];
        $spendBefore = (float)$m['spend_prev'];

        $todayTs = strtotime($today . ' 00:00:00');
        $days    = $lastVisit !== null
            ? max(0, (int)floor(($todayTs - strtotime($lastVisit)) / 86400))
            : null;

        // The customer's own rhythm: average gap between their own visits.
        $gap = self::DEFAULT_GAP_DAYS;
        if ($visits >= 2 && $firstVisit !== null && $lastVisit !== null) {
            $span = max(1, (int)floor((strtotime($lastVisit) - strtotime($firstVisit)) / 86400));
            $gap  = max(self::MIN_GAP_DAYS, (int)round($span / ($visits - 1)));
        }

        $reasons = [];
        $risk    = 0.0;

        /* 1) Recency against that customer's own gap — the dominant signal. */
        if ($days === null) {
            $risk += 40.0;
            $reasons[] = 'تا امروز هیچ نوبت انجام‌شده‌ای ندارد';
            $ratio = 0.0;
        } else {
            $ratio = $days / $gap;
            if ($ratio > 1.0) {
                $risk += min(55.0, ($ratio - 1.0) * 27.5);
                $reasons[] = $days . ' روز از آخرین مراجعه گذشته؛ فاصله معمول خودش ' . $gap . ' روز است';
            } else {
                $reasons[] = 'در بازه معمول خودش مراجعه کرده است (' . $days . ' از ' . $gap . ' روز)';
            }
        }

        /* 2) Frequency trend: last 90 days versus the 90 before it. */
        if ($previous > 0 && $recent < $previous) {
            $drop  = ($previous - $recent) / $previous;
            $risk += min(25.0, $drop * 25.0);
            $reasons[] = 'تعداد مراجعه‌ها از ' . $previous . ' به ' . $recent . ' نوبت در سه ماه کاهش یافته';
        } elseif ($previous > 0 && $recent > $previous) {
            $risk = max(0.0, $risk - 5.0);
            $reasons[] = 'روند مراجعه صعودی است (' . $previous . ' ← ' . $recent . ' نوبت)';
        }

        /* 3) Spend trend over the last two half-years. */
        if ($spendBefore > 0.0 && $spendNow < $spendBefore) {
            $drop  = ($spendBefore - $spendNow) / $spendBefore;
            $risk += min(12.0, $drop * 12.0);
            $reasons[] = 'مبلغ خرید ' . (int)round($drop * 100) . '٪ نسبت به دوره قبل کم شده';
        }

        /* 4) Behavioural penalties and one real mitigation. */
        if ($noShows > 0) {
            $risk += min(8.0, $noShows * 4.0);
            $reasons[] = $noShows . ' مورد عدم حضور در شش ماه اخیر';
        }
        if ($visits === 1) {
            $risk += 8.0;
            $reasons[] = 'فقط یک‌بار مراجعه کرده و تکرار نشده است';
        }
        if ($upcoming > 0) {
            $risk = max(0.0, $risk - 30.0);
            $reasons[] = 'نوبت آینده رزرو شده دارد';
        }

        $risk  = round(max(0.0, min(100.0, $risk)), 2);
        $level = match (true) {
            $risk >= 70.0 => self::LEVEL_CRITICAL,
            $risk >= 45.0 => self::LEVEL_HIGH,
            $risk >= 22.0 => self::LEVEL_MEDIUM,
            default       => self::LEVEL_LOW,
        };

        /* Sub-scores (0-100, higher = healthier) for customer_health_scores. */
        $recencyScore   = (int)round(max(0.0, min(100.0, 100.0 - $ratio * 33.3)));
        $frequencyScore = (int)round(max(0.0, min(100.0, $recent * 25.0)));
        $monetaryScore  = $spendBefore + $spendNow > 0.0
            ? (int)round(max(0.0, min(100.0, $spendNow / max(1.0, ($spendBefore + $spendNow) / 2) * 50.0)))
            : 0;

        return [
            'risk'             => $risk,
            'level'            => $level,
            'days_since_visit' => $days,
            'gap_days'         => $gap,
            'reasons'          => $reasons,
            'reason_text'      => mb_substr(Format::digits(implode(' · ', $reasons)), 0, 255),
            'health'           => (int)round(100.0 - $risk),
            'recency_score'    => $recencyScore,
            'frequency_score'  => $frequencyScore,
            'monetary_score'   => $monetaryScore,
            'visits_total'     => $visits,
            'visits_recent'    => $recent,
            'visits_prev'      => $previous,
            'spend_total'      => (float)$m['spend_total'],
            'upcoming'         => $upcoming,
        ];
    }

    /* ================================================================== */
    /* SQL                                                                 */
    /* ================================================================== */

    /**
     * Raw per-customer behaviour. Every window gets its own named parameter —
     * PDO runs with ATTR_EMULATE_PREPARES = false, so a name may not repeat.
     */
    private function metrics(?int $branchId, string $today): array
    {
        $where  = 'c.deleted_at IS NULL';
        $params = [
            'w1'  => date('Y-m-d', strtotime($today . ' -90 days')),
            'w2'  => date('Y-m-d', strtotime($today . ' -180 days')),
            'w3'  => date('Y-m-d', strtotime($today . ' -90 days')),
            'w4'  => date('Y-m-d', strtotime($today . ' -180 days')),
            'ss1' => date('Y-m-d', strtotime($today . ' -180 days')),
            'ss2' => date('Y-m-d', strtotime($today . ' -360 days')),
            'ss3' => date('Y-m-d', strtotime($today . ' -180 days')),
            'td'  => $today,
        ];
        if ($branchId !== null) {
            $where .= ' AND c.preferred_branch_id = :b';
            $params['b'] = $branchId;
        }

        return $this->db->select(
            "SELECT c.id, c.code, c.first_name, c.last_name, c.mobile, c.status,
                    c.preferred_branch_id, c.marketing_opt_in,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'COMPLETED') AS visits_total,
                    (SELECT MAX(a.appointment_date) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'COMPLETED') AS last_visit,
                    (SELECT MIN(a.appointment_date) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'COMPLETED') AS first_visit,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'COMPLETED'
                        AND a.appointment_date >= :w1) AS visits_recent,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'COMPLETED'
                        AND a.appointment_date >= :w2 AND a.appointment_date < :w3) AS visits_prev,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.status = 'NO_SHOW'
                        AND a.appointment_date >= :w4) AS no_shows,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.appointment_date >= :td
                        AND a.status IN ('PENDING','CONFIRMED','CHECKED_IN')) AS upcoming,
                    (SELECT COALESCE(SUM(i.total), 0) FROM invoices i
                      WHERE i.customer_id = c.id AND i.status <> 'CANCELLED'
                        AND i.issue_date >= :ss1) AS spend_recent,
                    (SELECT COALESCE(SUM(i.total), 0) FROM invoices i
                      WHERE i.customer_id = c.id AND i.status <> 'CANCELLED'
                        AND i.issue_date >= :ss2 AND i.issue_date < :ss3) AS spend_prev,
                    (SELECT COALESCE(SUM(i.total), 0) FROM invoices i
                      WHERE i.customer_id = c.id AND i.status <> 'CANCELLED') AS spend_total
               FROM customers c
              WHERE {$where}
              ORDER BY c.id",
            $params
        );
    }

    /** One customer's snapshot — at most one row per calendar day per table. */
    private function persist(int $customerId, array $s, string $stamp, string $today): void
    {
        $this->db->transaction(function () use ($customerId, $s, $stamp, $today): void {
            $this->db->execute(
                'DELETE FROM customer_health_scores WHERE customer_id = :c AND DATE(computed_at) = :d',
                ['c' => $customerId, 'd' => $today]
            );
            $this->db->insert('customer_health_scores', [
                'customer_id'     => $customerId,
                'score'           => max(0, min(100, $s['health'])),
                'recency_score'   => max(0, min(100, $s['recency_score'])),
                'frequency_score' => max(0, min(100, $s['frequency_score'])),
                'monetary_score'  => max(0, min(100, $s['monetary_score'])),
                'computed_at'     => $stamp,
            ]);

            $this->db->execute(
                'DELETE FROM churn_predictions WHERE customer_id = :c AND DATE(computed_at) = :d',
                ['c' => $customerId, 'd' => $today]
            );
            $this->db->insert('churn_predictions', [
                'customer_id'      => $customerId,
                'risk_score'       => $s['risk'],
                'risk_level'       => $s['level'],
                'days_since_visit' => $s['days_since_visit'],
                'reasons'          => $s['reason_text'],
                'computed_at'      => $stamp,
            ]);

            // rfm_segments has UNIQUE(customer_id) → upsert, never a duplicate.
            $this->db->execute(
                'INSERT INTO rfm_segments
                    (customer_id, recency, frequency, monetary, r_score, f_score, m_score, segment, computed_at)
                 VALUES (:c, :r, :f, :m, :rs, :fs, :ms, :seg, :at)
                 ON DUPLICATE KEY UPDATE
                    recency = VALUES(recency), frequency = VALUES(frequency), monetary = VALUES(monetary),
                    r_score = VALUES(r_score), f_score = VALUES(f_score), m_score = VALUES(m_score),
                    segment = VALUES(segment), computed_at = VALUES(computed_at)',
                [
                    'c'   => $customerId,
                    'r'   => (int)($s['days_since_visit'] ?? 9999),
                    'f'   => $s['visits_total'],
                    'm'   => number_format($s['spend_total'], 2, '.', ''),
                    'rs'  => self::bucket($s['recency_score']),
                    'fs'  => self::bucket($s['frequency_score']),
                    'ms'  => self::bucket($s['monetary_score']),
                    'seg' => self::segmentName($s),
                    'at'  => $stamp,
                ]
            );

            // The denormalised copies the customer screens already read.
            $this->db->execute(
                'UPDATE customers SET health_score = :h, churn_risk = :r WHERE id = :c',
                ['h' => max(0, min(100, $s['health'])), 'r' => $s['risk'], 'c' => $customerId]
            );
        });
    }

    /** 0-100 sub-score → the 1-5 bucket rfm_segments stores. */
    private static function bucket(int $score): int
    {
        return max(1, min(5, (int)ceil($score / 20) ?: 1));
    }

    private static function segmentName(array $s): string
    {
        if ($s['visits_total'] === 0) {
            return 'NEW';
        }
        if ($s['level'] === self::LEVEL_CRITICAL) {
            return 'LOST';
        }
        if ($s['level'] === self::LEVEL_HIGH) {
            return 'AT_RISK';
        }
        if ($s['visits_total'] >= 6 && $s['level'] === self::LEVEL_LOW) {
            return 'CHAMPION';
        }
        if ($s['level'] === self::LEVEL_MEDIUM) {
            return 'NEEDS_ATTENTION';
        }
        return 'LOYAL';
    }
}
