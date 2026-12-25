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

    /**
     * Posts a CSV as a file, with `$params` as the form's other fields; arrays are sent as JSON.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function importCsv(string $path, string $csv, array $params, string $filename): array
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
        return ($this->request)('POST', $path, body: $body, contentType: "multipart/form-data; boundary=$boundary");
    }

    protected static function id(string $value): string
    {
        return rawurlencode($value);
    }
}
