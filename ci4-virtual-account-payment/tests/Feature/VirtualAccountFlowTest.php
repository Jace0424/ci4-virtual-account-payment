<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class VirtualAccountFlowTest extends ApiTestCase
{
    public function testIssueThenDepositMarksOrderPaid(): void
    {
        $orderNo = $this->createOrder(39000);
        $payment = $this->issueVirtualAccount($orderNo);

        $this->assertSame('ISSUED', $payment['status']);
        $this->assertSame('샘플은행', $payment['bank_name']);
        $this->assertSame('AWAITING_DEPOSIT', $this->getOrder($orderNo)['order']['status']);

        $response = $this->sendDepositWebhook($payment['payment_key'], 39000);
        $response->assertStatus(200);
        $this->assertSame('PROCESSED', $this->json($response)['data']['result']);

        $detail = $this->getOrder($orderNo);
        $this->assertSame('PAID', $detail['order']['status']);
        $this->assertSame('DEPOSITED', $detail['payment']['status']);
        $this->assertSame(39000, $detail['payment']['deposited_amount']);
    }

    public function testDuplicateWebhookIsProcessedOnlyOnce(): void
    {
        $orderNo = $this->createOrder(39000);
        $payment = $this->issueVirtualAccount($orderNo);

        $this->sendDepositWebhook($payment['payment_key'], 39000, 'evt_same');
        $second = $this->sendDepositWebhook($payment['payment_key'], 39000, 'evt_same');

        // 은행이 재전송을 멈추도록 200 으로 응답하되, 다시 처리하지는 않습니다.
        $second->assertStatus(200);
        $this->assertSame('DUPLICATE', $this->json($second)['data']['result']);
        $this->seeNumRecords(1, 'webhook_events', ['event_id' => 'evt_same']);
        $this->assertSame(39000, $this->getOrder($orderNo)['payment']['deposited_amount']);
    }

    public function testInvalidSignatureIsRejected(): void
    {
        $orderNo = $this->createOrder();
        $payment = $this->issueVirtualAccount($orderNo);

        $response = $this->sendDepositWebhook($payment['payment_key'], 39000, signature: str_repeat('0', 64));

        $response->assertStatus(401);
        $this->assertSame('INVALID_SIGNATURE', $this->json($response)['error']['code']);
        $this->assertSame('AWAITING_DEPOSIT', $this->getOrder($orderNo)['order']['status']);
        $this->dontSeeInDatabase('webhook_events', ['payment_key' => $payment['payment_key']]);
    }

    public function testReplayedOldWebhookIsRejected(): void
    {
        $orderNo = $this->createOrder();
        $payment = $this->issueVirtualAccount($orderNo);

        // 서명은 맞지만 10분 전에 만들어진 요청
        $response = $this->sendDepositWebhook($payment['payment_key'], 39000, timestamp: time() - 600);

        $response->assertStatus(401);
    }

    public function testAmountMismatchDoesNotChangeStatus(): void
    {
        $orderNo = $this->createOrder(39000);
        $payment = $this->issueVirtualAccount($orderNo);

        $response = $this->sendDepositWebhook($payment['payment_key'], 10000, 'evt_short');

        $response->assertStatus(200);
        $this->assertSame('AMOUNT_MISMATCH', $this->json($response)['data']['result']);
        $this->assertSame('AWAITING_DEPOSIT', $this->getOrder($orderNo)['order']['status']);
        $this->seeInDatabase('webhook_events', ['event_id' => 'evt_short', 'result' => 'AMOUNT_MISMATCH']);
    }

    public function testDepositToCancelledAccountIsIgnoredForManualReview(): void
    {
        $orderNo = $this->createOrder();
        $payment = $this->issueVirtualAccount($orderNo);
        $this->postJson("api/v1/orders/{$orderNo}/cancel")->assertStatus(200);

        $response = $this->sendDepositWebhook($payment['payment_key'], 39000, 'evt_late');

        $this->assertSame('IGNORED', $this->json($response)['data']['result']);
        $this->assertSame('CANCELLED', $this->getOrder($orderNo)['order']['status']);
    }

    public function testMalformedWebhookReturns400(): void
    {
        $body = '{"event_id":"evt_x"}';
        $ts   = time();

        $response = $this->withHeaders([
            'X-Bank-Timestamp' => (string) $ts,
            'X-Bank-Signature' => service('webhookSigner')->sign($body, $ts),
        ])->withBody($body)->post('api/v1/webhooks/bank/deposit');

        $response->assertStatus(400);
        $this->assertSame('INVALID_WEBHOOK_PAYLOAD', $this->json($response)['error']['code']);
    }

    public function testMockBankSimulatorDeliversSignedWebhook(): void
    {
        $orderNo = $this->createOrder(39000);
        $payment = $this->issueVirtualAccount($orderNo);

        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->withBody(json_encode(['payment_key' => $payment['payment_key']]))
            ->post('mock-bank/deposits');

        $response->assertStatus(200);
        $this->assertSame('PROCESSED', $this->json($response)['data']['result']['result']);
        $this->assertSame('PAID', $this->getOrder($orderNo)['order']['status']);
    }
}
