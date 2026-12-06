<?php

namespace Database\Factories;

use App\Models\PortfolioImage;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioImage>
 */
class PortfolioImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'portfolio_item_id' => PortfolioItem::factory(),
            'disk' => 'public',
            'path' => 'portfolio/'.fake()->uuid().'.webp',
            'alt' => fake()->sentence(5),
            'caption' => fake()->optional()->sentence(),
            'sort_order' => fake()->numberBetween(0, 5),
            'is_cover' => false,
        ];
    }

    public function cover(): static
    {
        return $this->state(fn (): array => [
            'is_cover' => true,
        ]);
    }
}
