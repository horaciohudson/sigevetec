<?php

namespace App\Models;

use App\Enums\PortfolioItemType;
use App\Enums\PortfolioStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PortfolioItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property int|null $category_id
 * @property PortfolioItemType $type
 * @property string $title
 * @property string $slug
 * @property string $short_description
 * @property string $description
 * @property array<int, string>|null $technologies
 * @property array<int, string>|null $features
 * @property PortfolioStatus $status
 * @property string|null $demo_url
 * @property string|null $github_url
 * @property string|null $documentation_url
 * @property bool $is_published
 * @property CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property int $sort_order
 */
#[Fillable([
    'parent_id',
    'category_id',
    'type',
    'title',
    'slug',
    'short_description',
    'description',
    'technologies',
    'features',
    'status',
    'demo_url',
    'github_url',
    'documentation_url',
    'is_published',
    'published_at',
    'is_featured',
    'sort_order',
])]
class PortfolioItem extends Model
{
    /** @use HasFactory<PortfolioItemFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (PortfolioItem $item): void {
            $item->slug = self::uniqueSlug($item->slug ?: $item->title);
            $item->synchronizePublicationDate();
            $item->assertValidParent();
        });

        static::updating(function (PortfolioItem $item): void {
            if ($item->isDirty('slug') || blank($item->slug)) {
                $item->slug = self::uniqueSlug($item->slug ?: $item->title, $item);
            }

            $item->synchronizePublicationDate();
            $item->assertValidParent();
        });

        static::deleting(function (PortfolioItem $item): void {
            if ($item->children()->exists()) {
                throw new LogicException('A product with linked modules cannot be deleted.');
            }
        });
    }

    /**
     * @return BelongsTo<PortfolioItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<PortfolioItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<PortfolioCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PortfolioCategory::class, 'category_id');
    }

    /**
     * @return HasMany<PortfolioImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class);
    }

    /**
     * @param  Builder<PortfolioItem>  $query
     * @return Builder<PortfolioItem>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<PortfolioItem>  $query
     * @return Builder<PortfolioItem>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @param  Builder<PortfolioItem>  $query
     * @return Builder<PortfolioItem>
     */
    public function scopeProducts(Builder $query): Builder
    {
        return $query->where('type', PortfolioItemType::Product);
    }

    /**
     * @param  Builder<PortfolioItem>  $query
     * @return Builder<PortfolioItem>
     */
    public function scopeModules(Builder $query): Builder
    {
        return $query->where('type', PortfolioItemType::Module);
    }

    /**
     * @param  Builder<PortfolioItem>  $query
     * @return Builder<PortfolioItem>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', PortfolioStatus::Available);
    }

    protected function casts(): array
    {
        return [
            'type' => PortfolioItemType::class,
            'status' => PortfolioStatus::class,
            'technologies' => 'array',
            'features' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    private function assertValidParent(): void
    {
        if ($this->type === PortfolioItemType::Product && $this->parent_id !== null) {
            throw new LogicException('Products cannot have a parent item.');
        }

        if ($this->type !== PortfolioItemType::Module) {
            return;
        }

        if ($this->parent_id === null) {
            throw new LogicException('Modules must belong to a product.');
        }

        $parent = $this->relationLoaded('parent')
            ? $this->parent
            : static::query()->find($this->parent_id);

        if ($parent === null || $parent->type !== PortfolioItemType::Product) {
            throw new LogicException('Modules must belong directly to a product.');
        }
    }

    private function synchronizePublicationDate(): void
    {
        if ($this->is_published && $this->published_at === null) {
            $this->published_at = now();
        }

        if (! $this->is_published) {
            $this->published_at = null;
        }
    }

    private static function uniqueSlug(string $value, ?self $item = null): string
    {
        $base = Str::slug($value) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($item, fn (Builder $query, self $item) => $query->whereKeyNot($item->getKey()))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
