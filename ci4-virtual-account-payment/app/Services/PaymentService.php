<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentStatus;
use App\Domain\Exceptions\BankGatewayException;
use App\Domain\Exceptions\ConcurrencyConflictException;
use App\Domain\Exceptions\InvalidRefundAmountException;
use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Entities\Payment;
use App\Entities\Refund;
use App\Libraries\Bank\BankGatewayInterface;
use App\Libraries\Bank\Dto\IssueVirtualAccountCommand;
use App\Libraries\Bank\Dto\RefundCommand;
use App\Libraries\Transaction;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\RefundRepository;
use Config\Payment as PaymentConfig;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

/**
 * 가상계좌 발급 / 취소 / 환불 / 만료 처리.
 *
 * 원칙
 * 1. 외부(은행) 호출은 DB 트랜잭션 밖에서 합니다. 느린 외부 호출이 DB 잠금을 오래 잡지 않게 하기 위해서입니다.
 * 2. 상태 변경은 항상 상태 머신(enum)과 낙관적 잠금(version)을 거칩니다.
 * 3. 은행 호출과 DB 반영 사이에 실패하면 보상 처리(compensation)를 합니다.
 */
class PaymentService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly RefundRepository $refunds,
        private readonly BankGatewayInterface $bank,
        private readonly Transaction $transaction,
        private readonly PaymentConfig $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * 주문에 가상계좌를 발급합니다. (PENDING → AWAITING_DEPOSIT)
     */
    public function issueVirtualAccount(string $orderNo, string $bankCode, string $depositorName): Payment
    {
        $order = $this->orders->getByOrderNo($orderNo);
        if (! $order->statusEnum()->canTransitionTo(OrderStatus::AWAITING_DEPOSIT)) {
            throw new InvalidStateTransitionException("가상계좌를 발급할 수 없는 주문 상태입니다: {$order->status}");
        }

        $dueAt = new DateTimeImmutable("+{$this->config->depositDueHours} hours");
        $va    = $this->bank->issueVirtualAccount(
            new IssueVirtualAccountCommand($order->order_no, $order->amount, $bankCode, $depositorName, $dueAt)
        );

        try {
            return $this->transaction->run(function () use ($order, $va, $depositorName) {
                $payment = $this->payments->create([
                    'order_id'       => $order->id,
                    'payment_key'    => $va->paymentKey,
                    'bank_code'      => $va->bankCode,
                    'bank_name'      => $va->bankName,
                    'account_number' => $va->accountNumber,
                    'depositor_name' => $depositorName,
                    'amount'         => $order->amount,
                    'status'         => PaymentStatus::ISSUED->value,
                    'due_at'         => $va->dueAt->format('Y-m-d H:i:s'),
                ]);
                $this->orders->changeStatus($order, OrderStatus::AWAITING_DEPOSIT);

                return $payment;
            });
        } catch (ConcurrencyConflictException|InvalidStateTransitionException $e) {
            // 동시에 들어온 다른 발급 요청이 먼저 성공했습니다.
            // 은행에는 이미 계좌가 만들어졌으므로 닫아서 "주인 없는 계좌"를 남기지 않습니다.
            $this->compensateIssuedAccount($va->paymentKey);

            throw $e;
        }
    }

    /**
     * 입금 전 주문을 취소합니다. 가상계좌가 있으면 은행에서도 닫습니다.
     */
    public function cancel(string $orderNo): void
    {
        $order   = $this->orders->getByOrderNo($orderNo);
        $payment = $this->payments->findLatestByOrderId($order->id);

        if ($payment === null) {
            $this->orders->changeStatus($order, OrderStatus::CANCELLED);

            return;
        }

        if (! $payment->statusEnum()->canTransitionTo(PaymentStatus::CANCELLED)) {
            throw new InvalidStateTransitionException(
                "입금 전 가상계좌만 취소할 수 있습니다. 현재 상태: {$payment->status} (입금 후에는 환불 API를 쓰세요)"
            );
        }

        $this->bank->cancelVirtualAccount($payment->payment_key);

        $this->transaction->run(function () use ($order, $payment): void {
            $this->payments->transition($payment, PaymentStatus::CANCELLED, [
                'cancelled_at' => date('Y-m-d H:i:s'),
            ]);
            $this->orders->changeStatus($order, OrderStatus::CANCELLED);
        });
    }

    /**
     * 입금된 금액을 전액 또는 부분 환불합니다.
     *
     * 흐름: (1) DB에서 환불 금액을 먼저 "선점" → (2) 은행 환불 호출 → (3) 실패 시 선점 되돌리기
     * 선점 단계의 낙관적 잠금 덕분에, 동시에 두 환불 요청이 와도 환불 가능 금액을 넘길 수 없습니다.
     *
     * @param array{bank_code: string, account_number: string, holder: string} $refundAccount
     */
    public function refund(string $orderNo, int $amount, string $reason, array $refundAccount): Refund
    {
        $order   = $this->orders->getByOrderNo($orderNo);
        $payment = $this->payments->findLatestByOrderId($order->id);

        if ($payment === null || ! $order->statusEnum()->isRefundable()) {
            throw new InvalidStateTransitionException("환불할 수 없는 주문 상태입니다: {$order->status}");
        }
        if ($amount <= 0 || $amount > $payment->refundableAmount()) {
            throw new InvalidRefundAmountException(
                "환불 가능 금액은 {$payment->refundableAmount()}원입니다. 요청 금액: {$amount}원"
            );
        }

        $newRefunded = $payment->refunded_amount + $amount;
        $nextStatus  = $newRefunded === $payment->deposited_amount
            ? PaymentStatus::REFUNDED
            : PaymentStatus::PARTIALLY_REFUNDED;

        // (1) 선점
        [$reservedPayment, $reservedOrder] = $this->transaction->run(fn () => [
            $this->payments->transition($payment, $nextStatus, ['refunded_amount' => $newRefunded]),
            $this->orders->changeStatus($order, $nextStatus->toOrderStatus()),
        ]);

        $refundNo = 'RF' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        // (2) 은행 호출
        try {
            $receipt = $this->bank->refund(new RefundCommand(
                $payment->payment_key,
                $refundNo,
                $amount,
                $refundAccount['bank_code'],
                $refundAccount['account_number'],
                $refundAccount['holder'],
            ));
        } catch (BankGatewayException $e) {
            // (3) 보상: 선점했던 금액과 상태를 원래대로 되돌립니다.
            $this->transaction->run(function () use ($reservedPayment, $reservedOrder, $payment, $order): void {
                $this->payments->forceUpdate($reservedPayment, [
                    'status'          => $payment->status,
                    'refunded_amount' => $payment->refunded_amount,
                ]);
                $this->orders->forceStatus($reservedOrder, $order->statusEnum());
            });

            throw $e;
        }

        return $this->refunds->create([
            'payment_id'            => $payment->id,
            'refund_no'             => $refundNo,
            'bank_refund_id'        => $receipt->bankRefundId,
            'amount'                => $amount,
            'reason'                => $reason,
            'refund_bank_code'      => $refundAccount['bank_code'],
            'refund_account_number' => self::maskAccountNumber($refundAccount['account_number']),
            'refund_holder'         => $refundAccount['holder'],
        ]);
    }

    /**
     * 입금 기한이 지난 가상계좌를 만료시킵니다. (배치: php spark payments:expire)
     *
     * @return int 만료 처리한 건수
     */
    public function expireOverdue(?DateTimeImmutable $now = null): int
    {
        $now     = $now ?? new DateTimeImmutable();
        $expired = 0;

        foreach ($this->payments->findOverdue($now) as $payment) {
            try {
                $this->transaction->run(function () use ($payment): void {
                    $order = $this->orders->findById($payment->order_id);
                    $this->payments->transition($payment, PaymentStatus::EXPIRED);
                    $this->orders->changeStatus($order, OrderStatus::EXPIRED);
                });
                $expired++;
            } catch (ConcurrencyConflictException|InvalidStateTransitionException) {
                // 만료 직전에 입금 웹훅이 먼저 처리된 경우입니다. 입금이 우선이므로 건너뜁니다.
                $this->logger->info('만료 대상이 다른 요청에서 먼저 변경되어 건너뜀: ' . $payment->payment_key);
            }
        }

        return $expired;
    }

    public static function maskAccountNumber(string $accountNumber): string
    {
        $digits = preg_replace('/\D/', '', $accountNumber) ?? '';
        $length = strlen($digits);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($digits, 0, 3) . str_repeat('*', $length - 6) . substr($digits, -3);
    }

    private function compensateIssuedAccount(string $paymentKey): void
    {
        try {
            $this->bank->cancelVirtualAccount($paymentKey);
        } catch (BankGatewayException $e) {
            // 자동 보상도 실패하면 운영자가 대사(reconciliation)로 정리할 수 있게 남깁니다.
            $this->logger->critical("고아 가상계좌 취소 실패. 수동 확인 필요: {$paymentKey} ({$e->getMessage()})");
        }
    }
}
