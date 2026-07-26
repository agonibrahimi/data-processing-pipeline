<?php

namespace Tests\Feature\Pipelines;

use App\Models\Pipeline;
use App\Models\PipelineNode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PipelineCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'My pipeline',
            'description' => 'Test pipeline',
            'on_error' => 'halt',
            'nodes' => [
                ['type' => 'import', 'config' => ['source' => 'file', 'path' => 'demo/users.json']],
                ['type' => 'transform', 'config' => ['field' => 'name', 'operation' => 'uppercase']],
                ['type' => 'export', 'config' => ['destination' => 'file', 'path' => 'demo/out.json']],
            ],
        ];
    }

    public function test_guests_cannot_access_pipeline_endpoints(): void
    {
        $this->getJson('/api/pipeline/all')->assertUnauthorized();
        $this->postJson('/api/pipelines', $this->validPayload())->assertUnauthorized();
    }

    public function test_a_pipeline_can_be_created_with_ordered_nodes(): void
    {
        $this->actingAsUser();

        $response = $this->postJson('/api/pipelines', $this->validPayload());

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'My pipeline')
            ->assertJsonPath('data.on_error', 'halt')
            ->assertJsonCount(3, 'data.nodes')
            ->assertJsonPath('data.nodes.0.type', 'import')
            ->assertJsonPath('data.nodes.0.sort_order', 0)
            ->assertJsonPath('data.nodes.2.type', 'export')
            ->assertJsonPath('data.nodes.2.sort_order', 2);

        $this->assertDatabaseCount('pipelines', 1);
        $this->assertDatabaseCount('pipeline_nodes', 3);
    }

    public function test_pipeline_creation_validates_input(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/pipelines', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'nodes']);

        $this->postJson('/api/pipelines', [
            'name' => 'Bad nodes',
            'nodes' => [['type' => 'not-a-node']],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nodes.0.type']);

        $this->postJson('/api/pipelines', [
            'name' => 'Bad policy',
            'on_error' => 'explode',
            'nodes' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['on_error']);
    }

    public function test_a_pipeline_can_be_shown_with_its_nodes(): void
    {
        $user = $this->actingAsUser();

        $pipeline = Pipeline::factory()->for($user, 'owner')->create();
        PipelineNode::factory()->for($pipeline)->create(['sort_order' => 1, 'type' => 'export']);
        PipelineNode::factory()->for($pipeline)->create(['sort_order' => 0, 'type' => 'import']);

        $this->getJson("/api/pipelines/{$pipeline->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $pipeline->id)
            ->assertJsonPath('data.nodes.0.type', 'import')
            ->assertJsonPath('data.nodes.1.type', 'export');
    }

    public function test_showing_a_missing_pipeline_returns_404(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/pipelines/999')->assertNotFound();
    }

    public function test_pipeline_all_returns_pipelines_with_nodes(): void
    {
        $user = $this->actingAsUser();

        Pipeline::factory()->count(2)->for($user, 'owner')->create()
            ->each(fn (Pipeline $p) => PipelineNode::factory()->for($p)->create());

        $this->getJson('/api/pipeline/all')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'on_error', 'owner', 'nodes']]]);
    }

    public function test_updating_a_pipeline_replaces_its_nodes(): void
    {
        $user = $this->actingAsUser();

        $pipeline = Pipeline::factory()->for($user, 'owner')->create(['name' => 'Old name']);
        PipelineNode::factory()->for($pipeline)->count(3)->create();

        $response = $this->putJson("/api/pipelines/{$pipeline->id}", [
            'name' => 'New name',
            'nodes' => [
                ['type' => 'sort', 'config' => ['field' => 'age', 'direction' => 'asc']],
            ],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonCount(1, 'data.nodes')
            ->assertJsonPath('data.nodes.0.type', 'sort');

        $this->assertDatabaseCount('pipeline_nodes', 1);
    }

    public function test_updating_without_nodes_keeps_existing_nodes(): void
    {
        $user = $this->actingAsUser();

        $pipeline = Pipeline::factory()->for($user, 'owner')->create();
        PipelineNode::factory()->for($pipeline)->count(2)->create();

        $this->patchJson("/api/pipelines/{$pipeline->id}", ['name' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonCount(2, 'data.nodes');
    }

    public function test_a_pipeline_can_be_deleted_with_its_nodes(): void
    {
        $user = $this->actingAsUser();

        $pipeline = Pipeline::factory()->for($user, 'owner')->create();
        PipelineNode::factory()->for($pipeline)->count(2)->create();

        $this->deleteJson("/api/pipelines/{$pipeline->id}")->assertNoContent();

        $this->assertDatabaseCount('pipelines', 0);
        $this->assertDatabaseCount('pipeline_nodes', 0);
    }
}
