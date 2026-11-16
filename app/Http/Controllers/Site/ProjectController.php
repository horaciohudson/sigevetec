<?php

namespace App\Http\Controllers\Site;

use App\Enums\ProjectCategory;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Show the portfolio, optionally filtered by category.
     */
    public function index(Request $request): Response
    {
        $category = ProjectCategory::tryFrom($request->string('category')->toString());

        $projects = Project::query()
            ->when($category, fn (Builder $query, ProjectCategory $category) => $query->where('category', $category))
            ->latestDelivered()
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('public/Projects', [
            'projects' => $projects,
            'categories' => ProjectCategory::options(),
            'activeCategory' => $category?->value,
        ]);
    }

    /**
     * Show a single project case study.
     */
    public function show(Project $project): Response
    {
        $related = Project::query()
            ->where('category', $project->category)
            ->whereKeyNot($project->getKey())
            ->latestDelivered()
            ->take(3)
            ->get();

        return Inertia::render('public/ProjectShow', [
            'project' => $project,
            'related' => $related,
        ]);
    }
}
