<?php

declare(strict_types=1);

use Pristavu\Anaf\Models\AccessToken;
use Saloon\Http\Auth\AccessTokenAuthenticator;

it('builds an authenticator with a DateTimeImmutable expiry', function (): void {
    $token = new AccessToken([
        'user_id' => 1,
        'provider' => 'anaf',
        'access_token' => 'ACCESS',
        'refresh_token' => 'REFRESH',
        'expires_at' => '2030-01-01 00:00:00',
    ]);

    $authenticator = $token->authenticator();

    expect($authenticator)->toBeInstanceOf(AccessTokenAuthenticator::class)
        ->and($authenticator->getAccessToken())->toBe('ACCESS')
        ->and($authenticator->getRefreshToken())->toBe('REFRESH')
        ->and($authenticator->getExpiresAt())->toBeInstanceOf(DateTimeImmutable::class)
        ->and($authenticator->getExpiresAt()->format('Y-m-d'))->toBe('2030-01-01')
        ->and($authenticator->hasExpired())->toBeFalse();
});

it('builds an authenticator without expiry when expires_at is null', function (): void {
    $token = new AccessToken(['access_token' => 'ACCESS', 'refresh_token' => null, 'expires_at' => null]);

    $authenticator = $token->authenticator();

    expect($authenticator->getExpiresAt())->toBeNull()
        ->and($authenticator->getRefreshToken())->toBeNull();
});
