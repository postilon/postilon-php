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
     * `links` at which the owner of the domain approves adding its missing DNS records, when its DNS is
     * at Cloudflare; `supported` is false otherwise.
     *
     * @return array<string, mixed>
     */
    public function getConnectLink(string $domainId): array
    {
        return $this->json('GET', '/v1/domains/' . self::id($domainId) . '/connect-link');
    }

    /** The records DNS does not have yet as a zone file (BIND's format), to import at a DNS provider. */
    public function getZoneFile(string $domainId): string
    {
        return ($this->request)('GET', '/v1/domains/' . self::id($domainId) . '/zone-file', raw: true);
    }

    /**
     * `GET /v1/domains/{id}/dmarc`: what mail providers reported about the mail sent in the domain's
     * name, by sender, and its DMARC record. Takes `days`: 7, 30 (the default) or 90.
     *
     * @param array{days?: int} $params
     * @return array<string, mixed>
     */
    public function getDmarcReport(string $domainId, array $params = []): array
    {
        return $this->json('GET', '/v1/domains/' . self::id($domainId) . '/dmarc', $params);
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

    /**
     * `GET /v1/domains/{id}/tracking`: the custom tracking subdomain, with `hostname`, `status`
     * (`pending`, `active` or `failed`), `record` (the CNAME to add) and `error`.
     *
     * @return array<string, mixed>
     */
    public function getTracking(string $domainId): array
    {
        return $this->json('GET', '/v1/domains/' . self::id($domainId) . '/tracking');
    }

    /**
     * `PUT /v1/domains/{id}/tracking`: sets the tracking subdomain, such as `['subdomain' => 'links']`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function setTracking(string $domainId, array $params): array
    {
        return $this->json('PUT', '/v1/domains/' . self::id($domainId) . '/tracking', body: $params);
    }

    /**
     * Checks the tracking subdomain's CNAME again now.
     *
     * @return array<string, mixed>
     */
    public function verifyTracking(string $domainId): array
    {
        return $this->json('POST', '/v1/domains/' . self::id($domainId) . '/tracking/verify');
    }

    /** @return array<string, mixed> */
    public function deleteTracking(string $domainId): array
    {
        return $this->json('DELETE', '/v1/domains/' . self::id($domainId) . '/tracking');
    }
}
