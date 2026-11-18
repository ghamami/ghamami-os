# پیگیر — CRM داخلی تیم فروش

Laravel 12 · PHP 8.2+ · MySQL · Blade · Tailwind CSS · Alpine.js · Axios

> وضعیت: **فاز ۱** (اسکلت، Layout، کامپوننت‌های UI، لاگین، نقش‌ها)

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

## Queue و Scheduler

از فاز ۵ به بعد اضافه می‌شود.
