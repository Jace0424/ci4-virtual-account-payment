<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class IdempotencyTest extends ApiTestCase
{
    public function testRetryWithSameKeyReturnsSameResponseWithoutReprocessing(): void
    {
        $orderNo = $this->createOrder();
        $body    = ['bank_code' => 'S01', 'depositor_name' => '홍길동'];

        // 프레임워크가 테스트 요청 사이에 응답 객체를 재사용하므로, 첫 응답 값을 먼저 꺼내 둡니다.
        $first = $this->postJson("api/v1/orders/{$orderNo}/virtual-account", $body, 'retry-key');
        $first->assertStatus(201);
        $firstKey = $this->json($first)['data']['payment']['payment_key'];

        $second = $this->postJson("api/v1/orders/{$orderNo}/virtual-account", $body, 'retry-key');
        $second->assertStatus(201);
        $second->assertHeader('Idempotent-Replayed', 'true');
        $this->assertSame($firstKey, $this->json($second)['data']['payment']['payment_key']);
        $this->seeNumRecords(1, 'payments', []);
    }

    public function testSameKeyWithDifferentBodyIsRejected(): void
    {
        $orderNo = $this->createOrder();
        $this->postJson("api/v1/orders/{$orderNo}/virtual-account", ['bank_code' => 'S01', 'depositor_name' => 'A'], 'k');

        $response = $this->postJson("api/v1/orders/{$orderNo}/virtual-account", ['bank_code' => 'T02', 'depositor_name' => 'A'], 'k');

        $response->assertStatus(422);
        $this->assertSame('IDEMPOTENCY_CONFLICT', $this->json($response)['error']['code']);
    }

    public function testDifferentKeyIsStoppedByStateMachine(): void
    {
        $orderNo = $this->createOrder();
        $this->issueVirtualAccount($orderNo);

        // 키가 달라 멱등성 필터는 통과하지만, 주문이 이미 AWAITING_DEPOSIT 이므로 상태 머신이 막습니다.
        $response = $this->postJson("api/v1/orders/{$orderNo}/virtual-account", ['bank_code' => 'S01', 'depositor_name' => 'A']);

        $response->assertStatus(409);
        $this->assertSame('INVALID_STATE_TRANSITION', $this->json($response)['error']['code']);
        $this->seeNumRecords(1, 'payments', []);
    }

    public function testKeyIsScopedPerEndpoint(): void
    {
        $orderA = $this->createOrder();
        $orderB = $this->createOrder();
        $body   = ['bank_code' => 'S01', 'depositor_name' => 'A'];

        $this->postJson("api/v1/orders/{$orderA}/virtual-account", $body, 'shared')->assertStatus(201);
        $this->postJson("api/v1/orders/{$orderB}/virtual-account", $body, 'shared')->assertStatus(201);

        $this->seeNumRecords(2, 'payments', []);
    }
}
