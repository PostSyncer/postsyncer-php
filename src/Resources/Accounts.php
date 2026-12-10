<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Accounts
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(?int $workspaceId = null): array
    {
        $query = $workspaceId !== null ? ['workspace_id' => $workspaceId] : [];

        return $this->client->request('GET', '/accounts', query: $query);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $accountId): array
    {
        return $this->client->request('GET', "/accounts/{$accountId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $accountId): array
    {
        return $this->client->request('DELETE', "/accounts/{$accountId}");
    }

    /**
     * @param  array{
     *     workspace_id: int,
     *     provider?: string,
     *     providers?: array<int, string>,
     *     mastodon_instance?: string,
     *     redirect_url?: string,
     *     callback_state?: string,
     *     headless?: bool
     * }  $input
     * @return array<string, mixed>
     */
    public function createConnectLink(array $input): array
    {
        return $this->client->request('POST', '/accounts/connect-links', body: $input);
    }

    /**
     * @param  array{page?: int, per_page?: int}  $params
     * @return array<string, mixed>
     */
    public function listConnectLinks(int $workspaceId, array $params = []): array
    {
        return $this->client->request(
            'GET',
            '/accounts/connect-links',
            query: array_merge(['workspace_id' => $workspaceId], $params),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function revokeConnectLink(int $linkId, int $workspaceId): array
    {
        return $this->client->request(
            'DELETE',
            "/accounts/connect-links/{$linkId}",
            query: ['workspace_id' => $workspaceId],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function putBackPosts(int $accountId, bool $dismiss = false): array
    {
        return $this->client->request(
            'POST',
            "/accounts/{$accountId}/put-back-posts",
            body: ['dismiss' => $dismiss],
        );
    }
}
