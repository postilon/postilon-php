<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** The workspace's credits. Credits are bought in the dashboard. */
final class Credits extends BaseResource
{
    /**
     * `GET /v1/credits`: `plan` (its `id`, `emails`, `used`, `resets_at`), `credit_balance`, `next_expiry` (`at` and `credits`, or null),
     * `live_sent_24h` (live recipients in the last 24 hours) and `monthly_usage`. Takes `tz`
     * (an IANA time zone for the months).
     *
     * @param array<string, string|null> $params
     * @return array<string, mixed>
     */
    public function get(array $params = []): array
    {
        return $this->json('GET', '/v1/credits', $params);
    }

    /**
     * `GET /v1/credits/ledger`: every change of the balance, newest first.
     *
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listLedger(array $params = []): array
    {
        return $this->json('GET', '/v1/credits/ledger', $params);
    }
}
