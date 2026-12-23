<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Signup forms that add people to the Audience (https://postilon.com/docs/forms). */
final class Forms extends BaseResource
{
    /**
     * `name`, and for example `title`, `fields` (each with `key`, `label` and `required`),
     * `segment_ids`, `topic_ids`, and `confirmation` with the `from` of the double opt-in email,
     * which is on unless `double_opt_in` is `false`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/forms', body: $params);
    }

    /**
     * Every form, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/forms');
    }

    /** @return array<string, mixed> */
    public function get(string $formId): array
    {
        return $this->json('GET', '/v1/forms/' . self::id($formId));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $formId, array $params): array
    {
        return $this->json('PATCH', '/v1/forms/' . self::id($formId), body: $params);
    }

    /**
     * Deletes the form and its signups; the contacts stay.
     *
     * @return array<string, mixed>
     */
    public function delete(string $formId): array
    {
        return $this->json('DELETE', '/v1/forms/' . self::id($formId));
    }

    /**
     * Who signed up, newest first: one entry per email address.
     *
     * @param array<string, string|int|null> $params `status` (`pending` or `confirmed`), `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listSubmissions(string $formId, array $params = []): array
    {
        return $this->json('GET', '/v1/forms/' . self::id($formId) . '/submissions', $params);
    }
}
