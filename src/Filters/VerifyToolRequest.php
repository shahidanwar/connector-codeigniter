<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use LivingWeb\CodeIgniter\Config\LivingWeb;
use LivingWeb\CodeIgniter\Http\RequestSigner;
use LivingWeb\CodeIgniter\Tools\ToolCall;
use LivingWeb\CodeIgniter\Tools\ToolResult;

/**
 * Protects tool endpoints: the request must carry a valid signature from
 * the LivingWeb core made with this application's connector key
 * (signing.md), within the clock skew, with a nonce not seen before.
 * On success the parsed call is in the shared `livingweb_call` service.
 *
 *   // app/Config/Filters.php
 *   public array $aliases = ['livingweb-tools' => \LivingWeb\CodeIgniter\Filters\VerifyToolRequest::class];
 *   // app/Config/Routes.php
 *   $routes->post('livingweb/tools/order_lookup', 'Tools::orderLookup', ['filter' => 'livingweb-tools']);
 */
class VerifyToolRequest implements FilterInterface
{
    public const MAX_SKEW_SECONDS = 300;

    /** The call verified for the current request, read by controllers. */
    public static ?ToolCall $call = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        /** @var LivingWeb $config */
        $config = config('LivingWeb');
        $signer = new RequestSigner($config->keyId, $config->secret);

        $keyId = (string) $request->getHeaderLine('X-LivingWeb-Key-Id');
        $timestamp = (string) $request->getHeaderLine('X-LivingWeb-Timestamp');
        $nonce = (string) $request->getHeaderLine('X-LivingWeb-Nonce');
        $signature = strtolower((string) $request->getHeaderLine('X-LivingWeb-Signature'));

        if ($keyId === '' || $keyId !== $config->keyId || ! ctype_digit($timestamp) || preg_match('/^[A-Za-z0-9]{16,64}$/', $nonce) !== 1 || $signature === '') {
            return ToolResult::error('rejected', 'missing or unknown signature headers', 401);
        }
        if (abs(time() - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            return ToolResult::error('rejected', 'request timestamp outside the allowed skew', 401);
        }

        $path = '/'.ltrim((string) parse_url((string) $request->getUri(), PHP_URL_PATH), '/');
        $body = (string) $request->getBody();
        if (! hash_equals($signer->sign($request->getMethod(), $path, $body, (int) $timestamp, $nonce), $signature)) {
            return ToolResult::error('rejected', 'bad signature', 401);
        }

        $cache = cache();
        $nonceKey = 'livingweb_tool_nonce_'.$nonce;
        if ($cache->get($nonceKey) !== null) {
            return ToolResult::error('rejected', 'replayed request', 401);
        }
        $cache->save($nonceKey, 1, self::MAX_SKEW_SECONDS);

        $decoded = json_decode($body, true);
        if (! is_array($decoded) || ! is_string($decoded['call_id'] ?? null)) {
            return ToolResult::error('invalid_arguments', 'body is not a tool call');
        }

        self::$call = ToolCall::fromArray($decoded);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
