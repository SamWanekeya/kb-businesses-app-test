<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Represents a user-safe Google Calendar integration failure.
 *
 * This exception separates expected integration failures from
 * unexpected application and infrastructure failures.
 *
 * The original exception is retained as the previous exception
 * for logging and debugging purposes.
 */
class GoogleCalendarIntegrationSettingsException extends RuntimeException
{
    /**
     * Create a Google Calendar integration exception.
     */
    public function __construct(
        string     $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
