<?php

namespace Database\Factories;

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
        return [
            'name' => fake()->name(),
            'phone' => fake()->numerify('+359 88# ### ###'),
            'email' => fake()->safeEmail(),
            'doctor' => fake()->randomElement(array_keys(config('clinic.doctors'))),
            'message' => fake()->paragraph(),
            'handled_at' => null,
        ];
    }

    public function handled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'handled_at' => now(),
        ]);
    }
}
