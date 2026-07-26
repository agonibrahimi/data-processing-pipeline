<?php

namespace App\Pipeline\Execution;

use App\Enums\NodeType;

/**
 * A framework-agnostic description of one pipeline node.
 *
 * The engine works on these instead of Eloquent models so it can be
 * unit-tested (and reused) without any database or framework.
 */
final readonly class NodeDefinition
{
    /**
     * @param  int  $position  zero-based position in the pipeline
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        public int $position,
        public NodeType $type,
        public array $config = [],
    ) {}
}
