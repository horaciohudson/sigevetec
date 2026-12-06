<?php

use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\SiteSocialLink;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function siteSettingsAdmin(): User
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

test('site settings are protected by the dedicated permission', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.site-settings.edit'))
        ->assertForbidden();
});

test('authorized administrators can view and update site settings', function (): void {
    $admin = siteSettingsAdmin();

    $this->actingAs($admin)
        ->get(route('admin.site-settings.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/SiteSettings/Index')
            ->where('setting', null)
            ->where('socialLinks', []));

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'company_name' => 'Empresa Exemplo Ltda.',
            'trade_name' => 'Empresa Exemplo',
            'email' => 'contato@exemplo.test',
            'whatsapp' => '(48) 99999-0000',
            'state' => 'sc',
            'contact_confirmation_message' => 'Recebemos seu contato.',
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    expect(SiteSetting::query()->firstOrFail()->only([
        'company_name',
        'trade_name',
        'email',
        'whatsapp',
        'state',
        'contact_confirmation_message',
    ]))->toMatchArray([
        'company_name' => 'Empresa Exemplo Ltda.',
        'trade_name' => 'Empresa Exemplo',
        'email' => 'contato@exemplo.test',
        'whatsapp' => '(48) 99999-0000',
        'state' => 'SC',
        'contact_confirmation_message' => 'Recebemos seu contato.',
    ]);
});

test('site settings validate contact and image fields', function (): void {
    $this->actingAs(siteSettingsAdmin())
        ->put(route('admin.site-settings.update'), [
            'email' => 'invalid-email',
            'state' => 'Santa Catarina',
            'map_url' => 'not-a-url',
            'logo' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors(['email', 'state', 'map_url', 'logo']);
});

test('site settings validate SEO URLs and HEX colors', function (): void {
    $this->actingAs(siteSettingsAdmin())
        ->put(route('admin.site-settings.update'), [
            'map_url' => 'not-a-url',
            'primary_color' => 'blue',
            'secondary_color' => '#12345',
            'accent_color' => '#1234567',
            'theme_color' => '#12345g',
            'twitter_card' => 'invalid',
        ])
        ->assertSessionHasErrors(['map_url', 'primary_color', 'secondary_color', 'accent_color', 'theme_color', 'twitter_card']);
});

test('authorized administrators can update SEO and branding settings', function (): void {
    $admin = siteSettingsAdmin();

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'meta_title' => 'SIGEVETEC | Tecnologia sob medida',
            'meta_description' => 'Soluções digitais para operações que precisam evoluir.',
            'og_title' => 'SIGEVETEC',
            'og_description' => 'Software sob medida para empresas.',
            'twitter_card' => 'summary',
            'robots_index' => false,
            'robots_follow' => true,
            'primary_color' => '#123456',
            'secondary_color' => '#234567',
            'accent_color' => '#345678',
            'theme_color' => '#071018',
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    expect(SiteSetting::query()->firstOrFail()->only([
        'meta_title',
        'meta_description',
        'og_title',
        'og_description',
        'twitter_card',
        'robots_index',
        'robots_follow',
        'primary_color',
        'secondary_color',
        'accent_color',
        'theme_color',
    ]))->toMatchArray([
        'meta_title' => 'SIGEVETEC | Tecnologia sob medida',
        'meta_description' => 'Soluções digitais para operações que precisam evoluir.',
        'og_title' => 'SIGEVETEC',
        'og_description' => 'Software sob medida para empresas.',
        'twitter_card' => 'summary',
        'robots_index' => false,
        'robots_follow' => true,
        'primary_color' => '#123456',
        'secondary_color' => '#234567',
        'accent_color' => '#345678',
        'theme_color' => '#071018',
    ]);
});

test('site settings accept and replace the Open Graph image safely', function (): void {
    Storage::fake('public');
    $admin = siteSettingsAdmin();

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'og_image' => UploadedFile::fake()->image('og-image.png'),
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    $setting = SiteSetting::query()->firstOrFail();
    $oldImage = $setting->og_image_path;

    Storage::disk('public')->assertExists($oldImage);

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'og_image' => UploadedFile::fake()->image('new-og-image.png'),
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    $setting->refresh();
    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists($setting->og_image_path);
});

test('restoring SEO defaults clears only SEO fields and removes the Open Graph image', function (): void {
    Storage::fake('public');
    $admin = siteSettingsAdmin();
    $image = UploadedFile::fake()->image('og-image.png');

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'company_name' => 'Empresa preservada',
            'email' => 'contato@preservada.test',
            'meta_title' => 'Título customizado',
            'meta_description' => 'Descrição customizada',
            'og_title' => 'OG customizado',
            'og_description' => 'OG descrição customizada',
            'twitter_card' => 'summary',
            'robots_index' => false,
            'robots_follow' => false,
            'primary_color' => '#123456',
            'secondary_color' => '#234567',
            'accent_color' => '#345678',
            'theme_color' => '#456789',
            'og_image' => $image,
        ])
        ->assertRedirect();

    $setting = SiteSetting::query()->firstOrFail();
    $oldImage = $setting->og_image_path;

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            ...SiteSetting::defaultSeo(),
            'remove_og_image' => true,
        ])
        ->assertRedirect();

    $setting->refresh();

    expect($setting->company_name)->toBe('Empresa preservada')
        ->and($setting->email)->toBe('contato@preservada.test')
        ->and($setting->primary_color)->toBe('#123456')
        ->and($setting->secondary_color)->toBe('#234567')
        ->and($setting->accent_color)->toBe('#345678')
        ->and($setting->theme_color)->toBe('#456789')
        ->and($setting->meta_title)->toBeNull()
        ->and($setting->meta_description)->toBeNull()
        ->and($setting->og_title)->toBeNull()
        ->and($setting->og_description)->toBeNull()
        ->and($setting->twitter_card)->toBe('summary_large_image')
        ->and($setting->robots_index)->toBeTrue()
        ->and($setting->robots_follow)->toBeTrue()
        ->and($setting->og_image_path)->toBeNull();

    Storage::disk('public')->assertMissing($oldImage);
});

