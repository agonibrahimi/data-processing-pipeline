<?php

namespace App\Pipeline\Execution;

use App\Enums\ErrorPolicy;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\NodeHandlerRegistry;
use Throwable;

/**
 * Runs a pipeline's nodes sequentially, passing each node's output
 * to the next node as input.
 *
 * A failing node is handled according to the pipeline's error policy:
 * - halt: stop immediately with a friendly error naming the node.
 * - skip: ignore the failure and pass the node's input through unchanged.
 */
class PipelineExecutor
{
    public function __construct(
        private readonly NodeHandlerRegistry $registry,
    ) {}

    /**
     * @param  array<int, NodeDefinition>  $nodes  in execution order
     * @param  array<int, array<string, mixed>>  $initialDocuments
     */
    public function execute(
        array $nodes,
        ErrorPolicy $onError = ErrorPolicy::Halt,
        array $initialDocuments = [],
    ): ExecutionResult {
        $documents = $initialDocuments;
        $trace = [];

        foreach (array_values($nodes) as $index => $node) {
            $in = count($documents);

            try {
                $documents = $this->registry
                    ->handlerFor($node->type)
                    ->handle($documents, $node->config);

                $trace[] = new NodeTrace(
                    $node->position, $node->type, NodeTrace::STATUS_OK, $in, count($documents),
                );
            } catch (Throwable $e) {
                $message = $e instanceof NodeExecutionException
                    ? $e->getMessage()
                    : 'Unexpected error: '.$e->getMessage();

                $trace[] = new NodeTrace(
                    $node->position, $node->type, NodeTrace::STATUS_FAILED, $in, $in, $message,
                );

                if ($onError === ErrorPolicy::Halt) {
                    $this->markRemainingAsNotRun($trace, $nodes, $index + 1);

                    return new ExecutionResult(
                        documents: [],
                        trace: $trace,
                        error: sprintf(
                            'Pipeline stopped: node #%d (%s) failed — %s',
                            $node->position, $node->type->value, $message,
                        ),
                    );
                }

                // ErrorPolicy::Skip — keep the node's input and continue.
            }
        }

        return new ExecutionResult(documents: $documents, trace: $trace);
    }

    /**
     * @param  array<int, NodeTrace>  $trace
     * @param  array<int, NodeDefinition>  $nodes
     */
    private function markRemainingAsNotRun(array &$trace, array $nodes, int $from): void
    {
        foreach (array_slice(array_values($nodes), $from) as $node) {
            $trace[] = new NodeTrace(
                $node->position, $node->type, NodeTrace::STATUS_NOT_RUN, 0, 0,
            );
        }
    }
}
