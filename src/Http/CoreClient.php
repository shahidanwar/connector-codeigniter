<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Http;

use CodeIgniter\HTTP\CURLRequest;
use LivingWeb\CodeIgniter\Exceptions\ConnectorException;
use Throwable;

/**
 * Signed HTTP client for the core's public connector endpoints, over
 * CodeIgniter's CURLRequest. Same two endpoints as every other add-on.
 */
final class CoreClient
{
    public function __construct(
        private readonly CURLRequest $http,
        private readonly RequestSigner $signer,
        private readonly string $baseUrl,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ConnectorException
     */
    public function ping(): array
    {
        return $this->request('GET', '/v1/connector/ping');
    }

    /**
     * @param  array<int, array<string, mixed>>  $upsert
     * @param  array<int, string>  $delete
     * @return array{site: array<string, mixed>, result: array{created: int, updated: int, unchanged: int, deleted: int}}
     *
     * @throws ConnectorException
     */
    public function ingest(string $siteId, array $upsert = [], array $delete = []): array
    {
        $body = [];
        if ($upsert !== []) {
            $body['upsert'] = array_values($upsert);
        }
        if ($delete !== []) {
            $body['delete'] = array_values($delete);
        }

        return $this->request('POST', '/v1/sites/'.rawurlencode($siteId).'/documents', $body);
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $json = $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $headers = $this->signer->headers($method, $path, $json) + ['Accept' => 'application/json'];
        $options = ['headers' => $headers, 'http_errors' => false];
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $options['headers'] = $headers;
            $options['body'] = $json;
        }

        try {
            $response = $this->http->request($method, $this->baseUrl.$path, $options);
        } catch (Throwable $e) {
            throw new ConnectorException('LivingWeb core unreachable: '.$e->getMessage(), 0, $e);
        }

        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $decoded = json_decode($raw, true);
        $data = is_array($decoded) ? $decoded : [];

        if ($status >= 400) {
            throw ConnectorException::fromResponse($status, $data, $raw);
        }

        return $data;
    }
}
