<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Media
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/media', query: $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $mediaId): array
    {
        return $this->client->request('GET', "/media/{$mediaId}");
    }

    /**
     * @param  array{workspace_id: int, urls: array<int, string>, folder_id?: int}  $input
     * @return array<string, mixed>
     */
    public function uploadUrls(array $input): array
    {
        return $this->client->request('POST', '/media/upload/url', body: $input);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $mediaId): array
    {
        return $this->client->request('DELETE', "/media/{$mediaId}");
    }
}
