<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Email received on an inbound domain (https://postilon.com/docs/inbound). */
final class Inbound extends BaseResource
{
    /**
     * `GET /v1/inbound`, newest first; `q` searches the subject, sender and recipient.
     *
     * @param array<string, string|int|null> $params `q`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/inbound', $params);
    }

    /**
     * `GET /v1/inbound/{id}`, with its headers.
     *
     * @return array<string, mixed>
     */
    public function get(string $inboundId): array
    {
        return $this->json('GET', '/v1/inbound/' . self::id($inboundId));
    }

    /** Attachment `$index` (from 0, as in `attachments`), as a binary string. */
    public function attachment(string $inboundId, int $index): string
    {
        return ($this->request)('GET', '/v1/inbound/' . self::id($inboundId) . "/attachments/$index", raw: true);
    }

    /** The message as received (RFC 5322). */
    public function raw(string $inboundId): string
    {
        return ($this->request)('GET', '/v1/inbound/' . self::id($inboundId) . '/raw', raw: true);
    }

    /**
     * `POST /v1/inbound/{id}/forward`: sends the email on, with its attachments, to `to` (an address
     * or a list); answers go to its sender. `from` is an address on a verified domain; by default
     * the address that received the email, under its sender's name. Needs a live key.
     * `$idempotencyKey` is sent as the `Idempotency-Key` header.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function forward(string $inboundId, array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', '/v1/inbound/' . self::id($inboundId) . '/forward', body: $params, idempotencyKey: $idempotencyKey);
    }
}
