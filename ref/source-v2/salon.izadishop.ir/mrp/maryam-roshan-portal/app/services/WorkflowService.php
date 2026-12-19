<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;

/**
 * موتور گردش کار و تأییدیه‌ها.
 *
 * Every request the salon actually raises — a discount above the allowed
 * ceiling, a refund, a service price change, a staff leave request or a
 * purchase request — becomes one wf_requests row plus an ordered chain of
 * wf_request_steps rows. A step names the *role* that may decide it; the
 * approver_id is filled in with the real user only once a decision is taken.
 * Every event (creation, approval, rejection, cancellation) appends an
 * immutable wf_request_history row, so the detail screen replays the whole
 * trail instead of guessing it from the current status.
 */
final class WorkflowService
{
    public const TYPES = [
        'DISCOUNT'     => 'تخفیف بیش از سقف مجاز',
        'REFUND'       => 'بازپرداخت وجه',
        'PRICE_CHANGE' => 'تغییر قیمت خدمت',
        'LEAVE'        => 'درخواست مرخصی',
        'PURCHASE'     => 'درخواست خرید',
    ];

    public const STATUSES = [
        'DRAFT'     => 'پیش‌نویس',
        'PENDING'   => 'در انتظار تأیید',
        'APPROVED'  => 'تأیید شده',
        'REJECTED'  => 'رد شده',
        'CANCELLED' => 'لغو شده',
    ];

    /** Which types carry a money amount (used by the form and the chain). */
    public const MONEY_TYPES = ['DISCOUNT', 'REFUND', 'PRICE_CHANGE', 'PURCHASE'];

    /**
     * Approval chain per request type. The second link only applies when the
     * amount clears ESCALATION_AMOUNT — a ۲۰۰٬۰۰۰ تومان discount does not need
     * the salon owner, a ۵٬۰۰۰٬۰۰۰ تومان one does.
     *
     * @var array<string, array{0: array<int,string>, 1: array<int,string>}>
     */
    public const CHAINS = [
        'DISCOUNT'     => [['BRANCH_MANAGER'], ['BRANCH_MANAGER', 'ADMIN']],
        'REFUND'       => [['BRANCH_MANAGER'], ['BRANCH_MANAGER', 'ADMIN']],
        'PRICE_CHANGE' => [['ADMIN'], ['ADMIN', 'SUPER_ADMIN']],
        'LEAVE'        => [['BRANCH_MANAGER'], ['BRANCH_MANAGER']],
        'PURCHASE'     => [['BRANCH_MANAGER'], ['BRANCH_MANAGER', 'ADMIN']],
    ];

    /** Above this amount (تومان) the long chain applies. */
    public const ESCALATION_AMOUNT = 5000000.0;

    /** Roles that may always decide any step (owners are never blocked). */
    public const OVERRIDE_ROLES = ['SUPER_ADMIN'];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /** @return array<int,string> role slugs, in order */
    public static function chainFor(string $type, ?float $amount): array
    {
        $chain = self::CHAINS[$type] ?? self::CHAINS['PURCHASE'];
        $long  = $amount !== null && $amount >= self::ESCALATION_AMOUNT;
        return $long ? $chain[1] : $chain[0];
    }

    public static function roleLabel(string $slug): string
    {
        return match ($slug) {
            'SUPER_ADMIN'    => 'مدیر ارشد',
            'ADMIN'          => 'مدیر',
            'BRANCH_MANAGER' => 'مدیر شعبه',
            'RECEPTION'      => 'پذیرش',
            'SPECIALIST'     => 'متخصص',
            default          => $slug,
        };
    }

