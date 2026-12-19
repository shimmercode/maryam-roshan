#!/usr/bin/env python3
"""
تولید database/modules/forms_seed.sql از روی اسناد اصلی مجموعه.

اسناد مرجع (پوشه forms_src/extracted):
  فرم_ارزیابی_عملکرد_و_جدول_امتیازبندی_پرسنل_نسخه_6_1404.xlsx
  جدول مدیریت مشتریان.xlsx
  گزارش سفر مشتریان پرسنل.xlsx
  فرم آفر در لحظه.xlsx
  صورتجلسه_ارزیابی_عملکرد_پرسنل_نسخه_خام.docx
  قرارداد_مشارکت_در_منافع_صندلی_آذر_۱۴۰۴.docx
  آیین نامه - آذر ۱۴۰۴.docx

چرا اسکریپت و نه SQL دستی: شاخص‌های ارزیابی و ضرایبشان مستقیماً از فایل اکسل
خوانده می‌شوند، پس اگر مجموعه نسخه ۷ فرم را بدهد، فقط همین اسکریپت دوباره اجرا
می‌شود و امکان اشتباه تایپی در ۱۷ ضریب از بین می‌رود.
"""
import json, os, re, sys

SRC = os.path.join(os.path.dirname(__file__), '..', '..', 'forms_src', 'extracted')
SRC = os.path.abspath(SRC)

def sq(s):
    """Escape for a single-quoted MySQL string."""
    return s.replace('\\', '\\\\').replace("'", "''")

def form_sql(code, title, desc, category, subject, multiple, approval, icon, order, fields):
    schema = json.dumps(fields, ensure_ascii=False, indent=1)
    return f"""
-- {title} ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT '{code}', '{sq(title)}', '{sq(desc)}', '{category}', '{subject}', {multiple}, {approval}, '{icon}', {order}
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = '{code}');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '{sq(schema)}', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = '{code}'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);
"""

def H(key, label, section, width='full'):
    return {"key": key, "label": label, "type": "heading", "section": section, "width": width}

def F(key, label, type_, section, width='full', required=False, **kw):
    d = {"key": key, "label": label, "type": type_, "section": section,
         "width": width, "required": required}
    d.update(kw)
    return d

out = []

# ---------------------------------------------------------------- ۱ ارزیابی
import openpyxl
wb = openpyxl.load_workbook(os.path.join(SRC, 'فرم_ارزیابی_عملکرد_و_جدول_امتیازبندی_پرسنل_نسخه_6_1404.xlsx'))
ws = wb['فرم ارزیابی-نسخه6.1404']
catmap = {'انضباط حرفه ای': 'discipline', 'شایستگی': 'competence',
          'آموزش و فراگیری': 'training', 'بازاریابی و برندسازی و تولید محتوا': 'marketing',
          'عملکرد پرسنل و مدیریت مشتریان': 'performance'}
ev = [H('h_period', 'مشخصات دوره', 'مشخصات دوره'),
      F('period_from', 'از تاریخ', 'date', 'مشخصات دوره', 'third', True),
      F('period_to', 'تا تاریخ', 'date', 'مشخصات دوره', 'third', True),
      F('line', 'لاین زیبایی', 'text', 'مشخصات دوره', 'third', True,
        help='لاین تخصصی موضوع قرارداد')]
cat = None
counters = {}
SCALE = '۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی'
for r in range(5, 22):
    a, b, c = (ws.cell(r, i).value for i in (1, 2, 3))
    if a:
        cat = str(a).strip()
    if not isinstance(c, (int, float)):
        continue
    if b is None:
        ev.append(F('special_management', cat, 'score', 'امتیاز ویژه', 'full', False,
                    min=0, max=c, weight=c, help='حداکثر ۴ امتیاز به تشخیص مدیریت'))
        continue
    base = catmap[cat]
    counters[base] = counters.get(base, 0) + 1
    coef = int(c / 3)
    ev.append(F(f'{base}_{counters[base]}', re.sub(r'\s*\(ضریب \d+\)\s*', '', str(b)).strip(),
                'score', cat, 'full', True, min=0, max=c, weight=c,
                help=SCALE if coef == 1 else f'{SCALE} — ضریب {coef}'))
