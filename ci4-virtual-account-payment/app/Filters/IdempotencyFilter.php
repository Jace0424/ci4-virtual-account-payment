<?php

declare(strict_types=1);

namespace App\Filters;

use App\Domain\Exceptions\PaymentException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * 상태를 바꾸는 POST API 앞에 붙는 멱등성 필터.
 *
 * 클라이언트는 요청마다 고유한 Idempotency-Key(예: UUID)를 보내고,
 * 네트워크 오류로 재시도할 때는 같은 키를 다시 보냅니다.
 * 그러면 "결제 버튼 두 번 클릭", "타임아웃 후 재시도" 에도 실제 처리는 한 번만 일어납니다.
 */
class IdempotencyFilter implements FilterInterface
{
    public const HEADER        = 'Idempotency-Key';
    public const REPLAY_HEADER = 'Idempotent-Replayed';

    /**
     * 이번 요청에서 선점한 키 (after 에서 응답을 저장할 때 사용)
     *
     * @var array{key: string, scope: string}|null
     */
    private static ?array $current = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        self::$current = null;

        /** @var IncomingRequest $request */
        $key = trim($request->getHeaderLine(self::HEADER));
        if ($key === '' || strlen($key) > 100) {
            return $this->error(400, 'IDEMPOTENCY_KEY_REQUIRED', 'Idempotency-Key 헤더(1~100자)가 필요합니다.');
        }

        $scope = strtoupper($request->getMethod()) . ' /' . ltrim($request->getUri()->getPath(), '/');

        try {
            $previous = Services::idempotency()->begin($key, $scope, (string) $request->getBody());
        } catch (PaymentException $e) {
            return $this->error($e->httpStatus(), $e->errorCode(), $e->getMessage());
        }

        if ($previous !== null) {
            // 이미 처리한 요청: 저장된 응답을 그대로 돌려줍니다.
            // (공유 응답 객체를 건드리지 않도록 새 Response 를 만듭니다)
            return Services::response(null, false)
                ->setStatusCode($previous['code'])
                ->setContentType('application/json')
                ->setHeader(self::REPLAY_HEADER, 'true')
                ->setBody($previous['body']);
        }

        self::$current = ['key' => $key, 'scope' => $scope];

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (self::$current === null) {
            return null;
        }

        ['key' => $key, 'scope' => $scope] = self::$current;
        self::$current                     = null;

        Services::idempotency()->finish($key, $scope, $response->getStatusCode(), (string) $response->getBody());

        return null;
    }

    private function error(int $status, string $code, string $message): ResponseInterface
    {
        return Services::response(null, false)
            ->setStatusCode($status)
            ->setJSON(['success' => false, 'error' => ['code' => $code, 'message' => $message]]);
    }
}
