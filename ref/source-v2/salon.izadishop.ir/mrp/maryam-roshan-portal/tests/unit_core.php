<?php
declare(strict_types=1);

/** Router, response envelope and booking-rule tests (no database). */

use App\Core\Exceptions\HttpException;
use App\Core\Response;
use App\Core\Router;
use App\Services\AppointmentService;

T::suite('مسیریاب');

$router = new Router();
$router->get('/', 'Public_\HomeController@index');
$router->get('/services/{slug}', 'Public_\HomeController@service');
$router->post('/admin/customers', 'Admin\CustomerController@store');
$router->group(['prefix' => '/admin', 'middleware' => ['Auth']], function ($r): void {
    $r->get('/customers/{id}', 'Admin\CustomerController@show');
});

$m = $router->match('GET', '/');
T::same('Public_\HomeController@index', $m['handler'], 'مسیر ریشه پیدا می‌شود');

$m = $router->match('GET', '/services/hair-cut');
T::same('hair-cut', $m['params']['slug'], 'پارامتر مسیر استخراج می‌شود');

$m = $router->match('GET', '/services/کوتاهی-مو');
T::same('کوتاهی-مو', $m['params']['slug'], 'پارامتر فارسی در URL پشتیبانی می‌شود');

$m = $router->match('GET', '/admin/customers/42');
T::same('42', $m['params']['id'], 'مسیر گروهی با پیشوند کار می‌کند');
T::ok(in_array('Auth', $m['middleware'], true), 'میان‌افزار گروه اعمال می‌شود');

T::throws(static fn () => $router->match('GET', '/no-such-page'), HttpException::class, 'مسیر ناموجود ۴۰۴ می‌دهد');

try {
    $router->match('DELETE', '/admin/customers');
} catch (HttpException $e) {
    T::same(405, $e->status(), 'متد اشتباه ۴۰۵ می‌دهد نه ۴۰۴');
}

T::suite('پوشش پاسخ API');

$ok = json_decode(Response::success(['id' => 1], ['total' => 5])->body(), true);
T::ok($ok['success'] === true, 'پاسخ موفق پرچم success دارد');
T::same(1, $ok['data']['id'], 'داده در کلید data قرار می‌گیرد');
T::same(5, $ok['meta']['total'], 'متادیتا ضمیمه می‌شود');

$errResponse = Response::error('DOUBLE_BOOKING', 'این بازه زمانی رزرو شده است.', 409);
$err = json_decode($errResponse->body(), true);
T::ok($err['success'] === false, 'پاسخ خطا پرچم success=false دارد');
T::same('DOUBLE_BOOKING', $err['error']['code'], 'کد خطای ماشین‌خوان موجود است');
T::same(409, $errResponse->status(), 'کد وضعیت HTTP درست است');
T::ok(str_contains($err['error']['message'], 'رزرو'), 'پیام خطا فارسی است');

T::suite('قوانین نوبت‌دهی');

T::same(0, AppointmentService::weekdayIndex('2024-03-23'), 'شنبه اندیس ۰ دارد');
T::same(6, AppointmentService::weekdayIndex('2024-03-22'), 'جمعه اندیس ۶ دارد');
T::same(1, AppointmentService::weekdayIndex('2024-03-24'), 'یکشنبه اندیس ۱ دارد');

T::ok(isset(AppointmentService::STATUSES['CONFIRMED']), 'وضعیت CONFIRMED تعریف شده است');
T::same('تکمیل شده', AppointmentService::statusLabel('COMPLETED'), 'برچسب فارسی وضعیت');

$transitions = AppointmentService::TRANSITIONS;
T::ok(in_array('CONFIRMED', $transitions['PENDING'], true), 'PENDING به CONFIRMED می‌رود');
T::ok(!in_array('COMPLETED', $transitions['PENDING'], true), 'PENDING مستقیم COMPLETED نمی‌شود');
T::same([], $transitions['COMPLETED'], 'COMPLETED وضعیت نهایی است');
T::same([], $transitions['CANCELLED'], 'CANCELLED وضعیت نهایی است');

T::suite('پیامک بدون کلید سرویس');

$provider = new \App\Services\Sms\LogSmsProvider();
$result = $provider->send('09121234567', 'پیام آزمایشی');
T::ok($result['success'] === true, 'ارائه‌دهنده لاگ بدون کلید کار می‌کند');
T::ok(!empty($result['reference']), 'شناسه پیگیری پیام برگردانده می‌شود');
T::same('log', $provider->name(), 'نام ارائه‌دهنده پیش‌فرض log است');

T::suite('View — انتقال متغیرها به نما');

/*
 * رگرسیون: renderRaw متغیرهای نما را با extract در همان اسکوپی باز می‌کند که
 * متغیرهای محلی خودش قرار دارند. با EXTR_SKIP، هر کلیدی که با یک متغیر محلی
 * هم‌نام بود بی‌صدا نادیده گرفته می‌شد؛ در نتیجه نمایی که کلید «data» می‌گرفت،
 * به‌جای داده خودش پارامتر $data همان متد (کل کیف متغیرها) را می‌دید و همه
 * فیلدها خالی رندر می‌شدند، در حالی که پایگاه داده مقدار درست داشت.
 *
 * این آزمون دقیقاً همان نام‌های خطرناک را می‌فرستد.
 */
