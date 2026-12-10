<?php

namespace Tests\Feature;

use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Status $default;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->default = Status::create(['name' => 'جدید', 'color' => '#6366f1', 'sort_order' => 1, 'is_default' => true]);
    }

    private function data(array $extra = []): array
    {
        return array_merge([
            'name' => 'قیمت خواست',
            'color' => '#0EA5E9',
            'sort_order' => null,
            'is_final' => false,
            'counts_as_success' => true,
            'is_default' => false,
        ], $extra);
    }

    public function test_page_renders_for_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.statuses'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.statuses'))->assertForbidden();
    }

    public function test_admin_creates_a_status_at_the_end_of_the_list(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.statuses.store'), $this->data())->assertCreated();

        $status = Status::where('name', 'قیمت خواست')->firstOrFail();
        $this->assertSame('#0ea5e9', $status->color, 'رنگ با حروف کوچک ذخیره می‌شود');
        $this->assertSame(2, $status->sort_order);
        $this->assertTrue($status->counts_as_success);
        $this->assertTrue($this->default->fresh()->is_default, 'پیش‌فرض قبلی دست‌نخورده می‌ماند');
    }

    public function test_new_default_replaces_the_old_one(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.statuses.store'), $this->data(['is_default' => true]))->assertCreated();

        $this->assertFalse($this->default->fresh()->is_default);
        $this->assertSame(1, Status::where('is_default', true)->count());
        $this->assertSame(Status::where('name', 'قیمت خواست')->value('id'), Status::defaultId());
    }

    public function test_update_changes_fields(): void
    {
        $status = Status::create(['name' => 'پاسخ نداد', 'color' => '#9ca3af', 'sort_order' => 2]);

        $this->actingAs($this->admin)
            ->putJson(route('admin.statuses.update', $status), $this->data(['name' => 'جواب نداد', 'sort_order' => 7, 'is_final' => true]))
            ->assertOk();

        $status->refresh();
        $this->assertSame('جواب نداد', $status->name);
        $this->assertSame(7, $status->sort_order);
        $this->assertTrue($status->is_final);
    }

    public function test_making_another_status_default_moves_the_flag(): void
    {
        $other = Status::create(['name' => 'پیگیری', 'color' => '#0ea5e9', 'sort_order' => 2]);

        $this->actingAs($this->admin)
            ->putJson(route('admin.statuses.update', $other), $this->data(['name' => 'پیگیری', 'is_default' => true]))
            ->assertOk();

        $this->assertTrue($other->fresh()->is_default);
        $this->assertFalse($this->default->fresh()->is_default);
    }

    public function test_the_only_default_cannot_be_unchecked(): void
    {
        $this->actingAs($this->admin)
            ->putJson(route('admin.statuses.update', $this->default), $this->data(['name' => 'جدید', 'is_default' => false]))
            ->assertStatus(422);

        $this->assertTrue($this->default->fresh()->is_default);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.statuses.store'), $this->data(['name' => 'جدید']))
            ->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['name']]]);

        $this->actingAs($this->admin)->postJson(route('admin.statuses.store'), $this->data(['color' => 'red']))
            ->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['color']]]);

        $this->actingAs($this->admin)->postJson(route('admin.statuses.store'), $this->data(['name' => '']))
            ->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['name']]]);
    }

    public function test_renaming_to_the_same_name_is_allowed(): void
    {
        $this->actingAs($this->admin)
            ->putJson(route('admin.statuses.update', $this->default), $this->data(['name' => 'جدید', 'is_default' => true]))
            ->assertOk();
    }

    public function test_agent_cannot_change_statuses(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->postJson(route('admin.statuses.store'), $this->data())
            ->assertForbidden();

        $this->assertSame(1, Status::count());
    }
}
