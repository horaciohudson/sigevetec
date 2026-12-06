<?php

use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\SiteSection;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function contactContentAdmin(): User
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

test('contact content administration requires institutional content permission', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.institutional-content.contact'))
        ->assertForbidden();
});

test('authorized administrators can create and update contact sections', function (): void {
    $admin = contactContentAdmin();

    $this->actingAs($admin)
        ->post(route('admin.institutional-content.contact.sections.store'), [
            'key' => 'presentation',
            'title' => 'Fale com a equipe',
            'subtitle' => 'Contato',
            'content' => 'Conteúdo configurável.',
            'settings' => ['mark_title' => 'conversa'],
            'sort_order' => 1,
            'is_enabled' => true,
        ])
        ->assertRedirect();

    $section = SiteSection::query()->where('page', 'contact')->sole();

    expect($section->settings)->toMatchArray(['mark_title' => 'conversa']);

    $this->actingAs($admin)
        ->put(route('admin.institutional-content.contact.sections.update', $section), [
            'key' => 'presentation',
            'title' => 'Apresentação atualizada',
            'subtitle' => 'Contato',
            'content' => 'Conteúdo atualizado.',
            'settings' => ['mark_title' => 'atendimento'],
            'sort_order' => 2,
            'is_enabled' => false,
        ])
        ->assertRedirect();

    expect($section->fresh()->title)->toBe('Apresentação atualizada')
        ->and($section->fresh()->is_enabled)->toBeFalse();
});

test('contact page consumes editorial content and existing site settings without hardcoded promises', function (): void {
    SiteSection::query()->create([
        'page' => 'contact',
        'key' => 'form',
        'title' => 'Fale agora',
        'content' => 'Orientação personalizada.',
        'settings' => ['button_label' => 'Enviar pedido', 'show_budget' => false],
        'sort_order' => 2,
        'is_enabled' => true,
    ]);

    $this->get(route('contact.create'))
        ->assertOk()
        ->assertSeeText('Fale agora')
        ->assertSeeText('Enviar pedido')
        ->assertDontSeeText('resposta em até 1 dia útil')
        ->assertSee('name="subject"', false);
});

test('contact form keeps validation, honeypot and persistence behavior', function (): void {
    $this->post(route('contact.store'), [
        'name' => 'Maria Silva',
        'subject' => 'Teste',
        'email' => 'maria@example.com',
        'message' => 'Mensagem válida para o contato.',
        'website' => 'https://spam.example.com',
    ])->assertSessionHasErrors('website');

    expect(ContactMessage::query()->count())->toBe(0);

    $this->post(route('contact.store'), [
        'name' => 'Maria Silva',
        'subject' => 'Teste',
        'email' => 'maria@example.com',
        'message' => 'Mensagem válida para o contato.',
    ])->assertSessionHasNoErrors()->assertRedirect(route('contact.create'));

    expect(ContactMessage::query()->count())->toBe(1);
});
