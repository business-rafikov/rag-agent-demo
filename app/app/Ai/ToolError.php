<?php

declare(strict_types=1);

namespace App\Ai;

use RuntimeException;

/** A mistake in a tool call. The message goes back to the AI model. */
class ToolError extends RuntimeException {}
