<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PortfolioItemType;
use App\Enums\PortfolioStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePortfolioImageRequest;
use App\Http\Requests\Admin\StorePortfolioItemRequest;
use App\Http\Requests\Admin\UpdatePortfolioItemRequest;
use App\Models\PortfolioCategory;
use App\Models\PortfolioImage;
use App\Models\PortfolioItem;
use App\Services\PortfolioImageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class PortfolioController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PortfolioItem::class);

        $type = PortfolioItemType::tryFrom($request->string('type')->toString());
        $status = PortfolioStatus::tryFrom($request->string('status')->toString());
        $published = $request->string('published')->toString();
        $search = trim($request->string('search')->toString());

        $items = PortfolioItem::query()
            ->with(['parent:id,title', 'category:id,name'])
            ->when($type, fn (Builder $query, PortfolioItemType $type) => $query->where('type', $type))
            ->when($status, fn (Builder $query, PortfolioStatus $status) => $query->where('status', $status))
            ->when(in_array($published, ['0', '1'], true), fn (Builder $query) => $query->where('is_published', $published === '1'))
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Portfolio/Index', [
            'items' => $items,
            'categories' => PortfolioCategory::query()->ordered()->get(['id', 'name', 'slug', 'sort_order', 'is_published']),
            'products' => PortfolioItem::query()->products()->orderBy('title')->get(['id', 'title', 'slug']),
            'types' => PortfolioItemType::options(),
            'statuses' => PortfolioStatus::options(),
            'filters' => [
                'type' => $type?->value,
                'status' => $status?->value,
                'published' => $published,
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', PortfolioItem::class);

        return Inertia::render('admin/Portfolio/Form', $this->formProps());
    }

    public function store(StorePortfolioItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', PortfolioItem::class);

        PortfolioItem::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Item de portfólio criado.']);

        return to_route('admin.portfolio.index');
    }

    public function edit(PortfolioItem $portfolioItem): Response
    {
        Gate::authorize('update', $portfolioItem);

        return Inertia::render('admin/Portfolio/Form', $this->formProps($portfolioItem));
    }

    public function update(UpdatePortfolioItemRequest $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        Gate::authorize('update', $portfolioItem);
        $portfolioItem->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Item de portfólio atualizado.']);

        return to_route('admin.portfolio.index');
    }

    public function destroy(PortfolioItem $portfolioItem): RedirectResponse
    {
        Gate::authorize('delete', $portfolioItem);

        try {
            $portfolioItem->delete();
        } catch (LogicException $exception) {
            return to_route('admin.portfolio.index')->withErrors(['portfolio' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Item de portfólio removido.']);

        return to_route('admin.portfolio.index');
    }

    public function togglePublished(PortfolioItem $portfolioItem): RedirectResponse
    {
        Gate::authorize('publish', $portfolioItem);
        $portfolioItem->update(['is_published' => ! $portfolioItem->is_published]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $portfolioItem->is_published ? 'Item publicado.' : 'Item despublicado.',
        ]);

        return to_route('admin.portfolio.index');
    }

    public function storeImage(
        StorePortfolioImageRequest $request,
        PortfolioItem $portfolioItem,
        PortfolioImageService $images,
    ): RedirectResponse {
        $data = $request->validated();
        $images->store(
            $portfolioItem,
            $data['image'],
            $data['alt'],
            $data['caption'] ?? null,
            $data['sort_order'] ?? 0,
            $data['is_cover'] ?? false,
        );

        return back()->with('success', 'Imagem adicionada.');
    }

    public function destroyImage(PortfolioImage $portfolioImage, PortfolioImageService $images): RedirectResponse
    {
        Gate::authorize('manageImages', $portfolioImage->portfolioItem);
        $images->delete($portfolioImage);

        return back()->with('success', 'Imagem removida.');
    }

    public function coverImage(PortfolioImage $portfolioImage, PortfolioImageService $images): RedirectResponse
    {
        Gate::authorize('manageImages', $portfolioImage->portfolioItem);
        $images->setCover($portfolioImage);

        return back()->with('success', 'Imagem de capa definida.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?PortfolioItem $item = null): array
    {
        return [
            'item' => $item?->load(['images', 'category', 'parent']),
            'categories' => PortfolioCategory::query()->ordered()->get(['id', 'name']),
            'products' => PortfolioItem::query()->products()->orderBy('title')->get(['id', 'title', 'slug']),
            'types' => PortfolioItemType::options(),
            'statuses' => PortfolioStatus::options(),
        ];
    }
}
