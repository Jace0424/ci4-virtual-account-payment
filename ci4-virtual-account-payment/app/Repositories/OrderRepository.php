<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Enums\OrderStatus;
use App\Domain\Exceptions\ConcurrencyConflictException;
use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Domain\Exceptions\NotFoundException;
use App\Entities\Order;
use App\Models\OrderModel;

class OrderRepository
{
    public function __construct(private readonly OrderModel $model = new OrderModel())
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Order
    {
        $id = $this->model->insert($data + ['version' => 0], true);

        return $this->model->find($id);
    }

    public function findByOrderNo(string $orderNo): ?Order
    {
        return $this->model->where('order_no', $orderNo)->first();
    }

    public function getByOrderNo(string $orderNo): Order
    {
        return $this->findByOrderNo($orderNo)
            ?? throw new NotFoundException("주문을 찾을 수 없습니다: {$orderNo}");
    }

    public function findById(int $id): ?Order
    {
        return $this->model->find($id);
    }

    /**
     * 상태 머신 규칙을 확인한 뒤, 낙관적 잠금(version)으로 상태를 바꿉니다.
     * 그 사이 다른 요청이 같은 주문을 바꿨다면 ConcurrencyConflictException 이 납니다.
     */
    public function changeStatus(Order $order, OrderStatus $to): Order
    {
        $from = $order->statusEnum();
        if (! $from->canTransitionTo($to)) {
            throw new InvalidStateTransitionException(
                "주문 상태를 {$from->value} 에서 {$to->value} 로 바꿀 수 없습니다."
            );
        }

        return $this->forceStatus($order, $to);
    }

    /**
     * 상태 머신을 거치지 않는 보상(롤백) 전용 메서드. 버전 검사는 그대로 합니다.
     */
    public function forceStatus(Order $order, OrderStatus $to): Order
    {
        $db = $this->model->db;
        $db->table('orders')
            ->set('status', $to->value)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->set('version', 'version + 1', false)
            ->where('id', $order->id)
            ->where('version', $order->version)
            ->update();

        if ($db->affectedRows() !== 1) {
            throw new ConcurrencyConflictException();
        }

        return $this->model->find($order->id);
    }
}
