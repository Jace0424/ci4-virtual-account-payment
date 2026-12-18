<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Exceptions\IdempotencyConflictException;
use App\Domain\Exceptions\RequestInProgressException;
use App\Repositories\IdempotencyKeyRepository;

/**
 * Idempotency-Key 헤더 기반 API 멱등성 처리.
 *
 * - 처음 온 키: 선점(PROCESSING) 후 실제 처리 → 응답을 저장(COMPLETED)
 * - 같은 키 + 같은 본문: 저장된 응답을 그대로 돌려줌 (재처리 없음)
 * - 같은 키 + 다른 본문: 422 (클라이언트 버그로 보고 거절)
 * - 같은 키가 아직 처리 중: 409
 */
class IdempotencyService
{
    /** 저장하지 않고 키를 풀어 주는 응답 코드 (재시도하면 성공할 수 있는 경우) */
    private const RETRYABLE_STATUS = [408, 409, 429];

    public function __construct(private readonly IdempotencyKeyRepository $keys)
    {
    }

    /**
     * @return array{code: int, body: string}|null 이전 응답이 있으면 반환, 새로 선점했으면 null
     */
    public function begin(string $key, string $scope, string $requestBody): ?array
    {
        $hash = hash('sha256', $requestBody);

        if ($this->keys->reserve($key, $scope, $hash)) {
            return null;
        }

        $existing = $this->keys->find($key, $scope);
        if ($existing === null) {
            // 선점 실패 직후 키가 풀린 드문 경우: 다시 시도
            return $this->begin($key, $scope, $requestBody);
        }
        if (! hash_equals($existing['request_hash'], $hash)) {
            throw new IdempotencyConflictException();
        }
        if ($existing['status'] !== 'COMPLETED') {
            throw new RequestInProgressException();
        }

        return ['code' => (int) $existing['response_code'], 'body' => (string) $existing['response_body']];
    }

    public function finish(string $key, string $scope, int $statusCode, string $body): void
    {
        if ($statusCode >= 500 || in_array($statusCode, self::RETRYABLE_STATUS, true)) {
            $this->keys->release($key, $scope);

            return;
        }

        $this->keys->complete($key, $scope, $statusCode, $body);
    }
}
