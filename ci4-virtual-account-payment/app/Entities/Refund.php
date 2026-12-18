<?php

declare(strict_types=1);

namespace App\Entities;

use CodeIgniter\Entity\Entity;

/**
 * @property int    $id
 * @property int    $payment_id
 * @property string $refund_no
 * @property string $bank_refund_id
 * @property int    $amount
 * @property string $reason
 * @property string $refund_bank_code
 * @property string $refund_account_number
 * @property string $refund_holder
 * @property string $created_at
 */
class Refund extends Entity
{
    protected $dates = [];
    protected $casts = [
        'id'         => 'integer',
        'payment_id' => 'integer',
        'amount'     => 'integer',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'refund_no'             => $this->refund_no,
            'amount'                => $this->amount,
            'reason'                => $this->reason,
            'refund_bank_code'      => $this->refund_bank_code,
            'refund_account_number' => $this->refund_account_number,
            'refund_holder'         => $this->refund_holder,
            'created_at'            => $this->created_at,
        ];
    }
}
