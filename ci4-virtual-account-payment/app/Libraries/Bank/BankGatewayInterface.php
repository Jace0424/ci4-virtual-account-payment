<?php

declare(strict_types=1);

namespace App\Libraries\Bank;

use App\Domain\Exceptions\BankGatewayException;
use App\Libraries\Bank\Dto\IssueVirtualAccountCommand;
use App\Libraries\Bank\Dto\RefundCommand;
use App\Libraries\Bank\Dto\RefundReceipt;
use App\Libraries\Bank\Dto\VirtualAccount;

/**
 * 은행(또는 PG) 가상계좌 API 추상화.
 *
 * 서비스 계층은 이 인터페이스에만 의존하므로, 실제 연동사가 바뀌어도
 * 구현체만 교체하면 됩니다. 이 저장소에는 MockBankGateway 만 들어 있습니다.
 */
interface BankGatewayInterface
{
    /**
     * @throws BankGatewayException
     */
    public function issueVirtualAccount(IssueVirtualAccountCommand $command): VirtualAccount;

    /**
     * 입금 전 가상계좌를 닫습니다.
     *
     * @throws BankGatewayException
     */
    public function cancelVirtualAccount(string $paymentKey): void;

    /**
     * 입금된 금액을 환불 계좌로 돌려보냅니다.
     *
     * @throws BankGatewayException
     */
    public function refund(RefundCommand $command): RefundReceipt;
}
