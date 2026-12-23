<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Groups of contacts that broadcasts go to (https://postilon.com/docs/audience#segments). */
final class Segments extends BaseResource
{
    /**
     * `['name' => …]`, and `conditions` for a dynamic segment, which holds the contacts that meet them:
     * `['type' => 'rule', 'field' => 'contact.properties.plan', 'operator' => 'eq', 'value' => 'pro']`.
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
     * How many contacts meet `$conditions` now (`contact_count`), without creating a segment.
     *
     * @param array<string, mixed> $conditions
     * @return array<string, mixed>
     */
    public function preview(array $conditions): array
    {
        return $this->json('POST', '/v1/segments/preview', body: ['conditions' => $conditions]);
    }

    /**
     * Renames the segment, or replaces a dynamic segment's `conditions`.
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
