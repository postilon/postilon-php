<?php

declare(strict_types=1);

namespace Postilon;

final class Webhook
{
    /**
     * Checks the `X-Postilon-Signature` header of a webhook request: `t=<unix>,v1=<hex>`, where
     * `v1` is the HMAC-SHA256 of `"<t>.<raw body>"` keyed with the endpoint's signing secret.
     * Pass the body exactly as received (`file_get_contents('php://input')`), before any JSON
     * decoding. Returns false, never throws, for a missing or malformed header, a wrong signature
     * or a timestamp more than `$toleranceSeconds` away from now.
     */
    public static function verifySignature(string $rawBody, ?string $header, string $secret, int $toleranceSeconds = 300): bool
    {
        if ($header === null || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            if (!str_contains($part, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $part, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1' && preg_match('/^[0-9a-fA-F]{64}$/D', $value)) {
                $signatures[] = (string) hex2bin($value);
            }
        }
        if ($timestamp === null || !preg_match('/^\d+$/D', $timestamp) || $signatures === []) {
            return false;
        }
        if (abs(time() - (int) $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', "$timestamp.$rawBody", $secret, true);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }
        return false;
    }
}
