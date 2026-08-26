<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Requests\Efactura;

use Pristavu\Anaf\Enums\DocumentStandard;
use Pristavu\Anaf\Exceptions\AnafException;
use Pristavu\Anaf\Responses\Efactura\ConvertInvoiceErrorResponse;
use Pristavu\Anaf\Responses\Efactura\ConvertInvoiceResponse;
use RuntimeException;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasXmlBody;
use Throwable;

/**
 * Convert an e-invoice XML file or content to PDF.
 *
 * @see https://mfinante.gov.ro/static/10/eFactura/xmltopdf.html
 */
final class ConvertInvoiceRequest extends Request implements HasBody
{
    use HasXmlBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $xml,
        private readonly DocumentStandard $standard = DocumentStandard::FACT1,
        private readonly bool $withoutValidation = false,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return '/transformare/'.$this->standard->value.($this->withoutValidation ? '/DA' : '');
    }

    public function getRequestException(Response $response, ?Throwable $senderException): Throwable
    {
        return new AnafException(
            response: $response,
            message: $response->json('message') ?? $response->json('error') ?? 'Unknown error',
            code: $response->json('status') ?? $senderException?->getCode() ?? 0,
        );
    }

    public function createDtoFromResponse(Response $response): ConvertInvoiceResponse|ConvertInvoiceErrorResponse
    {

        if ($response->header('Content-Type') === 'application/json' && $response->json('stare') === 'nok') {
            return ConvertInvoiceErrorResponse::fromResponse($response);
        }

        return ConvertInvoiceResponse::fromResponse($response);
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'text/plain',
            'Accept' => '*/*',
        ];
    }

    protected function defaultBody(): string
    {
        if (file_exists($this->xml)) {
            $content = file_get_contents($this->xml);

            if ($content === false) {
                throw new RuntimeException(sprintf('Unable to read the XML file "%s".', $this->xml));
            }

            return $content;
        }

        return $this->xml;
    }
}
