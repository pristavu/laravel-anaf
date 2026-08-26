<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Connectors;

use Closure;
use Override;
use Pristavu\Anaf\Anaf;
use Pristavu\Anaf\Concerns\SupportEfactura;
use Pristavu\Anaf\Requests\Efactura\DownloadInvoiceRequest;
use Pristavu\Anaf\Requests\Efactura\MessagesPaginatedRequest;
use Pristavu\Anaf\Requests\Efactura\MessagesRequest;
use Pristavu\Anaf\Requests\Efactura\MessageStatusRequest;
use Pristavu\Anaf\Requests\Efactura\UploadInvoiceRequest;
use Saloon\Contracts\Authenticator;
use Saloon\Http\Auth\AccessTokenAuthenticator;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\RateLimitPlugin\Contracts\RateLimitStore;
use Saloon\RateLimitPlugin\Limit;
use Saloon\RateLimitPlugin\Stores\LaravelCacheStore;
use Saloon\RateLimitPlugin\Traits\HasRateLimits;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;

final class EfacturaConnector extends Connector
{
    use AlwaysThrowOnErrors;
    use HasRateLimits;
    use SupportEfactura;

    public ?int $tries;

    public ?int $retryInterval;

    public ?bool $useExponentialBackoff;

    private bool $testMode;

    private int $timeoutInSeconds;

    /** Caching disabled globally via config (persists across requests). */
    private bool $cachingDisabledByConfig;

    /** One-shot flag: disable caching for the next request only. */
    private bool $disableCaching = false;

    /** One-shot flag: invalidate the cache for the next request only. */
    private bool $invalidateCache = false;

    /** The request currently being sent (used to resolve per-endpoint rate limits). */
    private ?Request $currentRequest = null;

    /** Callback invoked with the new authenticator after a transparent token refresh. */
    private ?Closure $onTokenRefresh = null;

    /** Connector used to refresh expired access tokens (defaults to Anaf::oauth()). */
    private ?OAuthConnector $oauthConnector = null;

    public function __construct(
        private readonly string|AccessTokenAuthenticator $accessToken,
    ) {
        $this->testMode = config('anaf.efactura.test_mode', false);
        $this->timeoutInSeconds = (int) config('anaf.request_timeout', 15);
        $this->tries = max(1, (int) config('anaf.retries.tries', 1));
        $this->retryInterval = (int) config('anaf.retries.interval', 500);
        $this->useExponentialBackoff = (bool) config('anaf.retries.exponential_backoff', true);
        $this->cachingDisabledByConfig = (bool) config('anaf.efactura.cache.enabled', true) === false;
        $this->rateLimitingEnabled = (bool) config('anaf.efactura.rate_limit.enabled', true);
    }

    /**
     * Register a callback that receives the refreshed AccessTokenAuthenticator whenever the
     * connector transparently refreshes an expired token (e.g. to persist it).
     *
     * @param  Closure(AccessTokenAuthenticator): void  $callback
     */
    public function onTokenRefresh(Closure $callback): self
    {
        $this->onTokenRefresh = $callback;

        return $this;
    }

    /**
     * Use a specific OAuth connector for token refreshes (defaults to Anaf::oauth()).
     */
    public function usingOAuthConnector(OAuthConnector $connector): self
    {
        $this->oauthConnector = $connector;

        return $this;
    }

    /**
     * Refresh the access token if it has expired and a refresh token is available.
     * Returns the (possibly new) authenticator, or null when a plain string token is used.
     */
    public function refreshTokenIfExpired(): ?AccessTokenAuthenticator
    {
        $authenticator = $this->getAuthenticator();

        if (! $authenticator instanceof AccessTokenAuthenticator) {
            return null;
        }

        if ($authenticator->hasNotExpired() || $authenticator->isNotRefreshable()) {
            return $authenticator;
        }

        $oauth = $this->oauthConnector ?? Anaf::oauth();

        /** @var AccessTokenAuthenticator $refreshed */
        $refreshed = $oauth->refreshAccessToken($authenticator);

        $this->authenticate($refreshed);

        if ($this->onTokenRefresh instanceof Closure) {
            ($this->onTokenRefresh)($refreshed);
        }

        return $refreshed;
    }

