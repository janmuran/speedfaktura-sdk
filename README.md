# speedfaktura-sdk

PHP SDK for uploading invoices to SpeedFaktura through its API-token endpoint, and for
managing those tokens and viewing request logs.

## Installation

```bash
composer require janmuran/speedfaktura-sdk
```

## Getting an API token

Log in to SpeedFaktura, open **API tokeny** in the dashboard, and create a token there.
The plaintext token is shown once — store it securely (e.g. in an environment variable).

## Usage

### Uploading an invoice

```php
use Janmuran\SpeedfakturaSdk\SpeedfakturaClient;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceUpload;
use Janmuran\SpeedfakturaSdk\DTO\InvoiceItem;
use Janmuran\SpeedfakturaSdk\DTO\Customer;

$client = new SpeedfakturaClient(
    apiToken: $_ENV['SPEEDFAKTURA_API_TOKEN'],
    baseUri: 'https://your-speedfaktura-domain.example/api',
);

$invoice = InvoiceUpload::make(
    companyId: 1,
    issueDate: '2026-12-13',
    dueDate: '2026-12-27',
)
    ->forCustomer(new Customer(
        name: 'Acme s.r.o.',
        ico: '12345678',
        email: 'fakturacia@acme.example',
    ))
    ->addItem(new InvoiceItem(
        description: 'Konzultačné služby',
        quantity: 10,
        unitPrice: 45.00,
        vatRate: 20,
        unit: 'hod',
    ))
    ->variableSymbol('2026001')
    ->note('Ďakujeme za spoluprácu.');

$created = $client->uploadInvoice($invoice);

echo $created['invoice_number'];
```

Upload with an existing customer instead of inline data:

```php
$invoice = InvoiceUpload::make(1, '2026-12-13', '2026-12-27')
    ->forExistingCustomer(customerId: 42)
    ->addItem(new InvoiceItem('Licencia', 1, 199.00, 20));

$client->uploadInvoice($invoice);
```

### Managing API tokens

```php
$result = $client->createToken('integration-erp');
$plaintextToken = $result['token']; // shown only once, store it now

$tokens = $client->listTokens();

$client->deleteToken($tokenId);
```

### Viewing request logs

```php
$page = $client->listRequestLogs(page: 1);

foreach ($page['data'] as $log) {
    echo "{$log['method']} {$log['path']} => {$log['response_status']}\n";
}
```

## Error handling

All errors extend `Janmuran\SpeedfakturaSdk\Exceptions\SpeedfakturaException`:

| Exception | When |
|---|---|
| `AuthenticationException` | Missing, invalid, expired or revoked token (HTTP 401) |
| `ValidationException` | Request payload failed validation (HTTP 422) — call `getErrors()` for field-level messages |
| `NotFoundException` | A referenced company/customer/token/invoice doesn't exist or isn't yours (HTTP 404) |
| `SpeedfakturaException` | Any other API or network error |

```php
use Janmuran\SpeedfakturaSdk\Exceptions\ValidationException;
use Janmuran\SpeedfakturaSdk\Exceptions\SpeedfakturaException;

try {
    $client->uploadInvoice($invoice);
} catch (ValidationException $e) {
    foreach ($e->getErrors() as $field => $messages) {
        echo "{$field}: ".implode(', ', $messages)."\n";
    }
} catch (SpeedfakturaException $e) {
    echo "Upload failed: {$e->getMessage()}\n";
}
```

## Requirements

- PHP 8.1+
- guzzlehttp/guzzle ^7.8

## Testing

```bash
composer install
composer test
```
