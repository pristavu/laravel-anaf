<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Dto\TaxPayer;

use Illuminate\Support\Collection;

/**
 * Typed view over the ANAF balance sheet ("bilant") web service response.
 */
final readonly class BalanceSheet
{
    /**
     * @param  Collection<int, BalanceSheetIndicator>  $indicators
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public int $cif,
        public int $year,
        public string $name,
        public ?string $caen_code,
        public ?string $caen_name,
        public Collection $indicators,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            cif: (int) ($data['cui'] ?? 0),
            year: (int) ($data['an'] ?? 0),
            name: (string) ($data['deno'] ?? ''),
            caen_code: isset($data['caen']) ? (string) $data['caen'] : null,
            caen_name: isset($data['den_caen']) ? (string) $data['den_caen'] : null,
            indicators: collect((array) ($data['i'] ?? []))
                ->map(fn (array $indicator): BalanceSheetIndicator => BalanceSheetIndicator::fromArray($indicator))
                ->values(),
            raw: $data,
        );
    }

    /**
     * Get an indicator value by its code (e.g. "I13" — cifra de afaceri neta).
     */
    public function indicator(string $code): ?BalanceSheetIndicator
    {
        return $this->indicators->first(fn (BalanceSheetIndicator $indicator): bool => $indicator->code === $code);
    }
}
