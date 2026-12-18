<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class NotFoundException extends PaymentException
{
    public function __construct(string $message = '리소스를 찾을 수 없습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'NOT_FOUND';
    }

    public function httpStatus(): int
    {
        return 404;
    }
}
