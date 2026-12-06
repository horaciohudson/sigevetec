<?php

namespace Database\Factories;

use App\Enums\PortfolioItemType;
use App\Enums\PortfolioStatus;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortfolioItem>
 */
class PortfolioItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => PortfolioItemType::Product,
            'title' => fake()->unique()->words(3, true),
            'slug' => fn (array $attributes): string => Str::slug($attributes['title']),
            'short_description' => fake()->sentence(10),
            'description' => fake()->paragraphs(2, true),
            'technologies' => ['Laravel', 'Vue', 'PostgreSQL'],
            'features' => ['Gestão centralizada', 'Relatórios operacionais'],
            'status' => PortfolioStatus::Planned,
            'demo_url' => null,
            'github_url' => null,
            'documentation_url' => null,
            'is_published' => false,
            'published_at' => null,
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }

    public function module(PortfolioItem $parent): static
    {
        return $this->state(fn (): array => [
            'type' => PortfolioItemType::Module,
            'parent_id' => $parent->getKey(),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'is_featured' => true,
        ]);
    }
}
