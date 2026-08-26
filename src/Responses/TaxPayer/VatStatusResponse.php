<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Responses\TaxPayer;

use Pristavu\Anaf\Contracts\AnafResponse;
use Pristavu\Anaf\Dto\TaxPayer\VatStatus;

final readonly class VatStatusResponse implements AnafResponse
{
    /**
     * @param  VatStatus|null  $data  The VAT status, or null when the CIF was not found.
     */
    public function __construct(
        public bool $success,
        public ?VatStatus $data = null,
        public ?string $error = null,
    ) {}
}
