<?php

namespace App\Services;

use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LockoutGuard
{
    private const REQUIRED_PERMISSIONS = ['roles.manage', 'users.manage'];

    /**
     * Run a sensitive role/user mutation only if it preserves a full active admin.
     *
     * @param array<int, array<string, mixed>> $userChanges Projected user attributes keyed by user ID.
     * @param array<int, array<string, mixed>> $roleChanges Projected role attributes keyed by role ID.
     */
    public function protect(
        callable $mutation,
        array $userChanges = [],
        array $roleChanges = [],
        ?int $preserveAdminUserId = null,
        ?int $preventSelfDowngradeUserId = null,
    ): mixed {
        return DB::transaction(function () use (
            $mutation,
            $userChanges,
            $roleChanges,
            $preserveAdminUserId,
            $preventSelfDowngradeUserId,
        ) {
            // All lockout-sensitive writers take these locks in the same order.
            $roles = CustomRole::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $users = User::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $currentFullAdminIds = $users
                ->filter(fn (User $user): bool => $this->isFullAdmin($user, $roles))
                ->modelKeys();

            if ($preventSelfDowngradeUserId !== null) {
                $self = $users->firstWhere('id', $preventSelfDowngradeUserId);
                $selfChanges = $userChanges[$preventSelfDowngradeUserId] ?? [];

                if (
                    $self
                    && (
                        (array_key_exists('role', $selfChanges) && $selfChanges['role'] !== $self->role)
                        || (array_key_exists('is_active', $selfChanges) && ! (bool) $selfChanges['is_active'])
                    )
                ) {
                    throw ValidationException::withMessages([
                        'lockout' => 'مدیر نمی‌تواند خودش را غیرفعال یا به کارشناس تبدیل کند.',
                    ]);
                }
            }

            $remainingFullAdmins = $users->filter(
                fn (User $user): bool => $this->isFullAdmin($user, $roles, $userChanges, $roleChanges)
            );

            if ($remainingFullAdmins->isEmpty()) {
                throw ValidationException::withMessages([
                    'lockout' => 'این تغییر مجاز نیست؛ باید دست‌کم یک مدیر کاملِ فعال با دسترسی مدیریت نقش‌ها و کاربران باقی بماند.',
                ]);
            }

            if (
                $preserveAdminUserId !== null
                && in_array($preserveAdminUserId, $currentFullAdminIds, true)
                && ! $remainingFullAdmins->contains('id', $preserveAdminUserId)
            ) {
                throw ValidationException::withMessages([
                    'lockout' => 'نمی‌توانید دسترسی مدیر کامل حساب خودتان را کاهش دهید.',
                ]);
            }

            return $mutation();
        });
    }

    /**
     * @param Collection<int, CustomRole> $roles
     * @param array<int, array<string, mixed>> $userChanges
     * @param array<int, array<string, mixed>> $roleChanges
     */
    private function isFullAdmin(
        User $user,
        Collection $roles,
        array $userChanges = [],
        array $roleChanges = [],
    ): bool {
        $changes = $userChanges[$user->id] ?? [];
        $active = (bool) ($changes['is_active'] ?? $user->is_active);

        if (! $active) {
            return false;
        }

        $customRoleId = array_key_exists('custom_role_id', $changes)
            ? $changes['custom_role_id']
            : $user->custom_role_id;

        if ($customRoleId === null) {
            $legacyRole = $changes['role'] ?? $user->role;

            return $legacyRole === User::ROLE_ADMIN;
        }

        $customRole = $roles->get((int) $customRoleId);

        if (! $customRole) {
            return false;
        }

        $roleAttributes = $roleChanges[$customRole->id] ?? [];
        $roleIsActive = (bool) ($roleAttributes['is_active'] ?? $customRole->is_active);

        if (! $roleIsActive) {
            return false;
        }

        $permissions = $roleAttributes['permissions'] ?? $customRole->permissions ?? [];

        if (in_array('*', $permissions, true)) {
            return true;
        }

        foreach (self::REQUIRED_PERMISSIONS as $permission) {
            if (! in_array($permission, $permissions, true)) {
                return false;
            }
        }

        return true;
    }
}
