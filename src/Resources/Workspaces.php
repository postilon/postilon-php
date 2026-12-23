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

    /**
     * `GET /v1/workspaces/audit-log`: who changed what, and who signed in, newest first; kept for a
     * year. Needs a key with the scope `custom` and the permission `audit_log: read`, which an Owner
     * or Admin makes in the dashboard.
     *
     * @param array<string, string|int|null> $params `type` (the part of the action before the dot),
     *     `actor` (a user ID, or `api`), `days` (1, 7, 30, 90 or 365), `from`, `to`, `tz`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listAuditLog(array $params = []): array
    {
        return $this->json('GET', '/v1/workspaces/audit-log', $params);
    }
}
