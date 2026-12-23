<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'project',
            'title' => fake()->sentence(3),
            'location' => fake()->city(),
            'summary' => fake()->sentence(),
            'image' => 'images/banners/spa.webp',
            'is_active' => true,
            'show_on_home' => true,
            'position' => fake()->numberBetween(1, 20),
        ];
    }

    /**
     * A news item with a date.
     */
    public function news(): static
    {
        return $this->state(fn (): array => ['type' => 'news', 'location' => null, 'published_on' => fake()->dateTimeBetween('-1 year')]);
    }
}
