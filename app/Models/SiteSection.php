<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['page', 'key', 'title', 'subtitle', 'content', 'image_path', 'image_alt', 'settings', 'sort_order', 'is_enabled'])]
class SiteSection extends Model
{
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @param  Builder<SiteSection>  $query
     * @return Builder<SiteSection>
     */
    public function scopeForPage(Builder $query, string $page): Builder
    {
        return $query->where('page', $page);
    }

    /**
     * @param  Builder<SiteSection>  $query
     * @return Builder<SiteSection>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    /**
     * @param  Builder<SiteSection>  $query
     * @return Builder<SiteSection>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
