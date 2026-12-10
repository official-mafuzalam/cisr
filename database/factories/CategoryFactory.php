<?php

namespace Database\Factories;

use App\Enums\CategoryType;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => fake()->randomElement(CategoryType::cases())->value,
            'default_priority' => fake()->randomElement(Priority::cases())->value,
            'sla_hours' => fake()->numberBetween(4, 120),
            'is_active' => true,
        ];
    }
}