ev += [F('evaluator_internal', 'نظر مدیر داخلی', 'textarea', 'جمع‌بندی', 'half'),
       F('evaluator_salon', 'نظر مدیر سالن', 'textarea', 'جمع‌بندی', 'half'),
       F('notes', 'توضیحات', 'textarea', 'جمع‌بندی')]
assert sum(f.get('weight', 0) for f in ev) == 100, 'وزن کل باید ۱۰۰ باشد'
out.append(form_sql('staff_performance_evaluation', 'فرم ارزیابی عملکرد پرسنل',
    'نسخه ۶ (۱۴۰۴) — ۱۷ شاخص وزنی با مقیاس ۰ تا ۳؛ مجموع ۱۰۰ امتیاز. نتیجه به جدول امتیازبندی و رتبه‌بندی منتقل می‌شود.',
    'EVALUATION', 'STAFF', 1, 1, 'bi-clipboard-data', 20, ev))

# ------------------------------------------- ۲ جدول عملکرد / مدیریت مشتریان
perf = [H('h_p', 'دوره گزارش', 'دوره'),
        F('line', 'لاین', 'text', 'دوره', 'third', True),
        F('period_from', 'از تاریخ', 'date', 'دوره', 'third', True),
        F('period_to', 'تا تاریخ', 'date', 'دوره', 'third', True)]
# شاخص‌های «جدول عملکرد پرسنل-مدیریت مشتری»: هر کدام دوره جاری و دوره قبل دارد
IDX = [('total_period', 'تعداد مشتریان دوره', 'number'),
       ('new_customers', 'تعداد مشتریان جدید (عملکرد در افزایش تعداد مشتریان جدید)', 'number'),
       ('lost_reduction', 'کاهش تعداد مشتریان از دست رفته (عملکرد در کسب رضایت مشتریان)', 'number'),
       ('loyalty', 'وفادارسازی مشتریان (بازگشت مشتریان / متوسط فاصله بین مراجعه)', 'number'),
       ('sales_count', 'عملکرد تعداد فروش خدمات (تعداد فروش)', 'number'),
       ('sales_amount', 'عملکرد رقم فروش خدمات (رقم فروش)', 'money'),
       ('distribution', 'عملکرد توزیع مشتریان در سالن (گزارشات پورسانت / گزارشات پرسنل)', 'number'),
       ('marketing_credit', 'عملکرد در بازاریابی (اعتبار مشتریان / آفرها / هدایا)', 'money'),
       ('share_rank', 'رتبه و جایگاه (سهم فروش خدمات از کل)', 'number'),
       ('total_to_date', 'تعداد کل مشتریان (تا دوره گزارش)', 'number')]
for k, l, t in IDX:
    perf.append(F(f'{k}_now', l, t, 'شاخص‌ها', 'half', True, min=0, help='دوره جاری'))
    perf.append(F(f'{k}_prev', f'{l} — دوره قبل', t, 'شاخص‌ها', 'half', False, min=0,
                  help='دوره قبل؛ برای مقایسه'))
perf += [
    F('sales_growth', 'رشد رقم فروش', 'computed', 'تحلیل', 'half',
      formula='(sales_amount_now - sales_amount_prev) / sales_amount_prev * 100',
      help='درصد — خودکار'),
    F('credit_allocated', 'اعتبار تخصیص داده شده از بابت فروش', 'money', 'تحلیل', 'half', min=0),
    F('manager_result', 'نتیجه عملکرد از دیدگاه مدیر سالن', 'textarea', 'تحلیل'),
    F('diagnosis', 'عارضه‌یابی / اقدام', 'textarea', 'تحلیل'),
]
out.append(form_sql('customer_management_table', 'جدول مدیریت مشتریان',
    'گزارش دوره‌ای پرسنل با مقایسه دوره جاری و دوره قبل؛ ورودی نخست زنجیره ارزیابی.',
    'EVALUATION', 'STAFF', 1, 1, 'bi-people', 10, perf))

