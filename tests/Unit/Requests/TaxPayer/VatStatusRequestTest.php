<?php

declare(strict_types=1);

use Pristavu\Anaf\Dto\TaxPayer\VatStatus;
use Pristavu\Anaf\Facades\Anaf;
use Pristavu\Anaf\Requests\TaxPayer\VatStatusRequest;
use Pristavu\Anaf\Responses\TaxPayer\VatStatusResponse;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('can successfully check VAT status', function (): void {

    $mockClient = new MockClient([
        VatStatusRequest::class => MockResponse::make(
            body: [
                'found' => [[
                    'date_generale' => [
                        'cui' => 29930516,
                        'data' => '2024-01-01',
                        'denumire' => 'FIRMA UNU SRL',
                        'adresa' => 'Str. Exemplu 1',
                        'nrRegCom' => 'J40/1/2012',
                        'telefon' => '0700000000',
                        'codPostal' => '010101',
                        'cod_CAEN' => '6201',
                        'iban' => 'RO00TREZ',
                        'stare_inregistrare' => 'INREGISTRAT din data 01.01.2012',
                        'data_inregistrare' => '2012-01-01',
                        'statusRO_e_Factura' => true,
                    ],
                    'inregistrare_scop_Tva' => ['scpTVA' => true],
                    'inregistrare_RTVAI' => ['statusTvaIncasare' => false],
                    'stare_inactiv' => ['statusInactivi' => false],
                    'inregistrare_SplitTVA' => ['statusSplitTVA' => false],
                ]],
                'notFound' => [],
            ],
            status: 200,
            headers: ['Content-Type' => 'application/xml']
        ),
    ]);

    $connector = Anaf::taxPayer()->withMockClient($mockClient);
    $response = $connector->setTimeout(20)->vatStatus(cif: 29930516, date: '2024-01-01');

    expect($response)->toBeInstanceOf(VatStatusResponse::class)
        ->and($response->success)->toBeTrue()
        ->and($response->data)->toBeInstanceOf(VatStatus::class)
        ->and($response->data->cif)->toBe(29930516)
        ->and($response->data->name)->toBe('FIRMA UNU SRL')
        ->and($response->data->registration_number)->toBe('J40/1/2012')
        ->and($response->data->caen_code)->toBe('6201')
        ->and($response->data->date?->format('Y-m-d'))->toBe('2024-01-01')
        ->and($response->data->registered_at?->format('Y-m-d'))->toBe('2012-01-01')
        ->and($response->data->vat_payer)->toBeTrue()
        ->and($response->data->vat_on_collection)->toBeFalse()
        ->and($response->data->split_vat)->toBeFalse()
        ->and($response->data->inactive)->toBeFalse()
        ->and($response->data->efactura_registered)->toBeTrue()
        ->and($response->data->raw)->toHaveKey('date_generale');
});

it('returns null data when the cif is not found', function (): void {
    $mockClient = new MockClient([
        VatStatusRequest::class => MockResponse::make(body: ['found' => [], 'notFound' => [29930516]], status: 200),
    ]);

    $response = Anaf::taxPayer()->withMockClient($mockClient)->vatStatus(cif: 29930516);

    expect($response->success)->toBeTrue()
        ->and($response->data)->toBeNull();
});

it('reports the anaf error body as an unsuccessful response', function (): void {
    $mockClient = new MockClient([
        VatStatusRequest::class => MockResponse::make(body: ['eroare' => 'Serviciu indisponibil'], status: 200),
    ]);

    $response = Anaf::taxPayer()->withMockClient($mockClient)->vatStatus(cif: 29930516);

    expect($response->success)->toBeFalse()
        ->and($response->error)->toBe('Serviciu indisponibil');
});

it('throws exception on invalid cif', function (): void {
    $connector = Anaf::taxPayer();
    $connector->vatStatus(cif: 12, date: '2024-01-01');

})->throws(InvalidArgumentException::class, $message = 'The provided CIF is invalid.');
