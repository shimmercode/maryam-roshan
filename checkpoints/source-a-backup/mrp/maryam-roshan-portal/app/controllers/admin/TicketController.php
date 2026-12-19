<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\CrmSchemaService;
use App\Validators\Validator;

/**
 * تیکت و شکایات — /admin/tickets
 *
 * The support queue. "How long has this been waiting" is computed from the
 * real ticket_messages thread (age since the last customer message, falling
 * back to tickets.created_at) and compared with the per-priority SLA below,
 * so an overdue ticket is overdue for a reason the owner can verify.
 */
final class TicketController extends BaseController
{
    public const STATUSES = [
        'OPEN'        => 'باز',
        'IN_PROGRESS' => 'در حال بررسی',
        'WAITING'     => 'در انتظار مشتری',
        'RESOLVED'    => 'حل شده',
        'CLOSED'      => 'بسته شده',
    ];

    public const PRIORITIES = [
        'LOW'    => 'کم',
        'NORMAL' => 'عادی',
        'HIGH'   => 'زیاد',
        'URGENT' => 'فوری',
    ];

    /** Response SLA in hours, per priority. */
    public const SLA_HOURS = ['URGENT' => 2, 'HIGH' => 8, 'NORMAL' => 24, 'LOW' => 72];

    /** Statuses that still need someone to act. */
    private const ACTIVE = "('OPEN','IN_PROGRESS','WAITING')";

    public function index(Request $request): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $db  = Database::instance();
        $now = date('Y-m-d H:i:s');

