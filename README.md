# postilon/postilon-php

PHP client for the [Postilon](https://postilon.com) transactional email API. PHP 8.1 or later, no dependencies beyond the `curl` and `json` extensions.

Full API documentation: [postilon.com/docs](https://postilon.com/docs).

## Install

```bash
composer require postilon/postilon-php
```

## Send an email

Create an API key in the dashboard under **API Keys**, and keep it in an environment variable.

```php
use Postilon\Client;

$postilon = new Client(getenv('POSTILON_API_KEY'));

$email = $postilon->emails->send([
    'from' => 'Acme <hello@acme.com>',
    'to' => 'jane@example.com',
    'subject' => 'Your sign-in code',
    'html' => '<p>Your code is <strong>482913</strong>.</p>',
    'text' => 'Your code is 482913.',
]);
// ['id' => 'msg_…', 'status' => 'queued', …]
```

Requests are associative arrays with the API's own field names, and every method returns the decoded JSON response as an array. `send` takes every field of [`POST /v1/emails`](https://postilon.com/docs/sending): `cc`, `bcc`, `reply_to` (one address or a list), `headers`, `tags`, `attachments`, `template_id` with `variables` (strings or numbers) or, as in Resend, `'template' => ['id' => …, 'variables' => […]]`, `scheduled_at` and `stream`.

`new Client($key, baseUrl: 'http://localhost:8080')` changes the API address. Requests time out after 30 seconds; for another timeout, pass `transport: new Postilon\Http\CurlTransport(timeout: 10)`. Any `Postilon\Http\Transport` works there, such as a fake in your tests.

## Test keys

`ps_test_…` keys are for development: emails are accepted, rendered and reported like real ones, but nothing is delivered and nothing counts toward your plan, and any `from` address works. `ps_live_…` keys send real mail from a [verified domain](https://postilon.com/docs/domains). The SDK treats both the same.

## Idempotency

Pass an idempotency key, such as the order or event ID the email is for, so a retried request never sends twice. It is sent as the `Idempotency-Key` header:

```php
$postilon->emails->send(
    ['from' => 'billing@acme.com', 'to' => 'jane@example.com', 'subject' => 'Receipt for order #123', 'text' => 'Thanks.'],
    idempotencyKey: 'receipt-order-123',
);
```

A retry with the same key and body returns the original response. The same key with a different body fails with `409 idempotency_key_reused`, so use one key per email.

## Resources

| Resource | Methods |
| --- | --- |
| `$postilon->emails` | `send($params, idempotencyKey:)`, `sendBatch($params, idempotencyKey:, batchValidation:)`, `get($id)`, `list($params)`, `listEvents($params)`, `update($id, $params)` (reschedule), `cancel($id)`, `resend($id, $params, idempotencyKey:)` ([send an email again](https://postilon.com/docs/sending#send-an-email-again)), `check($params)`, `validate($email)` and `validateBatch($emails)` (whether an address can receive mail; 40 credits each), `share($id)` (a link that shows the email for 48 hours), `exportCsv($params)` |
| `$postilon->domains` | `create($params)`, `list($params)`, `get($id)`, `verify($id)`, `getConnectLink($id)`, `getZoneFile($id)`, `getDmarcReport($id, $params)`, `update($id, $params)`, `delete($id)`, `getTracking($id)`, `setTracking($id, $params)`, `verifyTracking($id)`, `deleteTracking($id)` |
| `$postilon->templates` | `create($params)`, `list($params)`, `get($id)`, `update($id, $params)` (the draft), `publish($id)`, `duplicate($id)`, `listVersions($id)`, `getVersion($id, $version)`, `restoreVersion($id, $version)`, `delete($id)` |
| `$postilon->files` | `upload($params)`, `list($params)`, `delete($id)` |
| `$postilon->suppressions` | `list($params)`, `create($params)`, `import($csv, $params)` and `exportCsv()` ([a list as CSV](https://postilon.com/docs/suppressions#import-and-export-a-list)), `delete($id)` |
| `$postilon->webhooks` | `create($params)`, `list($params)`, `get($id)`, `update($id, $params)`, `delete($id)`, `test($id)`, `listEventTypes()`, `listDeliveries($params)`, `replayDelivery($id)`, `replayFailed($id)`, `rotateSecret($id, $params)` ([change the signing secret](https://postilon.com/docs/webhooks#change-the-secret)), `verifySignature(…)` |
| `$postilon->inbound` | `list($params)`, `get($id)`, `attachment($id, $index)`, `raw($id)`, `forward($id, $params)` |
| `$postilon->forwardingRules` | `create($params)`, `list()`, `get($id)`, `update($id, $params)`, `delete($id)` ([forwarding](https://postilon.com/docs/inbound#forwarding)) |
| `$postilon->streams` | `list()`, `create($params)`, `get($name)`, `update($name, $params)`, `delete($name)` |
| `$postilon->inboxes` | `create($params)`, `list()`, `get($inbox)`, `update($inbox, $params)`, `delete($inbox)`, `send($inbox, $params, idempotencyKey:)`, `listThreads($inbox, $params)`, `searchThreads($inbox, $params)`, `getThread($inbox, $thread)`, `updateThread($inbox, $thread, $params)`, `deleteThread($inbox, $thread)`, `listThreadEmails($inbox, $thread)`, `getThreadEmail($inbox, $thread, $email)`, `reply($inbox, $thread, $email, $params, idempotencyKey:)`, `forward($inbox, $thread, $email, $params, idempotencyKey:)`, `createDraft($inbox, $params)`, `listDrafts($inbox, $params)`, `getDraft($inbox, $draft)`, `updateDraft($inbox, $draft, $params)`, `deleteDraft($inbox, $draft)`, `sendDraft($inbox, $draft, $expectedUpdatedAt)`, `addDraftAttachment($inbox, $draft, $params)`, `deleteDraftAttachment($inbox, $draft, $attachment)`, `addThreadLabels($inbox, $thread, $params)`, `setThreadLabels($inbox, $thread, $params)`, `removeThreadLabel($inbox, $thread, $label)`, `listLabels($inbox)`, `createLabel($inbox, $params)`, `updateLabel($inbox, $label, $params)`, `deleteLabel($inbox, $label)` |
| `$postilon->contacts` | `create($params)`, `list($params)`, `get($contact)`, `update($contact, $params)`, `delete($contact)`, `listSegments($contact)`, `addToSegment($contact, $segmentId)`, `removeFromSegment($contact, $segmentId)`, `listTopics($contact)`, `listConsents($contact, $params)`, `updateTopics($contact, $params)`, `import($csv, $params, filename:)`, `listImports()`, `getImport($id)` |
| `$postilon->contactProperties` | `create($params)`, `list()`, `get($id)`, `update($id, $params)`, `delete($id)` |
| `$postilon->segments` | `create($params)`, `preview($conditions)`, `list()`, `get($id)`, `update($id, $params)`, `delete($id)`, `listContacts($id, $params)` |
| `$postilon->topics` | `create($params)`, `list()`, `get($id)`, `update($id, $params)`, `delete($id)` |
| `$postilon->forms` | `create($params)`, `list()`, `get($id)`, `update($id, $params)`, `delete($id)`, `listSubmissions($id, $params)` ([signup forms](https://postilon.com/docs/forms)) |
| `$postilon->broadcasts` | `create($params)`, `list($params)`, `get($id)`, `update($id, $params)`, `delete($id)`, `send($id, $params)`, `cancel($id)`, `chooseWinner($id, $winner)`, `duplicate($id)`, `test($id, $params)`, `listRecipients($id, $params)`, `exportRecipientsCsv($id)` |
| `$postilon->automations` | `create($params)`, `list($params)`, `get($id)`, `update($id, $params)`, `delete($id)`, `duplicate($id)`, `activate($id)`, `pause($id)`, `testStep($id, $stepKey, $params)`, `listRuns($id, $params)`, `getRun($id, $runId)`, `cancelRun($id, $runId)`, `retryRun($id, $runId)` |
| `$postilon->events` | `send($params, idempotencyKey:)`, `create($params)`, `list()`, `get($event)`, `update($event, $params)`, `delete($event)` |
| `$postilon->analytics` | `get($params)` |
| `$postilon->marketing` | `usage()`, `getSettings()`, `updateSettings($params)` |
| `$postilon->apiKeys` | `create($params)`, `list($params)`, `pause($id)`, `resume($id)`, `revoke($id)`, `delete($id)` |
| `$postilon->credits` | `get($params)`, `listLedger($params)` |
| `$postilon->workspaces` | `usage()`, `listAuditLog($params)` (who changed what; needs a key with `audit_log: read`) |

### Batch, scheduling and canceling

`sendBatch` sends up to 1,000 emails in one request, by default all or nothing. As in Resend, give a list of emails, each with every field of `send` except `attachments`:

```php
$result = $postilon->emails->sendBatch([
    ['from' => 'Acme <hello@acme.com>', 'to' => 'jane@example.com', 'subject' => 'Your receipt', 'html' => '<p>Thanks.</p>'],
    ['from' => 'Acme <news@acme.com>', 'to' => 'omar@example.com', 'template_id' => 'tmpl_…', 'variables' => ['name' => 'Omar'], 'scheduled_at' => 'tomorrow at 9am'],
]);
// $result['data'] has an 'id' per email, in order
```

Or give shared `from`, `subject`, `html`, `text` and `template_id`, and a `batch` whose items each have their own `to`, `variables` and optional `scheduled_at`:

```php
$postilon->emails->sendBatch([
    'from' => 'Acme <hello@acme.com>',
    'template_id' => 'tmpl_…',
    'batch' => [
        ['to' => 'jane@example.com', 'variables' => ['name' => 'Jane']],
        ['to' => 'omar@example.com', 'variables' => ['name' => 'Omar']],
    ],
]);
```

With `batchValidation: 'permissive'`, as in Resend, an email that fails a check is left out and the others are sent. `errors` says which (`index`, from 0) and why, and `data` holds only the accepted ones:

```php
$result = $postilon->emails->sendBatch($emails, idempotencyKey: 'digest-2026-12-22', batchValidation: 'permissive');
foreach ($result['errors'] as $error) {
    error_log("{$emails[$error['index']]['to']}: {$error['message']}");
}
```

With `scheduled_at` in the future (`'2026-11-01T09:00:00Z'`, or a phrase such as `'in 1 hour'` or `'tomorrow at 9am'` as in Resend), an email waits as `scheduled`, at most 30 days ahead. Until it goes out, `$postilon->emails->update($id, ['scheduled_at' => '2026-11-02T09:00:00Z'])` moves it to another time in the future and at most 30 days ahead (`400 invalid_scheduled_at` otherwise; `409 cannot_reschedule` once it is no longer scheduled). `$postilon->emails->cancel($id)` cancels a queued or scheduled email and returns its credits; once delivery has started it fails with `409 cannot_cancel`.

To copy the events of all emails into a warehouse, go on from the last cursor on each run ([guide](https://postilon.com/docs/log-tools#a-warehouse)):

```php
$after = loadCursor(); // null the first time
do {
    $page = $postilon->emails->listEvents(['after' => $after, 'limit' => 1000]);
    store($page['data']);
    $after = $page['next_cursor'];
    saveCursor($after);
} while ($page['has_more']);
```

### Streams

Streams keep kinds of email apart, such as receipts and a newsletter, each with its own suppressions. Every workspace has the `transactional` stream, which cannot be changed or deleted. A stream name is 1 to 32 lowercase letters, digits or hyphens:

```php
$postilon->streams->create(['name' => 'receipts', 'description' => 'Order receipts']);

$postilon->emails->send(['from' => 'billing@acme.com', 'to' => 'jane@example.com', 'subject' => 'Receipt', 'text' => 'Thanks.', 'stream' => 'receipts']);
$postilon->emails->list(['stream' => 'receipts']);
```

Without `stream`, an email goes in the API key's stream, or else in `transactional`; a batch with shared content takes one top-level `stream` for all its emails. A key bound to a stream can send only in it (`403 stream_restricted`). Emails and webhook events carry their `stream`. Deleting a stream fails with `409 stream_in_use` while an active API key sends in it.

### Attachments and files

Attach a file inline, with its content in Base64, upload it once and refer to it by `file_id`, or give the public URL of a file in `path`. Give an image a `content_id` to show it in the HTML as `cid:`:

```php
$file = $postilon->files->upload([
    'filename' => 'terms.pdf',
    'content_type' => 'application/pdf',
    'content' => base64_encode(file_get_contents('terms.pdf')),
]);

$postilon->emails->send([
    'from' => 'Acme <hello@acme.com>',
    'to' => 'jane@example.com',
    'subject' => 'Welcome',
    'html' => '<img src="cid:logo" alt="Acme"><p>Welcome aboard.</p>',
    'attachments' => [
        ['file_id' => $file['id']],
        ['filename' => 'logo.png', 'content_type' => 'image/png', 'content' => base64_encode(file_get_contents('logo.png')), 'content_id' => 'logo'],
    ],
]);
```

### Domains, templates, suppressions and webhooks

```php
$domain = $postilon->domains->create(['domain_name' => 'acme.com']); // add $domain['dns_records'] at your DNS host
$postilon->domains->verify($domain['id']);

$template = $postilon->templates->create([
    'name' => 'Welcome',
    'subject_template' => 'Hi {{ name }}',
    'html_template' => '<p>Hi {{ name }}, you have {{ credits }} credits.</p>',
    'variables' => [
        ['key' => 'name', 'type' => 'string', 'fallback_value' => 'there'],
        ['key' => 'credits', 'type' => 'number', 'fallback_value' => null],
    ],
]);
$postilon->templates->publish($template['id']); // emails use the published version
$postilon->emails->send(['from' => 'hello@acme.com', 'to' => 'jane@example.com', 'template_id' => $template['id'], 'variables' => ['name' => 'Jane', 'credits' => 3000]]);

$postilon->suppressions->create(['email_address' => 'jane@example.com']); // every stream
$postilon->suppressions->create(['email_address' => 'omar@example.com', 'reason' => 'unsubscribe', 'stream' => 'newsletter']);

$webhook = $postilon->webhooks->create(['url' => 'https://acme.com/webhooks/postilon', 'subscribed_events' => ['email.bounced', 'email.complained']]);
// $webhook['signing_secret'] is the secret for verifySignature
$deliveries = $postilon->webhooks->listDeliveries(['webhook_id' => $webhook['id']]);
$postilon->webhooks->replayDelivery($deliveries['data'][0]['id']);
```

Editing a template changes its draft; emails are sent with the version last published. `status` is `draft` until the first `publish`, then `published`, and `has_unpublished_versions` says whether the draft differs from what is sent. A template's `translations` hold its content in other languages, and `language` in `send` (such as `id` or `pt-BR`) chooses one. Templates can share a header and footer: create a [layout](https://postilon.com/docs/sending#layouts) with `'type' => 'layout'` and `{{ @content }}` in its HTML, and give its ID as their `layout_id`. A declared variable without a `fallback_value` must be sent (`422 missing_template_variable`), and a `number` variable takes a number (`422 invalid_template_variable`); sending with a template never published fails with `422 template_not_published`. `duplicate` copies the draft into a new draft template named "… (copy)". A template's optional `alias` (such as `'reset-password'`; `null` in `update` removes it) works wherever its ID does, and `domains->create` takes Resend's `custom_return_path`, the return path's subdomain (`bounces` by default).

### Tracking domain and analytics

Serve open and click tracking from your own subdomain instead of Postilon's, then add the CNAME in `record` at your DNS host ([Custom tracking domain](https://postilon.com/docs/domains#custom-tracking-domain)):

```php
$tracking = $postilon->domains->setTracking('dom_…', ['subdomain' => 'links']); // $tracking['record']: the CNAME
$postilon->domains->verifyTracking('dom_…');

$stats = $postilon->analytics->get(['days' => 7, 'tz' => 'Asia/Jakarta', 'domain' => 'acme.com']);
// $stats['series'], $stats['totals'], $stats['rates'], $stats['domains'], $stats['bounces']
```

## Audience and broadcasts

Contacts are named by their ID or their email address. See [Audience](https://postilon.com/docs/audience) and [Broadcasts](https://postilon.com/docs/broadcasts).

```php
$segment = $postilon->segments->create(['name' => 'Customers']);
$postilon->contactProperties->create(['key' => 'plan', 'type' => 'string', 'fallback_value' => 'free']);

$postilon->contacts->create([
    'email' => 'jane@example.com',
    'first_name' => 'Jane',
    'properties' => ['plan' => 'pro'],
    'segments' => [['id' => $segment['id']]],
]);
$postilon->contacts->update('jane@example.com', ['properties' => ['plan' => null]]); // null removes a value

// A CSV with a header row, all or nothing; arrays are sent as JSON
$import = $postilon->contacts->import(file_get_contents('contacts.csv'), [
    'column_map' => ['email' => 'Email', 'first_name' => 'First name'],
    'segments' => [['id' => $segment['id']]],
]);

$broadcast = $postilon->broadcasts->create([
    'name' => 'December news',
    'from' => 'Acme <news@acme.com>',
    'subject' => 'What is new, {{ contact.first_name | "friend" }}',
    'segment_id' => $segment['id'],
    'html' => '<p>Hi {{ contact.first_name | "there" }}</p><p><a href="{{ unsubscribe_url }}">Unsubscribe</a></p>',
]);
$postilon->broadcasts->test($broadcast['id'], ['to' => ['you@acme.com']]);
$postilon->broadcasts->send($broadcast['id'], ['scheduled_at' => '2026-12-24T09:00:00+07:00']); // or send($id) for now
```

A segment with `conditions` is [dynamic](https://postilon.com/docs/audience#dynamic-segments): it holds the contacts that meet them, kept up to date as contacts change.

```php
$conditions = ['type' => 'rule', 'field' => 'contact.properties.plan', 'operator' => 'eq', 'value' => 'pro'];
$postilon->segments->preview($conditions)['contact_count']; // how many match now
$postilon->segments->create(['name' => 'Pro customers', 'conditions' => $conditions]);
```

## Automations and events

An automation triggered by an event starts a run for the contact each time you send the event. Pass an idempotency key, such as the order ID, so a retried request starts nothing more ([Automations](https://postilon.com/docs/automations)):

```php
$postilon->events->send(
    ['event' => 'order.paid', 'email' => 'jane@example.com', 'payload' => ['order_id' => '123']],
    idempotencyKey: 'order-paid-123',
);

$runs = $postilon->automations->listRuns('aut_…', ['status' => 'running,failed']);
```

A condition can split the run into [branches](https://postilon.com/docs/automations#branches); `testStep` sends one email step, in any branch, as a test:

```php
$automation = $postilon->automations->create([
    'name' => 'Welcome series',
    'trigger' => ['type' => 'event', 'event_name' => 'user.created'],
    'steps' => [[
        'key' => 'is_pro',
        'type' => 'condition',
        'config' => ['type' => 'rule', 'field' => 'event.plan', 'operator' => 'eq', 'value' => 'pro'],
        'branches' => [
            'condition_met' => [['key' => 'pro_welcome', 'type' => 'send_email', 'config' => ['from' => 'Acme <hello@news.acme.com>', 'subject' => 'Welcome to Pro', 'html' => '<p>…</p>']]],
            'condition_not_met' => [
                ['key' => 'wait', 'type' => 'delay', 'config' => ['duration' => '3 days']],
                ['key' => 'upgrade', 'type' => 'send_email', 'config' => ['from' => 'Acme <hello@news.acme.com>', 'subject' => 'Three things Pro does', 'html' => '<p>…</p>']],
            ],
        ],
    ]],
]);
$postilon->automations->testStep($automation['id'], 'upgrade', ['to' => ['you@acme.com'], 'payload' => ['plan' => 'free']]);
```

A run's `steps` give the `branch` each condition with branches took.

Two steps [change the contact](https://postilon.com/docs/automations#add-to-segment-and-update-contact) instead of sending email: `add_to_segment` adds it to a segment, and `contact_update` changes it as `$postilon->contacts->update` does (`properties` are merged, and `null` removes one):

```php
'steps' => [
    ['key' => 'join_customers', 'type' => 'add_to_segment', 'config' => ['segment_id' => 'seg_…']],
    ['key' => 'mark_onboarded', 'type' => 'contact_update', 'config' => ['properties' => ['plan' => 'pro', 'trial_ends' => null]]],
],
```

In a run, such a step has the `segment_id` it added the contact to, or the `changes` it made, such as `['properties' => ['plan' => 'pro']]`. One that changes nothing completes with the `reason` `already_in_segment` or `no_change`; one whose segment or property was deleted fails the run (`segment_not_found`, `property_not_found`, `property_type_mismatch`).

Any `contact_update` value can be a [variable](https://postilon.com/docs/automations#add-to-segment-and-update-contact) read when the step runs, such as `['var' => 'event.plan']` or `['var' => 'contact.first_name']`. Three more steps send no email: [`topic_update`](https://postilon.com/docs/automations#update-topic-subscription) opts the contact in to or out of a topic, [`skip_repeats`](https://postilon.com/docs/automations#skip-repeats) ends the run (`skipped`, `skip_repeats`) when the contact already went through it, and [`contact_delete`](https://postilon.com/docs/automations#delete-contact) deletes the contact and ends the run. A [`wait_for_event`](https://postilon.com/docs/automations#wait-for-an-event) step waits until the contact receives the event, or until `timeout`; the run keeps the payload in `wait_events`, which a condition after it reads:

```php
'steps' => [
    ['key' => 'once', 'type' => 'skip_repeats', 'config' => ['skip' => 'for', 'duration' => '7 days']],
    ['key' => 'save_plan', 'type' => 'contact_update', 'config' => ['properties' => ['plan' => ['var' => 'event.plan']]]],
    ['key' => 'stop_tips', 'type' => 'topic_update', 'config' => ['topic_id' => 'top_…', 'subscription' => 'opt_out']],
    ['key' => 'wait_payment', 'type' => 'wait_for_event', 'config' => ['event_name' => 'payment.succeeded', 'timeout' => '3 days']],
    [
        'key' => 'paid',
        'type' => 'condition',
        'config' => ['type' => 'rule', 'field' => 'wait_events.payment.succeeded', 'operator' => 'exists'],
        'branches' => ['condition_met' => [/* … */], 'condition_not_met' => [/* … */]],
    ],
],
```

A `contact_delete` step takes `'config' => []`. While a `wait_for_event` step waits, the run's step has the `status` `waiting`, the `event_name` and the time it waits `until`; afterwards the `reason` `received` or `timed_out`. A `topic_update` step has the `topic_id` and `subscription` it set. `retryRun` retries a `failed` run as a new run (once, within 30 days, if it sent no email) or a `quota_exceeded` run at once, and returns the run that goes on; the new run has `retry_of`, the failed one `retried_run_id`. It can send real email:

```php
$run = $postilon->automations->retryRun('aut_…', 'run_…');
```

[Exit events](https://postilon.com/docs/automations#exit-events) end a contact's run early, wherever it is, with the status `exited`:

```php
$postilon->automations->update('aut_…', ['exit_events' => [['event_name' => 'order.paid']]]);
```

## Inboxes

An inbox keeps the mail to one address on an inbound domain in threads you can read, label and answer. `$inbox` is the inbox's ID or its address. Sending and replying need a live key and take an idempotency key ([Inboxes](https://postilon.com/docs/inboxes)):

```php
$postilon->inboxes->create(['email_address' => 'support@reply.acme.com', 'name' => 'Support', 'from_name' => 'Acme Support']);

$threads = $postilon->inboxes->listThreads('support@reply.acme.com', ['folders' => 'inbox', 'read' => false]);
$thread = $threads['data'][0];
$emails = $postilon->inboxes->listThreadEmails('support@reply.acme.com', $thread['id']);
$last = end($emails['data']);

$postilon->inboxes->reply('support@reply.acme.com', $thread['id'], $last['id'], ['text' => 'Thanks, we are on it.'], idempotencyKey: "reply-{$last['id']}");
$postilon->inboxes->updateThread('support@reply.acme.com', $thread['id'], ['folder' => 'archive']);
```

## API keys and credits

The `token` of a new API key is returned only once, so store it right away:

```php
$created = $postilon->apiKeys->create(['name' => 'Billing service', 'scope' => 'sending_access', 'stream' => 'receipts']);
$token = $created['token']; // ps_live_…

$sent = $postilon->emails->list(['api_key_id' => $created['api_key']['id']]); // emails this key sent
$postilon->apiKeys->revoke($created['api_key']['id']); // stops it for good
```

`create` also takes `environment` (`live` or `test`), `expires_in_days` and `domain_id`, which lets the key send only from that domain. With the scope `custom`, `permissions` such as `['emails' => 'write', 'domains' => 'read']` open only those [parts of the API](https://postilon.com/docs/api#key-permissions). A key cannot create one that may do more than itself (`403 insufficient_scope`).

`$postilon->credits->get()` returns the `plan` with its `emails` and `used` this month, the `credit_balance` for emails beyond it, the `next_expiry` and `live_sent_24h`; `listLedger(['limit' => …, 'offset' => …])` lists every change of the balance, newest first. Plans and credits are bought in the dashboard. `$postilon->workspaces->usage()` returns the domains and members against the workspace's limits, and `$postilon->emails->exportCsv()` every email of the workspace as CSV text.

## Errors

When the API answers with an error, the call throws `Postilon\Exception\PostilonException` with the HTTP `status`, the `errorCode` and the message ([list of codes](https://postilon.com/docs/errors)). A network failure or timeout throws the transport's `RuntimeException` (`PostilonException` extends `RuntimeException` too, so catch it first).

```php
use Postilon\Exception\PostilonException;

try {
    $postilon->emails->send(['from' => 'hello@acme.com', 'to' => 'jane@example.com', 'subject' => 'Hi', 'text' => 'Hi']);
} catch (PostilonException $e) {
    if ($e->errorCode === 'rate_limit_exceeded') {
        // $e->rateLimitReset: when the window resets, in Unix seconds (X-RateLimit-Reset)
    } else {
        error_log("$e->status $e->errorCode {$e->getMessage()}"); // 403 domain_not_verified …
    }
}
```

A workspace can make 100 requests per second; use `emails->sendBatch` for many emails at once. `429 daily_limit_reached` means the daily sending limit is reached, and retrying within the second will not help. Streams add `403 stream_restricted`, `409 stream_exists` and `409 stream_in_use`. An error response that is not JSON (from a proxy, say) gets the code `http_error`.

## Pagination

Lists return `['object' => 'list', 'data', 'count', 'total', 'has_more']` and take `limit` (default 100, at most 1000) and `offset`, newest first. A list method without `$params`, such as `segments->list()` or `inboxes->listLabels($inbox)`, returns everything at once. An inbox's threads take `limit` up to 100, default 50:

```php
$offset = 0;
do {
    $page = $postilon->emails->list(['status' => 'bounced', 'limit' => 100, 'offset' => $offset]);
    foreach ($page['data'] as $email) {
        echo $email['id'], ' ', implode(', ', $email['to']), "\n";
    }
    $offset += $page['count'];
} while ($page['has_more']);
```

## Verify webhooks

Each webhook request carries `X-Postilon-Signature: t=<unix>,v1=<hex>`. Verify it against the **raw** body, before any JSON decoding, with the endpoint's signing secret (`whsec_…`, returned when the endpoint is created). Signatures older than 5 minutes are refused; change that with `toleranceSeconds:`.

```php
use Postilon\Webhook;

$body = file_get_contents('php://input');
$header = $_SERVER['HTTP_X_POSTILON_SIGNATURE'] ?? null;

if (!Webhook::verifySignature($body, $header, getenv('POSTILON_WEBHOOK_SECRET'))) {
    http_response_code(400);
    exit;
}

$event = json_decode($body, true);
if ($event['type'] === 'email.bounced') {
    // $event['data']['recipient'] bounced
}
http_response_code(200);
```

Besides the email events, webhooks can subscribe to [inbox events](https://postilon.com/docs/webhooks#inbox-events): `inbox.created`, `inbox.updated`, `inbox.deleted`, `inbox.thread.created`, `inbox.email.received`, `inbox.email.sent`, `inbox.thread.folder.updated`, `inbox.thread.read.updated`, `inbox.thread.labels.updated`, `inbox.thread.assigned`, `inbox.thread.unassigned` and the drafts' `inbox.draft.created`, `inbox.draft.updated`, `inbox.draft.deleted` and `inbox.draft.sent`. Their `data` has `source` and `inbox_id`, and for a thread event `thread`, such as `$event['data']['thread']` and `$event['data']['email']` (the message without its `html` and `text`) for `inbox.email.received`. `'subscribed_events' => ['*']` gets every type, including those added later.

`$postilon->webhooks->verifySignature(...)` is the same function. Answer with a `2xx` within 8 seconds and do slow work afterwards. Events can arrive more than once and out of order, so use the event `id` to ignore duplicates. See [Webhooks](https://postilon.com/docs/webhooks).

## Receive email

Turn on inbound for a verified domain (or a subdomain of it), and add the MX record it returns:

```php
$domain = $postilon->domains->update('dom_…', ['inbound_domain' => 'reply.acme.com']);
// $domain['inbound_record']: ['type' => 'MX', 'name' => 'reply.acme.com', 'value' => 'inbound-smtp.us-east-1.amazonaws.com', 'priority' => 10, …]
```

Each message then reaches your webhooks as `email.received`, with its text and HTML (up to 256 KB), attachment list, SPF, DKIM and DMARC results and a `spam` flag. Read received email with `$postilon->inbound->list(['q' => …])`, `get($id)`, `attachment($id, $index)` and `raw($id)`; the last two return the bytes as a string. See [Inbound email](https://postilon.com/docs/inbound).

## License

MIT, see [LICENSE](./LICENSE).
