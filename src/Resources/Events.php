<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Custom events that start automations (https://postilon.com/docs/automations). An event is named by its ID or name. */
final class Events extends BaseResource
{
    /**
     * `POST /v1/events/send`: `event`, `email` or `contact_id`, and `payload`; every active
     * automation triggered by the event starts a run. `$idempotencyKey` is sent as the
     * `Idempotency-Key` header: for 24 hours, the same key for the same event and contact starts
     * nothing more.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', '/v1/events/send', body: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * Adds an event: `name`, with an optional `schema`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/events', body: $params);
    }

    /**
     * Every event, with `received_30d` and `last_received_at`, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/events');
    }

    /** @return array<string, mixed> */
    public function get(string $event): array
    {
        return $this->json('GET', '/v1/events/' . self::id($event));
    }

    /**
     * Replaces the event's `schema`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $event, array $params): array
    {
        return $this->json('PATCH', '/v1/events/' . self::id($event), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $event): array
    {
        return $this->json('DELETE', '/v1/events/' . self::id($event));
    }
}
