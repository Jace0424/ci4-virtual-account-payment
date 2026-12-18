<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class ConcurrencyConflictException extends PaymentException
{
    public function __construct(string $message = '다른 요청이 먼저 처리되었습니다. 다시 시도해 주세요.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'CONCURRENCY_CONFLICT';
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
