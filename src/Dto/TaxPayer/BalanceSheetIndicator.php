<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Dto\TaxPayer;

final readonly class BalanceSheetIndicator
{
    public function __construct(
        public string $code,
        public string $name,
        public float $value,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: (string) ($data['indicator'] ?? ''),
            name: (string) ($data['val_den_indicator'] ?? ''),
            value: (float) ($data['val_indicator'] ?? 0),
        );
    }
}
