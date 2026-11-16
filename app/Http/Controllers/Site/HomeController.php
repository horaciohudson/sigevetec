<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the company landing page.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'services' => Service::query()->ordered()->get(),
            'featuredProjects' => Project::query()
                ->featured()
                ->latestDelivered()
                ->take(3)
                ->get(),
            'stats' => [
                'projects' => Project::query()->count(),
                'clients' => Project::query()->distinct()->count('client'),
                'years' => (int) now()->year - 2014,
                'satisfaction' => 98,
            ],
        ]);
    }
}
