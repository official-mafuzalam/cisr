<?php

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestActivity>
 */
class RequestActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_id' => ServiceRequest::factory(),
            'user_id' => User::factory(),
            'action' => fake()->randomElement(ActivityAction::cases())->value,
            'note' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }
}
