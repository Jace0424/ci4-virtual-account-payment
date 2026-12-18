<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\Order;
use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table          = 'orders';
    protected $returnType     = Order::class;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['order_no', 'customer_name', 'product_name', 'amount', 'status', 'version'];
}
