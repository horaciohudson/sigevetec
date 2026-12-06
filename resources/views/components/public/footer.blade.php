@props(['siteSetting' => null, 'socialLinks' => collect()])

<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-intro">
            <x-public.logo :site-setting="$siteSetting" />
            @if ($siteSetting?->short_description)
                <p>{{ $siteSetting->short_description }}</p>
            @else
                <p>Engenharia de software sob medida para operações que precisam evoluir com clareza, consistência e tecnologia.</p>
            @endif
        </div>

        <div class="footer-column">
            <h2>Navegação</h2>
            <a href="{{ route('home') }}">Início</a>
            <a href="{{ route('services.index') }}">Serviços</a>
            <a href="{{ route('projects.index') }}">Projetos</a>
            <a href="{{ route('about') }}">Sobre nós</a>
            <a href="{{ route('contact.create') }}">Contato</a>
        </div>

        <div class="footer-column footer-contact">
            <h2>Contato</h2>
            @if ($siteSetting?->email)
                <a href="mailto:{{ $siteSetting->email }}">{{ $siteSetting->email }}</a>
            @endif
            @if ($siteSetting?->phone)
                <a href="tel:{{ preg_replace('/\D+/', '', $siteSetting->phone) }}">{{ $siteSetting->phone }}</a>
            @endif
            @if ($siteSetting?->contactAddress())
                <span>{{ $siteSetting->contactAddress() }}</span>
            @endif
            @if ($siteSetting?->business_hours)
                <span>{{ $siteSetting->business_hours }}</span>
            @endif
            @foreach ($socialLinks as $socialLink)
                <a href="{{ $socialLink->url }}" target="_blank" rel="noopener noreferrer">{{ $socialLink->label }}</a>
            @endforeach
        </div>
    </div>

    <div class="container footer-bottom">
        <p>© {{ now()->year }} {{ $siteSetting?->displayName() ?: 'Sigevetec' }}. Todos os direitos reservados.</p>
        <p>Software feito com cuidado no Brasil <span aria-hidden="true">↗</span></p>
    </div>
</footer>