$tmp = sys_get_temp_dir() . '/mr_view_test_' . getmypid();
@mkdir($tmp . '/views', 0777, true);
file_put_contents(
    $tmp . '/views/probe.php',
    '<?= $data["k"] ?>|<?= $template ?>|<?= $file ?>|<?= $vars ?>'
);

$prevPath = \App\Core\Config::get('app.views_path');
\App\Core\Config::set('app.views_path', $tmp . '/views');
$outHtml = \App\Core\View::renderRaw('probe', [
    'data'     => ['k' => 'answer'],
    'template' => 'T',
    'file'     => 'F',
    'vars'     => 'V',
]);
\App\Core\Config::set('app.views_path', $prevPath);
@unlink($tmp . '/views/probe.php');
@rmdir($tmp . '/views');
@rmdir($tmp);

T::same('answer|T|F|V', $outHtml, 'نما متغیرهای خود را می‌گیرد، نه متغیرهای داخلی View');

/* ------------------------------------------------------------------ */
/* Env — خواندن .env                                                    */
/* ------------------------------------------------------------------ */

T::suite('Env — تجزیه فایل .env');

/*
 * کامنت هم‌خط باید حذف شود. این یک باگ واقعی بود: کاربر فایلی با الگوی
 * «APP_DEBUG=true   # در production حتماً false» داشت و مقدار APP_DEBUG
 * رشته‌ای غیرخالی می‌شد — یعنی در production خطاها به بازدیدکننده نشان
 * داده می‌شد. حالا هر حالت جداگانه آزموده می‌شود.
 */
$envFile = sys_get_temp_dir() . '/mr_probe_' . getmypid() . '.env';
file_put_contents($envFile, implode("\n", [
    'APP_ENV=local              # local | production',
    'APP_DEBUG=true             # در production حتماً false',
    'APP_NAME="سالن زیبایی مریم روشن"',
    'AI_API_KEY=sk-abc123#notacomment',
    'QUOTED_HASH="pa#ss word"',
    'TABBED=value	# کامنت با تب',
    '# خط کاملاً کامنت',
    'PLAIN=simple',
    'ONLYCOMMENT=   # مقدار را بعداً بگذارید',
]));

$load = new ReflectionMethod(\App\Core\Env::class, 'load');
$vars = new ReflectionProperty(\App\Core\Env::class, 'vars');
$done = new ReflectionProperty(\App\Core\Env::class, 'loaded');
$vars->setAccessible(true);
$done->setAccessible(true);
$keep = $vars->getValue();

$vars->setValue(null, []);
$done->setValue(null, false);
$load->invoke(null, $envFile);

T::same('local', \App\Core\Env::get('APP_ENV'), 'کامنت هم‌خط از مقدار حذف می‌شود');
T::same(true, \App\Core\Env::get('APP_DEBUG'), 'APP_DEBUG با کامنت هم‌خط، بولین درست می‌دهد');
T::same('سالن زیبایی مریم روشن', \App\Core\Env::get('APP_NAME'), 'مقدار داخل گیومه سالم می‌ماند');
T::same('sk-abc123#notacomment', \App\Core\Env::get('AI_API_KEY'), 'هش بدون فاصله جزء مقدار است، نه کامنت');
T::same('pa#ss word', \App\Core\Env::get('QUOTED_HASH'), 'هش داخل گیومه کامنت به حساب نمی‌آید');
T::same('value', \App\Core\Env::get('TABBED'), 'کامنت پس از تب هم حذف می‌شود');
T::same('simple', \App\Core\Env::get('PLAIN'), 'مقدار ساده بدون تغییر خوانده می‌شود');
T::same('', \App\Core\Env::get('ONLYCOMMENT'), 'مقدار خالیِ دارای کامنت، رشته خالی است نه متن کامنت');
T::same(null, \App\Core\Env::get('__NOT_SET__'), 'کلید ناموجود، مقدار پیش‌فرض می‌دهد');

$vars->setValue(null, $keep);
$done->setValue(null, true);
@unlink($envFile);

/* ------------------------------------------------------------------ */
/* Crypto — رازهایی که ناگزیر در پایگاه داده می‌نشینند                  */
/* ------------------------------------------------------------------ */

T::suite('Crypto — رمزنگاری کلید سرویس');

/*
 * این کلاس کلید API را پیش از ذخیره در settings رمز می‌کند. اگر بشکند،
 * کلید یا لو می‌رود یا خوانده نمی‌شود — پس هر خاصیت جداگانه آزموده می‌شود،
 * از جمله دو موردی که اغلب فراموش می‌شوند: تصادفی بودن IV و تشخیص دستکاری.
 */
$cvars = new ReflectionProperty(\App\Core\Env::class, 'vars');
$cdone = new ReflectionProperty(\App\Core\Env::class, 'loaded');
$cvars->setAccessible(true);
$cdone->setAccessible(true);
$cKeep = $cvars->getValue();

