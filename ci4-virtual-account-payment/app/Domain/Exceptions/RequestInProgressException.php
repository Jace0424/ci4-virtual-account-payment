<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class RequestInProgressException extends PaymentException
{
    public function __construct(string $message = '같은 Idempotency-Key 의 요청이 아직 처리 중입니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'REQUEST_IN_PROGRESS';
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
