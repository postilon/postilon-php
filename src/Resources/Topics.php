<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** The kinds of email contacts subscribe to or leave (https://postilon.com/docs/audience#topics). */
final class Topics extends BaseResource
{
    /**
     * `name`, `description`, `default_subscription` (`opt_in` or `opt_out`, cannot change later)
     * and `visibility` (`public` or `private`).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/topics', body: $params);
    }

    /**
     * Every topic, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/topics');
    }

    /** @return array<string, mixed> */
    public function get(string $topicId): array
    {
        return $this->json('GET', '/v1/topics/' . self::id($topicId));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $topicId, array $params): array
    {
        return $this->json('PATCH', '/v1/topics/' . self::id($topicId), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $topicId): array
    {
        return $this->json('DELETE', '/v1/topics/' . self::id($topicId));
    }
}
