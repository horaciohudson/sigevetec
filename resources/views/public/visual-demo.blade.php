@extends('layouts.public')

@section('title', 'Camada visual pública — Sigevetec')

@section('content')
    <section class="demo-hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span> Camada visual pública</p>
                <h1>
                    Tecnologia com clareza para
                    <span class="gradient-text">operações que não podem parar.</span>
                </h1>
                <p class="hero-lead">
                    Uma primeira visão do novo SIGEVETEC: uma presença digital
                    escura, elegante e tecnológica, com espaço para boas ideias
                    e decisões mais simples.
                </p>

                <div class="hero-actions">
                    <x-public.button href="{{ route('contact.create') }}">
                        Fale com a gente
                    </x-public.button>
                    <x-public.button href="#visual-language" variant="secondary">
                        Explorar a proposta
                    </x-public.button>
                </div>

                <div class="hero-note">
                    <span class="note-line"></span>
                    <span>Protótipo visual demonstrativo — não representa resultados reais.</span>
                </div>
            </div>

            <div class="software-visual" aria-label="Painel ilustrativo de software" role="img">
                <div class="visual-glow visual-glow-violet" aria-hidden="true"></div>
                <div class="visual-glow visual-glow-cyan" aria-hidden="true"></div>
                <div class="visual-window">
                    <div class="window-bar">
                        <div class="window-dots" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <span class="window-label">operations / overview</span>
                        <span class="window-status"><i></i> online</span>
                    </div>
                    <div class="window-content">
                        <aside class="visual-sidebar">
                            <span class="sidebar-logo"></span>
                            <span class="sidebar-line active"></span>
                            <span class="sidebar-line"></span>
                            <span class="sidebar-line"></span>
                            <span class="sidebar-line short"></span>
                            <span class="sidebar-line"></span>
                        </aside>
                        <div class="visual-dashboard">
                            <div class="dashboard-heading">
                                <div>
                                    <span class="micro-label">VISÃO GERAL</span>
                                    <strong>Fluxo operacional</strong>
                                </div>
                                <span class="dashboard-date">Hoje · 09:41</span>
                            </div>

                            <div class="metric-grid">
                                <div class="metric-card metric-primary">
                                    <span>Eficiência do fluxo</span>
                                    <strong>86<span>%</span></strong>
                                    <div class="metric-bar"><i></i></div>
                                </div>
                                <div class="metric-card">
                                    <span>Processos ativos</span>
                                    <strong>24</strong>
                                    <small>+ 4 esta semana</small>
                                </div>
                            </div>

                            <div class="chart-card">
                                <div class="chart-heading">
                                    <span>Ritmo de entregas</span>
                                    <span class="chart-legend"><i></i> fluxo</span>
                                </div>
                                <div class="chart" aria-hidden="true">
                                    <span class="chart-gridline line-one"></span>
                                    <span class="chart-gridline line-two"></span>
                                    <svg viewBox="0 0 400 120" preserveAspectRatio="none" focusable="false">
                                        <defs>
                                            <linearGradient id="chartFill" x1="0" x2="0" y1="0" y2="1">
                                                <stop offset="0" stop-color="#22d3ee" stop-opacity=".28" />
                                                <stop offset="1" stop-color="#22d3ee" stop-opacity="0" />
                                            </linearGradient>
                                        </defs>
                                        <path class="chart-area" d="M0 104 C35 95 38 82 72 87 S112 70 143 78 S181 51 212 62 S249 73 280 46 S323 53 350 28 S380 36 400 10 V120 H0 Z" />
                                        <path class="chart-line" d="M0 104 C35 95 38 82 72 87 S112 70 143 78 S181 51 212 62 S249 73 280 46 S323 53 350 28 S380 36 400 10" />
                                    </svg>
                                </div>
                            </div>

                            <div class="dashboard-footer">
                                <span class="footer-pill"><i></i> Sistema estável</span>
                                <span class="footer-bars"><i></i><i></i><i></i><i></i><i></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="language-section" id="visual-language">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">Direção visual</p>
                <h2>Uma base para comunicar confiança, movimento e precisão.</h2>
                <p>
                    A composição combina o contraste elegante da referência com
                    a energia tecnológica que já pertence ao SIGEVETEC.
                </p>
            </div>

            <div class="principle-grid">
                <article class="principle-card">
                    <span class="card-index">01</span>
                    <div class="principle-icon icon-gradient" aria-hidden="true">✦</div>
                    <h3>Clareza em primeiro lugar</h3>
                    <p>Hierarquia objetiva, textos diretos e espaço para cada decisão visual respirar.</p>
                </article>
                <article class="principle-card">
                    <span class="card-index">02</span>
                    <div class="principle-icon icon-green" aria-hidden="true">◒</div>
                    <h3>Tecnologia com assinatura</h3>
                    <p>Gradientes pontuais e verde institucional criam reconhecimento sem excesso de efeitos.</p>
                </article>
                <article class="principle-card">
                    <span class="card-index">03</span>
                    <div class="principle-icon icon-cyan" aria-hidden="true">↗</div>
                    <h3>Pronto para evoluir</h3>
                    <p>Uma base modular para páginas, cases e conteúdos que crescerão com o produto.</p>
                </article>
            </div>
        </div>
    </section>
@endsection