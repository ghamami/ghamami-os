<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CustomRole;
use App\Models\MenuLayout;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MenuLayoutResolver;
use App\Services\MenuLayoutValidator;
use App\Support\MenuCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuLayoutController extends Controller
{
    public function builder(Request $request)
    {
        [$scopeType, $scopeId, , , $selectionId] = $this->scope($request);

        return view('admin.menus.builder', [
            'initialScopeType' => $scopeType,
            'initialScopeId' => $selectionId ?? $scopeId,
            'indexUrl' => route('admin.menus'),
            'updateUrl' => route('admin.menus.update'),
            'destroyUrl' => route('admin.menus.destroy'),
            'previewUrl' => route('admin.menus.preview'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        [$scopeType, $scopeId, $scopeKey, $scopeTarget, $selectionId] = $this->scope($request);

        $targets = collect(MenuCatalog::all())
            ->map(fn (array $target, string $key): array => [
                'key' => $key,
                'label' => __($target['label']),
                ...$target,
                'available' => $scopeTarget === null
                    ? true
                    : MenuCatalog::isAvailableTo($target, $scopeTarget),
                'reason' => $scopeTarget !== null && ! MenuCatalog::isAvailableTo($target, $scopeTarget)
                    ? $this->unavailableReason($target, $scopeTarget)
                    : null,
            ])
            ->values()
            ->all();

        return ApiResponse::ok([
            'scope' => ['type' => $scopeType, 'id' => $selectionId, 'key' => $scopeKey],
            'layout' => $this->effectiveTree($scopeType, $scopeKey, $scopeTarget),
            'has_saved_layout' => MenuLayout::query()->where('scope_key', $scopeKey)->exists(),
            'catalog' => $targets,
            'icons' => MenuCatalog::icons(),
            'roles' => CustomRole::query()->orderBy('name')->get(['id', 'name', 'base_role', 'is_active']),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'username', 'role', 'custom_role_id', 'is_active']),
        ]);
    }

    public function preview(
        Request $request,
        MenuLayoutValidator $validator,
        MenuLayoutResolver $resolver,
    ): JsonResponse {
        [$scopeType, $scopeId, , $scopeTarget] = $this->scope($request);
        $tree = $validator->validate($request->input('tree'));
        $previewUser = $scopeTarget ?? $request->user();
        $nodes = $resolver->resolveTree($tree, $previewUser);

        return ApiResponse::ok([
            'html' => view('partials.menu-preview', ['nodes' => $nodes])->render(),
        ]);
    }

    public function update(Request $request, MenuLayoutValidator $validator, AuditLogger $audit): JsonResponse
    {
        [$scopeType, $scopeId, $scopeKey] = $this->scope($request);
        $tree = $validator->validate($request->input('tree'));

        $layout = DB::transaction(function () use ($scopeType, $scopeId, $scopeKey, $tree, $request, $audit): MenuLayout {
            $layout = MenuLayout::query()->where('scope_key', $scopeKey)->lockForUpdate()->first();
            $before = $layout?->tree;
            $values = [
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'scope_key' => $scopeKey,
                'tree' => $tree,
                'updated_by' => $request->user()->id,
            ];

            if ($layout) {
                $layout->update($values);
            } else {
                $layout = MenuLayout::query()->create($values);
            }

            $audit->record(
                'menu_layout_updated',
                'menu_layout',
                (int) $layout->id,
                ['scope_type' => $scopeType, 'scope_id' => $scopeId, 'scope_key' => $scopeKey, 'tree' => $before],
                ['scope_type' => $scopeType, 'scope_id' => $scopeId, 'scope_key' => $scopeKey, 'tree' => $tree],
                $request,
            );

            return $layout;
        });

        return ApiResponse::ok(['id' => $layout->id], 'چیدمان منو ذخیره شد.');
    }

    public function destroy(Request $request, AuditLogger $audit): JsonResponse
    {
        [$scopeType, $scopeId, $scopeKey] = $this->scope($request);

        DB::transaction(function () use ($scopeType, $scopeId, $scopeKey, $request, $audit): void {
            $layout = MenuLayout::query()->where('scope_key', $scopeKey)->lockForUpdate()->first();
            if (! $layout) {
                return;
            }

            $before = $layout->tree;
            $layoutId = (int) $layout->id;
            $layout->delete();

            $audit->record(
                'menu_layout_reset',
                'menu_layout',
                $layoutId,
                ['scope_type' => $scopeType, 'scope_id' => $scopeId, 'scope_key' => $scopeKey, 'tree' => $before],
                null,
                $request,
            );
        });

        return ApiResponse::ok(null, 'چیدمان منو به ارث‌بری پیش‌فرض بازگشت.');
    }

    /**
     * @return array{0: string, 1: ?int, 2: string, 3: ?User, 4: int|string|null}
     */
    private function scope(Request $request): array
    {
        if (! $request->has('scope_type')) {
            $request->merge(['scope_type' => 'global']);
        }

        $data = $request->validate([
            'scope_type' => ['required', 'in:global,role,user'],
            'scope_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $type = $data['scope_type'];
        $providedId = $data['scope_id'] ?? null;

        if ($type === 'global') {
            if ($providedId !== null) {
                throw ValidationException::withMessages([
                    'scope_id' => 'برای چیدمان سراسری شناسه نباید فرستاده شود.',
                ]);
            }

            return ['global', null, 'global', null, null];
        }

        $selectionId = $providedId;

        if (! is_string($selectionId) && ! is_int($selectionId)) {
            throw ValidationException::withMessages([
                'scope_id' => 'برای این محدوده شناسه لازم است.',
            ]);
        }
        if (! ctype_digit((string) $selectionId) || (int) $selectionId < 1) {
            throw ValidationException::withMessages([
                'scope_id' => 'شناسهٔ محدوده معتبر نیست.',
            ]);
        }
        $id = (int) $selectionId;

        if ($type === 'role') {
            $role = CustomRole::query()->find($id);
            if (! $role) {
                throw ValidationException::withMessages(['scope_id' => 'نقش انتخاب‌شده پیدا نشد.']);
            }

            $target = new User([
                'role' => $role->base_role,
                'custom_role_id' => $role->id,
                'is_active' => true,
            ]);
            $target->setRelation('customRole', $role);

            return ['role', $id, 'role:'.$id, $target, $id];
        }

        $target = User::query()->with('customRole')->find($id);
        if (! $target) {
            throw ValidationException::withMessages(['scope_id' => 'کاربر انتخاب‌شده پیدا نشد.']);
        }

        return ['user', $id, 'user:'.$id, $target, $id];
    }

    /** @return array<int, array<string, mixed>> */
    private function effectiveTree(string $scopeType, string $scopeKey, ?User $target): array
    {
        $layoutKeys = [$scopeKey];
        if ($scopeType === 'user' && $target?->custom_role_id !== null) {
            $layoutKeys[] = 'role:'.$target->custom_role_id;
        }
        if ($scopeType !== 'global') {
            $layoutKeys[] = 'global';
        }

        foreach (array_unique($layoutKeys) as $key) {
            $tree = MenuLayout::query()->where('scope_key', $key)->first()?->tree;
            if (is_array($tree)) {
                return $tree;
            }
        }

        return $this->filterTree(MenuCatalog::defaultTree(), $target);
    }

    /**
     * The unsaved starter tree mirrors the currently visible default menu for this scope.
     *
     * @param array<int, mixed> $nodes
     * @return array<int, array<string, mixed>>
     */
    private function filterTree(array $nodes, ?User $target): array
    {
        $filtered = [];
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'link') {
                $catalogTarget = MenuCatalog::find((string) ($node['catalog_key'] ?? ''));
                if ($catalogTarget && ($target === null || MenuCatalog::isAvailableTo($catalogTarget, $target))) {
                    $filtered[] = $node;
                }
                continue;
            }

            if (($node['type'] ?? null) !== 'accordion') {
                continue;
            }

            $children = $this->filterTree($node['children'] ?? [], $target);
            if ($children !== []) {
                $node['children'] = $children;
                $filtered[] = $node;
            }
        }

        return $filtered;
    }

    /** @param array<string, mixed> $target */
    private function unavailableReason(array $target, User $user): string
    {
        if (! empty($target['roles']) && ! in_array($user->role, $target['roles'], true)) {
            return 'این مقصد برای نقش پایهٔ انتخاب‌شده در دسترس نیست.';
        }

        return 'نقش هدف مجوز لازم برای این مقصد را ندارد.';
    }
}
