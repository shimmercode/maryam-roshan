<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\EnterpriseSchemaService;
use App\Services\WorkflowService;
use App\Validators\Validator;

/**
 * گردش کار و تأییدیه‌ها — /admin/workflow
 *
 * The approval engine: a filterable request list, a detail page showing the
 * ordered chain plus the immutable history trail, approve/reject with a
 * comment, and a create form. "سن درخواست" is a real TIMESTAMPDIFF against the
 * moment the request was submitted, not a stored counter.
 */
final class WorkflowController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        $db  = Database::instance();
        $now = date('Y-m-d H:i:s');

        $filters = [
            'status' => strtoupper($request->str('status')),
            'type'   => strtoupper($request->str('type')),
            'mine'   => $request->str('mine') === '1',
            'search' => trim($request->str('search')),
        ];
        if (!array_key_exists($filters['status'], WorkflowService::STATUSES)) {
            $filters['status'] = '';
        }
        if (!array_key_exists($filters['type'], WorkflowService::TYPES)) {
            $filters['type'] = '';
        }

        $where  = '1 = 1';
        $params = ['now1' => $now];
        if ($filters['status'] !== '') {
            $where .= ' AND r.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['type'] !== '') {
            $where .= ' AND r.type = :ty';
            $params['ty'] = $filters['type'];
        }
        if ($filters['mine']) {
            $where .= ' AND r.requester_id = :me';
            $params['me'] = (int)$this->userId();
        }
        if ($filters['search'] !== '') {
            $where .= ' AND (r.title LIKE :q1 OR r.request_number LIKE :q2 OR r.description LIKE :q3)';
            $like = '%' . $filters['search'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            $where .= ' AND (r.branch_id = :br OR r.branch_id IS NULL)';
            $params['br'] = $scoped;
        }

        $page    = $request->page();
        $perPage = $request->perPage();
        $total   = (int)$db->scalar(
            "SELECT COUNT(*) FROM wf_requests r WHERE {$where}",
            array_diff_key($params, ['now1' => null])
        );

        $requests = $db->select(
            "SELECT r.id, r.request_number, r.type, r.title, r.amount, r.status, r.current_step,
                    r.branch_id, r.requester_id, r.submitted_at, r.closed_at, r.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS requester_name,
                    b.name AS branch_name,
                    (SELECT COUNT(*) FROM wf_request_steps s WHERE s.request_id = r.id) AS step_count,
                    (SELECT COUNT(*) FROM wf_request_steps s2
                      WHERE s2.request_id = r.id AND s2.decision = 'APPROVED') AS approved_steps,
                    (SELECT s3.role_slug FROM wf_request_steps s3
                      WHERE s3.request_id = r.id AND s3.decision = 'PENDING'
                      ORDER BY s3.step_order LIMIT 1) AS pending_role,
                    TIMESTAMPDIFF(MINUTE, COALESCE(r.submitted_at, r.created_at), :now1) AS age_minutes
               FROM wf_requests r
               LEFT JOIN users u ON u.id = r.requester_id
               LEFT JOIN branches b ON b.id = r.branch_id
              WHERE {$where}
              ORDER BY FIELD(r.status,'PENDING','DRAFT','APPROVED','REJECTED','CANCELLED'),
                       r.created_at DESC, r.id DESC
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'PENDING') AS pending_count,
                    SUM(status = 'APPROVED') AS approved_count,
                    SUM(status = 'REJECTED') AS rejected_count,
                    COALESCE(SUM(CASE WHEN status = 'PENDING' THEN amount ELSE 0 END), 0) AS pending_amount
               FROM wf_requests"
        ) ?? [];

        // Requests waiting on a step this user's roles may decide.
        $roles   = (array)($this->user()['roles'] ?? []);
        $waiting = 0;
        if ($roles !== []) {
            foreach ($db->select(
                "SELECT (SELECT s.role_slug FROM wf_request_steps s
                          WHERE s.request_id = r.id AND s.decision = 'PENDING'
                          ORDER BY s.step_order LIMIT 1) AS pending_role
                   FROM wf_requests r WHERE r.status = 'PENDING'"
            ) as $row) {
                if ($row['pending_role'] !== null && WorkflowService::mayDecide((string)$row['pending_role'], $roles)) {
                    $waiting++;
                }
            }
        }

        $oldest = $db->selectOne(
            "SELECT TIMESTAMPDIFF(MINUTE, COALESCE(submitted_at, created_at), :now2) AS age_minutes
               FROM wf_requests WHERE status = 'PENDING'
              ORDER BY COALESCE(submitted_at, created_at) LIMIT 1",
            ['now2' => $now]
        );

        return $this->view('admin/workflow/index', [
            'title'    => 'گردش کار',
            'requests' => $requests,
            'types'    => WorkflowService::TYPES,
            'statuses' => WorkflowService::STATUSES,
            'filters'  => $filters,
            'summary'  => $summary,
            'waiting'  => $waiting,
            'oldest'   => $oldest !== null ? (int)$oldest['age_minutes'] : 0,
            'page'     => $page,
            'lastPage' => max(1, (int)ceil($total / $perPage)),
            'total'    => $total,
            'query'    => array_filter([
                'status' => $filters['status'], 'type' => $filters['type'],
                'mine'   => $filters['mine'] ? '1' : '', 'search' => $filters['search'],
            ], static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        return $this->view('admin/workflow/create', [
            'title'      => 'ثبت درخواست جدید',
            'types'      => WorkflowService::TYPES,
            'moneyTypes' => WorkflowService::MONEY_TYPES,
            'chains'     => WorkflowService::CHAINS,
            'threshold'  => WorkflowService::ESCALATION_AMOUNT,
            'branches'   => Database::instance()->select(
                "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
            ),
            'scopedBranchId' => $this->scopedBranchId(),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        $data = Validator::validate(
            [
                'type'        => strtoupper($request->str('type')),
                'title'       => $request->str('title'),
                'description' => $request->str('description'),
                'amount'      => $request->str('amount'),
                'branch_id'   => $request->int('branch_id'),
                'reference'   => $request->str('reference'),
            ],
            [
                'type'        => 'required|in:' . implode(',', array_keys(WorkflowService::TYPES)),
                'title'       => 'required|string|max:160',
                'description' => 'nullable|string|max:1000',
                'amount'      => 'nullable|numeric|min:0',
                'branch_id'   => 'nullable|int|exists:branches,id',
                'reference'   => 'nullable|string|max:120',
            ],
            [
                'type'        => 'نوع درخواست',
                'title'       => 'عنوان',
                'description' => 'شرح',
                'amount'      => 'مبلغ',
                'branch_id'   => 'شعبه',
                'reference'   => 'مرجع',
            ]
        );

        $scoped  = $this->scopedBranchId();
        $branch  = $scoped ?? ($data['branch_id'] ?? null);
        $payload = [];
        if (($data['reference'] ?? '') !== '') {
            $payload['reference'] = $data['reference'];
        }

        try {
            $id = (new WorkflowService())->create([
                'type'         => $data['type'],
                'title'        => $data['title'],
                'description'  => ($data['description'] ?? '') !== '' ? $data['description'] : null,
                'amount'       => $data['amount'] ?? null,
                'branch_id'    => $branch,
                'requester_id' => $this->userId(),
                'payload'      => $payload,
            ]);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        AuditService::log('workflow_request_created', 'wf_requests', $id, null, [
            'type' => $data['type'], 'amount' => $data['amount'] ?? null,
        ]);

        return $this->redirect('/admin/workflow/' . $id, 'success', 'درخواست ثبت و وارد زنجیرهٔ تأیید شد.');
    }

    public function show(Request $request, string $id): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        $db      = Database::instance();
        $now     = date('Y-m-d H:i:s');
        $wf      = new WorkflowService($db);
        $record  = $db->selectOne(
            "SELECT r.*, CONCAT(u.first_name, ' ', u.last_name) AS requester_name, u.mobile AS requester_mobile,
                    b.name AS branch_name,
                    TIMESTAMPDIFF(MINUTE, COALESCE(r.submitted_at, r.created_at), :now1) AS age_minutes
               FROM wf_requests r
               LEFT JOIN users u ON u.id = r.requester_id
               LEFT JOIN branches b ON b.id = r.branch_id
              WHERE r.id = :r",
            ['r' => (int)$id, 'now1' => $now]
        );
        if ($record === null) {
            $this->notFound('درخواست موردنظر یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null && $record['branch_id'] !== null && (int)$record['branch_id'] !== $scoped) {
            $this->notFound('درخواست موردنظر یافت نشد.');
        }

        $steps   = $wf->steps((int)$record['id']);
        $roles   = (array)($this->user()['roles'] ?? []);
        $pending = null;
        foreach ($steps as $s) {
            if ($s['decision'] === 'PENDING') {
                $pending = $s;
                break;
            }
        }

        $canDecide = $record['status'] === 'PENDING'
            && $pending !== null
            && WorkflowService::mayDecide((string)$pending['role_slug'], $roles)
            && ((int)$record['requester_id'] !== (int)$this->userId()
                || array_intersect(WorkflowService::OVERRIDE_ROLES, $roles) !== []);

        $canCancel = in_array($record['status'], ['PENDING', 'DRAFT'], true)
            && ((int)$record['requester_id'] === (int)$this->userId()
                || array_intersect(['SUPER_ADMIN', 'ADMIN'], $roles) !== []);

        return $this->view('admin/workflow/show', [
            'title'     => 'درخواست ' . $record['request_number'],
            'request'   => $record,
            'payload'   => $record['payload'] !== null ? (array)json_decode((string)$record['payload'], true) : [],
            'steps'     => $steps,
            'history'   => $wf->history((int)$record['id']),
            'pending'   => $pending,
            'canDecide' => $canDecide,
            'canCancel' => $canCancel,
            'types'     => WorkflowService::TYPES,
            'statuses'  => WorkflowService::STATUSES,
        ]);
    }

    public function decide(Request $request, string $id): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        $decision = strtoupper($request->str('decision'));
        $comment  = $request->str('comment');
        if ($decision === 'REJECTED' && $comment === '') {
            return $this->back('error', 'برای رد درخواست، ثبت دلیل الزامی است.');
        }

        $roles = (array)($this->user()['roles'] ?? []);
        try {
            $result = (new WorkflowService())->decide(
                (int)$id,
                (int)$this->userId(),
                $roles,
                $decision,
                $comment !== '' ? $comment : null
            );
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        AuditService::log('workflow_request_decided', 'wf_requests', (int)$id, null, [
            'decision' => $decision, 'step' => $result['step'], 'status' => $result['status'],
        ]);

        $message = match ($result['status']) {
            'APPROVED' => 'درخواست تأیید نهایی شد.',
            'REJECTED' => 'درخواست رد شد.',
            default    => 'گام تأیید ثبت شد؛ درخواست به گام بعدی رفت.',
        };
        return $this->back('success', $message);
    }

    public function cancel(Request $request, string $id): Response
    {
        $this->authorize('dashboard.view');
        EnterpriseSchemaService::ensure();

        $db     = Database::instance();
        $record = $db->selectOne('SELECT * FROM wf_requests WHERE id = :r', ['r' => (int)$id]);
        if ($record === null) {
            $this->notFound('درخواست موردنظر یافت نشد.');
        }
        $roles = (array)($this->user()['roles'] ?? []);
        if ((int)$record['requester_id'] !== (int)$this->userId()
            && array_intersect(['SUPER_ADMIN', 'ADMIN'], $roles) === []) {
            return $this->back('error', 'تنها ثبت‌کنندهٔ درخواست یا مدیر می‌تواند آن را لغو کند.');
        }

        try {
            (new WorkflowService($db))->cancel((int)$id, (int)$this->userId(), $request->str('comment') ?: null);
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        AuditService::log('workflow_request_cancelled', 'wf_requests', (int)$id, $record, ['status' => 'CANCELLED']);
        return $this->back('success', 'درخواست لغو شد.');
    }
}
