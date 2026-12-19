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
 * قالب‌های پیام — /admin/templates
 *
 * CRUD over message_templates. The `{variable}` placeholders a template uses
 * are parsed out of its own body (and subject) rather than trusted from the
 * `variables` column, so the documented list can never drift from the text.
 * "استفاده در کمپین" counts real campaigns rows pointing at the template.
 */
final class TemplateController extends BaseController
{
    public const CHANNELS = [
        'SMS'   => 'پیامک',
        'EMAIL' => 'ایمیل',
        'INAPP' => 'درون‌برنامه‌ای',
    ];

    public const STATUSES = [
        'ACTIVE'   => 'فعال',
        'INACTIVE' => 'غیرفعال',
    ];

    /**
     * Sample values used by the preview. Every key is a placeholder this salon
     * actually uses in its reminder / campaign texts.
     */
    public const SAMPLES = [
        // The three short names below are the ones the campaign sender in
        // MarketingController already substitutes, so the seeded templates
        // preview correctly too.
        'name'             => 'مریم احمدی',
        'first'            => 'مریم',
        'salon'            => 'سالن زیبایی مریم روشن',
        'customer_name'    => 'مریم احمدی',
        'first_name'       => 'مریم',
        'salon_name'       => 'سالن زیبایی مریم روشن',
        'branch_name'      => 'شعبهٔ مرکزی',
        'staff_name'       => 'سارا رضایی',
        'service_name'     => 'کراتینه مو',
        'date'             => '۱۴۰۵/۰۶/۲۳',
        'time'             => '۱۶:۳۰',
        'code'             => 'APT-10428',
        'amount'           => '۲٬۴۵۰٬۰۰۰ تومان',
        'invoice_number'   => 'INV-14050623-0031',
        'points'           => '۳۲۰',
        'discount_percent' => '۱۵',
        'link'             => 'https://maryamroshan.com/booking',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('marketing.view');

        $db = Database::instance();

        $filters = [
            'channel' => strtoupper($request->str('channel')),
            'status'  => strtoupper($request->str('status')),
            'search'  => trim($request->str('search')),
        ];
        if (!array_key_exists($filters['channel'], self::CHANNELS)) {
            $filters['channel'] = '';
        }
        if (!array_key_exists($filters['status'], self::STATUSES)) {
            $filters['status'] = '';
        }

        $where  = '1 = 1';
        $params = [];
        if ($filters['channel'] !== '') {
            $where .= ' AND t.channel = :ch';
            $params['ch'] = $filters['channel'];
        }
        if ($filters['status'] !== '') {
            $where .= ' AND t.status = :st';
            $params['st'] = $filters['status'];
        }
        if ($filters['search'] !== '') {
            $where .= ' AND (t.name LIKE :q1 OR t.code LIKE :q2 OR t.body LIKE :q3)';
            $like = '%' . $filters['search'] . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $templates = $db->select(
            "SELECT t.id, t.code, t.name, t.channel, t.subject, t.body, t.variables, t.status,
                    (SELECT COUNT(*) FROM campaigns c WHERE c.template_id = t.id) AS campaign_count,
                    (SELECT COALESCE(SUM(c2.sent_count), 0) FROM campaigns c2 WHERE c2.template_id = t.id) AS sent_total
               FROM message_templates t
              WHERE {$where}
              ORDER BY t.status, t.channel, t.name",
            $params
        );

        foreach ($templates as $i => $t) {
            $templates[$i]['placeholders'] = self::placeholders((string)$t['body'] . ' ' . (string)($t['subject'] ?? ''));
            $templates[$i]['preview']      = self::render((string)$t['body']);
            $templates[$i]['length']       = mb_strlen((string)$t['body']);
        }

        $summary = $db->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'ACTIVE') AS active_count,
                    SUM(channel = 'SMS') AS sms_count,
                    SUM(channel = 'EMAIL') AS email_count
               FROM message_templates"
        ) ?? [];

        $campaignUse = (int)$db->scalar('SELECT COUNT(*) FROM campaigns WHERE template_id IS NOT NULL');

