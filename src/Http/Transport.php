<?php

declare(strict_types=1);

namespace Postilon\Http;

/**
 * Sends one HTTP request. The client uses CurlTransport unless another is given, such as a
 * fake in tests or an adapter for a PSR-18 client.
 */
interface Transport
{
    /**
     * Returns the response for any status, 4xx and 5xx included; throws only when no response
     * arrived (a network failure or timeout).
     *
     * @param array<string, string> $headers
     */
    public function send(string $method, string $url, array $headers, ?string $body): Response;
}
