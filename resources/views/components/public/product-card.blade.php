@props(['product'])

@php
    $cover = $product->images->first();
    $coverUrl = $cover ? Storage::disk($cover->disk)->url($cover->path) : null;
@endphp

<article class="product-card">
    <a href="{{ route('products.show', $product) }}" class="product-card-media {{ $coverUrl ? 'product-card-media-image' : '' }}">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="{{ $cover->alt }}" loading="lazy">
        @else
            <span class="product-card-placeholder" aria-hidden="true">✦</span>
        @endif
        <span class="product-card-category">{{ $product->category?->name ?? 'Produto SIGEVETEC' }}</span>
    </a>
    <div class="product-card-body">
        <div class="product-card-topline">
            <x-public.product-status-badge :status="$product->status->value" />
            @if ($product->is_featured)<span class="product-featured-label">Destaque</span>@endif
        </div>
        <h2><a href="{{ route('products.show', $product) }}">{{ $product->title }}</a></h2>
        <p>{{ $product->short_description }}</p>
        <div class="product-card-footer">
            <span>{{ $product->published_modules_count }} {{ $product->published_modules_count === 1 ? 'módulo publicado' : 'módulos publicados' }}</span>
            <a href="{{ route('products.show', $product) }}">Conhecer produto <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</article>