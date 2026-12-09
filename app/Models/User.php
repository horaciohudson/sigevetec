<?php

namespace App\Models;

use App\Services\DynamicMailService;
use App\Support\SessionRevocation;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the roles assigned to this user.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Determine whether the user has the given role.
     */
    public function hasRole(string $role): bool
    {
        return $this->roles()->where('slug', $role)->exists();
    }

    /**
     * Determine whether the user has the given permission through any role.
     */
    public function hasPermission(string $permission): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $permission))
            ->exists();
    }

    /**
     * Send the native Laravel verification notification using dynamic SMTP.
     */
    public function sendEmailVerificationNotification(): void
    {
        app(DynamicMailService::class)->sendVerificationNotification($this);
    }

    /**
     * Assign a role to the user without duplicating the pivot record.
     */
    public function assignRole(Role $role): void
    {
        if ($this->roles()->whereKey($role->getKey())->exists()) {
            return;
        }

        $this->roles()->attach($role->getKey());

        AuditLog::record('role_assigned', auth()->user(), $this, null, [
            'role' => $role->slug,
        ]);
    }

    /**
     * Remove a role from the user without removing the last active admin.
     */
    public function removeRole(Role $role): void
    {
        DB::transaction(function () use ($role): void {
            $activeAdministrators = $this->lockActiveAdministrators();

            if ($role->slug === 'admin' && $this->is_active && $activeAdministrators->count() === 1) {
                throw new LogicException('The last active administrator cannot lose the admin role.');
            }

            if (! $this->roles()->whereKey($role->getKey())->exists()) {
                return;
            }

            $this->roles()->detach($role->getKey());

            if ($role->slug === 'admin') {
                SessionRevocation::forUser($this->getKey());
            }

            AuditLog::record('role_removed', auth()->user(), $this, [
                'role' => $role->slug,
            ]);
        });
    }

    /**
     * Deactivate the user without deactivating the last active administrator.
     */
    public function deactivate(): void
    {
        DB::transaction(function (): void {
            $activeAdministrators = $this->lockActiveAdministrators();

            if (! $this->is_active) {
                return;
            }

            if ($this->isAdmin() && $activeAdministrators->count() === 1) {
                throw new LogicException('The last active administrator cannot be deactivated.');
            }

            $this->forceFill(['is_active' => false])->save();
            SessionRevocation::forUser($this->getKey());

            AuditLog::record('user_deactivated', auth()->user(), $this, [
                'is_active' => true,
            ], [
                'is_active' => false,
            ]);
        });
    }

    /**
     * Update a managed account atomically, including its single role and status.
     *
     * @param  array{name: string, email: string}  $attributes
     */
    public function updateManagement(array $attributes, Role $role, bool $isActive, ?User $actor = null): void
    {
        DB::transaction(function () use ($attributes, $role, $isActive, $actor): void {
            $activeAdministrators = $this->lockActiveAdministrators();
            $this->load('roles');

            $oldRoles = $this->roles->keyBy('id');
            $oldValues = [
                'name' => $this->name,
                'email' => $this->email,
                'role' => $oldRoles->first()?->slug,
                'is_active' => $this->is_active,
            ];
            $wasActive = $this->is_active;
            $wasAdmin = $oldRoles->contains(fn (Role $currentRole): bool => $currentRole->slug === 'admin');
            $willBeAdmin = $role->slug === 'admin';

            if ($this->is_active && $wasAdmin && ! $willBeAdmin && $activeAdministrators->count() === 1) {
                throw new LogicException('The last active administrator cannot lose the admin role.');
            }

            if ($wasActive && $wasAdmin && ! $isActive && $activeAdministrators->count() === 1) {
                throw new LogicException('The last active administrator cannot be deactivated.');
            }

            $this->update($attributes);
            $this->roles()->sync([$role->getKey()]);
            $this->forceFill(['is_active' => $isActive])->save();

            foreach ($oldRoles as $oldRole) {
                if ($oldRole->getKey() !== $role->getKey()) {
                    AuditLog::record('role_removed', $actor ?? auth()->user(), $this, [
                        'role' => $oldRole->slug,
                    ]);
                }
            }

            if (! $oldRoles->has($role->getKey())) {
                AuditLog::record('role_assigned', $actor ?? auth()->user(), $this, null, [
                    'role' => $role->slug,
                ]);
            }

            if ($wasAdmin && ! $willBeAdmin) {
                SessionRevocation::forUser($this->getKey());
            }

            if ($wasActive !== $isActive) {
                AuditLog::record(
                    $isActive ? 'user_activated' : 'user_deactivated',
                    $actor ?? auth()->user(),
                    $this,
                    ['is_active' => ! $isActive],
                    ['is_active' => $isActive],
                );
            }

            if ($this->is_active === false && $wasAdmin) {
                SessionRevocation::forUser($this->getKey());
            }

            AuditLog::record('user_updated', $actor ?? auth()->user(), $this, $oldValues, [
                'name' => $this->name,
                'email' => $this->email,
                'role' => $role->slug,
                'is_active' => $isActive,
            ]);
        });
    }

    /**
     * Delete the user atomically while preserving the last active administrator.
     */
    public function deleteSafely(?User $actor = null): void
    {
        DB::transaction(function () use ($actor): void {
            $activeAdministrators = $this->lockActiveAdministrators();

            if ($this->isAdmin() && $this->is_active && $activeAdministrators->count() === 1) {
                throw new LogicException('The last active administrator cannot be deleted.');
            }

            SessionRevocation::forUser($this->getKey());
            AuditLog::record('user_deleted', $actor ?? auth()->user(), $this, [
                'name' => $this->name,
                'email' => $this->email,
                'is_active' => $this->is_active,
            ]);
            $this->delete();
        });
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Determine whether this user is the last active administrator.
     */
    public function isLastActiveAdministrator(): bool
    {
        if (! $this->isAdmin() || ! $this->is_active) {
            return false;
        }

        return static::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', 'admin'))
            ->count() === 1;
    }

    /**
     * Lock all active administrators in a stable order for critical mutations.
     */
    /**
     * @return EloquentCollection<int, User>
     */
    private function lockActiveAdministrators(): EloquentCollection
    {
        Role::query()
            ->where('slug', 'admin')
            ->lockForUpdate()
            ->firstOrFail();

        return self::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', 'admin'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
