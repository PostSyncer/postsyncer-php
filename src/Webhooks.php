<?php

declare(strict_types=1);

namespace PostSyncer;

use JsonException;
use PostSyncer\Exceptions\WebhookSignatureException;

final class Webhooks
{
    private const DEFAULT_TOLERANCE_SECONDS = 300;

    /**
     * Verify a PostSyncer webhook signature (Standard Webhooks HMAC-SHA256).
     *
     * @param  array<string, string|array<int, string>>  $headers
     */
    public static function verifySignature(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $nowSeconds = null,
    ): bool {
        $webhookId = self::readHeader($headers, 'webhook-id');
        $webhookTimestamp = self::readHeader($headers, 'webhook-timestamp');
        $webhookSignature = self::readHeader($headers, 'webhook-signature');

        if ($webhookId === null || $webhookTimestamp === null || $webhookSignature === null) {
            throw new WebhookSignatureException(
                'Missing required webhook headers (webhook-id, webhook-timestamp, webhook-signature).'
            );
        }

        if (! ctype_digit($webhookTimestamp)) {
            throw new WebhookSignatureException('Invalid webhook-timestamp header.');
        }

        $timestamp = (int) $webhookTimestamp;
        $now = $nowSeconds ?? time();
        if (abs($now - $timestamp) > $toleranceSeconds) {
            throw new WebhookSignatureException('Webhook timestamp is outside the allowed tolerance window.');
        }

        $key = self::decodeSecret($secret);
        $signedContent = "{$webhookId}.{$webhookTimestamp}.{$rawBody}";
        $expected = base64_encode(hash_hmac('sha256', $signedContent, $key, true));

        foreach (preg_split('/\s+/', trim($webhookSignature)) ?: [] as $candidate) {
            $parts = explode(',', $candidate, 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$version, $sig] = $parts;
            if ($version !== 'v1' || $sig === '') {
                continue;
            }
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        throw new WebhookSignatureException('Webhook signature verification failed.');
    }

    /**
     * Verify a PostSyncer webhook request and decode its JSON payload.
     *
     * @param  array<string, string|array<int, string>>  $headers
     * @return array<string, mixed>
     */
    public static function parseEvent(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $nowSeconds = null,
    ): array {
        self::verifySignature($rawBody, $headers, $secret, $toleranceSeconds, $nowSeconds);

        try {
            $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new WebhookSignatureException('Webhook payload is not valid JSON.', 0, $e);
        }

        if (! is_array($decoded)) {
            throw new WebhookSignatureException('Webhook payload must be a JSON object.');
        }

        return $decoded;
    }

    /**
     * @param  array<string, string|array<int, string>>  $headers
     */
    private static function readHeader(array $headers, string $name): ?string
    {
        $target = strtolower($name);
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) !== $target) {
                continue;
            }
            if (is_array($value)) {
                $value = $value[0] ?? null;
            }
            if (! is_string($value)) {
                return null;
            }
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        }

        return null;
    }

    private static function decodeSecret(string $secret): string
    {
        $trimmed = trim($secret);
        if (str_starts_with($trimmed, 'whsec_')) {
            $trimmed = substr($trimmed, 6);
        }

        $decoded = base64_decode($trimmed, true);
        if ($decoded === false || $decoded === '') {
            throw new WebhookSignatureException('Invalid webhook secret format.');
        }

        return $decoded;
    }
}
