<?php

namespace Database\Factories;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement([
            ContactStatus::New,
            ContactStatus::New,
            ContactStatus::Read,
            ContactStatus::InProgress,
            ContactStatus::Replied,
            ContactStatus::Archived,
        ]);

        return [
            'name' => fake()->name(),
            'subject' => fake()->sentence(4),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'company' => fake()->optional()->company(),
            'service_interest' => fake()->randomElement([
                'Sistema Desktop',
                'Site Institucional',
                'Plataforma SaaS',
                'Integração de sistemas',
            ]),
            'budget' => fake()->randomElement(['Até R$ 10 mil', 'R$ 10 mil a R$ 30 mil', 'Acima de R$ 30 mil']),
            'message' => fake()->paragraph(4),
            'status' => $status,
            'replied_at' => $status === ContactStatus::Replied ? fake()->dateTimeBetween('-10 days') : null,
        ];
    }

    /**
     * Indicate that the message is new.
     */
    public function unread(): static
    {
        return $this->state(fn (): array => [
            'status' => ContactStatus::New,
            'replied_at' => null,
        ]);
    }
}
