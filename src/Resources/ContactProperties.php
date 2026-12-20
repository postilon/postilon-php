<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** The workspace's own contact fields (https://postilon.com/docs/audience#properties). */
final class ContactProperties extends BaseResource
{
    /**
     * `key` (letters, digits and underscores), `type` (`string`, `number` or `boolean`) and an
     * optional `fallback_value`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/contact-properties', body: $params);
    }

    /**
     * Every property, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/contact-properties');
    }

    /** @return array<string, mixed> */
    public function get(string $propertyId): array
    {
        return $this->json('GET', '/v1/contact-properties/' . self::id($propertyId));
    }

    /**
     * Changes the `fallback_value`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $propertyId, array $params): array
    {
        return $this->json('PATCH', '/v1/contact-properties/' . self::id($propertyId), body: $params);
    }

    /**
     * Deletes the property and every contact's value for it.
     *
     * @return array<string, mixed>
     */
    public function delete(string $propertyId): array
    {
        return $this->json('DELETE', '/v1/contact-properties/' . self::id($propertyId));
    }
}
