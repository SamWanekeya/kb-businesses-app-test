<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * SlackIntegrationSettingsException
 *
 * Represents an expected Slack integration failure.
 *
 * Responsibilities:
 * - Represent Slack configuration errors.
 * - Represent webhook delivery failures.
 * - Provide safe, user-facing error messages.
 *
 * Architectural Notes:
 * - Original exceptions are retained for debugging.
 * - Sensitive webhook information must never be included
 *   in exception messages.
 */
class SlackIntegrationSettingsException extends RuntimeException
{
    /**
     * Create a Slack integration exception.
     */
    public function __construct(
        string     $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
