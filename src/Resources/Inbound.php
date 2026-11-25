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
}
