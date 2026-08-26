<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Responses\TaxPayer;

use Illuminate\Support\Collection;
use Pristavu\Anaf\Contracts\AnafResponse;
use Pristavu\Anaf\Dto\TaxPayer\VatStatus;

final readonly class VatStatusBatchResponse implements AnafResponse
{
    /**
     * @param  Collection<int, VatStatus>  $found  VAT statuses keyed by CIF.
     * @param  Collection<int, int>  $notFound  CIFs that ANAF could not find.
     */
    public function __construct(
        public bool $success,
        public Collection $found,
        public Collection $notFound,
        public ?string $error = null,
    ) {}
}