test('users without site settings update permission cannot restore settings', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'two_factor_confirmed_at' => now(),
    ]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->put(route('admin.site-settings.update'), SiteSetting::defaultSeo())
        ->assertForbidden();
});

test('site settings accept valid public assets and remove replaced assets safely', function (): void {
    Storage::fake('public');
    $admin = siteSettingsAdmin();

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'logo' => UploadedFile::fake()->image('logo.png'),
            'favicon' => UploadedFile::fake()->create('favicon.svg', 100, 'image/svg+xml'),
            'apple_touch_icon' => UploadedFile::fake()->image('apple.png'),
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    $setting = SiteSetting::query()->firstOrFail();
    $oldLogo = $setting->logo_path;

    Storage::disk('public')->assertExists($oldLogo);

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), [
            'logo' => UploadedFile::fake()->image('new-logo.png'),
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    $setting->refresh();
    Storage::disk('public')->assertMissing($oldLogo);
    Storage::disk('public')->assertExists($setting->logo_path);

    $this->actingAs($admin)
        ->delete(route('admin.site-settings.assets.destroy', 'logo'))
        ->assertRedirect();

    expect($setting->fresh()->logo_path)->toBeNull();
});

test('administrators can manage social links and visibility order', function (): void {
    $admin = siteSettingsAdmin();

    $this->actingAs($admin)
        ->post(route('admin.site-settings.social-links.store'), [
            'platform' => 'linkedin',
            'label' => 'LinkedIn',
            'url' => 'https://www.linkedin.com/company/exemplo',
            'sort_order' => 2,
            'is_visible' => true,
        ])
        ->assertRedirect();

    $link = SiteSocialLink::query()->sole();

    $this->actingAs($admin)
        ->put(route('admin.site-settings.social-links.update', $link), [
            'platform' => 'linkedin',
            'label' => 'Nossa empresa no LinkedIn',
            'url' => 'https://www.linkedin.com/company/exemplo',
            'icon' => 'linkedin',
            'sort_order' => 1,
            'is_visible' => false,
        ])
        ->assertRedirect();

    expect($link->fresh()->only(['label', 'sort_order', 'is_visible']))->toMatchArray([
        'label' => 'Nossa empresa no LinkedIn',
        'sort_order' => 1,
        'is_visible' => false,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.site-settings.social-links.destroy', $link))
        ->assertRedirect();

    expect(SiteSocialLink::query()->count())->toBe(0);
});
