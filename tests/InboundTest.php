<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\TestCase;
use Postilon\Client;
use Postilon\Exception\PostilonException;
use Postilon\Http\Response;

final class InboundTest extends TestCase
{
    public function testDownloadsAnAttachmentAndTheRawMessageAsStrings(): void
    {
        $bytes = "\x00\xff\x01\x80";
        $message = "Subject: hi\r\n\r\nGrüße";
        $transport = new FakeTransport(static fn (array $call) => str_ends_with($call['url'], '/raw')
            ? new Response(200, ['content-type' => 'message/rfc822'], $message)
            : new Response(200, ['content-type' => 'application/octet-stream'], $bytes));
        $inbound = (new Client('ps_test_abc123', transport: $transport))->inbound;

        $this->assertSame($bytes, $inbound->attachment('inb_1', 0));
        $this->assertSame($message, $inbound->raw('inb_1'));
        $this->assertSame('https://api.postilon.com/v1/inbound/inb_1/attachments/0', $transport->calls[0]['url']);
        $this->assertSame('https://api.postilon.com/v1/inbound/inb_1/raw', $transport->calls[1]['url']);
        $this->assertSame('GET', $transport->calls[1]['method']);
    }

    public function testThrowsWhenTheContentWasDeleted(): void
    {
        $transport = new FakeTransport(static fn () => FakeTransport::json(410, ['error' => ['code' => 'content_purged', 'message' => 'Deleted after 30 days.']]));

        try {
            (new Client('ps_test_abc123', transport: $transport))->inbound->attachment('inb_1', 0);
            $this->fail('Expected a PostilonException.');
        } catch (PostilonException $e) {
            $this->assertSame(410, $e->status);
            $this->assertSame('content_purged', $e->errorCode);
        }
    }
}
