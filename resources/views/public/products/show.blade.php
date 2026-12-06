@php
    $cover = $product->images->firstWhere('is_cover', true) ?? $product->images->first();
    $coverUrl = $cover ? Storage::disk($cover->disk)->url($cover->path) : null;
    $paragraphs = preg_split('/\R{2,}/', $product->description) ?: [];
    $paragraphs = array_values(array_filter(array_map('trim', $paragraphs)));
@endphp

@extends('layouts.public')

@section('title', $product->title . ' — Produtos Sigevetec')
@section('meta_description', $product->short_description)
@section('og_title', $product->title . ' — Sigevetec')
@section('og_description', $product->short_description)

@section('content')
    <section class="product-show-hero">
        <div class="container">
            <a class="product-show-back" href="{{ route('products.index') }}"><span aria-hidden="true">←</span> Voltar para produtos</a>
            <div class="product-show-grid">
                <div class="product-show-copy"><div class="product-show-badges">@if ($product->category)<span class="product-category-label">{{ $product->category->name }}</span>@endif<x-public.product-status-badge :status="$product->status->value" /></div><h1>{{ $product->title }}</h1><p class="product-show-summary">{{ $product->short_description }}</p><div class="product-external-links">@if ($product->demo_url)<a class="button button-primary button-small" href="{{ $product->demo_url }}" target="_blank" rel="noopener noreferrer">Demonstração ↗</a>@endif @if ($product->github_url)<a class="button button-secondary button-small" href="{{ $product->github_url }}" target="_blank" rel="noopener noreferrer">GitHub ↗</a>@endif @if ($product->documentation_url)<a class="button button-secondary button-small" href="{{ $product->documentation_url }}" target="_blank" rel="noopener noreferrer">Documentação ↗</a>@endif</div></div>
                <div class="product-show-cover">@if ($coverUrl)<img src="{{ $coverUrl }}" alt="{{ $cover->alt }}">@else<span aria-hidden="true">✦</span>@endif</div>
            </div>
        </div>
    </section>
    <section class="product-show-content"><div class="container product-content-grid"><main><p class="eyebrow">Sobre o produto</p><h2>Construído para evoluir com a operação.</h2>@foreach ($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach @if (count($product->features ?? []))<div class="product-feature-block"><h3>Funcionalidades</h3><ul>@foreach ($product->features as $feature)<li><span aria-hidden="true">✓</span>{{ $feature }}</li>@endforeach</ul></div>@endif</main><aside><div class="product-tech-card"><h3>Tecnologias</h3><div class="product-tech-list">@forelse ($product->technologies ?? [] as $technology)<span>{{ $technology }}</span>@empty<p>Informações em breve.</p>@endforelse</div></div></aside></div></section>
    @if ($product->children->isNotEmpty())<section class="product-modules-section"><div class="container"><p class="eyebrow">Ecossistema</p><h2>Módulos do produto</h2><p class="product-section-intro">Expanda as possibilidades com módulos criados para trabalhar em conjunto.</p><div class="product-modules-grid">@foreach ($product->children as $module)<x-public.product-module-card :module="$module" />@endforeach</div></div></section>@endif
    @if ($product->images->isNotEmpty())<section class="product-gallery-section"><div class="container"><p class="eyebrow">Galeria</p><h2>Por dentro do produto</h2><div class="product-gallery">@foreach ($product->images as $image)<figure><img src="{{ Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt }}" loading="lazy">@if ($image->caption)<figcaption>{{ $image->caption }}</figcaption>@endif</figure>@endforeach</div></div></section>@endif
@endsection