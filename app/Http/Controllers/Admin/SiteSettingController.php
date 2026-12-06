<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSiteSocialLinkRequest;
use App\Http\Requests\Admin\UpdateSiteSettingRequest;
use App\Http\Requests\Admin\UpdateSiteSocialLinkRequest;
use App\Models\SiteSetting;
use App\Models\SiteSocialLink;
use App\Services\SiteSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('viewSiteSettings');

        $setting = SiteSetting::current();

        return Inertia::render('admin/SiteSettings/Index', [
            'setting' => $setting ? [
                ...$setting->only([
                    'id',
                    'company_name',
                    'trade_name',
                    'tagline',
                    'short_description',
                    'email',
                    'phone',
                    'whatsapp',
                    'address',
                    'city',
                    'state',
                    'postal_code',
                    'business_hours',
                    'map_url',
                    'contact_confirmation_message',
                    'meta_title',
                    'meta_description',
                    'og_title',
                    'og_description',
                    'twitter_card',
                    'robots_index',
                    'robots_follow',
                    'primary_color',
                    'secondary_color',
                    'accent_color',
                    'theme_color',
                ]),
                'logo_url' => $this->assetUrl($setting->logo_path),
                'favicon_url' => $this->assetUrl($setting->favicon_path),
                'apple_touch_icon_url' => $this->assetUrl($setting->apple_touch_icon_path),
                'og_image_url' => $this->assetUrl($setting->og_image_path),
            ] : null,
            'socialLinks' => SiteSocialLink::query()->ordered()->get([
                'id',
                'platform',
                'label',
                'url',
                'icon',
                'sort_order',
                'is_visible',
            ]),
        ]);
    }

    public function update(UpdateSiteSettingRequest $request, SiteSettingsService $settings): RedirectResponse
    {
        Gate::authorize('updateSiteSettings');

        $settings->update(
            $request->safe()->except(['logo', 'favicon', 'apple_touch_icon', 'og_image']),
            [
                'logo' => $request->file('logo'),
                'favicon' => $request->file('favicon'),
                'apple_touch_icon' => $request->file('apple_touch_icon'),
                'og_image' => $request->file('og_image'),
            ],
        );

        return to_route('admin.site-settings.edit')->with('status', 'Configurações do site salvas com sucesso.');
    }

    public function destroyAsset(Request $request, SiteSettingsService $settings, string $asset): RedirectResponse
    {
        Gate::authorize('updateSiteSettings');

        $column = match ($asset) {
            'logo' => 'logo_path',
            'favicon' => 'favicon_path',
            'apple-touch-icon' => 'apple_touch_icon_path',
            'og-image' => 'og_image_path',
            default => abort(404),
        };

        $setting = SiteSetting::current();

        if ($setting !== null) {
            $settings->deleteAsset($setting, $column);
        }

        return back()->with('status', 'Imagem removida.');
    }

    public function storeSocialLink(StoreSiteSocialLinkRequest $request): RedirectResponse
    {
        Gate::authorize('updateSiteSettings');
        SiteSocialLink::query()->create($request->validated());

        return back()->with('status', 'Rede social adicionada.');
    }

    public function updateSocialLink(UpdateSiteSocialLinkRequest $request, SiteSocialLink $siteSocialLink): RedirectResponse
    {
        Gate::authorize('updateSiteSettings');
        $siteSocialLink->update($request->validated());

        return back()->with('status', 'Rede social atualizada.');
    }

    public function destroySocialLink(SiteSocialLink $siteSocialLink): RedirectResponse
    {
        Gate::authorize('updateSiteSettings');
        $siteSocialLink->delete();

        return back()->with('status', 'Rede social removida.');
    }

    private function assetUrl(?string $path): ?string
    {
        return filled($path) ? asset('storage/'.$path) : null;
    }
}
