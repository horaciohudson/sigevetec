<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\InitialSetupStatusService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InitialSetupController extends Controller
{
    public function __invoke(Request $request, InitialSetupStatusService $status): Response
    {
        return Inertia::render('admin/InitialSetup/Index', $status->status());
    }
}
