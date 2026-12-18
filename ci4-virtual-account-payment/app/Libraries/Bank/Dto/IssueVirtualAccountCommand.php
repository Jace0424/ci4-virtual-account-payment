<?php

declare(strict_types=1);

namespace App\Libraries\Bank\Dto;

use DateTimeImmutable;

final readonly class IssueVirtualAccountCommand
{
    public function __construct(
        public string $orderNo,
        public int $amount,
        public string $bankCode,
        public string $depositorName,
        public DateTimeImmutable $dueAt,
    ) {
    }
}
