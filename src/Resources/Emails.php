<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Emails extends BaseResource
{
    /**
     * `POST /v1/emails`. `$idempotencyKey` is sent as the `Idempotency-Key` header: a retry with
     * the same key and body returns the original response instead of sending again. Without
     * `stream`, the email goes in the API key's stream, else `transactional`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', '/v1/emails', body: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * `POST /v1/emails/batch`: up to 1,000 emails. Either a list of whole emails, each with its own `from`,
     * `to`, content and `scheduled_at` (as Resend's batch send, without `attachments`), or shared content
     * with a `batch` of recipients. One email that cannot be sent refuses the whole batch; with
     * `$batchValidation` `permissive` it is left out and listed in the response's `errors` instead.
     * `$idempotencyKey` is sent as the `Idempotency-Key` header and covers the whole batch.
     *
     * @param list<array<string, mixed>>|array<string, mixed> $params
     * @param 'strict'|'permissive'|null $batchValidation
     * @return array<string, mixed>
     */
    public function sendBatch(array $params, ?string $idempotencyKey = null, ?string $batchValidation = null): array
    {
        return ($this->request)('POST', '/v1/emails/batch', [], $params, $idempotencyKey, false, null, $batchValidation);
    }

    /**
     * `GET /v1/emails/{id}`, with its events.
     *
     * @return array<string, mixed>
     */
    public function get(string $emailId): array
    {
        return $this->json('GET', '/v1/emails/' . self::id($emailId));
    }

    /**
     * `GET /v1/emails`, newest first. Takes `limit`, `offset`, `status`, `q` (searches the subject,
     * ID, sender and recipients), `source` (`api` or `smtp`), `stream`, `api_key_id` (emails sent
     * with this API key), `days`, `tag` (`name:value`, or a name) and `template_id`.
     *
     * @param array<string, string|int|null> $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/emails', $params);
    }

    /**
     * `GET /v1/emails/events`: the events of all emails, oldest first, for copying them into a
     * warehouse. Takes `after` (the `next_cursor` of the page before), `type` (such as
     * `email.delivered,email.bounced`), `since` (RFC 3339) and `limit` (100 by default, at most 1000).
     * An event is listed about a minute after it was recorded.
     *
     * @param array<string, string|int|null> $params
     * @return array<string, mixed>
     */
    public function listEvents(array $params = []): array
    {
        return $this->json('GET', '/v1/emails/events', $params);
    }

    /**
     * `PATCH /v1/emails/{id}`: moves a scheduled email to a new `scheduled_at` in the future
     * (`400 invalid_scheduled_at` otherwise), and adds an `email.rescheduled` event. Fails with
     * `409 cannot_reschedule` once it is no longer `scheduled`.
     *
     * @param array{scheduled_at: string} $params
     * @return array<string, mixed>
     */
    public function update(string $emailId, array $params): array
    {
        return $this->json('PATCH', '/v1/emails/' . self::id($emailId), body: $params);
    }

    /**
     * `POST /v1/emails/{id}/cancel`: a queued or scheduled email; fails with `409 cannot_cancel`
     * once delivery started.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $emailId): array
    {
        return $this->json('POST', '/v1/emails/' . self::id($emailId) . '/cancel');
    }

    /**
     * `POST /v1/emails/{id}/resend`: sends an email again, as a new email with the same content, to the
     * same people or to those in `to`. For email sent through the API or SMTP whose content is still
     * stored; fails with `409 cannot_resend` while it waits to be sent. `$idempotencyKey` is sent as the
     * `Idempotency-Key` header.
     *
     * @param array<string, string|list<string>> $params
     * @return array<string, mixed>
     */
    public function resend(string $emailId, array $params = [], ?string $idempotencyKey = null): array
    {
        return $this->json('POST', '/v1/emails/' . self::id($emailId) . '/resend', body: $params ?: null, idempotencyKey: $idempotencyKey);
    }

    /**
     * `POST /v1/emails/check`: looks for problems in an email without sending it, and opens its links.
     * Takes `from`, `subject`, `html` and `text`. At most 20 a minute.
     *
     * @param array<string, string> $params
     * @return array<string, mixed>
     */
    public function check(array $params): array
    {
        return $this->json('POST', '/v1/emails/check', body: $params);
    }

    /**
     * `POST /v1/emails/validate`: whether mail to an address is likely to arrive, without sending any:
     * `result` is `deliverable`, `risky` or `undeliverable`, with a `reason`. 40 credits per address,
     * for workspaces with a paid plan; at most 10 a second.
     *
     * @return array<string, mixed>
     */
    public function validate(string $email): array
    {
        return $this->json('POST', '/v1/emails/validate', body: ['email' => $email]);
    }

    /**
     * `POST /v1/emails/validate/batch`: `validate` for 1 to 100 addresses at once, about 10 a second:
     * `data` in the order of the request, and `credits_used`. Credits for all are needed at the start;
     * an address listed twice costs once, and one without an answer (`unknown`) nothing.
     *
     * @param list<string> $emails
     * @return array<string, mixed>
     */
    public function validateBatch(array $emails): array
    {
        return $this->json('POST', '/v1/emails/validate/batch', body: ['emails' => $emails]);
    }

    /**
     * `POST /v1/emails/{id}/share`: a link (`url`) that shows the email to anyone who has it, until
     * `expires_at`, 48 hours later. It cannot be taken back, so do not share an email with a password
     * reset link or a code in it.
     *
     * @return array<string, mixed>
     */
    public function share(string $emailId): array
    {
        return $this->json('POST', '/v1/emails/' . self::id($emailId) . '/share');
    }

    /**
     * `GET /v1/emails/export.csv`: the workspace's emails as CSV text, newest first; all of them, or
     * those the filters of `list` match (without `limit` and `offset`).
     *
     * @param array<string, string|int|null> $params
     */
    public function exportCsv(array $params = []): string
    {
        return ($this->request)('GET', '/v1/emails/export.csv', $params, raw: true);
    }
}
