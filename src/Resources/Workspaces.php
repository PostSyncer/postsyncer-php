<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;

final class Workspaces
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @param  array{external_id?: string, page?: int, per_page?: int}  $params
     * @return array<int|string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/workspaces', query: $params);
    }

    /**
     * @param  array{name: string, timezone: string, language?: string, external_id?: string}  $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        return $this->client->request('POST', '/workspaces', body: $input);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByExternalId(string $externalId): ?array
    {
        $list = $this->list(['external_id' => $externalId]);

        if (array_is_list($list) && isset($list[0]) && is_array($list[0])) {
            return $list[0];
        }

        return null;
    }

    /**
     * @param  array{name: string, timezone: string, external_id: string, language?: string}  $input
     * @return array<string, mixed>
     */
    public function getOrCreate(array $input): array
    {
        $existing = $this->findByExternalId($input['external_id']);
        if ($existing !== null) {
            return $existing;
        }

        return $this->create($input);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(int $workspaceId): array
    {
        return $this->client->request('GET', "/workspaces/{$workspaceId}/settings");
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function updateSettings(int $workspaceId, array $settings): array
    {
        return $this->client->request('PATCH', "/workspaces/{$workspaceId}/settings", body: $settings);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $workspaceId): array
    {
        return $this->client->request('DELETE', "/workspaces/{$workspaceId}");
    }
}
