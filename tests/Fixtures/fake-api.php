<?php

// Router for PHP's built-in server in CurlTransportTest: a few fixed answers, and otherwise
// the request echoed back as JSON.

declare(strict_types=1);

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

if (preg_match('#^/v1/inbound/[^/]+/attachments/\d+$#', $path)) {
    header('Content-Type: application/octet-stream');
    echo "\x00\xff\x01\x80";
    return;
}
if ($method === 'GET' && $path === '/v1/emails') {
    http_response_code(429);
    header('Content-Type: application/json');
    header('X-RateLimit-Reset: 1761386404');
    echo '{"error":{"code":"rate_limit_exceeded","message":"Slow down."}}';
    return;
}

header('Content-Type: application/json');
echo json_encode([
    'method' => $method,
    'uri' => $uri,
    'headers' => array_change_key_case(getallheaders()),
    'body' => file_get_contents('php://input'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
