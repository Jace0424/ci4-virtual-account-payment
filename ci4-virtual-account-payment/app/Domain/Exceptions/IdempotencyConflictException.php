<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class IdempotencyConflictException extends PaymentException
{
    public function __construct(string $message = '같은 Idempotency-Key 로 다른 요청이 들어왔습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'IDEMPOTENCY_CONFLICT';
    }

    public function httpStatus(): int
    {
        return 422;
    }
}
