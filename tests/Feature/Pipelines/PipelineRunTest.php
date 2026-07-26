<?php

namespace Tests\Feature\Pipelines;

use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PipelineRunTest extends TestCase
{
    use RefreshDatabase;

    private string $fixtureDir;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDir = storage_path('app/testing');

        if (! is_dir($this->fixtureDir)) {
            mkdir($this->fixtureDir, 0755, true);
        }

        file_put_contents($this->fixtureDir.'/users.json', json_encode([
            ['name' => 'ana', 'age' => 22],
            ['name' => 'bob', 'age' => 17],
            ['name' => 'cleo', 'age' => 30],
        ]));

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->fixtureDir.'/*') ?: []);
        @rmdir($this->fixtureDir);

        parent::tearDown();
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function makePipeline(array $nodes, string $onError = 'halt'): Pipeline
    {
        $pipeline = Pipeline::factory()->for($this->user, 'owner')->create(['on_error' => $onError]);

        foreach ($nodes as $index => $node) {
            $pipeline->nodes()->create([
                'sort_order' => $index,
                'type' => $node['type'],
                'config' => $node['config'] ?? [],
            ]);
        }

        return $pipeline;
    }

    public function test_a_full_pipeline_runs_and_returns_transformed_data(): void
    {
        $pipeline = $this->makePipeline([
            ['type' => 'import', 'config' => ['source' => 'file', 'path' => 'testing/users.json']],
            ['type' => 'transform', 'config' => ['field' => 'name', 'operation' => 'uppercase']],
            ['type' => 'filter', 'config' => ['field' => 'age', 'operator' => '>=', 'value' => 18]],
            ['type' => 'sort', 'config' => ['field' => 'age', 'direction' => 'desc']],
        ]);

        $response = $this->postJson("/api/pipelines/run/{$pipeline->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.0.name', 'CLEO')
            ->assertJsonPath('data.0.age', 30)
            ->assertJsonPath('data.1.name', 'ANA')
            ->assertJsonCount(2, 'data')
            ->assertJsonCount(4, 'trace')
            ->assertJsonPath('trace.0.type', 'import')
            ->assertJsonPath('trace.0.status', 'ok')
            ->assertJsonPath('trace.2.documents_in', 3)
            ->assertJsonPath('trace.2.documents_out', 2);
    }

    public function test_export_node_writes_a_file_and_data_is_still_returned(): void
    {
        $pipeline = $this->makePipeline([
            ['type' => 'import', 'config' => ['source' => 'file', 'path' => 'testing/users.json']],
            ['type' => 'export', 'config' => ['destination' => 'file', 'path' => 'testing/output.json']],
        ]);

        $this->postJson("/api/pipelines/run/{$pipeline->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->assertFileExists($this->fixtureDir.'/output.json');
        $this->assertCount(3, json_decode((string) file_get_contents($this->fixtureDir.'/output.json'), true));
    }

    public function test_halt_policy_returns_friendly_error_naming_the_node(): void
    {
        $pipeline = $this->makePipeline([
            ['type' => 'import', 'config' => ['source' => 'file', 'path' => 'testing/users.json']],
            ['type' => 'transform', 'config' => ['field' => 'age', 'operation' => 'multiply']], // missing value
            ['type' => 'sort', 'config' => ['field' => 'age']],
        ], 'halt');

        $response = $this->postJson("/api/pipelines/run/{$pipeline->id}");

        $response
            ->assertUnprocessable()
            ->assertJsonPath('trace.1.status', 'failed')
            ->assertJsonPath('trace.2.status', 'not_run');

        $this->assertStringContainsString('node #1 (transform) failed', $response->json('message'));
    }

    public function test_skip_policy_silently_passes_data_through_the_failing_node(): void
    {
        $pipeline = $this->makePipeline([
            ['type' => 'import', 'config' => ['source' => 'file', 'path' => 'testing/users.json']],
            ['type' => 'transform', 'config' => ['field' => 'age', 'operation' => 'multiply']], // missing value
            ['type' => 'filter', 'config' => ['field' => 'age', 'operator' => '>=', 'value' => 18]],
        ], 'skip');

        $response = $this->postJson("/api/pipelines/run/{$pipeline->id}");

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('trace.1.status', 'failed')
            ->assertJsonPath('trace.2.status', 'ok');
    }

    public function test_import_from_database_source_works(): void
    {
        // The users table itself is a valid database source.
        $pipeline = $this->makePipeline([
            ['type' => 'import', 'config' => ['source' => 'database', 'table' => 'users']],
            ['type' => 'sort', 'config' => ['field' => 'id']],
        ]);

        $this->postJson("/api/pipelines/run/{$pipeline->id}")
            ->assertOk()
            ->assertJsonCount(User::count(), 'data');
    }

    public function test_running_requires_authentication(): void
    {
        $pipeline = $this->makePipeline([]);

        $this->app['auth']->forgetGuards();

        $this->postJson("/api/pipelines/run/{$pipeline->id}", [], ['Authorization' => ''])
            ->assertUnauthorized();
    }

    public function test_running_a_missing_pipeline_returns_404(): void
    {
        $this->postJson('/api/pipelines/run/999')->assertNotFound();
    }
}
