<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Enums\PaymentStatus;
use App\Domain\Exceptions\ConcurrencyConflictException;
use App\Repositories\PaymentRepository;
use Tests\Support\ApiTestCase;

/**
 * 같은 결제를 두 요청이 동시에 읽고 각자 바꾸려 할 때, 늦은 쪽이 실패하는지 확인합니다.
 * (예: 입금 웹훅과 만료 배치가 거의 동시에 실행되는 경우)
 */
final class OptimisticLockTest extends ApiTestCase
{
    public function testStaleWriteIsRejected(): void
    {
        $payment = $this->issueVirtualAccount($this->createOrder());
        $repo    = new PaymentRepository();

        $readByWebhook = $repo->findByPaymentKey($payment['payment_key']);
        $readByBatch   = $repo->findByPaymentKey($payment['payment_key']);

        $repo->transition($readByWebhook, PaymentStatus::DEPOSITED, ['deposited_amount' => 39000]);

        $this->expectException(ConcurrencyConflictException::class);
        $repo->transition($readByBatch, PaymentStatus::EXPIRED);
    }
}
