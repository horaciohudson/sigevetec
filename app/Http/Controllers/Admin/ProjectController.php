<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Show the project management list.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $category = ProjectCategory::tryFrom($request->string('category')->toString());
        $search = trim($request->string('search')->toString());

        $projects = Project::query()
            ->when($category, fn (Builder $query, ProjectCategory $category) => $query->where('category', $category))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('client', 'like', "%{$search}%");
                });
            })
            ->latestDelivered()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Projects/Index', [
            'projects' => $projects,
            'categories' => ProjectCategory::options(),
            'filters' => [
                'category' => $category?->value,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a project.
     */
    public function create(): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('admin/Projects/Form', [
            'project' => null,
            'categories' => ProjectCategory::options(),
        ]);
    }

    /**
     * Store a new project.
     */
    public function store(StoreProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $project = Project::query()->create($this->attributes($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Projeto criado com sucesso.',
        ]);

        return to_route('admin.projects.index');
    }

    /**
     * Show the form for editing a project.
     */
    public function edit(Project $project): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('admin/Projects/Form', [
            'project' => $project,
            'categories' => ProjectCategory::options(),
        ]);
    }

    /**
     * Update an existing project.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update($this->attributes($request->validated(), $project));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Projeto atualizado.',
        ]);

        return to_route('admin.projects.index');
    }

    /**
     * Remove a project.
     */
    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Projeto removido.',
        ]);

        return to_route('admin.projects.index');
    }

    /**
     * Build the attributes used to persist a project.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?Project $project = null): array
    {
        $category = ProjectCategory::from($validated['category']);

        return [
            ...$validated,
            'slug' => $this->uniqueSlug($validated['slug'] ?: $validated['title'], $project),
            'accent' => $category->accent(),
            'is_featured' => (bool) $validated['is_featured'],
        ];
    }

    /**
     * Generate a unique slug for the project.
     */
    private function uniqueSlug(string $value, ?Project $project = null): string
    {
        $base = Str::slug($value) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (
            Project::query()
                ->where('slug', $slug)
                ->when($project, fn (Builder $query, Project $project) => $query->whereKeyNot($project->getKey()))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
