# نصب پورتال هوشمند مجموعه مریم روشن

نسخه‌ای که در این بسته است با ۲۰۲ تست موفق و پایگاه دادهٔ کامل (۱۴۱ جدول
همراه با داده‌های نمونه) گرفته شده است.

## پیش‌نیازها

- PHP **8.2** یا بالاتر با افزونه‌های `mysqli`/`pdo_mysql`، `mbstring`، `xml`، `gd`، `curl`
- MySQL 8 یا MariaDB 10.6 به بالا
- وب‌سرور با `DocumentRoot` روی پوشهٔ `public/`

روی اوبونتو:

```bash
sudo apt-get update
sudo apt-get install -y php-cli php-mysql php-mbstring php-xml php-gd php-curl mariadb-server
```

> نکته: `apt-get install` را بدون `apt-get update` اجرا نکنید؛ روی ایمیج‌های
> تازه، نمایهٔ بسته‌ها کهنه است و نصب برخی افزونه‌های PHP خطای 404 می‌دهد.

## ۱. پایگاه داده

```bash
sudo mariadb -e "CREATE DATABASE maryam_roshan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mariadb -e "CREATE USER 'mr'@'localhost' IDENTIFIED BY 'mrpass';"
sudo mariadb -e "GRANT ALL ON maryam_roshan.* TO 'mr'@'localhost'; FLUSH PRIVILEGES;"

# دامپ کامل شامل ساختار و داده‌های نمونه
sudo mariadb --default-character-set=utf8mb4 maryam_roshan < database/dumps/maryam_roshan_full.sql
```

> **مهم:** پرچم `--default-character-set=utf8mb4` را حذف نکنید. بدون آن
> متن‌های فارسی به‌صورت نامفهوم وارد پایگاه داده می‌شوند.

اگر می‌خواهید پایگاه دادهٔ خالی و بدون دادهٔ نمونه بسازید، به‌جای دامپ بالا
فایل‌های `database/schema.sql`، `database/seeds.sql`، سپس
`database/upgrade_*.sql` و در پایان همهٔ فایل‌های `database/modules/*.sql`
را به‌ترتیب اجرا کنید.

## ۲. پیکربندی

```bash
cp .env.example .env
```

سپس در `.env`:

| کلید | توضیح |
|---|---|
| `APP_KEY` | **حتماً عوض کنید.** یک رشتهٔ تصادفی ۳۲ نویسه‌ای. |
| `DB_*` | مشخصات پایگاه دادهٔ خودتان. |
| `APP_URL` | روی نصب محلی **خالی** بماند؛ مقدارش بدون تغییر به ابتدای نشانی‌ها اضافه می‌شود. |
| `AI_API_KEY` | کلید سرویس هوش مصنوعی. خالی باشد، سامانه کار می‌کند و فقط به موتور قاعده تکیه می‌کند. |

دسترسی پوشه‌ها:

```bash
mkdir -p storage/logs storage/cache storage/uploads storage/backups
chmod -R 775 storage
touch storage/installed.lock
```

## ۳. اجرا

برای توسعهٔ محلی:

```bash
php -S 0.0.0.0:8000 -t public tools/dev-router.php
```

> با `php -S` حتماً `-t public` را بدهید؛ بدون آن همهٔ درخواست‌ها به روتر
> می‌رسند و فایل‌های `/assets/**` خطای ۴۰۴ می‌گیرند.

روی Nginx یا Apache، `DocumentRoot` را روی `public/` بگذارید و همهٔ
درخواست‌های ناموجود را به `public/index.php` هدایت کنید.

## ۴. ورود

کاربران نمونه (همگی با گذرواژهٔ `Test@1234`):

| شماره | نقش |
|---|---|
| `09120000001` | مدیر ارشد |
| `09120000002` | مدیر |
| `09120000003` | متخصص — سارا |
| `09120000004` | متخصص — نگین |

**پیش از انتشار عمومی، گذرواژهٔ هر چهار کاربر را عوض کنید.**

## ۵. لایهٔ هوش مصنوعی

صفحهٔ «مرکز هوش مصنوعی» در منوی Enterprise. کلید API عمداً در جدول
`settings` ذخیره نمی‌شود، فقط در `.env`؛ بنابراین نسخه‌های پشتیبان پایگاه
داده هرگز آن را حمل نمی‌کنند.

برای استفاده از هر سرویس سازگار با OpenAI، فقط «آدرس سرویس» را در همان
صفحه عوض کنید — نیازی به تغییر کد نیست. دکمهٔ «آزمون اتصال» بلافاصله
می‌گوید کلید پذیرفته شده یا نه.

اگر سرویس در دسترس نباشد، **هیچ قابلیتی از کار نمی‌افتد**: موتور پیشنهاد
همیشه با قاعده‌ها اجرا می‌شود و خروجی با برچسب «بر پایه قواعد» نشان داده
می‌شود. هوش مصنوعی تنها متن را بازنویسی می‌کند و اجازهٔ ساختن یا تغییر
درصد تخفیف را ندارد.

سقف هزینهٔ روزانه (`ai_daily_budget_usd`) پیش‌فرض ۵ دلار است. با پر شدن
سقف، ارسال درخواست تا روز بعد متوقف می‌شود.

## ۶. تست

```bash
php tests/run.php            # کل مجموعه
php tests/run.php ai         # فقط تست‌های هوش مصنوعی
```

نتیجهٔ مورد انتظار: **۲۰۲ بررسی، ۲۰۲ موفق**.
