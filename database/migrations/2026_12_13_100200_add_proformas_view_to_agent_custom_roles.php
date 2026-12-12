<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('custom_roles')->where('base_role', 'agent')->orderBy('id')->each(function ($role) {
            $permissions = json_decode($role->permissions ?? '[]', true);
            $permissions = is_array($permissions) ? $permissions : [];

            if (! in_array('proformas.view', $permissions, true)) {
                $permissions[] = 'proformas.view';
                DB::table('custom_roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values($permissions), JSON_UNESCAPED_UNICODE),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('custom_roles')->where('base_role', 'agent')->orderBy('id')->each(function ($role) {
            $permissions = json_decode($role->permissions ?? '[]', true);
            if (! is_array($permissions) || ! in_array('proformas.view', $permissions, true)) {
                return;
            }

            $permissions = array_values(array_filter(
                $permissions,
                fn ($permission) => $permission !== 'proformas.view',
            ));

            DB::table('custom_roles')->where('id', $role->id)->update([
                'permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            ]);
        });
    }
};
