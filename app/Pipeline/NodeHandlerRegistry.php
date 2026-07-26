<?php

namespace App\Pipeline;

use App\Enums\NodeType;
use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Maps node types to their handlers.
 *
 * Adding a new node type to the system means writing one NodeHandler
 * implementation and registering it here (see AppServiceProvider).
 */
class NodeHandlerRegistry
{
    /**
     * @param  array<string, NodeHandler>  $handlers  keyed by NodeType value
     */
    public function __construct(
        private array $handlers = [],
    ) {}

    public function register(NodeType $type, NodeHandler $handler): void
    {
        $this->handlers[$type->value] = $handler;
    }

    public function handlerFor(NodeType $type): NodeHandler
    {
        return $this->handlers[$type->value]
            ?? throw new NodeExecutionException("No handler registered for node type [{$type->value}].");
    }
}
