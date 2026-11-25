<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Postilon\Client;

final class ClientTest extends TestCase
{
    private const KEY = 'ps_test_abc123';

    private FakeTransport $transport;
    private Client $client;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->client = new Client(self::KEY, transport: $this->transport);
    }

    public function testSendsAnEmailWithAuthJsonBodyAndIdempotencyKey(): void
    {
        $accepted = ['id' => 'msg_1', 'status' => 'queued', 'from' => 'hello@acme.com', 'to' => ['jane@example.com']];
        $this->transport->respond = static fn () => FakeTransport::json(202, $accepted);
        $params = [
            'from' => 'Acme <hello@acme.com>',
            'to' => ['jane@example.com'],
            'cc' => 'cc@example.com',
            'bcc' => ['bcc@example.com'],
            'reply_to' => 'support@acme.com',
            'subject' => 'Receipt',
            'html' => '<p>Grüße 🎉</p>',
            'text' => 'Hi',
            'headers' => ['X-Entity-Ref-ID' => 'order-123'],
            'tags' => [['name' => 'category', 'value' => 'receipt']],
            'attachments' => [
                ['filename' => 'a.pdf', 'content_type' => 'application/pdf', 'content' => 'JVBERi0='],
                ['file_id' => 'file_1'],
                ['filename' => 'logo.png', 'content_type' => 'image/png', 'content' => 'iVBORw0KGgo=', 'content_id' => 'logo'],
            ],
            'template_id' => 'tmpl_1',
            'variables' => ['name' => 'Jane'],
            'scheduled_at' => '2026-11-01T09:00:00Z',
            'stream' => 'receipts',
        ];

        $res = $this->client->emails->send($params, idempotencyKey: 'receipt-order-123');

        $this->assertSame($accepted, $res);
        $this->assertCount(1, $this->transport->calls);
        $call = $this->transport->calls[0];
        $this->assertSame('POST', $call['method']);
        $this->assertSame('https://api.postilon.com/v1/emails', $call['url']);
        $this->assertSame('Bearer ' . self::KEY, $call['headers']['authorization']);
        $this->assertSame('application/json', $call['headers']['accept']);
        $this->assertSame('application/json', $call['headers']['content-type']);
        $this->assertSame('receipt-order-123', $call['headers']['idempotency-key']);
        $this->assertSame('postilon-php/1.0.0', $call['headers']['user-agent']);
        $this->assertSame($params, $call['body']);
        // Unicode and slashes are sent as they are.
        $this->assertStringContainsString('<p>Grüße 🎉</p>', $call['raw_body']);
    }

    public function testLeavesOutIdempotencyKeyUnlessGiven(): void
    {
        $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'subject' => 's']);
        $this->client->emails->send(['from' => 'a@acme.com', 'to' => 'b@example.com', 'subject' => 's'], idempotencyKey: '');
        $this->assertArrayNotHasKey('idempotency-key', $this->transport->calls[0]['headers']);
        $this->assertArrayNotHasKey('idempotency-key', $this->transport->calls[1]['headers']);
    }

    public function testSendsNoBodyOrContentTypeOnGetAndBuildsListQueries(): void
    {
        $this->transport->respond = static fn () => FakeTransport::json(200, ['object' => 'list', 'data' => [], 'count' => 0, 'total' => 0, 'has_more' => false]);
        $page = $this->client->emails->list(['status' => 'bounced', 'q' => 'jane doe', 'source' => 'api', 'stream' => 'receipts', 'days' => 7, 'limit' => 50, 'offset' => 100]);

        $this->assertSame(['object' => 'list', 'data' => [], 'count' => 0, 'total' => 0, 'has_more' => false], $page);
        $call = $this->transport->calls[0];
        $this->assertSame('GET', $call['method']);
        $this->assertNull($call['raw_body']);
        $this->assertArrayNotHasKey('content-type', $call['headers']);
        $this->assertSame('https://api.postilon.com/v1/emails?status=bounced&q=jane+doe&source=api&stream=receipts&days=7&limit=50&offset=100', $call['url']);
    }

    public function testOmitsNullQueryParameters(): void
    {
        $this->client->webhooks->listDeliveries(['webhook_id' => null, 'limit' => 10]);
        $this->assertSame('https://api.postilon.com/v1/webhooks/deliveries?limit=10', $this->transport->calls[0]['url']);
    }

    public function testUsesACustomBaseUrlWithoutATrailingSlashAndEncodesIds(): void
    {
        $client = new Client(self::KEY, baseUrl: 'http://localhost:8080/', transport: $this->transport);
        $client->emails->get('msg_a/b?c');
        $this->assertSame('http://localhost:8080/v1/emails/msg_a%2Fb%3Fc', $this->transport->calls[0]['url']);
    }

    public function testRefusesAMissingApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key is required');
        new Client('');
    }

    /** @return iterable<string, array{\Closure(Client): mixed, string, string, ?array<string, mixed>}> */
    public static function routes(): iterable
    {
        $batch = ['from' => 'a@acme.com', 'stream' => 'receipts', 'batch' => [['to' => 'b@example.com', 'variables' => ['n' => '1']]]];
        yield 'emails.sendBatch' => [static fn (Client $c) => $c->emails->sendBatch($batch), 'POST', '/v1/emails/batch', $batch];
        yield 'emails.get' => [static fn (Client $c) => $c->emails->get('msg_1'), 'GET', '/v1/emails/msg_1', null];
        yield 'emails.list' => [static fn (Client $c) => $c->emails->list(), 'GET', '/v1/emails', null];
        yield 'emails.cancel' => [static fn (Client $c) => $c->emails->cancel('msg_1'), 'POST', '/v1/emails/msg_1/cancel', null];
        yield 'domains.create' => [static fn (Client $c) => $c->domains->create(['domain_name' => 'acme.com']), 'POST', '/v1/domains', ['domain_name' => 'acme.com']];
        yield 'domains.list' => [static fn (Client $c) => $c->domains->list(), 'GET', '/v1/domains', null];
        yield 'domains.get' => [static fn (Client $c) => $c->domains->get('dom_1'), 'GET', '/v1/domains/dom_1', null];
        yield 'domains.verify' => [static fn (Client $c) => $c->domains->verify('dom_1'), 'POST', '/v1/domains/dom_1/verify', null];
        yield 'domains.update' => [static fn (Client $c) => $c->domains->update('dom_1', ['open_tracking_enabled' => false]), 'PATCH', '/v1/domains/dom_1', ['open_tracking_enabled' => false]];
        yield 'domains.update inbound' => [static fn (Client $c) => $c->domains->update('dom_1', ['inbound_domain' => 'reply.acme.com']), 'PATCH', '/v1/domains/dom_1', ['inbound_domain' => 'reply.acme.com']];
        yield 'domains.delete' => [static fn (Client $c) => $c->domains->delete('dom_1'), 'DELETE', '/v1/domains/dom_1', null];
        yield 'templates.create' => [static fn (Client $c) => $c->templates->create(['name' => 'Welcome', 'subject_template' => 'Hi {{ name }}']), 'POST', '/v1/templates', ['name' => 'Welcome', 'subject_template' => 'Hi {{ name }}']];
        yield 'templates.list' => [static fn (Client $c) => $c->templates->list(['limit' => 5]), 'GET', '/v1/templates?limit=5', null];
        yield 'templates.get' => [static fn (Client $c) => $c->templates->get('tmpl_1'), 'GET', '/v1/templates/tmpl_1', null];
        yield 'templates.update' => [static fn (Client $c) => $c->templates->update('tmpl_1', ['html_template' => '<p/>']), 'PATCH', '/v1/templates/tmpl_1', ['html_template' => '<p/>']];
        yield 'templates.delete' => [static fn (Client $c) => $c->templates->delete('tmpl_1'), 'DELETE', '/v1/templates/tmpl_1', null];
        yield 'files.upload' => [static fn (Client $c) => $c->files->upload(['filename' => 'a.pdf', 'content_type' => 'application/pdf', 'content' => 'JVBERi0=']), 'POST', '/v1/files', ['filename' => 'a.pdf', 'content_type' => 'application/pdf', 'content' => 'JVBERi0=']];
        yield 'files.list' => [static fn (Client $c) => $c->files->list(), 'GET', '/v1/files', null];
        yield 'files.delete' => [static fn (Client $c) => $c->files->delete('file_1'), 'DELETE', '/v1/files/file_1', null];
        yield 'suppressions.list' => [static fn (Client $c) => $c->suppressions->list(['offset' => 100]), 'GET', '/v1/suppressions?offset=100', null];
        yield 'suppressions.create' => [static fn (Client $c) => $c->suppressions->create(['email_address' => 'jane@example.com']), 'POST', '/v1/suppressions', ['email_address' => 'jane@example.com']];
        yield 'suppressions.create in a stream' => [static fn (Client $c) => $c->suppressions->create(['email_address' => 'jane@example.com', 'reason' => 'unsubscribe', 'stream' => 'newsletter']), 'POST', '/v1/suppressions', ['email_address' => 'jane@example.com', 'reason' => 'unsubscribe', 'stream' => 'newsletter']];
        yield 'suppressions.delete' => [static fn (Client $c) => $c->suppressions->delete('sup_1'), 'DELETE', '/v1/suppressions/sup_1', null];
        yield 'webhooks.create' => [static fn (Client $c) => $c->webhooks->create(['url' => 'https://acme.com/hook', 'subscribed_events' => ['email.bounced']]), 'POST', '/v1/webhooks', ['url' => 'https://acme.com/hook', 'subscribed_events' => ['email.bounced']]];
        yield 'webhooks.list' => [static fn (Client $c) => $c->webhooks->list(), 'GET', '/v1/webhooks', null];
        yield 'webhooks.get' => [static fn (Client $c) => $c->webhooks->get('wh_1'), 'GET', '/v1/webhooks/wh_1', null];
        yield 'webhooks.update' => [static fn (Client $c) => $c->webhooks->update('wh_1', ['is_active' => false]), 'PATCH', '/v1/webhooks/wh_1', ['is_active' => false]];
        yield 'webhooks.delete' => [static fn (Client $c) => $c->webhooks->delete('wh_1'), 'DELETE', '/v1/webhooks/wh_1', null];
        yield 'webhooks.test' => [static fn (Client $c) => $c->webhooks->test('wh_1'), 'POST', '/v1/webhooks/wh_1/test', null];
        yield 'webhooks.listEventTypes' => [static fn (Client $c) => $c->webhooks->listEventTypes(), 'GET', '/v1/webhooks/events', null];
        yield 'webhooks.listDeliveries' => [static fn (Client $c) => $c->webhooks->listDeliveries(['webhook_id' => 'wh_1']), 'GET', '/v1/webhooks/deliveries?webhook_id=wh_1', null];
        yield 'webhooks.replayDelivery' => [static fn (Client $c) => $c->webhooks->replayDelivery('whd_1'), 'POST', '/v1/webhooks/deliveries/whd_1/replay', null];
        yield 'streams.list' => [static fn (Client $c) => $c->streams->list(), 'GET', '/v1/streams', null];
        yield 'streams.create' => [static fn (Client $c) => $c->streams->create(['name' => 'receipts', 'description' => 'Order receipts']), 'POST', '/v1/streams', ['name' => 'receipts', 'description' => 'Order receipts']];
        yield 'streams.get' => [static fn (Client $c) => $c->streams->get('receipts'), 'GET', '/v1/streams/receipts', null];
        yield 'streams.update' => [static fn (Client $c) => $c->streams->update('receipts', ['description' => 'Receipts and invoices']), 'PATCH', '/v1/streams/receipts', ['description' => 'Receipts and invoices']];
        yield 'streams.delete' => [static fn (Client $c) => $c->streams->delete('receipts'), 'DELETE', '/v1/streams/receipts', null];
        yield 'inbound.list' => [static fn (Client $c) => $c->inbound->list(['q' => 'order', 'limit' => 10]), 'GET', '/v1/inbound?q=order&limit=10', null];
        yield 'inbound.get' => [static fn (Client $c) => $c->inbound->get('inb_1'), 'GET', '/v1/inbound/inb_1', null];
    }

    /** @param array<string, mixed>|null $body */
    #[DataProvider('routes')]
    public function testRoute(\Closure $invoke, string $method, string $path, ?array $body): void
    {
        $this->assertSame(['ok' => true], $invoke($this->client));
        $this->assertCount(1, $this->transport->calls);
        $call = $this->transport->calls[0];
        $this->assertSame($method, $call['method']);
        $this->assertSame('https://api.postilon.com' . $path, $call['url']);
        $this->assertSame('Bearer ' . self::KEY, $call['headers']['authorization']);
        $this->assertSame('postilon-php/1.0.0', $call['headers']['user-agent']);
        $this->assertSame($body, $call['body']);
        $this->assertSame($body === null ? null : 'application/json', $call['headers']['content-type'] ?? null);
        $this->assertArrayNotHasKey('idempotency-key', $call['headers']);
    }

    public function testDecodesStreams(): void
    {
        $list = ['object' => 'list', 'data' => [
            ['name' => 'transactional', 'description' => '', 'default' => true, 'created_at' => '2026-11-01T09:00:00Z'],
            ['name' => 'receipts', 'description' => 'Order receipts', 'default' => false, 'created_at' => '2026-11-05T09:00:00Z'],
        ], 'count' => 2, 'total' => 2, 'has_more' => false];
        $this->transport->respond = static fn () => FakeTransport::json(200, $list);
        $this->assertSame($list, $this->client->streams->list());

        $created = $list['data'][1];
        $this->transport->respond = static fn () => FakeTransport::json(201, $created);
        $this->assertSame($created, $this->client->streams->create(['name' => 'receipts', 'description' => 'Order receipts']));

        $this->transport->respond = static fn () => FakeTransport::json(200, ['deleted' => true]);
        $this->assertSame(['deleted' => true], $this->client->streams->delete('receipts'));
    }

    public function testDecodesNestedResponses(): void
    {
        $domain = [
            'id' => 'dom_1',
            'domain_name' => 'acme.com',
            'status' => 'verified',
            'dns_records' => [['type' => 'TXT', 'name' => 'ps._domainkey.acme.com', 'value' => 'v=DKIM1', 'purpose' => 'dkim', 'status' => 'verified', 'required' => true]],
            'open_tracking_enabled' => true,
            'inbound_record' => null,
        ];
        $this->transport->respond = static fn () => FakeTransport::json(200, $domain);
        $this->assertSame($domain, $this->client->domains->get('dom_1'));
    }
}
