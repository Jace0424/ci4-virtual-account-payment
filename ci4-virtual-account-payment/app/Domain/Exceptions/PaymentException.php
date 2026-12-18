<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

/**
 * 도메인 예외의 기반 클래스.
 * 컨트롤러는 이 예외를 잡아 errorCode / httpStatus 로 일관된 JSON 오류 응답을 만듭니다.
 */
abstract class PaymentException extends RuntimeException
{
    abstract public function errorCode(): string;

    abstract public function httpStatus(): int;

    /**
     * 응답에 함께 실을 상세 정보 (예: 필드별 검증 오류)
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}
