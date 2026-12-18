<?php

declare(strict_types=1);

namespace App\Libraries\Bank\Dto;

final readonly class RefundReceipt
{
    public function __construct(
        public string $bankRefundId,
        public int $amount,
    ) {
    }
}
