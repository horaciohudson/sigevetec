<?php

namespace App\Services;

use App\Models\AboutTimelineItem;
use App\Models\AboutValue;
use App\Models\MailSetting;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Models\SiteSocialLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class InitialSetupStatusService
{
    /** @return array<string, mixed> */
    public function status(): array
    {
        $siteSetting = SiteSetting::current();
        $hasSiteSections = Schema::hasTable('site_sections');
        $hasTimelineTable = Schema::hasTable('about_timeline_items');
        $hasValuesTable = Schema::hasTable('about_values');
        $sections = $hasSiteSections
            ? SiteSection::query()->whereIn('page', ['home', 'about', 'contact'])->get(['page', 'settings'])
            : collect();
        $homeSections = $sections->where('page', 'home');
        $aboutSections = $sections->where('page', 'about');
        $contactSections = $sections->where('page', 'contact');
        $mailSetting = Schema::hasTable('mail_settings') ? MailSetting::query()->first() : null;

        $steps = [
            $this->identityStep($siteSetting),
            $this->contactStep($siteSetting),
            $this->seoStep($siteSetting),
            $this->contentStep($homeSections, $aboutSections, $contactSections, $hasTimelineTable, $hasValuesTable),
            $this->communicationStep($mailSetting),
            $this->publicationStep(),
        ];

        $requiredItems = collect($steps)->flatMap(fn (array $step): array => $step['items'])->filter(fn (array $item): bool => $item['required']);
        $completed = $requiredItems->where('state', 'completed')->count();
        $total = $requiredItems->count();

        return [
            'overall' => [
                'completed' => $completed,
                'total' => $total,
                'percentage' => $total === 0 ? 100 : (int) round(($completed / $total) * 100),
                'state' => $this->overallState($requiredItems->pluck('state')->all()),
            ],
            'steps' => $steps,
        ];
    }

    /** @return array<string, mixed> */
    private function identityStep(?SiteSetting $setting): array
    {
        return $this->step('identity', 'Identidade institucional', [
            $this->item('company_name', 'Nome empresarial', filled($setting?->company_name), true, 'Preencha o nome empresarial.', 'admin.site-settings.edit'),
            $this->item('trade_name', 'Nome comercial', filled($setting?->trade_name), true, 'Preencha o nome comercial.', 'admin.site-settings.edit'),
            $this->item('description', 'Descrição institucional', filled($setting?->short_description), true, 'Preencha a descrição institucional.', 'admin.site-settings.edit'),
            $this->item('logo', 'Logo', filled($setting?->logo_path), true, 'Faça o upload da logo.', 'admin.site-settings.edit'),
            $this->item('favicon', 'Favicon', filled($setting?->favicon_path), true, 'Faça o upload do favicon.', 'admin.site-settings.edit'),
            $this->item('colors', 'Cores institucionais', $this->hasBrandColors($setting), true, 'Configure as cores institucionais.', 'admin.site-settings.edit'),
            $this->item('apple_touch_icon', 'Apple Touch Icon', filled($setting?->apple_touch_icon_path), false, 'Opcional para dispositivos Apple.', 'admin.site-settings.edit'),
        ]);
    }

    /** @return array<string, mixed> */
    private function contactStep(?SiteSetting $setting): array
    {
        return $this->step('contact', 'Contato', [
            $this->item('email', 'E-mail público', filled($setting?->email), true, 'Configure o e-mail público.', 'admin.site-settings.edit'),
            $this->item('phone', 'Telefone', filled($setting?->phone), false, 'Opcional quando o cliente não divulga telefone.', 'admin.site-settings.edit'),
            $this->item('whatsapp', 'WhatsApp', filled($setting?->whatsapp), false, 'Opcional.', 'admin.site-settings.edit'),
            $this->item('address', 'Endereço', filled($setting?->address) || filled($setting?->city), false, 'Opcional.', 'admin.site-settings.edit'),
            $this->item('social_links', 'Redes sociais', Schema::hasTable('site_social_links') && SiteSocialLink::query()->exists(), false, 'Opcional.', 'admin.site-settings.edit'),
        ]);
    }

    /** @return array<string, mixed> */
    private function seoStep(?SiteSetting $setting): array
    {
        return $this->step('seo', 'SEO', [
            $this->item('meta_title', 'Meta title', filled($setting?->meta_title), true, 'Configure o título padrão.', 'admin.site-settings.edit'),
            $this->item('meta_description', 'Meta description', filled($setting?->meta_description), true, 'Configure a descrição padrão.', 'admin.site-settings.edit'),
            $this->item('open_graph', 'Open Graph', $this->hasOpenGraph($setting), false, 'Opcional.', 'admin.site-settings.edit'),
            $this->item('robots', 'Indexação e rastreamento', $this->hasRobotDirectives($setting), true, 'Revise as opções de robots.', 'admin.site-settings.edit'),
            $this->item('og_image', 'Imagem Open Graph', filled($setting?->og_image_path), false, 'Opcional.', 'admin.site-settings.edit'),
        ]);
    }

    /**
     * @param  Collection<int, SiteSection>  $homeSections
     * @param  Collection<int, SiteSection>  $aboutSections
     * @param  Collection<int, SiteSection>  $contactSections
     * @return array<string, mixed>
     */
    private function contentStep(Collection $homeSections, Collection $aboutSections, Collection $contactSections, bool $hasTimelineTable, bool $hasValuesTable): array
    {
        $demo = $homeSections->contains(
            fn (SiteSection $section): bool => $this->isDemoSection($section),
        );
        $services = Service::query()->exists();
        $products = PortfolioItem::query()->published()->products()->exists();
        $projects = Project::query()->exists();
        $aboutContent = $aboutSections->isNotEmpty()
            || ($hasTimelineTable && AboutTimelineItem::query()->exists())
            || ($hasValuesTable && AboutValue::query()->exists());

        return $this->step('content', 'Conteúdo', [
            $this->item('home', 'Home possui seções', $homeSections->isNotEmpty(), true, 'Configure ao menos uma seção da Home.', 'admin.institutional-content.home'),
            $this->item('home_demo', 'Home possui conteúdo demonstrativo', $demo, false, 'Aviso: revise e substitua o conteúdo Demo antes da publicação.', 'admin.institutional-content.home', $demo ? 'manual' : 'optional'),
            $this->item('about', 'Sobre possui conteúdo', $aboutContent, true, 'Cadastre o conteúdo institucional da página Sobre.', 'admin.institutional-content.index'),
            $this->item('contact', 'Contato possui conteúdo', $contactSections->isNotEmpty(), false, 'Opcional; a página possui fallback funcional.', 'admin.institutional-content.contact'),
            $this->item('services', 'Existem serviços cadastrados', $services, false, 'Opcional quando o cliente não oferece serviços.', 'admin.services.index'),
            $this->item('products', 'Existem produtos publicados', $products, false, 'Opcional quando o cliente não utiliza produtos.', 'admin.portfolio.index'),
            $this->item('projects', 'Existem projetos cadastrados', $projects, false, 'Opcional quando o cliente não publica projetos.', 'admin.projects.index'),
        ]);
    }

    /** @return array<string, mixed> */
    private function communicationStep(?MailSetting $setting): array
    {
        $configured = $setting !== null
            && filled($setting->host)
            && filled($setting->port)
            && filled($setting->from_address)
            && filled($setting->from_name);

        return $this->step('communication', 'Comunicação', [
            $this->item('smtp_configured', 'Configuração SMTP', $configured, true, 'Configure host, porta e remetente.', 'admin.mail.edit'),
            $this->item('sender', 'Remetente configurado', $setting !== null && filled($setting->from_address) && filled($setting->from_name), true, 'Configure o remetente.', 'admin.mail.edit'),
            $this->item('password', 'Senha SMTP cadastrada', $setting !== null && filled($setting->password), true, 'Cadastre a senha SMTP ou confirme autenticação sem senha.', 'admin.mail.edit'),
            $this->item('smtp_test', 'Funcionamento SMTP', false, true, 'Teste a conexão manualmente; o assistente não envia e-mails.', 'admin.mail.edit', 'manual'),
        ]);
    }

    /** @return array<string, mixed> */
    private function publicationStep(): array
    {
        $appUrl = (string) config('app.url');
        $publicLink = public_path('storage');
        $manifest = public_path('build/manifest.json');

        return $this->step('publication', 'Publicação', [
            $this->item('environment', 'Ambiente de produção', config('app.env') === 'production', true, 'APP_ENV ainda não está em production.', null),
            $this->item('debug', 'Debug desativado', config('app.debug') === false, true, 'APP_DEBUG precisa estar false em produção.', null),
            $this->item('app_url', 'URL da aplicação', filled($appUrl) && $appUrl !== 'http://localhost', true, 'Configure APP_URL.', null),
            $this->item('https', 'HTTPS', str_starts_with($appUrl, 'https://'), true, 'Confirme HTTPS; proxies podem exigir validação manual.', null, 'manual'),
            $this->item('storage_link', 'Link public/storage', is_link($publicLink) || is_dir($publicLink), true, 'Execute storage:link no ambiente autorizado.', null),
            $this->item('frontend_build', 'Build frontend', is_file($manifest), true, 'Execute npm run build.', null),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{key: string, label: string, items: array<int, array<string, mixed>>}
     */
    private function step(string $key, string $label, array $items): array
    {
        return ['key' => $key, 'label' => $label, 'items' => $items];
    }

    /**
     * @return array{key: string, label: string, state: string, required: bool, reason: string, route: ?string, url: ?string}
     */
    private function item(string $key, string $label, bool $completed, bool $required, string $reason, ?string $route, ?string $state = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'state' => $state ?? ($completed ? 'completed' : ($required ? 'pending' : 'optional')),
            'required' => $required,
            'reason' => $reason,
            'route' => $route,
            'url' => $route !== null ? route($route) : null,
        ];
    }

    private function hasBrandColors(?SiteSetting $setting): bool
    {
        return $setting !== null
            && collect(['primary_color', 'secondary_color', 'accent_color', 'theme_color'])
                ->every(fn (string $color): bool => filled($setting->{$color}));
    }

    private function hasOpenGraph(?SiteSetting $setting): bool
    {
        if ($setting === null) {
            return false;
        }

        return filled($setting->og_title) && filled($setting->og_description);
    }

    private function hasRobotDirectives(?SiteSetting $setting): bool
    {
        if ($setting === null) {
            return false;
        }

        return $setting->getRawOriginal('robots_index') !== null
            && $setting->getRawOriginal('robots_follow') !== null;
    }

    private function isDemoSection(SiteSection $section): bool
    {
        $settings = $section->getAttribute('settings');

        return is_array($settings) && ($settings['is_demo'] ?? false) === true;
    }

    /** @param array<int, string> $states */
    private function overallState(array $states): string
    {
        if (in_array('pending', $states, true)) {
            return 'pending';
        }

        if (in_array('manual', $states, true)) {
            return 'manual';
        }

        return 'completed';
    }
}
