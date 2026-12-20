<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Groups of contacts that broadcasts go to (https://postilon.com/docs/audience#segments). */
final class Segments extends BaseResource
{
    /**
     * `['name' => …]`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/segments', body: $params);
    }

    /**
     * Every segment, with its `contact_count`, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/segments');
    }

    /** @return array<string, mixed> */
    public function get(string $segmentId): array
    {
        return $this->json('GET', '/v1/segments/' . self::id($segmentId));
    }

    /**
     * Renames the segment.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $segmentId, array $params): array
    {
        return $this->json('PATCH', '/v1/segments/' . self::id($segmentId), body: $params);
    }

    /**
     * Deletes the segment; its contacts stay.
     *
     * @return array<string, mixed>
     */
    public function delete(string $segmentId): array
    {
        return $this->json('DELETE', '/v1/segments/' . self::id($segmentId));
    }

    /**
     * The segment's contacts, newest first.
     *
     * @param array<string, string|int|null> $params `q`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listContacts(string $segmentId, array $params = []): array
    {
        return $this->json('GET', '/v1/segments/' . self::id($segmentId) . '/contacts', $params);
    }
}
