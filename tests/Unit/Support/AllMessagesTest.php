<?php

declare(strict_types=1);

use Illuminate\Support\LazyCollection;
use Pristavu\Anaf\Dto\Efactura\Message;
use Pristavu\Anaf\Facades\Anaf;
use Pristavu\Anaf\Requests\Efactura\MessagesPaginatedRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function paginatedPage(int $page, int $lastPage, int $id): MockResponse
{
    return MockResponse::make(body: [
        'mesaje' => [[
            'data_creare' => '202211011336',
            'cif' => '8000000000',
            'id_solicitare' => (string) $id,
            'detalii' => 'Factura '.$id,
            'tip' => 'FACTURA TRIMISA',
            'id' => (string) ($id + 1),
        ]],
        'numar_inregistrari_in_pagina' => 1,
        'numar_total_inregistrari_per_pagina' => 1,
        'numar_total_inregistrari' => $lastPage,
        'numar_total_pagini' => $lastPage,
        'index_pagina_curenta' => $page,
        'serial' => 'S',
        'cui' => '8000000000',
        'titlu' => 'Lista',
    ], status: 200);
}

beforeEach(fn () => config()->set('anaf.efactura.rate_limit.enabled', false));

it('lazily iterates over every page of messages', function (): void {
    $mockClient = new MockClient([paginatedPage(1, 3, 1), paginatedPage(2, 3, 2), paginatedPage(3, 3, 3)]);

    $connector = Anaf::eFactura('accessToken')->withMockClient($mockClient);
    $period = Carbon\CarbonPeriod::create(now()->subDays(2), now());

    $messages = $connector->allMessages(8000000000, $period);

    expect($messages)->toBeInstanceOf(LazyCollection::class);
    $mockClient->assertNothingSent();

    $all = $messages->all();

    expect($all)->toHaveCount(3)
        ->and($all[0])->toBeInstanceOf(Message::class)
        ->and(array_map(fn (Message $m): int => $m->upload_id, $all))->toBe([1, 2, 3]);
    $mockClient->assertSentCount(3);
});

it('stops fetching pages once enough messages are taken', function (): void {
    $mockClient = new MockClient([paginatedPage(1, 3, 1), paginatedPage(2, 3, 2), paginatedPage(3, 3, 3)]);

    $connector = Anaf::eFactura('accessToken')->withMockClient($mockClient);
    $period = Carbon\CarbonPeriod::create(now()->subDays(2), now());

    $first = $connector->allMessages(8000000000, $period)->take(1)->all();

    expect($first)->toHaveCount(1);
    $mockClient->assertSentCount(1);
});

it('throws when a page returns an anaf error', function (): void {
    $mockClient = new MockClient([
        MessagesPaginatedRequest::class => MockResponse::make(body: ['eroare' => 'CIF invalid'], status: 200),
    ]);

    $connector = Anaf::eFactura('accessToken')->withMockClient($mockClient);
    $period = Carbon\CarbonPeriod::create(now()->subDays(2), now());

    $connector->allMessages(8000000000, $period)->all();
})->throws(RuntimeException::class, 'CIF invalid');

it('rejects an invalid cif before sending', function (): void {
    Anaf::eFactura('accessToken')->allMessages(12, Carbon\CarbonPeriod::create(now()->subDay(), now()));
})->throws(InvalidArgumentException::class, 'The provided CIF is invalid.');
