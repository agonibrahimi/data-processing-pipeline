<?php

namespace App\Pipeline\Execution;

/**
 * The outcome of running a pipeline.
 */
final readonly class ExecutionResult
{
    /**
     * @param  array<int, array<string, mixed>>  $documents  final output documents
     * @param  array<int, NodeTrace>  $trace  per-node execution report
     * @param  string|null  $error  friendly message when the pipeline halted
     */
    public function __construct(
        public array $documents,
        public array $trace,
        public ?string $error = null,
    ) {}

    public function succeeded(): bool
    {
        return $this->error === null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function traceToArray(): array
    {
        return array_map(fn (NodeTrace $trace) => $trace->toArray(), $this->trace);
    }
}
