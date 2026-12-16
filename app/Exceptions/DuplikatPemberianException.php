<?php

namespace App\Exceptions;

use App\Models\PemberianVitamin;
use RuntimeException;
use Throwable;

class DuplikatPemberianException extends RuntimeException
{
    public function __construct(
        public readonly PemberianVitamin $catatanBentrok,
        string $message,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
