<?php

namespace App\Services;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\ContactMessageEvent;
use App\Models\ContactMessageNote;
use App\Models\ContactMessageReply;
use App\Models\MailSetting;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

class ContactMessageService
{
    /** @var array<string, array<int, ContactStatus>> */
    private const ALLOWED_TRANSITIONS = [
        'new' => [ContactStatus::Read, ContactStatus::InProgress, ContactStatus::Archived],
        'read' => [ContactStatus::InProgress, ContactStatus::Archived],
        'in_progress' => [ContactStatus::Read, ContactStatus::Replied, ContactStatus::Archived],
        'replied' => [ContactStatus::InProgress, ContactStatus::Archived],
        'archived' => [ContactStatus::Read, ContactStatus::InProgress],
    ];

    /**
     * Create a public contact message and record its automatic receipt event.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?User $user = null): ContactMessage
    {
        return DB::transaction(function () use ($attributes, $user): ContactMessage {
            $message = ContactMessage::query()->create([
                ...$attributes,
                'user_id' => $user?->getKey(),
                'status' => ContactStatus::New,
            ]);

            $this->recordEvent(
                $message,
                'message_received',
                'Mensagem recebida pelo formulário público.',
                null,
                ContactStatus::New->value,
                $user,
            );

            return $message;
        });
    }

    public function markAsRead(ContactMessage $message, ?User $user = null): ContactMessage
    {
        if ($message->status !== ContactStatus::New) {
            return $message;
        }

        return $this->changeStatus(
            $message,
            ContactStatus::Read,
            $user,
            'message_read',
            'Mensagem marcada como lida.',
        );
    }

    public function start(ContactMessage $message, ?User $user = null): ContactMessage
    {
        return $this->changeStatus(
            $message,
            ContactStatus::InProgress,
            $user,
            'service_started',
            'Atendimento iniciado.',
        );
    }

    public function archive(ContactMessage $message, ?User $user = null): ContactMessage
    {
        return $this->changeStatus(
            $message,
            ContactStatus::Archived,
            $user,
            'message_archived',
            'Mensagem arquivada.',
        );
    }

    public function reopen(ContactMessage $message, ?User $user = null): ContactMessage
    {
        return $this->changeStatus(
            $message,
            ContactStatus::InProgress,
            $user,
            'message_reopened',
            'Mensagem reaberta para atendimento.',
        );
    }

    public function changeStatus(
        ContactMessage $message,
        ContactStatus $status,
        ?User $user = null,
        ?string $eventType = null,
        ?string $description = null,
    ): ContactMessage {
        if ($message->status === $status) {
            return $message;
        }

        $allowed = self::ALLOWED_TRANSITIONS[$message->status->value] ?? [];

        if (! in_array($status, $allowed, true)) {
            throw new DomainException(sprintf(
                'A transição de status [%s] para [%s] não é permitida.',
                $message->status->value,
                $status->value,
            ));
        }

        return DB::transaction(function () use ($message, $status, $user, $eventType, $description): ContactMessage {
            $oldStatus = $message->status;
            $attributes = ['status' => $status];

            if ($status === ContactStatus::Replied && $message->replied_at === null) {
                $attributes['replied_at'] = now();
            }

            $message->update($attributes);

            $this->recordEvent(
                $message,
                $eventType ?? 'status_changed',
                $description ?? 'Status da mensagem alterado.',
                $oldStatus->value,
                $status->value,
                $user,
            );

            return $message->fresh();
        });
    }

    public function sendReply(
        ContactMessage $message,
        User $user,
        string $subject,
        string $body,
        DynamicMailService $mail,
    ): ContactMessageReply {
        $reply = DB::transaction(fn (): ContactMessageReply => $message->replies()->create([
            'user_id' => $user->getKey(),
            'recipient' => $message->email,
            'subject' => $subject,
            'body' => $body,
            'status' => 'pending',
        ]));

        try {
            $setting = MailSetting::query()->firstOrFail();
            $mail->sendContactMessageReply($setting, $reply);
        } catch (Throwable $exception) {
            report($exception);

            DB::transaction(function () use ($message, $reply, $user): void {
                $reply->update([
                    'status' => 'failed',
                    'error_message' => 'Não foi possível enviar a resposta.',
                ]);

                $this->recordEvent(
                    $message,
                    'reply_failed',
                    'Falha no envio da resposta por e-mail.',
                    null,
                    null,
                    $user,
                );
            });

            throw new DomainException('Não foi possível enviar a resposta por e-mail.');
        }

        return DB::transaction(function () use ($message, $reply, $user): ContactMessageReply {
            $reply->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $oldStatus = $message->status;
            $message->update([
                'status' => ContactStatus::Replied,
                'replied_at' => $message->replied_at ?? now(),
            ]);

            $this->recordEvent(
                $message,
                'reply_sent',
                'Resposta enviada por e-mail.',
                $oldStatus->value,
                ContactStatus::Replied->value,
                $user,
            );

            return $reply->fresh();
        });
    }

    public function addNote(ContactMessage $message, User $user, string $body): ContactMessageNote
    {
        return DB::transaction(function () use ($message, $user, $body): ContactMessageNote {
            $note = $message->notes()->create([
                'user_id' => $user->getKey(),
                'body' => trim($body),
            ]);

            $this->recordEvent(
                $message,
                'internal_note_added',
                'Observação interna adicionada.',
                null,
                null,
                $user,
            );

            return $note->fresh(['user']);
        });
    }

    protected function recordEvent(
        ContactMessage $message,
        string $eventType,
        string $description,
        ?string $oldValue,
        ?string $newValue,
        ?User $user,
    ): ContactMessageEvent {
        return $message->events()->create([
            'event_type' => $eventType,
            'description' => $description,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'user_id' => $user?->getKey(),
        ]);
    }
}
