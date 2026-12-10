<?php

declare(strict_types=1);

namespace PostSyncer\Tests;

use PHPUnit\Framework\TestCase;
use PostSyncer\Exceptions\PostSyncerException;
use PostSyncer\Exceptions\RateLimitException;
use PostSyncer\Exceptions\WebhookSignatureException;
use PostSyncer\PostSyncerClient;
use PostSyncer\Webhooks;

final class PostSyncerClientTest extends TestCase
{
    public function test_workspaces_get_or_create_and_headless_connect_link(): void
    {
        $calls = [];
        $client = new PostSyncerClient(
            apiKey: 'ps_test_key',
            baseUrl: 'https://api.example.test/api/v1',
            transport: static function (string $method, string $url, array $headers, ?string $body) use (&$calls): array {
                $calls[] = compact('method', 'url', 'headers', 'body');

                if ($method === 'GET' && str_contains($url, 'external_id=tenant_42')) {
                    return [200, ['X-RateLimit-Limit' => '300', 'X-RateLimit-Remaining' => '299'], '[]'];
                }
                if ($method === 'POST' && str_ends_with($url, '/workspaces')) {
                    return [201, ['X-RateLimit-Limit' => '300', 'X-RateLimit-Remaining' => '298'], json_encode([
                        'id' => 77,
                        'name' => 'Halden Coffee',
                        'external_id' => 'tenant_42',
                    ])];
                }
                if ($method === 'POST' && str_ends_with($url, '/accounts/connect-links')) {
                    return [201, ['X-RateLimit-Limit' => '300', 'X-RateLimit-Remaining' => '297'], json_encode([
                        'id' => 91,
                        'url' => 'https://postsyncer.com/connect/invite?token=abc',
                        'headless' => true,
                        'redirect_url' => 'https://app.example.com/callback',
                        'callback_state' => 'nonce_123',
                    ])];
                }

                return [404, [], '{"message":"Not found"}'];
            },
        );

        $ws = $client->workspaces->getOrCreate([
            'name' => 'Halden Coffee',
            'timezone' => 'UTC',
            'external_id' => 'tenant_42',
        ]);
        $this->assertSame(77, $ws['id']);
        $this->assertSame('tenant_42', $ws['external_id']);

        $link = $client->accounts->createConnectLink([
            'workspace_id' => 77,
            'provider' => 'instagram',
            'headless' => true,
            'redirect_url' => 'https://app.example.com/callback',
            'callback_state' => 'nonce_123',
        ]);
        $this->assertTrue($link['headless']);
        $this->assertSame('nonce_123', $link['callback_state']);
        $this->assertSame(300, $client->lastRateLimit?->limit);
        $this->assertSame(297, $client->lastRateLimit?->remaining);

        $this->assertCount(3, $calls);
        $this->assertSame('Bearer ps_test_key', $calls[0]['headers']['Authorization']);
    }

    public function test_retries_on_429_and_throws_rate_limit_exception_when_exhausted(): void
    {
        $attempts = 0;
        $client = new PostSyncerClient(
            apiKey: 'ps_test_key',
            maxRetries: 1,
            transport: static function () use (&$attempts): array {
                $attempts++;
                if ($attempts === 1) {
                    return [
                        429,
                        ['X-RateLimit-Limit' => '120', 'X-RateLimit-Remaining' => '0', 'Retry-After' => '0'],
                        '{"message":"Too Many Attempts."}',
                    ];
                }

                return [
                    200,
                    ['X-RateLimit-Limit' => '120', 'X-RateLimit-Remaining' => '119'],
                    '[{"id":1,"name":"Workspace"}]',
                ];
            },
        );

        $workspaces = $client->workspaces->list();
        $this->assertSame(2, $attempts);
        $this->assertSame(1, $workspaces[0]['id']);

        $exhausted = new PostSyncerClient(
            apiKey: 'ps_test_key',
            maxRetries: 0,
            transport: static fn (): array => [
                429,
                ['X-RateLimit-Limit' => '120', 'Retry-After' => '30'],
                '{"message":"Rate limit exceeded."}',
            ],
        );

        $this->expectException(RateLimitException::class);
        $exhausted->workspaces->list();
    }

    public function test_throws_typed_error_with_validation_details(): void
    {
        $client = new PostSyncerClient(
            apiKey: 'ps_test_key',
            transport: static fn (): array => [
                422,
                [],
                json_encode([
                    'message' => 'A workspace with this external_id already exists.',
                    'errors' => ['external_id' => ['Already taken.']],
                ]),
            ],
        );

        try {
            $client->workspaces->create([
                'name' => 'Duplicate',
                'timezone' => 'UTC',
                'external_id' => 'tenant_dup',
            ]);
            $this->fail('Expected PostSyncerException');
        } catch (PostSyncerException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame(['external_id' => ['Already taken.']], $e->errors);
        }
    }

    public function test_verifies_and_parses_standard_webhooks_payload(): void
    {
        $rawSecret = random_bytes(32);
        $secret = 'whsec_'.base64_encode($rawSecret);
        $msgId = 'msg_01JABC';
        $now = 1_900_000_000;
        $rawBody = json_encode([
            'id' => $msgId,
            'event' => 'account.connected',
            'data' => [
                'account_id' => 42,
                'callback_state' => 'nonce_123',
            ],
        ], JSON_THROW_ON_ERROR);

        $sig = base64_encode(hash_hmac('sha256', "{$msgId}.{$now}.{$rawBody}", $rawSecret, true));
        $headers = [
            'Webhook-Id' => $msgId,
            'Webhook-Timestamp' => (string) $now,
            'Webhook-Signature' => "v1,{$sig}",
        ];

        $event = Webhooks::parseEvent($rawBody, $headers, $secret, nowSeconds: $now + 5);
        $this->assertSame('account.connected', $event['event']);
        $this->assertSame('nonce_123', $event['data']['callback_state']);

        try {
            Webhooks::verifySignature($rawBody.' ', $headers, $secret, nowSeconds: $now + 5);
            $this->fail('Expected tampered body to fail verification');
        } catch (WebhookSignatureException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(WebhookSignatureException::class);
        Webhooks::verifySignature($rawBody, $headers, $secret, nowSeconds: $now + 999);
    }
}
