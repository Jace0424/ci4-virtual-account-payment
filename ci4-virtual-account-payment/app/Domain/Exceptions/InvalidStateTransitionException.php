<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidStateTransitionException extends PaymentException
{
    public function __construct(string $message = '현재 상태에서는 요청한 작업을 할 수 없습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_STATE_TRANSITION';
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
