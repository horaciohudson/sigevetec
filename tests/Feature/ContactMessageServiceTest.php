<?php

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\ContactMessageEvent;
use App\Models\User;
use App\Services\ContactMessageService;

function contactMessagePayload(array $overrides = []): array
{
    return [
        'name' => 'Maria Silva',
        'subject' => 'Implantação de uma plataforma',
        'email' => 'maria@example.com',
        'phone' => null,
        'company' => 'Silva Ltda',
        'service_interest' => 'Plataforma SaaS',
        'budget' => 'R$ 10 mil a R$ 30 mil',
        'message' => 'Precisamos de uma plataforma para organizar nossos pedidos.',
        ...$overrides,
    ];
}

test('the service records an automatic receipt event without a user', function () {
    $message = app(ContactMessageService::class)->create(contactMessagePayload());

    $event = $message->events()->sole();

    expect($message->status)->toBe(ContactStatus::New)
        ->and($event->event_type)->toBe('message_received')
        ->and($event->old_value)->toBeNull()
        ->and($event->new_value)->toBe(ContactStatus::New->value)
        ->and($event->user_id)->toBeNull();
});

test('the service records read, start, archive and reopen events with the responsible user', function () {
    $service = app(ContactMessageService::class);
    $user = User::factory()->create();
    $message = ContactMessage::factory()->unread()->create();

    $service->markAsRead($message, $user);
    $service->start($message->fresh(), $user);
    $service->archive($message->fresh(), $user);
    $service->reopen($message->fresh(), $user);

    expect($message->fresh()->status)->toBe(ContactStatus::InProgress)
        ->and($message->events()->count())->toBe(4)
        ->and($message->events()->pluck('event_type')->all())->toBe([
            'message_read',
            'service_started',
            'message_archived',
            'message_reopened',
        ])
        ->and($message->events()->whereNotNull('user_id')->count())->toBe(4);
});

test('the service records a generic status change and sets replied at only when entering replied', function () {
    $service = app(ContactMessageService::class);
    $user = User::factory()->create();
    $message = ContactMessage::factory()->create(['status' => ContactStatus::InProgress]);

    $service->changeStatus($message, ContactStatus::Replied, $user);
    $message = $message->fresh();
    $event = $message->events()->latest('id')->firstOrFail();

    expect($message->replied_at)->not->toBeNull()
        ->and($event->event_type)->toBe('status_changed')
        ->and($event->old_value)->toBe(ContactStatus::InProgress->value)
        ->and($event->new_value)->toBe(ContactStatus::Replied->value)
        ->and($event->user_id)->toBe($user->id);
});

test('same-status changes are no-ops and do not duplicate events', function () {
    $service = app(ContactMessageService::class);
    $message = ContactMessage::factory()->create(['status' => ContactStatus::Read]);

    $service->changeStatus($message, ContactStatus::Read);

    expect($message->events()->count())->toBe(0)
        ->and($message->fresh()->status)->toBe(ContactStatus::Read);
});

test('invalid status transitions are rejected', function () {
    $message = ContactMessage::factory()->unread()->create();

    expect(fn () => app(ContactMessageService::class)->changeStatus($message, ContactStatus::Replied))
        ->toThrow(DomainException::class);

    expect($message->fresh()->status)->toBe(ContactStatus::New)
        ->and($message->events()->count())->toBe(0);
});

test('message creation is atomic when the receipt event fails', function () {
    $service = new class extends ContactMessageService
    {
        protected function recordEvent(
            ContactMessage $message,
            string $eventType,
            string $description,
            ?string $oldValue,
            ?string $newValue,
            ?User $user,
        ): ContactMessageEvent {
            throw new RuntimeException('Evento de teste falhou.');
        }
    };

    expect(fn () => $service->create(contactMessagePayload()))
        ->toThrow(RuntimeException::class);

    expect(ContactMessage::query()->count())->toBe(0)
        ->and(ContactMessageEvent::query()->count())->toBe(0);
});

test('status changes are atomic when the status event fails', function () {
    $message = ContactMessage::factory()->unread()->create();
    $service = new class extends ContactMessageService
    {
        protected function recordEvent(
            ContactMessage $message,
            string $eventType,
            string $description,
            ?string $oldValue,
            ?string $newValue,
            ?User $user,
        ): ContactMessageEvent {
            throw new RuntimeException('Evento de teste falhou.');
        }
    };

    expect(fn () => $service->markAsRead($message))
        ->toThrow(RuntimeException::class);

    expect($message->fresh()->status)->toBe(ContactStatus::New)
        ->and($message->events()->count())->toBe(0);
});
