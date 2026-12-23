<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Analytics extends BaseResource
{
    /**
     * `GET /v1/analytics`: the workspace's emails per day, with `series`, `totals`, `rates`,
     * `domains`, `providers` (per mailbox provider), `tags`, `templates`, `links` (clicks per link)
     * and `bounces`. Takes `days` (default 30, at most 366) or `from` and `to`
     * (`YYYY-MM-DD`), `tz` (an IANA time zone), and the filters `status`, `source`, `stream`,
     * `domain`, `tag` (`name:value`, or a name) and `template_id`.
     *
     * @param array<string, string|int|null> $params
     * @return array<string, mixed>
     */
    public function get(array $params = []): array
    {
        return $this->json('GET', '/v1/analytics', $params);
    }
}
