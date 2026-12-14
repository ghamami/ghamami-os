<?php

use Illuminate\Support\Facades\Schedule;

// سینک مشتری‌ها از سی‌آرام هر ۳ ساعت (فقط وقتی CRM_API_KEY تنظیم شده)
// روی سرور: * * * * * php /path/to/artisan schedule:run   | در توسعه: php artisan schedule:work
Schedule::command('crm:sync --trigger=schedule')
    ->everyThreeHours()
    ->withoutOverlapping(30)
    ->when(fn () => filled(config('crm.api_key')));

// بازگشت مشتری‌های بی‌تماس به استخر (فقط وقتی PIGIR_IDLE_DAYS بزرگ‌تر از صفر باشد)
Schedule::command('customers:expire-idle')
    ->dailyAt('03:00')
    ->when(fn () => (int) config('pigir.idle_days') > 0);

Schedule::command('proformas:send-reminders')
    ->hourly()
    ->withoutOverlapping(55)
    ->when(fn () => (bool) config('proformas.reminder_enabled'));
