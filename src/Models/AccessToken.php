<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Models;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;
use Pristavu\Anaf\Database\Factories\AccessTokenFactory;
use Saloon\Http\Auth\AccessTokenAuthenticator;

/**
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string $access_token
 * @property string|null $refresh_token
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class AccessToken extends Model
{
    /** @use HasFactory<AccessTokenFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'access_token',
        'refresh_token',
        'expires_at',
    ];

    /**
     * Returns an AccessTokenAuthenticator instance for use with Saloon connectors.
     */
    public function authenticator(): AccessTokenAuthenticator
    {
        $expiresAt = $this->getAttribute('expires_at');

        return new AccessTokenAuthenticator(
            accessToken: $this->getAttribute('access_token'),
            refreshToken: $this->getAttribute('refresh_token'),
            expiresAt: $expiresAt instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($expiresAt) : null,
        );
    }

    /**
     * Persist the values of a (refreshed) authenticator on this model.
     */
    public function storeAuthenticator(AccessTokenAuthenticator $authenticator): self
    {
        $this->forceFill([
            'access_token' => $authenticator->getAccessToken(),
            'refresh_token' => $authenticator->getRefreshToken(),
            'expires_at' => $authenticator->getExpiresAt(),
        ])->save();

        return $this;
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'provider' => 'string',
            'access_token' => 'string',
            'refresh_token' => 'string',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
