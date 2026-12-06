<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreContactMessageRequest;
use App\Models\Service;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Services\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * Show the contact page.
     */
    public function create(Request $request): View
    {
        $sections = Schema::hasTable('site_sections')
            ? SiteSection::query()->forPage('contact')->enabled()->ordered()->get()->keyBy('key')
            : collect();

        return view('public.contact', [
            'siteSetting' => SiteSetting::current(),
            'services' => Service::query()->ordered()->pluck('title'),
            'selectedService' => $request->string('servico')->toString() ?: null,
            'sections' => $sections,
        ]);
    }

    /**
     * Store a new contact request.
     */
    public function store(StoreContactMessageRequest $request, ContactMessageService $messages): RedirectResponse
    {
        $messages->create(
            $request->safe()->except('website'),
            $request->user(),
        );

        return to_route('contact.create')
            ->with(
                'success',
                SiteSetting::current()?->contact_confirmation_message
                    ?: 'Recebemos sua mensagem.',
            );
    }
}
