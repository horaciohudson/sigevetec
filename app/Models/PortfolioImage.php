<?php

namespace App\Models;

use Database\Factories\PortfolioImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $portfolio_item_id
 * @property string $disk
 * @property string $path
 * @property string $alt
 * @property string|null $caption
 * @property int $sort_order
 * @property bool $is_cover
 */
#[Fillable(['portfolio_item_id', 'disk', 'path', 'alt', 'caption', 'sort_order', 'is_cover'])]
class PortfolioImage extends Model
{
    /** @use HasFactory<PortfolioImageFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (PortfolioImage $image): void {
            if (! $image->is_cover) {
                return;
            }

            static::query()
                ->where('portfolio_item_id', $image->portfolio_item_id)
                ->whereKeyNot($image->getKey() ?? 0)
                ->where('is_cover', true)
                ->update(['is_cover' => false]);
        });
    }

    /**
     * @return BelongsTo<PortfolioItem, $this>
     */
    public function portfolioItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class);
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_cover' => 'boolean',
        ];
    }
}
