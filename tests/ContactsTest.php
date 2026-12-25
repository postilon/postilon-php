<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\TestCase;
use Postilon\Client;

final class ContactsTest extends TestCase
{
    public function testImportsACsvAsMultipartFormData(): void
    {
        $result = ['id' => 'imp_1', 'status' => 'completed', 'created' => 2, 'updated' => 0, 'skipped' => 0];
        $transport = new FakeTransport(static fn () => FakeTransport::json(201, $result));
        $contacts = (new Client('ps_test_abc123', transport: $transport))->contacts;
        $csv = "Email,First name\r\njane@example.com,Jane\r\nomar@example.com,Ömar\r\n";

        $res = $contacts->import($csv, [
            'column_map' => ['email' => 'Email', 'first_name' => 'First name'],
            'on_conflict' => 'skip',
            'segments' => [['id' => 'seg_1']],
            'topics' => null,
        ], filename: 'my "list".csv');

        $this->assertSame($result, $res);
        $call = $transport->calls[0];
        $this->assertSame('POST', $call['method']);
        $this->assertSame('https://api.postilon.com/v1/contacts/imports', $call['url']);
        $this->assertArrayNotHasKey('idempotency-key', $call['headers']);
        $this->assertNull($call['body']);
        $this->assertMatchesRegularExpression('#^multipart/form-data; boundary=(postilon-[0-9a-f]{32})$#', $call['headers']['content-type']);
        $boundary = substr($call['headers']['content-type'], strlen('multipart/form-data; boundary='));

        $parts = explode("--$boundary", $call['raw_body']);
        $this->assertSame('', $parts[0]);
        $this->assertSame("--\r\n", end($parts));
        $this->assertSame([
            "\r\nContent-Disposition: form-data; name=\"column_map\"\r\n\r\n{\"email\":\"Email\",\"first_name\":\"First name\"}\r\n",
            "\r\nContent-Disposition: form-data; name=\"on_conflict\"\r\n\r\nskip\r\n",
            "\r\nContent-Disposition: form-data; name=\"segments\"\r\n\r\n[{\"id\":\"seg_1\"}]\r\n",
            "\r\nContent-Disposition: form-data; name=\"file\"; filename=\"my \\\"list\\\".csv\"\r\nContent-Type: text/csv\r\n\r\n$csv\r\n",
        ], array_slice($parts, 1, -1));
    }

    public function testSuppressionsAsCsv(): void
    {
        $transport = new FakeTransport(static fn () => FakeTransport::json(200, ['rows' => 1, 'added' => 1, 'existing' => 0, 'invalid' => 0]));
        $client = new Client('ps_test_abc123', transport: $transport);
        $this->assertSame(1, $client->suppressions->import("email\njane@example.com\n", ['reason' => 'hard_bounce', 'stream' => null])['added']);

        $call = $transport->calls[0];
        $this->assertSame('POST https://api.postilon.com/v1/suppressions/import', $call['method'] . ' ' . $call['url']);
        $this->assertStringContainsString("name=\"reason\"\r\n\r\nhard_bounce\r\n", $call['raw_body']);
        $this->assertStringContainsString("name=\"file\"; filename=\"suppressions.csv\"\r\nContent-Type: text/csv\r\n\r\nemail\njane@example.com\n\r\n", $call['raw_body']);
        $this->assertStringNotContainsString('stream', $call['raw_body']);
        $client->suppressions->exportCsv();
        $this->assertSame('https://api.postilon.com/v1/suppressions/export.csv', $transport->calls[1]['url']);
    }

    public function testImportsWithOnlyTheFile(): void
    {
        $transport = new FakeTransport();
        (new Client('ps_test_abc123', transport: $transport))->contacts->import("email\njane@example.com\n");

        $raw = $transport->calls[0]['raw_body'];
        $this->assertSame(1, substr_count($raw, 'Content-Disposition'));
        $this->assertStringContainsString("name=\"file\"; filename=\"contacts.csv\"\r\nContent-Type: text/csv\r\n\r\nemail\njane@example.com\n\r\n", $raw);
    }
}
