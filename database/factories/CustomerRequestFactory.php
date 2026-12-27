<?php

namespace Database\Factories;

use App\Models\CustomerRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerRequest>
 */
class CustomerRequestFactory extends Factory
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
            'email' => fake()->safeEmail(),
            'work_type' => fake()->randomElement(array_keys(CustomerRequest::WORK_TYPES)),
            'message' => fake()->paragraph(),
            'status' => 'nuova',
            'privacy_accepted_at' => now(),
        ];
    }
}
