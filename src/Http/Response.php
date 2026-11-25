<?php

declare(strict_types=1);

namespace Postilon\Http;

final class Response
{
    /**
     * @param array<string, string> $headers Header names in lower case.
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
    ) {
    }
}
