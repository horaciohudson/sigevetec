<?php

namespace App\Models;

use Database\Factories\PortfolioCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_published
 */
#[Fillable(['name', 'slug', 'description', 'sort_order', 'is_published'])]
class PortfolioCategory extends Model
{
    /** @use HasFactory<PortfolioCategoryFactory> */
    use HasFactory;

    /**
     * @return HasMany<PortfolioItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PortfolioItem::class, 'category_id');
    }

    /**
     * @param  Builder<PortfolioCategory>  $query
     * @return Builder<PortfolioCategory>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<PortfolioCategory>  $query
     * @return Builder<PortfolioCategory>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
