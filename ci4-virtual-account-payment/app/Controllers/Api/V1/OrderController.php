<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseApiController;
use CodeIgniter\HTTP\ResponseInterface;

class OrderController extends BaseApiController
{
    /**
     * POST /api/v1/orders
     */
    public function create(): ResponseInterface
    {
        return $this->handle(function () {
            $input = $this->validatedJson([
                'customer_name' => 'required|string|max_length[50]',
                'product_name'  => 'required|string|max_length[100]',
                'amount'        => 'required|is_natural_no_zero|less_than_equal_to[100000000]',
            ]);

            $order = service('orderService')->createOrder(
                $input['customer_name'],
                $input['product_name'],
                (int) $input['amount'],
            );

            return $this->ok(['order' => $order->toApiArray()], 201);
        });
    }

    /**
     * GET /api/v1/orders/{orderNo}
     */
    public function show(string $orderNo): ResponseInterface
    {
        return $this->handle(fn () => $this->ok(service('orderService')->getOrderDetail($orderNo)));
    }
}
