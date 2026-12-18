<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidSignatureException extends PaymentException
{
    public function __construct(string $message = '웹훅 서명이 올바르지 않습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_SIGNATURE';
    }

    public function httpStatus(): int
    {
        return 401;
    }
}
