@props(['status'])

@php
    $labels = [
        'available' => 'Disponível',
        'in_development' => 'Em desenvolvimento',
        'planned' => 'Planejado',
    ];

    $classes = [
        'available' => 'product-status-available',
        'in_development' => 'product-status-development',
        'planned' => 'product-status-planned',
    ];
@endphp

<span class="product-status-badge {{ $classes[$status] ?? 'product-status-planned' }}">
    <span class="product-status-dot" aria-hidden="true"></span>
    {{ $labels[$status] ?? $status }}
</span>