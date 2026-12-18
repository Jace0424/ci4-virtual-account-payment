<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidWebhookPayloadException extends PaymentException
{
    public function __construct(string $message = '웹훅 본문 형식이 올바르지 않습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_WEBHOOK_PAYLOAD';
    }

    public function httpStatus(): int
    {
        return 400;
    }
}
