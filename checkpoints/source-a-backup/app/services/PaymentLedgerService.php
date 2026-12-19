<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * دفتر پرداخت‌ها — read model for /admin/payments.
 *
 * PaymentService already owns *writing* payments (record/refund/top-up); this
 * service only reads them back for the ledger screen, with the extra joins the
 * ledger needs (method name, branch, recorded-by user) that PaymentService's
 * own paginate() does not carry.
 *
 * Every named parameter is unique per query — PDO runs with
 * ATTR_EMULATE_PREPARES => false, so a repeated placeholder would fail.
 */
final class PaymentLedgerService
{
    public const PER_PAGE = 25;

    public const TYPES = [
        'PAYMENT'      => 'پرداخت',
        'REFUND'       => 'بازپرداخت',
        'DEPOSIT'      => 'بیعانه',
        'WALLET_TOPUP' => 'شارژ کیف پول',
    ];

    public const STATUSES = [
        'SUCCESS'   => 'موفق',
        'PENDING'   => 'در انتظار',
        'FAILED'    => 'ناموفق',
        'CANCELLED' => 'لغو شده',
    ];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /**
     * Build the WHERE fragment + bound parameters shared by every query on
     * this screen. $suffix keeps placeholder names unique when the caller
     * needs the same filter set twice inside one statement.
     *
     * @return array{0:string,1:array}
     */
    private function scope(array $f, string $suffix = ''): array
    {
        $where  = ["p.paid_at >= :from{$suffix}", "p.paid_at <= :to{$suffix}"];
        $params = [
            "from{$suffix}" => $f['from'] . ' 00:00:00',
            "to{$suffix}"   => $f['to'] . ' 23:59:59',
        ];

        if (!empty($f['branch_id'])) {
            $where[] = "p.branch_id = :branch{$suffix}";
            $params["branch{$suffix}"] = (int)$f['branch_id'];
        }
        if (!empty($f['method'])) {
            $where[] = "p.method_slug = :method{$suffix}";
            $params["method{$suffix}"] = (string)$f['method'];
        }
        if (!empty($f['status'])) {
            $where[] = "p.status = :status{$suffix}";
            $params["status{$suffix}"] = (string)$f['status'];
        }
        if (!empty($f['type'])) {
            $where[] = "p.type = :ptype{$suffix}";
            $params["ptype{$suffix}"] = (string)$f['type'];
        }
        if (!empty($f['search'])) {
            $like = '%' . $f['search'] . '%';
            $where[] = "(p.payment_number LIKE :q1{$suffix} OR i.invoice_number LIKE :q2{$suffix}
                         OR c.mobile LIKE :q3{$suffix}
                         OR CONCAT(c.first_name, ' ', c.last_name) LIKE :q4{$suffix})";
            $params["q1{$suffix}"] = $like;
            $params["q2{$suffix}"] = $like;
            $params["q3{$suffix}"] = $like;
            $params["q4{$suffix}"] = $like;
        }

