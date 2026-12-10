<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSION = 'leaderboard.view';

    public function up(): void
    {
        DB::table('custom_roles')
            ->where('base_role', 'agent')
            ->orderBy('id')
            ->get(['id', 'permissions'])
            ->each(function (object $role): void {
                $permissions = json_decode($role->permissions ?? '[]', true);
                $permissions = is_array($permissions) ? $permissions : [];

                if (! in_array(self::PERMISSION, $permissions, true)) {
                    $permissions[] = self::PERMISSION;
                }

                DB::table('custom_roles')
                    ->where('id', $role->id)
                    ->update(['permissions' => json_encode(array_values($permissions), JSON_UNESCAPED_UNICODE)]);
            });
    }

    public function down(): void
    {
        DB::table('custom_roles')
            ->where('base_role', 'agent')
            ->orderBy('id')
            ->get(['id', 'permissions'])
            ->each(function (object $role): void {
                $permissions = json_decode($role->permissions ?? '[]', true);
                $permissions = is_array($permissions) ? $permissions : [];
                $permissions = array_values(array_filter(
                    $permissions,
                    fn ($permission) => $permission !== self::PERMISSION,
                ));

                DB::table('custom_roles')
                    ->where('id', $role->id)
                    ->update(['permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE)]);
            });
    }
};
