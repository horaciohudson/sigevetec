<?php

namespace Database\Factories;

use App\Enums\ProjectCategory;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $words = fake()->unique()->words(3, true);
        $title = is_string($words) ? $words : implode(' ', $words);
        $category = fake()->randomElement(ProjectCategory::cases());

        return [
            'title' => Str::headline($title),
            'slug' => Str::slug($title),
            'client' => fake()->company(),
            'category' => $category,
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'stack' => fake()->randomElements(
                ['Laravel', 'Vue', 'PostgreSQL', 'Electron', '.NET', 'React', 'AWS', 'Docker'],
                4,
            ),
            'accent' => $category->accent(),
            'year' => fake()->numberBetween(2020, 2026),
            'url' => fake()->boolean(40) ? fake()->url() : null,
            'is_featured' => fake()->boolean(60),
        ];
    }

    /**
     * Indicate that the project was delivered in a given category.
     */
    public function category(ProjectCategory $category): static
    {
        return $this->state(fn (): array => [
            'category' => $category,
            'accent' => $category->accent(),
        ]);
    }
}
