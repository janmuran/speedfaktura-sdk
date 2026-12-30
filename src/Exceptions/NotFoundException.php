<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Exceptions;

/**
 * Thrown when a referenced resource (company, customer, token, invoice) does not
 * exist or does not belong to the authenticated user (404).
 */
class NotFoundException extends SpeedfakturaException
{
    public function __construct(string $message = 'Resource not found.', ?array $responseBody = null)
    {
        parent::__construct($message, 404, $responseBody);
    }
}
