<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InitialSetupController;
use App\Http\Controllers\Admin\InstitutionalContentController;
use App\Http\Controllers\Admin\MailSettingController;
use App\Http\Controllers\Admin\PortfolioCategoryController;
use App\Http\Controllers\Admin\PortfolioController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'permission:content.access', 'admin.2fa'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('configuracao-inicial', InitialSetupController::class)
            ->name('initial-setup.index');

        Route::get('mensagens', [ContactMessageController::class, 'index'])
            ->middleware('permission:messages.view')
            ->name('messages.index');
        Route::get('mensagens/{contactMessage}', [ContactMessageController::class, 'show'])
            ->middleware('permission:messages.view')
            ->name('messages.show');
        Route::patch('mensagens/{contactMessage}', [ContactMessageController::class, 'update'])
            ->middleware('permission:messages.update')
            ->name('messages.update');
        Route::post('mensagens/{contactMessage}/responder', [ContactMessageController::class, 'reply'])
            ->middleware('permission:messages.update')
            ->name('messages.reply');
        Route::post('mensagens/{contactMessage}/observacoes', [ContactMessageController::class, 'note'])
            ->middleware('permission:messages.update')
            ->name('messages.notes.store');
        Route::delete('mensagens/{contactMessage}', [ContactMessageController::class, 'destroy'])
            ->middleware('permission:messages.delete')
            ->name('messages.destroy');

        Route::resource('projetos', ProjectController::class)
            ->except('show')
            ->names('projects')
            ->parameters(['projetos' => 'project'])
            ->middlewareFor('index', 'permission:projects.view')
            ->middlewareFor(['create', 'store'], 'permission:projects.create')
            ->middlewareFor(['edit', 'update'], 'permission:projects.update')
            ->middlewareFor('destroy', 'permission:projects.delete');

        Route::resource('servicos', ServiceController::class)
            ->except('show')
            ->names('services')
            ->parameters(['servicos' => 'service'])
            ->middlewareFor('index', 'permission:services.view')
            ->middlewareFor(['create', 'store'], 'permission:services.create')
            ->middlewareFor(['edit', 'update'], 'permission:services.update')
            ->middlewareFor('destroy', 'permission:services.delete');

        Route::get('portfolio', [PortfolioController::class, 'index'])
            ->middleware('permission:portfolio.view')
            ->name('portfolio.index');
        Route::get('portfolio/create', [PortfolioController::class, 'create'])
            ->middleware('permission:portfolio.create')
            ->name('portfolio.create');
        Route::post('portfolio', [PortfolioController::class, 'store'])
            ->middleware('permission:portfolio.create')
            ->name('portfolio.store');
        Route::get('portfolio/{portfolioItem}/edit', [PortfolioController::class, 'edit'])
            ->middleware('permission:portfolio.update')
            ->name('portfolio.edit');
        Route::put('portfolio/{portfolioItem}', [PortfolioController::class, 'update'])
            ->middleware('permission:portfolio.update')
            ->name('portfolio.update');
        Route::delete('portfolio/{portfolioItem}', [PortfolioController::class, 'destroy'])
            ->middleware('permission:portfolio.delete')
            ->name('portfolio.destroy');
        Route::patch('portfolio/{portfolioItem}/publication', [PortfolioController::class, 'togglePublished'])
            ->middleware('permission:portfolio.publish')
            ->name('portfolio.publication');
        Route::post('portfolio/{portfolioItem}/images', [PortfolioController::class, 'storeImage'])
            ->middleware('permission:portfolio.manage_images')
            ->name('portfolio.images.store');
        Route::delete('portfolio-images/{portfolioImage}', [PortfolioController::class, 'destroyImage'])
            ->middleware('permission:portfolio.manage_images')
            ->name('portfolio.images.destroy');
        Route::patch('portfolio-images/{portfolioImage}/cover', [PortfolioController::class, 'coverImage'])
            ->middleware('permission:portfolio.manage_images')
            ->name('portfolio.images.cover');
        Route::post('portfolio-categorias', [PortfolioCategoryController::class, 'store'])
            ->middleware('permission:portfolio.create')
            ->name('portfolio.categories.store');
        Route::put('portfolio-categorias/{portfolioCategory}', [PortfolioCategoryController::class, 'update'])
            ->middleware('permission:portfolio.update')
            ->name('portfolio.categories.update');
        Route::delete('portfolio-categorias/{portfolioCategory}', [PortfolioCategoryController::class, 'destroy'])
            ->middleware('permission:portfolio.delete')
            ->name('portfolio.categories.destroy');

        Route::resource('usuarios', UserController::class)
            ->names('users')
            ->parameters(['usuarios' => 'user'])
            ->middlewareFor('index', 'permission:users.view')
            ->middlewareFor('show', 'permission:users.view')
            ->middlewareFor(['create', 'store'], 'permission:users.create')
            ->middlewareFor(['edit', 'update'], 'permission:users.update')
            ->middlewareFor('destroy', 'permission:users.delete');
        Route::put('usuarios/{user}/senha', [UserController::class, 'updatePassword'])
            ->middleware('permission:users.update')
            ->name('users.password.update');

        Route::get('configuracoes/email', [MailSettingController::class, 'edit'])
            ->middleware('permission:settings.mail.manage')
            ->name('mail.edit');
        Route::put('configuracoes/email', [MailSettingController::class, 'update'])
            ->middleware('permission:settings.mail.manage')
            ->name('mail.update');
        Route::post('configuracoes/email/testar-conexao', [MailSettingController::class, 'testConnection'])
            ->middleware('permission:settings.mail.manage')
            ->name('mail.test-connection');
        Route::post('configuracoes/email/enviar-teste', [MailSettingController::class, 'sendTest'])
            ->middleware('permission:settings.mail.manage')
            ->name('mail.send-test');

        Route::get('configuracoes/site', [SiteSettingController::class, 'edit'])
            ->middleware('permission:site_settings.view')
            ->name('site-settings.edit');
        Route::put('configuracoes/site', [SiteSettingController::class, 'update'])
            ->middleware('permission:site_settings.update')
            ->name('site-settings.update');
        Route::delete('configuracoes/site/imagens/{asset}', [SiteSettingController::class, 'destroyAsset'])
            ->middleware('permission:site_settings.update')
            ->name('site-settings.assets.destroy');
        Route::get('conteudo-institucional', [InstitutionalContentController::class, 'index'])
            ->middleware('permission:institutional_content.view')
            ->name('institutional-content.index');
        Route::get('conteudo-institucional/home', [InstitutionalContentController::class, 'home'])
            ->middleware('permission:institutional_content.view')
            ->name('institutional-content.home');
        Route::get('conteudo-institucional/contato', [InstitutionalContentController::class, 'contact'])
            ->middleware('permission:institutional_content.view')
            ->name('institutional-content.contact');
        Route::post('conteudo-institucional/contato/secoes', [InstitutionalContentController::class, 'storeContactSection'])
            ->middleware('permission:institutional_content.create')
            ->name('institutional-content.contact.sections.store');
        Route::put('conteudo-institucional/contato/secoes/{siteSection}', [InstitutionalContentController::class, 'updateContactSection'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.contact.sections.update');
        Route::delete('conteudo-institucional/contato/secoes/{siteSection}', [InstitutionalContentController::class, 'destroyContactSection'])
            ->middleware('permission:institutional_content.delete')
            ->name('institutional-content.contact.sections.destroy');
        Route::post('conteudo-institucional/home/secoes', [InstitutionalContentController::class, 'storeHomeSection'])
            ->middleware('permission:institutional_content.create')
            ->name('institutional-content.home.sections.store');
        Route::put('conteudo-institucional/home/secoes/{siteSection}', [InstitutionalContentController::class, 'updateHomeSection'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.home.sections.update');
        Route::delete('conteudo-institucional/home/secoes/{siteSection}', [InstitutionalContentController::class, 'destroyHomeSection'])
            ->middleware('permission:institutional_content.delete')
            ->name('institutional-content.home.sections.destroy');
        Route::post('conteudo-institucional/home/restaurar-demo', [InstitutionalContentController::class, 'restoreHomeDemo'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.home.restore-demo');
        Route::post('conteudo-institucional/secoes', [InstitutionalContentController::class, 'storeSection'])
            ->middleware('permission:institutional_content.create')
            ->name('institutional-content.sections.store');
        Route::put('conteudo-institucional/secoes/{siteSection}', [InstitutionalContentController::class, 'updateSection'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.sections.update');
        Route::delete('conteudo-institucional/secoes/{siteSection}/imagem', [InstitutionalContentController::class, 'destroySectionImage'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.sections.image.destroy');
        Route::post('conteudo-institucional/timeline', [InstitutionalContentController::class, 'storeTimelineItem'])
            ->middleware('permission:institutional_content.create')
            ->name('institutional-content.timeline.store');
        Route::put('conteudo-institucional/timeline/{aboutTimelineItem}', [InstitutionalContentController::class, 'updateTimelineItem'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.timeline.update');
        Route::delete('conteudo-institucional/timeline/{aboutTimelineItem}', [InstitutionalContentController::class, 'destroyTimelineItem'])
            ->middleware('permission:institutional_content.delete')
            ->name('institutional-content.timeline.destroy');
        Route::post('conteudo-institucional/valores', [InstitutionalContentController::class, 'storeValue'])
            ->middleware('permission:institutional_content.create')
            ->name('institutional-content.values.store');
        Route::put('conteudo-institucional/valores/{aboutValue}', [InstitutionalContentController::class, 'updateValue'])
            ->middleware('permission:institutional_content.update')
            ->name('institutional-content.values.update');
        Route::delete('conteudo-institucional/valores/{aboutValue}', [InstitutionalContentController::class, 'destroyValue'])
            ->middleware('permission:institutional_content.delete')
            ->name('institutional-content.values.destroy');
        Route::post('configuracoes/site/redes-sociais', [SiteSettingController::class, 'storeSocialLink'])
            ->middleware('permission:site_settings.update')
            ->name('site-settings.social-links.store');
        Route::put('configuracoes/site/redes-sociais/{siteSocialLink}', [SiteSettingController::class, 'updateSocialLink'])
            ->middleware('permission:site_settings.update')
            ->name('site-settings.social-links.update');
        Route::delete('configuracoes/site/redes-sociais/{siteSocialLink}', [SiteSettingController::class, 'destroySocialLink'])
            ->middleware('permission:site_settings.update')
            ->name('site-settings.social-links.destroy');
    });
