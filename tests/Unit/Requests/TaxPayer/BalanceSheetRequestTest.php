<?php

declare(strict_types=1);

use Pristavu\Anaf\Dto\TaxPayer\BalanceSheet;
use Pristavu\Anaf\Facades\Anaf;
use Pristavu\Anaf\Requests\TaxPayer\BalanceSheetRequest;
use Pristavu\Anaf\Responses\TaxPayer\BalanceSheetResponse;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('can successfully retrieve balance sheet', function (): void {

    $mockClient = new MockClient([
        BalanceSheetRequest::class => MockResponse::make(
            body: [
                'cui' => 29930516,
                'an' => 2024,
                'deno' => 'FIRMA UNU SRL',
                'caen' => 6201,
                'den_caen' => 'Activitati de realizare a soft-ului la comanda',
                'i' => [
                    ['indicator' => 'I13', 'val_indicator' => 123456, 'val_den_indicator' => 'Cifra de afaceri neta'],
                    ['indicator' => 'I20', 'val_indicator' => 12, 'val_den_indicator' => 'Numar mediu de salariati'],
                ],
            ],
            status: 200,
            headers: ['Content-Type' => 'application/xml']
        ),
    ]);

    $connector = Anaf::taxPayer()->withMockClient($mockClient);
    $response = $connector->setTimeout(20)->balanceSheet(cif: 29930516, year: 2024);

    expect($response)->toBeInstanceOf(BalanceSheetResponse::class)
        ->and($response->success)->toBeTrue()
        ->and($response->data)->toBeInstanceOf(BalanceSheet::class)
        ->and($response->data->cif)->toBe(29930516)
        ->and($response->data->year)->toBe(2024)
        ->and($response->data->name)->toBe('FIRMA UNU SRL')
        ->and($response->data->caen_code)->toBe('6201')
        ->and($response->data->indicators)->toHaveCount(2)
        ->and($response->data->indicator('I13')?->value)->toBe(123456.0)
        ->and($response->data->indicator('I13')?->name)->toBe('Cifra de afaceri neta')
        ->and($response->data->indicator('X99'))->toBeNull();
});

it('reports the anaf error body as an unsuccessful response', function (): void {
    $mockClient = new MockClient([
        BalanceSheetRequest::class => MockResponse::make(body: ['eroare' => 'Nu exista bilant'], status: 200),
    ]);

    $response = Anaf::taxPayer()->withMockClient($mockClient)->balanceSheet(cif: 29930516, year: 2024);

    expect($response->success)->toBeFalse()
        ->and($response->error)->toBe('Nu exista bilant')
        ->and($response->data)->toBeNull();
});

it('throws exception on invalid cif', function (): void {
    $connector = Anaf::taxPayer();
    $connector->balanceSheet(cif: 12, year: 2024);

})->throws(InvalidArgumentException::class, $message = 'The provided CIF is invalid.');
