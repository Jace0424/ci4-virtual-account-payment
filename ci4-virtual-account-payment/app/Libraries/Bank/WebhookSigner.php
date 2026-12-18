<?php

declare(strict_types=1);

namespace App\Libraries\Bank;

use App\Domain\Exceptions\InvalidSignatureException;
use Config\Payment;

/**
 * 웹훅 HMAC-SHA256 서명 생성/검증.
 *
 * 서명 대상 문자열: "{timestamp}.{raw body}"
 * - 본문이 바뀌면 서명이 달라지므로 위변조를 막고,
 * - 타임스탬프 허용 오차로 오래된 요청의 재전송(replay)을 막습니다.
 */
final class WebhookSigner
{
    public const HEADER_SIGNATURE = 'X-Bank-Signature';
    public const HEADER_TIMESTAMP = 'X-Bank-Timestamp';

    public function __construct(private readonly Payment $config)
    {
    }

    public function sign(string $rawBody, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $rawBody, $this->config->webhookSecret);
    }

    /**
     * @throws InvalidSignatureException
     */
    public function verify(string $rawBody, ?string $timestamp, ?string $signature, ?int $now = null): void
    {
        if ($timestamp === null || $signature === null || ! ctype_digit($timestamp)) {
            throw new InvalidSignatureException('서명 헤더가 없습니다.');
        }

        $now ??= time();
        if (abs($now - (int) $timestamp) > $this->config->webhookToleranceSeconds) {
            throw new InvalidSignatureException('웹훅 타임스탬프가 허용 범위를 벗어났습니다.');
        }

        // 타이밍 공격을 막기 위해 hash_equals 로 비교합니다.
        if (! hash_equals($this->sign($rawBody, (int) $timestamp), $signature)) {
            throw new InvalidSignatureException();
        }
    }
}
