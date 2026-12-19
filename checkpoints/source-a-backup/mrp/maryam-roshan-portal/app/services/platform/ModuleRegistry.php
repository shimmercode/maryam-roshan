<?php

declare(strict_types=1);

namespace App\Services\Platform;

/**
 * دفتر ثبت ماژول‌های اختصاصی.
 *
 * چرا اعلانی (declarative) و نه سی کنترلر جداگانه؟
 *
 * این سی ماژول همگی یک الگوی یکسان دارند: فهرست، جستجو، افزودن، ویرایش،
 * حذف نرم، و چند فیلد مخصوص خودشان. اگر برای هرکدام کنترلر و ویوی جدا
 * می‌نوشتیم، سی نسخه‌ی کپی‌شده از یک منطق داشتیم که هر اصلاح امنیتی باید
 * سی بار تکرار می‌شد — و یک‌جا فراموش می‌شد.
 *
 * در عوض، هر ماژول فقط «توصیف» می‌شود و یک کنترلر و یک ویوی مشترک همه را
 * اجرا می‌کنند. اعتبارسنجی، مجوز، ثبت رویداد و حذف نرم یک‌بار نوشته شده و
 * برای همه یکسان اعمال می‌شود.
 *
 * ماژولی که بعداً نیاز به منطق ویژه پیدا کند، می‌تواند کنترلر اختصاصی خود
 * را بگیرد بدون اینکه بقیه دست بخورند.
 *
 * شکل هر فیلد:
 *   ['name', 'برچسب', نوع, گزینه‌ها]
 * نوع‌ها: text, textarea, number, money, date, datetime, select, bool, ref
 */
final class ModuleRegistry
{
    /**
     * @return array<string,array{
     *   title:string, icon:string, group:string, permission:string,
     *   description:string, fields:list<array<int,mixed>>
     * }>
     */
    public static function all(): array
    {
        return [

            // ---------- گروه: عملیات سالن ----------

            'equipment' => [
                'title' => 'تجهیزات و دستگاه‌ها', 'icon' => 'bi-cpu', 'group' => 'عملیات',
                'permission' => 'inventory.view',
                'description' => 'شناسنامه دستگاه‌ها، گارانتی و وضعیت آن‌ها',
                'fields' => [
                    ['name', 'نام دستگاه', 'text', ['required' => true]],
                    ['serial_no', 'شماره سریال', 'text', []],
                    ['brand', 'برند', 'text', []],
                    ['purchase_date', 'تاریخ خرید', 'date', []],
                    ['purchase_price', 'مبلغ خرید', 'money', []],
                    ['warranty_until', 'پایان گارانتی', 'date', []],
                    ['location', 'محل استقرار', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ACTIVE' => 'فعال', 'REPAIR' => 'در تعمیر',
                        'IDLE' => 'بلااستفاده', 'RETIRED' => 'از رده خارج',
                    ]]],
                    ['notes', 'توضیحات', 'textarea', []],
                ],
            ],