# ------------------------------------------------------- ۳ سفر مشتری پرسنل
journey = [H('h_c', 'مشخصات مشتری', 'مشتری'),
    F('customer', 'مشتری', 'customer', 'مشتری', 'half', True),
    F('line', 'لاین خدمات مشتری', 'text', 'مشتری', 'half', True),
    F('acquisition', 'نحوه آشنایی', 'select', 'مشتری', 'half', True,
      options=['معرفی پرسنل', 'اینستاگرام', 'وب‌سایت', 'مراجعه حضوری', 'معرفی مشتری', 'تبلیغات', 'سایر']),
    H('h_j', 'مرحله سفر مشتری', 'سفر مشتری'),
    F('consult_done', 'مشاوره انجام شده', 'checkbox', 'سفر مشتری', 'third'),
    F('consult_date', 'تاریخ مشاوره', 'date', 'سفر مشتری', 'third'),
    F('booking_date', 'تاریخ نوبت‌دهی مشتری', 'date', 'سفر مشتری', 'third'),
    F('purchase_date', 'تاریخ خرید مشتری', 'date', 'سفر مشتری', 'third'),
    F('satisfaction_date', 'تاریخ کسب رضایت مشتری', 'date', 'سفر مشتری', 'third'),
    F('next_purchase_date', 'نوبت خرید بعدی', 'date', 'سفر مشتری', 'third'),
    F('referred_to_manager', 'ارجاع به مدیر داخلی جهت لاین دیگر', 'checkbox', 'سفر مشتری', 'half'),
    F('referral_date', 'تاریخ ارجاع', 'date', 'سفر مشتری', 'half'),
    F('notes', 'توضیحات (در خصوص مشاوره / توزیع مشتری و ...)', 'textarea', 'سفر مشتری')]
out.append(form_sql('customer_journey_report', 'گزارش سفر مشتریان پرسنل',
    'ثبت مرحله‌به‌مرحله سفر هر مشتری: مشاوره، نوبت‌دهی، خرید، رضایت، نوبت بعدی و ارجاع بین لاین‌ها.',
    'EVALUATION', 'STAFF', 1, 0, 'bi-signpost-split', 15, journey))

# ------------------------------------------------------------ ۴ آفر در لحظه
offer = [H('h_c', 'مشخصات مشتری', 'مشتری'),
    F('customer', 'مشتری', 'customer', 'مشتری', 'half', True),
    F('line', 'لاین خدمات مشتری', 'text', 'مشتری', 'half', True),
    F('acquisition', 'نحوه آشنایی', 'select', 'مشتری', 'half',
      options=['معرفی پرسنل', 'اینستاگرام', 'وب‌سایت', 'مراجعه حضوری', 'معرفی مشتری', 'تبلیغات', 'سایر']),
    H('h_o', 'مراحل آفر در لحظه', 'آفر'),
    F('offer_line_1', 'لاین پیشنهادی ۱', 'text', 'آفر', 'third', True),
    F('offer_line_2', 'لاین پیشنهادی ۲', 'text', 'آفر', 'third'),
    F('offer_line_3', 'لاین پیشنهادی ۳', 'text', 'آفر', 'third'),
    F('booking_date', 'تاریخ رزرو وقت', 'date', 'آفر', 'third'),
    F('purchase_date', 'تاریخ خرید مشتری', 'date', 'آفر', 'third'),
    F('next_purchase_date', 'تاریخ نوبت خرید بعدی', 'date', 'آفر', 'third'),
    F('converted', 'آفر به خرید تبدیل شد', 'checkbox', 'نتیجه', 'half'),
    F('notes', 'توضیحات', 'textarea', 'نتیجه')]
out.append(form_sql('instant_offer_form', 'فرم آفر در لحظه',
    'ثبت آفر لحظه‌ای پرسنل به مشتری حاضر در سالن و پیگیری تبدیل آن به خرید.',
    'OPERATIONS', 'STAFF', 1, 0, 'bi-lightning-charge', 30, offer))


