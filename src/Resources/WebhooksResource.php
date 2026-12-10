<?php

declare(strict_types=1);

namespace PostSyncer\Resources;

use PostSyncer\PostSyncerClient;
use PostSyncer\Webhooks as WebhookVerifier;

final class WebhooksResource
{
    public function __construct(private readonly PostSyncerClient $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(?int $workspaceId = null): array
    {
        $query = $workspaceId !== null ? ['workspace_id' => $workspaceId] : [];

        return $this->client->request('GET', '/webhooks', query: $query);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $webhookId): array
    {
        return $this->client->request('GET', "/webhooks/{$webhookId}");
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        return $this->client->request('POST', '/webhooks', body: $input);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function update(int $webhookId, array $input): array
    {
        return $this->client->request('PUT', "/webhooks/{$webhookId}", body: $input);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $webhookId): array
    {
        return $this->client->request('DELETE', "/webhooks/{$webhookId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function test(int $webhookId): array
    {
        return $this->client->request('POST', "/webhooks/{$webhookId}/test");
    }

    /**
     * @param  array{page?: int}  $params
     * @return array<string, mixed>
     */
    public function listDeliveries(int $webhookId, array $params = []): array
    {
        return $this->client->request('GET', "/webhooks/{$webhookId}/deliveries", query: $params);
    }

    /**
     * @param  array<string, string|array<int, string>>  $headers
     */
    public function verifySignature(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = 300,
        ?int $nowSeconds = null,
    ): bool {
        return WebhookVerifier::verifySignature($rawBody, $headers, $secret, $toleranceSeconds, $nowSeconds);
    }

    /**
     * @param  array<string, string|array<int, string>>  $headers
     * @return array<string, mixed>
     */
    public function parseEvent(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = 300,
        ?int $nowSeconds = null,
    ): array {
        return WebhookVerifier::parseEvent($rawBody, $headers, $secret, $toleranceSeconds, $nowSeconds);
    }
}
