<?php

namespace App\Enums;

/**
 * Access levels a role can be granted on a pipeline.
 *
 * - read:    view the pipeline and its nodes
 * - write:   modify or delete the pipeline (implies read)
 * - execute: run the pipeline
 *
 * The pipeline's owner always has full access.
 */
enum AccessLevel: string
{
    case Read = 'read';
    case Write = 'write';
    case Execute = 'execute';
}
