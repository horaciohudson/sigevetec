@php
    $categoryLabels = [
        'desktop' => 'Sistema Desktop',
        'web' => 'Site',
        'saas' => 'SaaS',
    ];
@endphp

@extends('layouts.public')

@section('title', 'Projetos — Sigevetec')

@section('content')
    <section class="projects-hero">
        <div class="container projects-hero-inner">
            <div class="projects-hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span> Portfólio</p>
                <h1>Projetos e soluções desenvolvidos com <span class="gradient-text">clareza técnica.</span></h1>
                <p>
                    Conheça projetos cadastrados pela equipe SIGEVETEC, com diferentes
                    abordagens de software, arquitetura e integração.
                </p>
            </div>
            <div class="projects-hero-note">
                <span class="projects-hero-mark" aria-hidden="true">↗</span>
                <span>Uma seleção editorial de trabalhos e soluções desenvolvidos pela empresa.</span>
            </div>
        </div>
    </section>

    <section class="projects-list-section">
        <div class="container">
            <div class="projects-filter-heading">
                <div>
                    <p class="eyebrow">Projetos cadastrados</p>
                    <h2>Explore soluções por tipo de projeto.</h2>
                </div>
                <p>Filtre por tipo de solução para conhecer diferentes experiências técnicas da SIGEVETEC.</p>
            </div>

            <nav class="projects-filters" aria-label="Filtrar projetos por categoria">
                <a href="{{ route('projects.index') }}" class="{{ $activeCategory === null ? 'is-active' : '' }}">Todos</a>
                @foreach ($categories as $category)
                    <a
                        href="{{ route('projects.index', ['category' => $category['value']]) }}"
                        class="{{ $activeCategory === $category['value'] ? 'is-active' : '' }}"
                    >
                        {{ $category['label'] }}
                    </a>
                @endforeach
            </nav>

            @if ($projects->count() > 0)
                <div class="projects-grid">
                    @foreach ($projects as $project)
                        <x-public.project-card :project="$project" />
                    @endforeach
                </div>
            @else
                <div class="projects-empty-state">
                    <span aria-hidden="true">⌂</span>
                    <h2>Nenhum projeto nesta categoria ainda</h2>
                    <p>Escolha outra categoria ou fale com a gente para entender quais soluções podem se aproximar do seu cenário.</p>
                    <a href="{{ route('projects.index') }}">Ver todos os projetos</a>
                </div>
            @endif

            <x-public.pagination :paginator="$projects" />
        </div>
    </section>

    <section class="projects-cta-section">
        <div class="container">
            <div class="projects-cta-panel">
                <div>
                    <h2>Quer conversar sobre uma solução?</h2>
                    <p>Conte o seu cenário e mostramos como podemos estruturar um projeto adequado ao seu momento.</p>
                </div>
                <x-public.button href="{{ route('contact.create') }}">
                    Falar com a equipe
                </x-public.button>
            </div>
        </div>
    </section>
@endsection