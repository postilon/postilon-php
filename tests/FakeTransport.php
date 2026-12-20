<?php

declare(strict_types=1);

namespace Postilon\Tests;

use Postilon\Http\Response;
use Postilon\Http\Transport;

/** Records each request and answers with `$respond($call)`. */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: mixed}> */
    public array $calls = [];

    /** @var \Closure(array<string, mixed>): Response */
    public \Closure $respond;

    public function __construct(?\Closure $respond = null)
    {
        $this->respond = $respond ?? static fn () => self::json(200, ['ok' => true]);
    }

    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        // Lower-case names, so tests read them like HTTP headers.
        $headers = array_change_key_case($headers);
        $json = $body !== null && ($headers['content-type'] ?? '') === 'application/json';
        $call = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $json ? json_decode($body, true, 512, JSON_THROW_ON_ERROR) : null,
            'raw_body' => $body,
        ];
        $this->calls[] = $call;
        return ($this->respond)($call);
    }

    /** @param array<string, string> $headers */
    public static function json(int $status, mixed $body, array $headers = []): Response
    {
        return new Response($status, ['content-type' => 'application/json'] + array_change_key_case($headers), json_encode($body, JSON_THROW_ON_ERROR));
    }
}
