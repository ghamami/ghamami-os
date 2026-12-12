<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CustomRole;
use App\Models\User;
use App\Services\LockoutGuard;
use App\Services\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = CustomRole::query()
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $users = User::query()
            ->with('customRole:id,name')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role', 'custom_role_id', 'is_active']);

        $permissionsGrouped = [];
        foreach (PermissionRegistry::all() as $key => $meta) {
            $group = $meta['group'] ?? 'سایر';
            if (! isset($permissionsGrouped[$group])) {
                $permissionsGrouped[$group] = [
                    'label' => $group,
                    'permissions' => [],
                ];
            }
            $permissionsGrouped[$group]['permissions'][] = [
                'key' => $key,
                'label' => $meta['label'] ?? $key,
            ];
        }

        return view('admin.roles.index', [
            'roles' => $roles,
            'users' => $users,
            'permissions' => $permissionsGrouped,
            'storeUrl' => route('admin.roles.store'),
            'updateUrlTemplate' => route('admin.roles.update', '__ID__'),
            'assignUserUrl' => route('admin.roles.assign_user'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validPerms = array_keys(PermissionRegistry::all());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:custom_roles,name'],
            'base_role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_AGENT])],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPerms)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'role';
        $slug = $baseSlug;
        $counter = 1;
        while (CustomRole::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $role = CustomRole::create([
            'name' => trim($data['name']),
            'slug' => $slug,
            'base_role' => $data['base_role'],
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return ApiResponse::ok(['id' => $role->id], 'رول جدید با موفقیت ایجاد شد.', 201);
    }

    public function update(Request $request, CustomRole $role, LockoutGuard $lockout): JsonResponse
    {
        $validPerms = array_keys(PermissionRegistry::all());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('custom_roles', 'name')->ignore($role->id)],
            'base_role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_AGENT])],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPerms)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $attributes = [
            'name' => trim($data['name']),
            'base_role' => $data['base_role'],
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
            'is_active' => $request->boolean('is_active', true),
        ];

        $lockout->protect(
            function () use ($role, $attributes): void {
                CustomRole::query()->findOrFail($role->id)->update($attributes);
            },
            roleChanges: [$role->id => $attributes],
            preserveAdminUserId: (int) $request->user()->id,
        );

        return ApiResponse::ok(['id' => $role->id], 'رول و دسترسی‌ها بروزرسانی شد.');
    }

    public function assignUser(Request $request, LockoutGuard $lockout): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'custom_role_id' => ['nullable', 'integer', 'exists:custom_roles,id'],
        ]);

        $userId = (int) $data['user_id'];
        $roleId = ! empty($data['custom_role_id']) ? (int) $data['custom_role_id'] : null;

        $targetRole = $roleId === null ? null : CustomRole::query()->findOrFail($roleId);
        $updateData = ['custom_role_id' => $roleId];
        $userChanges = [$userId => ['custom_role_id' => $roleId]];

        if ($targetRole !== null) {
            $updateData['role'] = $targetRole->base_role;
            $userChanges[$userId]['role'] = $targetRole->base_role;
        }

        $lockout->protect(
            function () use ($userId, $updateData): void {
                User::query()->findOrFail($userId)->update($updateData);
            },
            userChanges: $userChanges,
            preserveAdminUserId: (int) $request->user()->id,
        );

        return ApiResponse::ok(['id' => $userId], 'رول کاربر به‌روزرسانی شد.');
    }
}
