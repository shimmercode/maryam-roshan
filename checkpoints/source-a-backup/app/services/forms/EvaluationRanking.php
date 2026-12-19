<?php
declare(strict_types=1);

namespace App\Services\Forms;

use App\Core\Exceptions\BusinessException;
use App\Services\AuditService;
use App\Services\SettingsService;

/**
 * جدول امتیازبندی و رتبه‌بندی پرسنل — برگرفته از آیین‌نامه داخلی، آذر ۱۴۰۴.
 *
 * این کلاس تنها مرجع تبدیل «امتیاز ارزیابی» به «رتبه» و «اقدام مدیریتی» است.
 * دو نکته که آن را از یک match ساده جدا می‌کند:
 *
 *   ۱. اقدام مدیریتی به عددِ امتیاز وابسته نیست، به «چندمین بار متوالی» بودن
 *      آن رتبه وابسته است. رتبه ضعیف در بار اول جریمه ده درصد است و در بار
 *      دوم جریمه پانزده درصد به‌همراه قطع همکاری. بنابراین محاسبه بدون
 *      دانستن سابقه دوره‌های قبل ناقص است و عمداً پارامتر اجباری گرفته شده.
 *
 *   ۲. حق فسخ (ماده ۳۹) از خود رتبه جدا است: سه بار «متوسط» یا دو بار «ضعیف»
 *      به طرف اول حق فسخ پانزده‌روزه می‌دهد. این را جدا برمی‌گردانیم تا در
 *      رابط کاربری به‌عنوان هشدار حقوقی نمایش داده شود، نه به‌عنوان جریمه.
 *
 * هیچ آستانه‌ای در کد سخت‌کدشده تصمیم‌گیری نمی‌کند: جدول BANDS داده است و
 * جایگزینی آن با مقادیر پایگاه داده بعداً بدون تغییر منطق ممکن است.
 *
 * مرجع: آیین‌نامه، فصل چهارم، جداول ۰ تا ۴ و مواد ۳۸ و ۳۹.
 */
final class EvaluationRanking
{
    /**
     * باندهای امتیاز، از بالا به پایین.
     *
     * `min` شمولی است. آخرین باند کف ندارد (هر امتیاز کمتر از ۵۰).
     *
     * @var array<int,array<string,mixed>>
     */
    public const BANDS = [
        [
            'key'       => 'EXCELLENT',
            'min'       => 80,
            'max'       => 100,
            'outcome'   => 'بسیار اثربخش',
            'rank'      => 'ممتاز',
            'tone'      => 'success',
            'summary'   => 'شامل پاداش ویژه',
            'occurrences' => [
                1 => 'کاهش سهم پرداخت مالیات بر درآمد به میزان پنجاه درصد در همان دوره',
                2 => 'کاهش سهم پرداخت مالیات بر درآمد به میزان هفتاد درصد و دریافت پاداش معادل پنج درصد سهم مشارکت در همان دوره',
                3 => 'معافیت سهم مالیات بر درآمد و دریافت پاداش معادل ده درصد سهم مشارکت در همان دوره',
                4 => 'انعقاد قرارداد جدید با شرایط ویژه',
            ],
        ],
        [
            'key'       => 'VERY_GOOD',
            'min'       => 70,
            'max'       => 79,
            'outcome'   => 'اثربخش',
            'rank'      => 'عالی',
            'tone'      => 'success',
            'summary'   => 'شامل پاداش تشویقی',
            'occurrences' => [
                1 => 'کاهش سهم مالیات بر درآمد به میزان ده درصد در همان دوره',
                2 => 'کاهش سهم مالیات بر درآمد به میزان سی درصد',
                3 => 'کاهش سهم مالیات بر درآمد به میزان چهل و پنج درصد در همان دوره',
            ],
        ],
        [
            'key'       => 'GOOD',
            'min'       => 60,
            'max'       => 69,
            'outcome'   => 'مطلوب',
            'rank'      => 'خوب',
            'tone'      => 'info',
            'summary'   => 'عارضه‌یابی جهت ارتقا و پاداش تشویقی',
            'occurrences' => [
                1 => 'اقدام به ارزیابی و تمرکز بر نقاط قوت و ضعف، ارائه برنامه رشد جهت ارتقا رتبه',
                2 => 'کاهش سهم مالیات بر درآمد به میزان پنج درصد',
            ],
        ],
        [
            'key'       => 'AVERAGE',
            'min'       => 50,
            'max'       => 59,
            'outcome'   => 'نیاز به عارضه‌یابی',
            'rank'      => 'متوسط',
            'tone'      => 'warning',
            'summary'   => 'تذکر کتبی، جریمه در مرتبه دوم، قطع همکاری در مرتبه سوم',
            'occurrences' => [
                1 => 'تذکر کتبی و اقدام به عارضه‌یابی',
                2 => 'اخذ جریمه (پنج درصد کارکرد در همان دوره)',
                3 => 'اخذ جریمه (ده درصد کارکرد در همان دوره) و قطع همکاری',
            ],
        ],
        [
            'key'       => 'WEAK',
            'min'       => 0,
            'max'       => 49,
            'outcome'   => 'نامطلوب',
            'rank'      => 'ضعیف',
            'tone'      => 'danger',
            'summary'   => 'اخطار کتبی، جریمه و عارضه‌یابی؛ قطع همکاری در مرتبه دوم',
            'occurrences' => [
                1 => 'اخذ جریمه (ده درصد کارکرد در همان دوره)',
                2 => 'اخذ جریمه (پانزده درصد کارکرد در همان دوره) و قطع همکاری',
            ],
        ],
    ];

