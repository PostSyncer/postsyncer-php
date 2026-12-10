<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Analytics
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function overview(array $params = []): array
    {
        return $this->client->request('GET', '/analytics', query: $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function workspace(int $workspaceId, array $params = []): array
    {
        return $this->client->request('GET', "/analytics/workspaces/{$workspaceId}", query: $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function account(int $accountId, array $params = []): array
    {
        return $this->client->request('GET', "/analytics/accounts/{$accountId}", query: $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function post(int $postId): array
    {
        return $this->client->request('GET', "/analytics/posts/{$postId}");
    }
}
