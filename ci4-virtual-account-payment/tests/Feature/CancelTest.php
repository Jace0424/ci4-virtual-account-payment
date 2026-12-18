<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class CancelTest extends ApiTestCase
{
    public function testCancelBeforeDeposit(): void
    {
        $orderNo = $this->createOrder();
        $this->issueVirtualAccount($orderNo);

        $response = $this->postJson("api/v1/orders/{$orderNo}/cancel");

        $response->assertStatus(200);
        $data = $this->json($response)['data'];
        $this->assertSame('CANCELLED', $data['order']['status']);
        $this->assertSame('CANCELLED', $data['payment']['status']);
        $this->assertNotNull($data['payment']['cancelled_at']);
    }

    public function testCancelOrderWithoutVirtualAccount(): void
    {
        $orderNo = $this->createOrder();

        $this->postJson("api/v1/orders/{$orderNo}/cancel")->assertStatus(200);
        $this->assertSame('CANCELLED', $this->getOrder($orderNo)['order']['status']);
    }

    public function testCannotCancelAfterDeposit(): void
    {
        $orderNo = $this->createPaidOrder();

        $response = $this->postJson("api/v1/orders/{$orderNo}/cancel");

        $response->assertStatus(409);
        $this->assertSame('PAID', $this->getOrder($orderNo)['order']['status']);
    }
}
