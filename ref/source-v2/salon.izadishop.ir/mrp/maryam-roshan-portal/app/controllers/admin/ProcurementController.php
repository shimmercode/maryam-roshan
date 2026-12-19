<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\InventoryService;
use App\Validators\Validator;

/**
 * درخواست خرید — /admin/procurement
 *
 * The whole purchase cycle: raise a purchase order with line items against a
 * supplier, move it to ORDERED, then receive the goods. Receiving never
 * touches the tables by hand — it calls InventoryService::receivePurchaseOrder(),
 * which writes goods_receipts, raises inventory and appends the matching
 * inventory_transactions rows inside a single transaction, so the three can
 * never drift apart.
 */
final class ProcurementController extends BaseController
{
    public const STATUSES = [
        'DRAFT'     => 'پیش‌نویس',
        'ORDERED'   => 'سفارش داده شده',
        'PARTIAL'   => 'دریافت جزئی',
        'RECEIVED'  => 'دریافت شده',
        'CANCELLED' => 'لغو شده',
    ];

    /** Orders that still need someone to act. */
    private const OPEN = "('DRAFT','ORDERED','PARTIAL')";

    public function index(Request $request): Response
    {
        $this->authorize('inventory.view');

        $db  = Database::instance();
        $now = date('Y-m-d H:i:s');

        $filters = [
            'status'   => strtoupper($request->str('status')),
            'supplier' => $request->int('supplier'),
            'search'   => trim($request->str('search')),
        ];
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }

        $where  = '1 = 1';
        $params = ['now1' => $now];
        if ($filters['status'] !== '') {
            $where .= ' AND po.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['supplier'] !== null && $filters['supplier'] > 0) {
            $where .= ' AND po.supplier_id = :sup';
            $params['sup'] = $filters['supplier'];
        }
        if ($filters['search'] !== '') {
            $where .= ' AND (po.po_number LIKE :q1 OR s.name LIKE :q2)';
            $like = '%' . $filters['search'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null) {
            $where .= ' AND po.branch_id = :br';
            $params['br'] = $scoped;
        }

        $page    = $request->page();
        $perPage = $request->perPage();
        $total   = (int)$db->scalar(
            "SELECT COUNT(*) FROM purchase_orders po JOIN suppliers s ON s.id = po.supplier_id WHERE {$where}",
            array_diff_key($params, ['now1' => null])
        );

        $orders = $db->select(
            "SELECT po.id, po.po_number, po.supplier_id, po.branch_id, po.order_date, po.expected_date,
                    po.subtotal, po.tax_amount, po.total, po.status, po.notes, po.created_at,
                    s.name AS supplier_name, s.phone AS supplier_phone,
                    b.name AS branch_name,
                    CONCAT(u.first_name, ' ', u.last_name) AS creator_name,
                    (SELECT COUNT(*) FROM purchase_order_items i WHERE i.po_id = po.id) AS line_count,
                    (SELECT COALESCE(SUM(i2.quantity), 0) FROM purchase_order_items i2 WHERE i2.po_id = po.id) AS ordered_qty,
                    (SELECT COALESCE(SUM(i3.received_quantity), 0) FROM purchase_order_items i3 WHERE i3.po_id = po.id) AS received_qty,
                    (SELECT COUNT(*) FROM goods_receipts g WHERE g.po_id = po.id) AS receipt_count,
                    TIMESTAMPDIFF(DAY, po.created_at, :now1) AS age_days
               FROM purchase_orders po
               JOIN suppliers s ON s.id = po.supplier_id
               LEFT JOIN branches b ON b.id = po.branch_id
               LEFT JOIN users u ON u.id = po.created_by
              WHERE {$where}
              ORDER BY FIELD(po.status,'DRAFT','ORDERED','PARTIAL','RECEIVED','CANCELLED'), po.order_date DESC, po.id DESC
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'DRAFT') AS draft_count,
                    SUM(status = 'ORDERED') AS ordered_count,
                    SUM(status = 'PARTIAL') AS partial_count,
                    SUM(status = 'RECEIVED') AS received_count,
                    COALESCE(SUM(CASE WHEN status IN " . self::OPEN . " THEN total ELSE 0 END), 0) AS open_value,
                    COALESCE(SUM(CASE WHEN status <> 'CANCELLED' THEN total ELSE 0 END), 0) AS total_value
               FROM purchase_orders"
        ) ?? [];

