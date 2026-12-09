<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePortfolioCategoryRequest;
use App\Http\Requests\Admin\UpdatePortfolioCategoryRequest;
use App\Models\PortfolioCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PortfolioCategoryController extends Controller
{
    public function store(StorePortfolioCategoryRequest $request): RedirectResponse
    {
        PortfolioCategory::query()->create($this->attributes($request->validated()));

        return back()->with('success', 'Categoria criada.');
    }

    public function update(UpdatePortfolioCategoryRequest $request, PortfolioCategory $portfolioCategory): RedirectResponse
    {
        $portfolioCategory->update($this->attributes($request->validated(), $portfolioCategory));

        return back()->with('success', 'Categoria atualizada.');
    }

    public function destroy(PortfolioCategory $portfolioCategory): RedirectResponse
    {
        abort_unless(auth()->user()?->hasPermission('portfolio.delete'), 403);

        if ($portfolioCategory->items()->exists()) {
            return back()->withErrors(['category' => 'A categoria possui itens vinculados.']);
        }

        $portfolioCategory->delete();

        return back()->with('success', 'Categoria removida.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?PortfolioCategory $category = null): array
    {
        return [
            ...$validated,
            'slug' => Str::slug($validated['slug'] ?: $validated['name']),
        ];
    }
}
