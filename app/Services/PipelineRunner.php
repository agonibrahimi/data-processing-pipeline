<?php

namespace App\Services;

use App\Models\Pipeline;
use App\Models\PipelineNode;
use App\Pipeline\Execution\ExecutionResult;
use App\Pipeline\Execution\NodeDefinition;
use App\Pipeline\Execution\PipelineExecutor;

/**
 * Bridges stored pipelines to the execution engine: loads the pipeline's
 * ordered nodes, converts them to framework-agnostic definitions and runs
 * them under the pipeline's error policy.
 */
class PipelineRunner
{
    public function __construct(
        private readonly PipelineExecutor $executor,
    ) {}

    public function run(Pipeline $pipeline): ExecutionResult
    {
        $definitions = $pipeline->nodes()->get()
            ->map(fn (PipelineNode $node): NodeDefinition => new NodeDefinition(
                position: $node->sort_order,
                type: $node->type,
                config: $node->config ?? [],
            ))
            ->all();

        return $this->executor->execute($definitions, $pipeline->on_error);
    }
}
