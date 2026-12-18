<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\Refund;
use App\Models\RefundModel;

class RefundRepository
{
    public function __construct(private readonly RefundModel $model = new RefundModel())
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Refund
    {
        $id = $this->model->insert($data, true);

        return $this->model->find($id);
    }

    /**
     * @return list<Refund>
     */
    public function findByPaymentId(int $paymentId): array
    {
        return $this->model->where('payment_id', $paymentId)->orderBy('id')->findAll();
    }
}
