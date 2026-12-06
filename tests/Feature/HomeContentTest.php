<?php

use App\Enums\PortfolioStatus;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\SiteSection;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function homeContentAdmin(): User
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

test('home content administration requires institutional content permission', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.institutional-content.home'))
        ->assertForbidden();
});

test('authorized administrators can create and update home sections', function (): void {
    $admin = homeContentAdmin();

    $this->actingAs($admin)
        ->post(route('admin.institutional-content.home.sections.store'), [
            'key' => 'hero',
            'title' => 'Hero configurável',
            'subtitle' => 'Home',
            'content' => 'Texto da Home.',
            'settings' => ['primary_button_label' => 'Começar', 'primary_button_url' => '/contato'],
            'sort_order' => 1,
            'is_enabled' => true,
        ])
        ->assertRedirect();

    $section = SiteSection::query()->where('page', 'home')->sole();

    expect($section->settings)->toMatchArray(['primary_button_label' => 'Começar']);

    $this->actingAs($admin)
        ->put(route('admin.institutional-content.home.sections.update', $section), [
            'key' => 'hero',
            'title' => 'Hero atualizado',
            'subtitle' => 'Home',
            'content' => 'Texto atualizado.',
            'settings' => ['primary_button_label' => 'Falar com a equipe'],
            'sort_order' => 2,
            'is_enabled' => false,
        ])
        ->assertRedirect();

    expect($section->fresh()->title)->toBe('Hero atualizado')
        ->and($section->fresh()->is_enabled)->toBeFalse();
});

test('home consumes selected and eligible services products and projects in configured order', function (): void {
    $serviceA = Service::factory()->create(['title' => 'Serviço A', 'sort_order' => 1]);
    $serviceB = Service::factory()->create(['title' => 'Serviço B', 'sort_order' => 2]);
    $productA = PortfolioItem::factory()->published()->create(['title' => 'Produto A', 'status' => PortfolioStatus::Available]);
    PortfolioItem::factory()->create(['title' => 'Produto oculto', 'status' => PortfolioStatus::Available]);
    $projectA = Project::factory()->create(['title' => 'Projeto A']);
    $projectB = Project::factory()->create(['title' => 'Projeto B']);

    SiteSection::query()->insert([
        [
            'page' => 'home', 'key' => 'services', 'title' => 'Serviços', 'subtitle' => 'Serviços', 'content' => 'Conteúdo',
            'settings' => json_encode(['selected_ids' => [$serviceB->id, $serviceA->id], 'limit' => 1]), 'sort_order' => 1, 'is_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ],
        [
            'page' => 'home', 'key' => 'products', 'title' => 'Produtos', 'subtitle' => 'Produtos', 'content' => 'Conteúdo',
            'settings' => json_encode(['selected_ids' => [$productA->id], 'limit' => 3]), 'sort_order' => 2, 'is_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ],
        [
            'page' => 'home', 'key' => 'projects', 'title' => 'Projetos', 'subtitle' => 'Projetos', 'content' => 'Conteúdo',
            'settings' => json_encode(['selected_ids' => [$projectB->id, $projectA->id], 'limit' => 2]), 'sort_order' => 3, 'is_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ],
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertViewHas('services', fn ($services): bool => $services->count() === 1 && $services->first()->is($serviceB))
        ->assertViewHas('products', fn ($products): bool => $products->count() === 1 && $products->first()->is($productA))
        ->assertViewHas('featuredProjects', fn ($projects): bool => $projects->count() === 2 && $projects->first()->is($projectB))
        ->assertSeeText('Serviço B')
        ->assertDontSeeText('Produto oculto');
});

test('home without configured sections does not render fictional content', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewHas('sections', fn ($sections): bool => $sections->isEmpty())
        ->assertViewHas('services', fn ($services): bool => $services->isEmpty())
        ->assertDontSeeText('Software sob medida para')
        ->assertDontSeeText('Diagnóstico')
        ->assertDontSeeText('98%');
});
