<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\TestCase;
use Postilon\Client;
use Postilon\Exception\PostilonException;
use Postilon\Http\CurlTransport;

/** The whole client over curl, against PHP's built-in server running tests/Fixtures/fake-api.php. */
final class CurlTransportTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $url;

    public static function setUpBeforeClass(): void
    {
        $port = self::freePort();
        self::$url = "http://127.0.0.1:$port";
        $command = [PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/Fixtures/fake-api.php'];
        self::$server = proc_open($command, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        for ($i = 0; $i < 100; $i++) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 0.1);
            if ($socket !== false) {
                fclose($socket);
                return;
            }
            usleep(50_000);
        }
        self::fail('The built-in server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int) substr($name, strrpos($name, ':') + 1);
    }

    private function client(): Client
    {
        return new Client('ps_test_abc123', baseUrl: self::$url . '/');
    }

    public function testSendsMethodPathHeadersAndBody(): void
    {
        $params = ['from' => 'a@acme.com', 'to' => 'b@example.com', 'subject' => 'Grüße 🎉', 'html' => '<a href="https://acme.com/x">x</a>'];

        $echo = $this->client()->emails->send($params, idempotencyKey: 'order-123');

        $this->assertSame('POST', $echo['method']);
        $this->assertSame('/v1/emails', $echo['uri']);
        $this->assertSame('Bearer ps_test_abc123', $echo['headers']['authorization']);
        $this->assertSame('application/json', $echo['headers']['content-type']);
        $this->assertSame('application/json', $echo['headers']['accept']);
        $this->assertSame('order-123', $echo['headers']['idempotency-key']);
        $this->assertSame('postilon-php/1.13.0', $echo['headers']['user-agent']);
        $this->assertSame($params, json_decode($echo['body'], true));
    }

    public function testSendsAnEmptyBodyOnPostWithoutParams(): void
    {
        $echo = $this->client()->emails->cancel('msg_1');

        $this->assertSame('POST', $echo['method']);
        $this->assertSame('/v1/emails/msg_1/cancel', $echo['uri']);
        $this->assertSame('0', $echo['headers']['content-length']);
        $this->assertArrayNotHasKey('content-type', $echo['headers']);
        $this->assertSame('', $echo['body']);
    }

    public function testSendsPatchDeleteAndQueries(): void
    {
        $client = $this->client();

        $patch = $client->webhooks->update('wh_1', ['is_active' => false]);
        $this->assertSame(['PATCH', '/v1/webhooks/wh_1', '{"is_active":false}'], [$patch['method'], $patch['uri'], $patch['body']]);

        $delete = $client->domains->delete('dom_1');
        $this->assertSame(['DELETE', '/v1/domains/dom_1', ''], [$delete['method'], $delete['uri'], $delete['body']]);

        $stream = $client->streams->update('receipts', ['description' => 'Receipts']);
        $this->assertSame(['PATCH', '/v1/streams/receipts', '{"description":"Receipts"}'], [$stream['method'], $stream['uri'], $stream['body']]);

        $list = $client->inbound->list(['q' => 'order #1', 'limit' => 10]);
        $this->assertSame(['GET', '/v1/inbound?q=order+%231&limit=10'], [$list['method'], $list['uri']]);
    }

    public function testReadsBinaryBodies(): void
    {
        $this->assertSame("\x00\xff\x01\x80", $this->client()->inbound->attachment('inb_1', 2));
    }

    public function testReadsErrorStatusAndHeaders(): void
    {
        try {
            $this->client()->emails->list();
            $this->fail('Expected a PostilonException.');
        } catch (PostilonException $e) {
            $this->assertSame(429, $e->status);
            $this->assertSame('rate_limit_exceeded', $e->errorCode);
            $this->assertSame('Slow down.', $e->getMessage());
            $this->assertSame(1761386404, $e->rateLimitReset);
        }
    }

    public function testThrowsARuntimeExceptionWhenNothingAnswers(): void
    {
        $client = new Client('ps_test_abc123', baseUrl: 'http://127.0.0.1:' . self::freePort(), transport: new CurlTransport(timeout: 5));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Postilon: request to http:\/\/127\.0\.0\.1:\d+\/v1\/emails\/msg_1 failed: /');
        $client->emails->get('msg_1');
    }
}
