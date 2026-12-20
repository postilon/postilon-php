<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Workspaces extends BaseResource
{
    /**
     * `GET /v1/workspaces/usage`: `domains`, `domains_limit` (`-1` for no limit),
     * `api_rate_limit` (requests per second), `members` and `invited`.
     *
     * @return array<string, mixed>
     */
    public function usage(): array
    {
        return $this->json('GET', '/v1/workspaces/usage');
    }
}
