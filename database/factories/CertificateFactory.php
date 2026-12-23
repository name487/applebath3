<?php

namespace Database\Factories;

use App\Models\Certificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'ISO '.fake()->numberBetween(9000, 45000).' Certificate',
            'description' => fake()->sentence(),
            'image' => 'images/certificates/sample-1.jpg',
            'pdf' => null,
            'is_active' => true,
            'show_on_home' => true,
            'position' => fake()->numberBetween(1, 20),
        ];
    }
}