# --------------------------------------------------- ۵ صورتجلسه ارزیابی
minutes = [
    H('h_m', 'مشخصات جلسه', 'مشخصات جلسه'),
    F('meeting_title', 'نام صورتجلسه', 'text', 'مشخصات جلسه', 'half', True,
      default='بررسی و ارزیابی عملکرد پرسنل'),
    F('meeting_date', 'تاریخ جلسه', 'date', 'مشخصات جلسه', 'half', True),
    F('eval_period', 'دوره ارزیابی', 'text', 'مشخصات جلسه', 'half', True,
      help='مثال: تیر تا شهریور ۱۴۰۴'),
    F('linked_evaluation', 'شناسه فرم ارزیابی مرتبط', 'text', 'مشخصات جلسه', 'half',
      help='به‌صورت خودکار از فرم ارزیابی پر می‌شود'),
    H('h_att', 'حاضرین جلسه', 'حاضرین'),
    F('party_first', 'طرف اول قرارداد', 'text', 'حاضرین', 'half', True,
      default='خانم مریم روشن'),
    F('party_second', 'طرف دوم قرارداد', 'staff', 'حاضرین', 'half', True),
    F('marketing_manager', 'مدیر بازاریابی و برندسازی', 'text', 'حاضرین', 'half'),
    F('internal_manager', 'مدیر داخلی سالن', 'text', 'حاضرین', 'half'),
    H('h_a', 'الف) شرح جلسه', 'شرح جلسه'),
    F('description', 'شرح', 'textarea', 'شرح جلسه', 'full', True),
    F('strengths', 'نقاط قوت', 'textarea', 'شرح جلسه', 'half',
      help='کلیه راهکارها و راه‌حل‌ها آموزش داده شد'),
    F('weaknesses', 'نقاط ضعف', 'textarea', 'شرح جلسه', 'half',
      help='کلیه راهکارها و راه‌حل‌ها آموزش داده شد'),
    F('diagnosis_analysis', 'تحلیل عارضه‌یابی / مطالعه موردی', 'textarea', 'شرح جلسه'),
    H('h_b', 'ب) تصمیمات جلسه و تعهدات', 'تصمیمات'),
    F('eval_score', 'امتیاز ارزیابی', 'number', 'تصمیمات', 'third', True, min=0, max=100,
      help='از فرم ارزیابی منتقل می‌شود'),
    F('eval_outcome', 'نتیجه عملکرد', 'select', 'تصمیمات', 'third', True,
      options=['بسیار اثربخش', 'اثربخش', 'مطلوب', 'نیاز به عارضه‌یابی', 'نامطلوب']),
    F('staff_rank', 'رتبه پرسنل', 'select', 'تصمیمات', 'third', True,
      options=['ممتاز', 'عالی', 'خوب', 'متوسط', 'ضعیف']),
    F('actions', 'اقدامات مطابق قرارداد', 'textarea', 'تصمیمات', 'half', True,
      help='مطابق آیین‌نامه پیوست قرارداد'),
    F('actions_detail', 'تشریح اقدامات', 'textarea', 'تصمیمات', 'half'),
    F('decisions', 'تصمیمات', 'textarea', 'تصمیمات'),
    F('notifications', 'ابلاغیات', 'textarea', 'تصمیمات'),
    H('h_s', 'امضاها', 'امضا'),
    F('sign_salon_manager', 'امضا مدیر سالن', 'signature', 'امضا', 'third'),
    F('sign_internal_manager', 'امضا مدیر داخلی', 'signature', 'امضا', 'third'),
    F('sign_staff', 'امضا پرسنل', 'signature', 'امضا', 'third'),
]
out.append(form_sql('evaluation_meeting_minutes', 'صورتجلسه ارزیابی عملکرد پرسنل',
    'جمع‌بندی جلسه ارزیابی، عارضه‌یابی، تصمیمات و ابلاغیات؛ حلقه پایانی زنجیره ارزیابی.',
    'EVALUATION', 'STAFF', 1, 1, 'bi-file-earmark-text', 50, minutes))

