<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class BankGatewayException extends PaymentException
{
    public function __construct(string $message = '은행 API 호출에 실패했습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'BANK_GATEWAY_ERROR';
    }

    public function httpStatus(): int
    {
        return 502;
    }
}
