@extends('layouts.public')

@section('title', 'Produtos — Sigevetec')
@section('meta_description', 'Conheça os sistemas e soluções desenvolvidos pela SIGEVETEC para transformar processos, simplificar operações e ampliar possibilidades.')
@section('og_title', 'Nossos Produtos — Sigevetec')
@section('og_description', 'Sistemas e soluções desenvolvidos pela SIGEVETEC.')

@section('content')
    <section class="products-hero">
        <div class="container products-hero-inner">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot"></span> Produtos</p>
                <h1>Nossos <span class="gradient-text">Produtos.</span></h1>
                <p>Conheça os sistemas e soluções desenvolvidos pela SIGEVETEC para transformar processos, simplificar operações e ampliar possibilidades.</p>
            </div>
            <div class="products-hero-mark" aria-hidden="true"><strong>∞</strong><small>soluções<br>que evoluem</small></div>
        </div>
    </section>

    <section class="products-list-section">
        <div class="container">
            <div class="products-filter-heading"><div><p class="eyebrow">Ecossistema SIGEVETEC</p><h2>Soluções para transformar a operação.</h2></div><p>Explore produtos próprios e conheça os módulos que ampliam cada ecossistema.</p></div>
            <form class="products-filters" method="GET" action="{{ route('products.index') }}">
                <label class="products-search"><span class="sr-only">Buscar produto</span><input type="search" name="busca" value="{{ $search }}" placeholder="Buscar por nome..."></label>
                <select name="categoria" aria-label="Filtrar por categoria"><option value="">Todas as categorias</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($activeCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select>
                <button class="button button-secondary button-small" type="submit">Filtrar</button>
                @if ($search || $activeCategory)<a class="products-clear-filter" href="{{ route('products.index') }}">Limpar</a>@endif
            </form>
            @if ($products->count())
                <div class="products-grid">@foreach ($products as $product)<x-public.product-card :product="$product" />@endforeach</div>
            @else
                <div class="products-empty-state"><span aria-hidden="true">✦</span><h2>{{ $search || $activeCategory ? 'Nenhum resultado encontrado' : 'Nenhum produto cadastrado' }}</h2><p>{{ $search || $activeCategory ? 'Tente ajustar os filtros ou conhecer todos os produtos.' : 'Novos produtos serão apresentados em breve.' }}</p><a href="{{ route('contact.create') }}">Falar com a equipe</a></div>
            @endif
            <x-public.pagination :paginator="$products" />
        </div>
    </section>
@endsection