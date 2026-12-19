<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Format;
use App\Services\CrmSchemaService;

/**
 * ارتباطات (Omnichannel) — /admin/communications
 *
 * One timeline over everything the salon sent or received, stitched from the
 * two tables that really hold it:
 *
 *   communication_logs  — transactional SMS/email/in-app/call, both directions
 *   campaign_messages   — the per-recipient rows a marketing campaign produced
 *
 * The message-template list is read-only here: templates are owned by the
 * marketing screens, this page only shows which ones exist.
 */
final class CommunicationController extends BaseController
{
    public const CHANNELS = [
        'SMS'   => 'پیامک',
        'EMAIL' => 'ایمیل',
        'INAPP' => 'درون‌برنامه‌ای',
        'CALL'  => 'تماس',
    ];

    public const STATUSES = [
        'PENDING'   => 'در صف',
        'SENT'      => 'ارسال شده',
        'DELIVERED' => 'تحویل شده',
        'FAILED'    => 'ناموفق',
    ];

    public const DIRECTIONS = ['OUT' => 'خروجی', 'IN' => 'ورودی'];

    public function index(Request $request): Response
    {
        $this->authorize('marketing.view');
        CrmSchemaService::ensure();

        $db = Database::instance();

        $filters = [
            'channel'   => strtoupper($request->str('channel')),
            'status'    => strtoupper($request->str('status')),
            'direction' => strtoupper($request->str('direction')),
            'from'      => $this->date($request->str('from')),
            'to'        => $this->date($request->str('to')),
            'customer'  => trim($request->str('customer')),
        ];
        if (!array_key_exists($filters['channel'], self::CHANNELS)) {
            $filters['channel'] = '';
        }
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }
        if (!array_key_exists($filters['direction'], self::DIRECTIONS)) {
            $filters['direction'] = '';
        }

        [$logWhere, $campWhere, $params] = $this->conditions($filters);

        $page    = $request->page();
        $perPage = $request->perPage();
        $offset  = ($page - 1) * $perPage;

        $union = "SELECT 'LOG' AS source, cl.id AS row_id, cl.customer_id, cl.channel, cl.direction,
                         cl.recipient, cl.subject, cl.body, cl.status, cl.provider, cl.error,
                         cl.reference_type AS ref_type, NULL AS campaign_name, cl.created_at AS occurred_at
                    FROM communication_logs cl
                    LEFT JOIN customers c ON c.id = cl.customer_id
                   WHERE {$logWhere}
                  UNION ALL
                  SELECT 'CAMPAIGN' AS source, cm.id AS row_id, cm.customer_id, cm.channel, 'OUT' AS direction,
                         cm.recipient, NULL AS subject, cm.body, cm.status, NULL AS provider, cm.error,
                         'campaign' AS ref_type, ca.name AS campaign_name,
                         COALESCE(cm.sent_at, ca.created_at) AS occurred_at
                    FROM campaign_messages cm
                    JOIN campaigns ca ON ca.id = cm.campaign_id
                    LEFT JOIN customers c2 ON c2.id = cm.customer_id
                   WHERE {$campWhere}";

        $total = (int)$db->scalar("SELECT COUNT(*) FROM ({$union}) AS feed", $params);

