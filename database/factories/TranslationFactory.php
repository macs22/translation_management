<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Translation>
 */
class TranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => str_replace(' ', '.', $this->faker->unique()->words(2, true)),
            'locale' => $this->faker->randomElement(['en', 'fr', 'es', 'de', 'it']),
            'value' => $this->faker->sentence(),
        ];
    }
}
