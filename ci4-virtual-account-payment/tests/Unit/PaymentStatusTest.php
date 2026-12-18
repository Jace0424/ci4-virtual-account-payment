<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentStatus;
use CodeIgniter\Test\CIUnitTestCase;

final class PaymentStatusTest extends CIUnitTestCase
{
    public function testIssuedCanBeDepositedCancelledOrExpired(): void
    {
        $this->assertTrue(PaymentStatus::ISSUED->canTransitionTo(PaymentStatus::DEPOSITED));
        $this->assertTrue(PaymentStatus::ISSUED->canTransitionTo(PaymentStatus::CANCELLED));
        $this->assertTrue(PaymentStatus::ISSUED->canTransitionTo(PaymentStatus::EXPIRED));
        $this->assertFalse(PaymentStatus::ISSUED->canTransitionTo(PaymentStatus::REFUNDED));
    }

    public function testDepositedCannotBeCancelled(): void
    {
        $this->assertFalse(PaymentStatus::DEPOSITED->canTransitionTo(PaymentStatus::CANCELLED));
        $this->assertFalse(PaymentStatus::DEPOSITED->canTransitionTo(PaymentStatus::DEPOSITED));
    }

    public function testEveryPaymentStatusMapsToAnOrderStatus(): void
    {
        foreach (PaymentStatus::cases() as $status) {
            $this->assertInstanceOf(OrderStatus::class, $status->toOrderStatus());
        }
        $this->assertSame(OrderStatus::PAID, PaymentStatus::DEPOSITED->toOrderStatus());
    }
}
