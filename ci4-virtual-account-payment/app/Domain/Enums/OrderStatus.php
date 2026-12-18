<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * 주문 상태 머신
 *
 *   PENDING ──발급──▶ AWAITING_DEPOSIT ──입금──▶ PAID ──부분환불──▶ PARTIALLY_REFUNDED
 *      │                   │   │                  │                     │
 *      │                   │   └─기한만료─▶ EXPIRED └──────전액환불──────┴──▶ REFUNDED
 *      └──────취소──────────┴──취소──▶ CANCELLED
 */
enum OrderStatus: string
{
    case PENDING            = 'PENDING';
    case AWAITING_DEPOSIT   = 'AWAITING_DEPOSIT';
    case PAID               = 'PAID';
    case PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';
    case REFUNDED           = 'REFUNDED';
    case CANCELLED          = 'CANCELLED';
    case EXPIRED            = 'EXPIRED';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING            => [self::AWAITING_DEPOSIT, self::CANCELLED],
            self::AWAITING_DEPOSIT   => [self::PAID, self::CANCELLED, self::EXPIRED],
            self::PAID               => [self::PARTIALLY_REFUNDED, self::REFUNDED],
            self::PARTIALLY_REFUNDED => [self::PARTIALLY_REFUNDED, self::REFUNDED],
            self::REFUNDED, self::CANCELLED, self::EXPIRED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function isRefundable(): bool
    {
        return $this === self::PAID || $this === self::PARTIALLY_REFUNDED;
    }
}
