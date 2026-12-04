<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * TwilioIntegrationSettingsException
 *
 * Represents an expected Twilio integration failure.
 *
 * Responsibilities:
 * - Represent missing or invalid Twilio configuration.
 * - Represent SMS delivery failures.
 * - Provide safe, user-facing error messages.
 *
 * Architectural Notes:
 * - Original exceptions are retained for diagnostic logging.
 * - Authentication credentials and sensitive API details
 *   must never be included in exception messages.
 */
class TwilioIntegrationSettingsException extends RuntimeException
{
    /**
     * Create a Twilio integration exception.
     */
    public function __construct(
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
