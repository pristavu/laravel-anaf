<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Responses\TaxPayer;

use Pristavu\Anaf\Contracts\AnafResponse;
use Pristavu\Anaf\Dto\TaxPayer\BalanceSheet;

final readonly class BalanceSheetResponse implements AnafResponse
{
    /**
     * @param  BalanceSheet|null  $data  The balance sheet, or null when unavailable.
     */
    public function __construct(
        public bool $success,
        public ?BalanceSheet $data = null,
        public ?string $error = null,
    ) {}
}
