<?php

namespace App\Models;

use App\Services\PermissionRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Memoized permission checks for this model instance, invalidated by role state.
     *
     * @var array<string, array{signature: string, result: bool}>
     */
    private array $permissionMemo = [];

    public const ROLE_ADMIN = 'admin';

    public const ROLE_AGENT = 'agent';

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'custom_role_id',
        'monthly_target',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'monthly_target' => 'integer',
            'custom_role_id' => 'integer',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'assigned_to');
    }

    public function customRole(): BelongsTo
    {
        return $this->belongsTo(CustomRole::class, 'custom_role_id');
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(Followup::class);
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    public function hasPermission(string $permission): bool
    {
        if ($permission === 'menus.manage' && ! $this->isAdmin()) {
            return false;
        }

        $roleModel = null;

        if ($this->custom_role_id !== null) {
            if (
                $this->relationLoaded('customRole')
                && (int) $this->customRole?->getKey() !== (int) $this->custom_role_id
            ) {
                $this->unsetRelation('customRole');
            }

            $this->loadMissing('customRole');
            $roleModel = $this->customRole;
        }

        $signature = hash('sha256', serialize([
            (bool) $this->is_active,
            $this->role,
            $this->custom_role_id,
            $roleModel?->getKey(),
            $roleModel?->is_active,
            $roleModel?->permissions,
        ]));

        if (($this->permissionMemo[$permission]['signature'] ?? null) === $signature) {
            return $this->permissionMemo[$permission]['result'];
        }

        $result = false;

        if ($this->is_active) {
            if ($this->custom_role_id !== null) {
                $result = $roleModel?->hasPermission($permission) ?? false;
            } elseif ($this->isAdmin()) {
                $result = true;
            } else {
                $result = in_array($permission, PermissionRegistry::defaultAgentPermissions(), true);
            }
        }

        $this->permissionMemo[$permission] = [
            'signature' => $signature,
            'result' => $result,
        ];

        return $result;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    public function scopeAgents(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_AGENT);
    }
}
