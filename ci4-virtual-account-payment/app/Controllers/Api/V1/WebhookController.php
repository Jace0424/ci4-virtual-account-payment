<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseApiController;
use App\Libraries\Bank\WebhookSigner;
use CodeIgniter\HTTP\ResponseInterface;

class WebhookController extends BaseApiController
{
    /**
     * POST /api/v1/webhooks/bank/deposit
     *
     * 은행은 2xx 응답을 받을 때까지 재전송합니다.
     * 그래서 "처리할 필요가 없는" 경우(중복, 모르는 계좌)에도 200 을 돌려 재전송을 멈춥니다.
     * 서명 오류(401), 형식 오류(400), 동시성 충돌(409) 등은 2xx 가 아니므로 은행이 다시 보냅니다.
     */
    public function deposit(): ResponseInterface
    {
        return $this->handle(function () {
            $result = service('depositWebhookService')->handle(
                (string) $this->request->getBody(),
                $this->request->getHeaderLine(WebhookSigner::HEADER_TIMESTAMP) ?: null,
                $this->request->getHeaderLine(WebhookSigner::HEADER_SIGNATURE) ?: null,
            );

            return $this->ok($result->toArray());
        });
    }
}
