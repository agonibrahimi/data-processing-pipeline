<?php

namespace Tests\Feature\Pipelines;

use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PipelineSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);

        $this->makePipeline('Users import', 'Loads users from a file', 'halt', ['import', 'sort']);
        $this->makePipeline('Salary export', 'Salary calculations', 'skip', ['import', 'transform', 'export']);
        $this->makePipeline('Empty draft', 'Nothing here yet', 'halt', []);
    }

    /**
     * @param  array<int, string>  $nodeTypes
     */
    private function makePipeline(string $name, string $description, string $onError, array $nodeTypes): Pipeline
    {
        $pipeline = Pipeline::factory()->for($this->user, 'owner')->create([
            'name' => $name,
            'description' => $description,
            'on_error' => $onError,
        ]);

        foreach ($nodeTypes as $index => $type) {
            $pipeline->nodes()->create(['sort_order' => $index, 'type' => $type, 'config' => []]);
        }

        return $pipeline;
    }

    /**
     * @param  array<int, string>  $expectedNames
     */
    private function assertSearchFinds(string $queryString, array $expectedNames): void
    {
        $response = $this->getJson('/api/pipeline/all'.$queryString)->assertOk();

        $this->assertEqualsCanonicalizing(
            $expectedNames,
            collect($response->json('data'))->pluck('name')->all(),
            "for query [{$queryString}]",
        );
    }

    public function test_without_criteria_all_visible_pipelines_are_returned(): void
    {
        $this->assertSearchFinds('', ['Users import', 'Salary export', 'Empty draft']);
    }

    public function test_search_by_name_is_a_partial_match(): void
    {
        $this->assertSearchFinds('?name=salary', ['Salary export']);
        $this->assertSearchFinds('?name=export', ['Salary export']);
        $this->assertSearchFinds('?name=nothing-matches', []);
    }

    public function test_search_by_node_type(): void
    {
        $this->assertSearchFinds('?node_type=sort', ['Users import']);
        $this->assertSearchFinds('?node_type=export', ['Salary export']);
        $this->assertSearchFinds('?node_type=import', ['Users import', 'Salary export']);
    }

    public function test_search_by_field_and_value(): void
    {
        $this->assertSearchFinds('?field=on_error&value=skip', ['Salary export']);
        $this->assertSearchFinds('?field=description&value=users', ['Users import']);
        $this->assertSearchFinds('?field=name&value=draft', ['Empty draft']);
    }

    public function test_criteria_can_be_combined(): void
    {
        $this->assertSearchFinds('?name=import&node_type=sort', ['Users import']);
        $this->assertSearchFinds('?name=import&node_type=export', []);
        $this->assertSearchFinds('?node_type=import&field=on_error&value=halt', ['Users import']);
    }

    public function test_search_only_covers_visible_pipelines(): void
    {
        // Another user's pipeline matches the name but must not appear.
        Pipeline::factory()->create(['name' => 'Users import (private)']);

        $this->assertSearchFinds('?name=users', ['Users import']);
    }

    public function test_pagination_is_optional_and_opt_in(): void
    {
        // Default: plain full list, no pagination metadata.
        $this->getJson('/api/pipeline/all')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('meta');

        // Opt-in via per_page: paginated with meta/links.
        $this->getJson('/api/pipeline/all?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonStructure(['links' => ['next']]);

        $this->getJson('/api/pipeline/all?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_pagination_combines_with_search_criteria(): void
    {
        $this->getJson('/api/pipeline/all?node_type=import&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_invalid_per_page_is_rejected(): void
    {
        $this->getJson('/api/pipeline/all?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/pipeline/all?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_invalid_criteria_are_rejected(): void
    {
        $this->getJson('/api/pipeline/all?node_type=explode')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['node_type']);

        $this->getJson('/api/pipeline/all?field=owner_id&value=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['field']);

        $this->getJson('/api/pipeline/all?field=name')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }
}