    /**
     * Create a request together with its chain and the opening history row.
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): int
    {
        $type = (string)$data['type'];
        if (!array_key_exists($type, self::TYPES)) {
            throw new BusinessException('نوع درخواست نامعتبر است.', 'INVALID_TYPE', 422);
        }
        $amount  = isset($data['amount']) && $data['amount'] !== null && $data['amount'] !== ''
            ? (float)$data['amount']
            : null;
        $chain   = self::chainFor($type, $amount);
        $userId  = $data['requester_id'] ?? null;
        $payload = $data['payload'] ?? [];

        return $this->db->transaction(function () use ($type, $amount, $chain, $userId, $payload, $data): int {
            $requestId = $this->db->insert('wf_requests', [
                'request_number' => $this->nextNumber(),
                'type'           => $type,
                'title'          => (string)$data['title'],
                'description'    => $data['description'] ?? null,
                'requester_id'   => $userId !== null ? (int)$userId : null,
                'branch_id'      => !empty($data['branch_id']) ? (int)$data['branch_id'] : null,
                'payload'        => $payload === [] ? null : json_encode($payload, JSON_UNESCAPED_UNICODE),
                'amount'         => $amount !== null ? number_format($amount, 2, '.', '') : null,
                'status'         => 'PENDING',
                'current_step'   => 1,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id'   => !empty($data['reference_id']) ? (int)$data['reference_id'] : null,
                'submitted_at'   => date('Y-m-d H:i:s'),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            foreach ($chain as $i => $roleSlug) {
                $this->db->insert('wf_request_steps', [
                    'request_id' => $requestId,
                    'step_order' => $i + 1,
                    'role_slug'  => $roleSlug,
                    'title'      => 'تأیید ' . self::roleLabel($roleSlug),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $this->history($requestId, null, $userId !== null ? (int)$userId : null, 'CREATED', null, 'PENDING', $data['description'] ?? null);
            return $requestId;
        });
    }

    /**
     * Record one approver's decision on the request's current step.
     *
     * @param array<int,string> $userRoles role slugs of the deciding user
     * @return array{status:string, step:int}
     */
    public function decide(int $requestId, int $userId, array $userRoles, string $decision, ?string $comment): array
    {
        $decision = strtoupper($decision);
        if (!in_array($decision, ['APPROVED', 'REJECTED'], true)) {
            throw new BusinessException('تصمیم نامعتبر است.', 'INVALID_DECISION', 422);
        }

        return $this->db->transaction(function () use ($requestId, $userId, $userRoles, $decision, $comment): array {
            $request = $this->db->selectOne(
                'SELECT * FROM wf_requests WHERE id = :r' . $this->db->forUpdate(),
                ['r' => $requestId]
            );
            if ($request === null) {
                throw new BusinessException('درخواست یافت نشد.', 'WF_NOT_FOUND', 404);
            }
            if ($request['status'] !== 'PENDING') {
                throw new BusinessException('این درخواست بسته شده و قابل تغییر نیست.', 'WF_CLOSED', 422);
            }

            $step = $this->db->selectOne(
                "SELECT * FROM wf_request_steps
                  WHERE request_id = :r AND decision = 'PENDING'
                  ORDER BY step_order LIMIT 1",
                ['r' => $requestId]
            );
            if ($step === null) {
                throw new BusinessException('گام تأیید بازی برای این درخواست وجود ندارد.', 'WF_NO_STEP', 422);
            }
            if (!self::mayDecide((string)$step['role_slug'], $userRoles)) {
                throw new BusinessException(
                    'تصمیم‌گیری در این گام بر عهدهٔ «' . self::roleLabel((string)$step['role_slug']) . '» است.',
                    'WF_NOT_APPROVER',
                    403
                );
            }
            if ((int)$request['requester_id'] === $userId && !array_intersect(self::OVERRIDE_ROLES, $userRoles)) {
                throw new BusinessException('درخواست خودتان را نمی‌توانید تأیید یا رد کنید.', 'WF_SELF_APPROVAL', 403);
            }

            $now = date('Y-m-d H:i:s');
            $this->db->update('wf_request_steps', [
                'approver_id' => $userId,
                'decision'    => $decision,
                'comment'     => $comment,
                'decided_at'  => $now,
            ], 'id = :s', ['s' => (int)$step['id']]);

            if ($decision === 'REJECTED') {
                // A rejection closes the request; the remaining steps never run.
                $this->db->execute(
                    "UPDATE wf_request_steps SET decision = 'SKIPPED'
                      WHERE request_id = :r AND decision = 'PENDING'",
                    ['r' => $requestId]
                );
                $this->db->update('wf_requests', [
                    'status'    => 'REJECTED',
                    'closed_at' => $now,
                ], 'id = :r', ['r' => $requestId]);
                $this->history($requestId, (int)$step['id'], $userId, 'REJECTED', 'PENDING', 'REJECTED', $comment);

                return ['status' => 'REJECTED', 'step' => (int)$step['step_order']];
            }

            $remaining = (int)$this->db->scalar(
                "SELECT COUNT(*) FROM wf_request_steps WHERE request_id = :r AND decision = 'PENDING'",
                ['r' => $requestId]
            );
            $status = $remaining > 0 ? 'PENDING' : 'APPROVED';
            $this->db->update('wf_requests', [
                'status'       => $status,
                'current_step' => $remaining > 0 ? (int)$step['step_order'] + 1 : (int)$step['step_order'],
                'closed_at'    => $status === 'APPROVED' ? $now : null,
            ], 'id = :r', ['r' => $requestId]);
            $this->history($requestId, (int)$step['id'], $userId, 'APPROVED', 'PENDING', $status, $comment);

            return ['status' => $status, 'step' => (int)$step['step_order']];
        });
    }

