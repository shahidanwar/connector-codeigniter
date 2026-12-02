<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Tests;

use LivingWeb\CodeIgniter\Http\RequestSigner;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RequestSignerTest extends TestCase
{
    #[Test]
    public function it_reproduces_the_shared_contract_vectors(): void
    {
        $file = dirname(__DIR__, 3).'/packages/connector-contract/schema/signing-vectors.json';
        $vectors = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['vectors'];
        $this->assertNotEmpty($vectors);

        foreach ($vectors as $v) {
            $signer = new RequestSigner($v['key_id'], $v['secret']);
            $this->assertSame($v['signature'], $signer->sign($v['method'], $v['path'], $v['body'], $v['timestamp'], $v['nonce']), $v['description']);
        }
    }

    #[Test]
    public function headers_carry_a_fresh_nonce_and_the_timestamp(): void
    {
        $signer = new RequestSigner('lw_k_x', 'lw_s_y');
        $a = $signer->headers('POST', '/v1/x', '{}');
        $b = $signer->headers('POST', '/v1/x', '{}');

        $this->assertSame('lw_k_x', $a['X-LivingWeb-Key-Id']);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{16,64}$/', $a['X-LivingWeb-Nonce']);
        $this->assertNotSame($a['X-LivingWeb-Nonce'], $b['X-LivingWeb-Nonce']);
        $this->assertNotSame($a['X-LivingWeb-Signature'], $b['X-LivingWeb-Signature']);
        $this->assertEqualsWithDelta(time(), (int) $a['X-LivingWeb-Timestamp'], 5);
    }
}
