<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Templates extends BaseResource
{
    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/templates', body: $params);
    }

    /**
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/templates', $params);
    }

    /** @return array<string, mixed> */
    public function get(string $templateId): array
    {
        return $this->json('GET', '/v1/templates/' . self::id($templateId));
    }

    /**
     * Fields left out (or empty) keep their current value.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $templateId, array $params): array
    {
        return $this->json('PATCH', '/v1/templates/' . self::id($templateId), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $templateId): array
    {
        return $this->json('DELETE', '/v1/templates/' . self::id($templateId));
    }
}
