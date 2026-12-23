<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** Emails sent on their own when an event, segment or property change starts a run (https://postilon.com/docs/automations). */
final class Automations extends BaseResource
{
    /**
     * Creates a draft: `name`, `trigger` and `steps`; with `status` `active`, it is activated too.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/automations', body: $params);
    }

    /**
     * Newest first, without step content.
     *
     * @param array<string, string|int|null> $params `status`, `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/automations', $params);
    }

    /**
     * With `stats` of its runs and emails.
     *
     * @return array<string, mixed>
     */
    public function get(string $automationId): array
    {
        return $this->json('GET', '/v1/automations/' . self::id($automationId));
    }

    /**
     * Changes a draft or paused automation; of an active one, only `name`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $automationId, array $params): array
    {
        return $this->json('PATCH', '/v1/automations/' . self::id($automationId), body: $params);
    }

    /**
     * Deletes the automation and its runs.
     *
     * @return array<string, mixed>
     */
    public function delete(string $automationId): array
    {
        return $this->json('DELETE', '/v1/automations/' . self::id($automationId));
    }

    /**
     * Copies the automation, without its runs, into a new draft named "<name> (copy)".
     *
     * @return array<string, mixed>
     */
    public function duplicate(string $automationId): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/duplicate');
    }

    /**
     * Checks the automation and turns it on.
     *
     * @return array<string, mixed>
     */
    public function activate(string $automationId): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/activate');
    }

    /**
     * Stops new runs; runs in progress wait.
     *
     * @return array<string, mixed>
     */
    public function pause(string $automationId): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/pause');
    }

    /**
     * Sends a `send_email` step, in any branch, as a test to up to 5 addresses:
     * `['to' => ['you@acme.com'], 'payload' => ['plan' => 'free']]`, `payload` filling `{{ event.* }}`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function testStep(string $automationId, string $stepKey, array $params): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/steps/' . self::id($stepKey) . '/test', body: $params);
    }

    /**
     * The automation's runs, newest first.
     *
     * @param array<string, string|int|null> $params `status` (comma-separated, such as `running,failed`), `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function listRuns(string $automationId, array $params = []): array
    {
        return $this->json('GET', '/v1/automations/' . self::id($automationId) . '/runs', $params);
    }

    /**
     * One run, with the steps it went through.
     *
     * @return array<string, mixed>
     */
    public function getRun(string $automationId, string $runId): array
    {
        return $this->json('GET', '/v1/automations/' . self::id($automationId) . '/runs/' . self::id($runId));
    }

    /**
     * Cancels a running or `quota_exceeded` run.
     *
     * @return array<string, mixed>
     */
    public function cancelRun(string $automationId, string $runId): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/runs/' . self::id($runId) . '/cancel');
    }

    /**
     * Retries a run without sending the event again; the automation must be active. A `failed` run is
     * retried once, within 30 days, if it sent no email, as a new run from the trigger (`retry_of`); a
     * `quota_exceeded` run goes on at once (402 `card_required`, or 429 `marketing_limit_reached` while
     * what held it is there). Returns the run that goes on. It can send real email.
     *
     * @return array<string, mixed>
     */
    public function retryRun(string $automationId, string $runId): array
    {
        return $this->json('POST', '/v1/automations/' . self::id($automationId) . '/runs/' . self::id($runId) . '/retry');
    }
}
