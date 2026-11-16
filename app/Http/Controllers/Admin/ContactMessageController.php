<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $status = ContactStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('search')->toString());

        $messages = ContactMessage::query()
            ->when($status, fn (Builder $query, ContactStatus $status) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%")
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
    public function show(ContactMessage $contactMessage): Response
    {
        $contactMessage->markAsRead();

        return Inertia::render('admin/Messages/Show', [
            'message' => $contactMessage->fresh(),
            'statuses' => ContactStatus::options(),
        ]);
    }

    /**
     * Update the status of a contact request.
     */
    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(ContactStatus::class)],
        ]);

        $status = ContactStatus::from($validated['status']);

        $contactMessage->update([
            'status' => $status,
            'replied_at' => $status === ContactStatus::Replied
                ? ($contactMessage->replied_at ?? now())
                : $contactMessage->replied_at,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Status da mensagem atualizado.',
        ]);

        return to_route('admin.messages.show', $contactMessage);
    }

    /**
     * Remove a contact request.
     */
    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Mensagem removida.',
        ]);

        return to_route('admin.messages.index');
    }
}
