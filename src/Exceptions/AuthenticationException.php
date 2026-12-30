<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Exceptions;

/**
 * Thrown when the API token is missing, invalid, expired or revoked (401).
 */
class AuthenticationException extends SpeedfakturaException
{
    public function __construct(string $message = 'Unauthenticated.', ?array $responseBody = null)
    {
        parent::__construct($message, 401, $responseBody);
    }
}
