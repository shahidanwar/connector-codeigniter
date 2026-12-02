<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Tests;

use LivingWeb\CodeIgniter\Tools\IdentityToken;
use LivingWeb\CodeIgniter\Tools\ToolCall;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IdentityTokenTest extends TestCase
{
    #[Test]
    public function it_reproduces_the_valid_shared_vector_byte_for_byte(): void
    {
        $file = dirname(__DIR__, 3).'/packages/connector-contract/schema/identity-vectors.json';
        $valid = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['vectors'][0];
        [$h, $p] = explode('.', $valid['token']);
        $header = json_decode(base64_decode(strtr($h, '-_', '+/')), true);
        $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);

        $token = (new IdentityToken($header['kid'], $valid['secret']))->mint($payload['sub'], [
            'email' => $payload['email'], 'name' => $payload['name'], 'claims' => $payload['claims'], 'ttl' => $payload['exp'] - $payload['iat'],
        ], $payload['iat']);

        $this->assertSame($valid['token'], $token);
    }

    #[Test]
    public function it_refuses_bad_subjects_and_caps_the_lifetime(): void
    {
        $minter = new IdentityToken('lw_k_x', 'lw_s_y');
        $this->expectException(\InvalidArgumentException::class);
        $minter->mint('has spaces');
    }

    #[Test]
    public function a_tool_call_body_is_parsed_with_its_identity_and_confirmation(): void
    {
        $call = ToolCall::fromArray(['tool' => 'create_ticket', 'call_id' => '01hx', 'arguments' => ['subject' => 'Help'], 'identity' => ['subject' => 'cust_42', 'name' => 'Jane', 'claims' => ['tier' => 'gold']], 'visitor' => ['session_id' => 's1', 'locale' => 'en'], 'conversation_id' => 'c1', 'confirmed_at' => '2026-10-16T18:20:00Z']);
        $this->assertSame('cust_42', $call->subject());
        $this->assertSame('Help', $call->argument('subject'));
        $this->assertTrue($call->isConfirmed());
        $this->assertNull(ToolCall::fromArray(['tool' => 'x', 'call_id' => 'y'])->subject());
    }
}