    /**
     * آستانه‌های حق فسخ طرف اول — آیین‌نامه ماده ۳۹ بندهای الف و ب.
     * کلید: رتبه، مقدار: تعداد تکرار متوالی که حق فسخ ایجاد می‌کند.
     */
    public const TERMINATION_TRIGGERS = ['AVERAGE' => 3, 'WEAK' => 2];

    /** مهلت اعمال حق فسخ از تاریخ اعلام رتبه (روز) — ماده ۳۹. */
    public const TERMINATION_WINDOW_DAYS = 15;

    /** کلید تنظیماتی که جدول بازنویسی‌شده مدیر را نگه می‌دارد. */
    public const SETTING_KEY = 'evaluation_bands_json';

    /** @var array<int,array<string,mixed>>|null جدول مؤثر این درخواست */
    private static ?array $cache = null;

    /* ------------------------------------------------------ پیکربندی --- */

    /**
     * جدول مؤثر باندها.
     *
     * ثابت BANDS «پیش‌فرض آیین‌نامه آذر ۱۴۰۴» است، نه قانون تغییرناپذیر: سند
     * الزامات صراحتاً می‌گوید قواعد کسب‌وکار باید بدون دست زدن به کد قابل
     * تغییر باشند. مدیر می‌تواند آستانه‌ها و متن اقدام‌ها را از صفحه تنظیمات
     * بازنویسی کند و مقدار ذخیره‌شده اینجا روی پیش‌فرض می‌نشیند.
     *
     * اگر مقدار ذخیره‌شده خراب یا ناقص باشد، بی‌سروصدا به پیش‌فرض برمی‌گردیم:
     * یک JSON معیوب نباید محاسبه‌ای را که پول و ادامه همکاری افراد به آن
     * وابسته است متوقف کند.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function bands(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $custom = null;
        try {
            $raw = SettingsService::get(self::SETTING_KEY, '');
            if (is_string($raw) && trim($raw) !== '') {
                $custom = json_decode($raw, true);
            }
        } catch (\Throwable) {
            $custom = null;
        }

        self::$cache = self::sanitise(is_array($custom) ? $custom : []) ?: self::BANDS;
        return self::$cache;
    }

    /**
     * اعتبارسنجی جدول واردشده.
     *
     * قواعدی که نقض‌شدنی نیستند: حداقل یک باند، هر باند یک کلید یکتا، هر
     * باند حداقل یک اقدام. باندها بر اساس کف امتیاز نزولی مرتب می‌شوند تا
     * ترتیب واردکردن مدیر بر نتیجه اثر نگذارد.
     *
     * @param  array<int,mixed> $input
     * @return array<int,array<string,mixed>>
     */
    public static function sanitise(array $input): array
    {
        $defaults = [];
        foreach (self::BANDS as $b) {
            $defaults[(string)$b['key']] = $b;
        }

        $out  = [];
        $seen = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = strtoupper(trim((string)($row['key'] ?? '')));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $base = $defaults[$key] ?? [
                'tone' => 'info', 'summary' => '', 'occurrences' => [1 => ''],
            ];

            $occ = [];
            foreach ((array)($row['occurrences'] ?? $base['occurrences']) as $n => $text) {
                $n = (int)$n;
                $text = trim((string)$text);
                if ($n >= 1 && $text !== '') {
                    $occ[$n] = $text;
                }
            }
            if ($occ === []) {
                // باندی بدون اقدام یعنی مدیر نمی‌داند در آن حالت چه باید کرد؛
                // پیش‌فرض آیین‌نامه بهتر از سکوت است.
                $occ = (array)$base['occurrences'];
            }
            ksort($occ);

            $min = max(0, min(100, (int)($row['min'] ?? $base['min'] ?? 0)));
            $max = max($min, min(100, (int)($row['max'] ?? $base['max'] ?? 100)));

            $seen[$key] = true;
            $out[] = [
                'key'         => $key,
                'min'         => $min,
                'max'         => $max,
                'outcome'     => trim((string)($row['outcome'] ?? $base['outcome'] ?? '')),
                'rank'        => trim((string)($row['rank'] ?? $base['rank'] ?? $key)),
                'tone'        => trim((string)($row['tone'] ?? $base['tone'] ?? 'info')),
                'summary'     => trim((string)($row['summary'] ?? $base['summary'] ?? '')),
                'occurrences' => $occ,
            ];
        }

