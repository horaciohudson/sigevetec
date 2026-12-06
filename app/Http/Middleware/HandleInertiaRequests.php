<?php

namespace App\Http\Middleware;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'canAccessAdmin' => fn (): bool => $request->user()?->hasPermission('content.access') ?? false,
            'canManageUsers' => fn (): bool => $request->user()?->hasPermission('users.view') ?? false,
            'canManageMail' => fn (): bool => $request->user()?->hasPermission('settings.mail.manage') ?? false,
            'canManageSiteSettings' => fn (): bool => $request->user()?->hasPermission('site_settings.view') ?? false,
            'canManageInstitutionalContent' => fn (): bool => $request->user()?->hasPermission('institutional_content.view') ?? false,
            'canManagePortfolio' => fn (): bool => $request->user()?->hasPermission('portfolio.view') ?? false,
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
                'mailTest' => fn (): ?array => $request->session()->get('mail_test'),
            ],
            'unreadMessages' => fn (): int => $request->user()
                ? ContactMessage::query()->where('status', ContactStatus::New)->count()
                : 0,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