$cvars->setValue(null, ['APP_KEY' => 'devkey0123456789devkey0123456789']);
$cdone->setValue(null, true);

$secret = 'sk-test-abcdefghijklmnopqrstuvwxyz0123456789';
$cipher = \App\Core\Crypto::encrypt($secret);

T::ok(\App\Core\Crypto::available(), 'با APP_KEY معتبر، رمزنگاری در دسترس است');
T::ok(str_starts_with($cipher, 'enc:v1:'), 'خروجی پیشوند نسخه دارد تا ارتقای الگوریتم ممکن بماند');
T::ok(!str_contains($cipher, 'abcdefghijkl'), 'راز خام در متن رمزشده دیده نمی‌شود');
T::same($secret, \App\Core\Crypto::decrypt($cipher), 'رمزگشایی عیناً همان راز را برمی‌گرداند');
T::ok($cipher !== \App\Core\Crypto::encrypt($secret), 'هر بار رمزنگاری خروجی متفاوت می‌دهد (IV تصادفی)');

// GCM اصالت را تضمین می‌کند: مقدار دستکاری‌شده باید شکست بخورد، نه
// بی‌سروصدا به داده بی‌معنی تبدیل شود.
T::same(null, \App\Core\Crypto::decrypt(substr($cipher, 0, -4) . 'AAAA'),
    'مقدار دستکاری‌شده رمزگشایی نمی‌شود');

$cvars->setValue(null, ['APP_KEY' => 'otherkey0123456789otherkey012345']);
T::same(null, \App\Core\Crypto::decrypt($cipher), 'با APP_KEY دیگر، رمزگشایی ناممکن است');
$cvars->setValue(null, ['APP_KEY' => 'devkey0123456789devkey0123456789']);

// مسیر ارتقا: مقداری که پیش از فعال شدن رمزنگاری ذخیره شده نباید گم شود.
T::same('legacy-plain', \App\Core\Crypto::decrypt('legacy-plain'),
    'مقدار رمزنشده قدیمی دست‌نخورده برمی‌گردد');
T::same(null, \App\Core\Crypto::decrypt(''), 'رشته خالی null می‌دهد');
T::same('', \App\Core\Crypto::encrypt(''), 'رمزنگاری رشته خالی، رشته خالی است');

$masked = \App\Core\Crypto::mask($secret);
T::ok(!str_contains($masked, 'defghijk'), 'ماسک میانه راز را فاش نمی‌کند');
T::ok(str_starts_with($masked, 'sk-tes') && str_ends_with($masked, '6789'),
    'ماسک ابتدا و انتها را برای تشخیص نگه می‌دارد');
T::ok(\App\Core\Crypto::isEncrypted($cipher) && !\App\Core\Crypto::isEncrypted($secret),
    'مقدار رمزشده از رمزنشده تشخیص داده می‌شود');

$cvars->setValue(null, []);
T::ok(!\App\Core\Crypto::available(), 'بدون APP_KEY، رمزنگاری در دسترس نیست');

$cvars->setValue(null, $cKeep);
$cdone->setValue(null, true);

// ===================================================================
// یکدست‌سازی شماره موبایل در ثبت‌نام مشتری
//
// اگر یک شماره به چند شکل ذخیره شود، تشخیص «حساب تکراری» شکست می‌خورد
// و مشتری صاحب دو پرونده می‌شود — سابقه و امتیازش دو تکه می‌شود.
// ===================================================================
T::suite('ثبت‌نام مشتری — یکدست‌سازی موبایل');

$norm = [\App\Services\CustomerRegistrationService::class, 'normalizeMobile'];

T::same('09121234567', $norm('09121234567'), 'شکل استاندارد بدون تغییر می‌ماند');
T::same('09121234567', $norm('+989121234567'), 'پیش‌شماره ۹۸+ به صفر تبدیل می‌شود');
T::same('09121234567', $norm('00989121234567'), 'پیش‌شماره ۰۰۹۸ به صفر تبدیل می‌شود');
T::same('09121234567', $norm('989121234567'), 'پیش‌شماره ۹۸ بدون علامت هم پذیرفته می‌شود');
T::same('09121234567', $norm('9121234567'), 'شماره بدون صفر ابتدایی تکمیل می‌شود');
T::same('09121234567', $norm('۰۹۱۲۱۲۳۴۵۶۷'), 'ارقام فارسی به انگلیسی تبدیل می‌شوند');
T::same('09121234567', $norm('٠٩١٢١٢٣٤٥٦٧'), 'ارقام عربی به انگلیسی تبدیل می‌شوند');
T::same('09121234567', $norm('0912 123 4567'), 'فاصله‌ها حذف می‌شوند');
T::same('09121234567', $norm('0912-123-4567'), 'خط تیره حذف می‌شود');
T::same('', $norm(''), 'رشته خالی، خالی می‌ماند');
T::same('', $norm('بدون رقم'), 'متن بدون رقم به رشته خالی می‌رسد');
