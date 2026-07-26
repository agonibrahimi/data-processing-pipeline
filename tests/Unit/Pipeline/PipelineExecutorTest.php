<?php

namespace Tests\Unit\Pipeline;

use App\Enums\ErrorPolicy;
use App\Enums\NodeType;
use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Execution\NodeDefinition;
use App\Pipeline\Execution\NodeTrace;
use App\Pipeline\Execution\PipelineExecutor;
use App\Pipeline\NodeHandlerRegistry;
use PHPUnit\Framework\TestCase;

class PipelineExecutorTest extends TestCase
{
    private function appendingHandler(string $marker): NodeHandler
    {
        return new class($marker) implements NodeHandler
        {
            public function __construct(private readonly string $marker) {}

            public function handle(array $documents, array $config): array
            {
                foreach ($documents as &$document) {
                    $document['seen'][] = $this->marker;
                }

                return $documents;
            }
        };
    }

    private function failingHandler(string $message = 'boom'): NodeHandler
    {
        return new class($message) implements NodeHandler
        {
            public function __construct(private readonly string $message) {}

            public function handle(array $documents, array $config): array
            {
                throw new NodeExecutionException($this->message);
            }
        };
    }

    public function test_nodes_run_sequentially_passing_output_to_input(): void
    {
        $registry = new NodeHandlerRegistry([
            'import' => $this->appendingHandler('first'),
            'transform' => $this->appendingHandler('second'),
        ]);

        $result = (new PipelineExecutor($registry))->execute(
            [
                new NodeDefinition(0, NodeType::Import),
                new NodeDefinition(1, NodeType::Transform),
            ],
            initialDocuments: [['id' => 1]],
        );

        $this->assertTrue($result->succeeded());
        $this->assertSame(['first', 'second'], $result->documents[0]['seen']);
        $this->assertCount(2, $result->trace);
        $this->assertSame(NodeTrace::STATUS_OK, $result->trace[0]->status);
    }

    public function test_halt_policy_stops_with_a_friendly_error(): void
    {
        $registry = new NodeHandlerRegistry([
            'import' => $this->appendingHandler('first'),
            'transform' => $this->failingHandler('bad config'),
            'export' => $this->appendingHandler('never'),
        ]);

        $result = (new PipelineExecutor($registry))->execute(
            [
                new NodeDefinition(0, NodeType::Import),
                new NodeDefinition(1, NodeType::Transform),
                new NodeDefinition(2, NodeType::Export),
            ],
            ErrorPolicy::Halt,
            [['id' => 1]],
        );

        $this->assertFalse($result->succeeded());
        $this->assertSame([], $result->documents);
        $this->assertStringContainsString('node #1 (transform) failed', $result->error);
        $this->assertStringContainsString('bad config', $result->error);

        $this->assertSame(NodeTrace::STATUS_OK, $result->trace[0]->status);
        $this->assertSame(NodeTrace::STATUS_FAILED, $result->trace[1]->status);
        $this->assertSame(NodeTrace::STATUS_NOT_RUN, $result->trace[2]->status);
    }

    public function test_skip_policy_passes_input_through_the_failing_node(): void
    {
        $registry = new NodeHandlerRegistry([
            'import' => $this->appendingHandler('first'),
            'transform' => $this->failingHandler(),
            'export' => $this->appendingHandler('last'),
        ]);

        $result = (new PipelineExecutor($registry))->execute(
            [
                new NodeDefinition(0, NodeType::Import),
                new NodeDefinition(1, NodeType::Transform),
                new NodeDefinition(2, NodeType::Export),
            ],
            ErrorPolicy::Skip,
            [['id' => 1]],
        );

        $this->assertTrue($result->succeeded());
        // The failing node was skipped: its input reached the next node untouched.
        $this->assertSame(['first', 'last'], $result->documents[0]['seen']);
        $this->assertSame(NodeTrace::STATUS_FAILED, $result->trace[1]->status);
        $this->assertSame(NodeTrace::STATUS_OK, $result->trace[2]->status);
    }

    public function test_unknown_node_type_is_handled_by_the_error_policy(): void
    {
        $registry = new NodeHandlerRegistry([]);

        $result = (new PipelineExecutor($registry))->execute(
            [new NodeDefinition(0, NodeType::Sort)],
            ErrorPolicy::Halt,
        );

        $this->assertFalse($result->succeeded());
        $this->assertStringContainsString('No handler registered', $result->error);
    }

    public function test_empty_pipeline_returns_initial_documents(): void
    {
        $result = (new PipelineExecutor(new NodeHandlerRegistry([])))
            ->execute([], initialDocuments: [['id' => 1]]);

        $this->assertTrue($result->succeeded());
        $this->assertSame([['id' => 1]], $result->documents);
        $this->assertSame([], $result->trace);
    }
}
