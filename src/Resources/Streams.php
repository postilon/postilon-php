<?php

declare(strict_types=1);

namespace Postilon\Resources;

/**
 * Sending streams keep kinds of email apart, such as receipts and password resets, each with its
 * own suppressions. `transactional` is the default stream and cannot be changed or deleted.
 */
final class Streams extends BaseResource
{
    /**
     * Every stream, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/streams');
    }

    /**
     * `name` is 1 to 32 lowercase letters, digits or hyphens; `description` is optional.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/streams', body: $params);
    }

    /** @return array<string, mixed> */
    public function get(string $name): array
    {
        return $this->json('GET', '/v1/streams/' . self::id($name));
    }

    /**
     * Changes the `description`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $name, array $params): array
    {
        return $this->json('PATCH', '/v1/streams/' . self::id($name), body: $params);
    }

    /**
     * Fails with `409 stream_in_use` while an active API key sends in the stream.
     *
     * @return array<string, mixed>
     */
    public function delete(string $name): array
    {
        return $this->json('DELETE', '/v1/streams/' . self::id($name));
    }
}
