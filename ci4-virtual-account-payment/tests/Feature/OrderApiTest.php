<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class OrderApiTest extends ApiTestCase
{
    public function testCreateOrder(): void
    {
        $orderNo = $this->createOrder(15000);

        $order = $this->getOrder($orderNo);
        $this->assertSame('PENDING', $order['order']['status']);
        $this->assertSame(15000, $order['order']['amount']);
        $this->assertNull($order['payment']);
    }

    public function testValidationError(): void
    {
        $response = $this->postJson('api/v1/orders', ['customer_name' => '홍길동', 'amount' => -1]);

        $response->assertStatus(422);
        $body = $this->json($response);
        $this->assertSame('VALIDATION_FAILED', $body['error']['code']);
        $this->assertArrayHasKey('product_name', $body['error']['details']['fields']);
        $this->assertArrayHasKey('amount', $body['error']['details']['fields']);
    }

    public function testIdempotencyKeyIsRequired(): void
    {
        $response = $this->postJson('api/v1/orders', ['customer_name' => 'a', 'product_name' => 'b', 'amount' => 1], null);

        $response->assertStatus(400);
        $this->assertSame('IDEMPOTENCY_KEY_REQUIRED', $this->json($response)['error']['code']);
    }

    public function testUnknownOrderReturns404(): void
    {
        $response = $this->get('api/v1/orders/NOPE');

        $response->assertStatus(404);
        $this->assertSame('NOT_FOUND', $this->json($response)['error']['code']);
    }
}
