<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Enums\OrderStatus;
use App\Entities\Order;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\RefundRepository;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly RefundRepository $refunds,
    ) {
    }

    public function createOrder(string $customerName, string $productName, int $amount): Order
    {
        return $this->orders->create([
            'order_no'      => $this->generateOrderNo(),
            'customer_name' => $customerName,
            'product_name'  => $productName,
            'amount'        => $amount,
            'status'        => OrderStatus::PENDING->value,
        ]);
    }

    /**
     * 주문 + 최신 가상계좌 + 환불 내역을 API 응답 형태로 묶습니다.
     *
     * @return array<string, mixed>
     */
    public function getOrderDetail(string $orderNo): array
    {
        $order   = $this->orders->getByOrderNo($orderNo);
        $payment = $this->payments->findLatestByOrderId($order->id);

        return [
            'order'   => $order->toApiArray(),
            'payment' => $payment?->toApiArray(),
            'refunds' => $payment === null ? [] : array_map(
                static fn ($refund) => $refund->toApiArray(),
                $this->refunds->findByPaymentId($payment->id),
            ),
        ];
    }

    private function generateOrderNo(): string
    {
        return 'ORD' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));
    }
}
