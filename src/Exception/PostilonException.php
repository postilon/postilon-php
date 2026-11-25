<?php

declare(strict_types=1);

namespace Postilon\Exception;

use Postilon\Http\Response;

/**
 * An error answered by the Postilon API: `{"error": {"code", "message"}}` with an HTTP status.
 * See https://postilon.com/docs/errors for the codes. Network failures are not wrapped: they
 * throw the RuntimeException of the transport.
 */
class PostilonException extends \RuntimeException
{
    /**
     * @param int $status HTTP status, such as 403. Also the exception's getCode().
     * @param string $errorCode Error code, such as `domain_not_verified`; `http_error` when the body was not a Postilon error.
     * @param int|null $rateLimitReset For `429 rate_limit_exceeded`: when the rate limit window resets, in Unix
     *     seconds (the `X-RateLimit-Reset` header). Retry after this time.
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly ?int $rateLimitReset = null,
    ) {
        parent::__construct($message, $status);
    }

    /** @internal Builds the error for a non-2xx response. */
    public static function fromResponse(Response $response): self
    {
        $code = 'http_error';
        $message = "HTTP {$response->status}";
        $decoded = json_decode($response->body, true);
        $error = is_array($decoded) ? ($decoded['error'] ?? null) : null;
        if (is_array($error) && is_string($error['code'] ?? null)) {
            $code = $error['code'];
            if (is_string($error['message'] ?? null) && $error['message'] !== '') {
                $message = $error['message'];
            }
        }
        $reset = null;
        if ($response->status === 429 && $code === 'rate_limit_exceeded') {
            $n = filter_var($response->headers['x-ratelimit-reset'] ?? '', FILTER_VALIDATE_INT);
            if (is_int($n) && $n > 0) {
                $reset = $n;
            }
        }
        return new self($response->status, $code, $message, $reset);
    }
}
