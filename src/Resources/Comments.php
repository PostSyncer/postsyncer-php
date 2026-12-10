<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Comments
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function list(int $postId, array $params = []): array
    {
        return $this->client->request('GET', '/comments', query: array_merge(['post_id' => $postId], $params));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function reply(array $input): array
    {
        return $this->client->request('POST', '/comments', body: $input);
    }

    /**
     * @return array<string, mixed>
     */
    public function hide(int $commentId, bool $hidden = true): array
    {
        return $this->client->request('PATCH', "/comments/{$commentId}/hide", body: ['hidden' => $hidden]);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $commentId): array
    {
        return $this->client->request('DELETE', "/comments/{$commentId}");
    }
}