# ------------------------------------------- ۶ قرارداد مشارکت در منافع صندلی
contract = [
    H('h_p2', 'ماده ۲ — مشخصات طرف دوم قرارداد', 'طرف دوم'),
    F('staff_member', 'پرسنل (طرف دوم)', 'staff', 'طرف دوم', 'half', True),
    F('first_name', 'نام', 'text', 'طرف دوم', 'third', True),
    F('last_name', 'نام خانوادگی', 'text', 'طرف دوم', 'third', True),
    F('father_name', 'نام پدر', 'text', 'طرف دوم', 'third', True),
    F('national_id', 'شماره ملی', 'text', 'طرف دوم', 'third', True),
    F('id_number', 'شماره شناسنامه', 'text', 'طرف دوم', 'third'),
    F('birth_date', 'تاریخ تولد', 'date', 'طرف دوم', 'third'),
    F('phone', 'شماره تماس', 'text', 'طرف دوم', 'half', True),
    F('address', 'نشانی', 'textarea', 'طرف دوم', 'half'),
    H('h_p3', 'ماده ۳ — موضوع قرارداد', 'موضوع و مدت'),
    F('beauty_line', 'حوزه (لاین زیبایی)', 'text', 'موضوع و مدت', 'full', True,
      help='مشارکت در منافع حاصل از یک عدد صندلی در این لاین'),
    H('h_p4', 'ماده ۴ — مدت قرارداد', 'موضوع و مدت'),
    F('contract_date', 'تاریخ تنظیم قرارداد', 'date', 'موضوع و مدت', 'half', True),
    F('expiry_date', 'تاریخ انقضا', 'date', 'موضوع و مدت', 'half', True,
      help='پیش‌فرض: پانزدهم اسفند سال بعد — تمدید خودکار یک‌ساله مگر با اظهارنامه ۲۰ تا ۲۹ دی'),
    H('h_p6', 'ماده ۶ — سهم طرفین', 'سهم و مالیات'),
    F('share_first', 'سهم طرف اول (درصد)', 'percent', 'سهم و مالیات', 'half', True, min=0, max=100),
    F('share_second', 'سهم طرف دوم (درصد)', 'percent', 'سهم و مالیات', 'half', True, min=0, max=100),
    F('share_check', 'مجموع سهم طرفین', 'computed', 'سهم و مالیات', 'half',
      formula='share_first + share_second', help='باید دقیقاً ۱۰۰ باشد'),
    H('h_p7', 'ماده ۷ — تقسیم منافع', 'سهم و مالیات'),
    F('settlement_day', 'تاریخ تسویه ماهانه', 'text', 'سهم و مالیات', 'half', True,
      help='روز/روزهای ماه بعد که تسویه انجام می‌شود'),
    H('h_p8', 'ماده ۸ — سایر شروط', 'شروط'),
    F('tax_share_of_income', 'قدرالسهم مالیات — درصد از حق‌السهم طرف دوم', 'percent',
      'شروط', 'half', min=0, max=100),
    F('tax_share_of_fund', 'یا درصد از مبلغ کل صندوق طرف دوم', 'percent',
      'شروط', 'half', min=0, max=100),
    F('promissory_count', 'تعداد فقره سفته', 'number', 'شروط', 'third', True, min=0),
    F('promissory_numbers', 'شماره سفته‌ها', 'textarea', 'شروط', 'third'),
    F('promissory_amount', 'مبلغ سفته (تومان)', 'money', 'شروط', 'third', True, min=0),
    H('h_ack', 'اقرار و امضا', 'امضا'),
    F('regulation_ack', 'آیین‌نامه پیوست مطالعه و پذیرفته شد', 'checkbox', 'امضا', 'full', True,
      help='آیین‌نامه جزء لاینفک قرارداد است — ماده ۱ و ماده ۵۰'),
    F('sign_first', 'امضا طرف اول', 'signature', 'امضا', 'half'),
    F('sign_second', 'امضا طرف دوم', 'signature', 'امضا', 'half'),
]
out.append(form_sql('chair_partnership_contract', 'قرارداد مشارکت در منافع صندلی',
    'قرارداد اصلی همکاری (آذر ۱۴۰۴)؛ هسته بسته قراردادی به همراه الحاقیه و آیین‌نامه.',
    'CONTRACT', 'STAFF', 0, 1, 'bi-file-earmark-ruled', 60, contract))

