<?php

namespace App\Http\Controllers\Site;

use App\Enums\PortfolioItemType;
use App\Models\PortfolioCategory;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController
{
    public function index(Request $request): View
    {
        $categorySlug = trim($request->string('categoria')->toString());
        $search = trim($request->string('busca')->toString());

        $products = PortfolioItem::query()
            ->published()
            ->products()
            ->where(function (Builder $query): void {
                $query->whereNull('category_id')
                    ->orWhereHas('category', fn (Builder $category): Builder => $category->published());
            })
            ->when($categorySlug !== '', fn (Builder $query) => $query->whereHas(
                'category',
                fn (Builder $category): Builder => $category->published()->where('slug', $categorySlug),
            ))
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->with([
                'category:id,name,slug',
                'images' => fn ($images) => $images->where('is_cover', true)->orderBy('sort_order')->limit(1),
            ])
            ->withCount(['children as published_modules_count' => fn (Builder $modules): Builder => $modules->where('is_published', true)])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(9)
            ->withQueryString();

        return view('public.products.index', [
            'products' => $products,
            'categories' => PortfolioCategory::query()->published()->ordered()->get(['name', 'slug']),
            'activeCategory' => $categorySlug !== '' ? $categorySlug : null,
            'search' => $search,
        ]);
    }

    public function show(PortfolioItem $portfolioItem): View
    {
        abort_unless($portfolioItem->type === PortfolioItemType::Product && $portfolioItem->is_published, 404);

        if ($portfolioItem->category !== null && ! $portfolioItem->category->is_published) {
            abort(404);
        }

        $portfolioItem->load([
            'category:id,name,slug',
            'images' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'),
            'children' => fn ($modules) => $modules
                ->published()
                ->with(['images' => fn ($images) => $images->where('is_cover', true)->orderBy('sort_order')->limit(1)])
                ->orderBy('sort_order')
                ->orderBy('title'),
        ]);

        return view('public.products.show', [
            'product' => $portfolioItem,
        ]);
    }
}
