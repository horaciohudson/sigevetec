<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'site_settings.view' => ['name' => 'View site settings', 'description' => 'View institutional site settings.'],
            'site_settings.update' => ['name' => 'Update site settings', 'description' => 'Update institutional site settings and social links.'],
        ];

        foreach ($permissions as $slug => $attributes) {
            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');

            if ($permissionId === null) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $attributes['name'],
                    'slug' => $slug,
                    'description' => $attributes['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');

            if ($adminRoleId !== null) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $adminRoleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('slug', ['site_settings.view', 'site_settings.update'])
            ->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