        if ($out === []) {
            return [];
        }

        usort($out, static fn (array $a, array $b): int => $b['min'] <=> $a['min']);

        // پایین‌ترین باند باید از صفر شروع شود، وگرنه امتیازهای خیلی پایین به
        // هیچ باندی نمی‌افتند و band() ناچار می‌شود حدس بزند.
        $out[count($out) - 1]['min'] = 0;

        return $out;
    }

    /**
     * ذخیره جدول بازنویسی‌شده.
     *
     * @param  array<int,mixed> $input آرایه خام از فرم تنظیمات
     * @return array<int,array<string,mixed>> جدول مؤثر پس از ذخیره
     */
    public static function saveBands(array $input): array
    {
        $clean = self::sanitise($input);
        if ($clean === []) {
            throw new BusinessException(
                'جدول رتبه‌بندی باید حداقل یک باند معتبر داشته باشد.',
                'RANKING_BANDS_EMPTY',
                422
            );
        }

        $before = SettingsService::get(self::SETTING_KEY, '');
        SettingsService::set(
            self::SETTING_KEY,
            json_encode($clean, JSON_UNESCAPED_UNICODE),
            'JSON',
            'evaluation',
            'جدول امتیازبندی و رتبه‌بندی پرسنل'
        );
        SettingsService::flush();
        self::$cache = $clean;

        AuditService::log('RANKING_BANDS_UPDATED', 'settings', null,
            ['bands' => $before], ['bands' => count($clean)]);

        return $clean;
    }

    /** بازگشت به جدول پیش‌فرض آیین‌نامه. */
    public static function resetBands(): void
    {
        SettingsService::set(self::SETTING_KEY, '', 'JSON', 'evaluation');
        SettingsService::flush();
        self::$cache = null;
        AuditService::log('RANKING_BANDS_RESET', 'settings');
    }

    /** آیا جدول از پیش‌فرض آیین‌نامه فاصله گرفته است؟ */
    public static function isCustomised(): bool
    {
        return self::bands() !== self::BANDS;
    }

    /** آستانه‌های حق فسخ، قابل بازنویسی از تنظیمات. */
    public static function terminationTriggers(): array
    {
        try {
            $raw = SettingsService::get('evaluation_termination_triggers', null);
        } catch (\Throwable) {
            return self::TERMINATION_TRIGGERS;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && $decoded !== []) {
                $out = [];
                foreach ($decoded as $k => $v) {
                    if ((int)$v > 0) {
                        $out[strtoupper((string)$k)] = (int)$v;
                    }
                }
                if ($out !== []) {
                    return $out;
                }
            }
        }
        return self::TERMINATION_TRIGGERS;
    }

    /** مهلت اعمال حق فسخ (روز)، قابل بازنویسی از تنظیمات. */
    public static function terminationWindowDays(): int
    {
        try {
            $days = (int)SettingsService::get('evaluation_termination_window_days', self::TERMINATION_WINDOW_DAYS);
        } catch (\Throwable) {
            return self::TERMINATION_WINDOW_DAYS;
        }
        return $days > 0 ? $days : self::TERMINATION_WINDOW_DAYS;
    }

    /** پاک کردن حافظه درون‌درخواستی — برای آزمون‌ها و پس از تغییر تنظیمات. */
    public static function forget(): void
    {
        self::$cache = null;
    }

    /**
     * باند مربوط به یک امتیاز.
     *
     * امتیاز خارج از بازه صفر تا صد به همان بازه محدود می‌شود؛ یک امتیاز
     * منفی یا بالای صد نشانه خطای محاسبه است و نباید بی‌سروصدا به «ممتاز»
     * یا «ضعیف» ترجمه شود، ولی برگرداندن null هم صفحه را خالی می‌کند.
     *
     * @return array<string,mixed>
     */
    public static function band(float $score): array
    {
        $s = max(0.0, min(100.0, $score));
        $bands = self::bands();
        foreach ($bands as $band) {
            if ($s >= (float)$band['min']) {
                return $band;
            }
        }
        return $bands[count($bands) - 1];
    }

    /**
     * ارزیابی کامل یک امتیاز با در نظر گرفتن سابقه.
     *
     * @param float                 $score          امتیاز دوره جاری (۰ تا ۱۰۰)
     * @param array<int,string>     $previousRanks  کلید رتبه دوره‌های قبل، از
     *                                              نزدیک‌ترین دوره به دورترین.
     *
     * @return array{
     *   band:string, rank:string, outcome:string, tone:string, summary:string,
     *   score:float, occurrence:int, action:string,
     *   termination_right:bool, termination_window_days:int, notes:string
     * }
     */
    public static function evaluate(float $score, array $previousRanks = []): array
    {
        $band = self::band($score);
        $key  = (string)$band['key'];

        // چندمین بار متوالی: دوره جاری همیشه یک بار حساب می‌شود، سپس تا جایی
        // که رتبه دوره‌های قبل هم همین باشد شمارش ادامه می‌یابد. اولین رتبه
        // متفاوت، زنجیره را می‌شکند — «متوالی» بودن شرط صریح آیین‌نامه است.
        $occurrence = 1;
        foreach ($previousRanks as $prev) {
            if ($prev !== $key) {
                break;
            }
            $occurrence++;
        }

        // اگر تکرار از آخرین ردیف جدول فراتر رفت، همان آخرین اقدام ادامه دارد.
        $steps  = $band['occurrences'];
        $maxKey = max(array_keys($steps));
        $action = (string)$steps[min($occurrence, $maxKey)];

        $trigger = self::terminationTriggers()[$key] ?? null;
        $window  = self::terminationWindowDays();
        $canTerminate = $trigger !== null && $occurrence >= $trigger;

        $notes = '';
        if ($canTerminate) {
            $notes = sprintf(
                'با احراز %s بار متوالی رتبه «%s»، طرف اول از تاریخ اعلام رتبه به مدت %s روز حق فسخ دارد (ماده ۳۹).',
                fa((string)$occurrence),
                (string)$band['rank'],
                fa((string)$window)
            );
        } elseif ($occurrence > $maxKey) {
            $notes = 'تکرار فراتر از ردیف‌های جدول؛ آخرین اقدام تعریف‌شده ادامه می‌یابد.';
        }

        return [
            'band'                    => $key,
            'rank'                    => (string)$band['rank'],
            'outcome'                 => (string)$band['outcome'],
            'tone'                    => (string)$band['tone'],
            'summary'                 => (string)$band['summary'],
            'score'                   => round($score, 2),
            'occurrence'              => $occurrence,
            'action'                  => $action,
            'termination_right'       => $canTerminate,
            'termination_window_days' => $window,
            'notes'                   => $notes,
        ];
    }

    /** برچسب فارسی یک کلید باند. */
    public static function rankLabel(string $bandKey): string
    {
        foreach (self::bands() as $b) {
            if ($b['key'] === $bandKey) {
                return (string)$b['rank'];
            }
        }
        return $bandKey;
    }
}
