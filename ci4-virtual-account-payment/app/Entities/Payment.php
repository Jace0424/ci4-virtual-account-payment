<?php

declare(strict_types=1);

namespace App\Entities;

use App\Domain\Enums\PaymentStatus;
use CodeIgniter\Entity\Entity;

/**
 * @property int         $id
 * @property int         $order_id
 * @property string      $payment_key
 * @property string      $bank_code
 * @property string      $bank_name
 * @property string      $account_number
 * @property string      $depositor_name
 * @property int         $amount
 * @property int         $deposited_amount
 * @property int         $refunded_amount
 * @property string      $status
 * @property string      $due_at
 * @property string|null $deposited_at
 * @property string|null $cancelled_at
 * @property int         $version
 */
class Payment extends Entity
{
    protected $dates = [];
    protected $casts = [
        'id'               => 'integer',
        'order_id'         => 'integer',
        'amount'           => 'integer',
        'deposited_amount' => 'integer',
        'refunded_amount'  => 'integer',
        'version'          => 'integer',
    ];

    public function statusEnum(): PaymentStatus
    {
        return PaymentStatus::from($this->attributes['status']);
    }

    public function refundableAmount(): int
    {
        return $this->deposited_amount - $this->refunded_amount;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'payment_key'       => $this->payment_key,
            'status'            => $this->status,
            'bank_code'         => $this->bank_code,
            'bank_name'         => $this->bank_name,
            'account_number'    => $this->account_number,
            'depositor_name'    => $this->depositor_name,
            'amount'            => $this->amount,
            'deposited_amount'  => $this->deposited_amount,
            'refunded_amount'   => $this->refunded_amount,
            'refundable_amount' => $this->refundableAmount(),
            'due_at'            => $this->due_at,
            'deposited_at'      => $this->deposited_at,
            'cancelled_at'      => $this->cancelled_at,
        ];
    }
}
