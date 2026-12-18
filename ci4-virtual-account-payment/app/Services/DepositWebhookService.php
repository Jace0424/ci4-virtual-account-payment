<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentStatus;
use App\Domain\Exceptions\InvalidWebhookPayloadException;
use App\Libraries\Bank\WebhookSigner;
use App\Libraries\Transaction;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\WebhookEventRepository;
use Psr\Log\LoggerInterface;

/**
 * 은행 입금 통보(웹훅) 처리.
 *
 * 1. 서명 검증 (위변조, 재전송 방지)
 * 2. event_id 로 중복 수신 차단 (은행은 응답을 못 받으면 같은 이벤트를 다시 보냅니다)
 * 3. 금액 검증 후 결제/주문 상태 변경
 *
 * 모든 단계는 하나의 트랜잭션입니다. 처리 중 예외가 나면 이벤트 기록까지 롤백되므로
 * 은행의 재시도 때 다시 처리할 수 있습니다.
 */
class DepositWebhookService
{
    public const EVENT_DEPOSIT_COMPLETED = 'DEPOSIT_COMPLETED';

    public function __construct(
        private readonly WebhookSigner $signer,
        private readonly WebhookEventRepository $events,
        private readonly PaymentRepository $payments,
        private readonly OrderRepository $orders,
        private readonly Transaction $transaction,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(string $rawBody, ?string $timestamp, ?string $signature): WebhookResult
    {
        $this->signer->verify($rawBody, $timestamp, $signature);
        $payload = $this->parse($rawBody);

        return $this->transaction->run(function () use ($payload, $rawBody): WebhookResult {
            $eventId = $payload['event_id'];

            if (! $this->events->insertIfAbsent($eventId, $payload['event_type'], $payload['payment_key'], $rawBody)) {
                return new WebhookResult(WebhookResult::DUPLICATE, $eventId, '이미 처리한 이벤트입니다.');
            }

            $result = $this->applyDeposit($payload);
            $this->events->markResult($eventId, $result->result, $result->message);

            return $result;
        });
    }

    /**
     * @param array{event_id: string, event_type: string, payment_key: string, amount: int, deposited_at: string} $payload
     */
    private function applyDeposit(array $payload): WebhookResult
    {
        $eventId = $payload['event_id'];
        $payment = $this->payments->findByPaymentKey($payload['payment_key']);

        if ($payment === null) {
            return new WebhookResult(WebhookResult::IGNORED, $eventId, '알 수 없는 payment_key 입니다.');
        }

        if ($payment->statusEnum() !== PaymentStatus::ISSUED) {
            // 취소/만료된 계좌에 돈이 들어왔다면 수동 환불 대상입니다.
            $this->logger->warning("입금 대기 상태가 아닌 결제에 입금 통보: {$payment->payment_key} ({$payment->status})");

            return new WebhookResult(
                WebhookResult::IGNORED,
                $eventId,
                "입금 대기 상태가 아닙니다 ({$payment->status}). 수동 확인이 필요합니다.",
            );
        }

        if ($payload['amount'] !== $payment->amount) {
            $this->logger->warning("입금 금액 불일치: {$payment->payment_key} 기대 {$payment->amount}, 실제 {$payload['amount']}");

            return new WebhookResult(
                WebhookResult::AMOUNT_MISMATCH,
                $eventId,
                "주문 금액 {$payment->amount}원, 입금액 {$payload['amount']}원",
            );
        }

        $this->payments->transition($payment, PaymentStatus::DEPOSITED, [
            'deposited_amount' => $payload['amount'],
            'deposited_at'     => $payload['deposited_at'],
        ]);
        $this->orders->changeStatus($this->orders->findById($payment->order_id), OrderStatus::PAID);

        return new WebhookResult(WebhookResult::PROCESSED, $eventId);
    }

    /**
     * @return array{event_id: string, event_type: string, payment_key: string, amount: int, deposited_at: string}
     */
    private function parse(string $rawBody): array
    {
        $data = json_decode($rawBody, true);
        if (! is_array($data)) {
            throw new InvalidWebhookPayloadException('JSON 본문이 아닙니다.');
        }

        foreach (['event_id', 'event_type', 'payment_key'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || $data[$field] === '') {
                throw new InvalidWebhookPayloadException("필수 값이 없습니다: {$field}");
            }
        }
        if (! isset($data['amount']) || ! is_int($data['amount']) || $data['amount'] <= 0) {
            throw new InvalidWebhookPayloadException('amount 는 양의 정수여야 합니다.');
        }
        if ($data['event_type'] !== self::EVENT_DEPOSIT_COMPLETED) {
            throw new InvalidWebhookPayloadException("지원하지 않는 이벤트입니다: {$data['event_type']}");
        }

        $depositedAt = isset($data['deposited_at']) && is_string($data['deposited_at'])
            ? strtotime($data['deposited_at'])
            : false;

        return [
            'event_id'     => $data['event_id'],
            'event_type'   => $data['event_type'],
            'payment_key'  => $data['payment_key'],
            'amount'       => $data['amount'],
            'deposited_at' => date('Y-m-d H:i:s', $depositedAt === false ? time() : $depositedAt),
        ];
    }
}
