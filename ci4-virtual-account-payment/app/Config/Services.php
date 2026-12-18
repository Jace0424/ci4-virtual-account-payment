<?php

namespace Config;

use App\Libraries\Bank\BankGatewayInterface;
use App\Libraries\Bank\MockBankGateway;
use App\Libraries\Bank\WebhookSigner;
use App\Libraries\Transaction;
use App\Repositories\IdempotencyKeyRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\RefundRepository;
use App\Repositories\WebhookEventRepository;
use App\Services\DepositWebhookService;
use App\Services\IdempotencyService;
use App\Services\OrderService;
use App\Services\PaymentService;
use CodeIgniter\Config\BaseService;

/**
 * 서비스 컨테이너. 컨트롤러는 service('paymentService') 처럼 꺼내 씁니다.
 * 테스트에서는 Services::injectMock('bankGateway', ...) 로 구현체를 바꿀 수 있습니다.
 */
class Services extends BaseService
{
    public static function bankGateway(bool $getShared = true): BankGatewayInterface
    {
        if ($getShared) {
            return static::getSharedInstance('bankGateway');
        }

        // 실제 연동사가 생기면 이 한 줄만 바꾸면 됩니다.
        return new MockBankGateway(config(Payment::class));
    }

    public static function webhookSigner(bool $getShared = true): WebhookSigner
    {
        if ($getShared) {
            return static::getSharedInstance('webhookSigner');
        }

        return new WebhookSigner(config(Payment::class));
    }

    public static function orderService(bool $getShared = true): OrderService
    {
        if ($getShared) {
            return static::getSharedInstance('orderService');
        }

        return new OrderService(new OrderRepository(), new PaymentRepository(), new RefundRepository());
    }

    public static function paymentService(bool $getShared = true): PaymentService
    {
        if ($getShared) {
            return static::getSharedInstance('paymentService');
        }

        return new PaymentService(
            new OrderRepository(),
            new PaymentRepository(),
            new RefundRepository(),
            static::bankGateway(),
            new Transaction(),
            config(Payment::class),
            static::logger(),
        );
    }

    public static function depositWebhookService(bool $getShared = true): DepositWebhookService
    {
        if ($getShared) {
            return static::getSharedInstance('depositWebhookService');
        }

        return new DepositWebhookService(
            static::webhookSigner(),
            new WebhookEventRepository(),
            new PaymentRepository(),
            new OrderRepository(),
            new Transaction(),
            static::logger(),
        );
    }

    public static function idempotency(bool $getShared = true): IdempotencyService
    {
        if ($getShared) {
            return static::getSharedInstance('idempotency');
        }

        return new IdempotencyService(new IdempotencyKeyRepository());
    }
}
