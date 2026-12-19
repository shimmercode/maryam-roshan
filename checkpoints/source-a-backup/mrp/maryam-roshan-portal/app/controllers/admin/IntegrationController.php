<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\Platform\IntegrationService;
use App\Services\Platform\ModuleSchema;
use App\Services\Platform\TelephonyService;
use App\Services\SettingsService;

/**
 * مرکز یکپارچه‌سازی — /admin/integrations
 *
 * این صفحه «جای خالی» سرویس‌هایی است که سند الزامات خواسته اما هنوز
 * ارائه‌دهنده‌شان انتخاب نشده: تلفن ابری، رونویسی تماس، درگاه پرداخت،
 * پیام‌رسان‌ها. هر کارت وضعیت صادقانه خودش را نشان می‌دهد و تا وقتی واقعاً
 * متصل نشده، ادعای کارکرد نمی‌کند.
 *
 * قاعده‌ای که این کنترلر هرگز نمی‌شکند: کلید API نه خوانده می‌شود، نه ذخیره،
 * نه نمایش داده. فقط «تنظیم شده / نشده» و نام متغیر محیطی دیده می‌شود.
 */
final class IntegrationController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('integrations.view');
        ModuleSchema::ensure('integrations');

        $items = IntegrationService::all();
        $grouped = [];
        foreach ($items as $i) {
            $grouped[(string)$i['category']][] = $i;
        }

        return $this->view('admin/integrations/index', [
            'title'      => 'یکپارچه‌سازی‌ها و سرویس‌های بیرونی',
            'items'      => $items,
            'grouped'    => $grouped,
            'categories' => IntegrationService::CATEGORIES,
            'statuses'   => IntegrationService::STATUSES,
            'tones'      => IntegrationService::STATUS_TONES,
            'canManage'  => can('integrations.manage'),
            'webhooks'   => IntegrationService::webhooks(),
            'settings'   => SettingsService::group('integrations'),
        ]);
    }

    /** ذخیره تنظیمات یک سرویس (بدون کلید — کلید فقط در .env است). */
    public function save(Request $request, string $code): Response
    {
        $this->authorize('integrations.manage');

        $config = $request->arr('config');
        $result = IntegrationService::save($code, [
            'provider'   => $request->str('provider'),
            'base_url'   => $request->str('base_url'),
            'config'     => $config,
            'is_enabled' => $request->bool('is_enabled'),
        ], $this->userId());

        $message = match ((string)$result['status']) {
            'ACTIVE'         => 'سرویس ذخیره و فعال شد.',
            'CONFIGURED'     => 'تنظیمات ذخیره شد. برای فعال‌سازی، گزینه «فعال باشد» را بزنید.',
            'NOT_CONFIGURED' => 'تنظیمات ذخیره شد، اما سرویس هنوز کامل نیست: ارائه‌دهنده و کلید محیطی را بررسی کنید.',
            default          => 'تنظیمات ذخیره شد.',
        };

        return $this->back('success', $message);
    }

    /** آزمون اتصال. */
    public function ping(Request $request, string $code): Response
    {
        $this->authorize('integrations.manage');
        $result = IntegrationService::ping($code);

        AuditService::log('INTEGRATION_PING', 'integrations', null, null,
            ['code' => $code, 'ok' => $result['ok']]);

        if ($request->wantsJson()) {
            return $this->json($result);
        }
        return $this->back($result['ok'] ? 'success' : 'warning', $result['message']);
    }

    /** ساخت نشانی وب‌هوک ورودی برای یک سرویس. */
    public function createWebhook(Request $request, string $code): Response
    {
        $this->authorize('integrations.manage');

        $event = trim($request->str('event'));
        if ($event === '') {
            throw new BusinessException('نام رویداد را وارد کنید.', 'WEBHOOK_EVENT_REQUIRED', 422);
        }

        $hook = IntegrationService::issueWebhook($code, $event);

        return $this->back(
            'success',
            'نشانی وب‌هوک ساخته شد. آن را در پنل ارائه‌دهنده ثبت کنید: ' . $hook['url']
        );
    }

    /** تنظیمات عمومی ماژول (نگهداری، ضبط، رونویسی، سقف API). */
    public function saveSettings(Request $request): Response
    {
        $this->authorize('integrations.manage');

        $fields = [
            'telephony_enabled'             => 'BOOL',
            'telephony_auto_match_customer' => 'BOOL',
            'telephony_record_calls'        => 'BOOL',
            'telephony_transcribe'          => 'BOOL',
            'telephony_retention_days'      => 'INT',
            'api_rate_limit_per_minute'     => 'INT',
        ];

        $before = [];
        foreach ($fields as $key => $type) {
            $before[$key] = SettingsService::get($key);
            $value = $type === 'BOOL'
                ? ($request->bool($key) ? '1' : '0')
                : (string)(int)$request->int($key, 0);
            SettingsService::set($key, $value, $type, 'integrations');
        }
        SettingsService::flush();

        AuditService::log('INTEGRATION_SETTINGS_UPDATED', 'settings', null, $before, $request->only(array_keys($fields)));

        return $this->back('success', 'تنظیمات یکپارچه‌سازی ذخیره شد.');
    }

    /* ------------------------------------------------------------- تماس‌ها */

    /** دفتر تماس‌های تلفن ابری. */
    public function calls(Request $request): Response
    {
        $this->authorize('calls.view');
        ModuleSchema::ensure('integrations');

        $status = strtoupper($request->str('status'));
        $intent = $request->str('intent');

        $where  = ['1 = 1'];
        $params = [];
        if (array_key_exists($status, TelephonyService::STATUSES)) {
            $where[] = 'c.status = :st';
            $params['st'] = $status;
        }
        if (array_key_exists($intent, TelephonyService::INTENTS)) {
            $where[] = 'c.intent = :in';
            $params['in'] = $intent;
        }
        $branch = $this->scopedBranchId();
        if ($branch !== null) {
            $where[] = '(c.branch_id = :br OR c.branch_id IS NULL)';
            $params['br'] = $branch;
        }

        $sql = implode(' AND ', $where);
        $rows = Database::instance()->select(
            "SELECT c.*, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name,
                    CONCAT(st.first_name, ' ', st.last_name) AS staff_name
               FROM call_logs c
               LEFT JOIN customers cu ON cu.id = c.customer_id
               LEFT JOIN staff st     ON st.id = c.staff_id
              WHERE {$sql}
              ORDER BY COALESCE(c.started_at, c.created_at) DESC
              LIMIT 200",
            $params
        );

        return $this->view('admin/integrations/calls', [
            'title'     => 'تماس‌ها',
            'rows'      => $rows,
            'stats'     => TelephonyService::stats(30),
            'statuses'  => TelephonyService::STATUSES,
            'intents'   => TelephonyService::INTENTS,
            'status'    => $status,
            'intent'    => $intent,
            'connected' => TelephonyService::enabled(),
            'canManage' => can('calls.manage'),
        ]);
    }

    /** اجرای تحلیل روی متن یک تماس. */
    public function analyseCall(Request $request, string $id): Response
    {
        $this->authorize('calls.manage');
        $result = TelephonyService::analyse((int)$id);

        if ($request->wantsJson()) {
            return $this->json($result);
        }
        return $this->back(
            $result['ok'] ? 'success' : 'warning',
            $result['ok'] ? 'تحلیل تماس انجام شد.' : $result['summary']
        );
    }

    /** ثبت دستی یک تماس — تا قبل از اتصال تلفن ابری، پذیرش بتواند ثبت کند. */
    public function storeCall(Request $request): Response
    {
        $this->authorize('calls.manage');

        $id = TelephonyService::record([
            'provider'         => 'manual',
            'provider_call_id' => 'manual-' . bin2hex(random_bytes(6)),
            'direction'        => $request->str('direction', 'INBOUND'),
            'from_number'      => $request->str('from_number'),
            'to_number'        => $request->str('to_number'),
            'status'           => $request->str('status', 'ANSWERED'),
            'started_at'       => date('Y-m-d H:i:s'),
            'duration_seconds' => $request->int('duration_seconds', 0),
            'branch_id'        => $this->scopedBranchId(),
        ]);

        $notes = trim($request->str('notes'));
        if ($notes !== '') {
            Database::instance()->update('call_logs', ['notes' => mb_substr($notes, 0, 1000)],
                'id = :i', ['i' => $id]);
        }

        return $this->back('success', 'تماس ثبت شد.');
    }
}
