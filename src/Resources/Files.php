<?php

declare(strict_types=1);

namespace Postilon\Resources;

final class Files extends BaseResource
{
    /**
     * Uploads an attachment to reuse in many emails as `['file_id' => …]`. `content` is the file
     * in Base64, such as `base64_encode(file_get_contents($path))`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function upload(array $params): array
    {
        return $this->json('POST', '/v1/files', body: $params);
    }

    /**
     * @param array<string, int|null> $params `limit` and `offset`.
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->json('GET', '/v1/files', $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $fileId): array
    {
        return $this->json('DELETE', '/v1/files/' . self::id($fileId));
    }
}
