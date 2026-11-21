<?php

declare(strict_types=1);

class ApiException extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $errorCode, string $msg)
    {
        parent::__construct($msg);
    }
}
