<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceUpload;
use Janmuran\SpeedfakturaSdk\Exceptions\AuthenticationException;
use Janmuran\SpeedfakturaSdk\Exceptions\NotFoundException;
use Janmuran\SpeedfakturaSdk\Exceptions\SpeedfakturaException;
use Janmuran\SpeedfakturaSdk\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface;

/**
 * Client for the SpeedFaktura API.
 *
 * Create a personal access token in the SpeedFaktura app under
 * "API tokeny" and pass it to the constructor.
 */
final class SpeedfakturaClient
{
    private readonly HttpClient $http;

    public function __construct(
        private readonly string $apiToken,
        string $baseUri = 'http://localhost:8000/api/',
        ?HttpClient $httpClient = null,
    ) {
        $this->http = $httpClient ?? new HttpClient([
            'base_uri' => rtrim($baseUri, '/').'/',
            'timeout' => 30,
        ]);
    }

    /**
     * Upload an invoice. Returns the created invoice (with its items,
     * company and customer) as a decoded JSON array.
     *
     * @return array<string, mixed>
     */
    public function uploadInvoice(InvoiceUpload $invoice): array
    {
        return $this->request('POST', 'invoices/upload', $invoice->toArray());
    }

    /**
     * Create a new API token for the authenticated account.
     * The plaintext token is only ever returned here; it cannot be read again later.
     *
     * @return array{token: string, access_token: array<string, mixed>}
     */
    public function createToken(string $name, ?string $expiresAt = null): array
    {
        return $this->request('POST', 'tokens', array_filter([
            'name' => $name,
            'expires_at' => $expiresAt,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * List the account's API tokens (excludes the SPA session token).
     *
     * @return list<array<string, mixed>>
     */
    public function listTokens(): array
    {
        return $this->request('GET', 'tokens');
    }

    /**
     * Revoke an API token by its id.
     */
    public function deleteToken(int $tokenId): void
    {
        $this->request('DELETE', "tokens/{$tokenId}");
    }

    /**
     * List this account's logged API requests, newest first.
     *
     * @return array<string, mixed>
     */
    public function listRequestLogs(int $page = 1): array
    {
        return $this->request('GET', 'request-logs', query: ['page' => $page]);
    }

    /**
     * @param  array<string, mixed>|null  $json
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    private function request(string $method, string $path, ?array $json = null, array $query = []): array
    {
        try {
            $response = $this->http->request($method, $path, array_filter([
                'headers' => [
                    'Authorization' => "Bearer {$this->apiToken}",
                    'Accept' => 'application/json',
                ],
                'json' => $json,
                'query' => $query,
            ], static fn (mixed $value): bool => $value !== null && $value !== []));

            return $this->decode($response);
        } catch (RequestException $e) {
            throw $this->toSdkException($e);
        } catch (GuzzleException $e) {
            throw new SpeedfakturaException("Request to SpeedFaktura API failed: {$e->getMessage()}");
        }
    }

    /**
     * @return array<mixed>
     */
    private function decode(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function toSdkException(RequestException $e): SpeedfakturaException
    {
        $response = $e->getResponse();

        if ($response === null) {
            return new SpeedfakturaException("Request to SpeedFaktura API failed: {$e->getMessage()}");
        }

        $status = $response->getStatusCode();
        $body = $this->decode($response);
        $message = is_string($body['message'] ?? null) ? $body['message'] : "SpeedFaktura API returned HTTP {$status}.";

        return match ($status) {
            401 => new AuthenticationException($message, $body),
            404 => new NotFoundException($message, $body),
            422 => new ValidationException($message, is_array($body['errors'] ?? null) ? $body['errors'] : [], $body),
            default => new SpeedfakturaException($message, $status, $body),
        };
    }
}
