<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $messages = ContactMessage::query()
            ->where('user_id', $request->user()->getKey())
            ->latest()
            ->get(['id', 'subject', 'status', 'created_at', 'updated_at']);

        return Inertia::render('client/Messages/Index', [
            'messages' => $messages->map(fn (ContactMessage $message): array => [
                'id' => $message->id,
                'subject' => $message->subject,
                'status' => $message->status->value,
                'status_label' => $message->status->label(),
                'created_at' => $message->created_at?->toIso8601String(),
                'updated_at' => $message->updated_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function show(Request $request, int $contactMessage): Response
    {
        $message = ContactMessage::query()
            ->whereKey($contactMessage)
            ->where('user_id', $request->user()->getKey())
            ->with([
                'replies' => fn ($query) => $query
                    ->where('status', 'sent')
                    ->orderBy('sent_at'),
                'events' => fn ($query) => $query
                    ->whereIn('event_type', [
                        'message_received',
                        'service_started',
                        'message_archived',
                        'message_reopened',
                    ])
                    ->orderBy('created_at'),
            ])
            ->firstOrFail();

        return Inertia::render('client/Messages/Show', [
            'message' => [
                'id' => $message->id,
                'subject' => $message->subject,
                'message' => $message->message,
                'status' => $message->status->value,
                'status_label' => $message->status->label(),
                'created_at' => $message->created_at?->toIso8601String(),
                'updated_at' => $message->updated_at?->toIso8601String(),
            ],
            'replies' => $message->replies->map(fn ($reply): array => [
                'id' => $reply->id,
                'subject' => $reply->subject,
                'body' => $reply->body,
                'sent_at' => $reply->sent_at?->toIso8601String(),
            ])->values(),
            'history' => $message->events->map(fn ($event): array => [
                'id' => $event->id,
                'type' => $event->event_type,
                'label' => match ($event->event_type) {
                    'message_received' => 'Mensagem recebida.',
                    'service_started' => 'Atendimento iniciado.',
                    'message_archived' => 'Atendimento arquivado.',
                    'message_reopened' => 'Atendimento reaberto.',
                    default => 'Atualização do atendimento.',
                },
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
