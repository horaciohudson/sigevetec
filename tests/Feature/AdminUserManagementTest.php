<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function adminManagementUser(string $role = 'admin'): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $user->assignRole(Role::query()->where('slug', $role)->firstOrFail());

    return $user->fresh();
}

test('only administrators can access user management', function (): void {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));

    $editor = adminManagementUser('editor');
    $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();

    $user = adminManagementUser('user');
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();

    $admin = adminManagementUser();
    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Users/Index'));
});

test('administrators can create users with a role, hashed password and audit log', function (): void {
    $admin = adminManagementUser();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Novo usuário',
            'email' => 'novo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'editor',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'novo@example.com')->firstOrFail();

    expect($user->hasRole('editor'))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(AuditLog::query()->where('event', 'user_created')->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('user creation rejects duplicate emails and unknown roles', function (): void {
    $admin = adminManagementUser();
    $existing = User::factory()->create(['email' => 'existing@example.com']);

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Duplicado',
            'email' => $existing->email,
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Papel inválido',
            'email' => 'invalid-role@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'unknown',
        ])
        ->assertSessionHasErrors('role');
});

test('administrators can update identity role and active state', function (): void {
    $admin = adminManagementUser();
    $user = adminManagementUser('user');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Usuário atualizado',
            'email' => 'updated@example.com',
            'role' => 'editor',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = $user->fresh();

    expect($user->name)->toBe('Usuário atualizado')
        ->and($user->email)->toBe('updated@example.com')
        ->and($user->hasRole('editor'))->toBeTrue()
        ->and($user->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('event', 'user_deactivated')->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('updating a multi-role user leaves only the selected role and revokes admin sessions', function (): void {
    $admin = adminManagementUser();
    $user = adminManagementUser('admin');
    $user->assignRole(Role::query()->where('slug', 'editor')->firstOrFail());

    DB::table('sessions')->insert([
        'id' => 'multi-role-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'user',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = $user->fresh();

    expect($user->roles)->toHaveCount(1)
        ->and($user->hasRole('user'))->toBeTrue()
        ->and($user->hasPermission('admin.access'))->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'multi-role-session')->exists())->toBeFalse()
        ->and(AuditLog::query()->whereIn('event', ['role_removed', 'user_updated'])->where('auditable_id', $user->id)->count())->toBeGreaterThanOrEqual(2);
});

test('password changes hash the password and revoke other sessions', function (): void {
    $admin = adminManagementUser();
    $user = adminManagementUser('user');

    DB::table('sessions')->insert([
        'id' => 'session-to-revoke',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.password.update', $user), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('admin.users.edit', $user));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'session-to-revoke')->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'user_password_updated')->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('the last active administrator cannot be deactivated through management', function (): void {
    $admin = adminManagementUser();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => false,
        ])
        ->assertSessionHasErrors('is_active');

    expect($admin->fresh()->is_active)->toBeTrue();
});

test('administrators cannot deactivate or delete their own accounts', function (): void {
    $admin = adminManagementUser();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => false,
        ])
        ->assertSessionHasErrors('is_active');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertSessionHasErrors('user');

    expect($admin->fresh()->exists)->toBeTrue()
        ->and($admin->fresh()->is_active)->toBeTrue();
});

test('administrators can delete a common user and revoke all of their sessions', function (): void {
    $admin = adminManagementUser();
    $user = adminManagementUser('user');

    DB::table('sessions')->insert([
        'id' => 'deleted-user-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->whereKey($user)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'deleted-user-session')->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'user_deleted')->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('the last active administrator cannot be deleted through management', function (): void {
    $admin = adminManagementUser();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertSessionHasErrors('user');

    expect($admin->fresh()->exists)->toBeTrue()
        ->and($admin->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('the last active administrator cannot lose the admin role through management', function (): void {
    $admin = adminManagementUser();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('role');

    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});
