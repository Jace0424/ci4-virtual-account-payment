<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Libraries\Bank\MockBankGateway;
use Tests\Support\ApiTestCase;

final class RefundTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function refundBody(int $amount): array
    {
        return [
            'amount'                => $amount,
            'reason'                => '단순 변심',
            'refund_bank_code'      => 'T02',
            'refund_account_number' => '110-123-456789',
            'refund_holder'         => '홍길동',
        ];
    }

    public function testPartialThenFullRefund(): void
    {
        $orderNo = $this->createPaidOrder(30000);

        $first = $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(10000));
        $first->assertStatus(201);
        $this->assertSame('PARTIALLY_REFUNDED', $this->json($first)['data']['order']['status']);
        $this->assertSame(20000, $this->json($first)['data']['payment']['refundable_amount']);

        $second = $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(20000));
        $second->assertStatus(201);
        $data = $this->json($second)['data'];
        $this->assertSame('REFUNDED', $data['order']['status']);
        $this->assertSame(30000, $data['payment']['refunded_amount']);
        $this->assertCount(2, $data['refunds']);
        $this->assertSame('110******789', $data['refund']['refund_account_number']);
    }

    public function testCannotRefundMoreThanDeposited(): void
    {
        $orderNo = $this->createPaidOrder(30000);

        $response = $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(30001));

        $response->assertStatus(422);
        $this->assertSame('INVALID_REFUND_AMOUNT', $this->json($response)['error']['code']);
    }

    public function testCannotRefundBeforeDeposit(): void
    {
        $orderNo = $this->createOrder();
        $this->issueVirtualAccount($orderNo);

        $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(1000))->assertStatus(409);
    }

    public function testBankFailureRollsBackReservedRefund(): void
    {
        $orderNo = $this->createPaidOrder(30000);

        /** @var MockBankGateway $bank */
        $bank = service('bankGateway');
        $bank->failNextCall();

        $response = $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(10000), 'refund-1');

        $response->assertStatus(502);
        $detail = $this->getOrder($orderNo);
        $this->assertSame('PAID', $detail['order']['status']);
        $this->assertSame('DEPOSITED', $detail['payment']['status']);
        $this->assertSame(0, $detail['payment']['refunded_amount']);
        $this->seeNumRecords(0, 'refunds', []);

        // 5xx 응답은 멱등성 키에 저장하지 않으므로, 같은 키로 재시도하면 정상 처리됩니다.
        $retry = $this->postJson("api/v1/orders/{$orderNo}/refunds", $this->refundBody(10000), 'refund-1');
        $retry->assertStatus(201);
        $this->assertSame(10000, $this->json($retry)['data']['payment']['refunded_amount']);
    }
}
