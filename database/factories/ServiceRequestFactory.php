<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Models\Category;
use App\Models\ServiceRequest;
use App\Models\User;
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
            'ticket_no' => 'CIS-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'type' => fake()->randomElement(RequestType::cases())->value,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'requester_id' => User::factory(),
            'category_id' => Category::factory(),
            'department_id' => fn (array $attributes) => Category::query()
                ->findOrFail($attributes['category_id'])
                ->department_id,
            'priority' => fake()->randomElement(Priority::cases())->value,
            'status' => RequestStatus::Pending->value,
            'due_at' => now()->addDay(),
        ];
    }
}
