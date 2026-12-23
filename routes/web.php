<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CustomerAssignmentController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DistributionController;
use App\Http\Controllers\Admin\FollowupCalendarController as AdminFollowupCalendarController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\ManualCustomerController;
use App\Http\Controllers\Admin\MenuLayoutController;
use App\Http\Controllers\Admin\MessageLogController;
use App\Http\Controllers\Admin\MessageTemplateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SiteIssueController as AdminSiteIssueController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\Admin\SurveyController as AdminSurveyController;
use App\Http\Controllers\Admin\SyncController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Agent\CallController;
use App\Http\Controllers\Agent\CustomerController as AgentCustomerController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\Agent\FollowupController;
use App\Http\Controllers\Agent\LeaderboardController;
use App\Http\Controllers\Agent\MessageController;
use App\Http\Controllers\Agent\PoolController;
use App\Http\Controllers\Agent\SiteIssueController as AgentSiteIssueController;
use App\Http\Controllers\Agent\SurveyController as AgentSurveyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProformaController;
use App\Http\Controllers\ProformaActivityController;
use App\Http\Controllers\PublicProformaDeliveryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');
});

Route::middleware('throttle:20,1')->prefix('c')->name('public.proforma-delivery.')->group(function () {
    Route::get('/{token}', [PublicProformaDeliveryController::class, 'show'])->name('show');
    Route::post('/{token}', [PublicProformaDeliveryController::class, 'store'])->middleware('throttle:10,1')->name('store');
});

