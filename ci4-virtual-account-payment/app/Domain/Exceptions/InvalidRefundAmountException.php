<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidRefundAmountException extends PaymentException
{
    public function __construct(string $message = '환불 가능 금액을 초과했습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_REFUND_AMOUNT';
    }

    public function httpStatus(): int
    {
        return 422;
    }
}
