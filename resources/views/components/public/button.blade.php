@props([
    'href' => null,
    'variant' => 'primary',
    'external' => false,
])

@php
    $classes = 'button button-' . $variant;
    $attributes = $attributes->class($classes);

    if ($external) {
        $attributes = $attributes->merge([
            'target' => '_blank',
            'rel' => 'noopener noreferrer',
        ]);
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes }}>
        <span>{{ $slot }}</span>
        @if ($variant !== 'text')
            <span class="button-arrow" aria-hidden="true">↗</span>
        @endif
    </a>
@else
    <button type="button" {{ $attributes }}>
        <span>{{ $slot }}</span>
        @if ($variant !== 'text')
            <span class="button-arrow" aria-hidden="true">↗</span>
        @endif
    </button>
@endif