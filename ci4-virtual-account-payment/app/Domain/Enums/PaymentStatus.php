<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * 가상계좌(결제) 상태 머신
 *
 *   ISSUED ──입금──▶ DEPOSITED ──부분환불──▶ PARTIALLY_REFUNDED ──▶ REFUNDED
 *     │  │              └───────────전액환불──────────────────────▶ REFUNDED
 *     │  └─기한만료─▶ EXPIRED
 *     └───취소────▶ CANCELLED
 */
enum PaymentStatus: string
{
    case ISSUED             = 'ISSUED';
    case DEPOSITED          = 'DEPOSITED';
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
            self::ISSUED             => [self::DEPOSITED, self::CANCELLED, self::EXPIRED],
            self::DEPOSITED          => [self::PARTIALLY_REFUNDED, self::REFUNDED],
            self::PARTIALLY_REFUNDED => [self::PARTIALLY_REFUNDED, self::REFUNDED],
            self::REFUNDED, self::CANCELLED, self::EXPIRED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function toOrderStatus(): OrderStatus
    {
        return match ($this) {
            self::ISSUED             => OrderStatus::AWAITING_DEPOSIT,
            self::DEPOSITED          => OrderStatus::PAID,
            self::PARTIALLY_REFUNDED => OrderStatus::PARTIALLY_REFUNDED,
            self::REFUNDED           => OrderStatus::REFUNDED,
            self::CANCELLED          => OrderStatus::CANCELLED,
            self::EXPIRED            => OrderStatus::EXPIRED,
        };
    }
}
