@props(['service'])

@php
    $icons = [
        'monitor' => '▣',
        'globe' => '◎',
        'cloud' => '☁',
        'database' => '◈',
        'shield' => '◇',
        'workflow' => '↗',
    ];

    $price = $service->starting_price
        ? 'R$ ' . number_format($service->starting_price, 0, ',', '.')
        : 'Sob consulta';
@endphp

<article class="service-card">
    <div class="service-card-glow" aria-hidden="true"></div>

    <div class="service-card-topline">
        <span class="service-card-icon" aria-hidden="true">
            {{ $icons[$service->icon] ?? '✦' }}
        </span>
        @if ($service->is_featured)
            <span class="service-card-badge">Mais procurado</span>
        @endif
    </div>

    <h2>{{ $service->title }}</h2>
    <p class="service-card-tagline">{{ $service->tagline }}</p>

    @if (count($service->features ?? []) > 0)
        <ul class="service-card-features">
            @foreach ($service->features as $feature)
                <li><span aria-hidden="true">✓</span>{{ $feature }}</li>
            @endforeach
        </ul>
    @endif

    <div class="service-card-footer">
        <div>
            <span class="service-card-price-label">A partir de</span>
            <strong>{{ $price }}</strong>
        </div>
        <a href="{{ route('contact.create', ['servico' => $service->title]) }}">
            Solicitar proposta <span aria-hidden="true">↗</span>
        </a>
    </div>
</article>