# پیگیر — CRM داخلی تیم فروش

Laravel 12 · PHP 8.2+ · MySQL · Blade · Tailwind CSS · Alpine.js · Axios

> وضعیت: **کامل (فاز ۱ تا ۷)** — تمام بخش‌های مدیر و کارشناس پیاده‌سازی شده‌اند.

## نصب سریع

```bash
bash setup.sh ../pigir-app
```
این اسکریپت اسکلت Laravel را می‌سازد، فایل‌ها را روی آن کپی می‌کند، وابستگی‌ها و فونت را نصب می‌کند، `.env` و رمز تصادفی ادمین را می‌سازد و اولین commit را می‌زند. بعدش فقط تنظیم `DB_*` و `php artisan migrate --seed` می‌ماند.

## نصب دستی

این بسته «Overlay» روی اسکلت تمیز Laravel 12 است:

```bash
composer create-project laravel/laravel:^12.0 pigir
cd pigir
# محتوای این بسته را روی پوشه‌ی پروژه کپی کنید (فایل‌های هم‌نام جایگزین شوند)
rm -f resources/views/welcome.blade.php resources/js/bootstrap.js

composer install            # morilog/jalali هم نصب می‌شود
npm install
cp .env.example .env && php artisan key:generate
```

۱. در `.env` اطلاعات MySQL را تنظیم کنید (`DB_*`) و دیتابیس `pigir` را بسازید.
۲. فونت را طبق `resources/fonts/vazirmatn/README.md` بگذارید.
۳. ```bash
   php artisan migrate --seed
   npm run dev          # یا npm run build
   php artisan serve
   ```

## ورود آزمایشی (Seeder)

| نقش | نام کاربری | رمز |
|---|---|---|
| مدیر | `admin` | مقدار `PIGIR_SEED_PASSWORD` (پیش‌فرض `password`) |
| کارشناس | `agent1` … `agent5` | همان |

**رمز پیش‌فرض را قبل از هر استقرار واقعی عوض کنید.**

## تست

```bash
php artisan test
```
(برای تست‌ها `DB_CONNECTION=sqlite` و `DB_DATABASE=:memory:` در `phpunit.xml` فعال باشد.)

## نمایشگاه کامپوننت‌ها

در محیط `local` با ورود به‌عنوان ادمین: `/admin/ui-kit`

---

## فاز ۲: مشتریان، سینک از سی‌آرام، ایمپورت

### نصب روی پروژه‌ی فاز ۱
1. فایل‌های این بسته را روی پروژه کپی کنید (Replace).
2. `composer update` (پکیج `openspout/openspout` برای خواندن اکسل اضافه شده است)
3. در `.env` دو مقدار را تنظیم کنید (کلید را فقط همین‌جا بگذارید):
   ```
   CRM_BASE_URL=https://ghamami24.ir/api/shop/v1
   CRM_API_KEY=dsk_...
   ```
4. `php artisan migrate`
5. `php artisan db:seed --class=StatusSeeder`
   (از `migrate --seed` یا `db:seed` بدون کلاس استفاده نکنید؛ UserSeeder رمز ادمین را دوباره به مقدار اولیه برمی‌گرداند.)
6. `npm run build` (یا `npm run dev`)، چون فایل‌های JS جدید اضافه شده‌اند.
7. تست اتصال بدون ذخیره‌ی چیزی: `php artisan crm:ping`
8. اولین سینک: از صفحه‌ی «ایمپورت و سینک» دکمه‌ی «همگام‌سازی همین حالا»، یا `php artisan crm:sync`
9. `php artisan test`

---

## فاز ۳: کاربران، اختصاص مشتری، پنجره‌ی تماس، پیگیری‌ها

### نصب روی پروژه‌ی فاز ۲
1. فایل‌های این بسته را روی پروژه کپی کنید (Replace).
2. `php artisan migrate` (سه جدول جدید: `call_logs`، `followups`، `activity_logs`)
3. `npm run build` (کامپوننت‌های JS جدید اضافه شده‌اند)
4. `php artisan test`

---

## فاز ۴: استخر مشتریان، توزیع خودکار، وضعیت‌ها

### نصب روی پروژه‌ی فاز ۳
1. فایل‌های این بسته را روی پروژه کپی کنید (Replace).
2. `npm run build`
3. (اختیاری) در `.env` مقدارهای `PIGIR_CLAIM_CAP` و `PIGIR_IDLE_DAYS` را تنظیم کنید (از فاز ۶ به بعد در صفحه‌ی «تنظیمات» پنل مدیر نیز قابل تغییرند).
4. `php artisan config:clear` و `php artisan test`

