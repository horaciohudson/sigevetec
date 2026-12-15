<?php

use App\Enums\ContactStatus;
use App\Enums\ProjectCategory;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Models\User;

test('the landing page renders configured sections without fictional fallback content', function () {
    Service::factory()->create(['title' => 'Serviço secundário', 'sort_order' => 2]);
    Service::factory()->create(['title' => 'Serviço principal', 'sort_order' => 1]);

    Project::factory()->create(['year' => 2024, 'is_featured' => true]);
    Project::factory()->create(['year' => 2023, 'is_featured' => true]);
    Project::factory()->create(['year' => 2022, 'is_featured' => true]);
    Project::factory()->create(['year' => 2026, 'is_featured' => false]);

    SiteSection::query()->create([
        'page' => 'home',
        'key' => 'services',
        'title' => 'Serviços configurados',
        'subtitle' => 'O que fazemos',
        'content' => 'Conteúdo real.',
        'settings' => ['selected_ids' => [1, 2], 'limit' => 2],
        'sort_order' => 1,
        'is_enabled' => true,
    ]);
    SiteSection::query()->create([
        'page' => 'home',
        'key' => 'projects',
        'title' => 'Projetos configurados',
        'subtitle' => 'Projetos',
        'content' => 'Conteúdo real.',
        'settings' => ['selected_ids' => Project::query()->pluck('id')->all(), 'limit' => 3],
        'sort_order' => 2,
        'is_enabled' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('public.home')
        ->assertViewHas('services', fn ($services) => $services->count() === 2)
        ->assertViewHas('featuredProjects', fn ($projects) => $projects->count() === 3)
        ->assertViewHas('sections', fn ($sections) => $sections->count() === 2)
        ->assertViewHas('services', fn ($services) => $services->count() === 2)
        ->assertViewHas('featuredProjects', fn ($projects) => $projects->count() === 3)
        ->assertDontSeeText('98%');
});

test('the home hero renders its image in a separate responsive media column', function (): void {
    SiteSection::query()->create([
        'page' => 'home',
        'key' => 'hero',
        'title' => 'Tecnologia que transforma ideias em soluções.',
        'subtitle' => 'Tecnologia e inovação',
        'content' => 'Texto institucional da Home.',
        'image_path' => 'sections/home-hero.webp',
        'image_alt' => 'Imagem do Hero da Home',
        'sort_order' => 1,
        'is_enabled' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="container home-hero-grid"', false)
        ->assertSee('class="home-copy"', false)
        ->assertSee('class="home-hero-media"', false)
        ->assertSee('src="'.asset('storage/sections/home-hero.webp').'"', false)
        ->assertSee('class="home-hero-media"><img', false);
});

test('authenticated users see dashboard and logout in the public navigation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Sair')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertDontSee('>Entrar<', false);
});

test('guests see login and not logout in the public navigation', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Entrar')
        ->assertDontSee('Sair')
        ->assertDontSee('action="'.route('logout').'"', false);
});

test('the public layout renders global SEO and branding settings', function (): void {
    SiteSetting::query()->create([
        'meta_title' => 'Título global',
        'meta_description' => 'Descrição global',
        'og_title' => 'Open Graph global',
        'og_description' => 'Descrição Open Graph global',
        'twitter_card' => 'summary',
        'robots_index' => false,
        'robots_follow' => true,
        'primary_color' => '#123456',
        'secondary_color' => '#234567',
        'accent_color' => '#345678',
        'theme_color' => '#456789',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>Home — Sigevetec</title>', false)
        ->assertSee('name="description" content="Descrição global"', false)
        ->assertSee('property="og:title" content="Open Graph global"', false)
        ->assertSee('name="twitter:card" content="summary"', false)
        ->assertSee('name="robots" content="noindex,follow"', false)
        ->assertSee('--color-primary: #123456', false)
        ->assertSee('--color-secondary: #234567', false)
        ->assertSee('--color-accent: #345678', false)
        ->assertSee('name="theme-color" content="#456789"', false);
});

test('the services page lists every service', function () {
    Service::factory()->create([
        'title' => 'Serviço secundário',
        'tagline' => 'Uma entrega secundária.',
        'features' => ['Integração com ERPs'],
        'starting_price' => null,
        'is_featured' => false,
        'sort_order' => 2,
    ]);
    Service::factory()->create([
        'title' => 'Serviço principal',
        'tagline' => 'Uma entrega principal.',
        'features' => ['Painel administrativo'],
        'starting_price' => 12000,
        'is_featured' => true,
        'sort_order' => 1,
    ]);
    Service::factory()->create([
        'title' => 'Serviço complementar',
        'tagline' => 'Uma entrega complementar.',
        'features' => ['Suporte dedicado'],
        'starting_price' => 8000,
        'is_featured' => false,
        'sort_order' => 3,
    ]);

    $this->get(route('services.index'))
        ->assertOk()
        ->assertViewIs('public.services.index')
        ->assertViewHas('services', fn ($services) => $services->count() === 3
            && $services->first()->title === 'Serviço principal'
            && $services->last()->title === 'Serviço complementar')
        ->assertSeeText('Serviço principal')
        ->assertSeeText('Uma entrega principal.')
        ->assertSeeText('Painel administrativo')
        ->assertSeeText('R$ 12.000')
        ->assertSeeText('Mais procurado')
        ->assertSeeText('Sob consulta')
        ->assertSee('servico=', false);
});

test('the portfolio can be filtered by category', function () {
    Project::factory()->count(2)->category(ProjectCategory::Desktop)->create();
    Project::factory()->category(ProjectCategory::Web)->create();

    $this->get(route('projects.index', ['category' => ProjectCategory::Desktop->value]))
        ->assertOk()
        ->assertViewIs('public.projects.index')
        ->assertViewHas('activeCategory', ProjectCategory::Desktop->value)
        ->assertViewHas('categories', fn ($categories) => count($categories) === 3)
        ->assertViewHas('projects', fn ($projects) => $projects->total() === 2
            && $projects->perPage() === 9)
        ->assertSeeText('Sistema Desktop')
        ->assertSee('/projetos?category=desktop', false);
});

test('the portfolio ignores an unknown category filter', function () {
    Project::factory()->count(3)->create();

    $this->get(route('projects.index', ['category' => 'invalid']))
        ->assertOk()
        ->assertViewIs('public.projects.index')
        ->assertViewHas('activeCategory', null)
        ->assertViewHas('projects', fn ($projects) => $projects->total() === 3)
        ->assertSeeText('Todos');
});

test('a project case study shows related projects from the same category', function () {
    $project = Project::factory()->category(ProjectCategory::Saas)->create([
        'title' => 'Plataforma Aurora',
        'client' => 'Aurora Tecnologia',
        'summary' => 'Uma plataforma para centralizar a operação.',
        'description' => "O desafio era organizar a operação em um só lugar.\n\nA solução foi entregue com foco em velocidade e clareza.",
        'stack' => ['Laravel', 'Vue', 'PostgreSQL'],
        'url' => 'https://aurora.example.com',
        'year' => 2026,
    ]);
    Project::factory()->count(2)->category(ProjectCategory::Saas)->create();
    Project::factory()->category(ProjectCategory::Web)->create();

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertViewIs('public.projects.show')
        ->assertViewHas('project', $project)
        ->assertViewHas('related', fn ($related) => $related->count() === 2)
        ->assertSeeText('Plataforma Aurora')
        ->assertSeeText('Aurora Tecnologia')
        ->assertSeeText('Uma plataforma para centralizar a operação.')
        ->assertSeeText('O desafio era organizar a operação em um só lugar.')
        ->assertSeeText('A solução foi entregue com foco em velocidade e clareza.')
        ->assertSeeText('SaaS')
        ->assertSeeText('Laravel')
        ->assertSeeText('PostgreSQL')
        ->assertSee('href="https://aurora.example.com"', false)
        ->assertSee('target="_blank"', false)
        ->assertSee('href="'.route('projects.index').'"', false)
        ->assertSee('href="'.route('contact.create').'"', false)
        ->assertSee('Cases relacionados');
});

test('an unknown project case study returns not found', function () {
    $this->get(route('projects.show', 'projeto-inexistente'))->assertNotFound();
});

test('the about page renders without fictional content when no institutional content is published', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertViewIs('public.about')
        ->assertViewHas('sections', fn ($sections) => $sections->isEmpty())
        ->assertViewHas('timeline', fn ($timeline) => $timeline->isEmpty())
        ->assertViewHas('values', fn ($values) => $values->isEmpty())
        ->assertDontSeeText('98%')
        ->assertDontSeeText('O primeiro cliente');
});

test('the empty about page provides a neutral institutional state', function (): void {
    $this->get(route('about'))
        ->assertOk()
        ->assertSeeText('Conteúdo institucional em configuração.')
        ->assertSeeText('Esta página será preenchida pela equipe administrativa');
});

test('the contact page exposes services and prefills the selected service', function () {
    Service::factory()->create(['title' => 'Plataforma SaaS']);

    $this->get(route('contact.create', ['servico' => 'Plataforma SaaS']))
        ->assertOk()
        ->assertViewIs('public.contact')
        ->assertViewHas('services', fn ($services) => $services->contains('Plataforma SaaS'))
        ->assertViewHas('selectedService', 'Plataforma SaaS')
        ->assertSeeText('Contato')
        ->assertSee('selected');
});

test('the contact page exposes a required subject field', function () {
    $this->get(route('contact.create'))
        ->assertOk()
        ->assertSee('name="subject"', false)
        ->assertSee('Assunto *');
});

test('a guest can submit the contact form', function () {
    $this->post(route('contact.store'), [
        'name' => 'Maria Silva',
        'subject' => 'Plataforma de pedidos',
        'email' => 'maria@example.com',
        'phone' => '(48) 99999-0000',
        'company' => 'Silva Ltda',
        'service_interest' => 'Plataforma SaaS',
        'budget' => 'R$ 10 mil a R$ 30 mil',
        'message' => 'Precisamos de uma plataforma para gerenciar nossos pedidos.',
    ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Recebemos sua mensagem.')
        ->assertRedirect(route('contact.create'));

    $message = ContactMessage::query()->sole();

    expect($message->name)->toBe('Maria Silva')
        ->and($message->subject)->toBe('Plataforma de pedidos')
        ->and($message->email)->toBe('maria@example.com')
        ->and($message->status)->toBe(ContactStatus::New);
});

test('the contact form requires a name email and message', function () {
    $this->post(route('contact.store'), [])
        ->assertSessionHasErrors(['name', 'subject', 'email', 'message']);

    expect(ContactMessage::query()->count())->toBe(0);
});

test('the contact subject is required and limited to 180 characters', function () {
    $payload = [
        'name' => 'Maria Silva',
        'email' => 'maria@example.com',
        'message' => 'Mensagem válida para testar a validação do assunto.',
    ];

    $this->post(route('contact.store'), $payload)
        ->assertSessionHasErrors('subject');

    $this->post(route('contact.store'), [
        ...$payload,
        'subject' => str_repeat('a', 181),
    ])->assertSessionHasErrors('subject');

    expect(ContactMessage::query()->count())->toBe(0);
});

test('the contact form escapes an unsafe subject in the public response', function () {
    $response = $this->from(route('contact.create'))
        ->post(route('contact.store'), [
            'name' => 'Maria Silva',
            'subject' => '<script>alert(1)</script>'.str_repeat('x', 170),
            'email' => 'maria@example.com',
            'message' => 'Mensagem válida para testar a proteção contra XSS.',
        ]);

    $response->assertSessionHasErrors('subject');
    $this->get(route('contact.create'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('a filled honeypot blocks the contact submission', function () {
    $this->post(route('contact.store'), [
        'name' => 'Spam Bot',
        'subject' => 'Spam',
        'email' => 'spam@example.com',
        'message' => 'Mensagem automática enviada por um robô.',
        'website' => 'https://spam.example.com',
    ])
        ->assertSessionHasErrors('website');

    expect(ContactMessage::query()->count())->toBe(0);
});

test('the contact form is throttled after five submissions per minute', function () {
    $payload = [
        'name' => 'Maria Silva',
        'subject' => 'Teste de envio',
        'email' => 'maria@example.com',
        'message' => 'Mensagem válida para testar o limite de envio.',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), [
            ...$payload,
            'email' => "maria{$attempt}@example.com",
        ])->assertRedirect(route('contact.create'));
    }

    $this->post(route('contact.store'), [
        ...$payload,
        'email' => 'maria6@example.com',
    ])->assertTooManyRequests();

    expect(ContactMessage::query()->count())->toBe(5);
});
