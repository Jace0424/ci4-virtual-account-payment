<?php

declare(strict_types=1);

namespace Tests\Feature;

use DateTimeImmutable;
use Tests\Support\ApiTestCase;

final class ExpirationTest extends ApiTestCase
{
    public function testOverdueAccountsExpireButPaidOnesStay(): void
    {
        $waiting = $this->createOrder();
        $this->issueVirtualAccount($waiting);
        $paid = $this->createPaidOrder();

        $count = service('paymentService')->expireOverdue(new DateTimeImmutable('+73 hours'));

        $this->assertSame(1, $count);
        $this->assertSame('EXPIRED', $this->getOrder($waiting)['order']['status']);
        $this->assertSame('PAID', $this->getOrder($paid)['order']['status']);
    }

    public function testNothingExpiresBeforeDueDate(): void
    {
        $this->issueVirtualAccount($this->createOrder());

        $this->assertSame(0, service('paymentService')->expireOverdue(new DateTimeImmutable('+1 hour')));
    }

    public function testDepositAfterExpiryIsIgnored(): void
    {
        $orderNo = $this->createOrder();
        $payment = $this->issueVirtualAccount($orderNo);
        service('paymentService')->expireOverdue(new DateTimeImmutable('+73 hours'));

        $response = $this->sendDepositWebhook($payment['payment_key'], 39000, 'evt_after_expiry');

        $this->assertSame('IGNORED', $this->json($response)['data']['result']);
        $this->assertSame('EXPIRED', $this->getOrder($orderNo)['order']['status']);
    }
}
