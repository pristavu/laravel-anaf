<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Responses\Efactura;

use Illuminate\Support\Collection;
use Pristavu\Anaf\Contracts\AnafResponse;
use Pristavu\Anaf\Dto\Efactura\Message;

readonly class MessagesResponse implements AnafResponse
{
    /**
     * @param  Collection<int, Message>  $messages
     */
    public function __construct(
        public bool $success,
        public string $hash,
        public Collection $messages,
    ) {}

}
