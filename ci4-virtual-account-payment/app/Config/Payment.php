<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 결제 관련 설정. .env 에서 payment.webhookSecret 처럼 덮어쓸 수 있습니다.
 */
class Payment extends BaseConfig
{
    /**
     * 은행 웹훅 HMAC 서명 비밀키. 운영 환경에서는 반드시 .env 로 바꾸세요.
     */
    public string $webhookSecret = 'local-dev-secret-change-me';

    /**
     * 웹훅 타임스탬프 허용 오차(초). 재전송 공격(replay)을 막습니다.
     */
    public int $webhookToleranceSeconds = 300;

    /**
     * 가상계좌 입금 기한(시간).
     */
    public int $depositDueHours = 72;

    /**
     * 모의 은행 목록 (실제 은행이 아닌 예제용 이름입니다).
     *
     * @var array<string, string>
     */
    public array $banks = [
        'S01' => '샘플은행',
        'T02' => '테스트은행',
        'D03' => '데모은행',
    ];
}
