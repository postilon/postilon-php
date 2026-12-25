<?php

declare(strict_types=1);

namespace Postilon\Resources;

use Postilon\Webhook;

final class Webhooks extends BaseResource
{
    /**
     * The response's `signing_secret` is the key for `verifySignature`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/webhooks', body: $params);
    }

    /**
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/webhooks', $params);
    }

    /** @return array<string, mixed> */
    public function get(string $webhookId): array
    {
        return $this->json('GET', '/v1/webhooks/' . self::id($webhookId));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $webhookId, array $params): array
    {
        return $this->json('PATCH', '/v1/webhooks/' . self::id($webhookId), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $webhookId): array
    {
        return $this->json('DELETE', '/v1/webhooks/' . self::id($webhookId));
    }

    /**
     * Gives the endpoint a new `signing_secret`. The old one signs too for `keep_old_hours` (0 to 24, 24
     * by default), so you can put the new one in place without refusing a request.
     *
     * @param array<string, int> $params
     * @return array<string, mixed>
     */
    public function rotateSecret(string $webhookId, array $params = []): array
    {
        return $this->json('POST', '/v1/webhooks/' . self::id($webhookId) . '/rotate-secret', body: $params ?: null);
    }

    /**
     * Sends a `webhook.test` event to the endpoint.
     *
     * @return array<string, mixed>
     */
    public function test(string $webhookId): array
    {
        return $this->json('POST', '/v1/webhooks/' . self::id($webhookId) . '/test');
    }

    /**
     * `GET /v1/webhooks/events`: the event types an endpoint can subscribe to.
     *
     * @return array<string, mixed>
     */
    public function listEventTypes(): array
    {
        return $this->json('GET', '/v1/webhooks/events');
    }

    /**
     * Recent deliveries, optionally of one endpoint (`webhook_id`) or with one `status`.
     *
     * @param array<string, string|int|null> $params `webhook_id`, `status` (`pending`, `delivered` or `failed`), `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listDeliveries(array $params = []): array
    {
        return $this->json('GET', '/v1/webhooks/deliveries', $params);
    }

    /**
     * Queues the endpoint's failed deliveries again, the oldest first and at most 10,000 in one call;
     * `queued` in the answer says how many. Test events stay failed.
     *
     * @return array<string, mixed>
     */
    public function replayFailed(string $webhookId): array
    {
        return $this->json('POST', '/v1/webhooks/' . self::id($webhookId) . '/replay-failed');
    }

    /**
     * Sends a delivery again, as a new delivery.
     *
     * @return array<string, mixed>
     */
    public function replayDelivery(string $deliveryId): array
    {
        return $this->json('POST', '/v1/webhooks/deliveries/' . self::id($deliveryId) . '/replay');
    }

    /** Same as `Postilon\Webhook::verifySignature`. */
    public function verifySignature(string $rawBody, ?string $header, string $secret, int $toleranceSeconds = 300): bool
    {
        return Webhook::verifySignature($rawBody, $header, $secret, $toleranceSeconds);
    }
}
