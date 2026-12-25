<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** The marketing plan's usage, and the settings broadcasts share. */
final class Marketing extends BaseResource
{
    /**
     * Contacts, segments and broadcast emails this month against the plan,
     * `automation_runs_this_month`, `card_saved` and `available`.
     *
     * @return array<string, mixed>
     */
    public function usage(): array
    {
        return $this->json('GET', '/v1/marketing/usage');
    }

    /**
     * The postal address broadcasts show (`postal_address`), and the most marketing emails a contact
     * gets (`contact_limit`, `null` for no limit).
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return $this->json('GET', '/v1/marketing/settings');
    }

    /**
     * `['postal_address' => …, 'contact_limit' => ['emails' => 3, 'days' => 7]]`; one left out stays as it is.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateSettings(array $params): array
    {
        return $this->json('PUT', '/v1/marketing/settings', body: $params);
    }
}