        return [implode(' AND ', $where), $params];
    }

    private const JOINS = "FROM payments p
             JOIN customers c        ON c.id  = p.customer_id
        LEFT JOIN invoices i         ON i.id  = p.invoice_id
        LEFT JOIN branches b         ON b.id  = p.branch_id
        LEFT JOIN payment_methods pm ON pm.slug = p.method_slug
        LEFT JOIN users u            ON u.id  = p.created_by";

    /** @return array{data:array,total:int,page:int,last_page:int} */
    public function paginate(array $filters, int $page): array
    {
        [$where, $params] = $this->scope($filters);

        $total = (int)$this->db->scalar(
            'SELECT COUNT(*) ' . self::JOINS . ' WHERE ' . $where,
            $params
        );
        $lastPage = max(1, (int)ceil($total / self::PER_PAGE));
        $page     = min(max(1, $page), $lastPage);
        $offset   = ($page - 1) * self::PER_PAGE;

        $rows = $this->db->select(
            "SELECT p.id, p.payment_number, p.amount, p.type, p.status, p.method_slug,
                    p.reference, p.gateway_ref, p.note, p.paid_at,
                    i.id AS invoice_id, i.invoice_number, i.total AS invoice_total,
                    c.id AS customer_id, c.first_name, c.last_name, c.mobile,
                    b.name AS branch_name,
                    pm.name AS method_name,
                    CONCAT(u.first_name, ' ', u.last_name) AS recorded_by
             " . self::JOINS . "
             WHERE {$where}
             ORDER BY p.paid_at DESC, p.id DESC
             LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'last_page' => $lastPage];
    }

    /** Same filter set, no pagination — used by the CSV export. */
    public function all(array $filters, int $limit = 5000): array
    {
        [$where, $params] = $this->scope($filters);
        return $this->db->select(
            "SELECT p.payment_number, p.amount, p.type, p.status, p.method_slug, p.reference, p.paid_at,
                    i.invoice_number, c.first_name, c.last_name, c.mobile,
                    b.name AS branch_name, pm.name AS method_name,
                    CONCAT(u.first_name, ' ', u.last_name) AS recorded_by
             " . self::JOINS . "
             WHERE {$where} ORDER BY p.paid_at DESC, p.id DESC LIMIT " . (int)$limit,
            $params
        );
    }

    /**
     * Period totals. Refunds count negative so "net" is what actually stayed
     * in the till.
     */
    public function totals(array $filters): array
    {
        [$where, $params] = $this->scope($filters);
        $row = $this->db->selectOne(
            "SELECT COUNT(*) AS rows_count,
                    COALESCE(SUM(CASE WHEN p.status = 'SUCCESS' AND p.type <> 'REFUND' THEN p.amount ELSE 0 END), 0) AS inflow,
                    COALESCE(SUM(CASE WHEN p.status = 'SUCCESS' AND p.type  = 'REFUND' THEN p.amount ELSE 0 END), 0) AS refunds,
                    COALESCE(SUM(CASE WHEN p.status = 'PENDING' THEN p.amount ELSE 0 END), 0) AS pending
             " . self::JOINS . " WHERE {$where}",
            $params
        ) ?? [];

        $row['net'] = (float)($row['inflow'] ?? 0) - (float)($row['refunds'] ?? 0);
        return $row;
    }

    /** Period breakdown per payment method (only methods that actually have rows). */
    public function byMethod(array $filters): array
    {
        [$where, $params] = $this->scope($filters);
        return $this->db->select(
            "SELECT p.method_slug,
                    COALESCE(pm.name, p.method_slug) AS method_name,
                    COUNT(*) AS payments_count,
                    COALESCE(SUM(CASE WHEN p.type = 'REFUND' THEN -p.amount ELSE p.amount END), 0) AS amount
             " . self::JOINS . "
             WHERE {$where} AND p.status = 'SUCCESS'
             GROUP BY p.method_slug, pm.name
             ORDER BY amount DESC",
            $params
        );
    }

    /** Today's successful net inflow, honouring only the branch filter. */
    public function today(?int $branchId): float
    {
        $sql = "SELECT COALESCE(SUM(CASE WHEN type = 'REFUND' THEN -amount ELSE amount END), 0)
                  FROM payments
                 WHERE status = 'SUCCESS' AND DATE(paid_at) = :today";
        $params = ['today' => date('Y-m-d')];
        if ($branchId !== null) {
            $sql .= ' AND branch_id = :branch';
            $params['branch'] = $branchId;
        }
        return (float)($this->db->scalar($sql, $params) ?? 0);
    }

    /** Active payment methods, for the filter select. */
    public function methods(): array
    {
        return $this->db->select(
            "SELECT slug, name FROM payment_methods WHERE status = 'ACTIVE' ORDER BY sort_order, name"
        );
    }
}
