<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Pristavu\Anaf\Connectors\EfacturaConnector;
use Pristavu\Anaf\Facades\Anaf;
use Pristavu\Anaf\Models\AccessToken;
use Pristavu\Anaf\Requests\Efactura\MessagesRequest;
use Saloon\Http\Auth\AccessTokenAuthenticator;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\OAuth2\GetRefreshTokenRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;

function messagesOk(): MockResponse
{
    return MockResponse::make(body: ['serial' => 'x', 'mesaje' => []], status: 200);
}

function refreshOk(): MockResponse
{
    return MockResponse::make(body: [
        'access_token' => 'NEW_ACCESS',
        'refresh_token' => 'NEW_REFRESH',
        'expires_in' => 3600,
    ], status: 200);
}

function sentBearer(string $token): Closure
{
    return fn (Request $request, Response $response): bool => $response->getPendingRequest()->headers()->get('Authorization') === 'Bearer '.$token;
}

beforeEach(fn () => config()->set('anaf.efactura.rate_limit.enabled', false));

it('accepts an AccessTokenAuthenticator and sends it as bearer', function (): void {
    $mockClient = new MockClient([MessagesRequest::class => messagesOk()]);
    $authenticator = new AccessTokenAuthenticator('ACCESS', 'REFRESH', new DateTimeImmutable('+1 hour'));

    Anaf::eFactura($authenticator)->withMockClient($mockClient)->messages(8000000000, 1);

    $mockClient->assertSent(sentBearer('ACCESS'));
});

it('transparently refreshes an expired token and notifies the callback', function (): void {
    config()->set('anaf.oauth', ['client_id' => 'id', 'client_secret' => 'secret', 'redirect_uri' => 'http://localhost/cb']);

    $oauthMock = new MockClient([GetRefreshTokenRequest::class => refreshOk()]);
    $efacturaMock = new MockClient([MessagesRequest::class => messagesOk()]);

    $expired = new AccessTokenAuthenticator('OLD_ACCESS', 'OLD_REFRESH', new DateTimeImmutable('-1 hour'));
    $received = null;

    $connector = (new EfacturaConnector($expired))
        ->usingOAuthConnector(Anaf::oauth()->withMockClient($oauthMock))
        ->onTokenRefresh(function (AccessTokenAuthenticator $authenticator) use (&$received): void {
            $received = $authenticator;
        })
        ->withMockClient($efacturaMock);

    $connector->messages(8000000000, 1);

    expect($received)->toBeInstanceOf(AccessTokenAuthenticator::class)
        ->and($received->getAccessToken())->toBe('NEW_ACCESS')
        ->and($received->getRefreshToken())->toBe('NEW_REFRESH')
        ->and($connector->getAuthenticator())->toBe($received);

    $oauthMock->assertSentCount(1);
    $efacturaMock->assertSent(sentBearer('NEW_ACCESS'));
});

it('does not refresh a token that has not expired', function (): void {
    $oauthMock = new MockClient([GetRefreshTokenRequest::class => refreshOk()]);
    $efacturaMock = new MockClient([MessagesRequest::class => messagesOk()]);

    $valid = new AccessTokenAuthenticator('ACCESS', 'REFRESH', new DateTimeImmutable('+1 hour'));

    (new EfacturaConnector($valid))
        ->usingOAuthConnector(Anaf::oauth('id', 'secret', 'http://localhost/cb')->withMockClient($oauthMock))
        ->withMockClient($efacturaMock)
        ->messages(8000000000, 1);

    $oauthMock->assertNothingSent();
});

it('refreshes and persists the token when given an AccessToken model', function (): void {
    Schema::create('access_tokens', function (Illuminate\Database\Schema\Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->string('provider');
        $table->string('access_token', 2048);
        $table->string('refresh_token', 2048)->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });

    $model = AccessToken::create([
        'user_id' => 1,
        'provider' => 'anaf',
        'access_token' => 'OLD_ACCESS',
        'refresh_token' => 'OLD_REFRESH',
        'expires_at' => now()->subHour(),
    ]);

    $oauthMock = new MockClient([GetRefreshTokenRequest::class => refreshOk()]);
    $efacturaMock = new MockClient([MessagesRequest::class => messagesOk()]);

    Anaf::eFactura($model)
        ->usingOAuthConnector(Anaf::oauth('id', 'secret', 'http://localhost/cb')->withMockClient($oauthMock))
        ->withMockClient($efacturaMock)
        ->messages(8000000000, 1);

    $model->refresh();

    expect($model->access_token)->toBe('NEW_ACCESS')
        ->and($model->refresh_token)->toBe('NEW_REFRESH')
        ->and($model->expires_at?->isFuture())->toBeTrue();
});
