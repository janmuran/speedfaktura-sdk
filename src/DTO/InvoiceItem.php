<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\DTO;

/**
 * A single invoice line item.
 */
final class InvoiceItem
{
    public function __construct(
        private readonly string $description,
        private readonly float $quantity,
        private readonly float $unitPrice,
        private readonly float $vatRate,
        private readonly ?string $unit = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'unit_price' => $this->unitPrice,
            'vat_rate' => $this->vatRate,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
