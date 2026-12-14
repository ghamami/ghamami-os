<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        // The migrations seed built-in proforma templates; these tests exercise
        // CRUD in an otherwise empty template catalog.
        MessageTemplate::query()->delete();
        $this->admin = User::factory()->admin()->create();
    }

    private function data(array $extra = []): array
    {
        return array_merge(['title' => 'پیگیری', 'body' => 'سلام {name}', 'is_site_link' => false], $extra);
    }

    // ───────────── قالب‌ها ─────────────

    public function test_templates_page_renders_for_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.templates'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.templates'))->assertForbidden();
    }

    public function test_admin_creates_a_template(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data())->assertCreated();

        $template = MessageTemplate::firstOrFail();
        $this->assertSame('پیگیری', $template->title);
        $this->assertNull($template->purpose);
    }

    public function test_admin_can_save_pattern_body_id_and_ordered_arguments(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data([
            'provider_pattern_id' => 'body-123',
            'provider_pattern_args' => 'number,link',
        ]))->assertCreated();

        $template = MessageTemplate::query()->where('title', 'پیگیری')->firstOrFail();
        $this->assertSame('body-123', $template->provider_pattern_id);
        $this->assertSame('number,link', $template->provider_pattern_args);

        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data([
            'provider_pattern_args' => 'number,link;secret',
        ]))->assertStatus(422);
    }

    public function test_marking_a_template_as_site_link_moves_the_role(): void
    {
        $old = MessageTemplate::create(['title' => 'قدیمی', 'body' => 'x', 'purpose' => 'site_link']);

        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data(['is_site_link' => true]))->assertCreated();

        $this->assertNull($old->fresh()->purpose);
        $this->assertSame(1, MessageTemplate::where('purpose', 'site_link')->count());
        $this->assertSame('پیگیری', MessageTemplate::siteLink()->title);
    }

    public function test_updating_a_template_changes_its_text(): void
    {
        $template = MessageTemplate::create(['title' => 'الف', 'body' => 'قدیمی']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.templates.update', $template), $this->data(['title' => 'ب', 'body' => 'جدید']))
            ->assertOk();

        $this->assertSame('جدید', $template->fresh()->body);
    }

    public function test_the_only_site_link_template_cannot_be_unmarked(): void
    {
        $template = MessageTemplate::create(['title' => 'لینک', 'body' => 'x', 'purpose' => 'site_link']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.templates.update', $template), $this->data(['is_site_link' => false]))
            ->assertStatus(422);

        $this->assertSame('site_link', $template->fresh()->purpose);
    }

    public function test_template_validation_and_permissions(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data(['title' => '']))
            ->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['title']]]);

        $this->actingAs($this->admin)->postJson(route('admin.templates.store'), $this->data(['body' => str_repeat('ا', 601)]))
            ->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['body']]]);

        $this->actingAs(User::factory()->agent()->create())->postJson(route('admin.templates.store'), $this->data())->assertForbidden();
        $this->assertSame(0, MessageTemplate::count());
    }

    // ───────────── لاگ پیام‌ها ─────────────

    public function test_log_page_shows_stats_and_applies_filters(): void
    {
        $agent = User::factory()->agent()->create();
        $ali = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی']);
        $sara = Customer::factory()->create(['first_name' => 'سارا', 'last_name' => 'رضایی']);

        $sent = MessageLog::create(['customer_id' => $ali->id, 'user_id' => $agent->id, 'channel' => 'sms', 'body' => 'a', 'status' => 'sent']);
        $failed = MessageLog::create(['customer_id' => $sara->id, 'user_id' => null, 'channel' => 'rubika', 'body' => 'b', 'status' => 'failed', 'error' => 'x']);

        $response = $this->actingAs($this->admin)->get(route('admin.logs.messages'))->assertOk();
        $this->assertSame(2, $response->viewData('stats')['total']);
        $this->assertSame(1, $response->viewData('stats')['sent']);
        $this->assertSame(1, $response->viewData('stats')['failed']);

        $ids = fn (array $q) => $this->actingAs($this->admin)->get(route('admin.logs.messages', $q))->viewData('logs')->pluck('id')->all();

        $this->assertSame([$sent->id], $ids(['status' => 'sent']));
        $this->assertSame([$failed->id], $ids(['channel' => 'rubika']));
        $this->assertSame([$sent->id], $ids(['user' => $agent->id]));
        $this->assertSame([$failed->id], $ids(['q' => 'رضایی']));
    }

    public function test_log_page_is_admin_only(): void
    {
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.logs.messages'))->assertForbidden();
    }

    public function test_log_page_rejects_unknown_filter_values(): void
    {
        $this->actingAs($this->admin)->getJson(route('admin.logs.messages', ['channel' => 'fax']))->assertStatus(422);
    }
}
