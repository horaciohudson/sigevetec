<?php

use App\Enums\ContactMessageReplyStatus;
use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function timelineAdmin(): User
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

test('message detail exposes the timeline in chronological order with responsible users', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::Read]);
    $admin = timelineAdmin();
    $older = Carbon::parse('2026-01-01 09:00:00');
    $newer = Carbon::parse('2026-01-02 10:00:00');

    $first = $message->events()->create([
        'event_type' => 'message_received',
        'description' => 'Mensagem recebida pelo formulário público.',
        'new_value' => ContactStatus::New->value,
    ]);
    $first->forceFill(['created_at' => $older, 'updated_at' => $older])->save();

    $second = $message->events()->create([
        'event_type' => 'service_started',
        'description' => 'Atendimento iniciado.',
        'old_value' => ContactStatus::Read->value,
        'new_value' => ContactStatus::InProgress->value,
        'user_id' => $admin->id,
    ]);
    $second->forceFill(['created_at' => $newer, 'updated_at' => $newer])->save();

    $this->actingAs($admin)
        ->get(route('admin.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Messages/Show')
            ->where('timeline.0.type', 'message_received')
            ->where('timeline.0.responsible', null)
            ->where('timeline.1.type', 'service_started')
            ->where('timeline.1.responsible', $admin->name)
            ->where('timeline.1.old_value', ContactStatus::Read->value)
            ->where('timeline.1.new_value', ContactStatus::InProgress->value));
});

test('sent and failed replies are integrated once in the timeline without exposing technical errors', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::Replied]);
    $admin = timelineAdmin();

    $message->events()->createMany([
        [
            'event_type' => 'reply_sent',
            'description' => 'Resposta enviada por e-mail.',
            'user_id' => $admin->id,
        ],
        [
            'event_type' => 'reply_failed',
            'description' => 'Falha no envio da resposta por e-mail.',
            'user_id' => $admin->id,
        ],
    ]);

    $message->replies()->createMany([
        [
            'user_id' => $admin->id,
            'recipient' => 'cliente@example.test',
            'subject' => 'Re: Primeiro contato',
            'body' => '<script>alert(1)</script>Resposta enviada.',
            'status' => ContactMessageReplyStatus::Sent,
            'sent_at' => now()->subMinute(),
        ],
        [
            'user_id' => $admin->id,
            'recipient' => 'cliente@example.test',
            'subject' => 'Re: Segundo contato',
            'body' => 'Resposta que falhou.',
            'status' => ContactMessageReplyStatus::Failed,
            'error_message' => 'SMTP password should never be exposed.',
        ],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->where('timeline', fn ($timeline): bool => collect($timeline)->where('kind', 'reply')->count() === 2
                && collect($timeline)->where('type', 'reply_sent')->count() === 1
                && collect($timeline)->where('type', 'reply_failed')->count() === 1
                && collect($timeline)->every(fn ($item): bool => ! str_contains(json_encode($item), 'SMTP password')))
            ->where('timeline.0.body', '<script>alert(1)</script>Resposta enviada.')
            ->where('timeline.0.responsible', $admin->name));
});

test('message detail returns an empty timeline without inventing events', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::Read]);

    $this->actingAs(timelineAdmin())
        ->get(route('admin.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Messages/Show')
            ->where('timeline', []));
});

test('users without message access cannot view the timeline', function () {
    $message = ContactMessage::factory()->create();
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.messages.show', $message))
        ->assertForbidden();
});