            'maintenance' => [
                'title' => 'نگهداری و تعمیرات', 'icon' => 'bi-tools', 'group' => 'عملیات',
                'permission' => 'inventory.view',
                'description' => 'برنامه سرویس دوره‌ای و سابقه تعمیر تجهیزات',
                'fields' => [
                    ['title', 'عنوان', 'text', ['required' => true]],
                    ['equipment_name', 'دستگاه', 'text', []],
                    ['kind', 'نوع', 'select', ['options' => [
                        'PREVENTIVE' => 'پیشگیرانه', 'REPAIR' => 'تعمیر', 'CALIBRATION' => 'کالیبراسیون',
                    ]]],
                    ['scheduled_date', 'تاریخ برنامه‌ریزی', 'date', []],
                    ['done_date', 'تاریخ انجام', 'date', []],
                    ['cost', 'هزینه', 'money', []],
                    ['vendor', 'سرویس‌دهنده', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PLANNED' => 'برنامه‌ریزی‌شده', 'DONE' => 'انجام‌شده', 'OVERDUE' => 'عقب‌افتاده',
                    ]]],
                    ['notes', 'شرح', 'textarea', []],
                ],
            ],

            'consumables' => [
                'title' => 'مواد مصرفی', 'icon' => 'bi-droplet-half', 'group' => 'عملیات',
                'permission' => 'inventory.view',
                'description' => 'ردیابی مصرف مواد در هر خدمت و هشدار ته‌کشیدن',
                'fields' => [
                    ['name', 'نام ماده', 'text', ['required' => true]],
                    ['unit', 'واحد', 'text', []],
                    ['stock_qty', 'موجودی', 'number', []],
                    ['min_qty', 'حداقل موجودی', 'number', []],
                    ['unit_cost', 'بهای واحد', 'money', []],
                    ['supplier', 'تأمین‌کننده', 'text', []],
                    ['expiry_date', 'تاریخ انقضا', 'date', []],
                    ['notes', 'توضیحات', 'textarea', []],
                ],
            ],

            'sterilization' => [
                'title' => 'بهداشت و استریلیزاسیون', 'icon' => 'bi-shield-check', 'group' => 'عملیات',
                'permission' => 'settings.manage',
                'description' => 'ثبت چرخه‌های ضدعفونی و کنترل بهداشتی',
                'fields' => [
                    ['cycle_no', 'شماره چرخه', 'text', ['required' => true]],
                    ['device', 'دستگاه اتوکلاو', 'text', []],
                    ['run_at', 'زمان اجرا', 'datetime', []],
                    ['operator', 'مسئول', 'text', []],
                    ['items_count', 'تعداد اقلام', 'number', []],
                    ['result', 'نتیجه', 'select', ['options' => [
                        'PASS' => 'قبول', 'FAIL' => 'مردود', 'RETEST' => 'نیاز به تکرار',
                    ]]],
                    ['notes', 'ملاحظات', 'textarea', []],
                ],
            ],

            'incidents' => [
                'title' => 'ثبت حوادث و شکایات فنی', 'icon' => 'bi-exclamation-triangle',
                'group' => 'عملیات', 'permission' => 'settings.manage',
                'description' => 'رخدادهای ایمنی، واکنش حساسیتی و اقدام اصلاحی',
                'fields' => [
                    ['title', 'عنوان رخداد', 'text', ['required' => true]],
                    ['occurred_at', 'زمان وقوع', 'datetime', []],
                    ['severity', 'شدت', 'select', ['options' => [
                        'LOW' => 'کم', 'MEDIUM' => 'متوسط', 'HIGH' => 'زیاد', 'CRITICAL' => 'بحرانی',
                    ]]],
                    ['customer_name', 'مشتری مرتبط', 'text', []],
                    ['staff_name', 'پرسنل مرتبط', 'text', []],
                    ['description', 'شرح رخداد', 'textarea', ['required' => true]],
                    ['action_taken', 'اقدام انجام‌شده', 'textarea', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'OPEN' => 'باز', 'INVESTIGATING' => 'در حال بررسی', 'CLOSED' => 'بسته‌شده',
                    ]]],
                ],
            ],

            'checklists' => [
                'title' => 'چک‌لیست‌های روزانه', 'icon' => 'bi-check2-square', 'group' => 'عملیات',
                'permission' => 'staff.view',
                'description' => 'چک‌لیست باز و بست سالن و کنترل نظافت',
                'fields' => [
                    ['title', 'عنوان چک‌لیست', 'text', ['required' => true]],
                    ['shift', 'شیفت', 'select', ['options' => [
                        'OPEN' => 'بازگشایی', 'CLOSE' => 'بستن', 'MID' => 'میان‌روز',
                    ]]],
                    ['for_date', 'تاریخ', 'date', []],
                    ['responsible', 'مسئول', 'text', []],
                    ['items_total', 'تعداد بند', 'number', []],
                    ['items_done', 'انجام‌شده', 'number', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PENDING' => 'در انتظار', 'DONE' => 'تکمیل', 'PARTIAL' => 'ناقص',
                    ]]],
                    ['notes', 'ملاحظات', 'textarea', []],
                ],
            ],

            // ---------- گروه: مشتری ----------

            'consultations' => [
                'title' => 'مشاوره تخصصی', 'icon' => 'bi-chat-square-heart', 'group' => 'مشتری',
                'permission' => 'customers.view',
                'description' => 'جلسات مشاوره پیش از خدمت و نتیجه آن',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['consultant', 'مشاور', 'text', []],
                    ['held_at', 'زمان جلسه', 'datetime', []],
                    ['topic', 'موضوع', 'text', []],
                    ['skin_type', 'نوع پوست/مو', 'text', []],
                    ['recommendation', 'توصیه', 'textarea', []],
                    ['outcome', 'نتیجه', 'select', ['options' => [
                        'BOOKED' => 'منجر به نوبت', 'THINKING' => 'در حال تصمیم', 'DECLINED' => 'منصرف',
                    ]]],
                ],
            ],

            'treatment_plans' => [
                'title' => 'طرح درمان چندجلسه‌ای', 'icon' => 'bi-list-check', 'group' => 'مشتری',
                'permission' => 'customers.view',
                'description' => 'دوره‌های چندجلسه‌ای و پیگیری پیشرفت آن‌ها',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['plan_title', 'عنوان طرح', 'text', ['required' => true]],
                    ['sessions_total', 'تعداد کل جلسات', 'number', []],
                    ['sessions_done', 'جلسات انجام‌شده', 'number', []],
                    ['start_date', 'تاریخ شروع', 'date', []],
                    ['end_date', 'تاریخ پایان', 'date', []],
                    ['total_price', 'مبلغ کل', 'money', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ACTIVE' => 'در جریان', 'COMPLETED' => 'تکمیل', 'PAUSED' => 'متوقف', 'CANCELLED' => 'لغو',
                    ]]],
                    ['notes', 'یادداشت', 'textarea', []],
                ],
            ],

            'before_after' => [
                'title' => 'آلبوم قبل و بعد', 'icon' => 'bi-images', 'group' => 'مشتری',
                'permission' => 'customers.view',
                'description' => 'ثبت نتیجه کار با رضایت‌نامه تصویری مشتری',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['service_name', 'خدمت', 'text', []],
                    ['taken_at', 'تاریخ ثبت', 'date', []],
                    ['before_path', 'نشانی تصویر قبل', 'text', []],
                    ['after_path', 'نشانی تصویر بعد', 'text', []],
                    ['consent', 'رضایت انتشار', 'bool', []],
                    ['notes', 'توضیح', 'textarea', []],
                ],
            ],

            'allergies' => [
                'title' => 'سوابق حساسیت', 'icon' => 'bi-heart-pulse', 'group' => 'مشتری',
                'permission' => 'customers.view',
                'description' => 'حساسیت‌ها و منع‌های پزشکی مشتری — پیش از هر خدمت دیده شود',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['allergen', 'ماده حساسیت‌زا', 'text', ['required' => true]],
                    ['severity', 'شدت', 'select', ['options' => [
                        'MILD' => 'خفیف', 'MODERATE' => 'متوسط', 'SEVERE' => 'شدید',
                    ]]],
                    ['reaction', 'نوع واکنش', 'text', []],
                    ['recorded_at', 'تاریخ ثبت', 'date', []],
                    ['notes', 'توضیحات', 'textarea', []],
                ],
            ],

            'referrals' => [
                'title' => 'معرفی مشتری', 'icon' => 'bi-share', 'group' => 'مشتری',
                'permission' => 'marketing.view',
                'description' => 'زنجیره معرفی مشتریان و پاداش معرف',
                'fields' => [
                    ['referrer_name', 'معرف', 'text', ['required' => true]],
                    ['referred_name', 'معرفی‌شده', 'text', ['required' => true]],
                    ['referred_at', 'تاریخ معرفی', 'date', []],
                    ['reward_type', 'نوع پاداش', 'select', ['options' => [
                        'POINTS' => 'امتیاز', 'DISCOUNT' => 'تخفیف', 'CREDIT' => 'اعتبار کیف پول',
                    ]]],
                    ['reward_value', 'مقدار پاداش', 'number', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PENDING' => 'در انتظار', 'GRANTED' => 'اعطا شد', 'REJECTED' => 'رد شد',
                    ]]],
                ],
            ],

            'giftcards' => [
                'title' => 'کارت هدیه', 'icon' => 'bi-gift', 'group' => 'مشتری',
                'permission' => 'finance.view',
                'description' => 'صدور و رهگیری کارت‌های هدیه',
                'fields' => [
                    ['code', 'کد کارت', 'text', ['required' => true]],
                    ['buyer_name', 'خریدار', 'text', []],
                    ['holder_name', 'دارنده', 'text', []],
                    ['amount', 'مبلغ', 'money', ['required' => true]],
                    ['used_amount', 'مبلغ استفاده‌شده', 'money', []],
                    ['issued_at', 'تاریخ صدور', 'date', []],
                    ['expires_at', 'تاریخ انقضا', 'date', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ACTIVE' => 'فعال', 'USED' => 'مصرف‌شده', 'EXPIRED' => 'منقضی', 'VOID' => 'باطل',
                    ]]],
                ],
            ],

            'memberships' => [
                'title' => 'اشتراک و عضویت', 'icon' => 'bi-person-badge-fill', 'group' => 'مشتری',
                'permission' => 'finance.view',
                'description' => 'طرح‌های اشتراک ماهانه و اعتبار دوره‌ای',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['plan_name', 'طرح', 'text', ['required' => true]],
                    ['start_date', 'شروع', 'date', []],
                    ['end_date', 'پایان', 'date', []],
                    ['fee', 'حق اشتراک', 'money', []],
                    ['sessions_quota', 'سقف جلسات', 'number', []],
                    ['sessions_used', 'استفاده‌شده', 'number', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ACTIVE' => 'فعال', 'EXPIRED' => 'منقضی', 'CANCELLED' => 'لغو',
                    ]]],
                ],
            ],

            'packages' => [
                'title' => 'بسته‌های خدمت', 'icon' => 'bi-box2-heart', 'group' => 'مشتری',
                'permission' => 'services.view',
                'description' => 'بسته‌های ترکیبی خدمات با قیمت ویژه',
                'fields' => [
                    ['name', 'نام بسته', 'text', ['required' => true]],
                    ['services_list', 'خدمات شامل', 'textarea', []],
                    ['normal_price', 'قیمت عادی', 'money', []],
                    ['package_price', 'قیمت بسته', 'money', []],
                    ['valid_days', 'اعتبار (روز)', 'number', []],
                    ['is_active', 'فعال', 'bool', []],
                    ['notes', 'توضیحات', 'textarea', []],
                ],
            ],

            // ---------- گروه: منابع انسانی ----------

            'leave_requests' => [
                'title' => 'درخواست مرخصی', 'icon' => 'bi-calendar-minus', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'ثبت و تأیید مرخصی پرسنل',
                'fields' => [
                    ['staff_name', 'پرسنل', 'text', ['required' => true]],
                    ['kind', 'نوع', 'select', ['options' => [
                        'PAID' => 'استحقاقی', 'UNPAID' => 'بدون حقوق', 'SICK' => 'استعلاجی', 'HOURLY' => 'ساعتی',
                    ]]],
                    ['from_date', 'از تاریخ', 'date', ['required' => true]],
                    ['to_date', 'تا تاریخ', 'date', []],
                    ['days', 'تعداد روز', 'number', []],
                    ['reason', 'دلیل', 'textarea', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PENDING' => 'در انتظار تأیید', 'APPROVED' => 'تأیید شد', 'REJECTED' => 'رد شد',
                    ]]],
                ],
            ],

            'trainings' => [
                'title' => 'آموزش و دوره‌ها', 'icon' => 'bi-mortarboard', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'دوره‌های آموزشی پرسنل و گواهی‌نامه‌ها',
                'fields' => [
                    ['title', 'عنوان دوره', 'text', ['required' => true]],
                    ['staff_name', 'شرکت‌کننده', 'text', []],
                    ['provider', 'برگزارکننده', 'text', []],
                    ['held_at', 'تاریخ برگزاری', 'date', []],
                    ['hours', 'ساعت', 'number', []],
                    ['cost', 'هزینه', 'money', []],
                    ['certificate_no', 'شماره گواهی', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PLANNED' => 'برنامه‌ریزی‌شده', 'DONE' => 'گذرانده', 'FAILED' => 'ناتمام',
                    ]]],
                ],
            ],

            'skills' => [
                'title' => 'مهارت و صلاحیت', 'icon' => 'bi-patch-check', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'ماتریس مهارت پرسنل و مجوز ارائه هر خدمت',
                'fields' => [
                    ['staff_name', 'پرسنل', 'text', ['required' => true]],
                    ['skill', 'مهارت / خدمت', 'text', ['required' => true]],
                    ['level', 'سطح', 'select', ['options' => [
                        'TRAINEE' => 'کارآموز', 'JUNIOR' => 'مقدماتی',
                        'SENIOR' => 'حرفه‌ای', 'MASTER' => 'مدرس',
                    ]]],
                    ['certified_at', 'تاریخ احراز', 'date', []],
                    ['expires_at', 'اعتبار تا', 'date', []],
                    ['can_perform', 'مجاز به ارائه', 'bool', []],
                ],
            ],

            'shifts' => [
                'title' => 'برنامه شیفت', 'icon' => 'bi-calendar-week', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'زمان‌بندی شیفت پرسنل و پوشش ساعات کاری',
                'fields' => [
                    ['staff_name', 'پرسنل', 'text', ['required' => true]],
                    ['for_date', 'تاریخ', 'date', ['required' => true]],
                    ['start_time', 'ساعت شروع', 'text', []],
                    ['end_time', 'ساعت پایان', 'text', []],
                    ['branch', 'شعبه', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PLANNED' => 'برنامه‌ریزی‌شده', 'WORKED' => 'انجام‌شده',
                        'ABSENT' => 'غیبت', 'SWAPPED' => 'جابه‌جا شده',
                    ]]],
                    ['notes', 'ملاحظات', 'textarea', []],
                ],
            ],

            'payroll' => [
                'title' => 'حقوق و دستمزد', 'icon' => 'bi-cash-coin', 'group' => 'منابع انسانی',
                'permission' => 'finance.view',
                'description' => 'فیش حقوقی دوره‌ای شامل پورسانت و کسورات',
                'fields' => [
                    ['staff_name', 'پرسنل', 'text', ['required' => true]],
                    ['period', 'دوره', 'text', ['required' => true]],
                    ['base_salary', 'حقوق پایه', 'money', []],
                    ['commission', 'پورسانت', 'money', []],
                    ['bonus', 'پاداش', 'money', []],
                    ['deductions', 'کسورات', 'money', []],
                    ['insurance', 'بیمه', 'money', []],
                    ['net_pay', 'خالص پرداختی', 'money', []],
                    ['paid_at', 'تاریخ پرداخت', 'date', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'DRAFT' => 'پیش‌نویس', 'APPROVED' => 'تأییدشده', 'PAID' => 'پرداخت‌شده',
                    ]]],
                ],
            ],

            'disciplinary' => [
                'title' => 'سوابق انضباطی', 'icon' => 'bi-journal-x', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'تذکرها و اقدامات انضباطی مطابق آیین‌نامه',
                'fields' => [
                    ['staff_name', 'پرسنل', 'text', ['required' => true]],
                    ['occurred_at', 'تاریخ', 'date', []],
                    ['kind', 'نوع', 'select', ['options' => [
                        'VERBAL' => 'تذکر شفاهی', 'WRITTEN' => 'تذکر کتبی',
                        'PENALTY' => 'جریمه', 'TERMINATION' => 'قطع همکاری',
                    ]]],
                    ['reason', 'علت', 'textarea', ['required' => true]],
                    ['penalty_percent', 'درصد جریمه', 'number', []],
                    ['issued_by', 'صادرکننده', 'text', []],
                    ['acknowledged', 'ابلاغ شد', 'bool', []],
                ],
            ],

            'recruitment' => [
                'title' => 'جذب و استخدام', 'icon' => 'bi-person-plus-fill', 'group' => 'منابع انسانی',
                'permission' => 'staff.view',
                'description' => 'پیگیری متقاضیان همکاری از درخواست تا استخدام',
                'fields' => [
                    ['full_name', 'نام متقاضی', 'text', ['required' => true]],
                    ['mobile', 'موبایل', 'text', []],
                    ['position', 'سمت درخواستی', 'text', []],
                    ['applied_at', 'تاریخ درخواست', 'date', []],
                    ['experience_years', 'سابقه (سال)', 'number', []],
                    ['interview_at', 'زمان مصاحبه', 'datetime', []],
                    ['stage', 'مرحله', 'select', ['options' => [
                        'NEW' => 'جدید', 'SCREENING' => 'بررسی اولیه', 'INTERVIEW' => 'مصاحبه',
                        'TRIAL' => 'دوره آزمایشی', 'HIRED' => 'استخدام', 'REJECTED' => 'رد شده',
                    ]]],
                    ['notes', 'ارزیابی', 'textarea', []],
                ],
            ],

            // ---------- گروه: مالی ----------

            'budgets' => [
                'title' => 'بودجه‌ریزی', 'icon' => 'bi-clipboard-data', 'group' => 'مالی',
                'permission' => 'accounting.view',
                'description' => 'بودجه دوره‌ای هر سرفصل و انحراف از آن',
                'fields' => [
                    ['period', 'دوره', 'text', ['required' => true]],
                    ['category', 'سرفصل', 'text', ['required' => true]],
                    ['planned_amount', 'مبلغ مصوب', 'money', []],
                    ['actual_amount', 'مبلغ واقعی', 'money', []],
                    ['owner', 'مسئول', 'text', []],
                    ['notes', 'توضیحات', 'textarea', []],
                ],
            ],

            'petty_cash' => [
                'title' => 'تنخواه‌گردان', 'icon' => 'bi-wallet', 'group' => 'مالی',
                'permission' => 'finance.view',
                'description' => 'دریافت و خرج تنخواه با مانده جاری',
                'fields' => [
                    ['holder', 'تنخواه‌دار', 'text', ['required' => true]],
                    ['happened_at', 'تاریخ', 'date', []],
                    ['direction', 'نوع', 'select', ['options' => [
                        'IN' => 'شارژ تنخواه', 'OUT' => 'هزینه',
                    ]]],
                    ['amount', 'مبلغ', 'money', ['required' => true]],
                    ['purpose', 'بابت', 'text', []],
                    ['receipt_no', 'شماره رسید', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PENDING' => 'در انتظار تأیید', 'APPROVED' => 'تأییدشده', 'REJECTED' => 'رد شده',
                    ]]],
                ],
            ],

            'tax_records' => [
                'title' => 'مالیات و عوارض', 'icon' => 'bi-bank', 'group' => 'مالی',
                'permission' => 'accounting.view',
                'description' => 'اظهارنامه‌ها، ارزش افزوده و مهلت‌های قانونی',
                'fields' => [
                    ['title', 'عنوان', 'text', ['required' => true]],
                    ['kind', 'نوع', 'select', ['options' => [
                        'VAT' => 'ارزش افزوده', 'INCOME' => 'عملکرد',
                        'PAYROLL' => 'حقوق', 'SEASONAL' => 'معاملات فصلی',
                    ]]],
                    ['period', 'دوره', 'text', []],
                    ['due_date', 'مهلت ارسال', 'date', []],
                    ['amount', 'مبلغ', 'money', []],
                    ['tracking_no', 'شماره پیگیری', 'text', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'PENDING' => 'در انتظار', 'SUBMITTED' => 'ارسال‌شده',
                        'PAID' => 'پرداخت‌شده', 'OVERDUE' => 'عقب‌افتاده',
                    ]]],
                ],
            ],

            'installments' => [
                'title' => 'فروش اقساطی', 'icon' => 'bi-calendar2-check', 'group' => 'مالی',
                'permission' => 'finance.view',
                'description' => 'اقساط خدمات گران‌قیمت و سررسید هر قسط',
                'fields' => [
                    ['customer_name', 'مشتری', 'text', ['required' => true]],
                    ['invoice_no', 'شماره فاکتور', 'text', []],
                    ['total_amount', 'مبلغ کل', 'money', []],
                    ['installment_no', 'شماره قسط', 'number', []],
                    ['due_date', 'سررسید', 'date', []],
                    ['amount', 'مبلغ قسط', 'money', []],
                    ['paid_at', 'تاریخ پرداخت', 'date', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'DUE' => 'سررسید نشده', 'PAID' => 'پرداخت‌شده', 'OVERDUE' => 'معوق',
                    ]]],
                ],
            ],

            'bank_recon' => [
                'title' => 'مغایرت‌گیری بانکی', 'icon' => 'bi-shuffle', 'group' => 'مالی',
                'permission' => 'accounting.view',
                'description' => 'تطبیق صورتحساب بانک با دفاتر داخلی',
                'fields' => [
                    ['bank_name', 'بانک', 'text', ['required' => true]],
                    ['statement_date', 'تاریخ صورتحساب', 'date', []],
                    ['bank_balance', 'مانده بانک', 'money', []],
                    ['book_balance', 'مانده دفاتر', 'money', []],
                    ['difference', 'اختلاف', 'money', []],
                    ['reason', 'علت اختلاف', 'textarea', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'OPEN' => 'باز', 'RESOLVED' => 'رفع‌شده',
                    ]]],
                ],
            ],

            'fixed_assets' => [
                'title' => 'دارایی ثابت و استهلاک', 'icon' => 'bi-building-gear', 'group' => 'مالی',
                'permission' => 'accounting.view',
                'description' => 'دفتر اموال و محاسبه استهلاک سالانه',
                'fields' => [
                    ['name', 'نام دارایی', 'text', ['required' => true]],
                    ['asset_code', 'کد اموال', 'text', []],
                    ['acquired_at', 'تاریخ تحصیل', 'date', []],
                    ['cost', 'بهای تمام‌شده', 'money', []],
                    ['useful_life_years', 'عمر مفید (سال)', 'number', []],
                    ['accumulated_depreciation', 'استهلاک انباشته', 'money', []],
                    ['book_value', 'ارزش دفتری', 'money', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'IN_USE' => 'در حال استفاده', 'SOLD' => 'فروخته‌شده', 'SCRAPPED' => 'اسقاط',
                    ]]],
                ],
            ],

            // ---------- گروه: رشد و اداری ----------

            'competitors' => [
                'title' => 'رصد رقبا', 'icon' => 'bi-binoculars', 'group' => 'رشد',
                'permission' => 'marketing.view',
                'description' => 'قیمت و خدمات رقبا برای تصمیم قیمت‌گذاری',
                'fields' => [
                    ['name', 'نام رقیب', 'text', ['required' => true]],
                    ['area', 'محدوده', 'text', []],
                    ['service_name', 'خدمت', 'text', []],
                    ['their_price', 'قیمت آن‌ها', 'money', []],
                    ['our_price', 'قیمت ما', 'money', []],
                    ['checked_at', 'تاریخ بررسی', 'date', []],
                    ['source', 'منبع', 'text', []],
                    ['notes', 'ملاحظات', 'textarea', []],
                ],
            ],

            'social_content' => [
                'title' => 'تقویم محتوا', 'icon' => 'bi-instagram', 'group' => 'رشد',
                'permission' => 'marketing.view',
                'description' => 'برنامه انتشار محتوا در شبکه‌های اجتماعی',
                'fields' => [
                    ['title', 'عنوان محتوا', 'text', ['required' => true]],
                    ['channel', 'کانال', 'select', ['options' => [
                        'INSTAGRAM' => 'اینستاگرام', 'TELEGRAM' => 'تلگرام',
                        'WHATSAPP' => 'واتساپ', 'SITE' => 'وب‌سایت',
                    ]]],
                    ['publish_at', 'زمان انتشار', 'datetime', []],
                    ['content_type', 'نوع', 'select', ['options' => [
                        'POST' => 'پست', 'STORY' => 'استوری', 'REEL' => 'ریلز', 'ARTICLE' => 'مقاله',
                    ]]],
                    ['caption', 'متن', 'textarea', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'IDEA' => 'ایده', 'READY' => 'آماده', 'PUBLISHED' => 'منتشرشده',
                    ]]],
                    ['engagement', 'تعامل', 'number', []],
                ],
            ],

            'goals' => [
                'title' => 'اهداف و شاخص‌ها', 'icon' => 'bi-bullseye', 'group' => 'رشد',
                'permission' => 'reports.view',
                'description' => 'هدف‌گذاری دوره‌ای و سنجش تحقق آن',
                'fields' => [
                    ['title', 'عنوان هدف', 'text', ['required' => true]],
                    ['period', 'دوره', 'text', []],
                    ['owner', 'مسئول', 'text', []],
                    ['metric', 'شاخص سنجش', 'text', []],
                    ['target_value', 'مقدار هدف', 'number', []],
                    ['current_value', 'مقدار فعلی', 'number', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ON_TRACK' => 'در مسیر', 'AT_RISK' => 'در خطر',
                        'ACHIEVED' => 'محقق شد', 'MISSED' => 'محقق نشد',
                    ]]],
                ],
            ],

            'meetings' => [
                'title' => 'جلسات و مصوبات', 'icon' => 'bi-people-fill', 'group' => 'اداری',
                'permission' => 'settings.manage',
                'description' => 'صورتجلسه‌های داخلی و پیگیری مصوبات',
                'fields' => [
                    ['title', 'موضوع جلسه', 'text', ['required' => true]],
                    ['held_at', 'زمان', 'datetime', []],
                    ['attendees', 'حاضران', 'textarea', []],
                    ['agenda', 'دستور جلسه', 'textarea', []],
                    ['decisions', 'مصوبات', 'textarea', []],
                    ['follow_up_by', 'پیگیری با', 'text', []],
                    ['due_date', 'مهلت اجرا', 'date', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'OPEN' => 'در جریان', 'DONE' => 'اجرا شد', 'CANCELLED' => 'منتفی',
                    ]]],
                ],
            ],

            'contracts_registry' => [
                'title' => 'دفتر قراردادها', 'icon' => 'bi-file-earmark-text', 'group' => 'اداری',
                'permission' => 'settings.manage',
                'description' => 'قراردادهای جاری، سررسید و هشدار تمدید',
                'fields' => [
                    ['title', 'عنوان قرارداد', 'text', ['required' => true]],
                    ['party', 'طرف قرارداد', 'text', []],
                    ['kind', 'نوع', 'select', ['options' => [
                        'STAFF' => 'پرسنلی', 'RENT' => 'اجاره', 'SUPPLIER' => 'تأمین',
                        'SERVICE' => 'خدماتی', 'OTHER' => 'سایر',
                    ]]],
                    ['start_date', 'تاریخ شروع', 'date', []],
                    ['end_date', 'تاریخ پایان', 'date', []],
                    ['amount', 'مبلغ', 'money', []],
                    ['renewal_alert_days', 'هشدار تمدید (روز)', 'number', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'ACTIVE' => 'جاری', 'EXPIRED' => 'منقضی', 'TERMINATED' => 'فسخ‌شده',
                    ]]],
                ],
            ],

            'licenses' => [
                'title' => 'مجوزها و گواهی‌ها', 'icon' => 'bi-award-fill', 'group' => 'اداری',
                'permission' => 'settings.manage',
                'description' => 'پروانه کسب، مجوز بهداشت و تاریخ تمدید آن‌ها',
                'fields' => [
                    ['title', 'عنوان مجوز', 'text', ['required' => true]],
                    ['issuer', 'مرجع صادرکننده', 'text', []],
                    ['license_no', 'شماره مجوز', 'text', []],
                    ['issued_at', 'تاریخ صدور', 'date', []],
                    ['expires_at', 'تاریخ انقضا', 'date', []],
                    ['renewal_cost', 'هزینه تمدید', 'money', []],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'VALID' => 'معتبر', 'EXPIRING' => 'نزدیک انقضا', 'EXPIRED' => 'منقضی',
                    ]]],
                    ['notes', 'ملاحظات', 'textarea', []],
                ],
            ],

            'knowledge_base' => [
                'title' => 'دانشنامه داخلی', 'icon' => 'bi-book', 'group' => 'اداری',
                'permission' => 'staff.view',
                'description' => 'دستورالعمل‌ها و پاسخ پرسش‌های پرتکرار پرسنل',
                'fields' => [
                    ['title', 'عنوان', 'text', ['required' => true]],
                    ['category', 'دسته', 'text', []],
                    ['body', 'متن', 'textarea', ['required' => true]],
                    ['tags', 'برچسب‌ها', 'text', []],
                    ['author', 'نویسنده', 'text', []],
                    ['updated_on', 'آخرین بازبینی', 'date', []],
                    ['is_published', 'منتشرشده', 'bool', []],
                ],
            ],

            'feedback_internal' => [
                'title' => 'بازخورد پرسنل', 'icon' => 'bi-megaphone-fill', 'group' => 'اداری',
                'permission' => 'staff.view',
                'description' => 'پیشنهادها و انتقادهای داخلی، با امکان ثبت ناشناس',
                'fields' => [
                    ['subject', 'موضوع', 'text', ['required' => true]],
                    ['submitted_at', 'تاریخ ثبت', 'date', []],
                    ['is_anonymous', 'ناشناس', 'bool', []],
                    ['staff_name', 'ثبت‌کننده', 'text', []],
                    ['body', 'متن بازخورد', 'textarea', ['required' => true]],
                    ['category', 'دسته', 'select', ['options' => [
                        'SUGGESTION' => 'پیشنهاد', 'COMPLAINT' => 'انتقاد',
                        'PRAISE' => 'قدردانی', 'OTHER' => 'سایر',
                    ]]],
                    ['status', 'وضعیت', 'select', ['options' => [
                        'NEW' => 'جدید', 'REVIEWING' => 'در حال بررسی',
                        'ACTIONED' => 'اقدام شد', 'CLOSED' => 'بسته‌شده',
                    ]]],
                ],
            ],
        ];
    }

    /** یک ماژول، یا null اگر نامش ناشناس باشد. */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * لایه حرفه‌ای توصیف ماژول؛ بدون تغییر Schema برای هر ماژول، اطلاعات
     * عملیاتی/حاکمیتی موردنیاز UI را یک‌جا استاندارد می‌کند.
     */
    public static function profile(string $key): array
    {
        $m = self::get($key) ?? [];
        $group = (string)($m['group'] ?? 'سایر');
        $key = strtolower($key);
        $profiles = [
            'finance' => ['mode' => 'FINANCIAL', 'label' => 'ماژول مالی', 'risk' => 'HIGH', 'workflow' => 'Draft → Review → Approved → Audit'],
            'accounting' => ['mode' => 'FINANCIAL', 'label' => 'هسته حسابداری', 'risk' => 'CRITICAL', 'workflow' => 'Capture → Journal → Ledger → Reconcile → Close'],
            'customers' => ['mode' => 'CRM', 'label' => 'مدیریت ارتباط با مشتری', 'risk' => 'MEDIUM', 'workflow' => 'Capture → Segment → Engage → Retain'],
            'staff' => ['mode' => 'HR', 'label' => 'منابع انسانی', 'risk' => 'HIGH', 'workflow' => 'Request → Review → Approve → Audit'],
            'operations' => ['mode' => 'OPERATIONS', 'label' => 'عملیات سالن', 'risk' => 'MEDIUM', 'workflow' => 'Plan → Execute → Monitor → Improve'],
            'integrations' => ['mode' => 'INTEGRATION', 'label' => 'اتصالات و سرویس‌ها', 'risk' => 'HIGH', 'workflow' => 'Connect → Test → Monitor → Recover'],
        ];
        $groupProfiles = [
            'عملیات' => $profiles['operations'],
            'مشتری' => $profiles['customers'],
            'منابع انسانی' => $profiles['staff'],
            'مالی' => $profiles['finance'],
            'حسابداری' => $profiles['accounting'],
            'اتصالات' => $profiles['integrations'],
        ];
        $base = $profiles[$group] ?? ($groupProfiles[$group] ?? ['mode' => 'BUSINESS', 'label' => 'ماژول تخصصی کسب‌وکار', 'risk' => 'MEDIUM', 'workflow' => 'Create → Process → Review → Report']);
        $base['field_count'] = count((array)($m['fields'] ?? []));
        $base['permission'] = (string)($m['permission'] ?? '');
        $base['group'] = $group;
        $base['key'] = $key;
        return $base;
    }

    /** نام جدول هر ماژول. پیشوند mod_ از برخورد با جداول اصلی جلوگیری می‌کند. */
    public static function table(string $key): string
    {
        return 'mod_' . $key;
    }

    /** ماژول‌ها به تفکیک گروه، برای ساخت منو. */
    public static function byGroup(): array
    {
        $out = [];
        foreach (self::all() as $key => $m) {
            $out[$m['group']][$key] = $m;
        }
        return $out;
    }
}