        $filters = [
            'status'   => $request->str('status'),
            'priority' => $request->str('priority'),
            'assignee' => $request->int('assignee'),
            'search'   => trim($request->str('search')),
        ];
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }
        if (!array_key_exists($filters['priority'], self::PRIORITIES)) {
            $filters['priority'] = '';
        }

        $where  = '1 = 1';
        $params = ['now1' => $now];
        if ($filters['status'] !== '') {
            $where .= ' AND t.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['priority'] !== '') {
            $where .= ' AND t.priority = :pr';
            $params['pr'] = $filters['priority'];
        }
        if ($filters['assignee'] !== null && $filters['assignee'] > 0) {
            $where .= ' AND t.assigned_to = :as';
            $params['as'] = $filters['assignee'];
        }
        if ($filters['search'] !== '') {
            $where .= " AND (t.subject LIKE :q1 OR t.ticket_number LIKE :q2 OR CONCAT(c.first_name,' ',c.last_name) LIKE :q3)";
            $like         = '%' . $filters['search'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            $where .= ' AND (t.branch_id = :br OR t.branch_id IS NULL)';
            $params['br'] = $scoped;
        }

        $page    = $request->page();
        $perPage = $request->perPage();

        $total = (int)$db->scalar(
            "SELECT COUNT(*) FROM tickets t LEFT JOIN customers c ON c.id = t.customer_id WHERE {$where}",
            array_diff_key($params, ['now1' => null])
        );

        $tickets = $db->select(
            "SELECT t.id, t.ticket_number, t.subject, t.category, t.priority, t.status,
                    t.assigned_to, t.created_at, t.updated_at, t.resolved_at, t.customer_id,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile,
                    CONCAT(u.first_name, ' ', u.last_name) AS assignee_name,
                    b.name AS branch_name,
                    (SELECT COUNT(*) FROM ticket_messages m WHERE m.ticket_id = t.id) AS message_count,
                    (SELECT MAX(m2.created_at) FROM ticket_messages m2
                      WHERE m2.ticket_id = t.id AND m2.user_id IS NOT NULL) AS last_staff_reply,
                    (SELECT MAX(m3.created_at) FROM ticket_messages m3
                      WHERE m3.ticket_id = t.id AND m3.customer_id IS NOT NULL) AS last_customer_message,
                    TIMESTAMPDIFF(MINUTE, t.created_at, :now1) AS age_minutes
               FROM tickets t
               LEFT JOIN customers c ON c.id = t.customer_id
               LEFT JOIN users u ON u.id = t.assigned_to
               LEFT JOIN branches b ON b.id = t.branch_id
              WHERE {$where}
              ORDER BY FIELD(t.status,'OPEN','IN_PROGRESS','WAITING','RESOLVED','CLOSED'),
                       FIELD(t.priority,'URGENT','HIGH','NORMAL','LOW'), t.created_at
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );

        foreach ($tickets as $i => $t) {
            $tickets[$i]['waiting'] = self::waiting($t, $now);
        }

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status IN ('OPEN','IN_PROGRESS','WAITING')) AS active,
                    SUM(status = 'OPEN') AS open_count,
                    SUM(priority = 'URGENT' AND status IN ('OPEN','IN_PROGRESS','WAITING')) AS urgent,
                    SUM(status IN ('RESOLVED','CLOSED')) AS done,
                    SUM(assigned_to IS NULL AND status IN ('OPEN','IN_PROGRESS','WAITING')) AS unassigned
               FROM tickets"
        ) ?? [];

        $overdue = 0;
        foreach ($db->select(
            "SELECT t.priority, t.created_at, t.status,
                    (SELECT MAX(m.created_at) FROM ticket_messages m
                      WHERE m.ticket_id = t.id AND m.user_id IS NOT NULL) AS last_staff_reply,
                    (SELECT MAX(m2.created_at) FROM ticket_messages m2
                      WHERE m2.ticket_id = t.id AND m2.customer_id IS NOT NULL) AS last_customer_message
               FROM tickets t
              WHERE t.status IN " . self::ACTIVE
        ) as $row) {
            if (self::waiting($row, $now)['overdue']) {
                $overdue++;
            }
        }

        return $this->view('admin/tickets/index', [
            'title'      => 'تیکت و شکایات',
            'tickets'    => $tickets,
            'filters'    => $filters,
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'slaHours'   => self::SLA_HOURS,
            'summary'    => $summary,
            'overdue'    => $overdue,
            'agents'     => $this->agents(),
            'page'       => $page,
            'lastPage'   => max(1, (int)ceil($total / $perPage)),
            'total'      => $total,
            'query'      => array_filter([
                'status' => $filters['status'], 'priority' => $filters['priority'],
                'assignee' => $filters['assignee'], 'search' => $filters['search'],
            ], static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $db     = Database::instance();
        $now    = date('Y-m-d H:i:s');
        $ticket = $db->selectOne(
            "SELECT t.*,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile, c.email AS customer_email,
                    CONCAT(u.first_name, ' ', u.last_name) AS assignee_name,
                    b.name AS branch_name,
                    (SELECT MAX(m.created_at) FROM ticket_messages m
                      WHERE m.ticket_id = t.id AND m.user_id IS NOT NULL) AS last_staff_reply,
                    (SELECT MAX(m2.created_at) FROM ticket_messages m2
                      WHERE m2.ticket_id = t.id AND m2.customer_id IS NOT NULL) AS last_customer_message
               FROM tickets t
               LEFT JOIN customers c ON c.id = t.customer_id
               LEFT JOIN users u ON u.id = t.assigned_to
               LEFT JOIN branches b ON b.id = t.branch_id
              WHERE t.id = :t",
            ['t' => (int)$id]
        );
        if ($ticket === null) {
            $this->notFound('تیکت موردنظر یافت نشد.');
        }

        $messages = $db->select(
            "SELECT m.id, m.message, m.is_internal, m.created_at, m.user_id, m.customer_id,
                    CONCAT(u.first_name, ' ', u.last_name) AS user_name,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name
               FROM ticket_messages m
               LEFT JOIN users u ON u.id = m.user_id
               LEFT JOIN customers c ON c.id = m.customer_id
              WHERE m.ticket_id = :t
              ORDER BY m.created_at, m.id",
            ['t' => (int)$ticket['id']]
        );

        return $this->view('admin/tickets/show', [
            'title'      => 'تیکت ' . $ticket['ticket_number'],
            'ticket'     => $ticket,
            'messages'   => $messages,
            'waiting'    => self::waiting($ticket, $now),
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'agents'     => $this->agents(),
        ]);
    }

    /** Reply on the thread — a real ticket_messages row. */
    public function reply(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $ticket = $this->ticket((int)$id);
        $data   = Validator::validate(
            ['message' => $request->str('message')],
            ['message' => 'required|string|max:4000'],
            ['message' => 'متن پاسخ']
        );

        $db       = Database::instance();
        $internal = $request->bool('is_internal') ? 1 : 0;

        $messageId = $db->transaction(function () use ($db, $ticket, $data, $internal): int {
            $mid = $db->insert('ticket_messages', [
                'ticket_id'   => (int)$ticket['id'],
                'user_id'     => $this->userId(),
                'customer_id' => null,
                'message'     => $data['message'],
                'is_internal' => $internal,
            ]);
            // A public answer on a brand-new ticket means somebody picked it up.
            if ($internal === 0 && $ticket['status'] === 'OPEN') {
                $db->update('tickets', ['status' => 'IN_PROGRESS'], 'id = :t', ['t' => (int)$ticket['id']]);
            }
            return $mid;
        });
        AuditService::log('ticket_replied', 'ticket_messages', $messageId, null, [
            'ticket_id' => (int)$ticket['id'], 'internal' => $internal,
        ]);

        return $this->back('success', $internal === 1 ? 'یادداشت داخلی ثبت شد.' : 'پاسخ ثبت شد.');
    }

    public function assign(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $ticket   = $this->ticket((int)$id);
        $assignee = $request->int('assigned_to');
        $db       = Database::instance();

        if ($assignee !== null && $assignee > 0) {
            $exists = $db->scalar(
                "SELECT id FROM users WHERE id = :u AND deleted_at IS NULL AND status = 'ACTIVE'",
                ['u' => $assignee]
            );
            if ($exists === null) {
                return $this->back('error', 'کاربر انتخاب‌شده معتبر نیست.');
            }
        } else {
            $assignee = null;
        }

        $db->update('tickets', ['assigned_to' => $assignee], 'id = :t', ['t' => (int)$ticket['id']]);
        AuditService::log('ticket_assigned', 'tickets', (int)$ticket['id'], $ticket, ['assigned_to' => $assignee]);

        return $this->back('success', $assignee === null ? 'مسئول تیکت برداشته شد.' : 'تیکت به کاربر جدید واگذار شد.');
    }

    public function priority(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $ticket   = $this->ticket((int)$id);
        $priority = strtoupper($request->str('priority'));
        if (!array_key_exists($priority, self::PRIORITIES)) {
            return $this->back('error', 'اولویت انتخاب‌شده معتبر نیست.');
        }

        Database::instance()->update('tickets', ['priority' => $priority], 'id = :t', ['t' => (int)$ticket['id']]);
        AuditService::log('ticket_priority_changed', 'tickets', (int)$ticket['id'], $ticket, ['priority' => $priority]);

        return $this->back('success', 'اولویت تیکت به «' . self::PRIORITIES[$priority] . '» تغییر کرد.');
    }

    /** Close / reopen / move between the workflow statuses. */
    public function status(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $ticket = $this->ticket((int)$id);
        $status = strtoupper($request->str('status'));
        if (!array_key_exists($status, self::STATUSES)) {
            return $this->back('error', 'وضعیت انتخاب‌شده معتبر نیست.');
        }

        $payload = ['status' => $status];
        if (in_array($status, ['RESOLVED', 'CLOSED'], true)) {
            $payload['resolved_at'] = $ticket['resolved_at'] ?? date('Y-m-d H:i:s');
        } else {
            $payload['resolved_at'] = null;
        }

        Database::instance()->update('tickets', $payload, 'id = :t', ['t' => (int)$ticket['id']]);
        AuditService::log('ticket_status_changed', 'tickets', (int)$ticket['id'], $ticket, $payload);

        return $this->back('success', 'وضعیت تیکت به «' . self::STATUSES[$status] . '» تغییر کرد.');
    }

    /* ================================================================== */

    /**
     * How long this ticket has been waiting for the salon, and whether that
     * breaks its SLA. The clock starts at the last customer message (or the
     * ticket itself) and stops at the last staff reply after it.
     *
     * @param array<string,mixed> $t
     */
    public static function waiting(array $t, string $now): array
    {
        $status = (string)$t['status'];
        $done   = in_array($status, ['RESOLVED', 'CLOSED'], true);

        $since = (string)$t['created_at'];
        if (!empty($t['last_customer_message']) && strtotime((string)$t['last_customer_message']) > strtotime($since)) {
            $since = (string)$t['last_customer_message'];
        }

        $answered = !empty($t['last_staff_reply'])
            && strtotime((string)$t['last_staff_reply']) >= strtotime($since);

        $minutes = max(0, (int)round((strtotime($now) - strtotime($since)) / 60));
        $sla     = self::SLA_HOURS[(string)$t['priority']] ?? 24;

        return [
            'minutes'  => $done ? 0 : $minutes,
            'hours'    => $done ? 0.0 : round($minutes / 60, 1),
            'since'    => $since,
            'answered' => $answered,
            'sla_hours' => $sla,
            'overdue'  => !$done && !$answered && $minutes > $sla * 60,
        ];
    }

    private function ticket(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM tickets WHERE id = :t', ['t' => $id]);
        if ($row === null) {
            $this->notFound('تیکت موردنظر یافت نشد.');
        }
        return $row;
    }

    /** Panel users a ticket may be assigned to. */
    private function agents(): array
    {
        return Database::instance()->select(
            "SELECT id, first_name, last_name FROM users
              WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY first_name, last_name"
        );
    }
}
