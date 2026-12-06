@props(['siteSetting' => null])

<header class="site-header" data-site-header>
    <div class="container header-inner">
        <x-public.logo :site-setting="$siteSetting" />

        <button
            class="menu-toggle"
            type="button"
            aria-expanded="false"
            aria-controls="public-navigation"
            data-menu-toggle
        >
            <span class="sr-only">Abrir menu</span>
            <span class="menu-icon" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </button>

        <nav class="site-navigation" id="public-navigation" aria-label="Navegação principal" data-navigation>
            <a href="{{ route('home') }}">Início</a>
            <a href="{{ route('services.index') }}">Serviços</a>
            <a href="{{ route('projects.index') }}">Projetos</a>
            <a href="{{ route('products.index') }}">Produtos</a>
            <a href="{{ route('about') }}">Sobre</a>
            <a href="{{ route('contact.create') }}">Contato</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Sair</button>
                </form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
            @endauth
        </nav>

        <div class="header-action">
            <x-public.button href="{{ route('contact.create') }}" variant="small">
                Fale com a gente
            </x-public.button>
        </div>
    </div>
</header>