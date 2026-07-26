<?php

namespace App\Pipeline\Exceptions;

use RuntimeException;

/**
 * Thrown when a node cannot complete its operation.
 *
 * The message is written to be safe and helpful to show to API consumers.
 */
class NodeExecutionException extends RuntimeException {}
