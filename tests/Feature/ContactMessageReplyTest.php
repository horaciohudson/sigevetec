<?php

use App\Enums\ContactMessageReplyStatus;
use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\MailSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\DynamicMailService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function replyAdmin(): User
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

function replyMessage(array $overrides = []): ContactMessage
{
    return ContactMessage::factory()->create([
        'email' => 'original@example.test',
        'subject' => 'Implantação do portal',
        'status' => ContactStatus::InProgress,
        'replied_at' => null,
        ...$overrides,
    ]);
}

function replyMailSetting(): MailSetting
{
    return MailSetting::query()->create([
        'host' => 'smtp.example.test',
        'port' => 587,
        'from_address' => 'sigevetec@example.test',
        'from_name' => 'SIGEVETEC',
        'enabled' => true,
        'authentication_enabled' => false,
        'starttls' => true,
        'ssl' => false,
    ]);
}

test('authorized users can view the reply form data on the message detail', function () {
    $message = replyMessage();

    $this->actingAs(replyAdmin())
        ->get(route('admin.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Messages/Show')
            ->where('message.email', 'original@example.test')
            ->where('message.subject', 'Implantação do portal'));
});

test('a successful reply is persisted, sends to the original recipient and records reply sent', function () {
    $message = replyMessage();
    $admin = replyAdmin();
    replyMailSetting();

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('sendContactMessageReply')
            ->once()
            ->withArgs(fn (MailSetting $setting, ContactMessageReply $reply): bool => $reply->recipient === 'original@example.test'
                && $reply->subject === 'Re: Implantação do portal'
                && $reply->body === 'Olá, sua solicitação foi recebida.')
            ->andReturnNull();
    });

    $this->actingAs($admin)
        ->post(route('admin.messages.reply', $message), [
            'subject' => 'Re: Implantação do portal',
            'body' => 'Olá, sua solicitação foi recebida.',
            'recipient' => 'attacker@example.test',
        ])
        ->assertRedirect(route('admin.messages.show', $message));

    $reply = ContactMessageReply::query()->sole();

    expect($reply->status)->toBe(ContactMessageReplyStatus::Sent)
        ->and($reply->recipient)->toBe('original@example.test')
        ->and($reply->sent_at)->not->toBeNull()
        ->and($message->fresh()->status)->toBe(ContactStatus::Replied)
        ->and($message->fresh()->replied_at)->not->toBeNull()
        ->and($message->events()->where('event_type', 'reply_sent')->count())->toBe(1);
});

test('smtp failure persists a failed reply, preserves the previous status and records reply failed', function () {
    $message = replyMessage(['status' => ContactStatus::InProgress]);
    $admin = replyAdmin();
    replyMailSetting();

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('sendContactMessageReply')
            ->once()
            ->andThrow(new RuntimeException('SMTP indisponível.'));
    });

    $this->actingAs($admin)
        ->post(route('admin.messages.reply', $message), [
            'subject' => 'Re: Implantação do portal',
            'body' => 'Tentativa de resposta.',
        ])
        ->assertRedirect(route('admin.messages.show', $message))
        ->assertSessionHasErrors('reply');

    $reply = ContactMessageReply::query()->sole();

    expect($reply->status)->toBe(ContactMessageReplyStatus::Failed)
        ->and($reply->error_message)->toBe('Não foi possível enviar a resposta.')
        ->and($message->fresh()->status)->toBe(ContactStatus::InProgress)
        ->and($message->fresh()->replied_at)->toBeNull()
        ->and($message->events()->where('event_type', 'reply_failed')->count())->toBe(1);
});

test('reply validation requires bounded subject and body', function () {
    $message = replyMessage();

    $this->actingAs(replyAdmin())
        ->post(route('admin.messages.reply', $message), [
            'subject' => str_repeat('x', 181),
            'body' => '',
        ])
        ->assertSessionHasErrors(['subject', 'body']);

    expect(ContactMessageReply::query()->count())->toBe(0);
});

test('users without message update permission cannot reply', function () {
    $message = replyMessage();
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->post(route('admin.messages.reply', $message), [
            'subject' => 'Re: Assunto',
            'body' => 'Resposta não autorizada.',
        ])
        ->assertForbidden();

    expect(ContactMessageReply::query()->count())->toBe(0);
});

test('reply body is stored as text and does not send an arbitrary recipient', function () {
    $message = replyMessage();
    $admin = replyAdmin();
    replyMailSetting();

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('sendContactMessageReply')->once()->andReturnNull();
    });

    $this->actingAs($admin)
        ->post(route('admin.messages.reply', $message), [
            'subject' => 'Re: Implantação do portal',
            'body' => '<script>alert(1)</script> Texto seguro.',
            'recipient' => 'different@example.test',
        ])
        ->assertRedirect();

    $reply = ContactMessageReply::query()->sole();

    expect($reply->body)->toBe('<script>alert(1)</script> Texto seguro.')
        ->and($reply->recipient)->toBe('original@example.test');
});
