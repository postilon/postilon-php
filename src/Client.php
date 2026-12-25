<?php

declare(strict_types=1);

namespace Postilon;

use Postilon\Exception\PostilonException;
use Postilon\Http\CurlTransport;
use Postilon\Http\Transport;
use Postilon\Resources\Analytics;
use Postilon\Resources\ApiKeys;
use Postilon\Resources\Automations;
use Postilon\Resources\Broadcasts;
use Postilon\Resources\ContactProperties;
use Postilon\Resources\Contacts;
use Postilon\Resources\Credits;
use Postilon\Resources\Domains;
use Postilon\Resources\Emails;
use Postilon\Resources\Events;
use Postilon\Resources\Files;
use Postilon\Resources\Forms;
use Postilon\Resources\Inboxes;
use Postilon\Resources\ForwardingRules;
use Postilon\Resources\Inbound;
use Postilon\Resources\Marketing;
use Postilon\Resources\Segments;
use Postilon\Resources\Streams;
use Postilon\Resources\Suppressions;
use Postilon\Resources\Templates;
use Postilon\Resources\Topics;
use Postilon\Resources\Webhooks;
use Postilon\Resources\Workspaces;

/**
 * Client for the Postilon API. Requests are associative arrays with the API's own field names,
 * and every method returns the decoded JSON response as an array. An error answered by the API
 * throws a PostilonException.
 *
 * ```php
 * $postilon = new Postilon\Client(getenv('POSTILON_API_KEY'));
 * $postilon->emails->send(['from' => 'hello@acme.com', 'to' => 'jane@example.com', 'subject' => 'Hi', 'text' => 'Hello']);
 * ```
 */
final class Client
{
    public const VERSION = '1.15.0';
    public const DEFAULT_BASE_URL = 'https://api.postilon.com';

    public readonly Emails $emails;
    public readonly Domains $domains;
    public readonly Templates $templates;
    public readonly Files $files;
    public readonly Suppressions $suppressions;
    public readonly Webhooks $webhooks;
    public readonly Inbound $inbound;
    public readonly ForwardingRules $forwardingRules;
    public readonly Streams $streams;
    public readonly Inboxes $inboxes;
    public readonly Contacts $contacts;
    public readonly ContactProperties $contactProperties;
    public readonly Segments $segments;
    public readonly Topics $topics;
    public readonly Forms $forms;
    public readonly Broadcasts $broadcasts;
    public readonly Automations $automations;
    public readonly Events $events;
    public readonly Analytics $analytics;
    public readonly Marketing $marketing;
    public readonly ApiKeys $apiKeys;
    public readonly Credits $credits;
    public readonly Workspaces $workspaces;

    private readonly string $baseUrl;
    private readonly Transport $transport;

    /**
     * @param string $apiKey A `ps_live_…` or `ps_test_…` key.
     * @param Transport|null $transport Defaults to a CurlTransport with a 30-second timeout.
     */
    public function __construct(
        private readonly string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?Transport $transport = null,
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('Postilon: an API key is required (ps_live_… or ps_test_…).');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new CurlTransport();

        $request = $this->request(...);
        $this->emails = new Emails($request);
        $this->domains = new Domains($request);
        $this->templates = new Templates($request);
        $this->files = new Files($request);
        $this->suppressions = new Suppressions($request);
        $this->webhooks = new Webhooks($request);
        $this->inbound = new Inbound($request);
        $this->forwardingRules = new ForwardingRules($request);
        $this->streams = new Streams($request);
        $this->inboxes = new Inboxes($request);
        $this->contacts = new Contacts($request);
        $this->contactProperties = new ContactProperties($request);
        $this->segments = new Segments($request);
        $this->topics = new Topics($request);
        $this->forms = new Forms($request);
        $this->broadcasts = new Broadcasts($request);
        $this->automations = new Automations($request);
        $this->events = new Events($request);
        $this->analytics = new Analytics($request);
        $this->marketing = new Marketing($request);
        $this->apiKeys = new ApiKeys($request);
        $this->credits = new Credits($request);
        $this->workspaces = new Workspaces($request);
    }

    /**
     * Returns the decoded JSON response, or with `$raw` the body as it came.
     *
     * @param array<string, mixed> $query Null values are left out.
     * @param array<string, mixed>|string|null $body An array is sent as JSON, a string as it is,
     *     with `$contentType`.
     * @return array<mixed>|string
     */
    private function request(
        string $method,
        string $path,
        array $query = [],
        array|string|null $body = null,
        ?string $idempotencyKey = null,
        bool $raw = false,
        ?string $contentType = null,
        ?string $batchValidation = null,
    ): array|string {
        $url = $this->baseUrl . $path;
        $query = array_filter($query, static fn ($value) => $value !== null);
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        $headers = [
            'Authorization' => "Bearer {$this->apiKey}",
            'Accept' => 'application/json',
            'User-Agent' => 'postilon-php/' . self::VERSION,
        ];
        $payload = null;
        if ($body !== null) {
            $headers['Content-Type'] = $contentType ?? 'application/json';
            $payload = is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }
        if ($batchValidation !== null) {
            $headers['X-Batch-Validation'] = $batchValidation;
        }

        $response = $this->transport->send($method, $url, $headers, $payload);
        if ($response->status < 200 || $response->status >= 300) {
            throw PostilonException::fromResponse($response);
        }
        if ($raw) {
            return $response->body;
        }
        return json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
    }
}
