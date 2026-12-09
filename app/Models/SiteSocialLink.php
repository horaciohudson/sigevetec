<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['platform', 'label', 'url', 'icon', 'sort_order', 'is_visible'])]
class SiteSocialLink extends Model
{
    /**
     * @param  Builder<SiteSocialLink>  $query
     * @return Builder<SiteSocialLink>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * @param  Builder<SiteSocialLink>  $query
     * @return Builder<SiteSocialLink>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('label');
    }
}
