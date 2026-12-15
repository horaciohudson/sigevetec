@extends('layouts.public')

@php
    $hero = $sections->get('hero');
    $servicesSection = $sections->get('services');
    $productsSection = $sections->get('products');
    $projectsSection = $sections->get('projects');
    $specialtiesSection = $sections->get('specialties');
    $processSection = $sections->get('process');
    $indicatorsSection = $sections->get('indicators');
    $callsSection = $sections->get('calls');
    $visibleItems = static fn (?array $items): array => collect($items ?? [])->filter(fn (array $item): bool => (bool) ($item['is_visible'] ?? true))->sortBy(fn (array $item): int => (int) ($item['sort_order'] ?? 0))->values()->all();
    $serviceIcons = ['monitor' => '▣', 'globe' => '◎', 'cloud' => '☁', 'database' => '◈', 'shield' => '◇', 'workflow' => '↗'];
    $categoryLabels = ['desktop' => 'Sistema Desktop', 'web' => 'Site', 'saas' => 'SaaS'];
    $accentClasses = ['violet' => 'home-project-violet', 'cyan' => 'home-project-cyan', 'emerald' => 'home-project-emerald'];
@endphp

@section('title', $hero?->title ?: 'Home — Sigevetec')

@section('content')
    @if ($hero)
        <section class="home-hero"><div class="container home-hero-grid"><div class="home-copy"><p class="eyebrow"><span class="eyebrow-dot"></span>{{ $hero->subtitle }}</p><h1>{{ $hero->title }}</h1>@if ($hero->content)<p class="hero-lead">{{ $hero->content }}</p>@endif @if (($hero->settings['primary_button_label'] ?? null) && ($hero->settings['primary_button_url'] ?? null))<div class="hero-actions"><x-public.button href="{{ $hero->settings['primary_button_url'] }}">{{ $hero->settings['primary_button_label'] }}</x-public.button>@if (($hero->settings['secondary_button_label'] ?? null) && ($hero->settings['secondary_button_url'] ?? null))<x-public.button href="{{ $hero->settings['secondary_button_url'] }}" variant="secondary">{{ $hero->settings['secondary_button_label'] }}</x-public.button>@endif</div>@endif</div>@if ($hero->image_path)<div class="home-hero-media"><img src="{{ asset('storage/'.$hero->image_path) }}" alt="{{ $hero->image_alt ?: $hero->title }}" loading="lazy"></div>@endif</div></section>
    @endif

    @if ($servicesSection && ($services->isNotEmpty() || ($serviceDemoItems = $visibleItems($servicesSection->settings['items'] ?? [])) !== []))
        <section class="home-section home-section-muted"><div class="container"><div class="home-section-heading"><div><p class="eyebrow">{{ $servicesSection->subtitle }}</p><h2>{{ $servicesSection->title }}</h2><p>{{ $servicesSection->content }}</p></div></div><div class="home-service-grid">@if ($services->isNotEmpty()) @foreach ($services as $service)<article class="home-service-card"><div class="home-card-topline"><span class="home-service-icon" aria-hidden="true">{{ $serviceIcons[$service->icon] ?? '✦' }}</span>@if ($service->is_featured)<span class="home-featured-badge">Mais procurado</span>@endif</div><h3>{{ $service->title }}</h3><p>{{ $service->tagline }}</p>@if (count($service->features ?? []) > 0)<ul>@foreach (array_slice($service->features, 0, 3) as $feature)<li><span aria-hidden="true">✓</span>{{ $feature }}</li>@endforeach</ul>@endif<div class="home-card-footer"><span>{{ $service->starting_price ? 'A partir de R$ '.number_format($service->starting_price, 0, ',', '.') : 'Sob consulta' }}</span><a href="{{ route('contact.create', ['servico' => $service->title]) }}">Solicitar proposta <span aria-hidden="true">↗</span></a></div></article>@endforeach @else @foreach ($serviceDemoItems as $item)<article class="home-service-card"><div class="home-card-topline"><span class="home-service-icon" aria-hidden="true">{{ $item['icon'] ?? '✦' }}</span><span class="home-featured-badge">Demo</span></div><h3>{{ $item['title'] }}</h3><p>{{ $item['description'] ?? '' }}</p></article>@endforeach @endif</div></div></section>
    @endif

    @if ($productsSection && ($products->isNotEmpty() || ($productDemoItems = $visibleItems($productsSection->settings['items'] ?? [])) !== []))
        <section class="home-section"><div class="container"><div class="home-section-heading"><div><p class="eyebrow">{{ $productsSection->subtitle }}</p><h2>{{ $productsSection->title }}</h2><p>{{ $productsSection->content }}</p></div><a class="home-inline-link" href="{{ route('products.index') }}">Ver produtos <span aria-hidden="true">↗</span></a></div><div class="home-service-grid">@if ($products->isNotEmpty()) @foreach ($products as $product)<article class="home-service-card"><div class="home-card-topline"><span class="home-service-icon" aria-hidden="true">✦</span></div><h3>{{ $product->title }}</h3><p>{{ $product->short_description }}</p><div class="home-card-footer"><span>{{ $product->status->label() }}</span><a href="{{ route('products.show', $product->slug) }}">Conhecer <span aria-hidden="true">↗</span></a></div></article>@endforeach @else @foreach ($productDemoItems as $item)<article class="home-service-card"><div class="home-card-topline"><span class="home-service-icon" aria-hidden="true">✦</span><span class="home-featured-badge">Demo</span></div><h3>{{ $item['title'] }}</h3><p>{{ $item['description'] ?? '' }}</p></article>@endforeach @endif</div></div></section>
    @endif

    @if ($projectsSection && ($featuredProjects->isNotEmpty() || ($projectDemoItems = $visibleItems($projectsSection->settings['items'] ?? [])) !== []))
        <section class="home-section home-section-muted"><div class="container"><div class="home-section-heading"><div><p class="eyebrow">{{ $projectsSection->subtitle }}</p><h2>{{ $projectsSection->title }}</h2><p>{{ $projectsSection->content }}</p></div><a class="home-inline-link" href="{{ route('projects.index') }}">Ver projetos <span aria-hidden="true">↗</span></a></div><div class="home-project-grid">@if ($featuredProjects->isNotEmpty()) @foreach ($featuredProjects as $project)@php($categoryValue = $project->category->value)<a class="home-project-card" href="{{ route('projects.show', $project) }}"><div class="home-project-cover {{ $accentClasses[$project->accent] ?? 'home-project-violet' }}"><span>{{ $categoryLabels[$categoryValue] ?? $categoryValue }}</span><strong aria-hidden="true">◎</strong></div><div class="home-project-body"><p>{{ $project->client }} · {{ $project->year }}</p><h3>{{ $project->title }}</h3><span>{{ $project->summary }}</span><div class="home-stack">@foreach (array_slice($project->stack ?? [], 0, 4) as $technology)<small>{{ $technology }}</small>@endforeach</div></div></a>@endforeach @else @foreach ($projectDemoItems as $item)<article class="home-project-card"><div class="home-project-cover home-project-violet"><span>Demo</span><strong aria-hidden="true">◎</strong></div><div class="home-project-body"><h3>{{ $item['title'] }}</h3><span>{{ $item['description'] ?? '' }}</span></div></article>@endforeach @endif</div></div></section>
    @endif

    @foreach ([['section' => $specialtiesSection, 'items' => $specialtiesSection?->settings['items'] ?? [], 'class' => 'home-section'], ['section' => $processSection, 'items' => $processSection?->settings['items'] ?? [], 'class' => 'home-section home-section-muted'], ['section' => $callsSection, 'items' => $callsSection?->settings['items'] ?? [], 'class' => 'home-cta-section']] as $block)
        @if ($block['section'] && ($items = $visibleItems($block['items'])) !== [])
            <section class="{{ $block['class'] }}"><div class="container"><div class="home-section-heading"><div><p class="eyebrow">{{ $block['section']->subtitle }}</p><h2>{{ $block['section']->title }}</h2><p>{{ $block['section']->content }}</p></div></div><div class="home-values-grid">@foreach ($items as $item)<article class="home-process-card"><span>{{ $item['icon'] ?? ($item['number'] ?? '✦') }}</span><h3>{{ $item['title'] }}</h3><p>{{ $item['description'] ?? $item['text'] ?? '' }}</p>@if (($item['button_label'] ?? null) && ($item['button_url'] ?? null))<a class="button button-secondary button-small" href="{{ $item['button_url'] }}">{{ $item['button_label'] }}</a>@endif</article>@endforeach</div></div></section>
        @endif
    @endforeach

    @if ($indicatorsSection && ($indicators = $visibleItems($indicatorsSection->settings['items'] ?? [])) !== [])
        <section class="home-section"><div class="container"><div class="home-stats" aria-label="Indicadores da Home">@foreach ($indicators as $indicator)<div><strong>{{ $indicator['value'] }}</strong><small>{{ $indicator['title'] }}{{ filled($indicator['description'] ?? null) ? ' — '.$indicator['description'] : '' }}</small></div>@endforeach</div></div></section>
    @endif
@endsection