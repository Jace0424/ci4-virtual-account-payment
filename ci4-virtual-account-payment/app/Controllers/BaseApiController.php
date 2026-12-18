<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Exceptions\PaymentException;
use App\Domain\Exceptions\ValidationFailedException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * 모든 API 컨트롤러의 공통 응답 형식.
 *
 * 성공: {"success": true, "data": {...}}
 * 실패: {"success": false, "error": {"code": "...", "message": "...", "details": {...}}}
 */
abstract class BaseApiController extends BaseController
{
    /**
     * @param callable(): ResponseInterface $action
     */
    protected function handle(callable $action): ResponseInterface
    {
        try {
            return $action();
        } catch (PaymentException $e) {
            return $this->fail($e->errorCode(), $e->getMessage(), $e->httpStatus(), $e->details());
        } catch (Throwable $e) {
            log_message('error', '[API] {exception}', ['exception' => $e]);

            return $this->fail('INTERNAL_ERROR', '일시적인 오류가 발생했습니다.', 500);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function ok(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['success' => true, 'data' => $data]);
    }

    /**
     * @param array<string, mixed> $details
     */
    protected function fail(string $code, string $message, int $status, array $details = []): ResponseInterface
    {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== []) {
            $error['details'] = $details;
        }

        return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $error]);
    }

    /**
     * JSON 본문을 읽고 검증 규칙을 통과한 값만 돌려줍니다.
     *
     * @param array<string, string> $rules
     *
     * @return array<string, mixed>
     */
    protected function validatedJson(array $rules): array
    {
        try {
            $data = $this->request->getJSON(true) ?? [];
        } catch (HTTPException) {
            throw new ValidationFailedException([], 'JSON 형식이 올바르지 않습니다.');
        }

        if (! is_array($data) || ! $this->validateData($data, $rules)) {
            throw new ValidationFailedException($this->validator?->getErrors() ?? []);
        }

        return $this->validator->getValidated();
    }
}
