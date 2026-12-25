<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Suppressions extends BaseResource
{
    /**
     * @param array<string, string|int|null> $params `q` (addresses that contain a text), `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/suppressions', $params);
    }

    /**
     * `email_address`, with optional `reason` (default `manual`) and `stream` (left out: every stream).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/suppressions', body: $params);
    }

    /**
     * `POST /v1/suppressions/import`: adds the addresses of a CSV, all or nothing. Of its columns, `email`
     * is needed, and `reason` and `stream` are read; a file with only addresses, one on each line, needs
     * no header row. `$params` takes `reason` (default `manual`) and `stream`, for rows that have none.
     * Addresses already on the list stay as they are, and no `suppression.added` events are sent.
     *
     * @param string $csv The file's content.
     * @param array<string, string|null> $params
     * @return array<string, mixed>
     */
    public function import(string $csv, array $params = [], string $filename = 'suppressions.csv'): array
    {
        return $this->importCsv('/v1/suppressions/import', $csv, $params, $filename);
    }

    /** `GET /v1/suppressions/export.csv`: every suppression as CSV text, oldest first, with the columns an import reads. */
    public function exportCsv(): string
    {
        return ($this->request)('GET', '/v1/suppressions/export.csv', raw: true);
    }

    /**
     * Removes a suppression (`sup_…`), so the address can be sent to again.
     *
     * @return array<string, mixed>
     */
    public function delete(string $suppressionId): array
    {
        return $this->json('DELETE', '/v1/suppressions/' . self::id($suppressionId));
    }
}
