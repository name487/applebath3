<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'type' => 'cancel',
            'reason' => 'Ordered by mistake',
            'details' => fake()->sentence(),
            'status' => 'pending',
        ];
    }
}
