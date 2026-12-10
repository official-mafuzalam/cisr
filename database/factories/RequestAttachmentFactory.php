<?php

namespace Database\Factories;

use App\Models\RequestAttachment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestAttachment>
 */
class RequestAttachmentFactory extends Factory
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
            'uploaded_by' => User::factory(),
            'path' => fake()->uuid().'.pdf',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size_kb' => fake()->numberBetween(1, 5120),
        ];
    }
}