---

## فاز ۵: ارسال پیام (پیامک ملی‌پیامک + روبیکا)

### نصب روی پروژه‌ی فاز ۴
1. فایل‌های این بسته را روی پروژه کپی کنید (Replace).
2. `php artisan migrate` (دو جدول: `message_templates` و `message_logs`)
3. `php artisan db:seed --class=MessageTemplateSeeder`
4. تنظیم متغیرهای `SMS_USERNAME`، `SMS_PASSWORD`، `SMS_FROM`، `SHOP_URL` و `QUEUE_CONNECTION` در `.env`
5. `npm run build` و `php artisan config:clear`
6. تست اتصال: `php artisan sms:credit` و `php artisan sms:test 09xxxxxxxxx`

---

## فاز ۶ و ۷: داشبوردها، گزارش‌ها، جدول برترین‌ها، تنظیمات و لاگ فعالیت‌ها

### نصب روی پروژه‌ی فاز ۵
1. محتوای بسته‌ی `pigir-complete-overlay.zip` را روی پوشه‌ی اصلی پروژه (`pigir-app`) استخراج و جایگزین (Replace) کنید.
2. اجرای مایگریشن جدول جدید `settings`:
   ```bash
   php artisan migrate
   ```
3. بیلد مجدد فایل‌های فرانت‌اند (به‌خاطر افزودن `settingsForm.js`):
   ```bash
   npm run build
   ```
4. پاک‌کردن کش و اجرای کامل تست‌ها:
   ```bash
   php artisan optimize:clear
   php artisan test
   ```

### بخش‌های تکمیل‌شده در این بسته
- **داشبورد مدیر (`/admin/dashboard`):** کارت‌های آمار کلان، نمودار روند تماس‌های ۱۴ روز اخیر، تفکیک وضعیت مشتریان، عملکرد ماهانه‌ی تیم و وضعیت لحظه‌ای سینک و پیامک.
- **داشبورد کارشناس (`/agent/dashboard`):** تماس‌های امروز، ظرفیت استخر، پیشرفت هدف ماهانه و رتبه‌ی فعلی، لیست پیگیری‌های فوری (عقب‌افتاده و امروز)، تفکیک وضعیت مشتریان و نمودار ۱۴ روزه.
- **گزارش‌ها (`/admin/reports`):** فیلتر بازه زمانی (امروز، ۷ روز اخیر، ماه جاری شمسی، ماه گذشته، بازه‌ی دلخواه)، فیلتر کارشناس و گرید، جدول مقایسه‌ی عملکرد کارشناسان، تفکیک نتایج تماس و گریدها، و **خروجی CSV سازگار با اکسل فارسی**.
- **جدول برترین‌ها (`/agent/leaderboard`):** رتبه‌بندی کارشناسان فعال بر اساس فروش، درصد تحقق هدف ماهانه و تماس‌های موفق همراه با سکوی ۳ نفر برتر و نمایش جایگاه کارشناس واردشده.
- **تنظیمات سیستم (`/admin/settings`):** ویرایش سقف برداشت، روزهای بازگشت خودکار، آدرس فروشگاه (`{link}`)، پسوند `لغو11` و سقف ارسال گروهی با کش و اعمال آنی روی `config`، به همراه نمایش خواندنی وضعیت اتصالات سرور.
- **تاریخچه‌ی فعالیت‌ها (`/admin/logs/activities`):** نمایش خوانا و فیلترپذیر همه‌ی رویدادهای `activity_logs` با تبدیل خودکار شناسه‌ها به نام واقعی کارشناس و وضعیت.
- **ثبت دستی مشتری در «ایمپورت و سینک»:** افزودن مشتری به‌صورت **تک‌شماره** (همراه با نام، گرید، کد حسابداری و اختصاص اختیاری به کارشناس) و **ورود دستی چند شماره** (کپی-پیست متنی در قالب‌های مختلف با تشخیص خودکار تکراری و نامعتبر).
- **رفع اشکال دکمه‌ی ویرایش (کاربران، وضعیت‌ها، قالب‌های پیام):** انتقال داده‌ی ردیف‌ها از داخل ویژگی `<x-button>` به بدنه‌ی کامپوننت Alpine تا پنجره‌ی ویرایش بدون خطای Blade/JS باز و ذخیره شود.
