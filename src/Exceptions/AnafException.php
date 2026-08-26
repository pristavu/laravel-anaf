<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Exceptions;

use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;

/**
 * Extends Saloon's RequestException so failed responses take part in the
 * connector retry loop (see config('anaf.retries')).
 */
class AnafException extends RequestException
{
    public function __construct(Response $response, string $message, int $code)
    {
        parent::__construct($response, $message, $code);
    }
}