        $rows = $db->select(
            "SELECT feed.*, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name, cu.mobile
               FROM ({$union}) AS feed
               LEFT JOIN customers cu ON cu.id = feed.customer_id
              ORDER BY feed.occurred_at DESC, feed.row_id DESC
              LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return $this->view('admin/communications/index', [
            'title'      => 'ارتباطات',
            'rows'       => $rows,
            'filters'    => $filters,
            'channels'   => self::CHANNELS,
            'statuses'   => self::STATUSES,
            'directions' => self::DIRECTIONS,
            'perChannel' => $this->perChannel(),
            'totals'     => $this->totals(),
            'templates'  => $db->select(
                'SELECT id, code, name, channel, subject, status FROM message_templates ORDER BY channel, name'
            ),
            'page'     => $page,
            'lastPage' => max(1, (int)ceil($total / $perPage)),
            'total'    => $total,
            'query'    => array_filter($filters, static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Two WHERE clauses (one per half of the UNION) sharing one parameter bag.
     * Every placeholder name is unique because PDO runs without emulation.
     *
     * @return array{0:string, 1:string, 2:array<string,mixed>}
     */
    private function conditions(array $f): array
    {
        $log    = '1 = 1';
        $camp   = '1 = 1';
        $params = [];

        if ($f['channel'] !== '') {
            $log  .= ' AND cl.channel = :ch1';
            $params['ch1'] = $f['channel'];
            if ($f['channel'] === 'CALL') {
                // campaign_messages has no CALL channel — exclude that half.
                $camp .= ' AND 1 = 0';
            } else {
                $camp .= ' AND cm.channel = :ch2';
                $params['ch2'] = $f['channel'];
            }
        }
        if ($f['status'] !== '') {
            $log  .= ' AND cl.status = :s1';
            $params['s1'] = $f['status'];
            if ($f['status'] === 'DELIVERED') {
                // campaign_messages.status has no DELIVERED value.
                $camp .= ' AND 1 = 0';
            } else {
                $camp .= ' AND cm.status = :s2';
                $params['s2'] = $f['status'];
            }
        }
        if ($f['direction'] !== '') {
            $log .= ' AND cl.direction = :d1';
            $params['d1'] = $f['direction'];
            if ($f['direction'] === 'IN') {
                $camp .= ' AND 1 = 0'; // campaign messages are always outbound
            }
        }
        if ($f['from'] !== '') {
            $log  .= ' AND cl.created_at >= :f1';
            $camp .= ' AND COALESCE(cm.sent_at, ca.created_at) >= :f2';
            $params['f1'] = $f['from'] . ' 00:00:00';
            $params['f2'] = $f['from'] . ' 00:00:00';
        }
        if ($f['to'] !== '') {
            $log  .= ' AND cl.created_at <= :t1';
            $camp .= ' AND COALESCE(cm.sent_at, ca.created_at) <= :t2';
            $params['t1'] = $f['to'] . ' 23:59:59';
            $params['t2'] = $f['to'] . ' 23:59:59';
        }
        if ($f['customer'] !== '') {
            $like = '%' . $f['customer'] . '%';
            $log  .= " AND (CONCAT(c.first_name,' ',c.last_name) LIKE :q1 OR c.mobile LIKE :q2 OR cl.recipient LIKE :q3)";
            $camp .= " AND (CONCAT(c2.first_name,' ',c2.last_name) LIKE :q4 OR c2.mobile LIKE :q5 OR cm.recipient LIKE :q6)";
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like, 'q6' => $like];
        }

        return [$log, $camp, $params];
    }

    /** Per-channel KPI tiles over both tables. */
    private function perChannel(): array
    {
        $db  = Database::instance();
        $out = [];
        foreach (array_keys(self::CHANNELS) as $channel) {
            $out[$channel] = ['total' => 0, 'sent' => 0, 'failed' => 0, 'inbound' => 0];
        }

        foreach ($db->select(
            "SELECT channel, COUNT(*) AS n,
                    SUM(status IN ('SENT','DELIVERED')) AS ok,
                    SUM(status = 'FAILED') AS failed,
                    SUM(direction = 'IN') AS inbound
               FROM communication_logs GROUP BY channel"
        ) as $r) {
            $ch = (string)$r['channel'];
            if (!isset($out[$ch])) {
                continue;
            }
            $out[$ch]['total']   += (int)$r['n'];
            $out[$ch]['sent']    += (int)$r['ok'];
            $out[$ch]['failed']  += (int)$r['failed'];
            $out[$ch]['inbound'] += (int)$r['inbound'];
        }

        foreach ($db->select(
            "SELECT channel, COUNT(*) AS n, SUM(status = 'SENT') AS ok, SUM(status = 'FAILED') AS failed
               FROM campaign_messages GROUP BY channel"
        ) as $r) {
            $ch = (string)$r['channel'];
            if (!isset($out[$ch])) {
                continue;
            }
            $out[$ch]['total']  += (int)$r['n'];
            $out[$ch]['sent']   += (int)$r['ok'];
            $out[$ch]['failed'] += (int)$r['failed'];
        }

        return $out;
    }

    private function totals(): array
    {
        $db  = Database::instance();
        $log = $db->selectOne(
            "SELECT COUNT(*) AS n, SUM(status = 'FAILED') AS failed, SUM(direction = 'IN') AS inbound,
                    COUNT(DISTINCT customer_id) AS customers
               FROM communication_logs"
        ) ?? [];
        $camp = $db->selectOne(
            "SELECT COUNT(*) AS n, SUM(status = 'FAILED') AS failed FROM campaign_messages"
        ) ?? [];

        $total  = (int)($log['n'] ?? 0) + (int)($camp['n'] ?? 0);
        $failed = (int)($log['failed'] ?? 0) + (int)($camp['failed'] ?? 0);

        return [
            'total'      => $total,
            'failed'     => $failed,
            'inbound'    => (int)($log['inbound'] ?? 0),
            'customers'  => (int)($log['customers'] ?? 0),
            'campaign'   => (int)($camp['n'] ?? 0),
            'fail_rate'  => $total > 0 ? round($failed / $total * 100, 1) : 0.0,
        ];
    }

    /** Accepts a Jalali or Gregorian date and returns Y-m-d (or ''). */
    private function date(string $value): string
    {
        $value = Format::toEnglishDigits(trim($value));
        if ($value === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        return \App\Helpers\Jalali::parse($value) ?? '';
    }
}
