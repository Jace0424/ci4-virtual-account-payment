<?php

declare(strict_types=1);

namespace App\Libraries\Bank\Dto;

final readonly class RefundCommand
{
    public function __construct(
        public string $paymentKey,
        public string $refundNo,
        public int $amount,
        public string $refundBankCode,
        public string $refundAccountNumber,
        public string $refundHolder,
    ) {
    }
}
