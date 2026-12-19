<?php
declare(strict_types=1);

namespace App\Services\Ai;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Services\SettingsService;

/**
 * تنها نقطه تماس سامانه با سرویس هوش مصنوعی.
 *
 * چرا همه چیز از اینجا رد می‌شود:
 *
 *   ۱. هزینه. هر تماس در ai_requests با توکن و هزینه ثبت می‌شود و پیش از
 *      ارسال، سقف روزانه بررسی می‌شود. سرویس‌های هوش مصنوعی به‌سادگی و
 *      بی‌صدا گران می‌شوند؛ سقف باید در کد باشد نه در نیت.
 *
 *   ۲. شکست. سرویس بیرونی قطع می‌شود، اعتبار تمام می‌شود، یا از ایران در
 *      دسترس نیست. هیچ‌کدام نباید صفحه سالن را بشکند — این کلاس هرگز استثنا
 *      به بیرون پرتاب نمی‌کند، بلکه نتیجه‌ای با ok=false برمی‌گرداند تا
 *      فراخوان بتواند به محاسبه قاعده‌محور برگردد.
 *
 *   ۳. حریم خصوصی. داده مشتری سالن به سرور شخص ثالث می‌رود. نام و شماره
 *      تماس به‌صورت پیش‌فرض ارسال نمی‌شوند (تنظیم ai_send_customer_names) و
 *      شماره موبایل در هر حالت پیش از ارسال پاک می‌شود.
 *
 * ارائه‌دهنده قابل تعویض است: هر سرویس سازگار با OpenAI (آوال‌ای‌آی، گپ‌جی‌پی‌تی،
 * متیس، یا خود OpenAI) تنها با تغییر ai_base_url کار می‌کند.
 */
final class AiClient
{
    /*
     * پیش‌فرض‌ها وقتی ردیف تنظیمات هنوز ساخته نشده (مثلاً پیش از نخستین
     * اجرای ماژول). باید با مقادیر database/modules/ai.sql یکی باشند،
     * وگرنه رفتار پیش و پس از نصب فرق می‌کند.
     */
    private const DEFAULT_BASE_URL = 'https://openrouter.ai/api/v1';
    private const DEFAULT_MODEL    = 'openai/gpt-4.1-mini';

    /** قیمت هر یک میلیون توکن به دلار — برای برآورد هزینه، نه صورتحساب. */
    private const PRICING = [
        'gpt-4o-mini'   => ['in' => 0.150, 'out' => 0.600],
        'gpt-4o'        => ['in' => 2.500, 'out' => 10.000],
        'gpt-4.1-mini'  => ['in' => 0.400, 'out' => 1.600],
        'gpt-3.5-turbo' => ['in' => 0.500, 'out' => 1.500],

        // مدل‌های رایج غیر OpenAI که از راه سرویس‌های واسط در دسترس‌اند.
        // نام کوتاه کلید است؛ estimateCost() پیشوند سازنده را حذف می‌کند.
        'claude-3-5-haiku'  => ['in' => 0.800, 'out' => 4.000],
        'claude-sonnet-4'   => ['in' => 3.000, 'out' => 15.000],
        'gemini-2.0-flash'  => ['in' => 0.100, 'out' => 0.400],
        'gemini-2.5-flash'  => ['in' => 0.300, 'out' => 2.500],
        'llama-3.3-70b-instruct' => ['in' => 0.120, 'out' => 0.300],
        'deepseek-chat'     => ['in' => 0.270, 'out' => 1.100],
    ];

    /** برآورد پیش‌فرض وقتی مدل ناشناخته است. */
    private const PRICING_FALLBACK = ['in' => 0.500, 'out' => 1.500];

