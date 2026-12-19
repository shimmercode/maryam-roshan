-- ---------------------------------------------------------------------------
-- فرم‌های پایه مجموعه مریم روشن
--
-- ساخته‌شده از روی اسناد اصلی مجموعه توسط tools/build_forms_seed.py
-- این فایل را دستی ویرایش نکنید؛ اسکریپت را دوباره اجرا کنید.
--
-- اسناد مرجع:
--   فرم ارزیابی عملکرد و جدول امتیازبندی پرسنل — نسخه ۶، ۱۴۰۴ (xlsx)
--   جدول مدیریت مشتریان (xlsx) · گزارش سفر مشتریان پرسنل (xlsx)
--   فرم آفر در لحظه (xlsx) · صورتجلسه ارزیابی عملکرد پرسنل (docx)
--   قرارداد مشارکت در منافع صندلی — آذر ۱۴۰۴ (docx)
--   آیین‌نامه داخلی — آذر ۱۴۰۴ (docx)
--
-- idempotent: هر فرم فقط در صورت نبودن ساخته می‌شود.
-- ---------------------------------------------------------------------------

-- فرم ارزیابی عملکرد پرسنل ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'staff_performance_evaluation', 'فرم ارزیابی عملکرد پرسنل', 'نسخه ۶ (۱۴۰۴) — ۱۷ شاخص وزنی با مقیاس ۰ تا ۳؛ مجموع ۱۰۰ امتیاز. نتیجه به جدول امتیازبندی و رتبه‌بندی منتقل می‌شود.', 'EVALUATION', 'STAFF', 1, 1, 'bi-clipboard-data', 20
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'staff_performance_evaluation');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_period",
  "label": "مشخصات دوره",
  "type": "heading",
  "section": "مشخصات دوره",
  "width": "full"
 },
 {
  "key": "period_from",
  "label": "از تاریخ",
  "type": "date",
  "section": "مشخصات دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "period_to",
  "label": "تا تاریخ",
  "type": "date",
  "section": "مشخصات دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "line",
  "label": "لاین زیبایی",
  "type": "text",
  "section": "مشخصات دوره",
  "width": "third",
  "required": true,
  "help": "لاین تخصصی موضوع قرارداد"
 },
 {
  "key": "discipline_1",
  "label": "پوشش آراسته و مناسب فعالیت های زیبایی-وضعیت مناسب میکاپ/ناخن/مو/مژه در سالن-روحیه شاد و مثبت",
  "type": "score",
  "section": "انضباط حرفه ای",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "discipline_2",
  "label": "رعایت نظافت عمومی و شخصی در محل کار-(محیط کار/ ابزار کار)",
  "type": "score",
  "section": "انضباط حرفه ای",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 3,
  "weight": 3,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی"
 },
 {
  "key": "competence_1",
  "label": "توانایی تولید ایده ارزشمند و نوآوری در کار (خلاقیت و نوآوری)",
  "type": "score",
  "section": "شایستگی",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 3,
  "weight": 3,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی"
 },
 {
  "key": "competence_2",
  "label": "رضایت مشتری(مشاوره حرفه ای به مشتری-کیفیت بالای خدمات-کیفیت بالای برخورد با مشتری)",
  "type": "score",
  "section": "شایستگی",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 3,
  "weight": 3,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی"
 },
 {
  "key": "competence_3",
  "label": "نحوه برخورد، معاشرت، همکاری و تعامل با کلیه همکاران / مدیر داخلی سالن",
  "type": "score",
  "section": "شایستگی",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 3,
  "weight": 3,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی"
 },
 {
  "key": "training_1",
  "label": "فعالیت اثربخش در لاین آموزش (ارایه تقویم آموزشی-معرفی هنرجو-تولید محتوای آموزشی)",
  "type": "score",
  "section": "آموزش و فراگیری",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 9,
  "weight": 9,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3"
 },
 {
  "key": "training_2",
  "label": "حضور در دوره های آموزشی جهت ارتقای مهارت های تخصصی (خودآموزی)",
  "type": "score",
  "section": "آموزش و فراگیری",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 9,
  "weight": 9,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3"
 },
 {
  "key": "marketing_1",
  "label": "مشارکت در کمپین های باشگاه مشتریان سالن",
  "type": "score",
  "section": "بازاریابی و برندسازی و تولید محتوا",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "marketing_2",
  "label": "اقدام به بازاریابی شخصی(هر نوع تبلیغات موثر و به روز)",
  "type": "score",
  "section": "بازاریابی و برندسازی و تولید محتوا",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "marketing_3",
  "label": "تولید محتوا و اشتراک گذاری محتوا با سالن (خلاقانه / نوآورانه / اثربخش)",
  "type": "score",
  "section": "بازاریابی و برندسازی و تولید محتوا",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "marketing_4",
  "label": "فعالیت اثربخش در شبکه های اجتماعی با هدف جذب مشتری جدید و ارایه گزارش بازاریابی ماهیانه",
  "type": "score",
  "section": "بازاریابی و برندسازی و تولید محتوا",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "performance_1",
  "label": "تعداد مشتریان جدید (عملکرد در جذب و افزایش تعداد مشتریان جدید از طرف پرسنل)",
  "type": "score",
  "section": "عملکرد پرسنل و مدیریت مشتریان",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 9,
  "weight": 9,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3"
 },
 {
  "key": "performance_2",
  "label": "وفادارسازی مشتریان (افزایش بازگشت مشتریان / کاهش مشتریان از دست رفته)",
  "type": "score",
  "section": "عملکرد پرسنل و مدیریت مشتریان",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "performance_3",
  "label": "عملکرد مبلغ فروش خدمات (پیشرفت در فروش)",
  "type": "score",
  "section": "عملکرد پرسنل و مدیریت مشتریان",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "performance_4",
  "label": "عملکرد توزیع مشتریان در سالن (گزارشات بازاریابی پورسانت / گزارشات پرسنل)",
  "type": "score",
  "section": "عملکرد پرسنل و مدیریت مشتریان",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 9,
  "weight": 9,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3"
 },
 {
  "key": "performance_5",
  "label": "رتبه و جایگاه (سهم فروش خدمات از لاین)",
  "type": "score",
  "section": "عملکرد پرسنل و مدیریت مشتریان",
  "width": "full",
  "required": true,
  "min": 0,
  "max": 6,
  "weight": 6,
  "help": "۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2"
 },
 {
  "key": "special_management",
  "label": "امتیاز ویژه از دیدگاه مدیریت (4 امتیاز ویژه)",
  "type": "score",
  "section": "امتیاز ویژه",
  "width": "full",
  "required": false,
  "min": 0,
  "max": 4,
  "weight": 4,
  "help": "حداکثر ۴ امتیاز به تشخیص مدیریت"
 },
 {
  "key": "evaluator_internal",
  "label": "نظر مدیر داخلی",
  "type": "textarea",
  "section": "جمع‌بندی",
  "width": "half",
  "required": false
 },
 {
  "key": "evaluator_salon",
  "label": "نظر مدیر سالن",
  "type": "textarea",
  "section": "جمع‌بندی",
  "width": "half",
  "required": false
 },
 {
  "key": "notes",
  "label": "توضیحات",
  "type": "textarea",
  "section": "جمع‌بندی",
  "width": "full",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'staff_performance_evaluation'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- جدول مدیریت مشتریان ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'customer_management_table', 'جدول مدیریت مشتریان', 'گزارش دوره‌ای پرسنل با مقایسه دوره جاری و دوره قبل؛ ورودی نخست زنجیره ارزیابی.', 'EVALUATION', 'STAFF', 1, 1, 'bi-people', 10
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'customer_management_table');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_p",
  "label": "دوره گزارش",
  "type": "heading",
  "section": "دوره",
  "width": "full"
 },
 {
  "key": "line",
  "label": "لاین",
  "type": "text",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "period_from",
  "label": "از تاریخ",
  "type": "date",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "period_to",
  "label": "تا تاریخ",
  "type": "date",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "total_period_now",
  "label": "تعداد مشتریان دوره",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "total_period_prev",
  "label": "تعداد مشتریان دوره — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "new_customers_now",
  "label": "تعداد مشتریان جدید (عملکرد در افزایش تعداد مشتریان جدید)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "new_customers_prev",
  "label": "تعداد مشتریان جدید (عملکرد در افزایش تعداد مشتریان جدید) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "lost_reduction_now",
  "label": "کاهش تعداد مشتریان از دست رفته (عملکرد در کسب رضایت مشتریان)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "lost_reduction_prev",
  "label": "کاهش تعداد مشتریان از دست رفته (عملکرد در کسب رضایت مشتریان) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "loyalty_now",
  "label": "وفادارسازی مشتریان (بازگشت مشتریان / متوسط فاصله بین مراجعه)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "loyalty_prev",
  "label": "وفادارسازی مشتریان (بازگشت مشتریان / متوسط فاصله بین مراجعه) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "sales_count_now",
  "label": "عملکرد تعداد فروش خدمات (تعداد فروش)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "sales_count_prev",
  "label": "عملکرد تعداد فروش خدمات (تعداد فروش) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "sales_amount_now",
  "label": "عملکرد رقم فروش خدمات (رقم فروش)",
  "type": "money",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "sales_amount_prev",
  "label": "عملکرد رقم فروش خدمات (رقم فروش) — دوره قبل",
  "type": "money",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "distribution_now",
  "label": "عملکرد توزیع مشتریان در سالن (گزارشات پورسانت / گزارشات پرسنل)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "distribution_prev",
  "label": "عملکرد توزیع مشتریان در سالن (گزارشات پورسانت / گزارشات پرسنل) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "marketing_credit_now",
  "label": "عملکرد در بازاریابی (اعتبار مشتریان / آفرها / هدایا)",
  "type": "money",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "marketing_credit_prev",
  "label": "عملکرد در بازاریابی (اعتبار مشتریان / آفرها / هدایا) — دوره قبل",
  "type": "money",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "share_rank_now",
  "label": "رتبه و جایگاه (سهم فروش خدمات از کل)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "share_rank_prev",
  "label": "رتبه و جایگاه (سهم فروش خدمات از کل) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "total_to_date_now",
  "label": "تعداد کل مشتریان (تا دوره گزارش)",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": true,
  "min": 0,
  "help": "دوره جاری"
 },
 {
  "key": "total_to_date_prev",
  "label": "تعداد کل مشتریان (تا دوره گزارش) — دوره قبل",
  "type": "number",
  "section": "شاخص‌ها",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "دوره قبل؛ برای مقایسه"
 },
 {
  "key": "sales_growth",
  "label": "رشد رقم فروش",
  "type": "computed",
  "section": "تحلیل",
  "width": "half",
  "required": false,
  "formula": "(sales_amount_now - sales_amount_prev) / sales_amount_prev * 100",
  "help": "درصد — خودکار"
 },
 {
  "key": "credit_allocated",
  "label": "اعتبار تخصیص داده شده از بابت فروش",
  "type": "money",
  "section": "تحلیل",
  "width": "half",
  "required": false,
  "min": 0
 },
 {
  "key": "manager_result",
  "label": "نتیجه عملکرد از دیدگاه مدیر سالن",
  "type": "textarea",
  "section": "تحلیل",
  "width": "full",
  "required": false
 },
 {
  "key": "diagnosis",
  "label": "عارضه‌یابی / اقدام",
  "type": "textarea",
  "section": "تحلیل",
  "width": "full",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'customer_management_table'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- گزارش سفر مشتریان پرسنل ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'customer_journey_report', 'گزارش سفر مشتریان پرسنل', 'ثبت مرحله‌به‌مرحله سفر هر مشتری: مشاوره، نوبت‌دهی، خرید، رضایت، نوبت بعدی و ارجاع بین لاین‌ها.', 'EVALUATION', 'STAFF', 1, 0, 'bi-signpost-split', 15
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'customer_journey_report');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_c",
  "label": "مشخصات مشتری",
  "type": "heading",
  "section": "مشتری",
  "width": "full"
 },
 {
  "key": "customer",
  "label": "مشتری",
  "type": "customer",
  "section": "مشتری",
  "width": "half",
  "required": true
 },
 {
  "key": "line",
  "label": "لاین خدمات مشتری",
  "type": "text",
  "section": "مشتری",
  "width": "half",
  "required": true
 },
 {
  "key": "acquisition",
  "label": "نحوه آشنایی",
  "type": "select",
  "section": "مشتری",
  "width": "half",
  "required": true,
  "options": [
   "معرفی پرسنل",
   "اینستاگرام",
   "وب‌سایت",
   "مراجعه حضوری",
   "معرفی مشتری",
   "تبلیغات",
   "سایر"
  ]
 },
 {
  "key": "h_j",
  "label": "مرحله سفر مشتری",
  "type": "heading",
  "section": "سفر مشتری",
  "width": "full"
 },
 {
  "key": "consult_done",
  "label": "مشاوره انجام شده",
  "type": "checkbox",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "consult_date",
  "label": "تاریخ مشاوره",
  "type": "date",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "booking_date",
  "label": "تاریخ نوبت‌دهی مشتری",
  "type": "date",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "purchase_date",
  "label": "تاریخ خرید مشتری",
  "type": "date",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "satisfaction_date",
  "label": "تاریخ کسب رضایت مشتری",
  "type": "date",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "next_purchase_date",
  "label": "نوبت خرید بعدی",
  "type": "date",
  "section": "سفر مشتری",
  "width": "third",
  "required": false
 },
 {
  "key": "referred_to_manager",
  "label": "ارجاع به مدیر داخلی جهت لاین دیگر",
  "type": "checkbox",
  "section": "سفر مشتری",
  "width": "half",
  "required": false
 },
 {
  "key": "referral_date",
  "label": "تاریخ ارجاع",
  "type": "date",
  "section": "سفر مشتری",
  "width": "half",
  "required": false
 },
 {
  "key": "notes",
  "label": "توضیحات (در خصوص مشاوره / توزیع مشتری و ...)",
  "type": "textarea",
  "section": "سفر مشتری",
  "width": "full",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'customer_journey_report'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- فرم آفر در لحظه ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'instant_offer_form', 'فرم آفر در لحظه', 'ثبت آفر لحظه‌ای پرسنل به مشتری حاضر در سالن و پیگیری تبدیل آن به خرید.', 'OPERATIONS', 'STAFF', 1, 0, 'bi-lightning-charge', 30
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'instant_offer_form');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_c",
  "label": "مشخصات مشتری",
  "type": "heading",
  "section": "مشتری",
  "width": "full"
 },
 {
  "key": "customer",
  "label": "مشتری",
  "type": "customer",
  "section": "مشتری",
  "width": "half",
  "required": true
 },
 {
  "key": "line",
  "label": "لاین خدمات مشتری",
  "type": "text",
  "section": "مشتری",
  "width": "half",
  "required": true
 },
 {
  "key": "acquisition",
  "label": "نحوه آشنایی",
  "type": "select",
  "section": "مشتری",
  "width": "half",
  "required": false,
  "options": [
   "معرفی پرسنل",
   "اینستاگرام",
   "وب‌سایت",
   "مراجعه حضوری",
   "معرفی مشتری",
   "تبلیغات",
   "سایر"
  ]
 },
 {
  "key": "h_o",
  "label": "مراحل آفر در لحظه",
  "type": "heading",
  "section": "آفر",
  "width": "full"
 },
 {
  "key": "offer_line_1",
  "label": "لاین پیشنهادی ۱",
  "type": "text",
  "section": "آفر",
  "width": "third",
  "required": true
 },
 {
  "key": "offer_line_2",
  "label": "لاین پیشنهادی ۲",
  "type": "text",
  "section": "آفر",
  "width": "third",
  "required": false
 },
 {
  "key": "offer_line_3",
  "label": "لاین پیشنهادی ۳",
  "type": "text",
  "section": "آفر",
  "width": "third",
  "required": false
 },
 {
  "key": "booking_date",
  "label": "تاریخ رزرو وقت",
  "type": "date",
  "section": "آفر",
  "width": "third",
  "required": false
 },
 {
  "key": "purchase_date",
  "label": "تاریخ خرید مشتری",
  "type": "date",
  "section": "آفر",
  "width": "third",
  "required": false
 },
 {
  "key": "next_purchase_date",
  "label": "تاریخ نوبت خرید بعدی",
  "type": "date",
  "section": "آفر",
  "width": "third",
  "required": false
 },
 {
  "key": "converted",
  "label": "آفر به خرید تبدیل شد",
  "type": "checkbox",
  "section": "نتیجه",
  "width": "half",
  "required": false
 },
 {
  "key": "notes",
  "label": "توضیحات",
  "type": "textarea",
  "section": "نتیجه",
  "width": "full",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'instant_offer_form'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- صورتجلسه ارزیابی عملکرد پرسنل ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'evaluation_meeting_minutes', 'صورتجلسه ارزیابی عملکرد پرسنل', 'جمع‌بندی جلسه ارزیابی، عارضه‌یابی، تصمیمات و ابلاغیات؛ حلقه پایانی زنجیره ارزیابی.', 'EVALUATION', 'STAFF', 1, 1, 'bi-file-earmark-text', 50
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'evaluation_meeting_minutes');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_m",
  "label": "مشخصات جلسه",
  "type": "heading",
  "section": "مشخصات جلسه",
  "width": "full"
 },
 {
  "key": "meeting_title",
  "label": "نام صورتجلسه",
  "type": "text",
  "section": "مشخصات جلسه",
  "width": "half",
  "required": true,
  "default": "بررسی و ارزیابی عملکرد پرسنل"
 },
 {
  "key": "meeting_date",
  "label": "تاریخ جلسه",
  "type": "date",
  "section": "مشخصات جلسه",
  "width": "half",
  "required": true
 },
 {
  "key": "eval_period",
  "label": "دوره ارزیابی",
  "type": "text",
  "section": "مشخصات جلسه",
  "width": "half",
  "required": true,
  "help": "مثال: تیر تا شهریور ۱۴۰۴"
 },
 {
  "key": "linked_evaluation",
  "label": "شناسه فرم ارزیابی مرتبط",
  "type": "text",
  "section": "مشخصات جلسه",
  "width": "half",
  "required": false,
  "help": "به‌صورت خودکار از فرم ارزیابی پر می‌شود"
 },
 {
  "key": "h_att",
  "label": "حاضرین جلسه",
  "type": "heading",
  "section": "حاضرین",
  "width": "full"
 },
 {
  "key": "party_first",
  "label": "طرف اول قرارداد",
  "type": "text",
  "section": "حاضرین",
  "width": "half",
  "required": true,
  "default": "خانم مریم روشن"
 },
 {
  "key": "party_second",
  "label": "طرف دوم قرارداد",
  "type": "staff",
  "section": "حاضرین",
  "width": "half",
  "required": true
 },
 {
  "key": "marketing_manager",
  "label": "مدیر بازاریابی و برندسازی",
  "type": "text",
  "section": "حاضرین",
  "width": "half",
  "required": false
 },
 {
  "key": "internal_manager",
  "label": "مدیر داخلی سالن",
  "type": "text",
  "section": "حاضرین",
  "width": "half",
  "required": false
 },
 {
  "key": "h_a",
  "label": "الف) شرح جلسه",
  "type": "heading",
  "section": "شرح جلسه",
  "width": "full"
 },
 {
  "key": "description",
  "label": "شرح",
  "type": "textarea",
  "section": "شرح جلسه",
  "width": "full",
  "required": true
 },
 {
  "key": "strengths",
  "label": "نقاط قوت",
  "type": "textarea",
  "section": "شرح جلسه",
  "width": "half",
  "required": false,
  "help": "کلیه راهکارها و راه‌حل‌ها آموزش داده شد"
 },
 {
  "key": "weaknesses",
  "label": "نقاط ضعف",
  "type": "textarea",
  "section": "شرح جلسه",
  "width": "half",
  "required": false,
  "help": "کلیه راهکارها و راه‌حل‌ها آموزش داده شد"
 },
 {
  "key": "diagnosis_analysis",
  "label": "تحلیل عارضه‌یابی / مطالعه موردی",
  "type": "textarea",
  "section": "شرح جلسه",
  "width": "full",
  "required": false
 },
 {
  "key": "h_b",
  "label": "ب) تصمیمات جلسه و تعهدات",
  "type": "heading",
  "section": "تصمیمات",
  "width": "full"
 },
 {
  "key": "eval_score",
  "label": "امتیاز ارزیابی",
  "type": "number",
  "section": "تصمیمات",
  "width": "third",
  "required": true,
  "min": 0,
  "max": 100,
  "help": "از فرم ارزیابی منتقل می‌شود"
 },
 {
  "key": "eval_outcome",
  "label": "نتیجه عملکرد",
  "type": "select",
  "section": "تصمیمات",
  "width": "third",
  "required": true,
  "options": [
   "بسیار اثربخش",
   "اثربخش",
   "مطلوب",
   "نیاز به عارضه‌یابی",
   "نامطلوب"
  ]
 },
 {
  "key": "staff_rank",
  "label": "رتبه پرسنل",
  "type": "select",
  "section": "تصمیمات",
  "width": "third",
  "required": true,
  "options": [
   "ممتاز",
   "عالی",
   "خوب",
   "متوسط",
   "ضعیف"
  ]
 },
 {
  "key": "actions",
  "label": "اقدامات مطابق قرارداد",
  "type": "textarea",
  "section": "تصمیمات",
  "width": "half",
  "required": true,
  "help": "مطابق آیین‌نامه پیوست قرارداد"
 },
 {
  "key": "actions_detail",
  "label": "تشریح اقدامات",
  "type": "textarea",
  "section": "تصمیمات",
  "width": "half",
  "required": false
 },
 {
  "key": "decisions",
  "label": "تصمیمات",
  "type": "textarea",
  "section": "تصمیمات",
  "width": "full",
  "required": false
 },
 {
  "key": "notifications",
  "label": "ابلاغیات",
  "type": "textarea",
  "section": "تصمیمات",
  "width": "full",
  "required": false
 },
 {
  "key": "h_s",
  "label": "امضاها",
  "type": "heading",
  "section": "امضا",
  "width": "full"
 },
 {
  "key": "sign_salon_manager",
  "label": "امضا مدیر سالن",
  "type": "signature",
  "section": "امضا",
  "width": "third",
  "required": false
 },
 {
  "key": "sign_internal_manager",
  "label": "امضا مدیر داخلی",
  "type": "signature",
  "section": "امضا",
  "width": "third",
  "required": false
 },
 {
  "key": "sign_staff",
  "label": "امضا پرسنل",
  "type": "signature",
  "section": "امضا",
  "width": "third",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'evaluation_meeting_minutes'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- قرارداد مشارکت در منافع صندلی ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'chair_partnership_contract', 'قرارداد مشارکت در منافع صندلی', 'قرارداد اصلی همکاری (آذر ۱۴۰۴)؛ هسته بسته قراردادی به همراه الحاقیه و آیین‌نامه.', 'CONTRACT', 'STAFF', 0, 1, 'bi-file-earmark-ruled', 60
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'chair_partnership_contract');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "h_p2",
  "label": "ماده ۲ — مشخصات طرف دوم قرارداد",
  "type": "heading",
  "section": "طرف دوم",
  "width": "full"
 },
 {
  "key": "staff_member",
  "label": "پرسنل (طرف دوم)",
  "type": "staff",
  "section": "طرف دوم",
  "width": "half",
  "required": true
 },
 {
  "key": "first_name",
  "label": "نام",
  "type": "text",
  "section": "طرف دوم",
  "width": "third",
  "required": true
 },
 {
  "key": "last_name",
  "label": "نام خانوادگی",
  "type": "text",
  "section": "طرف دوم",
  "width": "third",
  "required": true
 },
 {
  "key": "father_name",
  "label": "نام پدر",
  "type": "text",
  "section": "طرف دوم",
  "width": "third",
  "required": true
 },
 {
  "key": "national_id",
  "label": "شماره ملی",
  "type": "text",
  "section": "طرف دوم",
  "width": "third",
  "required": true
 },
 {
  "key": "id_number",
  "label": "شماره شناسنامه",
  "type": "text",
  "section": "طرف دوم",
  "width": "third",
  "required": false
 },
 {
  "key": "birth_date",
  "label": "تاریخ تولد",
  "type": "date",
  "section": "طرف دوم",
  "width": "third",
  "required": false
 },
 {
  "key": "phone",
  "label": "شماره تماس",
  "type": "text",
  "section": "طرف دوم",
  "width": "half",
  "required": true
 },
 {
  "key": "address",
  "label": "نشانی",
  "type": "textarea",
  "section": "طرف دوم",
  "width": "half",
  "required": false
 },
 {
  "key": "h_p3",
  "label": "ماده ۳ — موضوع قرارداد",
  "type": "heading",
  "section": "موضوع و مدت",
  "width": "full"
 },
 {
  "key": "beauty_line",
  "label": "حوزه (لاین زیبایی)",
  "type": "text",
  "section": "موضوع و مدت",
  "width": "full",
  "required": true,
  "help": "مشارکت در منافع حاصل از یک عدد صندلی در این لاین"
 },
 {
  "key": "h_p4",
  "label": "ماده ۴ — مدت قرارداد",
  "type": "heading",
  "section": "موضوع و مدت",
  "width": "full"
 },
 {
  "key": "contract_date",
  "label": "تاریخ تنظیم قرارداد",
  "type": "date",
  "section": "موضوع و مدت",
  "width": "half",
  "required": true
 },
 {
  "key": "expiry_date",
  "label": "تاریخ انقضا",
  "type": "date",
  "section": "موضوع و مدت",
  "width": "half",
  "required": true,
  "help": "پیش‌فرض: پانزدهم اسفند سال بعد — تمدید خودکار یک‌ساله مگر با اظهارنامه ۲۰ تا ۲۹ دی"
 },
 {
  "key": "h_p6",
  "label": "ماده ۶ — سهم طرفین",
  "type": "heading",
  "section": "سهم و مالیات",
  "width": "full"
 },
 {
  "key": "share_first",
  "label": "سهم طرف اول (درصد)",
  "type": "percent",
  "section": "سهم و مالیات",
  "width": "half",
  "required": true,
  "min": 0,
  "max": 100
 },
 {
  "key": "share_second",
  "label": "سهم طرف دوم (درصد)",
  "type": "percent",
  "section": "سهم و مالیات",
  "width": "half",
  "required": true,
  "min": 0,
  "max": 100
 },
 {
  "key": "share_check",
  "label": "مجموع سهم طرفین",
  "type": "computed",
  "section": "سهم و مالیات",
  "width": "half",
  "required": false,
  "formula": "share_first + share_second",
  "help": "باید دقیقاً ۱۰۰ باشد"
 },
 {
  "key": "h_p7",
  "label": "ماده ۷ — تقسیم منافع",
  "type": "heading",
  "section": "سهم و مالیات",
  "width": "full"
 },
 {
  "key": "settlement_day",
  "label": "تاریخ تسویه ماهانه",
  "type": "text",
  "section": "سهم و مالیات",
  "width": "half",
  "required": true,
  "help": "روز/روزهای ماه بعد که تسویه انجام می‌شود"
 },
 {
  "key": "h_p8",
  "label": "ماده ۸ — سایر شروط",
  "type": "heading",
  "section": "شروط",
  "width": "full"
 },
 {
  "key": "tax_share_of_income",
  "label": "قدرالسهم مالیات — درصد از حق‌السهم طرف دوم",
  "type": "percent",
  "section": "شروط",
  "width": "half",
  "required": false,
  "min": 0,
  "max": 100
 },
 {
  "key": "tax_share_of_fund",
  "label": "یا درصد از مبلغ کل صندوق طرف دوم",
  "type": "percent",
  "section": "شروط",
  "width": "half",
  "required": false,
  "min": 0,
  "max": 100
 },
 {
  "key": "promissory_count",
  "label": "تعداد فقره سفته",
  "type": "number",
  "section": "شروط",
  "width": "third",
  "required": true,
  "min": 0
 },
 {
  "key": "promissory_numbers",
  "label": "شماره سفته‌ها",
  "type": "textarea",
  "section": "شروط",
  "width": "third",
  "required": false
 },
 {
  "key": "promissory_amount",
  "label": "مبلغ سفته (تومان)",
  "type": "money",
  "section": "شروط",
  "width": "third",
  "required": true,
  "min": 0
 },
 {
  "key": "h_ack",
  "label": "اقرار و امضا",
  "type": "heading",
  "section": "امضا",
  "width": "full"
 },
 {
  "key": "regulation_ack",
  "label": "آیین‌نامه پیوست مطالعه و پذیرفته شد",
  "type": "checkbox",
  "section": "امضا",
  "width": "full",
  "required": true,
  "help": "آیین‌نامه جزء لاینفک قرارداد است — ماده ۱ و ماده ۵۰"
 },
 {
  "key": "sign_first",
  "label": "امضا طرف اول",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 },
 {
  "key": "sign_second",
  "label": "امضا طرف دوم",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'chair_partnership_contract'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- الحاقیه قرارداد ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'contract_addendum', 'الحاقیه قرارداد', 'تغییر یا تکمیل مفاد قرارداد اصلی؛ همیشه به یک قرارداد متصل است.', 'CONTRACT', 'STAFF', 1, 1, 'bi-file-earmark-plus', 70
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'contract_addendum');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "parent_contract",
  "label": "قرارداد اصلی",
  "type": "text",
  "section": "مرجع",
  "width": "half",
  "required": true,
  "help": "شماره یا شناسه قرارداد مشارکت مربوطه"
 },
 {
  "key": "staff_member",
  "label": "پرسنل (طرف دوم)",
  "type": "staff",
  "section": "مرجع",
  "width": "half",
  "required": true
 },
 {
  "key": "addendum_date",
  "label": "تاریخ الحاقیه",
  "type": "date",
  "section": "مرجع",
  "width": "half",
  "required": true
 },
 {
  "key": "effective_from",
  "label": "تاریخ اجرا",
  "type": "date",
  "section": "مرجع",
  "width": "half",
  "required": true
 },
 {
  "key": "subject",
  "label": "موضوع الحاقیه",
  "type": "text",
  "section": "مفاد",
  "width": "full",
  "required": true
 },
 {
  "key": "changed_articles",
  "label": "مواد تغییریافته قرارداد",
  "type": "textarea",
  "section": "مفاد",
  "width": "full",
  "required": true,
  "help": "شماره ماده و متن جایگزین"
 },
 {
  "key": "new_share_second",
  "label": "سهم جدید طرف دوم (درصد)",
  "type": "percent",
  "section": "مفاد",
  "width": "half",
  "required": false,
  "min": 0,
  "max": 100,
  "help": "در صورت تغییر درصد مشارکت"
 },
 {
  "key": "reason",
  "label": "علت / مستند",
  "type": "textarea",
  "section": "مفاد",
  "width": "half",
  "required": false,
  "help": "مثلاً نتیجه ارزیابی دوره و رتبه کسب‌شده"
 },
 {
  "key": "sign_first",
  "label": "امضا طرف اول",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 },
 {
  "key": "sign_second",
  "label": "امضا طرف دوم",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'contract_addendum'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- آیین‌نامه داخلی سالن ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'salon_regulations', 'آیین‌نامه داخلی سالن', 'ابلاغ و تأیید آیین‌نامه داخلی (آذر ۱۴۰۴)؛ جزء لاینفک هر قرارداد است.', 'CONTRACT', 'STAFF', 1, 1, 'bi-journal-check', 80
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'salon_regulations');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "staff_member",
  "label": "پرسنل",
  "type": "staff",
  "section": "ابلاغ",
  "width": "half",
  "required": true
 },
 {
  "key": "version_label",
  "label": "نسخه آیین‌نامه",
  "type": "text",
  "section": "ابلاغ",
  "width": "half",
  "required": true,
  "default": "آذر ۱۴۰۴"
 },
 {
  "key": "ack_date",
  "label": "تاریخ مطالعه و ابلاغ",
  "type": "date",
  "section": "ابلاغ",
  "width": "half",
  "required": true
 },
 {
  "key": "h_key",
  "label": "مواد کلیدی مورد تأیید",
  "type": "heading",
  "section": "تأیید مواد",
  "width": "full"
 },
 {
  "key": "ack_hours",
  "label": "ماده ۴ و ۶ — ساعت فعالیت و اطلاع‌رسانی غیبت",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_booking",
  "label": "ماده ۱۲ و ۱۳ — هماهنگی نوبت فقط از طریق مدیر داخلی",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_offsite",
  "label": "ماده ۱۴ — ممنوعیت ارائه خدمات خارج از سالن",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_home_visit",
  "label": "ماده ۳۵ — ممنوعیت مراجعه به منزل مشتری",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_confidentiality",
  "label": "ماده ۳۶ — حفظ اسرار کاری تا دو سال پس از انحلال",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_noncompete",
  "label": "ماده ۳۷ — منع رقابت در مناطق تعیین‌شده",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_evaluation",
  "label": "ماده ۳۸ و ۳۹ — ارزیابی دوره‌ای، پاداش، جریمه و حق فسخ",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true
 },
 {
  "key": "ack_full",
  "label": "کل آیین‌نامه مطالعه شد و مفاد آن پذیرفته است",
  "type": "checkbox",
  "section": "تأیید مواد",
  "width": "full",
  "required": true,
  "help": "ماده ۵۰ — آیین‌نامه جزء لاینفک قرارداد است"
 },
 {
  "key": "notes",
  "label": "توضیحات",
  "type": "textarea",
  "section": "تأیید مواد",
  "width": "full",
  "required": false
 },
 {
  "key": "sign_staff",
  "label": "امضا پرسنل",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'salon_regulations'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- قرارداد اجاره ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'rental_contract', 'قرارداد اجاره', 'اجاره صندلی یا فضا با مبلغ ثابت ماهانه؛ مشمول همان آیین‌نامه داخلی.', 'CONTRACT', 'STAFF', 0, 1, 'bi-building', 90
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'rental_contract');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "staff_member",
  "label": "پرسنل (طرف دوم)",
  "type": "staff",
  "section": "طرف دوم",
  "width": "half",
  "required": true
 },
 {
  "key": "national_id",
  "label": "شماره ملی",
  "type": "text",
  "section": "طرف دوم",
  "width": "half",
  "required": true
 },
 {
  "key": "beauty_line",
  "label": "حوزه (لاین زیبایی)",
  "type": "text",
  "section": "موضوع",
  "width": "half",
  "required": true
 },
 {
  "key": "chair_code",
  "label": "کد صندلی / فضا",
  "type": "text",
  "section": "موضوع",
  "width": "half",
  "required": false
 },
 {
  "key": "contract_date",
  "label": "تاریخ تنظیم",
  "type": "date",
  "section": "مدت",
  "width": "half",
  "required": true
 },
 {
  "key": "expiry_date",
  "label": "تاریخ انقضا",
  "type": "date",
  "section": "مدت",
  "width": "half",
  "required": true
 },
 {
  "key": "rent_amount",
  "label": "مبلغ اجاره ماهانه (تومان)",
  "type": "money",
  "section": "مالی",
  "width": "half",
  "required": true,
  "min": 0
 },
 {
  "key": "payment_day",
  "label": "روز پرداخت هر ماه",
  "type": "number",
  "section": "مالی",
  "width": "half",
  "required": false,
  "min": 1,
  "max": 31
 },
 {
  "key": "deposit",
  "label": "مبلغ ودیعه (تومان)",
  "type": "money",
  "section": "مالی",
  "width": "half",
  "required": false,
  "min": 0
 },
 {
  "key": "promissory_amount",
  "label": "مبلغ سفته تضمین (تومان)",
  "type": "money",
  "section": "مالی",
  "width": "half",
  "required": false,
  "min": 0
 },
 {
  "key": "regulation_ack",
  "label": "آیین‌نامه پیوست مطالعه و پذیرفته شد",
  "type": "checkbox",
  "section": "امضا",
  "width": "full",
  "required": true
 },
 {
  "key": "sign_first",
  "label": "امضا طرف اول",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 },
 {
  "key": "sign_second",
  "label": "امضا طرف دوم",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'rental_contract'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- فرم تسویه حساب ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'settlement_form', 'فرم تسویه حساب', 'تسویه دوره‌ای یا پایان همکاری؛ مبلغ نهایی به‌صورت خودکار از کارکرد، کسورات و پاداش محاسبه می‌شود.', 'FINANCE', 'STAFF', 1, 1, 'bi-cash-stack', 100
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'settlement_form');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "staff_member",
  "label": "پرسنل",
  "type": "staff",
  "section": "دوره",
  "width": "half",
  "required": true
 },
 {
  "key": "period_from",
  "label": "از تاریخ",
  "type": "date",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "period_to",
  "label": "تا تاریخ",
  "type": "date",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "settlement_date",
  "label": "تاریخ تسویه",
  "type": "date",
  "section": "دوره",
  "width": "third",
  "required": true
 },
 {
  "key": "h_in",
  "label": "کارکرد دوره",
  "type": "heading",
  "section": "کارکرد",
  "width": "full"
 },
 {
  "key": "gross_turnover",
  "label": "مبلغ کل صندوق (کارکرد ناخالص)",
  "type": "money",
  "section": "کارکرد",
  "width": "half",
  "required": true,
  "min": 0
 },
 {
  "key": "share_percent",
  "label": "درصد سهم طرف دوم",
  "type": "percent",
  "section": "کارکرد",
  "width": "half",
  "required": true,
  "min": 0,
  "max": 100
 },
 {
  "key": "share_amount",
  "label": "سهم مشارکت طرف دوم",
  "type": "computed",
  "section": "کارکرد",
  "width": "half",
  "required": false,
  "formula": "gross_turnover * share_percent / 100",
  "help": "خودکار"
 },
 {
  "key": "h_ded",
  "label": "کسورات",
  "type": "heading",
  "section": "کسورات",
  "width": "full"
 },
 {
  "key": "tax_amount",
  "label": "قدرالسهم مالیات",
  "type": "money",
  "section": "کسورات",
  "width": "third",
  "required": false,
  "min": 0
 },
 {
  "key": "marketing_cost",
  "label": "سهم هزینه بازاریابی و کمپین",
  "type": "money",
  "section": "کسورات",
  "width": "third",
  "required": false,
  "min": 0,
  "help": "ماده ۴۸ آیین‌نامه — به تناسب قدرالسهم"
 },
 {
  "key": "materials_cost",
  "label": "مواد مصرفی ویژه",
  "type": "money",
  "section": "کسورات",
  "width": "third",
  "required": false,
  "min": 0
 },
 {
  "key": "penalty_amount",
  "label": "وجه التزام / جریمه",
  "type": "money",
  "section": "کسورات",
  "width": "third",
  "required": false,
  "min": 0,
  "help": "مطابق رتبه ارزیابی یا تخلف آیین‌نامه"
 },
 {
  "key": "penalty_reason",
  "label": "علت جریمه",
  "type": "text",
  "section": "کسورات",
  "width": "third",
  "required": false
 },
 {
  "key": "advance_paid",
  "label": "پیش‌پرداخت‌های انجام‌شده",
  "type": "money",
  "section": "کسورات",
  "width": "third",
  "required": false,
  "min": 0
 },
 {
  "key": "h_bon",
  "label": "اضافات",
  "type": "heading",
  "section": "اضافات",
  "width": "full"
 },
 {
  "key": "bonus_amount",
  "label": "پاداش",
  "type": "money",
  "section": "اضافات",
  "width": "half",
  "required": false,
  "min": 0,
  "help": "مطابق رتبه ارزیابی دوره"
 },
 {
  "key": "bonus_reason",
  "label": "علت پاداش",
  "type": "text",
  "section": "اضافات",
  "width": "half",
  "required": false
 },
 {
  "key": "h_net",
  "label": "مبلغ نهایی",
  "type": "heading",
  "section": "نتیجه",
  "width": "full"
 },
 {
  "key": "total_deductions",
  "label": "جمع کسورات",
  "type": "computed",
  "section": "نتیجه",
  "width": "half",
  "required": false,
  "formula": "tax_amount + marketing_cost + materials_cost + penalty_amount + advance_paid"
 },
 {
  "key": "net_payable",
  "label": "مبلغ قابل پرداخت",
  "type": "computed",
  "section": "نتیجه",
  "width": "half",
  "required": false,
  "formula": "gross_turnover * share_percent / 100 - tax_amount - marketing_cost - materials_cost - penalty_amount - advance_paid + bonus_amount",
  "help": "سهم مشارکت منهای کسورات به‌علاوه پاداش"
 },
 {
  "key": "payment_method",
  "label": "روش پرداخت",
  "type": "select",
  "section": "نتیجه",
  "width": "half",
  "required": false,
  "options": [
   "کارت به کارت",
   "واریز بانکی",
   "نقدی",
   "چک"
  ]
 },
 {
  "key": "payment_ref",
  "label": "شماره پیگیری",
  "type": "text",
  "section": "نتیجه",
  "width": "half",
  "required": false
 },
 {
  "key": "notes",
  "label": "توضیحات",
  "type": "textarea",
  "section": "نتیجه",
  "width": "full",
  "required": false
 },
 {
  "key": "sign_first",
  "label": "امضا طرف اول",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 },
 {
  "key": "sign_second",
  "label": "امضا طرف دوم (تأیید تسویه)",
  "type": "signature",
  "section": "امضا",
  "width": "half",
  "required": false
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'settlement_form'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);


