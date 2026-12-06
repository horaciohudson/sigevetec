<?php

namespace App\Http\Controllers\Site;

use App\Enums\ProjectCategory;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Show the portfolio, optionally filtered by category.
     */
    public function index(Request $request): View
    {
        $category = ProjectCategory::tryFrom($request->string('category')->toString());

        $projects = Project::query()
            ->when($category, fn (Builder $query, ProjectCategory $category) => $query->where('category', $category))
            ->latestDelivered()
            ->paginate(9)
            ->withQueryString();

        return view('public.projects.index', [
            'projects' => $projects,
            'categories' => ProjectCategory::options(),
            'activeCategory' => $category?->value,
        ]);
    }

    /**
     * Show a single project case study.
     */
    public function show(Project $project): View
    {
        $related = Project::query()
            ->where('category', $project->category)
            ->whereKeyNot($project->getKey())
            ->latestDelivered()
            ->take(3)
            ->get();

        return view('public.projects.show', [
            'project' => $project,
            'related' => $related,
        ]);
    }
}
