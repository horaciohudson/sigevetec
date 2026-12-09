<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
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

        return [
            'title' => Str::headline($title),
            'slug' => Str::slug($title),
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraphs(2, true),
            'icon' => fake()->randomElement(['monitor', 'globe', 'cloud', 'database', 'shield', 'workflow']),
            'features' => fake()->randomElements([
                'Arquitetura escalável',
                'Integração com ERPs',
                'Painel administrativo',
                'Relatórios em tempo real',
                'Autenticação segura',
                'Suporte dedicado',
            ], 4),
            'starting_price' => fake()->randomElement([null, 5000, 8000, 12000, 18000]),
            'is_featured' => fake()->boolean(70),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
