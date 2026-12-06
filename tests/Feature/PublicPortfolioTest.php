<?php

use App\Enums\PortfolioStatus;
use App\Models\PortfolioCategory;
use App\Models\PortfolioImage;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('public products list only published products and published categories', function (): void {
    $publishedCategory = PortfolioCategory::factory()->create(['name' => 'Operação', 'is_published' => true]);
    $hiddenCategory = PortfolioCategory::factory()->create(['name' => 'Interno', 'is_published' => false]);
    $published = PortfolioItem::factory()->published()->create([
        'title' => 'SIGEVE',
        'category_id' => $publishedCategory->id,
        'status' => PortfolioStatus::Available,
    ]);
    PortfolioItem::factory()->published()->create([
        'title' => 'Produto oculto por categoria',
        'category_id' => $hiddenCategory->id,
    ]);
    PortfolioItem::factory()->create(['title' => 'Produto não publicado']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertViewIs('public.products.index')
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->first()->is($published))
        ->assertSeeText('SIGEVE')
        ->assertDontSeeText('Produto não publicado')
        ->assertDontSeeText('Produto oculto por categoria');
});

test('public products support category filters, name search and pagination', function (): void {
    $category = PortfolioCategory::factory()->create(['slug' => 'gestao', 'name' => 'Gestão']);
    PortfolioItem::factory()->count(10)->published()->create(['category_id' => $category->id]);
    PortfolioItem::factory()->published()->create(['title' => 'SIGEVE Financeiro', 'category_id' => $category->id]);

    $this->get(route('products.index', ['categoria' => 'gestao', 'busca' => 'Financeiro']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1
            && $products->perPage() === 9)
        ->assertSeeText('SIGEVE Financeiro');

    $this->get(route('products.index', ['categoria' => 'gestao']))
        ->assertViewHas('products', fn ($products): bool => $products->total() === 11
            && $products->perPage() === 9);
});

test('published product details expose public content, links, gallery and published modules only', function (): void {
    Storage::fake('public');
    $product = PortfolioItem::factory()->published()->create([
        'title' => 'SIGEVE Produto',
        'description' => "Primeiro parágrafo.\n\nSegundo parágrafo.",
        'features' => ['Atendimento', 'Relatórios'],
        'technologies' => ['Laravel', 'Vue'],
        'demo_url' => 'https://demo.example.test',
        'github_url' => 'https://github.com/example/product',
        'documentation_url' => 'https://docs.example.test',
    ]);
    $publishedModule = PortfolioItem::factory()->module($product)->published()->create(['title' => 'Módulo Público']);
    PortfolioItem::factory()->module($product)->create(['title' => 'Módulo Oculto']);
    $image = PortfolioImage::factory()->for($product, 'portfolioItem')->create([
        'path' => 'portfolio/product.webp',
        'alt' => 'Tela principal do produto',
        'caption' => 'Visão geral',
        'is_cover' => true,
    ]);
    Storage::disk('public')->put($image->path, 'image');

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertViewIs('public.products.show')
        ->assertViewHas('product', fn ($loaded): bool => $loaded->is($product)
            && $loaded->children->count() === 1
            && $loaded->children->first()->is($publishedModule))
        ->assertSeeText('SIGEVE Produto')
        ->assertSeeText('Módulo Público')
        ->assertDontSeeText('Módulo Oculto')
        ->assertSee('href="https://demo.example.test"', false)
        ->assertSee('href="https://github.com/example/product"', false)
        ->assertSee('href="https://docs.example.test"', false)
        ->assertSee('alt="Tela principal do produto"', false)
        ->assertSeeText('Visão geral');
});

test('unpublished products and modules are not publicly accessible', function (): void {
    $hiddenProduct = PortfolioItem::factory()->create(['slug' => 'produto-oculto']);
    $publishedProduct = PortfolioItem::factory()->published()->create();
    PortfolioItem::factory()->module($publishedProduct)->create(['slug' => 'modulo-oculto']);

    $this->get(route('products.show', $hiddenProduct->slug))->assertNotFound();
    $this->get(route('products.show', 'modulo-oculto'))->assertNotFound();
});

test('public product pages work for guests and authenticated users', function (): void {
    $product = PortfolioItem::factory()->published()->create();

    $this->get(route('products.index'))->assertOk()->assertSeeText('Produtos');

    $this->actingAs(User::factory()->create())
        ->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSeeText($product->title);
});

test('public navigation exposes the products link', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('products.index').'"', false)
        ->assertSeeText('Produtos');
});

test('products without images and modules render an accessible empty presentation', function (): void {
    $product = PortfolioItem::factory()->published()->create([
        'title' => 'Produto sem mídia',
        'features' => [],
        'technologies' => [],
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeText('Produto sem mídia');

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSeeText('Produto sem mídia')
        ->assertDontSeeText('Módulos do produto')
        ->assertSee('product-show-cover', false);
});
