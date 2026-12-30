<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\DTO;

/**
 * Inline customer data for an invoice upload.
 *
 * When `ico` is set, the API finds-or-creates the customer by company
 * registration number (IČO) instead of always creating a new one.
 */
final class Customer
{
    public function __construct(
        private readonly string $name,
        private readonly ?string $ico = null,
        private readonly ?string $dic = null,
        private readonly ?string $icDph = null,
        private readonly ?string $address = null,
        private readonly ?string $city = null,
        private readonly ?string $zip = null,
        private readonly ?string $country = null,
        private readonly ?string $email = null,
        private readonly ?string $phone = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'ico' => $this->ico,
            'dic' => $this->dic,
            'ic_dph' => $this->icDph,
            'address' => $this->address,
            'city' => $this->city,
            'zip' => $this->zip,
            'country' => $this->country,
            'email' => $this->email,
            'phone' => $this->phone,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
