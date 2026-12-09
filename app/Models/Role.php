<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

#[Fillable(['name', 'slug', 'description'])]
class Role extends Model
{
    /**
     * Get the users assigned to this role.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Get the permissions assigned to this role.
     *
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * Synchronize permissions and record the change.
     *
     * @param  array<int, int>|Collection<int, Permission>  $permissions
     */
    public function syncPermissions(array|Collection $permissions, ?User $actor = null): void
    {
        $permissionIds = collect($permissions)
            ->map(fn (int|Permission $permission): int => $permission instanceof Permission
                ? $permission->getKey()
                : $permission,
            )
            ->values()
            ->all();
        $oldPermissionIds = $this->permissions()->pluck('permissions.id')->sort()->values()->all();

        $this->permissions()->sync($permissionIds);

        $newPermissionIds = collect($permissionIds)->sort()->values()->all();

        $auditActor = $actor ?? auth()->user();

        if ($oldPermissionIds !== $newPermissionIds && $auditActor !== null) {
            AuditLog::record('role_permissions_updated', $auditActor, $this, [
                'permission_ids' => $oldPermissionIds,
            ], [
                'permission_ids' => $newPermissionIds,
            ]);
        }
    }
}