        return $this->view('admin/templates/index', [
            'title'       => 'قالب‌های پیام',
            'templates'   => $templates,
            'channels'    => self::CHANNELS,
            'statuses'    => self::STATUSES,
            'filters'     => $filters,
            'summary'     => $summary,
            'campaignUse' => $campaignUse,
            'samples'     => self::SAMPLES,
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('marketing.manage');

        $data = Validator::validate(
            [
                'code'    => strtoupper(str_replace([' ', '-'], '_', $request->str('code'))),
                'name'    => $request->str('name'),
                'channel' => strtoupper($request->str('channel', 'SMS')),
                'subject' => $request->str('subject'),
                'body'    => $request->str('body'),
                'status'  => strtoupper($request->str('status', 'ACTIVE')),
            ],
            [
                'code'    => 'required|string|max:60|regex:/^[A-Z][A-Z0-9_]*$/|unique:message_templates,code',
                'name'    => 'required|string|max:120',
                'channel' => 'required|in:SMS,EMAIL,INAPP',
                'subject' => 'nullable|string|max:180',
                'body'    => 'required|string|max:4000',
                'status'  => 'required|in:ACTIVE,INACTIVE',
            ],
            $this->labels()
        );

        $data['subject']   = ($data['subject'] ?? '') !== '' ? $data['subject'] : null;
        $data['variables'] = $this->variableColumn((string)$data['body'], (string)($data['subject'] ?? ''));

        $id = Database::instance()->insert('message_templates', $data);
        AuditService::log('message_template_created', 'message_templates', $id, null, $data);

        return $this->redirect('/admin/templates', 'success', 'قالب «' . $data['name'] . '» ثبت شد.');
    }

    public function update(Request $request, string $id): Response
    {
        $this->authorize('marketing.manage');

        $db       = Database::instance();
        $template = $this->template((int)$id);

        $data = Validator::validate(
            [
                'name'    => $request->str('name'),
                'channel' => strtoupper($request->str('channel', (string)$template['channel'])),
                'subject' => $request->str('subject'),
                'body'    => $request->str('body'),
                'status'  => strtoupper($request->str('status', (string)$template['status'])),
            ],
            [
                'name'    => 'required|string|max:120',
                'channel' => 'required|in:SMS,EMAIL,INAPP',
                'subject' => 'nullable|string|max:180',
                'body'    => 'required|string|max:4000',
                'status'  => 'required|in:ACTIVE,INACTIVE',
            ],
            $this->labels()
        );

        $data['subject']   = ($data['subject'] ?? '') !== '' ? $data['subject'] : null;
        $data['variables'] = $this->variableColumn((string)$data['body'], (string)($data['subject'] ?? ''));

        $db->update('message_templates', $data, 'id = :t', ['t' => (int)$template['id']]);
        AuditService::log('message_template_updated', 'message_templates', (int)$template['id'], $template, $data);

        return $this->redirect('/admin/templates', 'success', 'قالب پیام به‌روزرسانی شد.');
    }

    public function toggle(Request $request, string $id): Response
    {
        $this->authorize('marketing.manage');

        $template = $this->template((int)$id);
        $status   = $template['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';

        Database::instance()->update('message_templates', ['status' => $status], 'id = :t', ['t' => (int)$template['id']]);
        AuditService::log('message_template_status_changed', 'message_templates', (int)$template['id'], $template, ['status' => $status]);

        return $this->back('success', 'قالب «' . $template['name'] . '» ' . self::STATUSES[$status] . ' شد.');
    }

    /** Live preview: substitute the sample values into the submitted body. */
    public function preview(Request $request): Response
    {
        $this->authorize('marketing.view');

        $body    = $request->str('body');
        $subject = $request->str('subject');

        return $this->json([
            'subject'      => $subject !== '' ? self::render($subject) : null,
            'body'         => self::render($body),
            'length'       => mb_strlen(self::render($body)),
            'placeholders' => self::placeholders($body . ' ' . $subject),
            'unknown'      => array_values(array_diff(
                self::placeholders($body . ' ' . $subject),
                array_keys(self::SAMPLES)
            )),
        ]);
    }

    /* ================================================================== */

    /**
     * Placeholder names used by a piece of text, in order of appearance.
     *
     * @return array<int,string>
     */
    public static function placeholders(string $text): array
    {
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $text, $m);
        return array_values(array_unique($m[1] ?? []));
    }

    /** Replace every known placeholder with its sample value. */
    public static function render(string $text): string
    {
        foreach (self::SAMPLES as $key => $value) {
            $text = str_replace('{' . $key . '}', $value, $text);
        }
        return $text;
    }

    private function variableColumn(string $body, string $subject): ?string
    {
        $names = self::placeholders($body . ' ' . $subject);
        if ($names === []) {
            return null;
        }
        return mb_substr(implode(',', $names), 0, 255);
    }

    /** @return array<string,string> */
    private function labels(): array
    {
        return [
            'code'    => 'شناسهٔ قالب',
            'name'    => 'نام قالب',
            'channel' => 'کانال',
            'subject' => 'موضوع',
            'body'    => 'متن پیام',
            'status'  => 'وضعیت',
        ];
    }

    private function template(int $id): array
    {
        $row = Database::instance()->selectOne('SELECT * FROM message_templates WHERE id = :t', ['t' => $id]);
        if ($row === null) {
            $this->notFound('قالب پیام موردنظر یافت نشد.');
        }
        return $row;
    }
}
