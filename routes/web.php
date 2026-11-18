<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlaceholderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| احراز هویت
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');
});

/*
|--------------------------------------------------------------------------
| بخش‌های ورود‌کرده
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // صفحه‌ی موقت: عنوان (کلید lang) و فازی که ساخته می‌شود
    $placeholder = fn (string $uri, string $name, string $titleKey, int $phase) => Route::get($uri, PlaceholderController::class)
        ->name($name)
        ->defaults('title_key', $titleKey)
        ->defaults('phase', $phase);

    // ── کارشناس ──────────────────────────────────────────────
    Route::middleware('role:agent')->prefix('agent')->name('agent.')->group(function () use ($placeholder) {
        $placeholder('dashboard', 'dashboard', 'ui.nav.dashboard', 6);
        $placeholder('customers', 'customers', 'ui.nav.my_customers', 3);
        $placeholder('pool', 'pool', 'ui.nav.pool', 4);
        $placeholder('followups', 'followups', 'ui.nav.followups', 3);
        $placeholder('bulk', 'bulk', 'ui.nav.bulk_send', 5);
        $placeholder('leaderboard', 'leaderboard', 'ui.nav.leaderboard', 7);
    });

    // ── ادمین ────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () use ($placeholder) {
        $placeholder('dashboard', 'dashboard', 'ui.nav.dashboard', 6);
        $placeholder('customers', 'customers', 'ui.nav.all_customers', 3);
        $placeholder('distribution', 'distribution', 'ui.nav.distribution', 4);
        $placeholder('imports', 'imports', 'ui.nav.imports', 2);
        $placeholder('reports', 'reports', 'ui.nav.reports', 6);
        $placeholder('users', 'users', 'ui.nav.users', 3);
        $placeholder('statuses', 'statuses', 'ui.nav.statuses', 3);
        $placeholder('templates', 'templates', 'ui.nav.templates', 5);
        $placeholder('settings', 'settings', 'ui.nav.settings', 3);
        $placeholder('logs/messages', 'logs.messages', 'ui.nav.message_logs', 5);
        $placeholder('logs/activities', 'logs.activities', 'ui.nav.activity_logs', 4);

        // نمایشگاه کامپوننت‌ها؛ فقط در محیط local
        if (app()->environment('local')) {
            Route::view('ui-kit', 'ui-kit')->name('ui-kit');
        }
    });
});
