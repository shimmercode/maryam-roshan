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
 * نظرات و امتیازها — /admin/reputation
 *
 * Every review the salon has received, what it was about (service, specialist,
 * appointment), and the salon's own published answers. Averages are computed by
 * SQL over the real `reviews` rows; staff.rating is deliberately NOT used as a
 * source here because it is a cached column maintained elsewhere.
 */
final class ReputationController extends BaseController
{
    private const STATUSES = [
        'PENDING'  => 'در انتظار بررسی',
        'APPROVED' => 'منتشر شده',
        'REJECTED' => 'رد شده',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $db = Database::instance();

        $filters = [
            'rating'   => $request->int('rating'),
            'staff_id' => $request->int('staff_id'),
            'status'   => $request->str('status'),
        ];
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }

        $where  = '1 = 1';
        $params = [];
        if ($filters['rating'] !== null && $filters['rating'] > 0) {
            $where .= ' AND r.rating = :rt';
            $params['rt'] = $filters['rating'];
        }
        if ($filters['staff_id'] !== null && $filters['staff_id'] > 0) {
            $where .= ' AND r.staff_id = :st';
            $params['st'] = $filters['staff_id'];
        }
        if ($filters['status'] !== '') {
            $where .= ' AND r.status = :ss';
            $params['ss'] = $filters['status'];
        }

        $page    = $request->page();
        $perPage = $request->perPage();

        $total = (int)$db->scalar("SELECT COUNT(*) FROM reviews r WHERE {$where}", $params);

        $reviews = $db->select(
            "SELECT r.id, r.rating, r.title, r.comment, r.status, r.is_public, r.created_at,
                    r.customer_id, r.staff_id, r.service_id, r.appointment_id,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
                    CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.color AS staff_color,
                    sv.name AS service_name, b.name AS branch_name,
                    a.code AS appointment_code,
                    (SELECT COUNT(*) FROM review_replies rr WHERE rr.review_id = r.id) AS reply_count
               FROM reviews r
               LEFT JOIN customers c ON c.id = r.customer_id
               LEFT JOIN staff s ON s.id = r.staff_id
               LEFT JOIN services sv ON sv.id = r.service_id
               LEFT JOIN branches b ON b.id = r.branch_id
               LEFT JOIN appointments a ON a.id = r.appointment_id
              WHERE {$where}
              ORDER BY r.created_at DESC, r.id DESC
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );

        $replies = [];
        if ($reviews !== []) {
            $ids = implode(',', array_map(static fn ($r) => (int)$r['id'], $reviews));
            foreach ($db->select(
                "SELECT rr.id, rr.review_id, rr.reply, rr.created_at,
                        CONCAT(u.first_name, ' ', u.last_name) AS author
                   FROM review_replies rr
                   LEFT JOIN users u ON u.id = rr.user_id
                  WHERE rr.review_id IN ({$ids})
                  ORDER BY rr.created_at"
            ) as $row) {
                $replies[(int)$row['review_id']][] = $row;
            }
        }

        $overall = $db->selectOne(
            "SELECT COUNT(*) AS total, AVG(rating) AS avg_rating,
                    SUM(rating >= 4) AS positives, SUM(rating <= 2) AS negatives,
                    SUM(status = 'PENDING') AS pending,
                    SUM(status = 'APPROVED' AND is_public = 1) AS published
               FROM reviews"
        ) ?? [];

        $perStaff = $db->select(
            "SELECT s.id, s.first_name, s.last_name, s.color, s.job_title,
                    COUNT(r.id) AS reviews, AVG(r.rating) AS avg_rating,
                    SUM(r.rating <= 2) AS negatives
               FROM staff s
               JOIN reviews r ON r.staff_id = s.id
              WHERE s.deleted_at IS NULL
              GROUP BY s.id, s.first_name, s.last_name, s.color, s.job_title
              ORDER BY avg_rating DESC, reviews DESC"
        );

        $distribution = $db->select(
            'SELECT rating, COUNT(*) AS n FROM reviews GROUP BY rating ORDER BY rating DESC'
        );

        return $this->view('admin/reputation/index', [
            'title'        => 'نظرات و امتیازها',
            'reviews'      => $reviews,
            'replies'      => $replies,
            'overall'      => $overall,
            'perStaff'     => $perStaff,
            'distribution' => $distribution,
            'statuses'     => self::STATUSES,
            'filters'      => $filters,
            'staff'        => $db->select(
                "SELECT id, first_name, last_name FROM staff WHERE deleted_at IS NULL ORDER BY first_name"
            ),
            'page'     => $page,
            'lastPage' => max(1, (int)ceil($total / $perPage)),
            'total'    => $total,
            'query'    => array_filter([
                'rating' => $filters['rating'], 'staff_id' => $filters['staff_id'], 'status' => $filters['status'],
            ], static fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    /** Publish the salon's answer — a real review_replies row. */
    public function reply(Request $request, string $id): Response
    {
        $this->authorize('reviews.manage');
        CrmSchemaService::ensure();

        $review = $this->review((int)$id);
        $data   = Validator::validate(
            ['reply' => $request->str('reply')],
            ['reply' => 'required|string|max:1000'],
            ['reply' => 'متن پاسخ']
        );

        $replyId = Database::instance()->insert('review_replies', [
            'review_id' => (int)$review['id'],
            'user_id'   => $this->userId(),
            'reply'     => $data['reply'],
        ]);
        AuditService::log('review_replied', 'review_replies', $replyId, null, ['review_id' => (int)$review['id']]);

        return $this->back('success', 'پاسخ شما ثبت شد.');
    }

    /** Publish / hide / reject one review. */
    public function status(Request $request, string $id): Response
    {
        $this->authorize('reviews.manage');
        CrmSchemaService::ensure();

        $review = $this->review((int)$id);
        $action = $request->str('action');

        [$status, $public, $message] = match ($action) {
            'publish' => ['APPROVED', 1, 'نظر منتشر شد.'],
            'hide'    => [(string)$review['status'], 0, 'نظر از سایت پنهان شد.'],
            'reject'  => ['REJECTED', 0, 'نظر رد شد.'],
            'pending' => ['PENDING', 0, 'نظر به حالت بررسی بازگشت.'],
            default   => ['', 0, ''],
        };
        if ($status === '') {
            return $this->back('error', 'عملیات درخواستی معتبر نیست.');
        }

        Database::instance()->update(
            'reviews',
            ['status' => $status, 'is_public' => $public],
            'id = :r',
            ['r' => (int)$review['id']]
        );
        AuditService::log('review_status_changed', 'reviews', (int)$review['id'], $review, [
            'status' => $status, 'is_public' => $public,
        ]);

        return $this->back('success', $message);
    }

    /* ------------------------------------------------------------------ */

    private function review(int $id): array
    {
        $row = Database::instance()->selectOne(
            'SELECT id, rating, status, is_public, customer_id, staff_id FROM reviews WHERE id = :r',
            ['r' => $id]
        );
        if ($row === null) {
            $this->notFound('نظر موردنظر یافت نشد.');
        }
        return $row;
    }
}
