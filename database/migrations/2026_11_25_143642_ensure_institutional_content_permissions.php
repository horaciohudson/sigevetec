<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            'institutional_content.view' => ['name' => 'View institutional content', 'description' => 'View the institutional content administration.'],
            'institutional_content.create' => ['name' => 'Create institutional content', 'description' => 'Create institutional values and timeline items.'],
            'institutional_content.update' => ['name' => 'Update institutional content', 'description' => 'Update institutional sections, values and timeline items.'],
            'institutional_content.delete' => ['name' => 'Delete institutional content', 'description' => 'Delete institutional values and timeline items.'],
        ];

        $permissionIds = collect($permissions)->mapWithKeys(fn (array $attributes, string $slug): array => [
            $slug => Permission::query()->updateOrCreate(['slug' => $slug], $attributes)->getKey(),
        ]);

        foreach (['admin', 'editor'] as $roleSlug) {
            $role = Role::query()->where('slug', $roleSlug)->first();

            if ($role === null) {
                continue;
            }

            $role->permissions()->syncWithoutDetaching($permissionIds->values()->all());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionIds = Permission::query()
            ->whereIn('slug', [
                'institutional_content.view',
                'institutional_content.create',
                'institutional_content.update',
                'institutional_content.delete',
            ])
            ->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
            Permission::query()->whereKey($permissionIds)->delete();
        }
    }
};
