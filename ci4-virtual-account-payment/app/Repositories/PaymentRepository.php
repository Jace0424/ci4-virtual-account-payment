<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Enums\PaymentStatus;
use App\Domain\Exceptions\ConcurrencyConflictException;
use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Entities\Payment;
use App\Models\PaymentModel;
use DateTimeInterface;

class PaymentRepository
{
    public function __construct(private readonly PaymentModel $model = new PaymentModel())
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Payment
    {
        $id = $this->model->insert($data + ['version' => 0], true);

        return $this->model->find($id);
    }

    public function findByPaymentKey(string $paymentKey): ?Payment
    {
        return $this->model->where('payment_key', $paymentKey)->first();
    }

    public function findLatestByOrderId(int $orderId): ?Payment
    {
        return $this->model->where('order_id', $orderId)->orderBy('id', 'DESC')->first();
    }

    /**
     * 입금 기한이 지났는데 아직 입금되지 않은 가상계좌.
     *
     * @return list<Payment>
     */
    public function findOverdue(DateTimeInterface $now, int $limit = 100): array
    {
        return $this->model
            ->where('status', PaymentStatus::ISSUED->value)
            ->where('due_at <', $now->format('Y-m-d H:i:s'))
            ->orderBy('id')
            ->findAll($limit);
    }

    /**
     * 상태 머신 규칙 확인 + 낙관적 잠금으로 상태와 부가 컬럼을 함께 바꿉니다.
     *
     * @param array<string, mixed> $changes
     */
    public function transition(Payment $payment, PaymentStatus $to, array $changes = []): Payment
    {
        $from = $payment->statusEnum();
        if (! $from->canTransitionTo($to)) {
            throw new InvalidStateTransitionException(
                "결제 상태를 {$from->value} 에서 {$to->value} 로 바꿀 수 없습니다."
            );
        }

        return $this->forceUpdate($payment, ['status' => $to->value] + $changes);
    }

    /**
     * 상태 머신을 거치지 않는 보상(롤백) 전용 업데이트. 버전 검사는 그대로 합니다.
     *
     * @param array<string, mixed> $changes
     */
    public function forceUpdate(Payment $payment, array $changes): Payment
    {
        $db = $this->model->db;
        $db->table('payments')
            ->set($changes)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->set('version', 'version + 1', false)
            ->where('id', $payment->id)
            ->where('version', $payment->version)
            ->update();

        if ($db->affectedRows() !== 1) {
            throw new ConcurrencyConflictException();
        }

        return $this->model->find($payment->id);
    }
}
