<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CustomRole;
use App\Models\MenuLayout;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MenuLayoutValidator;
use App\Support\MenuCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuLayoutController extends Controller
{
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
            'layout' => MenuLayout::query()->where('scope_key', $scopeKey)->value('tree'),
            'catalog' => $targets,
            'icons' => MenuCatalog::icons(),
            'roles' => CustomRole::query()->orderBy('name')->get(['id', 'name', 'base_role', 'is_active']),
            'system_roles' => [
                ['id' => 'legacy-agent', 'name' => 'کارشناس (نقش پایه)', 'base_role' => User::ROLE_AGENT],
                ['id' => 'legacy-admin', 'name' => 'مدیر (نقش پایه)', 'base_role' => User::ROLE_ADMIN],
            ],
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'username', 'role', 'custom_role_id', 'is_active']),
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
            'scope_id' => ['nullable'],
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

        if (
            $type === 'role'
            && in_array($selectionId, ['legacy-agent', 'legacy-admin'], true)
        ) {
            $role = $selectionId === 'legacy-admin' ? User::ROLE_ADMIN : User::ROLE_AGENT;
            $target = new User(['role' => $role, 'custom_role_id' => null, 'is_active' => true]);

            return ['role', null, 'role:'.$role, $target, $selectionId];
        }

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

    /** @param array<string, mixed> $target */
    private function unavailableReason(array $target, User $user): string
    {
        if (! empty($target['roles']) && ! in_array($user->role, $target['roles'], true)) {
            return 'این مقصد برای نقش پایهٔ انتخاب‌شده در دسترس نیست.';
        }

        return 'نقش هدف مجوز لازم برای این مقصد را ندارد.';
    }
}
