<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Marketing email to a segment of contacts (https://postilon.com/docs/broadcasts). */
final class Broadcasts extends BaseResource
{
    /**
     * Creates a draft: `name`, `from`, `reply_to`, `subject`, `preview_text`, `segment_id`,
     * `topic_id`, `html` and `text`. With `send` set to `true` it is sent, or scheduled at
     * `scheduled_at`, too.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/broadcasts', body: $params);
    }

    /**
     * Newest first, without content.
     *
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/broadcasts', $params);
    }

    /**
     * With `stats` once sent.
     *
     * @return array<string, mixed>
     */
    public function get(string $broadcastId): array
    {
        return $this->json('GET', '/v1/broadcasts/' . self::id($broadcastId));
    }

    /**
     * Changes a draft or scheduled broadcast.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $broadcastId, array $params): array
    {
        return $this->json('PATCH', '/v1/broadcasts/' . self::id($broadcastId), body: $params);
    }

    /**
     * Deletes a draft, scheduled or canceled broadcast.
     *
     * @return array<string, mixed>
     */
    public function delete(string $broadcastId): array
    {
        return $this->json('DELETE', '/v1/broadcasts/' . self::id($broadcastId));
    }

    /**
     * Sends now, or with `scheduled_at` (RFC 3339, up to 30 days ahead) at that time.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function send(string $broadcastId, array $params = []): array
    {
        return $this->json('POST', '/v1/broadcasts/' . self::id($broadcastId) . '/send', body: $params === [] ? null : $params);
    }

    /**
     * Stops a scheduled broadcast, or the queued emails of a sent one.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $broadcastId): array
    {
        return $this->json('POST', '/v1/broadcasts/' . self::id($broadcastId) . '/cancel');
    }

    /**
     * Ends an A/B test early: the version, a, b, c or d, goes to the rest of the segment now.
     *
     * @return array<string, mixed>
     */
    public function chooseWinner(string $broadcastId, string $winner): array
    {
        return $this->json('POST', '/v1/broadcasts/' . self::id($broadcastId) . '/winner', body: ['winner' => $winner]);
    }

    /**
     * Copies the broadcast into a new draft.
     *
     * @return array<string, mixed>
     */
    public function duplicate(string $broadcastId): array
    {
        return $this->json('POST', '/v1/broadcasts/' . self::id($broadcastId) . '/duplicate');
    }

    /**
     * Sends a test to up to 5 addresses: `['to' => ['you@acme.com']]`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function test(string $broadcastId, array $params): array
    {
        return $this->json('POST', '/v1/broadcasts/' . self::id($broadcastId) . '/test', body: $params);
    }

    /**
     * The broadcast's emails and their status.
     *
     * @param array<string, string|int|null> $params `status`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listRecipients(string $broadcastId, array $params = []): array
    {
        return $this->json('GET', '/v1/broadcasts/' . self::id($broadcastId) . '/recipients', $params);
    }

    /**
     * `GET /v1/broadcasts/{id}/recipients/export.csv`: every email of the broadcast as CSV text, with when it was
     * delivered, first opened and first clicked.
     */
    public function exportRecipientsCsv(string $broadcastId): string
    {
        return ($this->request)('GET', '/v1/broadcasts/' . self::id($broadcastId) . '/recipients/export.csv', raw: true);
    }
}
