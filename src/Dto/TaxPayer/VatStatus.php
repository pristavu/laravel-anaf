<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Dto\TaxPayer;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Typed view over a "found" entry of the ANAF VAT status web service (v9).
 * The full raw payload is kept in $raw for fields not mapped here.
 */
final readonly class VatStatus
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public int $cif,
        public ?Carbon $date,
        public string $name,
        public string $address,
        public ?string $registration_number,
        public ?string $phone,
        public ?string $postal_code,
        public ?string $caen_code,
        public ?string $iban,
        public ?string $registration_status,
        public ?Carbon $registered_at,
        public bool $vat_payer,
        public bool $vat_on_collection,
        public bool $split_vat,
        public bool $inactive,
        public bool $efactura_registered,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $general = (array) Arr::get($data, 'date_generale', []);

        return new self(
            cif: (int) Arr::get($general, 'cui', 0),
            date: self::date(Arr::get($general, 'data')),
            name: (string) Arr::get($general, 'denumire', ''),
            address: (string) Arr::get($general, 'adresa', ''),
            registration_number: self::string(Arr::get($general, 'nrRegCom')),
            phone: self::string(Arr::get($general, 'telefon')),
            postal_code: self::string(Arr::get($general, 'codPostal')),
            caen_code: self::string(Arr::get($general, 'cod_CAEN')),
            iban: self::string(Arr::get($general, 'iban')),
            registration_status: self::string(Arr::get($general, 'stare_inregistrare')),
            registered_at: self::date(Arr::get($general, 'data_inregistrare')),
            vat_payer: (bool) Arr::get($data, 'inregistrare_scop_Tva.scpTVA', false),
            vat_on_collection: (bool) Arr::get($data, 'inregistrare_RTVAI.statusTvaIncasare', false),
            split_vat: (bool) Arr::get($data, 'inregistrare_SplitTVA.statusSplitTVA', false),
            inactive: (bool) Arr::get($data, 'stare_inactiv.statusInactivi', false),
            efactura_registered: (bool) Arr::get($general, 'statusRO_e_Factura', false),
            raw: $data,
        );
    }

    private static function string(mixed $value): ?string
    {
        $value = is_scalar($value) ? mb_trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    private static function date(mixed $value): ?Carbon
    {
        $value = self::string($value);

        return $value === null ? null : Carbon::parse($value);
    }
}
