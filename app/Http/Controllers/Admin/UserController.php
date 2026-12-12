<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\LockoutGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with(['customRole:id,name'])
            ->withCount('customers')
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $customRoles = \App\Models\CustomRole::query()
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return view('admin.users.index', [
            'users' => $users,
            'customRoles' => $customRoles,
            'assignCustomRoleUrl' => route('admin.roles.assign_user'),
        ]);
    }

    public function store(UserStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => $data['role'],
            'monthly_target' => $data['role'] === User::ROLE_AGENT ? (int) ($data['monthly_target'] ?? 0) : 0,
            'is_active' => true,
        ]);

        return ApiResponse::ok(['id' => $user->id], __('work.users.created'), 201);
    }

    public function update(UserUpdateRequest $request, User $user, LockoutGuard $lockout): JsonResponse
    {
        $data = $request->validated();
        $me = $request->user();
        $isActive = (bool) $data['is_active'];

        $attributes = [
            'name' => $data['name'],
            'role' => $data['role'],
            'monthly_target' => $data['role'] === User::ROLE_AGENT ? (int) ($data['monthly_target'] ?? 0) : 0,
            'is_active' => $isActive,
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        $lockout->protect(
            function () use ($user, $attributes): void {
                User::query()->findOrFail($user->id)->update($attributes);
            },
            userChanges: [$user->id => ['role' => $data['role'], 'is_active' => $isActive]],
            preserveAdminUserId: (int) $me->id,
            preventSelfDowngradeUserId: $user->is($me) ? (int) $me->id : null,
        );

        return ApiResponse::ok(['id' => $user->id], __('work.users.updated'));
    }
}
