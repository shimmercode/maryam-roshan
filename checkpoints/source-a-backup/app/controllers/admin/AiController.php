<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Services\Ai\AiAssistants;
use App\Services\Ai\AiClient;
use App\Services\Ai\OfferEngine;
use App\Services\AuditService;
use App\Services\Platform\ModuleSchema;
use App\Services\SettingsService;

/**
 * مرکز هوش مصنوعی — وضعیت اتصال، مصرف، و تنظیمات.
 *
 * این صفحه عمداً هزینه را در مرکز توجه می‌گذارد. سرویس‌های هوش مصنوعی به‌صورت
 * تدریجی و بی‌صدا گران می‌شوند؛ مدیر سالن باید بدون باز کردن پنل ارائه‌دهنده
 * بداند امروز چقدر خرج شده و کدام قابلیت آن را مصرف کرده است.
 */
final class AiController extends BaseController
{
    public function index(Request $request): Response
    {
        $this->authorize('ai.view');
        ModuleSchema::ensure('ai');

        $db = Database::instance();

        $today = $db->selectOne(
            "SELECT COUNT(*) AS calls,
                    COALESCE(SUM(cost_usd), 0) AS cost,
                    COALESCE(SUM(total_tokens), 0) AS tokens,
                    COALESCE(AVG(NULLIF(duration_ms, 0)), 0) AS avg_ms,
                    SUM(status = 'ERROR')  AS errors,
                    SUM(cached = 1)        AS cached
               FROM ai_requests WHERE DATE(created_at) = CURDATE()"
        ) ?: [];

        $month = $db->selectOne(
            "SELECT COUNT(*) AS calls, COALESCE(SUM(cost_usd), 0) AS cost
               FROM ai_requests
              WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        ) ?: [];

        $byFeature = $db->select(
            "SELECT feature,
                    COUNT(*) AS calls,
                    COALESCE(SUM(cost_usd), 0) AS cost,
                    SUM(status = 'ERROR') AS errors,
                    COALESCE(AVG(NULLIF(duration_ms, 0)), 0) AS avg_ms
               FROM ai_requests
              WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY feature
              ORDER BY cost DESC"
        );

        $recentErrors = $db->select(
            "SELECT feature, error_code, error_message, created_at
               FROM ai_requests
              WHERE status = 'ERROR'
              ORDER BY created_at DESC
              LIMIT 10"
        );

        return $this->view('admin/ai/index', [
            'title'        => 'مرکز هوش مصنوعی',
            'today'        => $today,
            'month'        => $month,
            'byFeature'    => $byFeature,
            'recentErrors' => $recentErrors,
            'settings'     => self::flatGroup('ai'),
            'keyPresent'   => AiClient::apiKey() !== '',
            'keySource'    => AiClient::keySource(),
            'keyMasked'    => Crypto::mask(AiClient::apiKey()),
            'cryptoReady'  => Crypto::available(),
            'envKeyPresent'=> AiClient::envKeyPresent(),
            'assistants'   => AiAssistants::catalogue(),
            'baseUrl'      => AiClient::baseUrl(),
            'budget'       => (float)SettingsService::get('ai_daily_budget_usd', 5),
            'spentToday'   => AiClient::spentToday(),
        ]);
    }

    /**
     * اجرای یکی از ده دستیار.
     *
     * همه از یک نقطه عبور می‌کنند تا مجوز، ثبت رویداد و شکل پاسخ یکسان
     * بماند و هر قابلیت تازه نیازی به مسیر جدید نداشته باشد.
     */
    public function assist(Request $request): Response
    {
        $this->authorize('ai.view');

        $key = (string)$request->input('assistant', '');
        $allowed = array_column(AiAssistants::catalogue(), 'key');
        if (!in_array($key, $allowed, true)) {
            return $this->fail('AI_UNKNOWN_ASSISTANT', 'قابلیت هوش مصنوعی ناشناخته است.', 422);
        }

        $result = match ($key) {
            'customer_brief'      => AiAssistants::customerBrief((int)$request->input('customer_id', 0)),
            'winback_message'     => AiAssistants::winbackMessage((int)$request->input('customer_id', 0)),
            'review_insight'      => AiAssistants::reviewInsight((string)$request->input('text', '')),
            'evaluation_summary'  => AiAssistants::evaluationSummary((array)$request->input('evaluation', [])),
            'campaign_copy'       => AiAssistants::campaignCopy(
                (string)$request->input('goal', ''),
                (string)$request->input('audience', ''),
                (int)$request->input('variants', 3)
            ),
            'search_parse'        => AiAssistants::parseSearch((string)$request->input('query', '')),
            'help_answer'         => AiAssistants::helpAnswer((string)$request->input('question', '')),
            'dashboard_narrative' => AiAssistants::dashboardNarrative((array)$request->input('kpis', [])),
            'finance_anomaly'     => AiAssistants::financeAnomalies((array)$request->input('series', [])),
            'schedule_suggestion' => AiAssistants::scheduleSuggestion(
                (array)$request->input('gaps', []),
                (array)$request->input('candidates', [])
            ),
            default               => ['ok' => false, 'source' => 'RULES', 'data' => []],
        };

        AuditService::log('AI_ASSIST', 'ai', null, null, [
            'assistant' => $key,
            'source'    => $result['source'] ?? 'RULES',
        ]);

        return $this->json($result);
    }