    /**
     * یک درخواست چت.
     *
     * @param string               $feature  نام قابلیت، برای گزارش هزینه
     * @param string               $system   دستور سامانه
     * @param string               $user     پیام کاربر (داده واقعی)
     * @param array<string,mixed>  $opts     entity_type, entity_id, json, cache_minutes,
     *                                       max_tokens, temperature, user_id
     *
     * @return array{
     *   ok:bool, content:?string, data:?array, cached:bool, source:string,
     *   error_code:?string, error:?string, tokens:int, cost:float, model:string
     * }
     */
    public static function chat(string $feature, string $system, string $user, array $opts = []): array
    {
        $started = microtime(true);
        $model   = (string)($opts['model'] ?? SettingsService::get('ai_model', self::DEFAULT_MODEL));
        $wantJson = !empty($opts['json']);

        if (!self::enabled()) {
            return self::fail($feature, $model, 'AI_DISABLED',
                'لایه هوش مصنوعی غیرفعال است.', $opts, 0.0);
        }

        $key = self::apiKey();
        if ($key === '') {
            return self::fail($feature, $model, 'AI_NO_KEY',
                'کلید سرویس هوش مصنوعی تنظیم نشده است.', $opts, 0.0);
        }

        // حافظه پاسخ: پرسش یکسان روی داده بدون تغییر، دوباره هزینه ندارد.
        $cacheKey = hash('sha256', $model . '|' . $system . '|' . $user . '|' . (int)$wantJson);
        $cacheMin = (int)($opts['cache_minutes'] ?? SettingsService::get('ai_cache_minutes', 360));
        if ($cacheMin > 0) {
            $hit = self::cacheGet($cacheKey);
            if ($hit !== null) {
                self::log($feature, $model, $cacheKey, 0, 0, 0.0,
                    (int)((microtime(true) - $started) * 1000), 'CACHED', null, null, true, $opts);
                return [
                    'ok' => true, 'content' => $hit['content'] ?? null,
                    'data' => $hit['data'] ?? null, 'cached' => true, 'source' => 'AI',
                    'error_code' => null, 'error' => null,
                    'tokens' => 0, 'cost' => 0.0, 'model' => $model,
                ];
            }
        }

        // سقف هزینه روزانه — پیش از خرج کردن، نه بعد از آن.
        $budget = (float)SettingsService::get('ai_daily_budget_usd', 5);
        if ($budget > 0 && self::spentToday() >= $budget) {
            return self::fail($feature, $model, 'AI_BUDGET_EXCEEDED',
                'سقف هزینه روزانه هوش مصنوعی پر شده است.', $opts,
                (microtime(true) - $started) * 1000);
        }

        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
            'temperature' => (float)($opts['temperature'] ?? 0.3),
            'max_tokens'  => (int)($opts['max_tokens'] ?? 900),
        ];
        if ($wantJson) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $res = self::post('/chat/completions', $body, $key);
        $ms  = (int)((microtime(true) - $started) * 1000);

        if (!$res['ok']) {
            self::log($feature, $model, $cacheKey, 0, 0, 0.0, $ms, 'ERROR',
                $res['error_code'], $res['error'], false, $opts);
            return [
                'ok' => false, 'content' => null, 'data' => null, 'cached' => false,
                'source' => 'NONE', 'error_code' => $res['error_code'], 'error' => $res['error'],
                'tokens' => 0, 'cost' => 0.0, 'model' => $model,
            ];
        }

        $json    = $res['json'];
        $content = (string)($json['choices'][0]['message']['content'] ?? '');
        $inTok   = (int)($json['usage']['prompt_tokens'] ?? 0);
        $outTok  = (int)($json['usage']['completion_tokens'] ?? 0);

        /*
         * بعضی سرویس‌ها (از جمله OpenRouter) هزینه واقعی را در پاسخ
         * برمی‌گردانند. عدد واقعی همیشه بر جدول قیمت محلی ترجیح دارد،
         * چون جدول قیمت با هر تغییر تعرفه کهنه می‌شود.
         */
        $reported = $json['usage']['cost'] ?? null;
        $cost     = is_numeric($reported)
            ? round((float)$reported, 6)
            : self::estimateCost($model, $inTok, $outTok);

        $data = null;
        if ($wantJson && $content !== '') {
            $decoded = json_decode($content, true);
            // پاسخ JSON نامعتبر یعنی مدل دستور را رعایت نکرده. این را خطا
            // می‌شماریم تا فراخوان به قاعده داخلی برگردد؛ حدس زدن روی ساختار
            // ناقص، بدتر از نداشتن پاسخ است.
            if (!is_array($decoded)) {
                self::log($feature, $model, $cacheKey, $inTok, $outTok, $cost, $ms,
                    'ERROR', 'AI_BAD_JSON', 'پاسخ سرویس ساختار معتبری نداشت.', false, $opts);
                return [
                    'ok' => false, 'content' => $content, 'data' => null, 'cached' => false,
                    'source' => 'NONE', 'error_code' => 'AI_BAD_JSON',
                    'error' => 'پاسخ سرویس ساختار معتبری نداشت.',
                    'tokens' => $inTok + $outTok, 'cost' => $cost, 'model' => $model,
                ];
            }
            $data = $decoded;
        }

