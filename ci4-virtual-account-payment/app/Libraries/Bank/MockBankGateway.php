<?php

declare(strict_types=1);

namespace App\Libraries\Bank;

use App\Domain\Exceptions\BankGatewayException;
use App\Libraries\Bank\Dto\IssueVirtualAccountCommand;
use App\Libraries\Bank\Dto\RefundCommand;
use App\Libraries\Bank\Dto\RefundReceipt;
use App\Libraries\Bank\Dto\VirtualAccount;
use Config\Payment;

/**
 * 네트워크 호출 없이 동작하는 모의 은행 API.
 *
 * 실제 연동이라면 이 자리에서 HTTP 요청, 타임아웃, 재시도, 응답 코드 매핑을 처리합니다.
 * 테스트에서는 failNextCall() 로 은행 장애 상황을 재현할 수 있습니다.
 */
final class MockBankGateway implements BankGatewayInterface
{
    private ?string $nextFailure = null;

    public function __construct(private readonly Payment $config)
    {
    }

    public function failNextCall(string $message = '모의 은행 응답 지연(timeout)'): void
    {
        $this->nextFailure = $message;
    }

    public function issueVirtualAccount(IssueVirtualAccountCommand $command): VirtualAccount
    {
        $this->throwIfFailureScheduled();

        if (! isset($this->config->banks[$command->bankCode])) {
            throw new BankGatewayException("지원하지 않는 은행 코드입니다: {$command->bankCode}");
        }

        return new VirtualAccount(
            paymentKey: 'pk_' . bin2hex(random_bytes(12)),
            bankCode: $command->bankCode,
            bankName: $this->config->banks[$command->bankCode],
            accountNumber: $this->generateAccountNumber(),
            dueAt: $command->dueAt,
        );
    }

    public function cancelVirtualAccount(string $paymentKey): void
    {
        $this->throwIfFailureScheduled();
    }

    public function refund(RefundCommand $command): RefundReceipt
    {
        $this->throwIfFailureScheduled();

        return new RefundReceipt(
            bankRefundId: 'rf_' . bin2hex(random_bytes(10)),
            amount: $command->amount,
        );
    }

    private function generateAccountNumber(): string
    {
        // 예: 900-1234-567890 형식의 가짜 계좌번호
        return sprintf('9%02d-%04d-%06d', random_int(0, 99), random_int(0, 9999), random_int(0, 999999));
    }

    private function throwIfFailureScheduled(): void
    {
        if ($this->nextFailure !== null) {
            $message           = $this->nextFailure;
            $this->nextFailure = null;

            throw new BankGatewayException($message);
        }
    }
}
