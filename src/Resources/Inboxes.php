<?php

declare(strict_types=1);

namespace Postilon\Resources;

/**
 * Mailboxes on an inbound domain, with threads to read, label and answer
 * (https://postilon.com/docs/inboxes). `$inboxId` is the inbox's ID (`ibx_…`) or its address.
 */
final class Inboxes extends BaseResource
{
    /**
     * `email_address` (on an inbound domain), with optional `name` and `from_name`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->json('POST', '/v1/inboxes', body: $params);
    }

    /**
     * Every inbox, newest first, in one list.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->json('GET', '/v1/inboxes');
    }

    /** @return array<string, mixed> */
    public function get(string $inboxId): array
    {
        return $this->json('GET', '/v1/inboxes/' . self::id($inboxId));
    }

    /**
     * Changes `name` or `from_name` (`''` removes it).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $inboxId, array $params): array
    {
        return $this->json('PATCH', '/v1/inboxes/' . self::id($inboxId), body: $params);
    }

    /**
     * Deletes the inbox with its threads and labels.
     *
     * @return array<string, mixed>
     */
    public function delete(string $inboxId): array
    {
        return $this->json('DELETE', '/v1/inboxes/' . self::id($inboxId));
    }

    /**
     * `POST /v1/inboxes/{inbox_id}/emails`: sends a new email from the inbox, starting a thread:
     * `to`, `cc`, `bcc`, `subject`, `html` or `text`, `attachments`. Needs a live key.
     * `$idempotencyKey` is sent as the `Idempotency-Key` header.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function send(string $inboxId, array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', '/v1/inboxes/' . self::id($inboxId) . '/emails', body: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * Threads, most recently active first. Takes `folders` (comma-separated, default `inbox`),
     * `labels` (comma-separated label IDs), `read` (`true` or `false`), `q`, `limit` and `offset`.
     *
     * @param array<string, string|int|bool|null> $params
     * @return array<string, mixed>
     */
    public function listThreads(string $inboxId, array $params = []): array
    {
        return $this->json('GET', '/v1/inboxes/' . self::id($inboxId) . '/threads', $params);
    }

    /**
     * Like `listThreads`, with the search in `query`: it matches the subject, the addresses and the
     * text of the messages.
     *
     * @param array<string, string|int|bool|null> $params
     * @return array<string, mixed>
     */
    public function searchThreads(string $inboxId, array $params): array
    {
        return $this->json('GET', '/v1/inboxes/' . self::id($inboxId) . '/threads/search', $params);
    }

    /** @return array<string, mixed> */
    public function getThread(string $inboxId, string $threadId): array
    {
        return $this->json('GET', self::thread($inboxId, $threadId));
    }

    /**
     * Marks it read or unread with `read`, or moves it with `folder` (`inbox`, `archive`, `spam` or
     * `trash`).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateThread(string $inboxId, string $threadId, array $params): array
    {
        return $this->json('PATCH', self::thread($inboxId, $threadId), body: $params);
    }

    /**
     * Moves the thread to the trash.
     *
     * @return array<string, mixed>
     */
    public function deleteThread(string $inboxId, string $threadId): array
    {
        return $this->json('DELETE', self::thread($inboxId, $threadId));
    }

    /**
     * The thread's messages, oldest first, with their content.
     *
     * @return array<string, mixed>
     */
    public function listThreadEmails(string $inboxId, string $threadId): array
    {
        return $this->json('GET', self::thread($inboxId, $threadId) . '/emails');
    }

    /** @return array<string, mixed> */
    public function getThreadEmail(string $inboxId, string $threadId, string $emailId): array
    {
        return $this->json('GET', self::thread($inboxId, $threadId) . '/emails/' . self::id($emailId));
    }

    /**
     * Replies to a message of the thread: `html` or `text`, and optionally `subject`, `cc`, `bcc`,
     * `reply_all` and `attachments`. Needs a live key. `$idempotencyKey` is sent as the
     * `Idempotency-Key` header.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function reply(string $inboxId, string $threadId, string $emailId, array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', self::thread($inboxId, $threadId) . '/emails/' . self::id($emailId) . '/reply', body: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * Adds labels to the thread: `['labels' => ['lbl_…']]`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function addThreadLabels(string $inboxId, string $threadId, array $params): array
    {
        return $this->json('POST', self::thread($inboxId, $threadId) . '/labels', body: $params);
    }

    /**
     * Replaces the thread's labels: `['labels' => ['lbl_…']]` (`[]` clears them).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function setThreadLabels(string $inboxId, string $threadId, array $params): array
    {
        return $this->json('PUT', self::thread($inboxId, $threadId) . '/labels', body: $params);
    }

    /** @return array<string, mixed> */
    public function removeThreadLabel(string $inboxId, string $threadId, string $labelId): array
    {
        return $this->json('DELETE', self::thread($inboxId, $threadId) . '/labels/' . self::id($labelId));
    }

    /**
     * The inbox's labels, oldest first, in one list.
     *
     * @return array<string, mixed>
     */
    public function listLabels(string $inboxId): array
    {
        return $this->json('GET', '/v1/inboxes/' . self::id($inboxId) . '/labels');
    }

    /**
     * `name`, and `color` as `#RRGGBB` (picked for you when left out).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function createLabel(string $inboxId, array $params): array
    {
        return $this->json('POST', '/v1/inboxes/' . self::id($inboxId) . '/labels', body: $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateLabel(string $inboxId, string $labelId, array $params): array
    {
        return $this->json('PATCH', '/v1/inboxes/' . self::id($inboxId) . '/labels/' . self::id($labelId), body: $params);
    }

    /**
     * Deletes the label; it leaves every thread.
     *
     * @return array<string, mixed>
     */
    public function deleteLabel(string $inboxId, string $labelId): array
    {
        return $this->json('DELETE', '/v1/inboxes/' . self::id($inboxId) . '/labels/' . self::id($labelId));
    }

    private static function thread(string $inboxId, string $threadId): string
    {
        return '/v1/inboxes/' . self::id($inboxId) . '/threads/' . self::id($threadId);
    }
}
