<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'admin.access' => ['name' => 'Access administration', 'description' => 'Access the administrative panel.'],
            'content.access' => ['name' => 'Access content management', 'description' => 'Access the limited content management area.'],
            'dashboard.view' => ['name' => 'View dashboard', 'description' => 'View the authenticated user dashboard.'],
            'projects.view' => ['name' => 'View projects', 'description' => 'View projects in the administrative panel.'],
            'projects.create' => ['name' => 'Create projects', 'description' => 'Create projects.'],
            'projects.update' => ['name' => 'Update projects', 'description' => 'Update projects.'],
            'projects.delete' => ['name' => 'Delete projects', 'description' => 'Delete projects.'],
            'services.view' => ['name' => 'View services', 'description' => 'View services in the administrative panel.'],
            'services.create' => ['name' => 'Create services', 'description' => 'Create services.'],
            'services.update' => ['name' => 'Update services', 'description' => 'Update services.'],
            'services.delete' => ['name' => 'Delete services', 'description' => 'Delete services.'],
            'messages.view' => ['name' => 'View messages', 'description' => 'View contact messages.'],
            'messages.update' => ['name' => 'Update messages', 'description' => 'Update contact message status.'],
            'messages.delete' => ['name' => 'Delete messages', 'description' => 'Delete contact messages.'],
            'users.view' => ['name' => 'View users', 'description' => 'View system users.'],
            'users.create' => ['name' => 'Create users', 'description' => 'Create system users.'],
            'users.update' => ['name' => 'Update users', 'description' => 'Update system users.'],
            'users.delete' => ['name' => 'Delete users', 'description' => 'Delete system users.'],
            'roles.manage' => ['name' => 'Manage roles', 'description' => 'Create and assign roles.'],
            'permissions.manage' => ['name' => 'Manage permissions', 'description' => 'Create and assign permissions.'],
            'settings.mail.manage' => ['name' => 'Manage mail settings', 'description' => 'Configure and test SMTP settings.'],
            'site_settings.view' => ['name' => 'View site settings', 'description' => 'View institutional site settings.'],
            'site_settings.update' => ['name' => 'Update site settings', 'description' => 'Update institutional site settings and social links.'],
            'institutional_content.view' => ['name' => 'View institutional content', 'description' => 'View the institutional content administration.'],
            'institutional_content.create' => ['name' => 'Create institutional content', 'description' => 'Create institutional values and timeline items.'],
            'institutional_content.update' => ['name' => 'Update institutional content', 'description' => 'Update institutional sections, values and timeline items.'],
            'institutional_content.delete' => ['name' => 'Delete institutional content', 'description' => 'Delete institutional values and timeline items.'],
            'portfolio.view' => ['name' => 'View portfolio', 'description' => 'View portfolio items in the administrative panel.'],
            'portfolio.create' => ['name' => 'Create portfolio items', 'description' => 'Create products and modules.'],
            'portfolio.update' => ['name' => 'Update portfolio items', 'description' => 'Update products and modules.'],
            'portfolio.delete' => ['name' => 'Delete portfolio items', 'description' => 'Delete products and modules.'],
            'portfolio.publish' => ['name' => 'Publish portfolio items', 'description' => 'Publish and unpublish portfolio items.'],
            'portfolio.manage_images' => ['name' => 'Manage portfolio images', 'description' => 'Upload and manage portfolio images.'],
        ];

        $permissionModels = collect($permissions)
            ->mapWithKeys(fn (array $attributes, string $slug): array => [
                $slug => Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $attributes['name'], 'description' => $attributes['description']],
                ),
            ]);

        $rolePermissions = [
            'admin' => array_keys($permissions),
            'editor' => [
                'content.access',
                'dashboard.view',
                'projects.view',
                'projects.create',
                'projects.update',
                'projects.delete',
                'services.view',
                'services.create',
                'services.update',
                'services.delete',
                'messages.view',
                'messages.update',
                'messages.delete',
                'portfolio.view',
                'portfolio.create',
                'portfolio.update',
                'portfolio.delete',
                'portfolio.publish',
                'portfolio.manage_images',
                'institutional_content.view',
                'institutional_content.create',
                'institutional_content.update',
                'institutional_content.delete',
            ],
            'user' => ['dashboard.view'],
        ];

        $roleAttributes = [
            'admin' => ['name' => 'Administrator', 'description' => 'Full access to the administrative panel.'],
            'editor' => ['name' => 'Editor', 'description' => 'Manage administrative content without user access management.'],
            'user' => ['name' => 'User', 'description' => 'Standard authenticated user access.'],
        ];

        foreach ($rolePermissions as $slug => $slugs) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                $roleAttributes[$slug],
            );

            $role->syncPermissions(
                collect($slugs)->map(fn (string $permissionSlug): int => $permissionModels[$permissionSlug]->getKey())->all(),
            );
        }
    }
}
