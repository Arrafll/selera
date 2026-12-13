<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The chat model could not answer: network error, timeout, bad key, provider
 * outage. The original error is kept as the previous exception.
 */
class ChatModelUnavailable extends RuntimeException
{
    public static function from(\Throwable $e): self
    {
        return new self('Chat model unavailable: ' . $e->getMessage(), 0, $e);
    }
}
