<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\Payment;
use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $returnType    = Payment::class;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'payment_key', 'bank_code', 'bank_name', 'account_number', 'depositor_name',
        'amount', 'deposited_amount', 'refunded_amount', 'status', 'due_at', 'deposited_at',
        'cancelled_at', 'version',
    ];
}
