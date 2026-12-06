<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * Show every service offered by the company.
     */
    public function __invoke(): View
    {
        return view('public.services.index', [
            'services' => Service::query()->ordered()->get(),
        ]);
    }
}
