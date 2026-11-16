<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     */
    public function __invoke(): Response
    {
        $counts = ContactMessage::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('Dashboard', [
            'stats' => [
                'messages' => ContactMessage::query()->count(),
                'unread' => ContactMessage::query()->where('status', ContactStatus::New)->count(),
                'open' => ContactMessage::query()->open()->count(),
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
            'recentMessages' => ContactMessage::query()->latest()->take(5)->get(),
            'recentProjects' => Project::query()->latestDelivered()->take(4)->get(),
        ]);
    }
}
