<?php

declare(strict_types=1);

namespace App\Entities;

use App\Domain\Enums\OrderStatus;
use CodeIgniter\Entity\Entity;

/**
 * @property int         $id
 * @property string      $order_no
 * @property string      $customer_name
 * @property string      $product_name
 * @property int         $amount
 * @property string      $status
 * @property int         $version
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Order extends Entity
{
    protected $dates = [];
    protected $casts = [
        'id'      => 'integer',
        'amount'  => 'integer',
        'version' => 'integer',
    ];

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::from($this->attributes['status']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'order_no'      => $this->order_no,
            'customer_name' => $this->customer_name,
            'product_name'  => $this->product_name,
            'amount'        => $this->amount,
            'status'        => $this->status,
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
        ];
    }
}
