<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Inbox
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function list(int $workspaceId, array $params = []): array
    {
        return $this->client->request('GET', '/inbox', query: array_merge(['workspace_id' => $workspaceId], $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(int $workspaceId): array
    {
        return $this->client->request('GET', '/inbox/summary', query: ['workspace_id' => $workspaceId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $threadId): array
    {
        return $this->client->request('GET', "/inbox/{$threadId}");
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function update(int $threadId, array $input): array
    {
        return $this->client->request('PATCH', "/inbox/{$threadId}", body: $input);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<string, mixed>
     */
    public function markDone(int $workspaceId, array $ids): array
    {
        return $this->client->request('POST', '/inbox/done', body: [
            'workspace_id' => $workspaceId,
            'ids' => $ids,
        ]);
    }
}
