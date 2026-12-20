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
     * Changes the draft; emails keep using the published version until `publish`. Fields left out
     * (or empty) keep their current value; `variables` replaces the list (`[]` clears it).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $templateId, array $params): array
    {
        return $this->json('PATCH', '/v1/templates/' . self::id($templateId), body: $params);
    }

    /**
     * Publishes the draft: emails sent from then on use it.
     *
     * @return array<string, mixed>
     */
    public function publish(string $templateId): array
    {
        return $this->json('POST', '/v1/templates/' . self::id($templateId) . '/publish');
    }

    /**
     * Copies the draft into a new draft template named "<name> (copy)".
     *
     * @return array<string, mixed>
     */
    public function duplicate(string $templateId): array
    {
        return $this->json('POST', '/v1/templates/' . self::id($templateId) . '/duplicate');
    }

    /** @return array<string, mixed> */
    public function delete(string $templateId): array
    {
        return $this->json('DELETE', '/v1/templates/' . self::id($templateId));
    }
}
