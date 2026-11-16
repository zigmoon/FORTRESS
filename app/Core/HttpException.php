<?php

declare(strict_types=1);

namespace Fortress\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $status,
        string $message = '',
        public readonly array $headers = []
    ) {
        parent::__construct($message !== '' ? $message : self::reason($status));
    }

    public static function reason(int $status): string
    {
        return match ($status) {
            400 => 'Bad request',
            401 => 'Authentication required',
            403 => 'Forbidden',
            404 => 'Not found',
            405 => 'Method not allowed',
            409 => 'Conflict',
            413 => 'Payload too large',
            415 => 'Unsupported media type',
            419 => 'Page expired',
            422 => 'Validation failed',
            429 => 'Too many requests',
            default => 'Server error',
        };
    }
}
