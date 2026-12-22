<?php

namespace App\Exceptions;

use RuntimeException;

class OccupancyException extends RuntimeException
{
    /** true = يمكن للمشرف التأكيد والمتابعة (force). */
    public function __construct(string $message, public bool $needsConfirm = false)
    {
        parent::__construct($message);
    }
}
