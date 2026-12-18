<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', static fn () => service('response')->setJSON([
    'name' => 'ci4-virtual-account-payment',
    'docs' => 'README.md 의 API 목록을 참고하세요.',
]));

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes): void {
    $routes->post('orders', 'OrderController::create', ['filter' => 'idempotency']);
    $routes->get('orders/(:segment)', 'OrderController::show/$1');

    $routes->post('orders/(:segment)/virtual-account', 'PaymentController::issue/$1', ['filter' => 'idempotency']);
    $routes->post('orders/(:segment)/cancel', 'PaymentController::cancel/$1', ['filter' => 'idempotency']);
    $routes->post('orders/(:segment)/refunds', 'PaymentController::refund/$1', ['filter' => 'idempotency']);

    // 은행 → 우리 서버. 인증은 Idempotency-Key 대신 HMAC 서명으로 합니다.
    $routes->post('webhooks/bank/deposit', 'WebhookController::deposit');
});

// 로컬 개발용 모의 은행. 운영 환경에는 노출하지 않습니다.
if (ENVIRONMENT !== 'production') {
    $routes->post('mock-bank/deposits', 'MockBank\SimulatorController::deposit');
}