    /** The requester (or an admin) pulls the request back. */
    public function cancel(int $requestId, int $userId, ?string $comment): void
    {
        $this->db->transaction(function () use ($requestId, $userId, $comment): void {
            $request = $this->db->selectOne('SELECT * FROM wf_requests WHERE id = :r', ['r' => $requestId]);
            if ($request === null) {
                throw new BusinessException('درخواست یافت نشد.', 'WF_NOT_FOUND', 404);
            }
            if (!in_array($request['status'], ['PENDING', 'DRAFT'], true)) {
                throw new BusinessException('این درخواست بسته شده و قابل لغو نیست.', 'WF_CLOSED', 422);
            }
            $now = date('Y-m-d H:i:s');
            $this->db->execute(
                "UPDATE wf_request_steps SET decision = 'SKIPPED'
                  WHERE request_id = :r AND decision = 'PENDING'",
                ['r' => $requestId]
            );
            $this->db->update('wf_requests', ['status' => 'CANCELLED', 'closed_at' => $now], 'id = :r', ['r' => $requestId]);
            $this->history($requestId, null, $userId, 'CANCELLED', (string)$request['status'], 'CANCELLED', $comment);
        });
    }

    /** @param array<int,string> $userRoles */
    public static function mayDecide(string $stepRole, array $userRoles): bool
    {
        if (array_intersect(self::OVERRIDE_ROLES, $userRoles) !== []) {
            return true;
        }
        return in_array($stepRole, $userRoles, true);
    }

    /** Steps of one request, with the approver's real name. */
    public function steps(int $requestId): array
    {
        return $this->db->select(
            "SELECT s.id, s.step_order, s.role_slug, s.title, s.approver_id, s.decision,
                    s.comment, s.decided_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS approver_name
               FROM wf_request_steps s
               LEFT JOIN users u ON u.id = s.approver_id
              WHERE s.request_id = :r
              ORDER BY s.step_order",
            ['r' => $requestId]
        );
    }

    /** Full, ordered event trail of one request. */
    public function history(
        int $requestId,
        ?int $stepId = null,
        ?int $userId = null,
        ?string $action = null,
        ?string $from = null,
        ?string $to = null,
        ?string $comment = null
    ): array {
        if ($action === null) {
            return $this->db->select(
                "SELECT h.id, h.action, h.from_status, h.to_status, h.comment, h.created_at,
                        CONCAT(u.first_name, ' ', u.last_name) AS user_name
                   FROM wf_request_history h
                   LEFT JOIN users u ON u.id = h.user_id
                  WHERE h.request_id = :r
                  ORDER BY h.id",
                ['r' => $requestId]
            );
        }

        $this->db->insert('wf_request_history', [
            'request_id'  => $requestId,
            'step_id'     => $stepId,
            'user_id'     => $userId,
            'action'      => $action,
            'from_status' => $from,
            'to_status'   => $to,
            'comment'     => $comment !== null && $comment !== '' ? mb_substr($comment, 0, 500) : null,
            // Written from PHP (Asia/Tehran) rather than the column default so
            // it lines up with decided_at, which PHP also writes.
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return [];
    }

    /** WF-YYMMDD-#### — unique, readable, and safe to retry. */
    private function nextNumber(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'WF-' . date('ymd') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $exists    = $this->db->scalar('SELECT id FROM wf_requests WHERE request_number = :n', ['n' => $candidate]);
            if ($exists === null) {
                return $candidate;
            }
        }
        return 'WF-' . date('ymdHis');
    }
}
