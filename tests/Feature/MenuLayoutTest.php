<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CustomRole;
use App\Models\MenuLayout;
use App\Models\User;
use App\Services\MenuLayoutResolver;
use App\Services\MenuLayoutValidator;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MenuLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_layout_resolution_uses_user_then_role_then_global_then_current_default(): void
    {
        $role = $this->role('menu-priority-role', ['customers.view_own', 'pool.claim']);
        $user = User::factory()->agent()->create(['custom_role_id' => $role->id]);
        $roleLayout = [$this->link('agent.customers')];
        $globalLayout = [$this->link('agent.pool')];

        $this->layout('role', $role->id, $roleLayout);
        $this->layout('global', null, $globalLayout);
        $this->layout('user', $user->id, [$this->link('agent.pool')]);

        $resolved = app(MenuLayoutResolver::class)->resolve($user);
        $this->assertSame([route('agent.pool')], $this->links($resolved));

        MenuLayout::query()->where('scope_key', 'user:'.$user->id)->delete();
        $resolved = app(MenuLayoutResolver::class)->resolve($user);
        $this->assertSame([route('agent.customers')], $this->links($resolved));

        MenuLayout::query()->where('scope_key', 'role:'.$role->id)->delete();
        $resolved = app(MenuLayoutResolver::class)->resolve($user);
        $this->assertSame([route('agent.pool')], $this->links($resolved));

        MenuLayout::query()->where('scope_key', 'global')->delete();
        $resolved = app(MenuLayoutResolver::class)->resolve($user);
        $this->assertContains(
            route('agent.customers'),
            $this->links($resolved),
            'No saved layout should retain the current permission-filtered default.',
        );

        $baseAgent = User::factory()->agent()->create(['custom_role_id' => null]);
        MenuLayout::query()->create([
            'scope_type' => 'role',
            'scope_id' => null,
            'scope_key' => 'role:agent',
            'tree' => [$this->link('agent.pool')],
        ]);
        $this->assertContains(route('agent.customers'), $this->links(app(MenuLayoutResolver::class)->resolve($baseAgent)));
        $this->assertContains(route('agent.pool'), $this->links(app(MenuLayoutResolver::class)->resolve($baseAgent)));
    }

    public function test_permission_filter_removes_unavailable_links_and_empty_accordions_and_falls_back_to_default(): void
    {
        $user = User::factory()->agent()->create();
        $tree = [
            $this->group('locked', 'مدیریت مدیر', [
                $this->link('admin.users'),
            ]),
            $this->group('mixed', 'دسترسی‌ها', [
                $this->link('agent.customers'),
                $this->link('admin.roles'),
            ]),
        ];
        $this->layout('user', $user->id, $tree);

        $resolved = app(MenuLayoutResolver::class)->resolve($user);

        $this->assertCount(1, $resolved);
        $this->assertSame('دسترسی‌ها', $resolved[0]['label']);
        $this->assertSame([route('agent.customers')], $this->links($resolved));

        $this->layout('user', $user->id, [
            $this->group('all-locked', 'بدون دسترسی', [$this->link('admin.users')]),
        ]);
        $resolved = app(MenuLayoutResolver::class)->resolve($user);

        $this->assertContains(route('agent.customers'), $this->links($resolved));
        $this->assertContains(route('agent.pool'), $this->links($resolved));
    }

    public function test_layouts_with_catalog_keys_removed_in_a_later_release_fail_closed_to_default(): void
    {
        $user = User::factory()->agent()->create();
        $this->layout('user', $user->id, [
            ['type' => 'link', 'catalog_key' => 'module.proformas', 'hidden' => false],
        ]);

        $resolved = app(MenuLayoutResolver::class)->resolve($user);

        $this->assertContains(route('agent.customers'), $this->links($resolved));
    }

    public function test_validator_rejects_excessive_depth_node_count_unknown_catalog_keys_and_duplicate_links(): void
    {
        $validator = app(MenuLayoutValidator::class);
        $cases = [
            'depth' => [
                $this->group('one', 'یک', [
                    $this->group('two', 'دو', [
                        $this->group('three', 'سه', [$this->link('agent.customers')]),
                    ]),
                ]),
            ],
            'unknown catalog key' => [
                ['type' => 'link', 'catalog_key' => 'future.not.registered', 'hidden' => false],
            ],
            'duplicate link' => [
                $this->link('agent.customers'),
                $this->link('agent.customers'),
            ],
        ];
        $manyNodes = [];
        for ($i = 0; $i < 101; $i++) {
            $manyNodes[] = $this->group('g'.$i, 'گروه '.$i, []);
        }
        $cases['node count'] = $manyNodes;

        foreach ($cases as $case => $tree) {
            try {
                $validator->validate($tree);
                $this->fail('Validator should reject: '.$case);
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_only_menu_managers_can_read_or_edit_layouts_and_guests_receive_forbidden(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $agent = User::factory()->agent()->create();
        $explicitAgentRole = $this->role('agent-with-menu-manage', ['menus.manage']);
        $explicitAgent = User::factory()->agent()->create(['custom_role_id' => $explicitAgentRole->id]);

        $this->actingAs($admin)->getJson(route('admin.menus'))->assertOk();
        $this->actingAs($agent)->get(route('admin.menus'))->assertForbidden();
        $this->actingAs($explicitAgent)->get(route('admin.menus'))->assertForbidden();
        $this->assertFalse($explicitAgent->hasPermission('menus.manage'));
        $this->actingAs($agent)->putJson(route('admin.menus.update'), [
            'scope_type' => 'global',
            'tree' => [],
        ])->assertForbidden();

        auth()->logout();
        $this->get(route('admin.menus'))->assertForbidden();
        $this->putJson(route('admin.menus.update'), [
            'scope_type' => 'global',
            'tree' => [],
        ])->assertForbidden();
    }

    public function test_layout_changes_and_resets_are_audited_with_before_and_after_values(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $firstTree = [$this->link('admin.users')];
        $secondTree = [$this->link('admin.roles')];

        $this->actingAs($admin)->putJson(route('admin.menus.update'), [
            'scope_type' => 'global',
            'tree' => $firstTree,
        ])->assertOk();

        $this->actingAs($admin)->withServerVariables(['REMOTE_ADDR' => '203.0.113.45'])
            ->putJson(route('admin.menus.update'), [
                'scope_type' => 'global',
                'tree' => $secondTree,
            ])->assertOk();

        $updated = ActivityLog::query()->where('action', 'menu_layout_updated')->latest('id')->firstOrFail();
        $this->assertSame($admin->id, $updated->user_id);
        $this->assertSame('menu_layout', $updated->subject_type);
        $this->assertNotNull($updated->subject_id);
        $this->assertNotNull($updated->created_at);
        $this->assertNotNull($updated->ip_address);
        $this->assertSame($firstTree, $updated->before_value['tree']);
        $this->assertSame($secondTree, $updated->after_value['tree']);

        $this->actingAs($admin)->deleteJson(route('admin.menus.destroy'), [
            'scope_type' => 'global',
        ])->assertOk();

        $reset = ActivityLog::query()->where('action', 'menu_layout_reset')->firstOrFail();
        $this->assertSame($secondTree, $reset->before_value['tree']);
        $this->assertNull($reset->after_value);
        $this->assertDatabaseMissing('menu_layouts', ['scope_key' => 'global']);
    }

    public function test_personalized_menu_labels_are_html_escaped_and_routes_stay_permission_protected(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $agent = User::factory()->agent()->create();
        $maliciousLabel = '<script>alert(1)</script>';

        $this->actingAs($admin)->putJson(route('admin.menus.update'), [
            'scope_type' => 'user',
            'scope_id' => $admin->id,
            'tree' => [$this->group('safe-name', $maliciousLabel, [$this->link('admin.users')])],
        ])->assertOk();

        $response = $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $response->assertSee(e($maliciousLabel), false);
        $response->assertDontSee($maliciousLabel, false);

        $this->actingAs($admin)->putJson(route('admin.menus.update'), [
            'scope_type' => 'user',
            'scope_id' => $agent->id,
            'tree' => [$this->link('admin.users')],
        ])->assertOk();

        $agentPage = $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk();
        $agentPage->assertDontSee(route('admin.users'), false);
        $this->actingAs($agent)->get(route('admin.users'))->assertForbidden();
    }

    public function test_default_agent_sidebar_renders_sized_icons_labels_and_active_state(): void
    {
        $agent = User::factory()->agent()->create();

        $response = $this->actingAs($agent)->get(route('agent.customers'))->assertOk();

        $response->assertSee('h-5 w-5 shrink-0 text-indigo-600', false);
        $response->assertSee('h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200', false);
        $response->assertSee('داشبورد', false);
        $response->assertSee('مدیریت مشتری (کارشناس)', false);
        $response->assertSee('مشتریان من', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('x-data="{ open: true }"', false);
        $response->assertSee('x-on:click="open = !open"', false);
    }

    public function test_default_admin_sidebar_renders_sized_icons_labels_and_active_state(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);

        $response = $this->actingAs($admin)->get(route('admin.users'))->assertOk();

        $response->assertSee('h-5 w-5 shrink-0 text-indigo-600', false);
        $response->assertSee('h-3.5 w-3.5 shrink-0 text-gray-400 transition-transform duration-200', false);
        $response->assertSee('مدیریت مشتری (مدیر)', false);
        $response->assertSee('مدیریت', false);
        $response->assertSee('کاربران', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('x-data="{ open: true }"', false);
        $response->assertSee('x-on:click="open = !open"', false);
        $response->assertSee('منوی سایدبار', false);
    }

    public function test_builder_loads_editable_default_tree_and_preserves_catalog_and_palette_separation(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);

        $this->actingAs($admin)->get(route('admin.menus.builder'))
            ->assertOk()
            ->assertSee('سازندهٔ منوی سایدبار')
            ->assertSee('پیش‌نمایش زنده');
        $this->actingAs($admin)->get(route('admin.roles'))
            ->assertOk()
            ->assertSee(route('admin.menus.builder'), false)
            ->assertSee('منوی سایدبار', false);
        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('چیدمان منو', false)
            ->assertSee('scope_type=user&amp;scope_id='.$admin->id, false);

        $response = $this->actingAs($admin)->getJson(route('admin.menus'));
        $response->assertOk()
            ->assertJsonPath('data.has_saved_layout', false)
            ->assertJsonPath('data.scope.key', 'global');
        $this->assertCount(26, $response->json('data.catalog'));
        $response->assertJsonPath('data.catalog.20.key', 'admin.menus.builder');

        $tree = $response->json('data.layout');
        $this->assertNotEmpty($tree);
        $preview = $this->actingAs($admin)->postJson(route('admin.menus.preview'), [
            'scope_type' => 'global',
            'tree' => $tree,
        ])->assertOk();
        $html = $preview->json('data.html');
        $this->assertStringContainsString('مدیریت مشتری (مدیر)', $html);
        $this->assertStringContainsString('منوی سایدبار', $html);
        $this->assertStringContainsString('h-4 w-4', $html);
        $this->assertNotContains(route('admin.menus.builder'), array_column(
            Navigation::paletteFor($admin),
            'url',
        ));
    }

    public function test_legacy_roles_cannot_be_selected_as_role_scopes_and_user_layouts_still_work(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $agent = User::factory()->agent()->create(['custom_role_id' => null]);

        $this->actingAs($admin)->getJson(route('admin.menus', [
            'scope_type' => 'role',
            'scope_id' => 'legacy-agent',
        ]))->assertUnprocessable();

        MenuLayout::query()->create([
            'scope_type' => 'role',
            'scope_id' => null,
            'scope_key' => 'role:agent',
            'tree' => [$this->link('agent.pool')],
        ]);
        $this->assertContains(route('agent.customers'), $this->links(app(MenuLayoutResolver::class)->resolve($agent)));

        $this->layout('user', $agent->id, [$this->link('agent.pool')]);
        $this->assertSame(
            [route('agent.pool')],
            $this->links(app(MenuLayoutResolver::class)->resolve($agent)),
        );
    }

    /** @param array<int, array<string, mixed>> $children */
    private function group(string $key, string $label, array $children): array
    {
        return [
            'type' => 'accordion',
            'key' => $key,
            'label' => $label,
            'icon' => 'users',
            'hidden' => false,
            'children' => $children,
        ];
    }

    private function link(string $catalogKey): array
    {
        return ['type' => 'link', 'catalog_key' => $catalogKey, 'hidden' => false];
    }

    private function layout(string $scopeType, ?int $scopeId, array $tree): MenuLayout
    {
        $scopeKey = match ($scopeType) {
            'global' => 'global',
            default => $scopeType.':'.$scopeId,
        };

        return MenuLayout::query()->updateOrCreate(
            ['scope_key' => $scopeKey],
            [
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'tree' => $tree,
            ],
        );
    }

    private function role(string $slug, array $permissions): CustomRole
    {
        return CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => User::ROLE_AGENT,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }

    /** @param array<int, array<string, mixed>> $nodes @return array<int, string> */
    private function links(array $nodes): array
    {
        $links = [];
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'item') {
                $links[] = $node['url'];
            } else {
                $links = [...$links, ...$this->links($node['children'] ?? [])];
            }
        }

        return $links;
    }
}
