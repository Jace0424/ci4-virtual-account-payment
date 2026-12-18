<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseApiController;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Payment;

/**
 * 가상계좌 발급 / 취소 / 환불. 모든 엔드포인트에 Idempotency-Key 필터가 걸려 있습니다.
 */
class PaymentController extends BaseApiController
{
    /**
     * POST /api/v1/orders/{orderNo}/virtual-account
     */
    public function issue(string $orderNo): ResponseInterface
    {
        return $this->handle(function () use ($orderNo) {
            $banks = implode(',', array_keys(config(Payment::class)->banks));
            $input = $this->validatedJson([
                'bank_code'      => "required|in_list[{$banks}]",
                'depositor_name' => 'required|string|max_length[50]',
            ]);

            $payment = service('paymentService')->issueVirtualAccount(
                $orderNo,
                $input['bank_code'],
                $input['depositor_name'],
            );

            return $this->ok(['payment' => $payment->toApiArray()], 201);
        });
    }

    /**
     * POST /api/v1/orders/{orderNo}/cancel
     */
    public function cancel(string $orderNo): ResponseInterface
    {
        return $this->handle(function () use ($orderNo) {
            service('paymentService')->cancel($orderNo);

            return $this->ok(service('orderService')->getOrderDetail($orderNo));
        });
    }

    /**
     * POST /api/v1/orders/{orderNo}/refunds
     */
    public function refund(string $orderNo): ResponseInterface
    {
        return $this->handle(function () use ($orderNo) {
            $input = $this->validatedJson([
                'amount'                => 'required|is_natural_no_zero',
                'reason'                => 'required|string|max_length[200]',
                'refund_bank_code'      => 'required|alpha_numeric|max_length[10]',
                'refund_account_number' => 'required|regex_match[/^[0-9-]{6,30}$/]',
                'refund_holder'         => 'required|string|max_length[50]',
            ]);

            $refund = service('paymentService')->refund($orderNo, (int) $input['amount'], $input['reason'], [
                'bank_code'      => $input['refund_bank_code'],
                'account_number' => $input['refund_account_number'],
                'holder'         => $input['refund_holder'],
            ]);

            return $this->ok(['refund' => $refund->toApiArray()] + service('orderService')->getOrderDetail($orderNo), 201);
        });
    }
}
