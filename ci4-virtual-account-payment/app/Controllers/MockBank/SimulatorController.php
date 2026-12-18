<?php

declare(strict_types=1);

namespace App\Controllers\MockBank;

use App\Controllers\BaseApiController;
use App\Domain\Exceptions\NotFoundException;
use App\Libraries\Bank\WebhookSigner;
use App\Repositories\PaymentRepository;
use App\Services\DepositWebhookService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * 로컬 개발용 "은행 쪽" 시뮬레이터. (production 환경에서는 라우트가 등록되지 않습니다)
 *
 * 고객이 가상계좌에 입금했다고 가정하고, 은행이 보낼 서명된 웹훅을 만들어 우리 웹훅 처리기로 전달합니다.
 */
class SimulatorController extends BaseApiController
{
    /**
     * POST /mock-bank/deposits
     * {"payment_key": "pk_...", "amount": 39000(선택), "event_id": "evt_...(선택)", "deliver": true(선택)}
     */
    public function deposit(): ResponseInterface
    {
        return $this->handle(function () {
            $input = $this->validatedJson([
                'payment_key' => 'required|string|max_length[64]',
                'amount'      => 'permit_empty|is_natural_no_zero',
                'event_id'    => 'permit_empty|string|max_length[64]',
                'deliver'     => 'permit_empty|in_list[0,1,true,false]',
            ]);

            $payment = (new PaymentRepository())->findByPaymentKey($input['payment_key'])
                ?? throw new NotFoundException('payment_key 에 해당하는 가상계좌가 없습니다.');

            $body = json_encode([
                'event_id'     => $input['event_id'] ?? 'evt_' . bin2hex(random_bytes(10)),
                'event_type'   => DepositWebhookService::EVENT_DEPOSIT_COMPLETED,
                'payment_key'  => $payment->payment_key,
                'amount'       => (int) ($input['amount'] ?? $payment->amount),
                'deposited_at' => date('c'),
            ], JSON_UNESCAPED_UNICODE);

            $timestamp = time();
            $headers   = [
                WebhookSigner::HEADER_TIMESTAMP => (string) $timestamp,
                WebhookSigner::HEADER_SIGNATURE => service('webhookSigner')->sign($body, $timestamp),
            ];

            $response = ['webhook' => ['headers' => $headers, 'body' => json_decode($body, true)]];

            if (filter_var($input['deliver'] ?? true, FILTER_VALIDATE_BOOL)) {
                $response['result'] = service('depositWebhookService')
                    ->handle($body, $headers[WebhookSigner::HEADER_TIMESTAMP], $headers[WebhookSigner::HEADER_SIGNATURE])
                    ->toArray();
            }

            return $this->ok($response);
        });
    }
}
