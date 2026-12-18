<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\OrderStatus;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class OrderStatusTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{OrderStatus, OrderStatus, bool}>
     */
    public static function transitions(): iterable
    {
        yield '발급' => [OrderStatus::PENDING, OrderStatus::AWAITING_DEPOSIT, true];
        yield '입금' => [OrderStatus::AWAITING_DEPOSIT, OrderStatus::PAID, true];
        yield '입금 전 취소' => [OrderStatus::AWAITING_DEPOSIT, OrderStatus::CANCELLED, true];
        yield '기한 만료' => [OrderStatus::AWAITING_DEPOSIT, OrderStatus::EXPIRED, true];
        yield '부분 환불' => [OrderStatus::PAID, OrderStatus::PARTIALLY_REFUNDED, true];
        yield '추가 부분 환불' => [OrderStatus::PARTIALLY_REFUNDED, OrderStatus::PARTIALLY_REFUNDED, true];
        yield '전액 환불' => [OrderStatus::PARTIALLY_REFUNDED, OrderStatus::REFUNDED, true];
        yield '입금 없이 결제완료 불가' => [OrderStatus::PENDING, OrderStatus::PAID, false];
        yield '결제 후 취소 불가(환불로)' => [OrderStatus::PAID, OrderStatus::CANCELLED, false];
        yield '만료 후 입금 불가' => [OrderStatus::EXPIRED, OrderStatus::PAID, false];
        yield '환불 완료 후 변경 불가' => [OrderStatus::REFUNDED, OrderStatus::PAID, false];
    }

    #[DataProvider('transitions')]
    public function testTransitionRules(OrderStatus $from, OrderStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function testFinalStates(): void
    {
        $this->assertTrue(OrderStatus::REFUNDED->isFinal());
        $this->assertTrue(OrderStatus::CANCELLED->isFinal());
        $this->assertTrue(OrderStatus::EXPIRED->isFinal());
        $this->assertFalse(OrderStatus::PAID->isFinal());
    }
}
