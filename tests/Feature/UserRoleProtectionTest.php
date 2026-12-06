<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the last active administrator cannot lose the admin role', function () {
    $user = User::factory()->create();
    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $user->assignRole($adminRole);

    expect(fn () => $user->removeRole($adminRole))
        ->toThrow(LogicException::class, 'last active administrator');

    expect($user->fresh()->hasRole('admin'))->toBeTrue();
});

test('the last active administrator cannot be deactivated', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::query()->where('slug', 'admin')->firstOrFail());

    expect(fn () => $user->deactivate())
        ->toThrow(LogicException::class, 'last active administrator');

    expect($user->fresh()->is_active)->toBeTrue();
});

test('an administrator can be removed or deactivated when another active administrator exists', function () {
    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $firstAdmin = User::factory()->create();
    $secondAdmin = User::factory()->create();
    $thirdAdmin = User::factory()->create();
    $firstAdmin->assignRole($adminRole);
    $secondAdmin->assignRole($adminRole);
    $thirdAdmin->assignRole($adminRole);

    $firstAdmin->removeRole($adminRole);
    $secondAdmin->deactivate();

    expect($firstAdmin->fresh()->hasRole('admin'))->toBeFalse()
        ->and($secondAdmin->fresh()->is_active)->toBeFalse()
        ->and($thirdAdmin->fresh()->is_active)->toBeTrue();
});

test('role assignment and permission changes create audit records', function () {
    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $user = User::factory()->create();
    $user->assignRole($adminRole);

    $permissionIds = $adminRole->permissions()->pluck('permissions.id')->take(1)->all();
    $adminRole->syncPermissions($permissionIds, $user);

    expect(AuditLog::query()->where('event', 'role_assigned')->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'role_permissions_updated')->count())->toBe(1);
});

test('audit payloads never store sensitive fields', function () {
    $user = User::factory()->create();

    AuditLog::record('sensitive_test', $user, $user, [
        'password' => 'secret',
        'nested' => [
            'token' => 'token-secret',
            'safe' => 'value',
        ],
    ], [
        'two_factor_secret' => '2fa-secret',
        'recovery_codes' => ['code'],
        'safe' => 'value',
    ]);

    $log = AuditLog::query()->where('event', 'sensitive_test')->firstOrFail();

    expect($log->old_values)->not->toHaveKey('password')
        ->and($log->old_values['nested'])->not->toHaveKey('token')
        ->and($log->old_values['nested']['safe'])->toBe('value')
        ->and($log->new_values)->not->toHaveKey('two_factor_secret')
        ->and($log->new_values)->not->toHaveKey('recovery_codes')
        ->and($log->new_values['safe'])->toBe('value');
});
