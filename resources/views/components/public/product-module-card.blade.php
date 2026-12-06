@props(['module'])

@php
    $cover = $module->images->first();
    $coverUrl = $cover ? Storage::disk($cover->disk)->url($cover->path) : null;
@endphp

<article class="product-module-card">
    @if ($coverUrl)
        <img src="{{ $coverUrl }}" alt="{{ $cover->alt }}" loading="lazy">
    @else
        <div class="product-module-placeholder" aria-hidden="true">◈</div>
    @endif
    <div>
        <div class="product-module-heading"><h3>{{ $module->title }}</h3><x-public.product-status-badge :status="$module->status->value" /></div>
        <p>{{ $module->short_description }}</p>
    </div>
</article>