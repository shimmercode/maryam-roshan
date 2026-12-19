<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\PaymentService;
use App\Services\WalletLedgerService;
use App\Validators\Validator;

/**
 * کیف پول — /admin/wallet
 *
 * Balances per customer, the salon's total wallet liability, and a per-customer
 * transaction history. Manual adjustments go through
 * PaymentService::creditWallet()/debitWallet(), which write the
 * wallet_transactions row and the new wallet_accounts.balance inside a single
 * $db->transaction() — the two are never allowed to drift apart.
 */
final class WalletController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('finance.view');

        $service = new WalletLedgerService();
        $search  = mb_substr(trim($request->str('search')), 0, 80);
        $status  = strtoupper(trim($request->str('status')));
        $status  = in_array($status, ['ACTIVE', 'FROZEN'], true) ? $status : null;

        $page = $service->accounts($search, $status, $request->page());

        return $this->view('admin/wallet/index', [
            'title'     => 'کیف پول',
            'rows'      => $page['data'],
            'page'      => $page['page'],
            'lastPage'  => $page['last_page'],
            'total'     => $page['total'],
            'totals'    => $service->totals(),
            'movement'  => $service->movement(30),
            'customers' => $service->customerOptions(),
            'filters'   => ['search' => $search, 'status' => $status],
            'canAdjust' => can('finance.create'),
        ]);
    }

    /** Drill-down: one customer's wallet and its full movement history. */
    public function show(Request $request, string $id): Response
    {
        $this->authorize('finance.view');

        $service  = new WalletLedgerService();
        $customer = $service->customer((int)$id);
        if ($customer === null) {
            $this->notFound('مشتری موردنظر یافت نشد.');
        }

        return $this->view('admin/wallet/show', [
            'title'     => 'کیف پول ' . trim((string)$customer['first_name'] . ' ' . (string)$customer['last_name']),
            'customer'  => $customer,
            'history'   => $service->history((int)$customer['id']),
            'canAdjust' => can('finance.create'),
        ]);
    }

    /**
     * Manual top-up / deduction. One transaction row + one balance update,
     * atomically, or neither.
     */
    public function adjust(Request $request): Response
    {
        $this->authorize('finance.create');

        $data = Validator::validate($request->all(), [
            'customer_id' => 'required|int|exists:customers,id',
            'direction'   => 'required|in:CREDIT,DEBIT',
            'amount'      => 'required|numeric|min:1',
            'description' => 'required|string|max:200',
        ], [
            'customer_id' => 'مشتری',
            'direction'   => 'نوع تغییر',
            'amount'      => 'مبلغ',
            'description' => 'شرح',
        ]);

        $customerId  = (int)$data['customer_id'];
        $amount      = round((float)$data['amount'], 2);
        $description = (string)$data['description'];

        $payments = new PaymentService();
        $balance  = $data['direction'] === 'CREDIT'
            ? $payments->creditWallet($customerId, $amount, $description, 'manual_adjustment', $this->userId())
            : $payments->debitWallet($customerId, $amount, $description, 'manual_adjustment', $this->userId());

        AuditService::log('wallet_adjusted', 'wallet_accounts', $customerId, null, [
            'direction'   => $data['direction'],
            'amount'      => $amount,
            'balance'     => $balance,
            'description' => $description,
        ]);

        return $this->redirect(
            '/admin/wallet/' . $customerId,
            'success',
            'کیف پول بروزرسانی شد. موجودی جدید: ' . money($balance)
        );
    }
}
