<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    /**
     * Show the service management list.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Service::class);

        return Inertia::render('admin/Services/Index', [
            'services' => Service::query()->ordered()->get(),
        ]);
    }

    /**
     * Show the form for creating a service.
     */
    public function create(): Response
    {
        Gate::authorize('create', Service::class);

        return Inertia::render('admin/Services/Form', [
            'service' => null,
        ]);
    }

    /**
     * Store a new service.
     */
    public function store(StoreServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        Service::query()->create($this->attributes($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Serviço criado com sucesso.',
        ]);

        return to_route('admin.services.index');
    }

    /**
     * Show the form for editing a service.
     */
    public function edit(Service $service): Response
    {
        Gate::authorize('update', $service);

        return Inertia::render('admin/Services/Form', [
            'service' => $service,
        ]);
    }

    /**
     * Update an existing service.
     */
    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->update($this->attributes($request->validated(), $service));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Serviço atualizado.',
        ]);

        return to_route('admin.services.index');
    }

    /**
     * Remove a service.
     */
    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $service->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Serviço removido.',
        ]);

        return to_route('admin.services.index');
    }

    /**
     * Build the attributes used to persist a service.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?Service $service = null): array
    {
        return [
            ...$validated,
            'slug' => $this->uniqueSlug($validated['slug'] ?: $validated['title'], $service),
            'features' => array_values($validated['features']),
            'starting_price' => $validated['starting_price'] ?: null,
            'is_featured' => (bool) $validated['is_featured'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ];
    }

    /**
     * Generate a unique slug for the service.
     */
    private function uniqueSlug(string $value, ?Service $service = null): string
    {
        $base = Str::slug($value) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (
            Service::query()
                ->where('slug', $slug)
                ->when($service, fn (Builder $query, Service $service) => $query->whereKeyNot($service->getKey()))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
