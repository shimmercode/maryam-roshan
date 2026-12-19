<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\ChurnScoringService;
use App\Services\CrmSchemaService;
use App\Services\NotificationService;
use App\Validators\Validator;

/**
 * مدیریت ریزش — /admin/churn
 *
 * The at-risk worklist. The page never reads a pre-filled column: it renders
 * the snapshot ChurnScoringService computed from real appointment/invoice
 * behaviour and persisted into customer_health_scores + churn_predictions +
 * rfm_segments, and recomputes it when that snapshot goes stale.
 */
final class ChurnController extends BaseController
{
    /** Filter buckets shown as tabs, mapped onto churn_predictions.risk_level. */
    private const BUCKETS = [
        ''         => 'همه',
        'HEALTHY'  => 'سالم',
        'AT_RISK'  => 'در معرض خطر',
        'CRITICAL' => 'بحرانی',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $service = new ChurnScoringService();
        $service->refreshIfStale($this->scopedBranchId());

        $filters = [
            'bucket'   => $request->str('bucket'),
            'search'   => trim($request->str('search')),
            'branch_id' => $this->scopedBranchId() ?? $request->int('branch_id'),
        ];
        if (!array_key_exists($filters['bucket'], self::BUCKETS)) {
            $filters['bucket'] = '';
        }

        $db      = Database::instance();
        $page    = $request->page();
        $perPage = $request->perPage();

        [$where, $params] = $this->conditions($filters);

        $total = (int)$db->scalar(
            "SELECT COUNT(*)
               FROM churn_predictions p
               JOIN customers c ON c.id = p.customer_id AND c.deleted_at IS NULL
              WHERE p.id = (SELECT MAX(p2.id) FROM churn_predictions p2 WHERE p2.customer_id = c.id)
                AND {$where}",
            $params
        );

        $rows = $db->select(
            "SELECT c.id, c.code, c.first_name, c.last_name, c.mobile, c.visits_count,
                    c.total_spent, c.last_visit_at, c.marketing_opt_in,
                    p.risk_score, p.risk_level, p.days_since_visit, p.reasons, p.computed_at,
                    h.score AS health_score, h.recency_score, h.frequency_score, h.monetary_score,
                    rf.segment, rf.frequency AS rfm_frequency, rf.monetary AS rfm_monetary,
                    b.name AS branch_name,
                    (SELECT COUNT(*) FROM appointments a
                      WHERE a.customer_id = c.id AND a.appointment_date >= :today
                        AND a.status IN ('PENDING','CONFIRMED','CHECKED_IN')) AS upcoming
               FROM churn_predictions p
               JOIN customers c ON c.id = p.customer_id AND c.deleted_at IS NULL
               LEFT JOIN branches b ON b.id = c.preferred_branch_id
               LEFT JOIN rfm_segments rf ON rf.customer_id = c.id
               LEFT JOIN customer_health_scores h
                      ON h.id = (SELECT MAX(h2.id) FROM customer_health_scores h2 WHERE h2.customer_id = c.id)
              WHERE p.id = (SELECT MAX(p3.id) FROM churn_predictions p3 WHERE p3.customer_id = c.id)
                AND {$where}
              ORDER BY p.risk_score DESC, c.id
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params + ['today' => date('Y-m-d')]
        );

        return $this->view('admin/churn/index', [
            'title'       => 'مدیریت ریزش',
            'rows'        => $rows,
            'filters'     => $filters,
            'buckets'     => self::BUCKETS,
            'levels'      => ChurnScoringService::LEVELS,
            'summary'     => $this->summary($filters['branch_id']),
            'branches'    => $this->branches(),
            'canChooseBranch' => $this->scopedBranchId() === null,
            'computedAt'  => $service->lastComputedAt(),
            'page'        => $page,
            'lastPage'    => max(1, (int)ceil($total / $perPage)),
            'total'       => $total,
            'query'       => array_filter([
                'bucket' => $filters['bucket'],
                'search' => $filters['search'],
                'branch_id' => $filters['branch_id'],
            ], static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    /** Force a fresh scoring run. */
    public function recompute(Request $request): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $result = (new ChurnScoringService())->recompute($this->scopedBranchId());
        AuditService::log('churn_recomputed', 'churn_predictions', null, null, $result);

        return $this->back('success', sprintf(
            'امتیاز ریزش %d مشتری بازمحاسبه شد — %d در معرض خطر، %d بحرانی.',
            $result['customers'],
            $result['at_risk'],
            $result['critical']
        ));
    }

    /** One-click follow-up note — writes a real customer_notes row. */
    public function note(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $customer = $this->customer((int)$id);
        $data     = Validator::validate(
            ['note' => $request->str('note')],
            ['note' => 'required|string|max:500'],
            ['note' => 'یادداشت پیگیری']
        );

        $noteId = Database::instance()->insert('customer_notes', [
            'customer_id' => (int)$customer['id'],
            'user_id'     => $this->userId(),
            'note'        => $data['note'],
            'is_pinned'   => 1,
        ]);
        AuditService::log('churn_followup_note', 'customer_notes', $noteId, null, ['customer_id' => (int)$customer['id']]);

        return $this->back('success', 'یادداشت پیگیری برای ' . $customer['first_name'] . ' ' . $customer['last_name'] . ' ثبت شد.');
    }

    /** Queue a win-back message — a real SMS row in communication_logs. */
    public function winback(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $customer = $this->customer((int)$id);
        $data     = Validator::validate(
            ['message' => $request->str('message')],
            ['message' => 'required|string|max:400'],
            ['message' => 'متن پیام بازگشت']
        );

        if ((int)$customer['marketing_opt_in'] !== 1) {
            return $this->back('error', 'این مشتری دریافت پیام تبلیغاتی را نپذیرفته است.');
        }

        $result = NotificationService::sendSms(
            (string)$customer['mobile'],
            $data['message'],
            (int)$customer['id'],
            'churn_winback',
            (int)$customer['id']
        );

        Database::instance()->insert('customer_notes', [
            'customer_id' => (int)$customer['id'],
            'user_id'     => $this->userId(),
            'note'        => 'پیام بازگشت (کمپین ریزش) ارسال شد: ' . mb_substr($data['message'], 0, 300),
            'is_pinned'   => 0,
        ]);
        AuditService::log('churn_winback_sent', 'customers', (int)$customer['id'], null, ['success' => $result['success']]);

        return $result['success']
            ? $this->back('success', 'پیام بازگشت برای ' . $customer['first_name'] . ' ' . $customer['last_name'] . ' ارسال و در گزارش ارتباطات ثبت شد.')
            : $this->back('error', 'ارسال پیام ناموفق بود: ' . (string)$result['error']);
    }

    /* ------------------------------------------------------------------ */

    /** @return array{0:string, 1:array<string,mixed>} */
    private function conditions(array $filters): array
    {
        $where  = '1 = 1';
        $params = [];

        $levels = match ($filters['bucket']) {
            'HEALTHY'  => [ChurnScoringService::LEVEL_LOW],
            'AT_RISK'  => [ChurnScoringService::LEVEL_MEDIUM, ChurnScoringService::LEVEL_HIGH],
            'CRITICAL' => [ChurnScoringService::LEVEL_CRITICAL],
            default    => [],
        };
        if ($levels !== []) {
            $names = [];
            foreach ($levels as $i => $lvl) {
                $names[]              = ':lvl' . $i;
                $params['lvl' . $i]   = $lvl;
            }
            $where .= ' AND p.risk_level IN (' . implode(', ', $names) . ')';
        }
        if ($filters['search'] !== '') {
            $where .= " AND (CONCAT(c.first_name, ' ', c.last_name) LIKE :q1 OR c.mobile LIKE :q2 OR c.code LIKE :q3)";
            $like            = '%' . $filters['search'] . '%';
            $params['q1']    = $like;
            $params['q2']    = $like;
            $params['q3']    = $like;
        }
        if (!empty($filters['branch_id'])) {
            $where .= ' AND c.preferred_branch_id = :br';
            $params['br'] = (int)$filters['branch_id'];
        }

        return [$where, $params];
    }

    /** Level counts over the latest snapshot — the KPI tiles. */
    private function summary(?int $branchId): array
    {
        $where  = '1 = 1';
        $params = [];
        if ($branchId !== null && $branchId > 0) {
            $where .= ' AND c.preferred_branch_id = :br';
            $params['br'] = $branchId;
        }

        $rows = Database::instance()->select(
            "SELECT p.risk_level, COUNT(*) AS n, AVG(p.risk_score) AS avg_risk
               FROM churn_predictions p
               JOIN customers c ON c.id = p.customer_id AND c.deleted_at IS NULL
              WHERE p.id = (SELECT MAX(p2.id) FROM churn_predictions p2 WHERE p2.customer_id = c.id)
                AND {$where}
              GROUP BY p.risk_level",
            $params
        );

        $out = ['LOW' => 0, 'MEDIUM' => 0, 'HIGH' => 0, 'CRITICAL' => 0, 'total' => 0, 'avg_risk' => 0.0];
        $weighted = 0.0;
        foreach ($rows as $r) {
            $n = (int)$r['n'];
            $out[(string)$r['risk_level']] = $n;
            $out['total'] += $n;
            $weighted     += (float)$r['avg_risk'] * $n;
        }
        $out['avg_risk'] = $out['total'] > 0 ? round($weighted / $out['total'], 1) : 0.0;
        return $out;
    }

    private function customer(int $id): array
    {
        $row = Database::instance()->selectOne(
            'SELECT id, first_name, last_name, mobile, marketing_opt_in
               FROM customers WHERE id = :c AND deleted_at IS NULL',
            ['c' => $id]
        );
        if ($row === null) {
            $this->notFound('مشتری موردنظر یافت نشد.');
        }
        return $row;
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
