<?php

namespace Database\Factories;

use App\Enums\ErrorPolicy;
use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pipeline>
 */
class PipelineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->catchPhrase(),
            'description' => fake()->sentence(),
            'owner_id' => User::factory(),
            'on_error' => ErrorPolicy::Halt,
        ];
    }
}
