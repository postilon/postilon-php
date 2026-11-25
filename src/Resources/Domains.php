<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Domains extends BaseResource
{
    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/domains', body: $params);
    }

    /**
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/domains', $params);
    }

    /** @return array<string, mixed> */
    public function get(string $domainId): array
    {
        return $this->json('GET', '/v1/domains/' . self::id($domainId));
    }

    /**
     * Checks the domain's DNS records now.
     *
     * @return array<string, mixed>
     */
    public function verify(string $domainId): array
    {
        return $this->json('POST', '/v1/domains/' . self::id($domainId) . '/verify');
    }

    /**
     * Turns open or click tracking on or off, or inbound email (`inbound_domain`, `''` for off).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $domainId, array $params): array
    {
        return $this->json('PATCH', '/v1/domains/' . self::id($domainId), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $domainId): array
    {
        return $this->json('DELETE', '/v1/domains/' . self::id($domainId));
    }
}
