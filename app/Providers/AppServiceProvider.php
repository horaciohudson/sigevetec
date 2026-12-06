<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Models\SiteSocialLink;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('manageMailSettings', fn ($user): bool => $user->hasPermission('settings.mail.manage'));
        Gate::define('viewSiteSettings', fn ($user): bool => $user->hasPermission('site_settings.view'));
        Gate::define('updateSiteSettings', fn ($user): bool => $user->hasPermission('site_settings.update'));
        Gate::define('viewInstitutionalContent', fn ($user): bool => $user->hasPermission('institutional_content.view'));
        Gate::define('createInstitutionalContent', fn ($user): bool => $user->hasPermission('institutional_content.create'));
        Gate::define('updateInstitutionalContent', fn ($user): bool => $user->hasPermission('institutional_content.update'));
        Gate::define('deleteInstitutionalContent', fn ($user): bool => $user->hasPermission('institutional_content.delete'));

        View::composer('layouts.public', function ($view): void {
            if (! Schema::hasTable('site_settings')) {
                $view->with([
                    'siteSetting' => null,
                    'siteSocialLinks' => collect(),
                ]);

                return;
            }

            $view->with([
                'siteSetting' => SiteSetting::current(),
                'siteSocialLinks' => SiteSocialLink::query()->visible()->ordered()->get(),
            ]);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
