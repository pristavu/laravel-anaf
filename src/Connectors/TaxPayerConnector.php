<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Connectors;

use Pristavu\Anaf\Concerns\SupportTaxPayer;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;

final class TaxPayerConnector extends Connector
{
    use AlwaysThrowOnErrors;
    use SupportTaxPayer;

    public ?int $tries;

    public ?int $retryInterval;

    public ?bool $useExponentialBackoff;

    private int $timeoutInSeconds;

    public function __construct()
    {

        $this->timeoutInSeconds = (int) config('anaf.request_timeout', 15);
        $this->tries = max(1, (int) config('anaf.retries.tries', 1));
        $this->retryInterval = (int) config('anaf.retries.interval', 500);
        $this->useExponentialBackoff = (bool) config('anaf.retries.exponential_backoff', true);
    }

    public function setTimeout(int $timeoutInSeconds): self
    {
        $this->timeoutInSeconds = $timeoutInSeconds;

        return $this;
    }

    public function resolveBaseUrl(): string
    {
        return 'https://webservicesp.anaf.ro';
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
            // Optional egress proxy for the public web services (ANAF_PROXY).
            'proxy' => config('anaf.proxy'),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
