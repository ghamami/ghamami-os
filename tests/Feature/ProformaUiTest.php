<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CustomRole;
use App\Models\Proforma;
use App\Models\ProformaDeliveryToken;
use App\Models\ProformaNotification;
use App\Models\User;
use App\Support\MenuCatalog;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProformaUiTest extends TestCase
{
    use RefreshDatabase;

    private static int $numberSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_view_only_user_can_open_pages_but_every_operation_is_forbidden(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $proforma = $this->makeProforma();

        $this->actingAs($viewer)->get(route('proformas.dashboard'))->assertOk();
        $this->actingAs($viewer)->get(route('proformas.index'))->assertOk();
        $this->actingAs($viewer)->get(route('proformas.show', $proforma))
            ->assertRedirect(route('proformas.dashboard', ['open' => $proforma->id]));

        $this->actingAs($viewer)->get(route('proformas.create'))->assertForbidden();
        $this->actingAs($viewer)->get(route('proformas.customers.search', ['q' => 'علی']))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.store'), [])->assertForbidden();
        $this->actingAs($viewer)->patchJson(route('proformas.update', $proforma), [])->assertForbidden();
        $this->actingAs($viewer)->patchJson(route('proformas.schedule', $proforma), [])->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.warehouse', $proforma))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.sent', $proforma))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.cancel', $proforma), ['reason' => 'test'])->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.revert', $proforma))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('proformas.sms.registered.retry', $proforma))->assertForbidden();
    }

    public function test_operator_can_use_permissions_without_role_middleware_and_admin_can_revert(): void
    {
        $operator = $this->operator([
            'proformas.view',
            'proformas.manual',
            'proformas.schedule',
            'proformas.stamp',
            'proformas.cancel',
        ]);
        $proforma = $this->makeProforma();

        $this->actingAs($operator)->get(route('proformas.create'))->assertOk();
        $this->actingAs($operator)->postJson(route('proformas.warehouse', $proforma))->assertOk();
        $this->actingAs($operator)->postJson(route('proformas.sent', $proforma))->assertOk();
        $this->assertSame(Proforma::STATUS_SENT, $proforma->fresh()->status);

        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $warehouseProforma = $this->makeProforma();
        $warehouseProforma->sendToWarehouse($admin);

        $this->actingAs($admin)->postJson(route('proformas.revert', $warehouseProforma))->assertOk();
        $this->assertSame(Proforma::STATUS_PENDING, $warehouseProforma->fresh()->status);
        $this->assertNull($warehouseProforma->fresh()->warehouse_at);
    }

    public function test_operation_permissions_are_independent(): void
    {
        $scheduleUser = $this->operator(['proformas.schedule']);
        $scheduleProforma = $this->makeProforma(['number' => 'MATRIX-SCHEDULE']);
        $this->actingAs($scheduleUser)
            ->patchJson(route('proformas.schedule', $scheduleProforma), ['note' => 'یادداشت'])
            ->assertOk();
        $this->actingAs($scheduleUser)->postJson(route('proformas.warehouse', $scheduleProforma))->assertForbidden();
        $this->actingAs($scheduleUser)->postJson(route('proformas.cancel', $scheduleProforma), ['reason' => 'لغو'])->assertForbidden();

        $stampUser = $this->operator(['proformas.stamp']);
        $stampProforma = $this->makeProforma(['number' => 'MATRIX-STAMP']);
        $this->actingAs($stampUser)->postJson(route('proformas.warehouse', $stampProforma))->assertOk();
        $this->actingAs($stampUser)->patchJson(route('proformas.schedule', $stampProforma), ['note' => 'یادداشت'])->assertForbidden();
        $this->actingAs($stampUser)->postJson(route('proformas.cancel', $stampProforma), ['reason' => 'لغو'])->assertForbidden();

        $cancelUser = $this->operator(['proformas.cancel']);
        $cancelProforma = $this->makeProforma(['number' => 'MATRIX-CANCEL']);
        $this->actingAs($cancelUser)->postJson(route('proformas.cancel', $cancelProforma), ['reason' => 'درخواست مشتری'])->assertOk();
        $this->actingAs($cancelUser)->postJson(route('proformas.warehouse', $cancelProforma))->assertForbidden();

        $manualUser = $this->operator(['proformas.manual']);
        $this->actingAs($manualUser)->postJson(route('proformas.store'), [
            'fiscal_year' => 1405,
            'number' => 'MATRIX-MANUAL',
            'customer_name' => 'مشتری دستی',
        ])->assertCreated();
        $this->actingAs($manualUser)->patchJson(route('proformas.schedule', $cancelProforma), ['note' => 'یادداشت'])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_proforma_pages(): void
    {
        $this->get(route('proformas.dashboard'))->assertRedirect(route('login'));
        $this->get(route('proformas.index'))->assertRedirect(route('login'));
    }

    public function test_filters_cover_status_overdue_today_expired_dates_search_and_keep_query_on_pagination(): void
    {
        config(['proformas.price_valid_hours' => 3]);
        $late = $this->makeProforma([
            'number' => 'FILTER-LATE',
            'customer_name' => 'مشتری دیرکرد',
            'registered_at' => now()->subDay(),
            'due_at' => now()->subDay()->subHour(),
        ]);
        $today = $this->makeProforma([
            'number' => 'FILTER-TODAY',
            'customer_name' => 'مشتری امروز',
            'due_at' => now()->addMinutes(30),
        ]);
        $expired = $this->makeProforma([
            'number' => 'FILTER-PRICE',
            'customer_name' => 'مشتری قیمت',
            'registered_at' => now()->subDays(5)->subHours(5),
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs(User::factory()->agent()->create(['custom_role_id' => null]))
            ->get(route('proformas.index', ['q' => 'FILTER-LATE']))
            ->assertOk()
            ->assertSee('FILTER-LATE')
            ->assertDontSee('FILTER-TODAY');

        $this->get(route('proformas.index', ['status' => Proforma::STATUS_PENDING, 'urgency' => 'overdue']))
            ->assertOk()->assertSee('FILTER-LATE')->assertDontSee('FILTER-TODAY');
        $this->get(route('proformas.index', ['urgency' => 'today']))
            ->assertOk()->assertSee('FILTER-TODAY')->assertDontSee('FILTER-LATE');
        $this->get(route('proformas.index', ['urgency' => 'price_expired']))
            ->assertOk()->assertSee('FILTER-PRICE')->assertDontSee('FILTER-TODAY');
        $this->get(route('proformas.index', [
            'from' => now()->subDays(2)->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))->assertOk()->assertSee('FILTER-LATE')->assertDontSee('FILTER-PRICE');

        for ($i = 0; $i < 21; $i++) {
            $this->makeProforma([
                'number' => 'PAGE-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'customer_name' => 'صفحه‌بندی',
            ]);
        }
        $this->get(route('proformas.index', ['q' => 'صفحه‌بندی']))
            ->assertOk()
            ->assertSee('q=%D8%B5%D9%81%D8%AD%D9%87%E2%80%8C%D8%A8%D9%86%D8%AF%DB%8C', false);
    }

    public function test_manual_validation_and_xss_safe_customer_and_note_rendering(): void
    {
        $operator = $this->operator(['proformas.view', 'proformas.manual']);

        $this->actingAs($operator)->postJson(route('proformas.store'), [
            'fiscal_year' => 'bad',
            'number' => '',
            'customer_name' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('data.errors.fiscal_year.0', 'سال مالی باید عدد صحیح باشد.')
            ->assertJsonPath('data.errors.number.0', 'وارد کردن شمارهٔ پیش‌فاکتور الزامی است.')
            ->assertJsonPath('data.errors.customer_name.0', 'مشتری را از فهرست انتخاب کنید یا نام/موبایل را دستی وارد کنید.');

        $response = $this->actingAs($operator)->postJson(route('proformas.store'), [
            'fiscal_year' => 1405,
            'number' => 'XSS-TEST-1',
            'customer_name' => '<script>alert(1)</script>',
            'customer_mobile' => '09120000000',
            'total_before_discount' => 125000,
            'note' => '<img src=x onerror=alert(1)>',
        ])->assertCreated();

        $proforma = Proforma::findOrFail($response->json('data.id'));
        $modalHtml = $this->actingAs($operator)->getJson(route('proformas.modal', $proforma))
            ->assertOk()->json('data.html');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $modalHtml);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $modalHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $modalHtml);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $modalHtml);

        $this->assertSame('proforma_created', ActivityLog::query()->where('subject_id', $proforma->id)->firstOrFail()->action);
    }

    public function test_timeline_renders_only_changed_fields_in_persian_tehran_time_without_mutating_audit_data(): void
    {
        config(['proformas.display_unit' => 'toman']);
        $viewer = $this->operator(['proformas.view']);
        $proforma = $this->makeProforma([
            'number' => 'AUDIT-PRESENTATION',
            'total_before_discount' => 100000,
        ]);
        $before = [
            'due_at' => '2026-12-11T16:40:00.000000Z',
            'note' => 'یادداشت قبلی',
            'status' => Proforma::STATUS_PENDING,
            'total_before_discount' => 100000,
            'unchanged_private' => 'این مقدار نباید دیده شود',
        ];
        $after = [
            'due_at' => '2026-12-11T16:50:00.000000Z',
            'note' => '<script>alert(1)</script>',
            'status' => Proforma::STATUS_IN_WAREHOUSE,
            'total_before_discount' => 110000,
            'unchanged_private' => 'این مقدار نباید دیده شود',
        ];
        $event = ActivityLog::query()->create([
            'user_id' => $viewer->id,
            'action' => 'proforma_sent_to_warehouse',
            'subject_type' => 'proforma',
            'subject_id' => $proforma->id,
            'before_value' => $before,
            'after_value' => $after,
        ]);

        $modalHtml = $this->actingAs($viewer)->getJson(route('proformas.modal', $proforma))
            ->assertOk()->json('data.html');
        foreach ([
            'تحویل به انبار ثبت شد', 'مهلت ارسال', 'یادداشت', 'در انتظار', 'در انبار',
            '۲۰ آذر ۱۴۰۵ - ۲۰:۱۰', '۲۰ آذر ۱۴۰۵ - ۲۰:۲۰', '۱۱٬۰۰۰٫۰ تومان',
            '&lt;script&gt;alert(1)&lt;/script&gt;',
        ] as $text) {
            $this->assertStringContainsString($text, $modalHtml);
        }
        $this->assertStringNotContainsString('<script>alert(1)</script>', $modalHtml);
        $this->assertStringNotContainsString('این مقدار نباید دیده شود', $modalHtml);
        $this->assertStringNotContainsString('unchanged_private', $modalHtml);

        $this->assertSame($before, $event->fresh()->before_value);
        $this->assertSame($after, $event->fresh()->after_value);
    }

    public function test_red_model_color_highlights_overdue_rows_and_detail_card(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $proforma = $this->makeProforma([
            'number' => 'OVERDUE-RED',
            'registered_at' => now(),
            'due_at' => now()->subHour(),
        ]);

        $this->actingAs($viewer)->get(route('proformas.index'))
            ->assertOk()
            ->assertSee('border-s-4 border-red-500 bg-red-50/70 hover:bg-red-100/70', false);
        $this->get(route('proformas.dashboard'))
            ->assertOk()
            ->assertSee('border-s-4 border-red-500 bg-red-50/70 hover:bg-red-100/70', false);
        $modalHtml = $this->getJson(route('proformas.modal', $proforma))
            ->assertOk()->assertJsonPath('data.id', $proforma->id)->json('data.html');
        $this->assertStringContainsString('!border-red-400 !bg-red-50/70', $modalHtml);
    }

    public function test_neutral_proforma_rows_alternate_and_semantic_colors_remain_intact(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $this->makeProforma(['number' => 'ZEBRA-ONE']);
        $this->makeProforma(['number' => 'ZEBRA-TWO']);

        $this->actingAs($viewer)->get(route('proformas.index'))
            ->assertOk()
            ->assertSee('bg-white hover:bg-slate-50', false)
            ->assertSee('bg-slate-50 hover:bg-slate-100', false);

        $this->makeProforma([
            'number' => 'ZEBRA-RED',
            'registered_at' => now(),
            'due_at' => now()->subHour(),
        ]);
        $this->get(route('proformas.index'))->assertSee('bg-red-50/70 hover:bg-red-100/70', false);
    }

    public function test_site_and_sekan_rows_only_accept_schedule_updates_and_keep_accounting_fields_unchanged(): void
    {
        $operator = $this->operator(['proformas.view', 'proformas.schedule', 'proformas.manual']);
        $proforma = $this->makeProforma([
            'source' => Proforma::SOURCE_SITE,
            'number' => 'SITE-READONLY',
            'external_id' => 'site-external-55',
            'total_before_discount' => 900000,
        ]);
        $dueAt = now()->addDay()->format('Y-m-d\TH:i');

        $this->actingAs($operator)->patchJson(route('proformas.schedule', $proforma), [
            'due_at' => $dueAt,
            'note' => 'مهلت اصلاح‌شده',
            'number' => 'CHANGED',
            'fiscal_year' => 1404,
            'total_before_discount' => 1,
            'external_id' => 'changed',
            'source' => Proforma::SOURCE_MANUAL,
        ])->assertOk();

        $fresh = $proforma->fresh();
        $this->assertSame('SITE-READONLY', $fresh->number);
        $this->assertSame(1405, $fresh->fiscal_year);
        $this->assertSame(900000, $fresh->total_before_discount);
        $this->assertSame('site-external-55', $fresh->external_id);
        $this->assertSame(Proforma::SOURCE_SITE, $fresh->source);
        $this->assertSame('مهلت اصلاح‌شده', $fresh->note);
        $this->assertNotNull($fresh->due_at);
        $this->actingAs($operator)->get(route('proformas.edit', $proforma))->assertForbidden();
        $this->actingAs($operator)->patchJson(route('proformas.update', $proforma), [])->assertForbidden();
    }

    public function test_menu_catalog_navigation_and_palette_expose_shared_proforma_items(): void
    {
        $agent = User::factory()->agent()->create(['custom_role_id' => null]);
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $catalog = MenuCatalog::all();
        $this->assertSame('proformas.view', $catalog['proformas.dashboard']['permission']);
        $this->assertSame('shared', $catalog['proformas.list']['panel']);
        $this->assertSame('proformas.view', $catalog['proformas.activity']['permission']);

        $tree = MenuCatalog::defaultTree();
        $this->assertSame('پیش‌فاکتور و ارسال', $tree[1]['label']);
        $this->assertCount(3, $tree[1]['children']);

        foreach ([$agent, $admin] as $user) {
            $paletteUrls = collect(Navigation::paletteFor($user))->pluck('url')->all();
            $this->assertContains(route('proformas.dashboard'), $paletteUrls);
            $this->assertContains(route('proformas.index'), $paletteUrls);
            $this->assertContains(route('proformas.activity'), $paletteUrls);
            $labels = collect(Navigation::groupsFor($user))->pluck('label')->all();
            $this->assertContains('پیش‌فاکتور و ارسال', $labels);
        }
    }

    public function test_activity_feed_is_permission_protected_filtered_and_returns_summary_only(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $other = User::factory()->agent()->create(['custom_role_id' => null]);
        $record = $this->makeProforma(['number' => 'FEED-XSS']);
        ActivityLog::query()->create([
            'user_id' => $viewer->id,
            'action' => 'proforma_updated',
            'subject_type' => 'proforma',
            'subject_id' => $record->id,
            'before_value' => ['note' => 'secret before'],
            'after_value' => ['note' => '<script>alert(1)</script>'],
            'created_at' => now(),
        ]);
        ActivityLog::query()->create([
            'user_id' => $other->id,
            'action' => 'proforma_created',
            'subject_type' => 'proforma',
            'subject_id' => $record->id,
            'created_at' => now()->subDay(),
        ]);
        ActivityLog::query()->create([
            'user_id' => $other->id,
            'action' => 'customer_updated',
            'subject_type' => 'customer',
            'subject_id' => 999,
            'created_at' => now(),
        ]);

        $this->actingAs($viewer)->get(route('proformas.activity'))->assertOk()
            ->assertSee('رویدادهای پیش‌فاکتور');
        $this->getJson(route('proformas.activity', ['range' => '3']))
            ->assertOk()
            ->assertJsonPath('data.today_count', 1)
            ->assertJsonPath('data.items.0.number', 'FEED-XSS')
            ->assertJsonPath('data.items.0.action', 'proforma_updated')
            ->assertJsonPath('data.items.1.action', 'proforma_created')
            ->assertJsonMissingPath('data.items.0.before_value')
            ->assertJsonMissingPath('data.items.0.after_value');

        $this->getJson(route('proformas.activity', ['event' => 'proforma_created']))
            ->assertJsonPath('data.items.0.action', 'proforma_created');
        $this->getJson(route('proformas.activity', ['actor' => $viewer->id]))
            ->assertJsonCount(1, 'data.items');

        $unauthorized = $this->operator([]);
        $this->actingAs($unauthorized)->get(route('proformas.activity'))->assertForbidden();
    }

    public function test_activity_search_matches_invoice_customer_and_mobile_variants_with_combined_filters(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $record = $this->makeProforma([
            'number' => 'SEARCH-INV-4286',
            'customer_name' => 'نگین آزمایشی',
            'customer_mobile' => '09123456789',
        ]);
        ActivityLog::query()->create([
            'user_id' => $viewer->id,
            'action' => 'proforma_updated',
            'subject_type' => 'proforma',
            'subject_id' => $record->id,
            'created_at' => now(),
            'before_value' => ['note' => '<script>alert(1)</script>'],
            'after_value' => ['note' => 'تغییر کرد'],
        ]);

        foreach ([
            'INV-42',
            'نگین',
            '0912',
            '9123',
            '+989123456789',
            '۰۹۱۲',
            '٠٩١٢',
            '345',
        ] as $term) {
            $this->actingAs($viewer)->getJson(route('proformas.activity', ['q' => $term]))
                ->assertOk()->assertJsonCount(1, 'data.items')
                ->assertJsonPath('data.items.0.number', 'SEARCH-INV-4286')
                ->assertJsonPath('data.items.0.customer_name', 'نگین آزمایشی');
        }

        $this->getJson(route('proformas.activity', [
            'q' => 'SEARCH-INV',
            'event' => 'proforma_updated',
            'actor' => $viewer->id,
            'range' => 'today',
        ]))->assertOk()->assertJsonCount(1, 'data.items');
        $this->getJson(route('proformas.activity', [
            'q' => 'SEARCH-INV',
            'event' => 'proforma_created',
        ]))->assertOk()->assertJsonCount(0, 'data.items');

        $page = $this->get(route('proformas.activity', ['q' => 'نگین']))->assertOk();
        $page->assertSee('x-model="query"', false)
            ->assertSee('x-text="item.customer_name"', false)
            ->assertDontSee('x-html="item.customer_name"', false);
    }

    public function test_modal_endpoints_and_deep_link_surface_are_available_with_manual_permission(): void
    {
        $operator = $this->operator(['proformas.view', 'proformas.manual']);
        $proforma = $this->makeProforma(['number' => 'MODAL-LINK']);

        $this->actingAs($operator)->get(route('proformas.dashboard', ['open' => $proforma->id]))
            ->assertOk()
            ->assertSee('proformaModal')
            ->assertSee('x-data="sharedModal"', false)
            ->assertSee('data-modal-name="proforma-workflow"', false);
        $this->get(route('proformas.show', $proforma))
            ->assertRedirect(route('proformas.dashboard', ['open' => $proforma->id]));
        $this->getJson(route('proformas.create', ['modal' => 1]))
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('data.html', fn ($html) => str_contains($html, 'proformaForm'));
        $this->getJson(route('proformas.edit', ['proforma' => $proforma, 'modal' => 1]))
            ->assertOk()->assertJsonPath('data.html', fn ($html) => str_contains($html, 'MODAL-LINK'));
        $this->getJson(route('proformas.modal', $proforma))->assertOk()->assertJsonPath('data.number', 'MODAL-LINK');
    }

    public function test_delivery_preference_and_address_are_visible_in_list_and_proforma_detail_surfaces(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $proforma = $this->makeProforma([
            'number' => 'DELIVERY-UI',
            'delivery_preference' => 'shipping',
            'delivery_preference_at' => now(),
            'delivery_address' => 'تهران، خیابان نمونه، پلاک ۱۰',
        ]);

        $this->actingAs($viewer)->get(route('proformas.index'))
            ->assertOk()
            ->assertDontSee('وضعیت تحویل')
            ->assertDontSee('overflow-x-auto')
            ->assertDontSee('ارسال سفارش');

        $modalHtml = $this->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $this->assertStringContainsString('ارسال سفارش', $modalHtml);
        $this->assertStringContainsString('نشانی تحویل', $modalHtml);
        $this->assertStringContainsString('تهران، خیابان نمونه، پلاک ۱۰', $modalHtml);
        $this->assertStringContainsString('زمان انتخاب نوع تحویل', $modalHtml);

        $detailHtml = view('proformas.show', [
            'proforma' => $proforma,
            'timeline' => collect(),
            'auditChanges' => collect(),
            'auditPresenter' => app(\App\Support\ProformaAuditPresenter::class),
        ])->render();
        $this->assertStringContainsString('ارسال سفارش', $detailHtml);
        $this->assertStringContainsString('تهران، خیابان نمونه، پلاک ۱۰', $detailHtml);
    }

    public function test_delivery_link_is_never_rendered_in_the_modal(): void
    {
        config(['proformas.public_base_url' => 'http://127.0.0.1:8000']);
        $operator = $this->operator(['proformas.view', 'proformas.manual']);
        $proforma = $this->makeProforma(['number' => 'DELIVERY-LINK']);

        $modal = $this->actingAs($operator)->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $url = app(\App\Services\ProformaDeliveryTokenService::class)->urlForActive($proforma);

        $this->assertNotNull($url);
        $this->assertStringNotContainsString(basename($url), $modal);
        $this->assertStringNotContainsString('کپی لینک', $modal);
        $this->assertStringNotContainsString('بازکردن صفحهٔ مشتری', $modal);
        $this->assertStringNotContainsString('deliveryLink', $modal);
        $this->assertDatabaseCount('proforma_delivery_tokens', 1);
        $token = basename($url);
        $this->assertDatabaseHas('proforma_delivery_tokens', [
            'proforma_id' => $proforma->id,
            'token_hash' => hash('sha256', $token),
            'revoked_at' => null,
        ]);
    }

    public function test_unrecoverable_active_delivery_token_is_preserved_without_replacement(): void
    {
        $operator = $this->operator(['proformas.view', 'proformas.manual']);
        $sequence = ++self::$numberSequence;
        $proforma = Proforma::withoutEvents(fn () => Proforma::create([
            'fiscal_year' => 1405,
            'number' => 'DELIVERY-LINK-EXISTING-'.$sequence,
            'source' => Proforma::SOURCE_MANUAL,
            'registered_at' => now(),
        ]));
        $token = ProformaDeliveryToken::query()->create([
            'proforma_id' => $proforma->id,
            'token_hash' => hash('sha256', str_repeat('a', 64)),
            'expires_at' => now()->addDay(),
        ]);

        $result = app(\App\Services\ProformaDeliveryTokenService::class)->ensureIssued($proforma);
        $this->assertNull($result);

        $modal = $this->actingAs($operator)->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $this->assertStringNotContainsString(str_repeat('a', 64), $modal);
        $this->assertStringNotContainsString('deliveryLink', $modal);

        $this->assertSame(1, ProformaDeliveryToken::query()->count());
        $this->assertNull($token->fresh()->revoked_at);
    }

    public function test_modal_shows_sms_state_and_retry_only_for_failed_notifications(): void
    {
        $operator = $this->operator(['proformas.view', 'proformas.manual']);
        $proforma = $this->makeProforma(['number' => 'SMS-STATUS-UI']);
        $notification = $proforma->notifications()->where('type', 'proforma_registered')->firstOrFail();

        $notSentHtml = $this->actingAs($operator)->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $this->assertStringContainsString('ارسال نشده', $notSentHtml);
        $this->assertStringNotContainsString('ارسال مجدد پیامک', $notSentHtml);

        $notification->forceFill([
            'status' => ProformaNotification::STATUS_FAILED,
            'error_code' => 'provider_error',
            'error' => 'ارسال الگوی پیامک ناموفق بود (کد 2).',
            'sent_at' => null,
        ])->save();

        $failedHtml = $this->actingAs($operator)->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $this->assertStringContainsString('ارسال ناموفق', $failedHtml);
        $this->assertStringContainsString('ارسال مجدد پیامک', $failedHtml);
        $this->assertStringContainsString('کد 2', $failedHtml);

        \Illuminate\Support\Facades\Queue::fake();
        $this->postJson(route('proformas.sms.registered.retry', $proforma))->assertOk();
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendProformaNotificationJob::class, 1);

        $notification->forceFill([
            'status' => ProformaNotification::STATUS_SENT,
            'sent_at' => now(),
        ])->save();
        $sentHtml = $this->getJson(route('proformas.modal', $proforma))
            ->assertOk()
            ->json('data.html');
        $this->assertStringContainsString('ارسال موفق', $sentHtml);
        $this->assertStringContainsString('زمان ارسال:', $sentHtml);
        $this->assertStringNotContainsString('ارسال مجدد پیامک', $sentHtml);

        $this->postJson(route('proformas.sms.registered.retry', $proforma))
            ->assertStatus(409);
    }

    public function test_activity_groups_tehran_days_and_loads_more_with_a_cursor(): void
    {
        $viewer = $this->operator(['proformas.view']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-20 12:00:00', 'Asia/Tehran'));
        $proforma = $this->makeProforma();
        foreach ([
            now('Asia/Tehran')->copy()->setTime(8, 0)->utc(),
            now('Asia/Tehran')->copy()->subDay()->setTime(23, 55)->utc(),
            now('Asia/Tehran')->copy()->subDays(2)->setTime(12, 0)->utc(),
        ] as $createdAt) {
            ActivityLog::query()->create([
                'user_id' => $viewer->id,
                'action' => 'proforma_created',
                'subject_type' => 'proforma',
                'subject_id' => $proforma->id,
                'created_at' => $createdAt,
            ]);
        }

        $response = $this->actingAs($viewer)->getJson(route('proformas.activity', ['range' => '3']))->assertOk();
        $this->assertSame(['امروز', 'دیروز', 'پریروز'], collect($response->json('data.items'))->pluck('day_label')->all());

        for ($i = 0; $i < 31; $i++) {
            ActivityLog::query()->create([
                'user_id' => $viewer->id,
                'action' => 'proforma_created',
                'subject_type' => 'proforma',
                'subject_id' => $proforma->id,
                'created_at' => now()->copy()->addSeconds($i),
            ]);
        }
        $firstPage = $this->getJson(route('proformas.activity'))->assertOk()
            ->assertJsonCount(30, 'data.items')->assertJsonPath('data.has_more', true);
        $secondPage = $this->getJson(route('proformas.activity', ['before' => $firstPage->json('data.next')]))
            ->assertOk()->assertJsonCount(4, 'data.items');
        $this->assertNotSame($firstPage->json('data.items.0.id'), $secondPage->json('data.items.0.id'));
    }

    private function operator(array $permissions): User
    {
        $role = CustomRole::create([
            'name' => 'اپراتور پیش‌فاکتور '.(++self::$numberSequence),
            'slug' => 'proforma-operator-'.self::$numberSequence,
            'base_role' => 'agent',
            'permissions' => $permissions,
            'is_active' => true,
        ]);

        return User::factory()->agent()->create(['custom_role_id' => $role->id]);
    }

    private function makeProforma(array $overrides = []): Proforma
    {
        $sequence = ++self::$numberSequence;

        return Proforma::create(array_merge([
            'fiscal_year' => 1405,
            'number' => 'UI-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'source' => Proforma::SOURCE_MANUAL,
            'registered_at' => now(),
        ], $overrides));
    }
}
