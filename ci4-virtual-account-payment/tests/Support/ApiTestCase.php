<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Libraries\Bank\WebhookSigner;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

/**
 * API 기능 테스트 공통 도우미. 테스트마다 SQLite 메모리 DB에 마이그레이션을 새로 돌립니다.
 */
abstract class ApiTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    /**
     * @param array<string, mixed> $data
     */
    protected function postJson(string $uri, array $data = [], ?string $idempotencyKey = 'auto'): TestResponse
    {
        $headers = ['Content-Type' => 'application/json'];
        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey === 'auto' ? bin2hex(random_bytes(8)) : $idempotencyKey;
        }

        return $this->withHeaders($headers)->withBody(json_encode($data, JSON_UNESCAPED_UNICODE))->post($uri);
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(TestResponse $response): array
    {
        return json_decode((string) $response->response()->getBody(), true);
    }

    protected function createOrder(int $amount = 39000): string
    {
        $response = $this->postJson('api/v1/orders', [
            'customer_name' => '홍길동',
            'product_name'  => '백엔드 강의',
            'amount'        => $amount,
        ]);
        $response->assertStatus(201);

        return $this->json($response)['data']['order']['order_no'];
    }

    /**
     * @return array<string, mixed> 발급된 payment
     */
    protected function issueVirtualAccount(string $orderNo): array
    {
        $response = $this->postJson("api/v1/orders/{$orderNo}/virtual-account", [
            'bank_code'      => 'S01',
            'depositor_name' => '홍길동',
        ]);
        $response->assertStatus(201);

        return $this->json($response)['data']['payment'];
    }

    /**
     * 은행이 보내는 것과 같은 서명된 입금 웹훅을 보냅니다.
     */
    protected function sendDepositWebhook(
        string $paymentKey,
        int $amount,
        string $eventId = 'evt_test_1',
        ?int $timestamp = null,
        ?string $signature = null,
    ): TestResponse {
        $body = json_encode([
            'event_id'     => $eventId,
            'event_type'   => 'DEPOSIT_COMPLETED',
            'payment_key'  => $paymentKey,
            'amount'       => $amount,
            'deposited_at' => date('c'),
        ]);
        $timestamp ??= time();
        $signature ??= service('webhookSigner')->sign($body, $timestamp);

        return $this->withHeaders([
            'Content-Type'                  => 'application/json',
            WebhookSigner::HEADER_TIMESTAMP => (string) $timestamp,
            WebhookSigner::HEADER_SIGNATURE => $signature,
        ])->withBody($body)->post('api/v1/webhooks/bank/deposit');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOrder(string $orderNo): array
    {
        return $this->json($this->get("api/v1/orders/{$orderNo}"))['data'];
    }

    /**
     * 주문 생성 → 가상계좌 발급 → 입금까지 끝난 주문번호
     */
    protected function createPaidOrder(int $amount = 39000): string
    {
        $orderNo = $this->createOrder($amount);
        $payment = $this->issueVirtualAccount($orderNo);
        $this->sendDepositWebhook($payment['payment_key'], $amount, 'evt_' . $orderNo)->assertStatus(200);

        return $orderNo;
    }
}
