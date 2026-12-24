<?php

declare(strict_types=1);

namespace Postilon\Resources;

/**
 * The people broadcasts go to (https://postilon.com/docs/audience). A contact is named by its ID
 * or its email address.
 */
final class Contacts extends BaseResource
{
    /**
     * `email`, with optional `first_name`, `last_name`, `language`, `unsubscribed`, `properties`,
     * `segments` (`[['id' => 'seg_…']]`) and `topics` (`[['id' => 'top_…', 'subscription' => 'opt_in']]`).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/contacts', body: $params);
    }

    /**
     * Newest first; `q` searches the address and names, `segment_id` keeps one segment's contacts.
     *
     * @param array<string, string|int|null> $params `q`, `segment_id`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/contacts', $params);
    }

    /** `GET /v1/contacts/export.csv`: every contact as CSV text, oldest first, with one column per property. */
    public function exportCsv(): string
    {
        return ($this->request)('GET', '/v1/contacts/export.csv', raw: true);
    }

    /** @return array<string, mixed> */
    public function get(string $contact): array
    {
        return $this->json('GET', '/v1/contacts/' . self::id($contact));
    }

    /**
     * Changes only the fields given; `properties` are merged, and a `null` value removes one.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $contact, array $params): array
    {
        return $this->json('PATCH', '/v1/contacts/' . self::id($contact), body: $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $contact): array
    {
        return $this->json('DELETE', '/v1/contacts/' . self::id($contact));
    }

    /**
     * The contact's segments.
     *
     * @return array<string, mixed>
     */
    public function listSegments(string $contact): array
    {
        return $this->json('GET', '/v1/contacts/' . self::id($contact) . '/segments');
    }

    /** @return array<string, mixed> */
    public function addToSegment(string $contact, string $segmentId): array
    {
        return $this->json('POST', '/v1/contacts/' . self::id($contact) . '/segments/' . self::id($segmentId));
    }

    /** @return array<string, mixed> */
    public function removeFromSegment(string $contact, string $segmentId): array
    {
        return $this->json('DELETE', '/v1/contacts/' . self::id($contact) . '/segments/' . self::id($segmentId));
    }

    /**
     * The contact's subscription to every topic.
     *
     * @return array<string, mixed>
     */
    public function listTopics(string $contact): array
    {
        return $this->json('GET', '/v1/contacts/' . self::id($contact) . '/topics');
    }

    /**
     * The changes of the contact's subscriptions, newest first: when and how it opted in or out.
     *
     * @param array<string, mixed> $params `limit`, `offset`
     * @return array<string, mixed>
     */
    public function listConsents(string $contact, array $params = []): array
    {
        return $this->json('GET', '/v1/contacts/' . self::id($contact) . '/consents', $params);
    }

    /**
     * `['topics' => [['id' => 'top_…', 'subscription' => 'opt_in' or 'opt_out']]]`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateTopics(string $contact, array $params): array
    {
        return $this->json('PATCH', '/v1/contacts/' . self::id($contact) . '/topics', body: $params);
    }

    /**
     * `POST /v1/contacts/imports`: imports a CSV with a header row, all or nothing. `$params` takes
     * `column_map`, `on_conflict` (`upsert` or `skip`), `segments` and `topics`; arrays are sent as
     * JSON.
     *
     * ```php
     * $postilon->contacts->import(file_get_contents('contacts.csv'), ['segments' => [['id' => 'seg_…']]]);
     * ```
     *
     * @param string $csv The file's content.
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function import(string $csv, array $params = [], string $filename = 'contacts.csv'): array
    {
        $boundary = 'postilon-' . bin2hex(random_bytes(16));
        $body = '';
        foreach ($params as $name => $value) {
            if ($value === null) {
                continue;
            }
            if (is_array($value)) {
                $value = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
        }
        $filename = addcslashes(str_replace(["\r", "\n"], ' ', $filename), '"\\');
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"file\"; filename=\"$filename\"\r\n"
            . "Content-Type: text/csv\r\n\r\n$csv\r\n--$boundary--\r\n";
        return ($this->request)('POST', '/v1/contacts/imports', body: $body, contentType: "multipart/form-data; boundary=$boundary");
    }

    /**
     * Recent imports.
     *
     * @return array<string, mixed>
     */
    public function listImports(): array
    {
        return $this->json('GET', '/v1/contacts/imports');
    }

    /** @return array<string, mixed> */
    public function getImport(string $importId): array
    {
        return $this->json('GET', '/v1/contacts/imports/' . self::id($importId));
    }
}
