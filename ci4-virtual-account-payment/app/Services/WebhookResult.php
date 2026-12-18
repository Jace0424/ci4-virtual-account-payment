<?php

declare(strict_types=1);

namespace App\Services;

final readonly class WebhookResult
{
    public const PROCESSED       = 'PROCESSED';        // 정상 입금 처리
    public const DUPLICATE       = 'DUPLICATE';        // 이미 처리한 event_id
    public const IGNORED         = 'IGNORED';          // 처리 대상 아님 (모르는 계좌, 이미 종료된 결제 등)
    public const AMOUNT_MISMATCH = 'AMOUNT_MISMATCH';  // 금액 불일치, 상태 변경 없이 기록만

    public function __construct(
        public string $result,
        public string $eventId,
        public ?string $message = null,
    ) {
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return ['result' => $this->result, 'event_id' => $this->eventId, 'message' => $this->message];
    }
}
