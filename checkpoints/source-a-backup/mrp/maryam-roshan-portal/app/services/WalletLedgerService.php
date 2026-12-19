<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * کیف پول — read model for /admin/wallet.
 *
 * Writes go through the existing PaymentService::creditWallet()/debitWallet(),
 * which already insert the wallet_transactions row and update
 * wallet_accounts.balance inside one $db->transaction(). This service only
 * reads balances and history back.
 */
final class WalletLedgerService
{
    public const PER_PAGE = 25;

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::instance();
    }

    /** @return array{0:string,1:array} */
    private function scope(string $search, ?string $status, string $suffix = ''): array
    {
        $where  = ['cu.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(cu.mobile LIKE :q1{$suffix} OR cu.code LIKE :q2{$suffix}
                         OR CONCAT(cu.first_name, ' ', cu.last_name) LIKE :q3{$suffix})";
            $params["q1{$suffix}"] = $like;
            $params["q2{$suffix}"] = $like;
            $params["q3{$suffix}"] = $like;
        }
        if ($status !== null && $status !== '') {
            $where[] = "w.status = :wstatus{$suffix}";
            $params["wstatus{$suffix}"] = $status;
        }

        return [implode(' AND ', $where), $params];
    }

    /** @return array{data:array,total:int,page:int,last_page:int} */
    public function accounts(string $search, ?string $status, int $page): array
    {
        [$where, $params] = $this->scope($search, $status);

        $total = (int)$this->db->scalar(
            "SELECT COUNT(*) FROM wallet_accounts w JOIN customers cu ON cu.id = w.customer_id WHERE {$where}",
            $params
        );
        $lastPage = max(1, (int)ceil($total / self::PER_PAGE));
        $page     = min(max(1, $page), $lastPage);
        $offset   = ($page - 1) * self::PER_PAGE;

        $rows = $this->db->select(
            "SELECT w.id, w.customer_id, w.balance, w.status, w.updated_at,
                    cu.code, cu.first_name, cu.last_name, cu.mobile,
                    (SELECT COUNT(*) FROM wallet_transactions t WHERE t.wallet_id = w.id) AS tx_count,
                    (SELECT MAX(t2.created_at) FROM wallet_transactions t2 WHERE t2.wallet_id = w.id) AS last_tx_at
               FROM wallet_accounts w
               JOIN customers cu ON cu.id = w.customer_id
              WHERE {$where}
              ORDER BY w.balance DESC, w.id DESC
              LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'last_page' => $lastPage];
    }

    /**
     * Portal-wide liability: what the salon owes its customers.
     * Frozen wallets are still a liability, so they are included.
     */
    public function totals(): array
    {
        return $this->db->selectOne(
            "SELECT COUNT(*) AS accounts,
                    COALESCE(SUM(balance), 0) AS liability,
                    COALESCE(SUM(CASE WHEN balance > 0 THEN 1 ELSE 0 END), 0) AS funded,
                    COALESCE(SUM(CASE WHEN status = 'FROZEN' THEN 1 ELSE 0 END), 0) AS frozen
               FROM wallet_accounts"
        ) ?? ['accounts' => 0, 'liability' => 0, 'funded' => 0, 'frozen' => 0];
    }

    /** Credit/debit movement over the last N days across all wallets. */
    public function movement(int $days = 30): array
    {
        return $this->db->selectOne(
            "SELECT COALESCE(SUM(CASE WHEN type = 'CREDIT' THEN amount ELSE 0 END), 0) AS credited,
                    COALESCE(SUM(CASE WHEN type = 'DEBIT'  THEN amount ELSE 0 END), 0) AS debited,
                    COUNT(*) AS tx_count
               FROM wallet_transactions
              WHERE created_at >= :since",
            ['since' => date('Y-m-d 00:00:00', strtotime('-' . max(1, $days) . ' days'))]
        ) ?? ['credited' => 0, 'debited' => 0, 'tx_count' => 0];
    }

    public function customer(int $customerId): ?array
    {
        return $this->db->selectOne(
            "SELECT cu.id, cu.code, cu.first_name, cu.last_name, cu.mobile, cu.status AS customer_status,
                    w.id AS wallet_id, w.balance, w.status AS wallet_status, w.created_at, w.updated_at
               FROM customers cu
               LEFT JOIN wallet_accounts w ON w.customer_id = cu.id
              WHERE cu.id = :c AND cu.deleted_at IS NULL",
            ['c' => $customerId]
        );
    }

    /** Transaction history of one customer, newest first. */
    public function history(int $customerId, int $limit = 100): array
    {
        return $this->db->select(
            "SELECT t.id, t.type, t.amount, t.balance_after, t.reference_type, t.reference_id,
                    t.description, t.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS created_by_name
               FROM wallet_transactions t
               LEFT JOIN users u ON u.id = t.created_by
              WHERE t.customer_id = :c
              ORDER BY t.id DESC
              LIMIT " . (int)$limit,
            ['c' => $customerId]
        );
    }

    /** Customers offered in the manual-adjust picker. */
    public function customerOptions(int $limit = 300): array
    {
        return $this->db->select(
            "SELECT cu.id, cu.first_name, cu.last_name, cu.mobile,
                    COALESCE(w.balance, 0) AS balance
               FROM customers cu
               LEFT JOIN wallet_accounts w ON w.customer_id = cu.id
              WHERE cu.deleted_at IS NULL AND cu.status <> 'BLACKLIST'
              ORDER BY cu.first_name, cu.last_name
              LIMIT " . (int)$limit
        );
    }
}
