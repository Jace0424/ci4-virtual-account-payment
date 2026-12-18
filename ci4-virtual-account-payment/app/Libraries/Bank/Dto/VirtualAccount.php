<?php

declare(strict_types=1);

namespace App\Libraries\Bank\Dto;

use DateTimeImmutable;

final readonly class VirtualAccount
{
    public function __construct(
        public string $paymentKey,
        public string $bankCode,
        public string $bankName,
        public string $accountNumber,
        public DateTimeImmutable $dueAt,
    ) {
    }
}
