<?php

namespace Database\Factories;

use App\Enums\NodeType;
use App\Models\Pipeline;
use App\Models\PipelineNode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PipelineNode>
 */
class PipelineNodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pipeline_id' => Pipeline::factory(),
            'sort_order' => 0,
            'type' => NodeType::Transform,
            'config' => ['field' => 'name', 'operation' => 'uppercase'],
        ];
    }
}
