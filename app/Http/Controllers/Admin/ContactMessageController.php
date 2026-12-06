<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContactMessageNoteRequest;
use App\Http\Requests\Admin\StoreContactMessageReplyRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\ContactMessageService;
use App\Services\DynamicMailService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    /**
     * Show the inbox with every contact request.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ContactMessage::class);

        $status = ContactStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('search')->toString());

        $messages = ContactMessage::query()
            ->when($status, fn (Builder $query, ContactStatus $status) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = ContactMessage::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('admin/Messages/Index', [
            'messages' => $messages,
            'statuses' => ContactStatus::options(),
            'counts' => collect(ContactStatus::cases())
                ->mapWithKeys(fn (ContactStatus $status): array => [
                    $status->value => (int) ($counts[$status->value] ?? 0),
                ]),
            'filters' => [
                'status' => $status?->value,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show a contact request and mark it as read.
     */
    public function show(ContactMessage $contactMessage, ContactMessageService $messages): Response
    {
        Gate::authorize('view', $contactMessage);

        $message = $messages->markAsRead($contactMessage, $this->authenticatedUser())
            ->load([
                'events.user',
                'replies.user',
                'notes.user',
            ]);

        return Inertia::render('admin/Messages/Show', [
            'message' => $message,
            'statuses' => ContactStatus::options(),
            'timeline' => $this->timeline($message),
            'notes' => $message->notes
                ->sortBy('created_at')
                ->values()
                ->map(fn ($note): array => [
                    'id' => $note->id,
                    'body' => $note->body,
                    'created_at' => $note->created_at?->toIso8601String(),
                    'author' => $note->user?->name,
                ])
                ->all(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timeline(ContactMessage $message): array
    {
        $events = $message->events
            ->reject(fn ($event): bool => in_array($event->event_type, ['reply_sent', 'reply_failed'], true))
            ->map(fn ($event): array => [
                'id' => "event-{$event->id}",
                'kind' => 'event',
                'type' => $event->event_type,
                'description' => $event->description,
                'date' => $event->created_at?->toIso8601String(),
                'old_value' => $event->old_value,
                'new_value' => $event->new_value,
                'responsible' => $event->user?->name,
                'subject' => null,
                'recipient' => null,
                'body' => null,
                'status' => null,
            ]);

        $replies = $message->replies
            ->map(fn ($reply): array => [
                'id' => "reply-{$reply->id}",
                'kind' => 'reply',
                'type' => $reply->status->value === 'failed' ? 'reply_failed' : 'reply_sent',
                'description' => $reply->status->value === 'failed'
                    ? 'Falha no envio da resposta por e-mail.'
                    : 'Resposta enviada por e-mail.',
                'date' => ($reply->sent_at ?? $reply->created_at)?->toIso8601String(),
                'old_value' => null,
                'new_value' => null,
                'responsible' => $reply->user?->name,
                'subject' => $reply->subject,
                'recipient' => $reply->recipient,
                'body' => $reply->body,
                'status' => $reply->status->value,
            ]);

        $notes = $message->notes
            ->map(fn ($note): array => [
                'id' => "note-{$note->id}",
                'kind' => 'note',
                'type' => 'internal_note_added',
                'description' => 'Observação interna adicionada.',
                'date' => $note->created_at?->toIso8601String(),
                'old_value' => null,
                'new_value' => null,
                'responsible' => $note->user?->name,
                'subject' => null,
                'recipient' => null,
                'body' => $note->body,
                'status' => null,
            ]);

        return $events
            ->concat($replies)
            ->concat($notes)
            ->sortBy('date')
            ->values()
            ->all();
    }

    public function reply(
        StoreContactMessageReplyRequest $request,
        ContactMessage $contactMessage,
        ContactMessageService $messages,
        DynamicMailService $mail,
    ): RedirectResponse {
        Gate::authorize('update', $contactMessage);

        try {
            $messages->sendReply(
                $contactMessage,
                $this->authenticatedUserOrFail(),
                $request->string('subject')->toString(),
                $request->string('body')->toString(),
                $mail,
            );
        } catch (DomainException $exception) {
            return to_route('admin.messages.show', $contactMessage)
                ->withErrors(['reply' => $exception->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Resposta enviada com sucesso.',
        ]);

        return to_route('admin.messages.show', $contactMessage);
    }

    public function note(
        StoreContactMessageNoteRequest $request,
        ContactMessage $contactMessage,
        ContactMessageService $messages,
    ): RedirectResponse {
        Gate::authorize('update', $contactMessage);

        $messages->addNote(
            $contactMessage,
            $this->authenticatedUserOrFail(),
            $request->string('body')->toString(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Observação interna registrada.',
        ]);

        return to_route('admin.messages.show', $contactMessage);
    }

    /**
     * Update the status of a contact request.
     */
    public function update(
        Request $request,
        ContactMessage $contactMessage,
        ContactMessageService $messages,
    ): RedirectResponse {
        Gate::authorize('update', $contactMessage);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ContactStatus::class)],
        ]);

        $messages->changeStatus(
            $contactMessage,
            ContactStatus::from($validated['status']),
            $this->authenticatedUser(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Status da mensagem atualizado.',
        ]);

        return to_route('admin.messages.show', $contactMessage);
    }

    private function authenticatedUser(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    private function authenticatedUserOrFail(): User
    {
        return $this->authenticatedUser() ?? abort(401);
    }

    /**
     * Remove a contact request.
     */
    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        Gate::authorize('delete', $contactMessage);

        $contactMessage->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Mensagem removida.',
        ]);

        return to_route('admin.messages.index');
    }
}
