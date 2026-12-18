<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class ValidationFailedException extends PaymentException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(private readonly array $errors, string $message = '요청 값이 올바르지 않습니다.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'VALIDATION_FAILED';
    }

    public function httpStatus(): int
    {
        return 422;
    }

    public function details(): array
    {
        return ['fields' => $this->errors];
    }
}
