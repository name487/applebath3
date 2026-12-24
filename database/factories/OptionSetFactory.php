<?php

namespace Database\Factories;

use App\Models\OptionSet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OptionSet>
 */
class OptionSetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => ucfirst($name),
            'display_name' => ucfirst($name),
            'layout' => 'list',
            'options' => [
                ['name' => 'Standard', 'box' => null, 'price' => 0, 'features' => ['One']],
                ['name' => 'Deluxe', 'box' => null, 'price' => 1, 'features' => ['One', 'Two']],
            ],
            'position' => 9,
        ];
    }
}
