<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\Tests;

use InvalidArgumentException;
use Janmuran\SpeedfakturaSdk\DTO\Customer;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceItem;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceUpload;
use PHPUnit\Framework\TestCase;

final class InvoiceUploadTest extends TestCase
{
    public function test_it_builds_a_payload_with_an_existing_customer(): void
    {
        $payload = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forExistingCustomer(42)
            ->addItem(new InvoiceItem('Licencia', 1, 199.0, 20))
            ->variableSymbol('2026001')
            ->toArray();

        $this->assertSame(1, $payload['company_id']);
        $this->assertSame(42, $payload['customer_id']);
        $this->assertArrayNotHasKey('customer', $payload);
        $this->assertSame('2026001', $payload['variable_symbol']);
        $this->assertCount(1, $payload['items']);
    }

    public function test_it_builds_a_payload_with_an_inline_customer(): void
    {
        $payload = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forCustomer(new Customer(name: 'Acme s.r.o.', ico: '12345678'))
            ->addItem(new InvoiceItem('Služba', 2, 50.0, 20, 'ks'))
            ->toArray();

        $this->assertArrayNotHasKey('customer_id', $payload);
        $this->assertSame('Acme s.r.o.', $payload['customer']['name']);
        $this->assertSame('12345678', $payload['customer']['ico']);
        $this->assertSame('ks', $payload['items'][0]['unit']);
    }

    public function test_it_requires_a_customer(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->addItem(new InvoiceItem('Item', 1, 10.0, 20))
            ->toArray();
    }

    public function test_it_requires_at_least_one_item(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
            ->forExistingCustomer(1)
            ->toArray();
    }
}
