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
     * `labels` (comma-separated label IDs), `read` (`true` or `false`), `assignee` (a member's email
     * address, or `none`), `q`, `limit` and `offset`.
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
     * Marks it read or unread with `read`, moves it with `folder` (`inbox`, `archive`, `spam` or
     * `trash`), or assigns it with `assignee_email` (an active member's; `null` for nobody).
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
     * Sends a message of the thread on, with its attachments: `to`, and optionally `cc`, `bcc`,
     * `subject`, a note in `html` or `text`, and more `attachments`. Needs a live key.
     * `$idempotencyKey` is sent as the `Idempotency-Key` header.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function forward(string $inboxId, string $threadId, string $emailId, array $params, ?string $idempotencyKey = null): array
    {
        return $this->json('POST', self::thread($inboxId, $threadId) . '/emails/' . self::id($emailId) . '/forward', body: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * Saves an email to send later: `to`, `cc`, `bcc`, `subject`, `html` or `text`. With `thread_id`
     * and `reply_to_email_id` it answers that message, `reply_all` too; a message has one draft at a
     * time, so asking for a second returns the first.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function createDraft(string $inboxId, array $params): array
    {
        return $this->json('POST', '/v1/inboxes/' . self::id($inboxId) . '/drafts', body: $params);
    }

    /**
     * Drafts, last changed first. Takes `thread_id`, `limit` and `offset`.
     *
     * @param array<string, string|int|bool|null> $params
     * @return array<string, mixed>
     */
    public function listDrafts(string $inboxId, array $params = []): array
    {
        return $this->json('GET', '/v1/inboxes/' . self::id($inboxId) . '/drafts', $params);
    }

    /** @return array<string, mixed> */
    public function getDraft(string $inboxId, string $draftId): array
    {
        return $this->json('GET', self::draft($inboxId, $draftId));
    }

    /**
     * Changes the fields given; `html` or `text` replaces both.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateDraft(string $inboxId, string $draftId, array $params): array
    {
        return $this->json('PATCH', self::draft($inboxId, $draftId), body: $params);
    }

    /**
     * Discards the draft.
     *
     * @return array<string, mixed>
     */
    public function deleteDraft(string $inboxId, string $draftId): array
    {
        return $this->json('DELETE', self::draft($inboxId, $draftId));
    }

    /**
     * Sends the draft, which is then gone. Needs a live key. A draft is sent once: sending it again
     * returns the same email. With `$expectedUpdatedAt`, its `updated_at` as you last read it, a draft that
     * was changed after that is not sent (`409 draft_changed`).
     *
     * @return array<string, mixed>
     */
    public function sendDraft(string $inboxId, string $draftId, ?string $expectedUpdatedAt = null): array
    {
        return $this->json('POST', self::draft($inboxId, $draftId) . '/send', body: $expectedUpdatedAt === null ? null : ['expected_updated_at' => $expectedUpdatedAt]);
    }

    /**
     * Attaches a file, up to 20 to a draft, and returns the draft: `['filename' => 'a.pdf', 'content' =>
     * base64_encode($bytes)]`, with a `content_type` or, for an inline image, a `content_id`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function addDraftAttachment(string $inboxId, string $draftId, array $params): array
    {
        return $this->json('POST', self::draft($inboxId, $draftId) . '/attachments', body: $params);
    }

    /**
     * Removes a file from the draft and returns the draft.
     *
     * @return array<string, mixed>
     */
    public function deleteDraftAttachment(string $inboxId, string $draftId, string $attachmentId): array
    {
        return $this->json('DELETE', self::draft($inboxId, $draftId) . '/attachments/' . self::id($attachmentId));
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

    private static function draft(string $inboxId, string $draftId): string
    {
        return '/v1/inboxes/' . self::id($inboxId) . '/drafts/' . self::id($draftId);
    }

    private static function thread(string $inboxId, string $threadId): string
    {
        return '/v1/inboxes/' . self::id($inboxId) . '/threads/' . self::id($threadId);
    }
}
