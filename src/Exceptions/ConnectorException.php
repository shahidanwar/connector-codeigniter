<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Exceptions;

use RuntimeException;

class ConnectorException extends RuntimeException
{
    /** @var array<string, mixed> */
    public array $details = [];

    /** @param array<string, mixed> $json */
    public static function fromResponse(int $status, array $json, string $raw = ''): self
    {
        $reason = $json['reason'] ?? $json['message'] ?? $json['error'] ?? ($raw !== '' ? $raw : 'unexpected response');

        if (isset($json['errors']) && is_array($json['errors'])) {
            $first = reset($json['errors']);
            if (is_array($first) && isset($first[0])) {
                $reason = (string) $first[0];
            }
        }

        $e = new self(sprintf('LivingWeb core answered %d: %s', $status, is_string($reason) ? $reason : json_encode($reason)), $status);
        $e->details = $json;

        return $e;
    }

    public static function misconfigured(string $what): self
    {
        return new self("LivingWeb connector is not configured: {$what}. See Config\\LivingWeb.");
    }
}
