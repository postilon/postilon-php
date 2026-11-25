<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Suppressions extends BaseResource
{
    /**
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/suppressions', $params);
    }

    /**
     * `email_address`, with optional `reason` (default `manual`) and `stream` (left out: every stream).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/suppressions', body: $params);
    }

    /**
     * Removes a suppression (`sup_…`), so the address can be sent to again.
     *
     * @return array<string, mixed>
     */
    public function delete(string $suppressionId): array
    {
        return $this->json('DELETE', '/v1/suppressions/' . self::id($suppressionId));
    }
}
