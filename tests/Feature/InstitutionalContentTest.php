<?php

use App\Models\AboutTimelineItem;
use App\Models\AboutValue;
use App\Models\Role;
use App\Models\SiteSection;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function institutionalContentAdmin(): User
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

test('institutional content administration is protected by its permission', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.institutional-content.index'))
        ->assertForbidden();
});

test('the existing institutional content route is the administrative entry point for Sobre', function (): void {
    $this->actingAs(institutionalContentAdmin())
        ->get(route('admin.institutional-content.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/InstitutionalContent/Index')
            ->where('sections', []));
});

test('authorized administrators can create ordered timeline and value content', function (): void {
    $admin = institutionalContentAdmin();

    $this->actingAs($admin)
        ->post(route('admin.institutional-content.timeline.store'), [
            'period' => '2026',
            'title' => 'Novo marco',
            'description' => 'Descrição do marco.',
            'icon' => '✦',
            'sort_order' => 2,
            'is_visible' => true,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.institutional-content.values.store'), [
            'title' => 'Clareza',
            'description' => 'Descrição do valor.',
            'icon' => '◇',
            'sort_order' => 1,
            'is_visible' => true,
        ])
        ->assertRedirect();

    expect(AboutTimelineItem::query()->sole()->title)->toBe('Novo marco')
        ->and(AboutValue::query()->sole()->title)->toBe('Clareza');
});

test('institutional sections support content, visibility and safe image replacement', function (): void {
    Storage::fake('public');
    $admin = institutionalContentAdmin();

    $this->actingAs($admin)
        ->post(route('admin.institutional-content.sections.store'), [
            'key' => 'hero',
            'title' => 'Apresentação',
            'subtitle' => 'Institucional',
            'content' => 'Conteúdo administrável.',
            'settings' => ['tags' => ['Brasil']],
            'sort_order' => 1,
            'is_enabled' => true,
            'image_alt' => 'Imagem institucional',
            'image' => UploadedFile::fake()->image('hero.png'),
        ])
        ->assertRedirect();

    $section = SiteSection::query()->sole();
    Storage::disk('public')->assertExists($section->image_path);

    $this->actingAs($admin)
        ->put(route('admin.institutional-content.sections.update', $section), [
            'key' => 'hero',
            'title' => 'Apresentação atualizada',
            'subtitle' => 'Institucional',
            'content' => 'Conteúdo atualizado.',
            'settings' => ['tags' => ['Brasil', 'Remoto']],
            'sort_order' => 2,
            'is_enabled' => false,
            'image_alt' => 'Imagem atualizada',
            'image' => UploadedFile::fake()->image('hero-new.png'),
        ])
        ->assertRedirect();

    $section->refresh();
    expect($section->title)->toBe('Apresentação atualizada')
        ->and($section->is_enabled)->toBeFalse()
        ->and($section->settings)->toMatchArray(['tags' => ['Brasil', 'Remoto']]);
});

test('public about page renders persisted content and empty state without fictional copy', function (): void {
    SiteSection::query()->create([
        'page' => 'about',
        'key' => 'hero',
        'title' => 'Conteúdo real',
        'subtitle' => 'Empresa',
        'content' => 'Texto persistido.',
        'settings' => ['tags' => ['Brasil']],
        'sort_order' => 1,
        'is_enabled' => true,
    ]);
    SiteSection::query()->create([
        'page' => 'about',
        'key' => 'values',
        'title' => 'Valores reais',
        'subtitle' => 'Princípios',
        'sort_order' => 2,
        'is_enabled' => true,
    ]);
    AboutValue::query()->create([
        'title' => 'Valor real',
        'description' => 'Descrição real.',
        'sort_order' => 1,
        'is_visible' => true,
    ]);

    $this->get(route('about'))
        ->assertOk()
        ->assertSeeText('Conteúdo real')
        ->assertSeeText('Valor real')
        ->assertDontSeeText('O primeiro cliente')
        ->assertDontSeeText('98%');
});