        if ($cacheMin > 0) {
            self::cachePut($cacheKey, $feature, ['content' => $content, 'data' => $data], $cacheMin);
        }
        self::log($feature, $model, $cacheKey, $inTok, $outTok, $cost, $ms, 'OK', null, null, false, $opts);

        return [
            'ok' => true, 'content' => $content, 'data' => $data, 'cached' => false,
            'source' => 'AI', 'error_code' => null, 'error' => null,
            'tokens' => $inTok + $outTok, 'cost' => $cost, 'model' => $model,
        ];
    }

    /** آیا سرویس در دسترس و پیکربندی‌شده است. */
    public static function available(): bool
    {
        return self::enabled() && self::apiKey() !== '';
    }

    public static function enabled(): bool
    {
        return (bool)SettingsService::get('ai_enabled', true);
    }

    /**
     * کلید از محیط خوانده می‌شود، نه از پایگاه داده.
     *
     * دلیل: پشتیبان پایگاه داده مرتب گرفته و جابه‌جا می‌شود؛ کلیدی که در
     * settings باشد با هر پشتیبان کپی می‌شود. .env در مخزن نیست و در پشتیبان
     * هم نمی‌آید.
     */
    /**
     * کلید سرویس، با اولویت پنل بر .env.
     *
     * دو منبع پذیرفته می‌شود چون دو نیاز واقعی وجود دارد:
     *
     *   • .env مقدار اولیه و پشتوانه است: پورتال بلافاصله پس از نصب و بدون
     *     هیچ تنظیمی کار می‌کند.
     *   • اما مدیر سالن باید بتواند کلید را هر وقت خواست از خود پورتال عوض
     *     کند، بی‌آنکه به فایل روی سرور دست بزند.
     *
     * پس هر کلیدی که در پنل ثبت شده باشد برنده است و بر .env سایه می‌اندازد.
     * اگر پنل خالی باشد، مقدار .env استفاده می‌شود. این ترتیب عمدی است:
     * «آخرین کاری که کاربر کرده» باید اثر داشته باشد، وگرنه کلید تازه‌ای که
     * در پنل وارد می‌کند بی‌صدا نادیده گرفته می‌شد.
     */
    public static function apiKey(): string
    {
        $fromPanel = self::storedKey();
        if ($fromPanel !== '') {
            return $fromPanel;
        }
        return trim((string)Env::get('AI_API_KEY', ''));
    }

    /** کلید ذخیره‌شده در پنل (رمزگشایی‌شده). */
    public static function storedKey(): string
    {
        try {
            $raw = (string)SettingsService::get('ai_api_key_enc', '');
            if ($raw === '') {
                return '';
            }
            return trim((string)(Crypto::decrypt($raw) ?? ''));
        } catch (\Throwable $e) {
            // رمزگشایی ناموفق (مثلاً APP_KEY عوض شده) نباید صفحه را بشکند.
            Logger::warning('AI key decrypt failed', ['error' => $e->getMessage()]);
            return '';
        }
    }

    /** منبع کلید فعال — برای نمایش در رابط کاربری. */
    public static function keySource(): string
    {
        if (self::storedKey() !== '') {
            return 'PANEL';
        }
        return trim((string)Env::get('AI_API_KEY', '')) !== '' ? 'ENV' : 'NONE';
    }

    /** آیا در .env کلیدی هست که بتوان به آن بازگشت؟ */
    public static function envKeyPresent(): bool
    {
        return trim((string)Env::get('AI_API_KEY', '')) !== '';
    }

    public static function baseUrl(): string
    {
        $url = (string)SettingsService::get('ai_base_url', self::DEFAULT_BASE_URL);
        return rtrim(trim($url), '/');
    }

    /**
     * آزمون اتصال — برای صفحه تنظیمات.
     *
     * @return array{ok:bool, message:string, models:int, ms:int}
     */
    public static function ping(): array
    {
        $t = microtime(true);
        if (self::apiKey() === '') {
            return ['ok' => false, 'message' => 'کلید تنظیم نشده است.', 'models' => 0, 'ms' => 0];
        }

        $res = self::get('/models', self::apiKey());
        $ms  = (int)((microtime(true) - $t) * 1000);

        if (!$res['ok']) {
            return ['ok' => false, 'message' => (string)$res['error'], 'models' => 0, 'ms' => $ms];
        }

        $count = is_array($res['json']['data'] ?? null) ? count($res['json']['data']) : 0;

        /*
         * هشدار واقعی: در بعضی سرویس‌ها (از جمله OpenRouter) نقطه /models
         * عمومی است و با کلید نامعتبر هم HTTP 200 برمی‌گرداند. پس موفقیت آن
         * به‌تنهایی اثبات درستی کلید نیست و «اتصال برقرار است» گمراه‌کننده
         * می‌شود.
         *
         * برای همین یک درخواست کوچک و واقعاً احرازهویت‌شده هم فرستاده می‌شود.
         * هزینه‌اش در حد چند ده توکن است و در برابر خطای تشخیصی می‌ارزد.
         */
        $probe = self::post('/chat/completions', [
            'model'      => (string)SettingsService::get('ai_model', self::DEFAULT_MODEL),
            'messages'   => [['role' => 'user', 'content' => 'ping']],
            'max_tokens' => 1,
        ], self::apiKey());

        $ms = (int)((microtime(true) - $t) * 1000);

        if (!$probe['ok']) {
            $code = (string)($probe['error_code'] ?? '');
            $msg  = (string)$probe['error'];

            // سقف نرخ یعنی کلید معتبر است ولی فعلاً مجاز نیست — خطای تنظیمات نیست.
            if ($code === 'AI_RATE_LIMITED') {
                return [
                    'ok' => true, 'models' => $count, 'ms' => $ms,
                    'message' => 'کلید معتبر است، اما سقف مصرف سرویس پر شده است. '
                        . 'کمی بعد دوباره تلاش کنید یا مدل دیگری انتخاب کنید.',
                ];
            }

            /*
             * رایج‌ترین علت «کلیدم درست است ولی خطا می‌دهد»: ناهمخوانی کلید
             * با نشانی سرویس. کلید sk-or-... متعلق به OpenRouter است و اگر
             * به api.openai.com فرستاده شود، پاسخ ۴۰۱ می‌گیرد — پیام خام
             * سرویس هم این را توضیح نمی‌دهد. پس خودمان تشخیص می‌دهیم.
             */
            $key  = self::apiKey();
            $base = self::baseUrl();
            $hint = '';

            if ($code === 'AI_UNAUTHORIZED') {
                $isOpenRouterKey = str_starts_with($key, 'sk-or-');
                $isOpenAiHost    = str_contains($base, 'api.openai.com');
                $isOpenRouterUrl = str_contains($base, 'openrouter.ai');

                if ($isOpenRouterKey && $isOpenAiHost) {
                    $hint = ' علت احتمالی: این کلید متعلق به OpenRouter است اما نشانی سرویس روی'
                        . ' OpenAI تنظیم شده. «آدرس سرویس» را به'
                        . ' https://openrouter.ai/api/v1 تغییر دهید.';
                } elseif (!$isOpenRouterKey && $isOpenRouterUrl && str_starts_with($key, 'sk-')) {
                    $hint = ' علت احتمالی: نشانی سرویس روی OpenRouter است اما کلید از OpenAI'
                        . ' گرفته شده. یا نشانی را به https://api.openai.com/v1 برگردانید یا'
                        . ' کلید OpenRouter بسازید.';
                } else {
                    $hint = ' کلید را در پنل سرویس بررسی کنید؛ ممکن است باطل یا منقضی شده باشد.';
                }
            }

            if ($code === 'AI_HTTP_404' || str_contains(mb_strtolower($msg), 'model')) {
                $model = (string)SettingsService::get('ai_model', self::DEFAULT_MODEL);
                if (str_contains($base, 'openrouter.ai') && !str_contains($model, '/')) {
                    $hint = sprintf(
                        ' علت احتمالی: در OpenRouter نام مدل باید پیشوند سازنده داشته باشد؛'
                        . ' به‌جای «%s» بنویسید «openai/%s».',
                        $model,
                        $model
                    );
                }
            }

            return ['ok' => false, 'message' => $msg . $hint, 'models' => $count, 'ms' => $ms];
        }

        return [
            'ok' => true, 'models' => $count, 'ms' => $ms,
            'message' => sprintf('اتصال برقرار است و کلید معتبر — %s مدل در دسترس.', (string)$count),
        ];
    }

    /** مجموع هزینه امروز به دلار. */
    public static function spentToday(): float
    {
        try {
            return (float)Database::instance()->scalar(
                'SELECT COALESCE(SUM(cost_usd), 0) FROM ai_requests WHERE DATE(created_at) = CURDATE()'
            );
        } catch (\Throwable) {
            return 0.0;
        }
    }

    /* ------------------------------------------------------------ HTTP */

    /**
     * @param array<string,mixed> $body
     * @return array{ok:bool, json:array, error:?string, error_code:?string}
     */
    private static function post(string $path, array $body, string $key): array
    {
        return self::request('POST', $path, $key, $body);
    }

    /** @return array{ok:bool, json:array, error:?string, error_code:?string} */
    private static function get(string $path, string $key): array
    {
        return self::request('GET', $path, $key, null);
    }

    /**
     * @param array<string,mixed>|null $body
     * @return array{ok:bool, json:array, error:?string, error_code:?string}
     */
    private static function request(string $method, string $path, string $key, ?array $body, int $attempt = 0): array
    {
        $timeout = max(5, (int)SettingsService::get('ai_timeout_seconds', 25));
        $ch = curl_init(self::baseUrl() . $path);

        $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json'];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CUSTOMREQUEST  => $method,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $cerr !== '') {
            // پیام خام curl برای مدیر سالن معنا ندارد؛ به فارسی ترجمه می‌شود
            // ولی متن اصلی در لاگ می‌ماند.
            Logger::warning('AI transport error', ['error' => $cerr, 'path' => $path]);
            $isTimeout = str_contains(strtolower($cerr), 'timed out')
                || str_contains(strtolower($cerr), 'timeout');
            return [
                'ok' => false, 'json' => [],
                'error_code' => $isTimeout ? 'AI_TIMEOUT' : 'AI_UNREACHABLE',
                'error' => $isTimeout
                    ? 'سرویس هوش مصنوعی در مهلت مقرر پاسخ نداد.'
                    : 'اتصال به سرویس هوش مصنوعی برقرار نشد.',
            ];
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            return ['ok' => false, 'json' => [], 'error_code' => 'AI_BAD_RESPONSE',
                    'error' => 'پاسخ سرویس قابل خواندن نبود.'];
        }

        if ($code >= 400) {
            // Retry only transient provider failures; never retry auth/schema errors.
            if ($attempt < 1 && in_array($code, [408, 429, 500, 502, 503, 504], true)) {
                usleep($code === 429 ? 350000 : 200000);
                return self::request($method, $path, $key, $body, $attempt + 1);
            }
            $msg = (string)($json['error']['message'] ?? 'خطای نامشخص');
            return [
                'ok' => false, 'json' => $json,
                'error_code' => match (true) {
                    $code === 401 => 'AI_UNAUTHORIZED',
                    $code === 429 => 'AI_RATE_LIMITED',
                    $code >= 500  => 'AI_SERVER_ERROR',
                    default       => 'AI_HTTP_' . $code,
                },
                'error' => match (true) {
                    $code === 401 => 'کلید سرویس هوش مصنوعی پذیرفته نشد.',
                    $code === 429 => 'تعداد درخواست‌ها از حد مجاز سرویس گذشت.',
                    $code >= 500  => 'سرویس هوش مصنوعی با خطا مواجه شد.',
                    default       => 'خطای سرویس هوش مصنوعی: ' . $msg,
                },
            ];
        }

        return ['ok' => true, 'json' => $json, 'error' => null, 'error_code' => null];
    }

    /* ----------------------------------------------------------- کمکی */

    /**
     * برآورد هزینه یک درخواست به دلار.
     *
     * شناسه مدل در سرویس‌های واسط به شکل «vendor/model» است
     * (مثل openai/gpt-4o-mini یا openrouter/…:free). جدول قیمت با نام
     * کوتاه کلید خورده، پس اول پیشوند سازنده و پسوند «:free» حذف می‌شود؛
     * وگرنه هر مدلی به نرخ پیش‌فرض می‌افتاد و گزارش هزینه بی‌معنا می‌شد.
     */
    private static function estimateCost(string $model, int $in, int $out): float
    {
        $key = strtolower(trim($model));

        // مدل رایگان، هزینه ندارد — نباید در گزارش عدد ساختگی بنشیند.
        if (str_ends_with($key, ':free')) {
            return 0.0;
        }

        if (!isset(self::PRICING[$key]) && str_contains($key, '/')) {
            $key = substr($key, strrpos($key, '/') + 1);
        }

        $p = self::PRICING[$key] ?? self::PRICING_FALLBACK;
        return round(($in / 1_000_000) * $p['in'] + ($out / 1_000_000) * $p['out'], 6);
    }

    /** @return array{ok:bool,content:null,data:null,cached:bool,source:string,error_code:string,error:string,tokens:int,cost:float,model:string} */
    private static function fail(
        string $feature, string $model, string $code, string $msg, array $opts, float $ms
    ): array {
        self::log($feature, $model, '', 0, 0, 0.0, (int)$ms, 'ERROR', $code, $msg, false, $opts);
        return [
            'ok' => false, 'content' => null, 'data' => null, 'cached' => false,
            'source' => 'NONE', 'error_code' => $code, 'error' => $msg,
            'tokens' => 0, 'cost' => 0.0, 'model' => $model,
        ];
    }

    /** @param array<string,mixed> $opts */
    private static function log(
        string $feature, string $model, string $hash, int $in, int $out, float $cost,
        int $ms, string $status, ?string $errCode, ?string $errMsg, bool $cached, array $opts
    ): void {
        try {
            Database::instance()->insert('ai_requests', [
                'feature'       => $feature,
                'provider'      => (string)SettingsService::get('ai_provider', 'openai'),
                'model'         => $model,
                'entity_type'   => $opts['entity_type'] ?? null,
                'entity_id'     => isset($opts['entity_id']) ? (int)$opts['entity_id'] : null,
                'prompt_hash'   => $hash !== '' ? $hash : str_repeat('0', 64),
                'prompt_tokens' => $in,
                'output_tokens' => $out,
                'total_tokens'  => $in + $out,
                'cost_usd'      => $cost,
                'duration_ms'   => $ms,
                'status'        => $status,
                'error_code'    => $errCode,
                'error_message' => $errMsg,
                'cached'        => $cached ? 1 : 0,
                'user_id'       => $opts['user_id'] ?? null,
                'branch_id'     => $opts['branch_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // ثبت نشدن دفتر هزینه نباید خود قابلیت را از کار بیندازد.
            Logger::warning('AI log failed', ['error' => $e->getMessage()]);
        }
    }

    /** @return array<string,mixed>|null */
    private static function cacheGet(string $key): ?array
    {
        try {
            $row = Database::instance()->selectOne(
                'SELECT id, payload_json FROM ai_cache WHERE cache_key = :k AND expires_at > NOW()',
                ['k' => $key]
            );
            if ($row === null) {
                return null;
            }
            Database::instance()->execute(
                'UPDATE ai_cache SET hits = hits + 1 WHERE id = :id', ['id' => (int)$row['id']]
            );
            $data = json_decode((string)$row['payload_json'], true);
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string,mixed> $payload */
    private static function cachePut(string $key, string $feature, array $payload, int $minutes): void
    {
        try {
            $db = Database::instance();
            $expires = date('Y-m-d H:i:s', time() + $minutes * 60);
            $db->execute(
                'INSERT INTO ai_cache (cache_key, feature, payload_json, expires_at)
                 VALUES (:k, :f, :p, :e)
                 ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json),
                                         expires_at   = VALUES(expires_at)',
                [
                    'k' => $key, 'f' => $feature,
                    'p' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    'e' => $expires,
                ]
            );
        } catch (\Throwable) {
            // حافظه پاسخ یک بهینه‌سازی است، نه یک الزام.
        }
    }
}
