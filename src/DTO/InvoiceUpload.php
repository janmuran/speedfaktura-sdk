<?php

declare(strict_types=1);

namespace Janmuran\SpeedfakturaSdk\DTO;

use InvalidArgumentException;

/**
 * Fluent builder for the payload sent to `POST /api/invoices/upload`.
 */
final class InvoiceUpload
{
    private ?int $customerId = null;

    private ?Customer $customer = null;

    private ?string $variableSymbol = null;

    private ?string $deliveryDate = null;

    private ?string $currency = null;

    private ?string $status = null;

    private ?string $paymentMethod = null;

    private ?string $note = null;

    /** @var list<InvoiceItem> */
    private array $items = [];

    public function __construct(
        private readonly int $companyId,
        private readonly string $issueDate,
        private readonly string $dueDate,
    ) {}

    public static function make(int $companyId, string $issueDate, string $dueDate): self
    {
        return new self($companyId, $issueDate, $dueDate);
    }

    /**
     * Use an existing customer already registered under this account.
     */
    public function forExistingCustomer(int $customerId): self
    {
        $this->customerId = $customerId;
        $this->customer = null;

        return $this;
    }

    /**
     * Send inline customer data; the API finds-or-creates it (by IČO, when given).
     */
    public function forCustomer(Customer $customer): self
    {
        $this->customer = $customer;
        $this->customerId = null;

        return $this;
    }

    public function addItem(InvoiceItem $item): self
    {
        $this->items[] = $item;

        return $this;
    }

    public function variableSymbol(string $variableSymbol): self
    {
        $this->variableSymbol = $variableSymbol;

        return $this;
    }

    public function deliveryDate(string $deliveryDate): self
    {
        $this->deliveryDate = $deliveryDate;

        return $this;
    }

    public function currency(string $currency): self
    {
        $this->currency = $currency;

        return $this;
    }

    public function status(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function paymentMethod(string $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    public function note(string $note): self
    {
        $this->note = $note;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->customerId === null && $this->customer === null) {
            throw new InvalidArgumentException('Call forExistingCustomer() or forCustomer() before sending the invoice.');
        }

        if ($this->items === []) {
            throw new InvalidArgumentException('An invoice needs at least one item; call addItem().');
        }

        return array_filter([
            'company_id' => $this->companyId,
            'customer_id' => $this->customerId,
            'customer' => $this->customer?->toArray(),
            'variable_symbol' => $this->variableSymbol,
            'issue_date' => $this->issueDate,
            'due_date' => $this->dueDate,
            'delivery_date' => $this->deliveryDate,
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_method' => $this->paymentMethod,
            'note' => $this->note,
            'items' => array_map(static fn (InvoiceItem $item): array => $item->toArray(), $this->items),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
