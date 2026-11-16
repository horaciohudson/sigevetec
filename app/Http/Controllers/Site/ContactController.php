<?php

namespace App\Http\Controllers\Site;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Show the contact page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('public/Contact', [
            'services' => Service::query()->ordered()->pluck('title'),
            'selectedService' => $request->string('servico')->toString() ?: null,
            'stats' => [
                'projects' => Project::query()->count(),
                'clients' => Project::query()->distinct()->count('client'),
            ],
        ]);
    }

    /**
     * Store a new contact request.
     */
    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        ContactMessage::query()->create([
            ...$request->safe()->except('website'),
            'status' => ContactStatus::New,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Recebemos sua mensagem. Nossa equipe responde em até 1 dia útil.',
        ]);

        return to_route('contact.create');
    }
}
