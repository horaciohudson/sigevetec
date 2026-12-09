<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the company landing page.
     */
    public function __invoke(): View
    {
        $sections = Schema::hasTable('site_sections')
            ? SiteSection::query()->forPage('home')->enabled()->ordered()->get()->keyBy('key')
            : collect();

        $services = $this->selectedServices($sections->get('services'));
        $products = $this->selectedProducts($sections->get('products'));
        $projects = $this->selectedProjects($sections->get('projects'));

        return view('public.home', [
            'sections' => $sections,
            'services' => $services,
            'products' => $products,
            'featuredProjects' => $projects,
        ]);
    }

    /**
     * @return Collection<int, Service>
     */
    private function selectedServices(?SiteSection $section): Collection
    {
        if ($section === null) {
            return collect();
        }

        $settings = $this->sectionSettings($section);
        $selectedIds = $settings['selected_ids'] ?? [];
        $ids = is_array($selectedIds)
            ? array_values(array_filter(array_map('intval', $selectedIds)))
            : [];
        $limit = max(0, (int) ($settings['limit'] ?? 0));

        $query = Service::query()->ordered();

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $services = $query->get();

        if ($ids !== []) {
            $services = $services->sortBy(function (Service $service) use ($ids): int {
                $position = array_search($service->getKey(), $ids, true);

                return $position === false ? PHP_INT_MAX : $position;
            })->values();
        }

        return $limit > 0 ? $services->take($limit)->values() : $services;
    }

    /**
     * @return Collection<int, PortfolioItem>
     */
    private function selectedProducts(?SiteSection $section): Collection
    {
        if ($section === null) {
            return collect();
        }

        $settings = $this->sectionSettings($section);
        $selectedIds = $settings['selected_ids'] ?? [];
        $ids = is_array($selectedIds)
            ? array_values(array_filter(array_map('intval', $selectedIds)))
            : [];
        $limit = max(0, (int) ($settings['limit'] ?? 0));
        $query = PortfolioItem::query()
            ->published()
            ->products()
            ->available()
            ->where(function ($query): void {
                $query->whereNull('category_id')->orWhereHas('category', fn ($category) => $category->published());
            })
            ->with(['category:id,name,slug', 'images' => fn ($images) => $images->where('is_cover', true)->orderBy('sort_order')->limit(1)])
            ->orderBy('sort_order')->orderBy('title');

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $products = $query->get();

        if ($ids !== []) {
            $products = $products->sortBy(function (PortfolioItem $item) use ($ids): int {
                $position = array_search($item->getKey(), $ids, true);

                return $position === false ? PHP_INT_MAX : $position;
            })->values();
        }

        return $limit > 0 ? $products->take($limit)->values() : $products;
    }

    /**
     * @return Collection<int, Project>
     */
    private function selectedProjects(?SiteSection $section): Collection
    {
        if ($section === null) {
            return collect();
        }

        $settings = $this->sectionSettings($section);
        $selectedIds = $settings['selected_ids'] ?? [];
        $ids = is_array($selectedIds)
            ? array_values(array_filter(array_map('intval', $selectedIds)))
            : [];
        $limit = max(0, (int) ($settings['limit'] ?? 0));
        $query = Project::query()->latestDelivered();

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $projects = $query->get();

        if ($ids !== []) {
            $projects = $projects->sortBy(function (Project $project) use ($ids): int {
                $position = array_search($project->getKey(), $ids, true);

                return $position === false ? PHP_INT_MAX : $position;
            })->values();
        }

        return $limit > 0 ? $projects->take($limit)->values() : $projects;
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionSettings(SiteSection $section): array
    {
        $settings = $section->getAttribute('settings');

        return is_array($settings) ? $settings : [];
    }
}
