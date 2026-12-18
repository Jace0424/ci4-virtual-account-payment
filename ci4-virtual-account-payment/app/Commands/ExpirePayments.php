<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * 입금 기한이 지난 가상계좌를 만료 처리합니다. cron 으로 주기 실행하는 것을 가정합니다.
 *   * * * * * cd /path/to/app && php spark payments:expire
 */
class ExpirePayments extends BaseCommand
{
    protected $group       = 'Payment';
    protected $name        = 'payments:expire';
    protected $description = '입금 기한이 지난 가상계좌를 만료(EXPIRED) 처리합니다.';

    public function run(array $params)
    {
        $count = service('paymentService')->expireOverdue();
        CLI::write("만료 처리: {$count}건", 'green');

        return EXIT_SUCCESS;
    }
}
