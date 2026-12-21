<?php

namespace Database\Factories;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();
        $phone = '98'.fake()->numerify('########');

        return [
            'subject' => 'Website enquiry',
            'name' => $name,
            'phone' => $phone,
            'email' => fake()->safeEmail(),
            'city' => 'Mumbai',
            'fields' => ['Name' => $name, 'Phone' => $phone, 'City' => 'Mumbai', 'Message' => fake()->sentence()],
            'page' => '/contact',
        ];
    }
}
