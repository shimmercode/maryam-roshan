<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Validators\Validator;

/**
 * تأمین‌کنندگان — /admin/suppliers
 *
 * The supplier directory. Every figure on the page is read back from the
 * purchase cycle itself: "تعداد سفارش" counts purchase_orders rows, "مبلغ
 * خرید" sums the totals of the orders that were not cancelled, and "کالاهای
 * تأمین‌شده" counts the distinct products that ever appeared on one of this
 * supplier's order lines. A supplier with no orders shows zeros, never a
 * placeholder.
 */
final class SupplierController extends BaseController
{
    public const STATUSES = [
        'ACTIVE'   => 'فعال',
        'INACTIVE' => 'غیرفعال',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('inventory.view');

        $db = Database::instance();

        $filters = [
            'status' => $request->str('status'),
            'search' => trim($request->str('search')),
        ];
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }

        $where  = '1 = 1';
        $params = [];
        if ($filters['status'] !== '') {
            $where .= ' AND s.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['search'] !== '') {
            $where .= ' AND (s.name LIKE :q1 OR s.contact_name LIKE :q2 OR s.phone LIKE :q3 OR s.email LIKE :q4)';
            $like = '%' . $filters['search'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $page    = $request->page();
        $perPage = $request->perPage();
        $total   = (int)$db->scalar("SELECT COUNT(*) FROM suppliers s WHERE {$where}", $params);

        $suppliers = $db->select(
            "SELECT s.id, s.name, s.contact_name, s.phone, s.email, s.address, s.balance,
                    s.status, s.created_at,
                    (SELECT COUNT(*) FROM purchase_orders po WHERE po.supplier_id = s.id) AS order_count,
                    (SELECT COUNT(*) FROM purchase_orders po2
                      WHERE po2.supplier_id = s.id AND po2.status IN ('DRAFT','ORDERED','PARTIAL')) AS open_orders,
                    (SELECT COALESCE(SUM(po3.total), 0) FROM purchase_orders po3
                      WHERE po3.supplier_id = s.id AND po3.status <> 'CANCELLED') AS purchased_total,
                    (SELECT MAX(po4.order_date) FROM purchase_orders po4
                      WHERE po4.supplier_id = s.id) AS last_order_date,
                    (SELECT COUNT(DISTINCT poi.product_id)
                       FROM purchase_order_items poi
                       JOIN purchase_orders po5 ON po5.id = poi.po_id
                      WHERE po5.supplier_id = s.id) AS product_count
               FROM suppliers s
              WHERE {$where}
              ORDER BY s.status, s.name
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );

        // The named products behind product_count, for the row's second line.
        $productsBySupplier = [];
        if ($suppliers !== []) {
            $ids = implode(',', array_map(static fn ($s) => (int)$s['id'], $suppliers));
            foreach ($db->select(
                "SELECT po.supplier_id, p.id AS product_id, p.name
                   FROM purchase_order_items poi
                   JOIN purchase_orders po ON po.id = poi.po_id
                   JOIN products p ON p.id = poi.product_id
                  WHERE po.supplier_id IN ({$ids})
                  GROUP BY po.supplier_id, p.id, p.name
                  ORDER BY p.name"
            ) as $row) {
                $productsBySupplier[(int)$row['supplier_id']][] = (string)$row['name'];
            }
        }

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'ACTIVE') AS active_count,
                    COALESCE(SUM(balance), 0) AS balance_total
               FROM suppliers"
        ) ?? [];

        $purchased = $db->selectOne(
            "SELECT COALESCE(SUM(total), 0) AS purchased,
                    COUNT(*) AS orders
               FROM purchase_orders WHERE status <> 'CANCELLED'"
        ) ?? [];

        return $this->view('admin/suppliers/index', [
            'title'     => 'تأمین‌کنندگان',
            'suppliers' => $suppliers,
            'products'  => $productsBySupplier,
            'statuses'  => self::STATUSES,
            'filters'   => $filters,
            'summary'   => $summary,
            'purchased' => $purchased,
            'page'      => $page,
            'lastPage'  => max(1, (int)ceil($total / $perPage)),
            'total'     => $total,
            'query'     => array_filter($filters, static fn ($v) => $v !== ''),
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('inventory.manage');

        $data = $this->validated($request);
        $id   = Database::instance()->insert('suppliers', $data);
        AuditService::log('supplier_created', 'suppliers', $id, null, $data);

        return $this->redirect('/admin/suppliers', 'success', 'تأمین‌کننده «' . $data['name'] . '» ثبت شد.');
    }

    public function update(Request $request, string $id): Response
    {
        $this->authorize('inventory.manage');

        $db       = Database::instance();
        $supplier = $this->supplier((int)$id);
        $data     = $this->validated($request);

        $db->update('suppliers', $data, 'id = :s', ['s' => (int)$supplier['id']]);
        AuditService::log('supplier_updated', 'suppliers', (int)$supplier['id'], $supplier, $data);

        return $this->redirect('/admin/suppliers', 'success', 'اطلاعات تأمین‌کننده به‌روزرسانی شد.');
    }

    /** Activate / deactivate — suppliers are never hard-deleted. */
    public function status(Request $request, string $id): Response
    {
        $this->authorize('inventory.manage');

        $supplier = $this->supplier((int)$id);
        $status   = strtoupper($request->str('status'));
        if (!array_key_exists($status, self::STATUSES)) {
            return $this->back('error', 'وضعیت انتخاب‌شده معتبر نیست.');
        }

        Database::instance()->update('suppliers', ['status' => $status], 'id = :s', ['s' => (int)$supplier['id']]);
        AuditService::log('supplier_status_changed', 'suppliers', (int)$supplier['id'], $supplier, ['status' => $status]);

        return $this->back('success', 'وضعیت تأمین‌کننده به «' . self::STATUSES[$status] . '» تغییر کرد.');
    }

    /* ================================================================== */

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = Validator::validate(
            [
                'name'         => $request->str('name'),
                'contact_name' => $request->str('contact_name'),
                'phone'        => $request->str('phone'),
                'email'        => $request->str('email'),
                'address'      => $request->str('address'),
                'status'       => strtoupper($request->str('status', 'ACTIVE')),
            ],
            [
                'name'         => 'required|string|max:120',
                'contact_name' => 'nullable|string|max:100',
                'phone'        => 'nullable|string|max:20',
                'email'        => 'nullable|email|max:150',
                'address'      => 'nullable|string|max:255',
                'status'       => 'required|in:ACTIVE,INACTIVE',
            ],
            [
                'name'         => 'نام تأمین‌کننده',
                'contact_name' => 'نام رابط',
                'phone'        => 'تلفن',
                'email'        => 'ایمیل',
                'address'      => 'نشانی',
                'status'       => 'وضعیت',
            ]
        );

        foreach (['contact_name', 'phone', 'email', 'address'] as $k) {
            if (($data[$k] ?? '') === '') {
                $data[$k] = null;
            }
        }
        return $data;
    }

    private function supplier(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM suppliers WHERE id = :s', ['s' => $id]);
        if ($row === null) {
            $this->notFound('تأمین‌کننده موردنظر یافت نشد.');
        }
        return $row;
    }
}
