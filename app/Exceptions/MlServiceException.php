<?php

namespace App\Exceptions;

use RuntimeException;

class MlServiceException extends RuntimeException
{
    public static function unavailable(string $message): self
    {
        return new self($message);
    }
}