Route::middleware(['auth', 'active', 'custom-role-active'])->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ── پیش‌فاکتور و ارسال (بدون محدودیت role؛ کنترل دسترسی فقط با permission) ──
    Route::prefix('proformas')->name('proformas.')->group(function () {
        Route::middleware('permission:proformas.view')->group(function () {
            Route::get('/', [ProformaController::class, 'dashboard'])->name('dashboard');
            Route::get('/list', [ProformaController::class, 'index'])->name('index');
            Route::get('/activity', [ProformaActivityController::class, 'index'])->name('activity');
            Route::get('/{proforma}/modal', [ProformaController::class, 'modal'])->whereNumber('proforma')->name('modal');
            Route::get('/{proforma}', [ProformaController::class, 'legacyShow'])->whereNumber('proforma')->name('show');
        });

        Route::middleware('permission:proformas.manual')->group(function () {
            Route::get('/create', [ProformaController::class, 'create'])->name('create');
            Route::get('/customers/search', [ProformaController::class, 'searchCustomers'])->name('customers.search');
            Route::post('/', [ProformaController::class, 'store'])->name('store');
            Route::post('/{proforma}/sms/registered/retry', [ProformaController::class, 'retryRegisteredSms'])->whereNumber('proforma')->name('sms.registered.retry');
            Route::get('/{proforma}/edit', [ProformaController::class, 'edit'])->whereNumber('proforma')->name('edit');
            Route::patch('/{proforma}', [ProformaController::class, 'update'])->whereNumber('proforma')->name('update');
        });

        Route::middleware('permission:proformas.schedule')->group(function () {
            Route::patch('/{proforma}/schedule', [ProformaController::class, 'schedule'])->whereNumber('proforma')->name('schedule');
        });

        Route::middleware('permission:proformas.stamp')->group(function () {
            Route::post('/{proforma}/warehouse', [ProformaController::class, 'sendToWarehouse'])->whereNumber('proforma')->name('warehouse');
            Route::post('/{proforma}/sent', [ProformaController::class, 'markSent'])->whereNumber('proforma')->name('sent');
        });

        Route::middleware('permission:proformas.cancel')->group(function () {
            Route::post('/{proforma}/cancel', [ProformaController::class, 'cancel'])->whereNumber('proforma')->name('cancel');
        });

        Route::middleware('permission:proformas.revert')->group(function () {
            Route::post('/{proforma}/revert', [ProformaController::class, 'revert'])->whereNumber('proforma')->name('revert');
        });
    });

    // ── کارشناس ──────────────────────────────────────────────
    Route::middleware('role:agent')->prefix('agent')->name('agent.')->group(function () {
        Route::get('dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');

        Route::middleware('permission:customers.view_own')->group(function () {
            Route::get('customers', [AgentCustomerController::class, 'index'])->name('customers');
            Route::get('customers/{customer}', [AgentCustomerController::class, 'show'])->name('customers.show');
            Route::post('customers/{customer}/call', [CallController::class, 'store'])->middleware('permission:calls.record')->name('customers.call');
            Route::post('customers/{customer}/message', [MessageController::class, 'sendOne'])->middleware('throttle:60,1')->name('customers.message');
            Route::post('customers/{customer}/custom-sms', [MessageController::class, 'sendCustomSms'])->middleware('throttle:60,1')->name('customers.custom_sms');
        });

        Route::middleware('permission:pool.claim')->group(function () {
            Route::get('pool', [PoolController::class, 'index'])->name('pool');
            Route::post('pool/claim', [PoolController::class, 'claim'])->middleware('throttle:30,1')->name('pool.claim');
        });

        Route::middleware('permission:followups.view')->group(function () {
            Route::get('followups', [FollowupController::class, 'index'])->name('followups');
            Route::post('followups/{followup}/done', [FollowupController::class, 'done'])->name('followups.done');
        });

        Route::middleware('permission:messages.logs_own')->group(function () {
            Route::get('messages/logs', [MessageController::class, 'myLogs'])->name('messages.logs');
        });

        Route::middleware('permission:messages.send')->group(function () {
            Route::get('bulk', [MessageController::class, 'bulkIndex'])->name('bulk');
            Route::post('bulk/send', [MessageController::class, 'bulkSend'])->middleware('throttle:10,1')->name('bulk.send');
            Route::post('bulk/links', [MessageController::class, 'bulkLinks'])->middleware('throttle:10,1')->name('bulk.links');
        });

        Route::middleware('permission:issues.report')->group(function () {
            Route::get('issues', [AgentSiteIssueController::class, 'index'])->name('issues');
            Route::post('issues', [AgentSiteIssueController::class, 'store'])->middleware('throttle:30,1')->name('issues.store');
        });

        Route::middleware('permission:surveys.participate')->group(function () {
            Route::get('surveys', [AgentSurveyController::class, 'index'])->name('surveys');
            Route::post('surveys/respond', [AgentSurveyController::class, 'respond'])->middleware('throttle:30,1')->name('surveys.respond');
        });

        Route::middleware('permission:leaderboard.view')->group(function () {
            Route::get('leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
        });

        // دسترسی ایمپورت و سینک برای کارشناسان دارای مجوز رول
        Route::middleware('permission:imports.run')->group(function () {
            Route::get('imports', [ImportController::class, 'index'])->name('imports');
            Route::post('imports/sync', [SyncController::class, 'run'])->middleware('throttle:6,1')->name('imports.sync');
            Route::post('imports/manual-single', [ManualCustomerController::class, 'storeSingle'])->name('imports.manual.single');
            Route::post('imports/manual-bulk', [ManualCustomerController::class, 'storeBulk'])->name('imports.manual.bulk');
            Route::post('imports/upload', [ImportController::class, 'upload'])->name('imports.upload');
            Route::post('imports/{batch}/preview', [ImportController::class, 'preview'])->name('imports.preview');
            Route::post('imports/{batch}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
            Route::get('imports/{batch}/report', [ImportController::class, 'report'])->name('imports.report');
        });
    });

    // ── ادمین (دسترسی دستی با permission) ────────────────────
    Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:admin.dashboard.view')->group(function () {
            Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        });
        Route::middleware('permission:customers.view_all')->group(function () {
            Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers');
        });
        Route::middleware('permission:customers.assign')->group(function () {
            Route::post('customers/assign', [CustomerAssignmentController::class, 'assign'])->name('customers.assign');
            Route::post('customers/release', [CustomerAssignmentController::class, 'release'])->name('customers.release');
        });
        Route::middleware('permission:distribution.manage')->group(function () {
            Route::get('distribution', [DistributionController::class, 'index'])->name('distribution');
            Route::post('distribution/preview', [DistributionController::class, 'preview'])->name('distribution.preview');
            Route::post('distribution/run', [DistributionController::class, 'run'])->middleware('throttle:10,1')->name('distribution.run');
        });

        Route::middleware('permission:imports.run')->group(function () {
            Route::get('imports', [ImportController::class, 'index'])->name('imports');
            Route::post('imports/sync', [SyncController::class, 'run'])->middleware('throttle:6,1')->name('imports.sync');
            Route::post('imports/manual-single', [ManualCustomerController::class, 'storeSingle'])->name('imports.manual.single');
            Route::post('imports/manual-bulk', [ManualCustomerController::class, 'storeBulk'])->name('imports.manual.bulk');
            Route::post('imports/upload', [ImportController::class, 'upload'])->name('imports.upload');
            Route::post('imports/{batch}/preview', [ImportController::class, 'preview'])->name('imports.preview');
            Route::post('imports/{batch}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
            Route::get('imports/{batch}/report', [ImportController::class, 'report'])->name('imports.report');
        });

        Route::middleware('permission:followups.view_all')->group(function () {
            Route::get('followups', [AdminFollowupCalendarController::class, 'index'])->name('followups');
        });

        Route::middleware('permission:issues.manage')->group(function () {
            Route::get('issues', [AdminSiteIssueController::class, 'index'])->name('issues');
            Route::put('issues/{issue}', [AdminSiteIssueController::class, 'update'])->name('issues.update');
            Route::post('issues/sites', [AdminSiteIssueController::class, 'storeSite'])->name('issues.sites.store');
            Route::put('issues/sites/{site}', [AdminSiteIssueController::class, 'updateSite'])->name('issues.sites.update');
        });

        Route::middleware('permission:surveys.manage')->group(function () {
            Route::get('surveys', [AdminSurveyController::class, 'index'])->name('surveys');
            Route::post('surveys', [AdminSurveyController::class, 'store'])->name('surveys.store');
            Route::post('surveys/{survey}/toggle', [AdminSurveyController::class, 'toggle'])->name('surveys.toggle');
        });

        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles');
            Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::post('roles/assign-user', [RoleController::class, 'assignUser'])->name('roles.assign_user');
        });

        Route::middleware(['role:admin', 'permission:reports.view'])->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports');
            Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        });

        Route::middleware('permission:statuses.manage')->group(function () {
            Route::get('statuses', [StatusController::class, 'index'])->name('statuses');
            Route::post('statuses', [StatusController::class, 'store'])->name('statuses.store');
            Route::put('statuses/{status}', [StatusController::class, 'update'])->name('statuses.update');
        });

        Route::middleware('permission:templates.manage')->group(function () {
            Route::get('templates', [MessageTemplateController::class, 'index'])->name('templates');
            Route::post('templates', [MessageTemplateController::class, 'store'])->name('templates.store');
            Route::put('templates/{template}', [MessageTemplateController::class, 'update'])->name('templates.update');
        });

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [SettingController::class, 'index'])->name('settings');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::middleware('permission:messages.logs_all')->group(function () {
            Route::get('logs/messages', [MessageLogController::class, 'index'])->name('logs.messages');
        });

        Route::middleware('permission:logs.activities')->group(function () {
            Route::get('logs/activities', [ActivityLogController::class, 'index'])->name('logs.activities');
        });

        if (app()->environment('local')) {
            Route::view('ui-kit', 'ui-kit')->name('ui-kit');
        }
    });
});

// این مسیر عمداً بیرون از middleware احراز هویت عمومی است تا مهمان هم ۴۰۳ بگیرد.
Route::middleware('permission:menus.manage')->prefix('admin')->name('admin.')->group(function () {
    Route::get('menu-builder', [MenuLayoutController::class, 'builder'])->name('menus.builder');
    Route::get('menus', [MenuLayoutController::class, 'index'])->name('menus');
    Route::post('menus/preview', [MenuLayoutController::class, 'preview'])->name('menus.preview');
    Route::put('menus', [MenuLayoutController::class, 'update'])->name('menus.update');
    Route::delete('menus', [MenuLayoutController::class, 'destroy'])->name('menus.destroy');
});
