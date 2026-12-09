<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $client
 * @property ProjectCategory $category
 * @property string $summary
 * @property string $description
 * @property array<int, string> $stack
 * @property string $accent
 * @property int $year
 * @property string|null $url
 * @property bool $is_featured
 */
#[Fillable(['title', 'slug', 'client', 'category', 'summary', 'description', 'stack', 'accent', 'year', 'url', 'is_featured'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProjectCategory::class,
            'stack' => 'array',
            'year' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Limit the query to featured projects.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Order projects from the most recent delivery.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeLatestDelivered(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('id');
    }
}
