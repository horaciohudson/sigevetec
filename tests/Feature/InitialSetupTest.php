<?php

use App\Models\MailSetting;
use App\Models\Role;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function initialSetupAdmin(): User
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

test('authorized administrators can view the initial setup status', function (): void {
    $this->actingAs(initialSetupAdmin())
        ->get(route('admin.initial-setup.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/InitialSetup/Index')
            ->has('overall')
            ->has('steps', 6));
});

test('users without admin access cannot view the initial setup status', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.initial-setup.index'))
        ->assertForbidden();
});

test('initial setup reports an empty installation without exposing secrets', function (): void {
    $response = $this->actingAs(initialSetupAdmin())
        ->get(route('admin.initial-setup.index'));

    $response->assertInertia(fn ($page) => $page
        ->where('overall.state', 'pending')
        ->where('steps.0.items.0.state', 'pending')
        ->where('steps.3.items.4.state', 'optional')
        ->where('steps.4.items.3.state', 'manual')
        ->missing('steps.*.items.*.password')
        ->missing('steps.*.items.*.secret'));
});

test('initial setup reports partial institutional and communication configuration', function (): void {
    SiteSetting::query()->create([
        'company_name' => 'Empresa de teste',
        'email' => 'contato@example.test',
        'meta_title' => 'Título de teste',
        'meta_description' => 'Descrição de teste',
        'primary_color' => '#123456',
        'secondary_color' => '#234567',
        'accent_color' => '#345678',
        'theme_color' => '#456789',
        'robots_index' => true,
        'robots_follow' => true,
    ]);
    MailSetting::query()->create([
        'host' => 'smtp.example.test',
        'port' => 587,
        'from_address' => 'no-reply@example.test',
        'from_name' => 'Example',
        'enabled' => true,
        'authentication_enabled' => true,
        'starttls' => true,
        'ssl' => false,
        'password' => 'secret-value',
    ]);
    SiteSection::query()->create([
        'page' => 'home',
        'key' => 'hero',
        'title' => 'Hero',
        'settings' => ['is_demo' => true],
        'sort_order' => 1,
        'is_enabled' => true,
    ]);

    $this->actingAs(initialSetupAdmin())
        ->get(route('admin.initial-setup.index'))
        ->assertInertia(fn ($page) => $page
            ->where('steps.0.items.0.state', 'completed')
            ->where('steps.1.items.0.state', 'completed')
            ->where('steps.2.items.0.state', 'completed')
            ->where('steps.3.items.0.state', 'completed')
            ->where('steps.3.items.1.state', 'manual')
            ->where('steps.4.items.0.state', 'completed')
            ->where('steps.4.items.3.state', 'manual')
            ->where('steps.4.items.3.reason', 'Teste a conexão manualmente; o assistente não envia e-mails.'));
});

test('initial setup identifies demo content without changing it', function (): void {
    $section = SiteSection::query()->create([
        'page' => 'home',
        'key' => 'hero',
        'title' => 'Demo Home',
        'settings' => ['is_demo' => true],
        'sort_order' => 1,
        'is_enabled' => true,
    ]);

    $this->actingAs(initialSetupAdmin())
        ->get(route('admin.initial-setup.index'))
        ->assertInertia(fn ($page) => $page
            ->where('steps.3.items.1.state', 'manual')
            ->where('steps.3.items.1.reason', 'Aviso: revise e substitua o conteúdo Demo antes da publicação.'));

    expect($section->fresh()->title)->toBe('Demo Home');
});
