<?php

use App\Models\Role;
use App\Models\User;
use App\Support\SessionRevocation;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('inertia requests from an unauthenticated user receive 401', function () {
    $response = $this
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->get(route('dashboard'));

    $response->assertUnauthorized();
});

test('browser requests from an unauthenticated user are redirected to login', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('forbidden responses do not log out authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->assertAuthenticatedAs($user);
});

test('inertia requests with an invalid csrf token receive 419', function () {
    $user = User::factory()->create();

    Route::post('/__test/csrf', function () {
        throw new HttpException(419, 'CSRF token mismatch.');
    })->middleware('web');

    $this->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->post('/__test/csrf', ['_token' => 'invalid-token'])
        ->assertStatus(419);

    $this->assertAuthenticatedAs($user);
});

test('expired login requests store a safe return path and flash the expiration message', function () {
    $this->get(route('login', ['expired' => 1, 'redirect' => '/admin/dashboard']))
        ->assertInertia(fn ($page) => $page
            ->component('auth/Login')
            ->where('status', 'Sua sessão expirou. Faça login novamente.')
            ->where('canResetPassword', true),
        );

    expect(session('url.intended'))->toBe(url('/admin/dashboard'));
});

test('external return paths are not stored', function () {
    $this->get(route('login', ['expired' => 1, 'redirect' => 'https://evil.example']))
        ->assertOk();

    expect(session('url.intended'))->toBeNull();
});

test('valid sessions persist across protected requests', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);

    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('authenticated dashboard responses cannot be restored from browser cache', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('max-age=0');
});

test('administration is inaccessible after logout', function () {
    $admin = Role::query()->where('slug', 'admin')->firstOrFail();
    $user = User::factory()->create();
    $user->assignRole($admin);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('deactivated users are logged out on their next request', function () {
    $user = User::factory()->create();
    $user->deactivate();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('session revocation removes all sessions except an explicitly preserved session', function () {
    $user = User::factory()->create();

    DB::table('sessions')->insert([
        [
            'id' => 'session-keep',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'session-revoke',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ],
    ]);

    SessionRevocation::forUser($user->id, 'session-keep');

    expect(DB::table('sessions')->where('id', 'session-keep')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'session-revoke')->exists())->toBeFalse();
});

test('losing the admin role revokes the user sessions', function () {
    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $firstAdmin = User::factory()->create();
    $secondAdmin = User::factory()->create();
    $firstAdmin->assignRole($adminRole);
    $secondAdmin->assignRole($adminRole);

    DB::table('sessions')->insert([
        'id' => 'admin-session',
        'user_id' => $firstAdmin->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $firstAdmin->removeRole($adminRole);

    expect(DB::table('sessions')->where('id', 'admin-session')->exists())->toBeFalse();
});
