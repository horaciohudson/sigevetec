<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    /**
     * Show every service offered by the company.
     */
    public function __invoke(): Response
    {
        return Inertia::render('public/Services', [
            'services' => Service::query()->ordered()->get(),
        ]);
    }
}
