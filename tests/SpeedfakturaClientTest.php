<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Tests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Janmuran\SpeedfakturaSdk\DTO\Customer;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceItem;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceUpload;
use Janmuran\SpeedfakturaSdk\Exceptions\AuthenticationException;
use Janmuran\SpeedfakturaSdk\Exceptions\ValidationException;
use Janmuran\SpeedfakturaSdk\SpeedfakturaClient;
use PHPUnit\Framework\TestCase;

final class SpeedfakturaClientTest extends TestCase
{
    private function clientWithResponses(array $responses): SpeedfakturaClient
    {
        $mock = new MockHandler($responses);
        $httpClient = new HttpClient(['handler' => HandlerStack::create($mock)]);

        return new SpeedfakturaClient(apiToken: 'test-token', httpClient: $httpClient);
    }

    public function test_it_uploads_an_invoice(): void
    {
        $client = $this->clientWithResponses([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'id' => 1,
                'invoice_number' => '20260001',
            ])),
        ]);

        $invoice = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forCustomer(new Customer(name: 'Acme s.r.o.', ico: '12345678'))
            ->addItem(new InvoiceItem('Konzultácia', 1, 100.0, 20));

        $result = $client->uploadInvoice($invoice);

        $this->assertSame('20260001', $result['invoice_number']);
    }

    public function test_it_throws_authentication_exception_on_401(): void
    {
        $client = $this->clientWithResponses([
            new Response(401, ['Content-Type' => 'application/json'], json_encode([
                'message' => 'Unauthenticated.',
            ])),
        ]);

        $invoice = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forExistingCustomer(1)
            ->addItem(new InvoiceItem('Item', 1, 10.0, 20));

        $this->expectException(AuthenticationException::class);

        $client->uploadInvoice($invoice);
    }

    public function test_it_throws_validation_exception_with_field_errors_on_422(): void
    {
        $client = $this->clientWithResponses([
            new Response(422, ['Content-Type' => 'application/json'], json_encode([
                'message' => 'The given data was invalid.',
                'errors' => [
                    'items' => ['The items field is required.'],
                ],
            ])),
        ]);

        $invoice = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forExistingCustomer(1)
            ->addItem(new InvoiceItem('Item', 1, 10.0, 20));

        try {
            $client->uploadInvoice($invoice);
            $this->fail('Expected a ValidationException to be thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->getErrors());
        }
    }

    public function test_it_creates_a_token(): void
    {
        $client = $this->clientWithResponses([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'token' => 'plaintext-token-value',
                'access_token' => ['id' => 5, 'name' => 'integration'],
            ])),
        ]);

        $result = $client->createToken('integration');

        $this->assertSame('plaintext-token-value', $result['token']);
        $this->assertSame(5, $result['access_token']['id']);
    }

    public function test_it_deletes_a_token(): void
    {
        $client = $this->clientWithResponses([
            new Response(204),
        ]);

        $client->deleteToken(5);

        $this->addToAssertionCount(1);
    }
}
