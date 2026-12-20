<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\TestCase;
use Postilon\Client;
use Postilon\Exception\PostilonException;
use Postilon\Http\Response;

final class ErrorTest extends TestCase
{
    private FakeTransport $transport;
    private Client $client;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->client = new Client('ps_test_abc123', transport: $this->transport);
    }

    private function catch(\Closure $call): PostilonException
    {
        try {
            $call();
        } catch (PostilonException $e) {
            return $e;
        }
        $this->fail('Expected a PostilonException.');
    }

    private function send(): array
    {
        return $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'subject' => 's', 'text' => 't']);
    }

    public function testThrowsWithStatusCodeAndMessage(): void
    {
        $message = 'Sender domain acme.com is not verified in this workspace.';
        $this->transport->respond = static fn () => FakeTransport::json(403, ['error' => ['code' => 'domain_not_verified', 'message' => $message]]);

        $e = $this->catch(fn () => $this->send());

        $this->assertInstanceOf(\RuntimeException::class, $e);
        $this->assertSame(403, $e->status);
        $this->assertSame(403, $e->getCode());
        $this->assertSame('domain_not_verified', $e->errorCode);
        $this->assertSame($message, $e->getMessage());
        $this->assertNull($e->rateLimitReset);
    }

    public function testThrowsStreamErrors(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(403, ['error' => ['code' => 'stream_restricted', 'message' => 'This API key is restricted to the stream receipts.']]);
        $e = $this->catch(fn () => $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'subject' => 's', 'stream' => 'newsletter']));
        $this->assertSame([403, 'stream_restricted'], [$e->status, $e->errorCode]);

        $this->transport->respond = static fn () => FakeTransport::json(409, ['error' => ['code' => 'stream_exists', 'message' => 'A stream named receipts already exists.']]);
        $e = $this->catch(fn () => $this->client->streams->create(['name' => 'receipts']));
        $this->assertSame([409, 'stream_exists'], [$e->status, $e->errorCode]);

        $this->transport->respond = static fn () => FakeTransport::json(409, ['error' => ['code' => 'stream_in_use', 'message' => 'An active API key sends in this stream.']]);
        $e = $this->catch(fn () => $this->client->streams->delete('receipts'));
        $this->assertSame([409, 'stream_in_use'], [$e->status, $e->errorCode]);
    }

    public function testThrowsTemplateAndRescheduleErrors(): void
    {
        $cases = [
            [422, 'template_not_published', fn () => $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'template_id' => 'tmpl_1'])],
            [422, 'missing_template_variable', fn () => $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'template_id' => 'tmpl_1'])],
            [422, 'invalid_template_variable', fn () => $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'template_id' => 'tmpl_1', 'variables' => ['total' => 'many']])],
            [400, 'invalid_scheduled_at', fn () => $this->client->emails->update('msg_1', ['scheduled_at' => 'tomorrow'])],
            [409, 'cannot_reschedule', fn () => $this->client->emails->update('msg_1', ['scheduled_at' => '2026-11-02T09:00:00Z'])],
        ];
        foreach ($cases as [$status, $code, $invoke]) {
            $this->transport->respond = static fn () => FakeTransport::json($status, ['error' => ['code' => $code, 'message' => 'Refused.']]);
            $e = $this->catch($invoke);
            $this->assertSame([$status, $code], [$e->status, $e->errorCode]);
        }
    }

    public function testReadsXRateLimitResetOn429RateLimitExceeded(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(
            429,
            ['error' => ['code' => 'rate_limit_exceeded', 'message' => 'Rate limit of 100 requests per second exceeded.']],
            ['X-RateLimit-Limit' => '100', 'X-RateLimit-Remaining' => '0', 'X-RateLimit-Reset' => '1761386404'],
        );

        $e = $this->catch(fn () => $this->client->emails->list());

        $this->assertSame(429, $e->status);
        $this->assertSame('rate_limit_exceeded', $e->errorCode);
        $this->assertSame(1761386404, $e->rateLimitReset);
    }

    public function testIgnoresAnInvalidRateLimitReset(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(429, ['error' => ['code' => 'rate_limit_exceeded', 'message' => 'Slow down.']], ['X-RateLimit-Reset' => 'soon']);
        $this->assertNull($this->catch(fn () => $this->send())->rateLimitReset);
    }

    public function testDoesNotSetRateLimitResetForDailyLimitReached(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(429, ['error' => ['code' => 'daily_limit_reached', 'message' => 'Daily limit reached.']], ['X-RateLimit-Reset' => '1761386404']);

        $e = $this->catch(fn () => $this->send());

        $this->assertSame('daily_limit_reached', $e->errorCode);
        $this->assertNull($e->rateLimitReset);
    }

    public function testMapsANonJsonErrorBodyToHttpError(): void
    {
        $this->transport->respond = static fn () => new Response(502, ['content-type' => 'text/html'], '<html>Bad gateway</html>');

        $e = $this->catch(fn () => $this->client->domains->list());

        $this->assertSame(502, $e->status);
        $this->assertSame('http_error', $e->errorCode);
        $this->assertSame('HTTP 502', $e->getMessage());
    }

    public function testKeepsTheGenericMessageWhenTheErrorHasNone(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(404, ['error' => ['code' => 'not_found', 'message' => '']]);

        $e = $this->catch(fn () => $this->client->emails->get('msg_1'));

        $this->assertSame('not_found', $e->errorCode);
        $this->assertSame('HTTP 404', $e->getMessage());
    }

    public function testLetsTransportFailuresThroughUnchanged(): void
    {
        $failure = new \RuntimeException('Could not resolve host');
        $this->transport->respond = static fn () => throw $failure;

        try {
            $this->client->emails->get('msg_1');
            $this->fail('Expected the transport exception.');
        } catch (\RuntimeException $e) {
            $this->assertSame($failure, $e);
        }
    }
}