# --------------------------------------------------------------- ۷ الحاقیه
addendum = [
    F('parent_contract', 'قرارداد اصلی', 'text', 'مرجع', 'half', True,
      help='شماره یا شناسه قرارداد مشارکت مربوطه'),
    F('staff_member', 'پرسنل (طرف دوم)', 'staff', 'مرجع', 'half', True),
    F('addendum_date', 'تاریخ الحاقیه', 'date', 'مرجع', 'half', True),
    F('effective_from', 'تاریخ اجرا', 'date', 'مرجع', 'half', True),
    F('subject', 'موضوع الحاقیه', 'text', 'مفاد', 'full', True),
    F('changed_articles', 'مواد تغییریافته قرارداد', 'textarea', 'مفاد', 'full', True,
      help='شماره ماده و متن جایگزین'),
    F('new_share_second', 'سهم جدید طرف دوم (درصد)', 'percent', 'مفاد', 'half', min=0, max=100,
      help='در صورت تغییر درصد مشارکت'),
    F('reason', 'علت / مستند', 'textarea', 'مفاد', 'half',
      help='مثلاً نتیجه ارزیابی دوره و رتبه کسب‌شده'),
    F('sign_first', 'امضا طرف اول', 'signature', 'امضا', 'half'),
    F('sign_second', 'امضا طرف دوم', 'signature', 'امضا', 'half'),
]
out.append(form_sql('contract_addendum', 'الحاقیه قرارداد',
    'تغییر یا تکمیل مفاد قرارداد اصلی؛ همیشه به یک قرارداد متصل است.',
    'CONTRACT', 'STAFF', 1, 1, 'bi-file-earmark-plus', 70, addendum))

# ------------------------------------------------------------- ۸ آیین‌نامه
regulation = [
    F('staff_member', 'پرسنل', 'staff', 'ابلاغ', 'half', True),
    F('version_label', 'نسخه آیین‌نامه', 'text', 'ابلاغ', 'half', True,
      default='آذر ۱۴۰۴'),
    F('ack_date', 'تاریخ مطالعه و ابلاغ', 'date', 'ابلاغ', 'half', True),
    H('h_key', 'مواد کلیدی مورد تأیید', 'تأیید مواد'),
    F('ack_hours', 'ماده ۴ و ۶ — ساعت فعالیت و اطلاع‌رسانی غیبت', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_booking', 'ماده ۱۲ و ۱۳ — هماهنگی نوبت فقط از طریق مدیر داخلی', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_offsite', 'ماده ۱۴ — ممنوعیت ارائه خدمات خارج از سالن', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_home_visit', 'ماده ۳۵ — ممنوعیت مراجعه به منزل مشتری', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_confidentiality', 'ماده ۳۶ — حفظ اسرار کاری تا دو سال پس از انحلال', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_noncompete', 'ماده ۳۷ — منع رقابت در مناطق تعیین‌شده', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_evaluation', 'ماده ۳۸ و ۳۹ — ارزیابی دوره‌ای، پاداش، جریمه و حق فسخ', 'checkbox', 'تأیید مواد', 'full', True),
    F('ack_full', 'کل آیین‌نامه مطالعه شد و مفاد آن پذیرفته است', 'checkbox', 'تأیید مواد', 'full', True,
      help='ماده ۵۰ — آیین‌نامه جزء لاینفک قرارداد است'),
    F('notes', 'توضیحات', 'textarea', 'تأیید مواد'),
    F('sign_staff', 'امضا پرسنل', 'signature', 'امضا', 'half'),
]
out.append(form_sql('salon_regulations', 'آیین‌نامه داخلی سالن',
    'ابلاغ و تأیید آیین‌نامه داخلی (آذر ۱۴۰۴)؛ جزء لاینفک هر قرارداد است.',
    'CONTRACT', 'STAFF', 1, 1, 'bi-journal-check', 80, regulation))

