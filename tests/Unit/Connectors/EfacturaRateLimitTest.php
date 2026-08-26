<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Pristavu\Anaf\Connectors\EfacturaConnector;
use Pristavu\Anaf\Requests\Efactura\DownloadInvoiceRequest;
use Pristavu\Anaf\Requests\Efactura\MessagesRequest;
use Pristavu\Anaf\Requests\Efactura\MessageStatusRequest;
use Pristavu\Anaf\Requests\Efactura\UploadInvoiceRequest;
use Pristavu\Anaf\Requests\Efactura\ValidateInvoiceRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\RateLimitPlugin\Exceptions\RateLimitReachedException;
use Saloon\RateLimitPlugin\Limit;

beforeEach(function (): void {
    config()->set('anaf.efactura.rate_limit.store', 'array');
    config()->set('anaf.efactura.cache.enabled', false);
    cache()->store('array')->clear();
});

function limitsFor(EfacturaConnector $connector, Request $request): array
{
    $connector->withMockClient(new MockClient(['*' => MockResponse::make([], 200)]))->createPendingRequest($request);

    return collect($connector->getLimits())
        ->map(fn (Limit $limit): array => ['name' => Str::after($limit->getName(), ':'), 'allow' => $limit->getAllow()])
        ->reject(fn (array $limit): bool => $limit['name'] === 'too_many_attempts_limit')
        ->values()
        ->all();
}

function messagesResponse(): MockResponse
{
    return MockResponse::make(body: ['serial' => 'x', 'mesaje' => []], status: 200);
}

it('resolves per-endpoint limits from config', function (): void {
    config()->set('anaf.efactura.rate_limit.per_day', ['messages' => 5, 'upload' => 6, 'status' => 7, 'download' => 8]);
    $connector = new EfacturaConnector('TOKEN');

    expect(limitsFor($connector, new MessagesRequest(8000000000, 1)))->toBe([['name' => 'messages', 'allow' => 5]])
        ->and(limitsFor($connector, new UploadInvoiceRequest(8000000000, '<x/>')))->toBe([['name' => 'upload', 'allow' => 6]])
        ->and(limitsFor($connector, new MessageStatusRequest(1)))->toBe([['name' => 'status', 'allow' => 7]])
        ->and(limitsFor($connector, new DownloadInvoiceRequest(42)))->toBe([['name' => 'download:42', 'allow' => 8]])
        ->and(limitsFor($connector, new ValidateInvoiceRequest('<x/>')))->toBe([]);
});

it('blocks requests once the daily limit is reached', function (): void {
    config()->set('anaf.efactura.rate_limit.per_day.messages', 2);

    $mockClient = new MockClient([MessagesRequest::class => messagesResponse()]);
    $connector = (new EfacturaConnector('TOKEN'))->withMockClient($mockClient);

    $connector->messages(8000000000, 1);
    $connector->messages(8000000000, 1);

    expect(fn (): Pristavu\Anaf\Responses\Efactura\MessagesResponse|\Pristavu\Anaf\Responses\Efactura\ErrorResponse => $connector->messages(8000000000, 1))->toThrow(RateLimitReachedException::class);
    $mockClient->assertSentCount(2);
});

it('shares counters between connectors using the same token', function (): void {
    config()->set('anaf.efactura.rate_limit.per_day.messages', 1);
    $mockClient = new MockClient([MessagesRequest::class => messagesResponse()]);

    (new EfacturaConnector('TOKEN'))->withMockClient($mockClient)->messages(8000000000, 1);

    expect(fn (): Pristavu\Anaf\Responses\Efactura\MessagesResponse|\Pristavu\Anaf\Responses\Efactura\ErrorResponse => (new EfacturaConnector('TOKEN'))->withMockClient($mockClient)->messages(8000000000, 1))
        ->toThrow(RateLimitReachedException::class);

    // A different token has its own counters.
    (new EfacturaConnector('OTHER'))->withMockClient($mockClient)->messages(8000000000, 1);
    $mockClient->assertSentCount(2);
});

it('can be disabled via config', function (): void {
    config()->set('anaf.efactura.rate_limit.enabled', false);
    config()->set('anaf.efactura.rate_limit.per_day.messages', 1);
    $mockClient = new MockClient([MessagesRequest::class => messagesResponse()]);
    $connector = (new EfacturaConnector('TOKEN'))->withMockClient($mockClient);

    $connector->messages(8000000000, 1);
    $connector->messages(8000000000, 1);

    $mockClient->assertSentCount(2);
});

it('passes the configured proxy to efactura requests', function (): void {
    config()->set('anaf.proxy', 'http://proxy.example.com:8080');

    $pending = (new EfacturaConnector('TOKEN'))->createPendingRequest(new MessagesRequest(8000000000, 1));

    expect($pending->config()->get('proxy'))->toBe('http://proxy.example.com:8080');
});

it('scopes counters to the refreshed token after a transparent refresh', function (): void {
    config()->set('anaf.efactura.rate_limit.per_day.messages', 1);

    $oauthMock = new MockClient([Saloon\Http\OAuth2\GetRefreshTokenRequest::class => MockResponse::make(body: ['access_token' => 'NEW', 'refresh_token' => 'R2', 'expires_in' => 3600], status: 200)]);
    $efacturaMock = new MockClient([MessagesRequest::class => messagesResponse()]);

    $expired = new Saloon\Http\Auth\AccessTokenAuthenticator('OLD', 'R1', new DateTimeImmutable('-1 hour'));
    (new EfacturaConnector($expired))
        ->usingOAuthConnector(Pristavu\Anaf\Facades\Anaf::oauth('id', 'secret', 'http://localhost/cb')->withMockClient($oauthMock))
        ->withMockClient($efacturaMock)
        ->messages(8000000000, 1);

    // The counter was recorded under the NEW token, not the expired one.
    expect(fn (): Pristavu\Anaf\Responses\Efactura\MessagesResponse|\Pristavu\Anaf\Responses\Efactura\ErrorResponse => (new EfacturaConnector('NEW'))->withMockClient($efacturaMock)->messages(8000000000, 1))
        ->toThrow(RateLimitReachedException::class);
    (new EfacturaConnector('OLD'))->withMockClient($efacturaMock)->messages(8000000000, 1);
    $efacturaMock->assertSentCount(2);
});
