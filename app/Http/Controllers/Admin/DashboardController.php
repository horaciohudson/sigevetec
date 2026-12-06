<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\ContactMessageEvent;
use App\Models\ContactMessageReply;
use App\Models\Project;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     */
    public function __invoke(Request $request): Response
    {
        $period = (int) $request->integer('period', 30);

        if (! in_array($period, [7, 30, 90, 365], true)) {
            $period = 30;
        }

        $periodEnd = now()->endOfDay();
        $periodStart = $periodEnd->copy()->subDays($period - 1)->startOfDay();
        $periodMessages = ContactMessage::query()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->get(['id', 'created_at', 'status']);
        $messageIds = $periodMessages->pluck('id');
        $createdAtByMessage = $periodMessages->mapWithKeys(
            fn (ContactMessage $message): array => [$message->id => $message->created_at],
        );

        $counts = ContactMessage::query()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $volumeByDate = $periodMessages
            ->groupBy(fn (ContactMessage $message): string => $message->created_at->toDateString())
            ->map(fn ($messages, string $date): array => [
                'date' => $date,
                'label' => Carbon::parse($date)->format('d/m'),
                'count' => $messages->count(),
            ]);

        $sentReplies = ContactMessageReply::query()
            ->whereIn('contact_message_id', $messageIds)
            ->where('status', 'sent')
            ->whereNotNull('sent_at')
            ->get(['contact_message_id', 'sent_at']);
        $firstResponseByMessage = $sentReplies
            ->groupBy('contact_message_id')
            ->map(fn ($replies) => $replies->min('sent_at'));
        $firstResponseMinutes = $firstResponseByMessage
            ->map(function (Carbon|string $sentAt, int|string $messageId) use ($createdAtByMessage): ?float {
                $createdAt = $createdAtByMessage->get($messageId);

                if (! $createdAt || ! $sentAt) {
                    return null;
                }

                $seconds = Carbon::parse($createdAt)->diffInSeconds(Carbon::parse($sentAt), false);

                return $seconds >= 0 ? round($seconds / 60, 1) : null;
            })
            ->filter(fn (?float $minutes): bool => $minutes !== null)
            ->values();

        $archiveEvents = ContactMessageEvent::query()
            ->whereIn('contact_message_id', $messageIds)
            ->where('event_type', 'message_archived')
            ->get(['contact_message_id', 'created_at'])
            ->groupBy('contact_message_id')
            ->map(fn ($events) => $events->min('created_at'));
        $archiveMinutes = $archiveEvents
            ->map(function (Carbon|string $archivedAt, int|string $messageId) use ($createdAtByMessage): ?float {
                $createdAt = $createdAtByMessage->get($messageId);

                if (! $createdAt || ! $archivedAt) {
                    return null;
                }

                $seconds = Carbon::parse($createdAt)->diffInSeconds(Carbon::parse($archivedAt), false);

                return $seconds >= 0 ? round($seconds / 60, 1) : null;
            })
            ->filter(fn (?float $minutes): bool => $minutes !== null)
            ->values();

        $average = static fn ($values): ?float => $values->isEmpty()
            ? null
            : round($values->avg(), 1);

        return Inertia::render('admin/Dashboard', [
            'period' => $period,
            'periodOptions' => [
                ['value' => 7, 'label' => 'Últimos 7 dias'],
                ['value' => 30, 'label' => 'Últimos 30 dias'],
                ['value' => 90, 'label' => 'Últimos 90 dias'],
                ['value' => 365, 'label' => 'Último ano'],
            ],
            'stats' => [
                'messages' => $periodMessages->count(),
                'unread' => $periodMessages->where('status', ContactStatus::New)->count(),
                'open' => $periodMessages->whereIn('status', [
                    ContactStatus::New,
                    ContactStatus::Read,
                    ContactStatus::InProgress,
                ])->count(),
                'replied' => $periodMessages->where('status', ContactStatus::Replied)->count(),
                'archived' => $periodMessages->where('status', ContactStatus::Archived)->count(),
                'sentReplies' => $firstResponseMinutes->count(),
                'failedReplies' => ContactMessageReply::query()
                    ->whereIn('contact_message_id', $messageIds)
                    ->where('status', 'failed')
                    ->count(),
                'projects' => Project::query()->count(),
                'services' => Service::query()->count(),
            ],
            'statusBreakdown' => collect(ContactStatus::cases())
                ->map(fn (ContactStatus $status): array => [
                    'status' => $status->value,
                    'label' => $status->label(),
                    'count' => (int) ($counts[$status->value] ?? 0),
                ])
                ->values(),
            'productivity' => [
                'firstResponseMinutes' => $average($firstResponseMinutes),
                'firstResponseSamples' => $firstResponseMinutes->count(),
                'archiveMinutes' => $average($archiveMinutes),
                'archiveSamples' => $archiveMinutes->count(),
            ],
            'volumeByDate' => $volumeByDate->values(),
            'recentMessages' => ContactMessage::query()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->latest()
                ->take(5)
                ->get(),
            'recentProjects' => Project::query()->latestDelivered()->take(4)->get(),
        ]);
    }
}
