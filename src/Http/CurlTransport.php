<?php

declare(strict_types=1);

namespace Postilon\Http;

/**
 * The default transport, with PHP's curl extension. A network failure or timeout throws a
 * RuntimeException with curl's message, and curl's error number as its code.
 */
final class CurlTransport implements Transport
{
    /** @param float $timeout Seconds for the whole request. */
    public function __construct(private readonly float $timeout = 30.0)
    {
    }

    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        // Like fetch, say that a POST without a body is empty; some proxies refuse it otherwise.
        if ($body === null && ($method === 'POST' || $method === 'PUT')) {
            $headers['Content-Length'] = '0';
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = "$name: $value";
        }

        $responseHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $responseHeaders = []; // a new response, after 100 Continue
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            throw new \RuntimeException("Postilon: request to $url failed: $error", curl_errno($ch));
        }
        return new Response(curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $responseHeaders, (string) $result);
    }
}