# ---------------------------------------------------------- ۹ قرارداد اجاره
rental = [
    F('staff_member', 'پرسنل (طرف دوم)', 'staff', 'طرف دوم', 'half', True),
    F('national_id', 'شماره ملی', 'text', 'طرف دوم', 'half', True),
    F('beauty_line', 'حوزه (لاین زیبایی)', 'text', 'موضوع', 'half', True),
    F('chair_code', 'کد صندلی / فضا', 'text', 'موضوع', 'half'),
    F('contract_date', 'تاریخ تنظیم', 'date', 'مدت', 'half', True),
    F('expiry_date', 'تاریخ انقضا', 'date', 'مدت', 'half', True),
    F('rent_amount', 'مبلغ اجاره ماهانه (تومان)', 'money', 'مالی', 'half', True, min=0),
    F('payment_day', 'روز پرداخت هر ماه', 'number', 'مالی', 'half', min=1, max=31),
    F('deposit', 'مبلغ ودیعه (تومان)', 'money', 'مالی', 'half', min=0),
    F('promissory_amount', 'مبلغ سفته تضمین (تومان)', 'money', 'مالی', 'half', min=0),
    F('regulation_ack', 'آیین‌نامه پیوست مطالعه و پذیرفته شد', 'checkbox', 'امضا', 'full', True),
    F('sign_first', 'امضا طرف اول', 'signature', 'امضا', 'half'),
    F('sign_second', 'امضا طرف دوم', 'signature', 'امضا', 'half'),
]
out.append(form_sql('rental_contract', 'قرارداد اجاره',
    'اجاره صندلی یا فضا با مبلغ ثابت ماهانه؛ مشمول همان آیین‌نامه داخلی.',
    'CONTRACT', 'STAFF', 0, 1, 'bi-building', 90, rental))

# ------------------------------------------------------- ۱۰ تسویه حساب
settlement = [
    F('staff_member', 'پرسنل', 'staff', 'دوره', 'half', True),
    F('period_from', 'از تاریخ', 'date', 'دوره', 'third', True),
    F('period_to', 'تا تاریخ', 'date', 'دوره', 'third', True),
    F('settlement_date', 'تاریخ تسویه', 'date', 'دوره', 'third', True),
    H('h_in', 'کارکرد دوره', 'کارکرد'),
    F('gross_turnover', 'مبلغ کل صندوق (کارکرد ناخالص)', 'money', 'کارکرد', 'half', True, min=0),
    F('share_percent', 'درصد سهم طرف دوم', 'percent', 'کارکرد', 'half', True, min=0, max=100),
    F('share_amount', 'سهم مشارکت طرف دوم', 'computed', 'کارکرد', 'half',
      formula='gross_turnover * share_percent / 100', help='خودکار'),
    H('h_ded', 'کسورات', 'کسورات'),
    F('tax_amount', 'قدرالسهم مالیات', 'money', 'کسورات', 'third', min=0),
    F('marketing_cost', 'سهم هزینه بازاریابی و کمپین', 'money', 'کسورات', 'third', min=0,
      help='ماده ۴۸ آیین‌نامه — به تناسب قدرالسهم'),
    F('materials_cost', 'مواد مصرفی ویژه', 'money', 'کسورات', 'third', min=0),
    F('penalty_amount', 'وجه التزام / جریمه', 'money', 'کسورات', 'third', min=0,
      help='مطابق رتبه ارزیابی یا تخلف آیین‌نامه'),
    F('penalty_reason', 'علت جریمه', 'text', 'کسورات', 'third'),
    F('advance_paid', 'پیش‌پرداخت‌های انجام‌شده', 'money', 'کسورات', 'third', min=0),
    H('h_bon', 'اضافات', 'اضافات'),
    F('bonus_amount', 'پاداش', 'money', 'اضافات', 'half', min=0,
      help='مطابق رتبه ارزیابی دوره'),
    F('bonus_reason', 'علت پاداش', 'text', 'اضافات', 'half'),
    H('h_net', 'مبلغ نهایی', 'نتیجه'),
    F('total_deductions', 'جمع کسورات', 'computed', 'نتیجه', 'half',
      formula='tax_amount + marketing_cost + materials_cost + penalty_amount + advance_paid'),
    F('net_payable', 'مبلغ قابل پرداخت', 'computed', 'نتیجه', 'half',
      formula='gross_turnover * share_percent / 100 - tax_amount - marketing_cost - materials_cost - penalty_amount - advance_paid + bonus_amount',
      help='سهم مشارکت منهای کسورات به‌علاوه پاداش'),
    F('payment_method', 'روش پرداخت', 'select', 'نتیجه', 'half',
      options=['کارت به کارت', 'واریز بانکی', 'نقدی', 'چک']),
    F('payment_ref', 'شماره پیگیری', 'text', 'نتیجه', 'half'),
    F('notes', 'توضیحات', 'textarea', 'نتیجه'),
    F('sign_first', 'امضا طرف اول', 'signature', 'امضا', 'half'),
    F('sign_second', 'امضا طرف دوم (تأیید تسویه)', 'signature', 'امضا', 'half'),
]
out.append(form_sql('settlement_form', 'فرم تسویه حساب',
    'تسویه دوره‌ای یا پایان همکاری؛ مبلغ نهایی به‌صورت خودکار از کارکرد، کسورات و پاداش محاسبه می‌شود.',
    'FINANCE', 'STAFF', 1, 1, 'bi-cash-stack', 100, settlement))

