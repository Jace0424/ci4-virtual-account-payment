<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exceptions\InvalidSignatureException;
use App\Libraries\Bank\WebhookSigner;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Payment;

final class WebhookSignerTest extends CIUnitTestCase
{
    private WebhookSigner $signer;

    protected function setUp(): void
    {
        parent::setUp();
        $config                = new Payment();
        $config->webhookSecret = 'test-secret';
        $this->signer          = new WebhookSigner($config);
    }

    public function testValidSignaturePasses(): void
    {
        $body = '{"event_id":"evt_1"}';
        $now  = 1_800_000_000;

        $this->signer->verify($body, (string) $now, $this->signer->sign($body, $now), $now);
        $this->addToAssertionCount(1);
    }

    public function testTamperedBodyFails(): void
    {
        $now       = 1_800_000_000;
        $signature = $this->signer->sign('{"amount":1000}', $now);

        $this->expectException(InvalidSignatureException::class);
        $this->signer->verify('{"amount":9999}', (string) $now, $signature, $now);
    }

    public function testExpiredTimestampFails(): void
    {
        $body = '{}';
        $old  = 1_800_000_000;

        $this->expectException(InvalidSignatureException::class);
        $this->signer->verify($body, (string) $old, $this->signer->sign($body, $old), $old + 301);
    }

    public function testMissingHeadersFail(): void
    {
        $this->expectException(InvalidSignatureException::class);
        $this->signer->verify('{}', null, null);
    }
}
