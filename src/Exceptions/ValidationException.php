<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Exceptions;

/**
 * Thrown when the API rejects the request with a 422 validation error.
 */
class ValidationException extends SpeedfakturaException
{
    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public function __construct(
        string $message,
        private readonly array $errors,
        ?array $responseBody = null,
    ) {
        parent::__construct($message, 422, $responseBody);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
