<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Contracts;

interface Arrayable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
