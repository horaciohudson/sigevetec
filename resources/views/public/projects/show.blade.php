@php
    $category = $project->category;

    $accentClasses = [
        'violet' => 'project-show-accent-violet',
        'cyan' => 'project-show-accent-cyan',
        'emerald' => 'project-show-accent-emerald',
    ];

    $categoryIcons = [
        'desktop' => '▣',
        'web' => '◎',
        'saas' => '☁',
    ];

    $paragraphs = preg_split('/\R{2,}/', $project->description) ?: [];
    $paragraphs = array_values(array_filter(array_map('trim', $paragraphs)));
@endphp

@extends('layouts.public')

@section('title', $project->title . ' — Sigevetec')

@section('content')
    <section class="project-show-hero">
        <div class="container project-show-hero-inner">
            <a class="project-show-back" href="{{ route('projects.index') }}">
                <span aria-hidden="true">←</span>
                Voltar para projetos
            </a>

            <div class="project-show-intro">
                <div class="project-show-copy">
                    <span class="project-show-category">
                        <span aria-hidden="true">{{ $categoryIcons[$category->value] ?? '◎' }}</span>
                        {{ $category->label() }}
                    </span>

                    <h1>{{ $project->title }}</h1>
                    <p class="project-show-summary">{{ $project->summary }}</p>

                    <dl class="project-show-meta">
                        <div>
                            <dt><span aria-hidden="true">◉</span> Contexto cadastrado</dt>
                            <dd>{{ $project->client }}</dd>
                        </div>
                        <div>
                            <dt><span aria-hidden="true">◷</span> Entrega</dt>
                            <dd>{{ $project->year }}</dd>
                        </div>
                        @if ($project->url)
                            <div>
                                <dt>No ar</dt>
                                <dd>
                                    <a href="{{ $project->url }}" target="_blank" rel="noopener noreferrer">
                                        Visitar <span aria-hidden="true">↗</span>
                                    </a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="project-show-visual-wrap">
                    <div class="project-show-visual-glow" aria-hidden="true"></div>
                    <div class="project-show-visual {{ $accentClasses[$project->accent] ?? 'project-show-accent-violet' }}">
                        <div class="project-show-grid" aria-hidden="true"></div>
                        <strong class="project-show-icon" aria-hidden="true">
                            {{ $categoryIcons[$category->value] ?? '◎' }}
                        </strong>
                        <div class="project-show-technologies">
                            <p>Tecnologias</p>
                            <div>
                                @foreach ($project->stack ?? [] as $technology)
                                    <span>{{ $technology }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="project-show-story">
        <div class="container project-show-story-grid">
            <div class="project-show-story-heading">
                <p class="eyebrow">O desafio</p>
                <h2>Como o projeto foi construído.</h2>
                <p>Um resumo do contexto cadastrado, das decisões técnicas e da abordagem utilizada no projeto.</p>
            </div>

            <div class="project-show-story-content">
                @foreach ($paragraphs as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach

                <div class="project-show-facts">
                    <div>
                        <small>Categoria</small>
                        <strong>{{ $category->label() }}</strong>
                    </div>
                    <div>
                        <small>Contexto</small>
                        <strong>{{ $project->client }}</strong>
                    </div>
                    <div>
                        <small>Ano</small>
                        <strong>{{ $project->year }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="project-show-related">
            <div class="container">
                <div class="project-show-related-heading">
                    <div>
                        <p class="eyebrow">Cases relacionados</p>
                        <h2>Outros projetos em {{ mb_strtolower($category->label()) }}.</h2>
                    </div>
                    <a href="{{ route('projects.index', ['category' => $category->value]) }}">Ver todos</a>
                </div>

                <div class="projects-grid">
                    @foreach ($related as $item)
                        <x-public.project-card :project="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="project-show-cta-section">
        <div class="container">
            <div class="project-show-cta">
                <div>
                    <h2>Tem um desafio parecido?</h2>
                    <p>Conte o que precisa resolver e retornamos com os próximos passos em até 1 dia útil.</p>
                </div>
                <x-public.button href="{{ route('contact.create') }}">
                    Começar conversa
                </x-public.button>
            </div>
        </div>
    </section>
@endsection