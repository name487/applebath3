<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $details = [
            'name' => fake()->name(),
            'phone' => '98'.fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pin' => '400058',
        ];

        return [
            'reference' => 'ABT-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            ...$details,
            'details' => $details,
            'items' => [['id' => 'rio', 'name' => 'Rio', 'options' => 'A1', 'qty' => 1, 'price' => 100000]],
            'bill' => ['subtotal' => 100000, 'code' => '', 'discount' => 0, 'rate' => 18, 'included' => false, 'gst' => 18000, 'total' => 118000],
            'total' => 118000,
        ];
    }
}
