<?php

namespace App\Enums;

/**
 * What happens when a node fails during pipeline execution.
 *
 * - Halt: stop immediately and return a friendly error.
 * - Skip: silently ignore the failing node and pass its input to the next node.
 */
enum ErrorPolicy: string
{
    case Halt = 'halt';
    case Skip = 'skip';
}