    #[Override]
    public function boot(PendingRequest $pendingRequest): void
    {
        $this->currentRequest = $pendingRequest->getRequest();

        $refreshed = $this->refreshTokenIfExpired();

        if ($refreshed instanceof AccessTokenAuthenticator) {
            $pendingRequest->authenticate($refreshed);
        }
    }

    /**
     * Invalidate the cache for the next request.
     */
    public function invalidateCache(): self
    {
        $this->invalidateCache = true;

        return $this;
    }

    /**
     * Disable caching for the next request.
     */
    public function disableCaching(): self
    {
        $this->disableCaching = true;

        return $this;
    }

    /**
     * Whether caching is disabled for the next request (via config or explicitly).
     */
    public function isCachingDisabled(): bool
    {
        return $this->cachingDisabledByConfig || $this->disableCaching;
    }

    /**
     * Whether the cache should be invalidated for the next request.
     */
    public function shouldInvalidateCache(): bool
    {
        return $this->invalidateCache;
    }

    /**
     * Reset the one-shot cache flags after they have been applied to a request.
     */
    public function consumeCacheFlags(): void
    {
        $this->invalidateCache = false;
        $this->disableCaching = false;
    }

    /**
     * Enable test mode for the connector.
     * This will switch the base URL to the test environment.
     */
    public function inTestMode(): self
    {
        $this->testMode = true;

        return $this;
    }

    public function inLiveMode(): self
    {
        $this->testMode = false;

        return $this;
    }

    public function setTimeout(int $timeoutInSeconds): self
    {
        $this->timeoutInSeconds = $timeoutInSeconds;

        return $this;
    }

    public function resolveBaseUrl(): string
    {
        return $this->testMode
            ? 'https://api.anaf.ro/test/FCTEL/rest'
            : 'https://api.anaf.ro/prod/FCTEL/rest';
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return array_filter([
            'timeout' => $this->timeoutInSeconds,
            // Optional egress proxy (ANAF_PROXY).
            'proxy' => config('anaf.proxy'),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    protected function defaultAuth(): ?Authenticator
    {
        if ($this->accessToken instanceof AccessTokenAuthenticator) {
            return $this->accessToken;
        }

        return blank($this->accessToken) ? null : new TokenAuthenticator($this->accessToken);
    }

    /**
     * Per-endpoint daily limits, scoped to the current access token.
     *
     * @return array<Limit>
     */
    protected function resolveLimits(): array
    {
        $perDay = (array) config('anaf.efactura.rate_limit.per_day', []);
        $request = $this->currentRequest;

        $limit = static fn (string $group, ?string $suffix = null): ?Limit => isset($perDay[$group]) && (int) $perDay[$group] > 0
            ? Limit::allow((int) $perDay[$group])->everyDay()->name($group.($suffix === null ? '' : ':'.$suffix))
            : null;

        $limits = match (true) {
            $request instanceof MessagesRequest, $request instanceof MessagesPaginatedRequest => [$limit('messages')],
            $request instanceof UploadInvoiceRequest => [$limit('upload')],
            $request instanceof MessageStatusRequest => [$limit('status')],
            $request instanceof DownloadInvoiceRequest => [$limit('download', (string) $request->downloadId)],
            default => [],
        };

        return array_filter($limits);
    }

    protected function getLimiterPrefix(): string
    {
        // Use the current authenticator so counters follow the token after a transparent refresh.
        $authenticator = $this->getAuthenticator();

        $token = match (true) {
            $authenticator instanceof AccessTokenAuthenticator => $authenticator->getAccessToken(),
            $authenticator instanceof TokenAuthenticator => $authenticator->token,
            $this->accessToken instanceof AccessTokenAuthenticator => $this->accessToken->getAccessToken(),
            default => $this->accessToken,
        };

        return 'anaf_efactura_'.mb_substr(hash('sha256', $token), 0, 16);
    }

    protected function resolveRateLimitStore(): RateLimitStore
    {
        $store = config('anaf.efactura.rate_limit.store') ?? config('anaf.efactura.cache.store', 'file');

        return new LaravelCacheStore(cache()->store($store));
    }
}
