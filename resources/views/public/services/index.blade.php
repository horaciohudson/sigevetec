@php
    $steps = [
        [
            'symbol' => '▤',
            'title' => 'Diagnóstico',
            'description' => 'Mapeamos o processo atual, as integrações necessárias e o que precisa mudar para o software resolver de verdade.',
        ],
        [
            'symbol' => '</>',
            'title' => 'Construção',
            'description' => 'Entregas a cada duas semanas em ambiente de testes, com acompanhamento direto de quem está desenvolvendo.',
        ],
        [
            'symbol' => '↗',
            'title' => 'Publicação e evolução',
            'description' => 'Implantamos, treinamos a equipe e seguimos evoluindo o sistema com suporte e melhorias contínuas.',
        ],
    ];

    $guarantees = [
        'Escopo definido antes de começar',
        'Código-fonte sob seu domínio',
        'Infraestrutura documentada',
        'Suporte com o time que desenvolveu',
    ];
@endphp

@extends('layouts.public')

@section('title', 'Serviços — Sigevetec')

@section('content')
    <section class="services-hero">
        <div class="container services-hero-inner">
            <div class="services-hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span> Serviços</p>
                <h1>Da modernização do legado ao produto SaaS, com <span class="gradient-text">engenharia aplicada.</span></h1>
                <p>
                    Atuamos com Java, Spring Boot, Delphi, aplicações desktop,
                    plataformas SaaS, APIs e modernização de software. Cada serviço
                    abaixo é administrado pela equipe e adaptado ao seu contexto.
                </p>
                <div class="services-hero-actions">
                    <x-public.button href="{{ route('contact.create') }}">
                        Solicitar proposta
                    </x-public.button>
                    <x-public.button href="{{ route('contact.create') }}" variant="secondary">
                        Tirar uma dúvida
                    </x-public.button>
                </div>
            </div>
            <div class="services-hero-mark" aria-hidden="true">
                <span class="services-hero-orbit orbit-one"></span>
                <span class="services-hero-orbit orbit-two"></span>
                <span class="services-hero-orbit orbit-three"></span>
                <strong>6</strong>
                <small>frentes para<br>tirar ideias do papel</small>
            </div>
        </div>
    </section>

    <section class="services-list-section">
        <div class="container">
            <div class="services-section-heading">
                <div>
                    <p class="eyebrow">O que fazemos</p>
                    <h2>Soluções que acompanham o seu momento.</h2>
                </div>
                <p>As frentes cadastradas refletem nossa experiência em desenvolvimento, integração e evolução de sistemas.</p>
            </div>

            <div class="services-grid">
                @forelse ($services as $service)
                    <x-public.service-card :service="$service" />
                @empty
                    <p class="services-empty-state">Novos serviços serão apresentados em breve.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="services-process-section">
        <div class="container">
            <div class="services-section-heading services-centered-heading">
                <div>
                    <p class="eyebrow">Como entregamos</p>
                    <h2>Modernização com etapas claras.</h2>
                    <p>Do diagnóstico de sistemas Delphi ao desenvolvimento Java/Spring Boot, cada etapa é definida com escopo e responsabilidades claras.</p>
                </div>
            </div>

            <div class="services-process-grid">
                @foreach ($steps as $index => $step)
                    <article class="services-process-card">
                        <div class="services-process-topline">
                            <span class="services-process-icon" aria-hidden="true">{{ $step['symbol'] }}</span>
                            <span>0{{ $index + 1 }}</span>
                        </div>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="services-final-section">
        <div class="container">
            <div class="services-final-panel">
                <div>
                    <h2>Não encontrou exatamente o que precisa?</h2>
                    <p>Também avaliamos cenários de migração, aplicações desktop, APIs, integrações e evolução para SaaS. Converse com a equipe para desenhar o próximo passo.</p>
                </div>
                <ul>
                    @foreach ($guarantees as $guarantee)
                        <li><span aria-hidden="true">✓</span>{{ $guarantee }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection