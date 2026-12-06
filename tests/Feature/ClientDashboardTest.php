<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function clientUser(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    return $user->fresh();
}

function dashboardAdmin(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code'])),
        'two_factor_confirmed_at' => now(),
    ]);
    $user->assignRole(Role::query()->where('slug', 'admin')->firstOrFail());

    return $user->fresh();
}

test('common users see the client dashboard without placeholders', function () {
    $this->actingAs(clientUser())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('administrators are redirected from the common dashboard to administration', function () {
    $this->actingAs(dashboardAdmin())
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('common users cannot access the administrative dashboard', function () {
    $this->actingAs(clientUser())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('common users cannot access administrative message routes', function () {
    $this->actingAs(clientUser())
        ->get(route('admin.messages.index'))
        ->assertForbidden();
});
