<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\Refund;
use CodeIgniter\Model;

class RefundModel extends Model
{
    protected $table         = 'refunds';
    protected $returnType    = Refund::class;
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'payment_id', 'refund_no', 'bank_refund_id', 'amount', 'reason',
        'refund_bank_code', 'refund_account_number', 'refund_holder',
    ];
}
