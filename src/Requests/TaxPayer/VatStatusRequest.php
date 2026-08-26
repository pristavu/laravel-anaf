<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Requests\TaxPayer;

use InvalidArgumentException;
use Pristavu\Anaf\Dto\TaxPayer\VatStatus;
use Pristavu\Anaf\Exceptions\AnafException;
use Pristavu\Anaf\Responses\TaxPayer\VatStatusResponse;
use Pristavu\Anaf\Support\Validate;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use Throwable;

/**
 * Check the VAT status of a specific Fiscal Identification Code (CIF) on a given date.
 *
 * @see https://static.anaf.ro/static/10/Anaf/Informatii_R/Servicii_web/doc_WS_V9.txt
 */
class VatStatusRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly int $cif,
        private readonly ?string $date,
    ) {
        if (! Validate::cif($this->cif)) {
            throw new InvalidArgumentException('The provided CIF is invalid.');
        }
    }

    public function resolveEndpoint(): string
    {
        return '/api/PlatitorTvaRest/v9/tva';
    }

    public function getRequestException(Response $response, ?Throwable $senderException): Throwable
    {
        return new AnafException(
            response: $response,
            message: $response->json('message') ?? $response->json('error') ?? $response->json('eroare') ?? 'Unknown error',
            code: $response->json('status') ?? $response->json('cod') ?? $senderException?->getCode() ?? 0,
        );
    }

    public function createDtoFromResponse(Response $response): VatStatusResponse
    {
        if ($response->json('eroare')) {
            return new VatStatusResponse(success: false, error: (string) $response->json('eroare'));
        }

        $found = $response->json('found.0');

        return new VatStatusResponse(
            success: $response->status() === 200,
            data: is_array($found) && $found !== [] ? VatStatus::fromArray($found) : null,
        );
    }

    /**
     * @return array<int, array{cui: int, data: string|null}>
     */
    protected function defaultBody(): array
    {
        return [
            [
                'cui' => $this->cif,
                'data' => $this->date,
            ],
        ];
    }
}
