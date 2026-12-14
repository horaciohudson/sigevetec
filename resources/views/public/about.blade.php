@extends('layouts.public')

@section('title', $sections->get('hero')?->title ?: 'Sobre — '.($siteSetting?->displayName() ?: 'Sigevetec'))

@section('content')
    @php
        $hero = $sections->get('hero');
        $history = $sections->get('history');
        $valuesSection = $sections->get('values');
        $specialties = $sections->get('specialties');
        $statistics = $sections->get('statistics');
        $cta = $sections->get('cta');
        $mission = $valuesSection?->settings['mission'] ?? null;
        $vision = $valuesSection?->settings['vision'] ?? null;
        $heroContent = str_replace('Texto alternativo da imagem: Identidade visual da Sigeve Technologies.', '', (string) ($hero?->content ?? ''));
        $visibleItems = static fn (?array $items): array => collect($items ?? [])->filter(fn (array $item): bool => (bool) ($item['is_visible'] ?? true))->sortBy(fn (array $item): int => (int) ($item['sort_order'] ?? 0))->values()->all();
    @endphp

    @if ($hero)
        <section class="about-hero"><div class="container about-hero-grid{{ $hero->image_path ? '' : ' about-hero-grid-no-media' }}"><div class="about-hero-copy"><p class="eyebrow"><span class="eyebrow-dot"></span>{{ $hero->subtitle }}</p><h1>{{ $hero->title }}</h1>@if (filled($heroContent))<p class="about-lead">{{ $heroContent }}</p>@endif @if ($hero->settings['tags'] ?? [])<div class="about-tags" aria-label="Informações institucionais">@foreach ($hero->settings['tags'] as $tag)<span>{{ $tag }}</span>@endforeach</div>@endif @if (($hero->settings['button_label'] ?? null) && ($hero->settings['button_url'] ?? null))<a class="button button-primary" href="{{ $hero->settings['button_url'] }}">{{ $hero->settings['button_label'] }}</a>@endif</div>@if ($hero->image_path || $statistics)<div class="about-hero-side">@if ($hero->image_path)<div class="about-hero-media"><img src="{{ asset('storage/'.$hero->image_path) }}" alt="{{ $hero->image_alt ?: $hero->title }}" loading="lazy"></div>@endif @if ($statistics)<div class="about-stats-grid" aria-label="Estatísticas institucionais">@foreach ($visibleItems($statistics->settings['items'] ?? []) as $item)<div class="about-stat-card"><strong>{{ $item['value'] }}</strong><small>{{ $item['title'] }}{{ filled($item['description'] ?? null) ? ' — '.$item['description'] : '' }}</small></div>@endforeach</div>@endif</div>@endif</div></section>
    @endif

    @if (! $hero && ! $history && ! $valuesSection && ! $specialties && ! $statistics && ! $cta && $timeline->isEmpty() && $values->isEmpty())
        <section class="about-section">
            <div class="container about-section-heading about-centered-heading">
                <p class="eyebrow">Sobre a empresa</p>
                <h1>Conteúdo institucional em configuração.</h1>
                <p>Esta página será preenchida pela equipe administrativa com a história, os valores e as informações oficiais da empresa.</p>
            </div>
        </section>
    @endif

    @if ($history)
        <section class="about-section"><div class="container about-story-grid"><div class="about-story-copy"><div class="about-section-heading"><p class="eyebrow">{{ $history->subtitle }}</p><h2>{{ $history->title }}</h2><p>{{ $history->content }}</p></div>@if ($history->image_path)<img src="{{ asset('storage/'.$history->image_path) }}" alt="{{ $history->image_alt ?: $history->title }}" loading="lazy">@endif @if ($history->settings['points'] ?? [])<ul class="about-check-list">@foreach ($history->settings['points'] as $point)<li><span aria-hidden="true">✓</span>{{ $point }}</li>@endforeach</ul>@endif</div>@if ($timeline->isNotEmpty())<div class="about-timeline" aria-label="Linha do tempo institucional"><span class="about-timeline-line" aria-hidden="true"></span><ol>@foreach ($timeline as $entry)<li><span class="about-timeline-dot" aria-hidden="true">{{ $entry->icon }}</span><p class="about-timeline-year">{{ $entry->period }}</p><h3>{{ $entry->title }}</h3><p>{{ $entry->description }}</p></li>@endforeach</ol></div>@endif</div></section>
    @endif

    @if ($valuesSection && $values->isNotEmpty())
        <section class="about-section about-values-section"><div class="container"><div class="about-section-heading about-centered-heading"><p class="eyebrow">{{ $valuesSection->subtitle }}</p><h2>{{ $valuesSection->title }}</h2></div><div class="about-values-grid">@foreach ($values as $value)<article class="about-value-card"><span class="about-value-symbol" aria-hidden="true">{{ $value->icon }}</span><h3>{{ $value->title }}</h3><p>{{ $value->description }}</p></article>@endforeach</div></div></section>
    @endif

    @if ($mission || $vision)
        <section class="about-section">
            <div class="container about-values-grid">
                @if ($mission)<article class="about-value-card"><span class="about-value-symbol" aria-hidden="true">◎</span><h2>Missão</h2><p>{{ $mission }}</p></article>@endif
                @if ($vision)<article class="about-value-card"><span class="about-value-symbol" aria-hidden="true">✦</span><h2>Visão</h2><p>{{ $vision }}</p></article>@endif
            </div>
        </section>
    @endif

    @if ($specialties)
        @php($items = $visibleItems($specialties->settings['items'] ?? []))
        @if ($items !== [])<section class="about-section"><div class="container"><div class="about-section-heading about-centered-heading"><p class="eyebrow">{{ $specialties->subtitle }}</p><h2>{{ $specialties->title }}</h2></div><div class="about-values-grid">@foreach ($items as $item)<article class="about-value-card"><span class="about-value-symbol" aria-hidden="true">{{ $item['icon'] ?? '✦' }}</span><h3>{{ $item['title'] }}</h3><p>{{ $item['description'] }}</p></article>@endforeach</div></div></section>@endif
    @endif

    @if ($cta)
        <section class="about-cta-section"><div class="container"><div class="about-cta-panel"><div><h2>{{ $cta->title }}</h2><p>{{ $cta->content }}</p></div>@if (($cta->settings['button_label'] ?? null) && ($cta->settings['button_url'] ?? null))<x-public.button href="{{ $cta->settings['button_url'] }}">{{ $cta->settings['button_label'] }}</x-public.button>@endif</div></div></section>
    @endif
@endsection