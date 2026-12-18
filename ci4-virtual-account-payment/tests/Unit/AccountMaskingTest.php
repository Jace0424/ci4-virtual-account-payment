<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;

final class AccountMaskingTest extends CIUnitTestCase
{
    public function testMasksMiddleDigits(): void
    {
        $this->assertSame('110******789', PaymentService::maskAccountNumber('110-123-456789'));
        $this->assertSame('******', PaymentService::maskAccountNumber('123456'));
    }
}
