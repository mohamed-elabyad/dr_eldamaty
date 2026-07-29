<?php

namespace App\Exceptions;

use Exception;

abstract class InternalException extends Exception
{
    protected ?string $description;

    final public function __construct(
        int $statusCode,
        string $message
    ) {
        parent::__construct($message, $statusCode);
    }

    final public static function new(
        int $statusCode,
        string $message = '',
        ?string $description = null,
    ): static {
        $exception = new static(
            $statusCode,
            $message
        );
        $exception->description = $description;

        return $exception;
    }

    public function getDescription(): string
    {
        return $this->description ?? 'No additional description.';
    }
}
