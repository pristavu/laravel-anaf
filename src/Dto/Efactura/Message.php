<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Dto\Efactura;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Pristavu\Anaf\Enums\MessageType;
use Saloon\Http\Response;

readonly class Message
{
    public function __construct(
        public int $cif,
        public int $upload_id,
        public int $download_id,
        public Carbon $created_at,
        public MessageType $type,
        public string $description,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromResponse(array $data): self
    {

        return new self(
            cif: (int) $data['cif'],
            upload_id: (int) $data['id_solicitare'],
            download_id: (int) $data['id'],
            created_at: Carbon::createFromFormat('YmdHi', (string) $data['data_creare']) ?: Carbon::now(),
            type: match ($data['tip']) {
                'FACTURA TRIMISA' => MessageType::SENT,
                'FACTURA PRIMITA' => MessageType::RECEIVED,
                'ERORI FACTURA' => MessageType::ERROR,
                default => MessageType::MESSAGE,
            },
            description: (string) $data['detalii'],

        );
    }

    /**
     * @return Collection<int, Message>
     */
    public static function collect(Response $response): Collection
    {
        /** @var array<int, array<string, mixed>> $items */
        $items = (array) $response->json('mesaje', []);

        return collect($items)
            ->map(fn (array $item): Message => self::fromResponse($item))
            ->values();
    }
}
