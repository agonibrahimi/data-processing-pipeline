<?php

namespace App\Pipeline\Execution;

use App\Enums\NodeType;

/**
 * What happened to a single node during execution.
 */
final readonly class NodeTrace
{
    public const STATUS_OK = 'ok';

    public const STATUS_FAILED = 'failed';

    public const STATUS_NOT_RUN = 'not_run';

    public function __construct(
        public int $position,
        public NodeType $type,
        public string $status,
        public int $documentsIn,
        public int $documentsOut,
        public ?string $error = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'position' => $this->position,
            'type' => $this->type->value,
            'status' => $this->status,
            'documents_in' => $this->documentsIn,
            'documents_out' => $this->documentsOut,
            'error' => $this->error,
        ], fn ($value) => $value !== null);
    }
}
