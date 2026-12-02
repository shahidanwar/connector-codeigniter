<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Http;

/**
 * Port of packages/laravel/src/Http/RequestSigner.php, the canonical
 * implementation of packages/connector-contract/schema/signing.md. Both are
 * checked against the shared vectors in schema/signing-vectors.json.
 */
final class RequestSigner
{
    public function __construct(
        private readonly string $keyId,
        private readonly string $secret,
    ) {}

    /**
     * @return array<string, string> headers to send with the request
     */
    public function headers(string $method, string $path, string $body = '', ?int $timestamp = null, ?string $nonce = null): array
    {
        $timestamp ??= time();
        $nonce ??= bin2hex(random_bytes(16));

        return [
            'X-LivingWeb-Key-Id' => $this->keyId,
            'X-LivingWeb-Timestamp' => (string) $timestamp,
            'X-LivingWeb-Nonce' => $nonce,
            'X-LivingWeb-Signature' => $this->sign($method, $path, $body, $timestamp, $nonce),
        ];
    }

    public function sign(string $method, string $path, string $body, int $timestamp, string $nonce): string
    {
        $toSign = implode("\n", [
            strtoupper($method),
            '/'.ltrim($path, '/'),
            (string) $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);

        return hash_hmac('sha256', $toSign, $this->secret);
    }
}