-- فرم درخواست همکاری ---------------------------------------------------------------
INSERT INTO forms (code, title, description, category, subject_type, allow_multiple, requires_approval, icon, sort_order)
SELECT 'job_application', 'فرم درخواست همکاری', 'نقطه ورود استخدام؛ در صورت تأیید به پرونده پرسنل و قرارداد تبدیل می‌شود.', 'HR', 'NONE', 1, 1, 'bi-person-plus', 110
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM forms WHERE code = 'job_application');

INSERT INTO form_versions (form_id, version, schema_json, change_note)
SELECT f.id, 1, '[
 {
  "key": "first_name",
  "label": "نام",
  "type": "text",
  "section": "مشخصات فردی",
  "width": "third",
  "required": true
 },
 {
  "key": "last_name",
  "label": "نام خانوادگی",
  "type": "text",
  "section": "مشخصات فردی",
  "width": "third",
  "required": true
 },
 {
  "key": "father_name",
  "label": "نام پدر",
  "type": "text",
  "section": "مشخصات فردی",
  "width": "third",
  "required": false
 },
 {
  "key": "national_id",
  "label": "شماره ملی",
  "type": "text",
  "section": "مشخصات فردی",
  "width": "third",
  "required": true
 },
 {
  "key": "birth_date",
  "label": "تاریخ تولد",
  "type": "date",
  "section": "مشخصات فردی",
  "width": "third",
  "required": false
 },
 {
  "key": "marital_status",
  "label": "وضعیت تأهل",
  "type": "select",
  "section": "مشخصات فردی",
  "width": "third",
  "required": false,
  "options": [
   "مجرد",
   "متأهل"
  ]
 },
 {
  "key": "mobile",
  "label": "شماره تماس",
  "type": "text",
  "section": "مشخصات فردی",
  "width": "half",
  "required": true
 },
 {
  "key": "address",
  "label": "نشانی",
  "type": "textarea",
  "section": "مشخصات فردی",
  "width": "half",
  "required": false
 },
 {
  "key": "h_prof",
  "label": "اطلاعات حرفه‌ای",
  "type": "heading",
  "section": "حرفه",
  "width": "full"
 },
 {
  "key": "beauty_line",
  "label": "لاین تخصصی درخواستی",
  "type": "text",
  "section": "حرفه",
  "width": "half",
  "required": true
 },
 {
  "key": "experience_years",
  "label": "سابقه کار (سال)",
  "type": "number",
  "section": "حرفه",
  "width": "half",
  "required": true,
  "min": 0,
  "max": 60
 },
 {
  "key": "previous_salons",
  "label": "سوابق کاری (نام سالن و مدت)",
  "type": "textarea",
  "section": "حرفه",
  "width": "full",
  "required": false
 },
 {
  "key": "certificates",
  "label": "مدارک و گواهی‌نامه‌ها",
  "type": "textarea",
  "section": "حرفه",
  "width": "half",
  "required": false
 },
 {
  "key": "skills",
  "label": "مهارت‌های تخصصی",
  "type": "textarea",
  "section": "حرفه",
  "width": "half",
  "required": false
 },
 {
  "key": "has_assistant",
  "label": "دستیار دارد",
  "type": "checkbox",
  "section": "حرفه",
  "width": "half",
  "required": false,
  "help": "مسئولیت دستیار بر عهده طرف دوم است — ماده ۹ و ۱۰ آیین‌نامه"
 },
 {
  "key": "instagram",
  "label": "صفحه اینستاگرام کاری",
  "type": "text",
  "section": "حرفه",
  "width": "half",
  "required": false
 },
 {
  "key": "customer_base",
  "label": "تعداد تقریبی مشتریان فعلی",
  "type": "number",
  "section": "حرفه",
  "width": "half",
  "required": false,
  "min": 0
 },
 {
  "key": "h_terms",
  "label": "شرایط همکاری",
  "type": "heading",
  "section": "شرایط",
  "width": "full"
 },
 {
  "key": "cooperation_type",
  "label": "نوع همکاری درخواستی",
  "type": "select",
  "section": "شرایط",
  "width": "half",
  "required": true,
  "options": [
   "مشارکت در منافع صندلی",
   "اجاره صندلی"
  ]
 },
 {
  "key": "expected_share",
  "label": "درصد سهم مورد انتظار",
  "type": "percent",
  "section": "شرایط",
  "width": "half",
  "required": false,
  "min": 0,
  "max": 100
 },
 {
  "key": "available_days",
  "label": "روزهای حضور",
  "type": "checklist",
  "section": "شرایط",
  "width": "full",
  "required": false,
  "options": [
   "شنبه",
   "یکشنبه",
   "دوشنبه",
   "سه‌شنبه",
   "چهارشنبه",
   "پنجشنبه",
   "جمعه"
  ]
 },
 {
  "key": "start_date",
  "label": "تاریخ آمادگی شروع",
  "type": "date",
  "section": "شرایط",
  "width": "half",
  "required": false
 },
 {
  "key": "resume_file",
  "label": "رزومه / نمونه کار",
  "type": "file",
  "section": "شرایط",
  "width": "half",
  "required": false
 },
 {
  "key": "h_rev",
  "label": "بررسی مدیریت",
  "type": "heading",
  "section": "بررسی",
  "width": "full"
 },
 {
  "key": "interview_date",
  "label": "تاریخ مصاحبه",
  "type": "date",
  "section": "بررسی",
  "width": "half",
  "required": false
 },
 {
  "key": "interview_result",
  "label": "نتیجه مصاحبه",
  "type": "textarea",
  "section": "بررسی",
  "width": "full",
  "required": false
 },
 {
  "key": "decision",
  "label": "تصمیم",
  "type": "select",
  "section": "بررسی",
  "width": "half",
  "required": false,
  "options": [
   "تأیید و انعقاد قرارداد",
   "رد درخواست",
   "نیازمند بررسی بیشتر"
  ]
 }
]', 'برگرفته از سند اصلی مجموعه'
FROM forms f WHERE f.code = 'job_application'
  AND NOT EXISTS (SELECT 1 FROM form_versions v WHERE v.form_id = f.id);