        return $this->view('admin/procurement/index', [
            'title'     => 'درخواست خرید',
            'orders'    => $orders,
            'statuses'  => self::STATUSES,
            'filters'   => $filters,
            'suppliers' => $this->suppliers(),
            'summary'   => $summary,
            'page'      => $page,
            'lastPage'  => max(1, (int)ceil($total / $perPage)),
            'total'     => $total,
            'query'     => array_filter([
                'status' => $filters['status'], 'supplier' => $filters['supplier'], 'search' => $filters['search'],
            ], static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('inventory.manage');

        $db = Database::instance();

        return $this->view('admin/procurement/create', [
            'title'     => 'ثبت سفارش خرید',
            'suppliers' => $this->suppliers(true),
            'branches'  => $this->branches(),
            'products'  => $db->select(
                "SELECT id, sku, name, unit, purchase_price FROM products
                  WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
            ),
            'scopedBranchId' => $this->scopedBranchId(),
        ]);
    }

    /** Create a PO together with its line items; totals come from the lines. */
    public function store(Request $request): Response
    {
        $this->authorize('inventory.manage');

        $db   = Database::instance();
        $data = Validator::validate(
            [
                'supplier_id'   => $request->int('supplier_id'),
                'branch_id'     => $request->int('branch_id'),
                'order_date'    => $request->str('order_date'),
                'expected_date' => $request->str('expected_date'),
                'tax_rate'      => $request->str('tax_rate', '0'),
                'notes'         => $request->str('notes'),
            ],
            [
                'supplier_id'   => 'required|int|exists:suppliers,id',
                'branch_id'     => 'required|int|exists:branches,id',
                'order_date'    => 'required|date',
                'expected_date' => 'nullable|date',
                'tax_rate'      => 'nullable|numeric|min:0|max:100',
                'notes'         => 'nullable|string|max:255',
            ],
            [
                'supplier_id'   => 'تأمین‌کننده',
                'branch_id'     => 'شعبه',
                'order_date'    => 'تاریخ سفارش',
                'expected_date' => 'تاریخ تحویل موردانتظار',
                'tax_rate'      => 'درصد مالیات',
                'notes'         => 'توضیحات',
            ]
        );

        $scoped = $this->scopedBranchId();
        if ($scoped !== null && (int)$data['branch_id'] !== $scoped) {
            return $this->back('error', 'فقط برای شعبهٔ خودتان می‌توانید سفارش ثبت کنید.');
        }

        $lines = $this->lines($request);
        if ($lines === []) {
            return $this->back('error', 'دست‌کم یک ردیف کالا با مقدار معتبر لازم است.');
        }

        $subtotal = 0.0;
        foreach ($lines as $l) {
            $subtotal += $l['quantity'] * $l['unit_price'];
        }
        $taxRate = (float)($data['tax_rate'] ?? 0);
        $tax     = round($subtotal * $taxRate / 100, 2);

        $poId = $db->transaction(function () use ($db, $data, $lines, $subtotal, $tax): int {
            $id = $db->insert('purchase_orders', [
                'po_number'     => $this->nextPoNumber(),
                'supplier_id'   => (int)$data['supplier_id'],
                'branch_id'     => (int)$data['branch_id'],
                'order_date'    => $data['order_date'],
                'expected_date' => $data['expected_date'] ?: null,
                'subtotal'      => number_format($subtotal, 2, '.', ''),
                'tax_amount'    => number_format($tax, 2, '.', ''),
                'total'         => number_format($subtotal + $tax, 2, '.', ''),
                'status'        => 'DRAFT',
                'notes'         => $data['notes'] ?: null,
                'created_by'    => $this->userId(),
            ]);
            foreach ($lines as $l) {
                $db->insert('purchase_order_items', [
                    'po_id'      => $id,
                    'product_id' => $l['product_id'],
                    'quantity'   => number_format($l['quantity'], 3, '.', ''),
                    'unit_price' => number_format($l['unit_price'], 2, '.', ''),
                    'total'      => number_format($l['quantity'] * $l['unit_price'], 2, '.', ''),
                ]);
            }
            return $id;
        });

        AuditService::log('purchase_order_created', 'purchase_orders', $poId, null, [
            'supplier_id' => (int)$data['supplier_id'],
            'lines'       => count($lines),
            'total'       => $subtotal + $tax,
        ]);

        return $this->redirect('/admin/procurement/' . $poId, 'success', 'سفارش خرید ثبت شد.');
    }

    public function show(Request $request, string $id): Response
    {
        $this->authorize('inventory.view');

        $db    = Database::instance();
        $order = $db->selectOne(
            "SELECT po.*, s.name AS supplier_name, s.contact_name, s.phone AS supplier_phone,
                    s.email AS supplier_email, s.address AS supplier_address,
                    b.name AS branch_name,
                    CONCAT(u.first_name, ' ', u.last_name) AS creator_name
               FROM purchase_orders po
               JOIN suppliers s ON s.id = po.supplier_id
               LEFT JOIN branches b ON b.id = po.branch_id
               LEFT JOIN users u ON u.id = po.created_by
              WHERE po.id = :p",
            ['p' => (int)$id]
        );
        if ($order === null) {
            $this->notFound('سفارش خرید موردنظر یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null && (int)$order['branch_id'] !== $scoped) {
            $this->notFound('سفارش خرید موردنظر یافت نشد.');
        }

        $items = $db->select(
            "SELECT i.id, i.product_id, i.quantity, i.received_quantity, i.unit_price, i.total,
                    p.name AS product_name, p.sku, p.unit,
                    COALESCE((SELECT inv.quantity FROM inventory inv
                               WHERE inv.product_id = i.product_id AND inv.branch_id = :b), 0) AS on_hand
               FROM purchase_order_items i
               JOIN products p ON p.id = i.product_id
              WHERE i.po_id = :p
              ORDER BY i.id",
            ['p' => (int)$order['id'], 'b' => (int)$order['branch_id']]
        );

        $receipts = $db->select(
            "SELECT g.id, g.receipt_number, g.received_at, g.notes,
                    CONCAT(u.first_name, ' ', u.last_name) AS receiver_name,
                    (SELECT COALESCE(SUM(t.quantity), 0) FROM inventory_transactions t
                      WHERE t.reference_type = 'goods_receipt' AND t.reference_id = g.id) AS received_qty
               FROM goods_receipts g
               LEFT JOIN users u ON u.id = g.received_by
              WHERE g.po_id = :p
              ORDER BY g.received_at DESC, g.id DESC",
            ['p' => (int)$order['id']]
        );

        $movements = $db->select(
            "SELECT t.id, t.type, t.quantity, t.balance_after, t.unit_cost, t.note, t.created_at,
                    p.name AS product_name, p.unit,
                    CONCAT(u.first_name, ' ', u.last_name) AS user_name
               FROM inventory_transactions t
               JOIN products p ON p.id = t.product_id
               LEFT JOIN users u ON u.id = t.created_by
              WHERE t.reference_type = 'goods_receipt'
                AND t.reference_id IN (SELECT g.id FROM goods_receipts g WHERE g.po_id = :p)
              ORDER BY t.id DESC",
            ['p' => (int)$order['id']]
        );

        return $this->view('admin/procurement/show', [
            'title'     => 'سفارش خرید ' . $order['po_number'],
            'order'     => $order,
            'items'     => $items,
            'receipts'  => $receipts,
            'movements' => $movements,
            'statuses'  => self::STATUSES,
        ]);
    }

    /** Move a draft to ORDERED, or cancel an order that has no receipt yet. */
    public function status(Request $request, string $id): Response
    {
        $this->authorize('inventory.manage');

        $db     = Database::instance();
        $order  = $this->order((int)$id);
        $status = strtoupper($request->str('status'));

        if (!in_array($status, ['ORDERED', 'CANCELLED'], true)) {
            return $this->back('error', 'تغییر وضعیت درخواست‌شده مجاز نیست.');
        }
        if ($status === 'ORDERED' && $order['status'] !== 'DRAFT') {
            return $this->back('error', 'تنها سفارش پیش‌نویس را می‌توان ارسال کرد.');
        }
        if ($status === 'CANCELLED') {
            if (in_array($order['status'], ['RECEIVED', 'CANCELLED'], true)) {
                return $this->back('error', 'این سفارش قابل لغو نیست.');
            }
            $receipts = (int)$db->scalar('SELECT COUNT(*) FROM goods_receipts WHERE po_id = :p', ['p' => (int)$order['id']]);
            if ($receipts > 0) {
                return $this->back('error', 'برای این سفارش رسید کالا ثبت شده و لغو آن ممکن نیست.');
            }
        }

        $db->update('purchase_orders', ['status' => $status], 'id = :p', ['p' => (int)$order['id']]);
        AuditService::log('purchase_order_status_changed', 'purchase_orders', (int)$order['id'], $order, ['status' => $status]);

        return $this->back('success', 'وضعیت سفارش به «' . self::STATUSES[$status] . '» تغییر کرد.');
    }

    /**
     * رسید کالا — goods_receipts + inventory + inventory_transactions, all in
     * one transaction owned by InventoryService.
     */
    public function receive(Request $request, string $id): Response
    {
        $this->authorize('inventory.manage');

        $db    = Database::instance();
        $order = $this->order((int)$id);
        if (in_array($order['status'], ['RECEIVED', 'CANCELLED'], true)) {
            return $this->back('error', 'این سفارش قابل دریافت نیست.');
        }

        $quantities = $request->arr('quantity');
        $lines      = [];
        foreach ($quantities as $itemId => $qty) {
            $qty = is_numeric($qty) ? (float)$qty : 0.0;
            if ($qty <= 0) {
                continue;
            }
            $item = $db->selectOne(
                'SELECT id, quantity, received_quantity FROM purchase_order_items WHERE id = :i AND po_id = :p',
                ['i' => (int)$itemId, 'p' => (int)$order['id']]
            );
            if ($item === null) {
                continue;
            }
            $outstanding = (float)$item['quantity'] - (float)$item['received_quantity'];
            if ($outstanding <= 0) {
                continue;
            }
            $lines[] = ['item_id' => (int)$item['id'], 'quantity' => min($qty, $outstanding)];
        }

        if ($lines === []) {
            return $this->back('error', 'مقدار معتبری برای دریافت وارد نشده است.');
        }

        try {
            $receiptId = (new InventoryService($db))->receivePurchaseOrder(
                (int)$order['id'],
                $lines,
                $request->str('notes') !== '' ? $request->str('notes') : null
            );
        } catch (BusinessException $e) {
            return $this->back('error', $e->getMessage());
        }

        AuditService::log('goods_receipt_created', 'goods_receipts', $receiptId, null, [
            'po_id' => (int)$order['id'],
            'lines' => $lines,
        ]);

        return $this->redirect('/admin/procurement/' . (int)$order['id'], 'success', 'رسید کالا ثبت و موجودی انبار افزوده شد.');
    }

    /* ================================================================== */

    /** @return array<int, array{product_id:int, quantity:float, unit_price:float}> */
    private function lines(Request $request): array
    {
        $products = $request->arr('product_id');
        $quantity = $request->arr('quantity');
        $price    = $request->arr('unit_price');

        $lines = [];
        foreach ($products as $i => $productId) {
            $productId = (int)$productId;
            $qty       = isset($quantity[$i]) && is_numeric($quantity[$i]) ? (float)$quantity[$i] : 0.0;
            $unit      = isset($price[$i]) && is_numeric($price[$i]) ? (float)$price[$i] : 0.0;
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $exists = Database::instance()->scalar(
                'SELECT id FROM products WHERE id = :p AND deleted_at IS NULL',
                ['p' => $productId]
            );
            if ($exists === null) {
                continue;
            }
            $lines[] = ['product_id' => $productId, 'quantity' => $qty, 'unit_price' => max(0.0, $unit)];
        }
        return $lines;
    }

    private function nextPoNumber(): string
    {
        $db = Database::instance();
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'PO-' . date('ymd') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            if ($db->scalar('SELECT id FROM purchase_orders WHERE po_number = :n', ['n' => $candidate]) === null) {
                return $candidate;
            }
        }
        return 'PO-' . date('ymdHis');
    }

    private function order(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM purchase_orders WHERE id = :p', ['p' => $id]);
        if ($row === null) {
            $this->notFound('سفارش خرید موردنظر یافت نشد.');
        }
        $scoped = $this->scopedBranchId();
        if ($scoped !== null && (int)$row['branch_id'] !== $scoped) {
            $this->notFound('سفارش خرید موردنظر یافت نشد.');
        }
        return $row;
    }

    private function suppliers(bool $activeOnly = false): array
    {
        $sql = 'SELECT id, name, status FROM suppliers';
        if ($activeOnly) {
            $sql .= " WHERE status = 'ACTIVE'";
        }
        return Database::instance()->select($sql . ' ORDER BY name');
    }

    private function branches(): array
    {
        return Database::instance()->select(
            "SELECT id, name FROM branches WHERE deleted_at IS NULL AND status = 'ACTIVE' ORDER BY name"
        );
    }
}
