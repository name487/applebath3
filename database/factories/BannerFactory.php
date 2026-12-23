<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->words(2, true),
            'heading' => fake()->sentence(4),
            'text' => fake()->sentence(),
            'button_text' => 'Shop Now',
            'button_link' => '/products',
            'image' => 'images/banners/hero-1.webp',
            'is_active' => true,
            'position' => fake()->numberBetween(1, 20),
        ];
    }
}
