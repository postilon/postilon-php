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
     * `POST /v1/emails/batch`: up to 100 emails, all or nothing. Either a list of whole emails, each with
     * its own `from`, `to`, content and `scheduled_at` (as Resend's batch send, without `attachments`), or
     * shared content with a `batch` of recipients.
     *
     * @param list<array<string, mixed>>|array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendBatch(array $params): array
    {
        return $this->json('POST', '/v1/emails/batch', body: $params);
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
     * with this API key) and `days`.
     *
     * @param array<string, string|int|null> $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/emails', $params);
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

    /** `GET /v1/emails/export.csv`: every email of the workspace as CSV text, newest first. */
    public function exportCsv(): string
    {
        return ($this->request)('GET', '/v1/emails/export.csv', raw: true);
    }
}
