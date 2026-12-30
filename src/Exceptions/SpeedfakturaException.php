<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Exceptions;

use RuntimeException;

/**
 * Base exception for all errors raised by the SpeedFaktura SDK.
 */
class SpeedfakturaException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 0,
        /** @var array<string, mixed>|null */
        private readonly ?array $responseBody = null,
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }
}
