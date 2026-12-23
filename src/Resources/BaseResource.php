<?php

declare(strict_types=1);

namespace Postilon\Resources;

/** @internal */
abstract class BaseResource
{
    /**
     * @param \Closure $request The client's request function:
     *     (string $method, string $path, array $query = [], array|string|null $body = null, ?string $idempotencyKey = null, bool $raw = false, ?string $contentType = null, ?string $batchValidation = null) => mixed
     */
    public function __construct(protected readonly \Closure $request)
    {
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    protected function json(string $method, string $path, array $query = [], ?array $body = null, ?string $idempotencyKey = null): array
    {
        return ($this->request)($method, $path, $query, $body, $idempotencyKey);
    }

    protected static function id(string $value): string
    {
        return rawurlencode($value);
    }
}