# ---------------------------------------------------- ۱۱ درخواست همکاری
job = [
    F('first_name', 'نام', 'text', 'مشخصات فردی', 'third', True),
    F('last_name', 'نام خانوادگی', 'text', 'مشخصات فردی', 'third', True),
    F('father_name', 'نام پدر', 'text', 'مشخصات فردی', 'third'),
    F('national_id', 'شماره ملی', 'text', 'مشخصات فردی', 'third', True),
    F('birth_date', 'تاریخ تولد', 'date', 'مشخصات فردی', 'third'),
    F('marital_status', 'وضعیت تأهل', 'select', 'مشخصات فردی', 'third',
      options=['مجرد', 'متأهل']),
    F('mobile', 'شماره تماس', 'text', 'مشخصات فردی', 'half', True),
    F('address', 'نشانی', 'textarea', 'مشخصات فردی', 'half'),
    H('h_prof', 'اطلاعات حرفه‌ای', 'حرفه'),
    F('beauty_line', 'لاین تخصصی درخواستی', 'text', 'حرفه', 'half', True),
    F('experience_years', 'سابقه کار (سال)', 'number', 'حرفه', 'half', True, min=0, max=60),
    F('previous_salons', 'سوابق کاری (نام سالن و مدت)', 'textarea', 'حرفه', 'full'),
    F('certificates', 'مدارک و گواهی‌نامه‌ها', 'textarea', 'حرفه', 'half'),
    F('skills', 'مهارت‌های تخصصی', 'textarea', 'حرفه', 'half'),
    F('has_assistant', 'دستیار دارد', 'checkbox', 'حرفه', 'half',
      help='مسئولیت دستیار بر عهده طرف دوم است — ماده ۹ و ۱۰ آیین‌نامه'),
    F('instagram', 'صفحه اینستاگرام کاری', 'text', 'حرفه', 'half'),
    F('customer_base', 'تعداد تقریبی مشتریان فعلی', 'number', 'حرفه', 'half', min=0),
    H('h_terms', 'شرایط همکاری', 'شرایط'),
    F('cooperation_type', 'نوع همکاری درخواستی', 'select', 'شرایط', 'half', True,
      options=['مشارکت در منافع صندلی', 'اجاره صندلی']),
    F('expected_share', 'درصد سهم مورد انتظار', 'percent', 'شرایط', 'half', min=0, max=100),
    F('available_days', 'روزهای حضور', 'checklist', 'شرایط', 'full',
      options=['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']),
    F('start_date', 'تاریخ آمادگی شروع', 'date', 'شرایط', 'half'),
    F('resume_file', 'رزومه / نمونه کار', 'file', 'شرایط', 'half'),
    H('h_rev', 'بررسی مدیریت', 'بررسی'),
    F('interview_date', 'تاریخ مصاحبه', 'date', 'بررسی', 'half'),
    F('interview_result', 'نتیجه مصاحبه', 'textarea', 'بررسی', 'full'),
    F('decision', 'تصمیم', 'select', 'بررسی', 'half',
      options=['تأیید و انعقاد قرارداد', 'رد درخواست', 'نیازمند بررسی بیشتر']),
]
out.append(form_sql('job_application', 'فرم درخواست همکاری',
    'نقطه ورود استخدام؛ در صورت تأیید به پرونده پرسنل و قرارداد تبدیل می‌شود.',
    'HR', 'NONE', 1, 1, 'bi-person-plus', 110, job))

print('\n'.join(out))
