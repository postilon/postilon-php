<?php

declare(strict_types=1);

namespace Postilon\Resources;

/**
 * Rules that forward received email (https://postilon.com/docs/inbound#forwarding). Changing them
 * needs a live key.
 */
final class ForwardingRules extends BaseResource
{
    /**
     * `recipient` (an address on an inbound domain, or `*@reply.acme.com` for every address there),
     * `forward_to` (an address or up to 5), `from_contains` and `subject_contains` (only emails whose
     * sender or subject contains the text) and `enabled` (default `true`).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/forwarding-rules', body: $params);
    }

    /**
     * Every rule, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/forwarding-rules');
    }

    /** @return array<string, mixed> */
    public function get(string $ruleId): array
    {
        return $this->json('GET', '/v1/forwarding-rules/' . self::id($ruleId));
    }

    /**
     * Changes `from_contains`, `subject_contains`, `forward_to` or `enabled`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $ruleId, array $params): array
    {
        return $this->json('PATCH', '/v1/forwarding-rules/' . self::id($ruleId), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $ruleId): array
    {
        return $this->json('DELETE', '/v1/forwarding-rules/' . self::id($ruleId));
    }
}
