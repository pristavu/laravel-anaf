<?php

declare(strict_types=1);

use Pristavu\Anaf\Requests\Efactura\MessagesRequest;
use Pristavu\Anaf\Requests\Efactura\MessageStatusRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

use function Pest\Laravel\artisan;

beforeEach(function (): void {
    config()->set('anaf.efactura.rate_limit.enabled', false);
    MockClient::destroyGlobal();
});

afterEach(function (): void {
    // Restore the global fixture mock registered in tests/Pest.php.
    MockClient::destroyGlobal();
    MockClient::global([
        MessagesRequest::class => MockResponse::fixture('Efactura/MessagesResponse'),
        MessageStatusRequest::class => MockResponse::fixture('Efactura/MessageStatusResponse'),
    ]);
});

it('lists messages for a cif', function (): void {
    MockClient::global([
        MessagesRequest::class => MockResponse::make(body: [
            'mesaje' => [[
                'data_creare' => '202211011336',
                'cif' => '8000000000',
                'id_solicitare' => '5001131297',
                'detalii' => 'Factura test',
                'tip' => 'FACTURA TRIMISA',
                'id' => '3001503294',
            ]],
            'serial' => 'S',
        ], status: 200),
    ]);

    artisan('anaf:messages', ['cif' => '8000000000', '--token' => 'TOKEN', '--days' => 5, '--type' => 'sent'])
        ->expectsOutputToContain('Factura test')
        ->expectsOutputToContain('1 message(s).')
        ->assertSuccessful();
});

it('fails without a token', function (): void {
    artisan('anaf:messages', ['cif' => '8000000000'])
        ->expectsOutputToContain('Provide an access token via --token or --user.')
        ->assertExitCode(2);
});

it('fails for an invalid cif', function (): void {
    artisan('anaf:messages', ['cif' => '12', '--token' => 'TOKEN'])
        ->expectsOutputToContain('The provided CIF is invalid.')
        ->assertExitCode(2);
});

it('fails for an unknown type', function (): void {
    artisan('anaf:messages', ['cif' => '8000000000', '--token' => 'TOKEN', '--type' => 'nope'])
        ->expectsOutputToContain('Invalid --type.')
        ->assertExitCode(2);
});

it('reports anaf errors', function (): void {
    MockClient::global([
        MessagesRequest::class => MockResponse::make(body: ['eroare' => 'Nu exista drepturi'], status: 200),
    ]);

    artisan('anaf:messages', ['cif' => '8000000000', '--token' => 'TOKEN'])
        ->expectsOutputToContain('Nu exista drepturi')
        ->assertFailed();
});
