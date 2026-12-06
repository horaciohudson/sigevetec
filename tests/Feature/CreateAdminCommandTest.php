<?php

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('create admin command rejects missing environment values without creating a user', function () {
    config()->set('admin.name', null);
    config()->set('admin.email', null);
    config()->set('admin.password', null);

    $this->artisan('app:create-admin')
        ->assertExitCode(1)
        ->expectsOutput('ADMIN_NAME, ADMIN_EMAIL and ADMIN_PASSWORD must be valid.');

    expect(User::query()->count())->toBe(0);
});

test('create admin command creates a verified administrator with a hashed password and audit logs', function () {
    config()->set([
        'admin.name' => 'Initial Administrator',
        'admin.email' => 'admin@example.com',
        'admin.password' => 'Strong-password-123!',
    ]);

    $this->artisan('app:create-admin')
        ->assertExitCode(0)
        ->expectsOutput('Administrator created successfully.');

    $user = User::query()->where('email', 'admin@example.com')->firstOrFail();

    expect($user->name)->toBe('Initial Administrator')
        ->and($user->hasRole('admin'))->toBeTrue()
        ->and($user->hasRole('user'))->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('Strong-password-123!', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('Strong-password-123!');

    expect(AuditLog::query()->where('event', 'admin_created')->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'role_assigned')->count())->toBe(1);
});

test('create admin command is idempotent and does not replace an existing password', function () {
    config()->set([
        'admin.name' => 'Initial Administrator',
        'admin.email' => 'admin@example.com',
        'admin.password' => 'Strong-password-123!',
    ]);

    $this->artisan('app:create-admin')->assertExitCode(0);
    $user = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $passwordHash = $user->password;

    config()->set('admin.password', 'Different-password-456!');

    $this->artisan('app:create-admin')
        ->assertExitCode(0)
        ->expectsOutputToContain('already exists');

    expect(User::query()->where('email', 'admin@example.com')->count())->toBe(1)
        ->and($user->fresh()->password)->toBe($passwordHash)
        ->and(AuditLog::query()->where('event', 'admin_created')->count())->toBe(1);
});

test('create admin command refuses to promote an existing non-admin user', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    config()->set([
        'admin.name' => 'Administrator',
        'admin.email' => 'existing@example.com',
        'admin.password' => 'Strong-password-123!',
    ]);

    $this->artisan('app:create-admin')
        ->assertExitCode(1)
        ->expectsOutput('A user with ADMIN_EMAIL already exists without the admin role.');

    expect(User::query()->where('email', 'existing@example.com')->firstOrFail()->hasRole('admin'))->toBeFalse();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
