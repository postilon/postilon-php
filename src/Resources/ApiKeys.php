<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** API keys of the workspace. A key cannot create one that may do more than itself. */
final class ApiKeys extends BaseResource
{
    /**
     * `POST /v1/api-keys`: `name`, and optionally `scope` (`full_access`, `sending_access`, or
     * `custom` with `permissions` such as `['emails' => 'write', 'domains' => 'read']`),
     * `environment` (`live` or `test`), `expires_in_days`, `domain_id`, `stream` and `ip_allowlist`
     * (the IPv4 addresses or CIDR ranges it works from). Returns `api_key` and `token`, the key itself, shown only this once.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/api-keys', body: $params);
    }

    /**
     * Keys without their secret.
     *
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/api-keys', $params);
    }

    /**
     * Stops the key until it is resumed.
     *
     * @return array<string, mixed>
     */
    public function pause(string $apiKeyId): array
    {
        return $this->json('POST', '/v1/api-keys/' . self::id($apiKeyId) . '/pause');
    }

    /**
     * Lets a paused key work again. A restricted key cannot resume one that may do more.
     *
     * @return array<string, mixed>
     */
    public function resume(string $apiKeyId): array
    {
        return $this->json('POST', '/v1/api-keys/' . self::id($apiKeyId) . '/resume');
    }

    /**
     * Stops the key at once, for good; it stays listed as `revoked`.
     *
     * @return array<string, mixed>
     */
    public function revoke(string $apiKeyId): array
    {
        return $this->json('POST', '/v1/api-keys/' . self::id($apiKeyId) . '/revoke');
    }

    /** @return array<string, mixed> */
    public function delete(string $apiKeyId): array
    {
        return $this->json('DELETE', '/v1/api-keys/' . self::id($apiKeyId));
    }
}
