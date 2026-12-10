<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Posts
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/posts', query: $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $postId): array
    {
        return $this->client->request('GET', "/posts/{$postId}");
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        return $this->client->request('POST', '/posts', body: $input);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function update(int $postId, array $input): array
    {
        return $this->client->request('PUT', "/posts/{$postId}", body: $input);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $postId): array
    {
        return $this->client->request('DELETE', "/posts/{$postId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function approve(int $postId): array
    {
        return $this->client->request('POST', "/posts/{$postId}/approve");
    }
}
