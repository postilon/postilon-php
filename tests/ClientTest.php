<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Postilon\Client;
use Postilon\Http\Response;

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
        $this->assertSame('postilon-php/1.16.0', $call['headers']['user-agent']);
        $this->assertSame($params, $call['body']);
        // Unicode and slashes are sent as they are.
        $this->assertStringContainsString('<p>Grüße 🎉</p>', $call['raw_body']);
    }

    public function testSendsABatchAsAListOfEmails(): void
    {
        $emails = [
            ['from' => 'a@acme.com', 'to' => ['b@example.com'], 'cc' => 'c@example.com', 'subject' => 'Receipt', 'html' => '<p>Hi</p>', 'tags' => [['name' => 'kind', 'value' => 'receipt']]],
            ['from' => 'news@acme.com', 'to' => 'd@example.com', 'template_id' => 'tmpl_1', 'variables' => ['name' => 'Dee'], 'scheduled_at' => 'in 1 hour'],
        ];
        $this->client->emails->sendBatch($emails);

        $call = $this->transport->calls[0];
        $this->assertSame('https://api.postilon.com/v1/emails/batch', $call['url']);
        $this->assertStringStartsWith('[{', $call['raw_body']);
        $this->assertSame($emails, $call['body']);
        $this->assertArrayNotHasKey('x-batch-validation', $call['headers']);

        $this->client->emails->sendBatch($emails, idempotencyKey: 'batch-1', batchValidation: 'permissive');
        $headers = $this->transport->calls[1]['headers'];
        $this->assertSame(['permissive', 'batch-1'], [$headers['x-batch-validation'], $headers['idempotency-key']]);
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
        $page = $this->client->emails->list(['status' => 'bounced', 'q' => 'jane doe', 'source' => 'api', 'stream' => 'receipts', 'api_key_id' => 'key_1', 'days' => 7, 'limit' => 50, 'offset' => 100]);

        $this->assertSame(['object' => 'list', 'data' => [], 'count' => 0, 'total' => 0, 'has_more' => false], $page);
        $call = $this->transport->calls[0];
        $this->assertSame('GET', $call['method']);
        $this->assertNull($call['raw_body']);
        $this->assertArrayNotHasKey('content-type', $call['headers']);
        $this->assertSame('https://api.postilon.com/v1/emails?status=bounced&q=jane+doe&source=api&stream=receipts&api_key_id=key_1&days=7&limit=50&offset=100', $call['url']);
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
        $batch = ['from' => 'a@acme.com', 'stream' => 'receipts', 'batch' => [['to' => 'b@example.com', 'variables' => ['n' => '1', 'total' => 19.9]]]];
        yield 'emails.sendBatch' => [static fn (Client $c) => $c->emails->sendBatch($batch), 'POST', '/v1/emails/batch', $batch];
        yield 'emails.get' => [static fn (Client $c) => $c->emails->get('msg_1'), 'GET', '/v1/emails/msg_1', null];
        yield 'emails.list' => [static fn (Client $c) => $c->emails->list(), 'GET', '/v1/emails', null];
        yield 'emails.listEvents' => [static fn (Client $c) => $c->emails->listEvents(['after' => 'c1', 'type' => 'email.bounced', 'limit' => 1000]), 'GET', '/v1/emails/events?after=c1&type=email.bounced&limit=1000', null];
        yield 'emails.update' => [static fn (Client $c) => $c->emails->update('msg_1', ['scheduled_at' => '2026-11-02T09:00:00Z']), 'PATCH', '/v1/emails/msg_1', ['scheduled_at' => '2026-11-02T09:00:00Z']];
        yield 'emails.cancel' => [static fn (Client $c) => $c->emails->cancel('msg_1'), 'POST', '/v1/emails/msg_1/cancel', null];
        yield 'domains.create' => [static fn (Client $c) => $c->domains->create(['domain_name' => 'acme.com']), 'POST', '/v1/domains', ['domain_name' => 'acme.com']];
        yield 'domains.list' => [static fn (Client $c) => $c->domains->list(), 'GET', '/v1/domains', null];
        yield 'domains.get' => [static fn (Client $c) => $c->domains->get('dom_1'), 'GET', '/v1/domains/dom_1', null];
        yield 'domains.verify' => [static fn (Client $c) => $c->domains->verify('dom_1'), 'POST', '/v1/domains/dom_1/verify', null];
        yield 'domains.update' => [static fn (Client $c) => $c->domains->update('dom_1', ['open_tracking_enabled' => false]), 'PATCH', '/v1/domains/dom_1', ['open_tracking_enabled' => false]];
        yield 'domains.update inbound' => [static fn (Client $c) => $c->domains->update('dom_1', ['inbound_domain' => 'reply.acme.com']), 'PATCH', '/v1/domains/dom_1', ['inbound_domain' => 'reply.acme.com']];
        yield 'domains.delete' => [static fn (Client $c) => $c->domains->delete('dom_1'), 'DELETE', '/v1/domains/dom_1', null];
        yield 'emails.validateBatch' => [static fn (Client $c) => $c->emails->validateBatch(['bob@acme.com']), 'POST', '/v1/emails/validate/batch', ['emails' => ['bob@acme.com']]];
        yield 'emails.share' => [static fn (Client $c) => $c->emails->share('msg_1'), 'POST', '/v1/emails/msg_1/share', null];
        yield 'domains.getDmarcReport' => [static fn (Client $c) => $c->domains->getDmarcReport('dom_1', ['days' => 7]), 'GET', '/v1/domains/dom_1/dmarc?days=7', null];
        yield 'emails.validate' => [static fn (Client $c) => $c->emails->validate('bob@acme.com'), 'POST', '/v1/emails/validate', ['email' => 'bob@acme.com']];
        yield 'emails.check' => [static fn (Client $c) => $c->emails->check(['subject' => 'Hi', 'html' => '<p/>']), 'POST', '/v1/emails/check', ['subject' => 'Hi', 'html' => '<p/>']];
        yield 'templates.create' => [static fn (Client $c) => $c->templates->create(['name' => 'Welcome', 'subject_template' => 'Hi {{ name }}']), 'POST', '/v1/templates', ['name' => 'Welcome', 'subject_template' => 'Hi {{ name }}']];
        yield 'templates.list' => [static fn (Client $c) => $c->templates->list(['limit' => 5]), 'GET', '/v1/templates?limit=5', null];
        yield 'templates.get' => [static fn (Client $c) => $c->templates->get('tmpl_1'), 'GET', '/v1/templates/tmpl_1', null];
        yield 'templates.update' => [static fn (Client $c) => $c->templates->update('tmpl_1', ['html_template' => '<p/>']), 'PATCH', '/v1/templates/tmpl_1', ['html_template' => '<p/>']];
        yield 'templates.update variables' => [static fn (Client $c) => $c->templates->update('tmpl_1', ['variables' => ['name', ['key' => 'total', 'type' => 'number', 'fallback_value' => 0]]]), 'PATCH', '/v1/templates/tmpl_1', ['variables' => ['name', ['key' => 'total', 'type' => 'number', 'fallback_value' => 0]]]];
        yield 'templates.update layout' => [static fn (Client $c) => $c->templates->update('tmpl_1', ['layout_id' => 'tmpl_2']), 'PATCH', '/v1/templates/tmpl_1', ['layout_id' => 'tmpl_2']];
        yield 'templates.publish' => [static fn (Client $c) => $c->templates->publish('tmpl_1'), 'POST', '/v1/templates/tmpl_1/publish', null];
        yield 'templates.duplicate' => [static fn (Client $c) => $c->templates->duplicate('tmpl_1'), 'POST', '/v1/templates/tmpl_1/duplicate', null];
        yield 'templates.listVersions' => [static fn (Client $c) => $c->templates->listVersions('tmpl_1', ['limit' => 5]), 'GET', '/v1/templates/tmpl_1/versions?limit=5', null];
        yield 'templates.getVersion' => [static fn (Client $c) => $c->templates->getVersion('tmpl_1', 2), 'GET', '/v1/templates/tmpl_1/versions/2', null];
        yield 'templates.restoreVersion' => [static fn (Client $c) => $c->templates->restoreVersion('tmpl_1', 2), 'POST', '/v1/templates/tmpl_1/versions/2/restore', null];
        yield 'templates.delete' => [static fn (Client $c) => $c->templates->delete('tmpl_1'), 'DELETE', '/v1/templates/tmpl_1', null];
        yield 'files.upload' => [static fn (Client $c) => $c->files->upload(['filename' => 'a.pdf', 'content_type' => 'application/pdf', 'content' => 'JVBERi0=']), 'POST', '/v1/files', ['filename' => 'a.pdf', 'content_type' => 'application/pdf', 'content' => 'JVBERi0=']];
        yield 'files.list' => [static fn (Client $c) => $c->files->list(), 'GET', '/v1/files', null];
        yield 'files.delete' => [static fn (Client $c) => $c->files->delete('file_1'), 'DELETE', '/v1/files/file_1', null];
        yield 'suppressions.list' => [static fn (Client $c) => $c->suppressions->list(['offset' => 100]), 'GET', '/v1/suppressions?offset=100', null];
        yield 'suppressions.list with a search' => [static fn (Client $c) => $c->suppressions->list(['q' => '@acme.com']), 'GET', '/v1/suppressions?q=%40acme.com', null];
        yield 'suppressions.create' => [static fn (Client $c) => $c->suppressions->create(['email_address' => 'jane@example.com']), 'POST', '/v1/suppressions', ['email_address' => 'jane@example.com']];
        yield 'suppressions.create in a stream' => [static fn (Client $c) => $c->suppressions->create(['email_address' => 'jane@example.com', 'reason' => 'unsubscribe', 'stream' => 'newsletter']), 'POST', '/v1/suppressions', ['email_address' => 'jane@example.com', 'reason' => 'unsubscribe', 'stream' => 'newsletter']];
        yield 'suppressions.delete' => [static fn (Client $c) => $c->suppressions->delete('sup_1'), 'DELETE', '/v1/suppressions/sup_1', null];
        yield 'webhooks.create with inbox events' => [static fn (Client $c) => $c->webhooks->create(['url' => 'https://acme.com/hook', 'subscribed_events' => ['inbox.email.received', '*']]), 'POST', '/v1/webhooks', ['url' => 'https://acme.com/hook', 'subscribed_events' => ['inbox.email.received', '*']]];
        yield 'webhooks.create' => [static fn (Client $c) => $c->webhooks->create(['url' => 'https://acme.com/hook', 'subscribed_events' => ['email.bounced']]), 'POST', '/v1/webhooks', ['url' => 'https://acme.com/hook', 'subscribed_events' => ['email.bounced']]];
        yield 'webhooks.list' => [static fn (Client $c) => $c->webhooks->list(), 'GET', '/v1/webhooks', null];
        yield 'webhooks.get' => [static fn (Client $c) => $c->webhooks->get('wh_1'), 'GET', '/v1/webhooks/wh_1', null];
        yield 'webhooks.update' => [static fn (Client $c) => $c->webhooks->update('wh_1', ['is_active' => false]), 'PATCH', '/v1/webhooks/wh_1', ['is_active' => false]];
        yield 'webhooks.delete' => [static fn (Client $c) => $c->webhooks->delete('wh_1'), 'DELETE', '/v1/webhooks/wh_1', null];
        yield 'webhooks.test' => [static fn (Client $c) => $c->webhooks->test('wh_1'), 'POST', '/v1/webhooks/wh_1/test', null];
        yield 'webhooks.listEventTypes' => [static fn (Client $c) => $c->webhooks->listEventTypes(), 'GET', '/v1/webhooks/events', null];
        yield 'webhooks.listDeliveries' => [static fn (Client $c) => $c->webhooks->listDeliveries(['webhook_id' => 'wh_1']), 'GET', '/v1/webhooks/deliveries?webhook_id=wh_1', null];
        yield 'webhooks.replayFailed' => [static fn (Client $c) => $c->webhooks->replayFailed('wh_1'), 'POST', '/v1/webhooks/wh_1/replay-failed', null];
        yield 'webhooks.rotateSecret' => [static fn (Client $c) => $c->webhooks->rotateSecret('wh_1'), 'POST', '/v1/webhooks/wh_1/rotate-secret', null];
        yield 'webhooks.rotateSecret at once' => [static fn (Client $c) => $c->webhooks->rotateSecret('wh_1', ['keep_old_hours' => 0]), 'POST', '/v1/webhooks/wh_1/rotate-secret', ['keep_old_hours' => 0]];
        yield 'emails.resend' => [static fn (Client $c) => $c->emails->resend('msg_1'), 'POST', '/v1/emails/msg_1/resend', null];
        yield 'emails.resend to someone else' => [static fn (Client $c) => $c->emails->resend('msg_1', ['to' => 'jane@example.com']), 'POST', '/v1/emails/msg_1/resend', ['to' => 'jane@example.com']];
        yield 'webhooks.replayDelivery' => [static fn (Client $c) => $c->webhooks->replayDelivery('whd_1'), 'POST', '/v1/webhooks/deliveries/whd_1/replay', null];
        yield 'streams.list' => [static fn (Client $c) => $c->streams->list(), 'GET', '/v1/streams', null];
        yield 'streams.create' => [static fn (Client $c) => $c->streams->create(['name' => 'receipts', 'description' => 'Order receipts']), 'POST', '/v1/streams', ['name' => 'receipts', 'description' => 'Order receipts']];
        yield 'streams.get' => [static fn (Client $c) => $c->streams->get('receipts'), 'GET', '/v1/streams/receipts', null];
        yield 'streams.update' => [static fn (Client $c) => $c->streams->update('receipts', ['description' => 'Receipts and invoices']), 'PATCH', '/v1/streams/receipts', ['description' => 'Receipts and invoices']];
        yield 'streams.delete' => [static fn (Client $c) => $c->streams->delete('receipts'), 'DELETE', '/v1/streams/receipts', null];
        yield 'inbound.list' => [static fn (Client $c) => $c->inbound->list(['q' => 'order', 'limit' => 10]), 'GET', '/v1/inbound?q=order&limit=10', null];
        yield 'inbound.forward' => [static fn (Client $c) => $c->inbound->forward('inb_1', ['to' => 'jane@example.com']), 'POST', '/v1/inbound/inb_1/forward', ['to' => 'jane@example.com']];
        yield 'forwardingRules.create' => [static fn (Client $c) => $c->forwardingRules->create(['recipient' => 'support@reply.acme.com', 'forward_to' => ['team@acme.com']]), 'POST', '/v1/forwarding-rules', ['recipient' => 'support@reply.acme.com', 'forward_to' => ['team@acme.com']]];
        yield 'forwardingRules.list' => [static fn (Client $c) => $c->forwardingRules->list(), 'GET', '/v1/forwarding-rules', null];
        yield 'forwardingRules.get' => [static fn (Client $c) => $c->forwardingRules->get('fwd_1'), 'GET', '/v1/forwarding-rules/fwd_1', null];
        yield 'forwardingRules.update' => [static fn (Client $c) => $c->forwardingRules->update('fwd_1', ['enabled' => false]), 'PATCH', '/v1/forwarding-rules/fwd_1', ['enabled' => false]];
        yield 'forwardingRules.delete' => [static fn (Client $c) => $c->forwardingRules->delete('fwd_1'), 'DELETE', '/v1/forwarding-rules/fwd_1', null];
        yield 'inbound.get' => [static fn (Client $c) => $c->inbound->get('inb_1'), 'GET', '/v1/inbound/inb_1', null];
        yield 'domains.getConnectLink' => [static fn (Client $c) => $c->domains->getConnectLink('dom_1'), 'GET', '/v1/domains/dom_1/connect-link', null];
        yield 'domains.getTracking' => [static fn (Client $c) => $c->domains->getTracking('dom_1'), 'GET', '/v1/domains/dom_1/tracking', null];
        yield 'domains.setTracking' => [static fn (Client $c) => $c->domains->setTracking('dom_1', ['subdomain' => 'links']), 'PUT', '/v1/domains/dom_1/tracking', ['subdomain' => 'links']];
        yield 'domains.verifyTracking' => [static fn (Client $c) => $c->domains->verifyTracking('dom_1'), 'POST', '/v1/domains/dom_1/tracking/verify', null];
        yield 'domains.deleteTracking' => [static fn (Client $c) => $c->domains->deleteTracking('dom_1'), 'DELETE', '/v1/domains/dom_1/tracking', null];
        yield 'analytics.get' => [static fn (Client $c) => $c->analytics->get(['from' => '2026-12-01', 'to' => '2026-12-07', 'tz' => 'Asia/Jakarta', 'stream' => 'receipts', 'domain' => 'acme.com']), 'GET', '/v1/analytics?from=2026-12-01&to=2026-12-07&tz=Asia%2FJakarta&stream=receipts&domain=acme.com', null];
        yield 'analytics.get days' => [static fn (Client $c) => $c->analytics->get(['days' => 7]), 'GET', '/v1/analytics?days=7', null];

        $contact = ['email' => 'jane@example.com', 'first_name' => 'Jane', 'properties' => ['plan' => 'pro'], 'segments' => [['id' => 'seg_1']], 'topics' => [['id' => 'top_1', 'subscription' => 'opt_in']]];
        yield 'contacts.create' => [static fn (Client $c) => $c->contacts->create($contact), 'POST', '/v1/contacts', $contact];
        yield 'contacts.list' => [static fn (Client $c) => $c->contacts->list(['q' => 'jane', 'segment_id' => 'seg_1', 'limit' => 10]), 'GET', '/v1/contacts?q=jane&segment_id=seg_1&limit=10', null];
        yield 'contacts.get by email' => [static fn (Client $c) => $c->contacts->get('jane@example.com'), 'GET', '/v1/contacts/jane%40example.com', null];
        yield 'contacts.get by id' => [static fn (Client $c) => $c->contacts->get('con_1'), 'GET', '/v1/contacts/con_1', null];
        yield 'contacts.update' => [static fn (Client $c) => $c->contacts->update('con_1', ['properties' => ['plan' => null]]), 'PATCH', '/v1/contacts/con_1', ['properties' => ['plan' => null]]];
        yield 'contacts.delete' => [static fn (Client $c) => $c->contacts->delete('jane@example.com'), 'DELETE', '/v1/contacts/jane%40example.com', null];
        yield 'contacts.listSegments' => [static fn (Client $c) => $c->contacts->listSegments('con_1'), 'GET', '/v1/contacts/con_1/segments', null];
        yield 'contacts.addToSegment' => [static fn (Client $c) => $c->contacts->addToSegment('con_1', 'seg_1'), 'POST', '/v1/contacts/con_1/segments/seg_1', null];
        yield 'contacts.removeFromSegment' => [static fn (Client $c) => $c->contacts->removeFromSegment('con_1', 'seg_1'), 'DELETE', '/v1/contacts/con_1/segments/seg_1', null];
        yield 'contacts.listTopics' => [static fn (Client $c) => $c->contacts->listTopics('con_1'), 'GET', '/v1/contacts/con_1/topics', null];
        yield 'contacts.listConsents' => [static fn (Client $c) => $c->contacts->listConsents('con_1', ['limit' => 5]), 'GET', '/v1/contacts/con_1/consents?limit=5', null];
        yield 'contacts.updateTopics' => [static fn (Client $c) => $c->contacts->updateTopics('con_1', ['topics' => [['id' => 'top_1', 'subscription' => 'opt_out']]]), 'PATCH', '/v1/contacts/con_1/topics', ['topics' => [['id' => 'top_1', 'subscription' => 'opt_out']]]];
        yield 'contacts.listImports' => [static fn (Client $c) => $c->contacts->listImports(), 'GET', '/v1/contacts/imports', null];
        yield 'contacts.getImport' => [static fn (Client $c) => $c->contacts->getImport('imp_1'), 'GET', '/v1/contacts/imports/imp_1', null];
        yield 'contactProperties.create' => [static fn (Client $c) => $c->contactProperties->create(['key' => 'plan', 'type' => 'string', 'fallback_value' => 'free']), 'POST', '/v1/contact-properties', ['key' => 'plan', 'type' => 'string', 'fallback_value' => 'free']];
        yield 'contactProperties.list' => [static fn (Client $c) => $c->contactProperties->list(), 'GET', '/v1/contact-properties', null];
        yield 'contactProperties.get' => [static fn (Client $c) => $c->contactProperties->get('prop_1'), 'GET', '/v1/contact-properties/prop_1', null];
        yield 'contactProperties.update' => [static fn (Client $c) => $c->contactProperties->update('prop_1', ['fallback_value' => 'starter']), 'PATCH', '/v1/contact-properties/prop_1', ['fallback_value' => 'starter']];
        yield 'contactProperties.delete' => [static fn (Client $c) => $c->contactProperties->delete('prop_1'), 'DELETE', '/v1/contact-properties/prop_1', null];
        $isPro = ['type' => 'rule', 'field' => 'contact.properties.plan', 'operator' => 'eq', 'value' => 'pro'];
        yield 'segments.preview' => [static fn (Client $c) => $c->segments->preview($isPro), 'POST', '/v1/segments/preview', ['conditions' => $isPro]];
        yield 'segments.create' => [static fn (Client $c) => $c->segments->create(['name' => 'Customers']), 'POST', '/v1/segments', ['name' => 'Customers']];
        yield 'segments.list' => [static fn (Client $c) => $c->segments->list(), 'GET', '/v1/segments', null];
        yield 'segments.get' => [static fn (Client $c) => $c->segments->get('seg_1'), 'GET', '/v1/segments/seg_1', null];
        yield 'segments.update' => [static fn (Client $c) => $c->segments->update('seg_1', ['name' => 'Paying customers']), 'PATCH', '/v1/segments/seg_1', ['name' => 'Paying customers']];
        yield 'segments.delete' => [static fn (Client $c) => $c->segments->delete('seg_1'), 'DELETE', '/v1/segments/seg_1', null];
        yield 'segments.listContacts' => [static fn (Client $c) => $c->segments->listContacts('seg_1', ['offset' => 100]), 'GET', '/v1/segments/seg_1/contacts?offset=100', null];
        $topic = ['name' => 'Product news', 'description' => 'What we ship', 'default_subscription' => 'opt_in', 'visibility' => 'public'];
        yield 'topics.create' => [static fn (Client $c) => $c->topics->create($topic), 'POST', '/v1/topics', $topic];
        yield 'topics.list' => [static fn (Client $c) => $c->topics->list(), 'GET', '/v1/topics', null];
        yield 'topics.get' => [static fn (Client $c) => $c->topics->get('top_1'), 'GET', '/v1/topics/top_1', null];
        yield 'topics.update' => [static fn (Client $c) => $c->topics->update('top_1', ['visibility' => 'private']), 'PATCH', '/v1/topics/top_1', ['visibility' => 'private']];
        yield 'forms.create' => [static fn (Client $c) => $c->forms->create(['name' => 'Newsletter', 'segment_ids' => ['seg_1']]), 'POST', '/v1/forms', ['name' => 'Newsletter', 'segment_ids' => ['seg_1']]];
        yield 'forms.list' => [static fn (Client $c) => $c->forms->list(), 'GET', '/v1/forms', null];
        yield 'forms.get' => [static fn (Client $c) => $c->forms->get('frm_1'), 'GET', '/v1/forms/frm_1', null];
        yield 'forms.update' => [static fn (Client $c) => $c->forms->update('frm_1', ['status' => 'paused']), 'PATCH', '/v1/forms/frm_1', ['status' => 'paused']];
        yield 'forms.delete' => [static fn (Client $c) => $c->forms->delete('frm_1'), 'DELETE', '/v1/forms/frm_1', null];
        yield 'forms.listSubmissions' => [static fn (Client $c) => $c->forms->listSubmissions('frm_1', ['status' => 'pending']), 'GET', '/v1/forms/frm_1/submissions?status=pending', null];
        yield 'topics.delete' => [static fn (Client $c) => $c->topics->delete('top_1'), 'DELETE', '/v1/topics/top_1', null];
        yield 'marketing.usage' => [static fn (Client $c) => $c->marketing->usage(), 'GET', '/v1/marketing/usage', null];
        yield 'marketing.getSettings' => [static fn (Client $c) => $c->marketing->getSettings(), 'GET', '/v1/marketing/settings', null];
        yield 'marketing.updateSettings' => [static fn (Client $c) => $c->marketing->updateSettings(['postal_address' => 'Jl. Sudirman 1, Jakarta']), 'PUT', '/v1/marketing/settings', ['postal_address' => 'Jl. Sudirman 1, Jakarta']];

        $broadcast = ['name' => 'December news', 'from' => 'Acme <news@acme.com>', 'subject' => 'News', 'segment_id' => 'seg_1', 'html' => '<a href="{{ unsubscribe_url }}">Unsubscribe</a>', 'send' => true, 'scheduled_at' => '2026-12-24T09:00:00+07:00'];
        yield 'broadcasts.create' => [static fn (Client $c) => $c->broadcasts->create($broadcast), 'POST', '/v1/broadcasts', $broadcast];
        yield 'broadcasts.list' => [static fn (Client $c) => $c->broadcasts->list(['limit' => 20]), 'GET', '/v1/broadcasts?limit=20', null];
        yield 'broadcasts.get' => [static fn (Client $c) => $c->broadcasts->get('bc_1'), 'GET', '/v1/broadcasts/bc_1', null];
        yield 'broadcasts.update' => [static fn (Client $c) => $c->broadcasts->update('bc_1', ['subject' => 'Our news']), 'PATCH', '/v1/broadcasts/bc_1', ['subject' => 'Our news']];
        yield 'broadcasts.delete' => [static fn (Client $c) => $c->broadcasts->delete('bc_1'), 'DELETE', '/v1/broadcasts/bc_1', null];
        yield 'broadcasts.send now' => [static fn (Client $c) => $c->broadcasts->send('bc_1'), 'POST', '/v1/broadcasts/bc_1/send', null];
        yield 'broadcasts.send scheduled' => [static fn (Client $c) => $c->broadcasts->send('bc_1', ['scheduled_at' => '2026-12-24T09:00:00+07:00']), 'POST', '/v1/broadcasts/bc_1/send', ['scheduled_at' => '2026-12-24T09:00:00+07:00']];
        yield 'broadcasts.cancel' => [static fn (Client $c) => $c->broadcasts->cancel('bc_1'), 'POST', '/v1/broadcasts/bc_1/cancel', null];
        yield 'broadcasts.chooseWinner' => [static fn (Client $c) => $c->broadcasts->chooseWinner('bc_1', 'b'), 'POST', '/v1/broadcasts/bc_1/winner', ['winner' => 'b']];
        yield 'broadcasts.duplicate' => [static fn (Client $c) => $c->broadcasts->duplicate('bc_1'), 'POST', '/v1/broadcasts/bc_1/duplicate', null];
        yield 'broadcasts.test' => [static fn (Client $c) => $c->broadcasts->test('bc_1', ['to' => ['you@acme.com']]), 'POST', '/v1/broadcasts/bc_1/test', ['to' => ['you@acme.com']]];
        yield 'broadcasts.listRecipients' => [static fn (Client $c) => $c->broadcasts->listRecipients('bc_1', ['status' => 'bounced']), 'GET', '/v1/broadcasts/bc_1/recipients?status=bounced', null];

        $automation = ['name' => 'Welcome', 'trigger' => ['type' => 'event', 'event_name' => 'user.signed_up'], 'steps' => [['key' => 'wait', 'type' => 'delay', 'config' => ['duration' => '1d']]], 'status' => 'active'];
        yield 'automations.create' => [static fn (Client $c) => $c->automations->create($automation), 'POST', '/v1/automations', $automation];
        yield 'automations.list' => [static fn (Client $c) => $c->automations->list(['status' => 'active']), 'GET', '/v1/automations?status=active', null];
        yield 'automations.get' => [static fn (Client $c) => $c->automations->get('aut_1'), 'GET', '/v1/automations/aut_1', null];
        yield 'automations.update' => [static fn (Client $c) => $c->automations->update('aut_1', ['name' => 'Onboarding']), 'PATCH', '/v1/automations/aut_1', ['name' => 'Onboarding']];
        yield 'automations.delete' => [static fn (Client $c) => $c->automations->delete('aut_1'), 'DELETE', '/v1/automations/aut_1', null];
        yield 'automations.duplicate' => [static fn (Client $c) => $c->automations->duplicate('aut_1'), 'POST', '/v1/automations/aut_1/duplicate', null];
        yield 'automations.activate' => [static fn (Client $c) => $c->automations->activate('aut_1'), 'POST', '/v1/automations/aut_1/activate', null];
        yield 'automations.pause' => [static fn (Client $c) => $c->automations->pause('aut_1'), 'POST', '/v1/automations/aut_1/pause', null];
        yield 'automations.testStep' => [static fn (Client $c) => $c->automations->testStep('aut_1', 'upgrade', ['to' => ['you@acme.com'], 'payload' => ['plan' => 'free']]), 'POST', '/v1/automations/aut_1/steps/upgrade/test', ['to' => ['you@acme.com'], 'payload' => ['plan' => 'free']]];
        $branched = ['steps' => [['key' => 'is_pro', 'type' => 'condition', 'config' => ['type' => 'rule', 'field' => 'event.plan', 'operator' => 'eq', 'value' => 'pro'], 'branches' => [
            'condition_met' => [['key' => 'has_plan', 'type' => 'condition', 'config' => ['type' => 'rule', 'field' => 'contact.plan', 'operator' => 'exists'], 'branches' => ['condition_met' => [], 'condition_not_met' => []]]],
            'condition_not_met' => [['key' => 'wait', 'type' => 'delay', 'config' => ['duration' => '3 days']]],
        ]]]];
        yield 'automations.update with branches' => [static fn (Client $c) => $c->automations->update('aut_1', $branched), 'PATCH', '/v1/automations/aut_1', $branched];
        $exits = ['exit_events' => [['event_name' => 'order.paid']]];
        yield 'automations.update with exit events' => [static fn (Client $c) => $c->automations->update('aut_1', $exits), 'PATCH', '/v1/automations/aut_1', $exits];
        $contactSteps = ['steps' => [
            ['key' => 'join', 'type' => 'add_to_segment', 'config' => ['segment_id' => 'seg_1']],
            ['key' => 'mark', 'type' => 'contact_update', 'config' => ['first_name' => 'Ann', 'properties' => ['plan' => 'pro', 'trial_ends' => null]]],
        ]];
        yield 'automations.update with contact steps' => [static fn (Client $c) => $c->automations->update('aut_1', $contactSteps), 'PATCH', '/v1/automations/aut_1', $contactSteps];
        $moreSteps = ['steps' => [
            ['key' => 'once', 'type' => 'skip_repeats', 'config' => ['skip' => 'for', 'duration' => '7 days']],
            ['key' => 'wait', 'type' => 'wait_for_event', 'config' => ['event_name' => 'order.paid', 'timeout' => '1 day', 'filter_rule' => ['type' => 'rule', 'field' => 'event.order_id', 'operator' => 'eq', 'value' => ['var' => 'event.order_id']]]],
            ['key' => 'save', 'type' => 'contact_update', 'config' => ['first_name' => ['var' => 'event.first_name'], 'properties' => ['plan' => ['var' => 'event.plan']]]],
            ['key' => 'stop', 'type' => 'topic_update', 'config' => ['topic_id' => 'top_1', 'subscription' => 'opt_out']],
            ['key' => 'remove', 'type' => 'contact_delete', 'config' => []],
        ]];
        yield 'automations.update with wait, topic, skip and delete steps' => [static fn (Client $c) => $c->automations->update('aut_1', $moreSteps), 'PATCH', '/v1/automations/aut_1', $moreSteps];
        yield 'automations.listRuns' => [static fn (Client $c) => $c->automations->listRuns('aut_1', ['status' => 'running,failed']), 'GET', '/v1/automations/aut_1/runs?status=running%2Cfailed', null];
        yield 'automations.getRun' => [static fn (Client $c) => $c->automations->getRun('aut_1', 'run_1'), 'GET', '/v1/automations/aut_1/runs/run_1', null];
        yield 'automations.cancelRun' => [static fn (Client $c) => $c->automations->cancelRun('aut_1', 'run_1'), 'POST', '/v1/automations/aut_1/runs/run_1/cancel', null];
        yield 'automations.retryRun' => [static fn (Client $c) => $c->automations->retryRun('aut_1', 'run_1'), 'POST', '/v1/automations/aut_1/runs/run_1/retry', null];
        yield 'events.send' => [static fn (Client $c) => $c->events->send(['event' => 'user.signed_up', 'email' => 'jane@example.com', 'payload' => ['plan' => 'pro']]), 'POST', '/v1/events/send', ['event' => 'user.signed_up', 'email' => 'jane@example.com', 'payload' => ['plan' => 'pro']]];
        yield 'events.create' => [static fn (Client $c) => $c->events->create(['name' => 'user.signed_up', 'schema' => ['plan' => 'string']]), 'POST', '/v1/events', ['name' => 'user.signed_up', 'schema' => ['plan' => 'string']]];
        yield 'events.list' => [static fn (Client $c) => $c->events->list(), 'GET', '/v1/events', null];
        yield 'events.get by name' => [static fn (Client $c) => $c->events->get('user.signed_up'), 'GET', '/v1/events/user.signed_up', null];
        yield 'events.update' => [static fn (Client $c) => $c->events->update('evt_1', ['schema' => ['plan' => 'string', 'seats' => 'number']]), 'PATCH', '/v1/events/evt_1', ['schema' => ['plan' => 'string', 'seats' => 'number']]];
        yield 'events.delete' => [static fn (Client $c) => $c->events->delete('evt_1'), 'DELETE', '/v1/events/evt_1', null];

        $t = '/v1/inboxes/ibx_1/threads/thr_1';
        yield 'inboxes.create' => [static fn (Client $c) => $c->inboxes->create(['email_address' => 'support@reply.acme.com', 'name' => 'Support', 'from_name' => 'Acme Support']), 'POST', '/v1/inboxes', ['email_address' => 'support@reply.acme.com', 'name' => 'Support', 'from_name' => 'Acme Support']];
        yield 'inboxes.list' => [static fn (Client $c) => $c->inboxes->list(), 'GET', '/v1/inboxes', null];
        yield 'inboxes.get by address' => [static fn (Client $c) => $c->inboxes->get('support@reply.acme.com'), 'GET', '/v1/inboxes/support%40reply.acme.com', null];
        yield 'inboxes.update' => [static fn (Client $c) => $c->inboxes->update('ibx_1', ['from_name' => '']), 'PATCH', '/v1/inboxes/ibx_1', ['from_name' => '']];
        yield 'inboxes.delete' => [static fn (Client $c) => $c->inboxes->delete('ibx_1'), 'DELETE', '/v1/inboxes/ibx_1', null];
        yield 'inboxes.send' => [static fn (Client $c) => $c->inboxes->send('ibx_1', ['to' => ['jane@example.com'], 'subject' => 'Hello', 'text' => 'Hi']), 'POST', '/v1/inboxes/ibx_1/emails', ['to' => ['jane@example.com'], 'subject' => 'Hello', 'text' => 'Hi']];
        yield 'inboxes.listThreads' => [static fn (Client $c) => $c->inboxes->listThreads('ibx_1', ['folders' => 'inbox,archive', 'labels' => 'lbl_1,lbl_2', 'read' => false, 'q' => 'invoice', 'limit' => 20]), 'GET', '/v1/inboxes/ibx_1/threads?folders=inbox%2Carchive&labels=lbl_1%2Clbl_2&read=0&q=invoice&limit=20', null];
        yield 'inboxes.searchThreads' => [static fn (Client $c) => $c->inboxes->searchThreads('ibx_1', ['query' => 'refund', 'read' => 'true']), 'GET', '/v1/inboxes/ibx_1/threads/search?query=refund&read=true', null];
        yield 'inboxes.getThread' => [static fn (Client $c) => $c->inboxes->getThread('ibx_1', 'thr_1'), 'GET', $t, null];
        yield 'inboxes.updateThread' => [static fn (Client $c) => $c->inboxes->updateThread('ibx_1', 'thr_1', ['folder' => 'archive', 'read' => true]), 'PATCH', $t, ['folder' => 'archive', 'read' => true]];
        yield 'inboxes.deleteThread' => [static fn (Client $c) => $c->inboxes->deleteThread('ibx_1', 'thr_1'), 'DELETE', $t, null];
        yield 'inboxes.listThreadEmails' => [static fn (Client $c) => $c->inboxes->listThreadEmails('ibx_1', 'thr_1'), 'GET', "$t/emails", null];
        yield 'inboxes.getThreadEmail' => [static fn (Client $c) => $c->inboxes->getThreadEmail('ibx_1', 'thr_1', 'inb_1'), 'GET', "$t/emails/inb_1", null];
        yield 'inboxes.reply' => [static fn (Client $c) => $c->inboxes->reply('ibx_1', 'thr_1', 'inb_1', ['text' => 'Thanks', 'reply_all' => true]), 'POST', "$t/emails/inb_1/reply", ['text' => 'Thanks', 'reply_all' => true]];
        yield 'inboxes.updateThread unassigning' => [static fn (Client $c) => $c->inboxes->updateThread('ibx_1', 'thr_1', ['assignee_email' => null]), 'PATCH', $t, ['assignee_email' => null]];
        yield 'inboxes.forward' => [static fn (Client $c) => $c->inboxes->forward('ibx_1', 'thr_1', 'inb_1', ['to' => 'finance@acme.com', 'text' => 'FYI']), 'POST', "$t/emails/inb_1/forward", ['to' => 'finance@acme.com', 'text' => 'FYI']];
        yield 'inboxes.createDraft' => [static fn (Client $c) => $c->inboxes->createDraft('ibx_1', ['thread_id' => 'thr_1', 'reply_to_email_id' => 'inb_1', 'text' => 'On it.']), 'POST', '/v1/inboxes/ibx_1/drafts', ['thread_id' => 'thr_1', 'reply_to_email_id' => 'inb_1', 'text' => 'On it.']];
        yield 'inboxes.listDrafts' => [static fn (Client $c) => $c->inboxes->listDrafts('ibx_1', ['thread_id' => 'thr_1', 'limit' => 10]), 'GET', '/v1/inboxes/ibx_1/drafts?thread_id=thr_1&limit=10', null];
        yield 'inboxes.getDraft' => [static fn (Client $c) => $c->inboxes->getDraft('ibx_1', 'drf_1'), 'GET', '/v1/inboxes/ibx_1/drafts/drf_1', null];
        yield 'inboxes.updateDraft' => [static fn (Client $c) => $c->inboxes->updateDraft('ibx_1', 'drf_1', ['subject' => 'Refund']), 'PATCH', '/v1/inboxes/ibx_1/drafts/drf_1', ['subject' => 'Refund']];
        yield 'inboxes.deleteDraft' => [static fn (Client $c) => $c->inboxes->deleteDraft('ibx_1', 'drf_1'), 'DELETE', '/v1/inboxes/ibx_1/drafts/drf_1', null];
        yield 'inboxes.sendDraft unless changed' => [static fn (Client $c) => $c->inboxes->sendDraft('ibx_1', 'drf_1', '2026-12-23T08:00:00Z'), 'POST', '/v1/inboxes/ibx_1/drafts/drf_1/send', ['expected_updated_at' => '2026-12-23T08:00:00Z']];
        yield 'inboxes.addDraftAttachment' => [static fn (Client $c) => $c->inboxes->addDraftAttachment('ibx_1', 'drf_1', ['filename' => 'a.txt', 'content' => 'aGk=']), 'POST', '/v1/inboxes/ibx_1/drafts/drf_1/attachments', ['filename' => 'a.txt', 'content' => 'aGk=']];
        yield 'inboxes.deleteDraftAttachment' => [static fn (Client $c) => $c->inboxes->deleteDraftAttachment('ibx_1', 'drf_1', 'att_1'), 'DELETE', '/v1/inboxes/ibx_1/drafts/drf_1/attachments/att_1', null];
        yield 'inboxes.sendDraft' => [static fn (Client $c) => $c->inboxes->sendDraft('ibx_1', 'drf_1'), 'POST', '/v1/inboxes/ibx_1/drafts/drf_1/send', null];
        yield 'inboxes.addThreadLabels' => [static fn (Client $c) => $c->inboxes->addThreadLabels('ibx_1', 'thr_1', ['labels' => ['lbl_1']]), 'POST', "$t/labels", ['labels' => ['lbl_1']]];
        yield 'inboxes.setThreadLabels' => [static fn (Client $c) => $c->inboxes->setThreadLabels('ibx_1', 'thr_1', ['labels' => []]), 'PUT', "$t/labels", ['labels' => []]];
        yield 'inboxes.removeThreadLabel' => [static fn (Client $c) => $c->inboxes->removeThreadLabel('ibx_1', 'thr_1', 'lbl_1'), 'DELETE', "$t/labels/lbl_1", null];
        yield 'inboxes.listLabels' => [static fn (Client $c) => $c->inboxes->listLabels('ibx_1'), 'GET', '/v1/inboxes/ibx_1/labels', null];
        yield 'inboxes.createLabel' => [static fn (Client $c) => $c->inboxes->createLabel('ibx_1', ['name' => 'Billing', 'color' => '#2563EB']), 'POST', '/v1/inboxes/ibx_1/labels', ['name' => 'Billing', 'color' => '#2563EB']];
        yield 'inboxes.updateLabel' => [static fn (Client $c) => $c->inboxes->updateLabel('ibx_1', 'lbl_1', ['name' => 'Invoices']), 'PATCH', '/v1/inboxes/ibx_1/labels/lbl_1', ['name' => 'Invoices']];
        yield 'inboxes.deleteLabel' => [static fn (Client $c) => $c->inboxes->deleteLabel('ibx_1', 'lbl_1'), 'DELETE', '/v1/inboxes/ibx_1/labels/lbl_1', null];

        $key = ['name' => 'Billing service', 'scope' => 'sending_access', 'environment' => 'live', 'expires_in_days' => 90, 'domain_id' => 'dom_1', 'stream' => 'receipts'];
        yield 'apiKeys.create' => [static fn (Client $c) => $c->apiKeys->create($key), 'POST', '/v1/api-keys', $key];
        yield 'apiKeys.list' => [static fn (Client $c) => $c->apiKeys->list(['limit' => 10]), 'GET', '/v1/api-keys?limit=10', null];
        yield 'apiKeys.pause' => [static fn (Client $c) => $c->apiKeys->pause('key_1'), 'POST', '/v1/api-keys/key_1/pause', null];
        yield 'apiKeys.resume' => [static fn (Client $c) => $c->apiKeys->resume('key_1'), 'POST', '/v1/api-keys/key_1/resume', null];
        yield 'apiKeys.revoke' => [static fn (Client $c) => $c->apiKeys->revoke('key_1'), 'POST', '/v1/api-keys/key_1/revoke', null];
        yield 'apiKeys.delete' => [static fn (Client $c) => $c->apiKeys->delete('key_1'), 'DELETE', '/v1/api-keys/key_1', null];
        yield 'credits.get' => [static fn (Client $c) => $c->credits->get(), 'GET', '/v1/credits', null];
        yield 'credits.get with tz' => [static fn (Client $c) => $c->credits->get(['tz' => 'Asia/Jakarta']), 'GET', '/v1/credits?tz=Asia%2FJakarta', null];
        yield 'credits.listLedger' => [static fn (Client $c) => $c->credits->listLedger(['limit' => 50, 'offset' => 50]), 'GET', '/v1/credits/ledger?limit=50&offset=50', null];
        yield 'workspaces.usage' => [static fn (Client $c) => $c->workspaces->usage(), 'GET', '/v1/workspaces/usage', null];
        yield 'workspaces.listAuditLog' => [static fn (Client $c) => $c->workspaces->listAuditLog(['type' => 'account', 'limit' => 50]), 'GET', '/v1/workspaces/audit-log?type=account&limit=50', null];
    }

    public function testExportsEmailsAsCsv(): void
    {
        $csv = "id,from,to,subject,status,stream,transport,dkim_signed,credits_used,created_at\nmsg_1,a@acme.com,b@example.com,Hi,delivered,transactional,rest_api,true,1,2026-12-20T09:00:00Z\n";
        $this->transport->respond = static fn () => new Response(200, ['content-type' => 'text/csv'], $csv);

        $this->assertSame($csv, $this->client->emails->exportCsv());
        $call = $this->transport->calls[0];
        $this->assertSame('GET', $call['method']);
        $this->assertSame('https://api.postilon.com/v1/emails/export.csv', $call['url']);
        $this->assertNull($call['raw_body']);

        $this->client->emails->exportCsv(['status' => 'bounced', 'tag' => 'category:receipt']);
        $this->assertSame('https://api.postilon.com/v1/emails/export.csv?status=bounced&tag=category%3Areceipt', $this->transport->calls[1]['url']);

        $this->assertSame($csv, $this->client->broadcasts->exportRecipientsCsv('bc_1'));
        $this->assertSame('https://api.postilon.com/v1/broadcasts/bc_1/recipients/export.csv', $this->transport->calls[2]['url']);
    }

    public function testSendsIdempotencyKeysForEventsAndInboxEmails(): void
    {
        $this->client->events->send(['event' => 'order.paid', 'contact_id' => 'con_1', 'payload' => ['order' => '123']], idempotencyKey: 'order-123');
        $this->client->inboxes->send('ibx_1', ['to' => 'jane@example.com', 'subject' => 'Hi', 'text' => 'Hi'], idempotencyKey: 'ticket-9');
        $this->client->inboxes->reply('ibx_1', 'thr_1', 'inb_1', ['text' => 'Thanks'], idempotencyKey: 'reply-9');

        $this->assertSame(['order-123', 'ticket-9', 'reply-9'], array_map(static fn (array $call) => $call['headers']['idempotency-key'], $this->transport->calls));
        $this->assertSame('https://api.postilon.com/v1/events/send', $this->transport->calls[0]['url']);
        $this->assertSame(['event' => 'order.paid', 'contact_id' => 'con_1', 'payload' => ['order' => '123']], $this->transport->calls[0]['body']);
        $this->assertSame('https://api.postilon.com/v1/inboxes/ibx_1/threads/thr_1/emails/inb_1/reply', $this->transport->calls[2]['url']);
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
        $this->assertSame('postilon-php/1.16.0', $call['headers']['user-agent']);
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