    /** آزمون اتصال زنده به سرویس. */
    public function ping(Request $request): Response
    {
        $this->authorize('ai.manage');

        $result = AiClient::ping();
        AuditService::log('AI_PING', 'ai', null, null, [
            'ok' => $result['ok'], 'ms' => $result['ms'],
        ]);

        // خودِ آزمون همیشه موفق است؛ نتیجه اتصال داخل داده گزارش می‌شود.
        return $this->json($result);
    }

    /** ذخیره تنظیمات. کلید API اینجا پذیرفته نمی‌شود — جای آن .env است. */
    public function save(Request $request): Response
    {
        $this->authorize('ai.manage');

        $allowed = [
            'ai_enabled'             => 'BOOL',
            'ai_provider'            => 'STRING',
            'ai_base_url'            => 'STRING',
            'ai_model'               => 'STRING',
            'ai_timeout_seconds'     => 'INT',
            'ai_cache_minutes'       => 'INT',
            'ai_daily_budget_usd'    => 'STRING',
            'ai_send_customer_names' => 'BOOL',
        ];

        $before = self::flatGroup('ai');
        foreach ($allowed as $key => $type) {
            if ($request->input($key) === null) {
                continue;
            }
            $value = $type === 'BOOL'
                ? ($request->bool($key) ? '1' : '0')
                : trim((string)$request->str($key));
            SettingsService::set($key, $value, $type, 'ai');
        }

        /*
         * کلید سرویس جدا از بقیه رسیدگی می‌شود، به سه دلیل:
         *   • باید پیش از ذخیره رمزنگاری شود؛
         *   • فیلد خالی یعنی «دست نزن»، نه «پاک کن» — وگرنه هر بار ذخیره
         *     تنظیمات، کلید از بین می‌رفت چون فرم مقدار واقعی را نشان نمی‌دهد؛
         *   • هرگز نباید وارد لاگ ممیزی شود.
         */
        $keyMessage = '';
        if ($request->bool('ai_key_clear')) {
            SettingsService::set('ai_api_key_enc', '', 'TEXT', 'ai');
            SettingsService::flush();
            // اگر .env کلید داشته باشد، سامانه بی‌وقفه به آن بازمی‌گردد.
            $keyMessage = AiClient::envKeyPresent()
                ? ' کلید پنل حذف شد؛ کلید فایل .env دوباره فعال است.'
                : ' کلید حذف شد.';
        } else {
            $newKey = trim((string)$request->str('ai_api_key'));
            if ($newKey !== '') {
                if (!Crypto::available()) {
                    return $this->redirect('/admin/ai', 'error',
                        'رمزنگاری در دسترس نیست: APP_KEY در فایل .env تنظیم نشده یا افزونه openssl فعال نیست. '
                        . 'تا رفع این مورد، کلید را مستقیماً در .env قرار دهید.');
                }
                try {
                    SettingsService::set('ai_api_key_enc', Crypto::encrypt($newKey), 'TEXT', 'ai');
                    $keyMessage = ' کلید تازه رمزنگاری و ذخیره شد.';
                } catch (\Throwable $e) {
                    Logger::error('AI key encryption failed', ['error' => $e->getMessage()]);
                    return $this->redirect('/admin/ai', 'error', 'ذخیره کلید ناموفق بود.');
                }
            }
        }

        SettingsService::flush();

        // مقدار کلید — چه خام چه رمزشده — از هر دو سر لاگ حذف می‌شود.
        $after = self::flatGroup('ai');
        unset($before['ai_api_key_enc'], $after['ai_api_key_enc']);
        AuditService::log('AI_SETTINGS_UPDATE', 'settings', null, $before, $after);

        return $this->redirect('/admin/ai', 'success',
            'تنظیمات هوش مصنوعی ذخیره شد.' . $keyMessage);
    }

    /**
     * تنظیمات گروه به شکل کلید => مقدار.
     *
     * SettingsService::group() هر کلید را به آرایه‌ای با value/label/type
     * نگاشت می‌کند؛ نماها و لاگ ممیزی مقدار ساده می‌خواهند.
     *
     * @return array<string,mixed>
     */
    private static function flatGroup(string $group): array
    {
        $out = [];
        foreach (SettingsService::group($group) as $key => $meta) {
            $out[$key] = is_array($meta) ? ($meta['value'] ?? null) : $meta;
        }
        return $out;
    }

    /** پیشنهادهای هوشمند یک مشتری — برای نمایش در پرونده مشتری. */
    public function offers(Request $request, string $id): Response
    {
        $this->authorize('ai.view');
        ModuleSchema::ensure('ai');

        $result = OfferEngine::forCustomer((int)$id, $request->bool('ai', true));

        if ($request->wantsJson()) {
            return $this->json($result);
        }

        return $this->view('admin/ai/offers', [
            'title'  => 'پیشنهادهای هوشمند',
            'result' => $result,
        ]);
    }
}
