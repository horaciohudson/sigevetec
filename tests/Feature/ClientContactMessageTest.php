<?php

use App\Enums\ContactMessageReplyStatus;
use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function clientMessagesUser(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    return $user->fresh();
}

function clientMessagesAdmin(): User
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

function clientMessage(User $user, array $overrides = []): ContactMessage
{
    return ContactMessage::factory()->create([
        'user_id' => $user->id,
        ...$overrides,
    ]);
}

test('authenticated contact submissions receive the session user ownership', function (): void {
    $user = clientMessagesUser();

    $this->actingAs($user)
        ->post(route('contact.store'), [
            'name' => 'Cliente Autenticado',
            'subject' => 'Solicitação autenticada',
            'email' => 'cliente@example.test',
            'message' => 'Mensagem enviada por uma conta autenticada.',
            'user_id' => User::factory()->create()->id,
        ])
        ->assertRedirect(route('contact.create'));

    expect(ContactMessage::query()->sole()->user_id)->toBe($user->id);
});

test('visitor contact submissions remain without ownership', function (): void {
    $this->post(route('contact.store'), [
        'name' => 'Visitante',
        'subject' => 'Solicitação pública',
        'email' => 'visitante@example.test',
        'message' => 'Mensagem enviada sem autenticação.',
    ])->assertRedirect(route('contact.create'));

    expect(ContactMessage::query()->sole()->user_id)->toBeNull();
});

test('client message index only lists messages owned by the authenticated user', function (): void {
    $user = clientMessagesUser();
    $owned = clientMessage($user, ['subject' => 'Mensagem própria']);
    clientMessage(clientMessagesUser(), ['subject' => 'Mensagem de terceiro']);
    ContactMessage::factory()->create(['subject' => 'Mensagem antiga sem proprietário']);

    $this->actingAs($user)
        ->get(route('client.messages.index'))
        ->assertInertia(fn ($page) => $page
            ->component('client/Messages/Index')
            ->where('messages', fn ($messages): bool => collect($messages)->pluck('id')->all() === [$owned->id])
            ->where('messages.0.subject', 'Mensagem própria'));
});

test('client message detail rejects idor and exposes only public data', function (): void {
    $user = clientMessagesUser();
    $other = clientMessagesUser();
    $message = clientMessage($user, [
        'subject' => '<script>alert(1)</script> Assunto',
        'message' => '<script>alert(2)</script> Mensagem privada',
        'status' => ContactStatus::InProgress,
    ]);
    $thirdPartyMessage = clientMessage($other);
    $admin = clientMessagesAdmin();

    $message->replies()->createMany([
        [
            'user_id' => $admin->id,
            'recipient' => $message->email,
            'subject' => 'Resposta enviada',
            'body' => '<script>alert(3)</script> Resposta pública',
            'status' => ContactMessageReplyStatus::Sent,
            'sent_at' => now(),
        ],
        [
            'user_id' => $admin->id,
            'recipient' => $message->email,
            'subject' => 'Resposta pendente',
            'body' => 'Não deve aparecer',
            'status' => ContactMessageReplyStatus::Pending,
        ],
        [
            'user_id' => $admin->id,
            'recipient' => $message->email,
            'subject' => 'Resposta falha',
            'body' => 'Não deve aparecer',
            'status' => ContactMessageReplyStatus::Failed,
            'error_message' => 'SMTP secret',
        ],
    ]);
    $message->notes()->create([
        'user_id' => $admin->id,
        'body' => 'Observação interna que não pode aparecer.',
    ]);
    $message->events()->createMany([
        ['event_type' => 'message_received', 'description' => 'Mensagem recebida.'],
        ['event_type' => 'service_started', 'description' => 'Atendimento iniciado.'],
        ['event_type' => 'message_archived', 'description' => 'Mensagem arquivada.'],
        ['event_type' => 'message_reopened', 'description' => 'Mensagem reaberta.'],
        ['event_type' => 'message_read', 'description' => 'Leitura interna.'],
        ['event_type' => 'reply_failed', 'description' => 'Falha interna.'],
        ['event_type' => 'internal_note_added', 'description' => 'Nota interna.'],
        ['event_type' => 'status_changed', 'description' => 'Alteração técnica.'],
    ]);

    $this->actingAs($user)
        ->get(route('client.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->component('client/Messages/Show')
            ->where('message.id', $message->id)
            ->where('replies', fn ($replies): bool => count($replies) === 1
                && $replies[0]['subject'] === 'Resposta enviada'
                && ! str_contains(json_encode($replies), 'SMTP secret'))
            ->where('history', fn ($history): bool => collect($history)->pluck('type')->all() === [
                'message_received',
                'service_started',
                'message_archived',
                'message_reopened',
            ]));

    $this->actingAs($user)
        ->get(route('client.messages.show', $thirdPartyMessage))
        ->assertNotFound();
});

test('client message routes require authentication and verification', function (): void {
    $message = ContactMessage::factory()->create();

    $this->get(route('client.messages.index'))
        ->assertRedirect(route('login'));

    $unverified = clientMessagesUser()->forceFill(['email_verified_at' => null]);
    $unverified->save();

    $this->actingAs($unverified)
        ->get(route('client.messages.index'))
        ->assertRedirect(route('verification.notice'));

    expect($message->user_id)->toBeNull();
});

test('visitors remain visible to administration and common users cannot access administration', function (): void {
    $visitorMessage = ContactMessage::factory()->create(['user_id' => null]);
    $admin = clientMessagesAdmin();
    $user = clientMessagesUser();

    $this->actingAs($admin)
        ->get(route('admin.messages.show', $visitorMessage))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admin.messages.index'))
        ->assertForbidden();
});
