<?php

declare(strict_types=1);

namespace PostSyncer;

use Closure;
use InvalidArgumentException;
use JsonException;
use PostSyncer\Exceptions\PostSyncerException;
use PostSyncer\Exceptions\RateLimitException;
use PostSyncer\Resources\Accounts;
use PostSyncer\Resources\Analytics;
use PostSyncer\Resources\Comments;
use PostSyncer\Resources\Inbox;
use PostSyncer\Resources\Media;
use PostSyncer\Resources\Posts;
use PostSyncer\Resources\WebhooksResource;
use PostSyncer\Resources\Workspaces;

final class PostSyncerClient
{
    public const DEFAULT_BASE_URL = 'https://postsyncer.com/api/v1';

    public readonly Workspaces $workspaces;

    public readonly Accounts $accounts;

    public readonly Posts $posts;

    public readonly Media $media;

    public readonly WebhooksResource $webhooks;

    public readonly Analytics $analytics;

    public readonly Comments $comments;

    public readonly Inbox $inbox;

    public ?RateLimitInfo $lastRateLimit = null;

    private readonly string $apiKey;

    private readonly string $baseUrl;

    private readonly int $timeoutSeconds;

    private readonly int $maxRetries;

    /** @var Closure(string, string, array<string, string>, ?string, int): array{0: int, 1: array<string, string>, 2: string} */
    private readonly Closure $transport;

    /**
     * @param  null|callable(string, string, array<string, string>, ?string, int): array{0: int, 1: array<string, string>, 2: string}  $transport
     */
    public function __construct(
        string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeoutSeconds = 30,
        int $maxRetries = 2,
        ?callable $transport = null,
    ) {
        $trimmedKey = trim($apiKey);
        if ($trimmedKey === '') {
            throw new InvalidArgumentException('PostSyncer apiKey is required.');
        }

        $this->apiKey = $trimmedKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeoutSeconds = max(1, $timeoutSeconds);
        $this->maxRetries = max(0, $maxRetries);
        $this->transport = $transport !== null
            ? Closure::fromCallable($transport)
            : $this->curlTransport(...);

        $this->workspaces = new Workspaces($this);
        $this->accounts = new Accounts($this);
        $this->posts = new Posts($this);
        $this->media = new Media($this);
        $this->webhooks = new WebhooksResource($this);
        $this->analytics = new Analytics($this);
        $this->comments = new Comments($this);
        $this->inbox = new Inbox($this);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $headers
     * @return array<int|string, mixed>
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $headers = [],
    ): array {
        $cleanPath = str_starts_with($path, '/') ? $path : "/{$path}";
        $url = $this->baseUrl.$cleanPath;

        $filteredQuery = [];
        foreach ($query as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $filteredQuery[$key] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
        }
        if ($filteredQuery !== []) {
            $url .= '?'.http_build_query($filteredQuery);
        }

        $reqHeaders = array_merge([
            'Authorization' => "Bearer {$this->apiKey}",
            'Accept' => 'application/json',
            'User-Agent' => 'postsyncer-php/1.0.0',
        ], $headers);

        $payload = null;
        if ($body !== null) {
            $reqHeaders['Content-Type'] = 'application/json';
            try {
                $payload = json_encode($body, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new PostSyncerException('Failed to encode request body as JSON: '.$e->getMessage());
            }
        }

        $attempt = 0;
        while (true) {
            [$status, $respHeaders, $rawBody] = ($this->transport)(
                strtoupper($method),
                $url,
                $reqHeaders,
                $payload,
                $this->timeoutSeconds,
            );

            $rateLimit = self::readRateLimit($respHeaders);
            $this->lastRateLimit = $rateLimit;

            $parsed = null;
            if ($rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                $parsed = json_last_error() === JSON_ERROR_NONE ? $decoded : $rawBody;
            }

            if ($status === 429) {
                if ($attempt < $this->maxRetries && $rateLimit->retryAfter !== null) {
                    $attempt++;
                    sleep(min($rateLimit->retryAfter, 60));

                    continue;
                }
                $msg = (is_array($parsed) && is_string($parsed['message'] ?? null))
                    ? $parsed['message']
                    : 'Rate limit exceeded.';

                throw new RateLimitException($msg, body: $parsed, rateLimit: $rateLimit);
            }

            if ($status < 200 || $status >= 300) {
                $msg = (is_array($parsed) && is_string($parsed['message'] ?? null))
                    ? $parsed['message']
                    : "PostSyncer API request failed with HTTP {$status}.";
                $code = null;
                if (is_array($parsed)) {
                    if (is_string($parsed['error'] ?? null)) {
                        $code = $parsed['error'];
                    } elseif (is_string($parsed['code'] ?? null)) {
                        $code = $parsed['code'];
                    }
                }
                $errors = (is_array($parsed) && is_array($parsed['errors'] ?? null))
                    ? $parsed['errors']
                    : null;

                throw new PostSyncerException(
                    message: $msg,
                    status: $status,
                    errorCode: $code,
                    errors: $errors,
                    body: $parsed,
                    rateLimit: $rateLimit,
                );
            }

            return is_array($parsed) ? $parsed : [];
        }
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{0: int, 1: array<string, string>, 2: string}
     */
    private function curlTransport(
        string $method,
        string $url,
        array $headers,
        ?string $body,
        int $timeoutSeconds,
    ): array {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new PostSyncerException('Failed to initialize cURL.');
        }

        $respHeaders = [];
        $curlHeaders = [];
        foreach ($headers as $k => $v) {
            $curlHeaders[] = "{$k}: {$v}";
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$respHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[trim($parts[0])] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new PostSyncerException("cURL error: {$err}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [$status, $respHeaders, (string) $response];
    }

    /**
     * @param  array<string, string>  $headers
     */
    private static function readRateLimit(array $headers): RateLimitInfo
    {
        return new RateLimitInfo(
            limit: self::headerInt($headers, 'X-RateLimit-Limit'),
            remaining: self::headerInt($headers, 'X-RateLimit-Remaining'),
            retryAfter: self::headerInt($headers, 'Retry-After'),
            reset: self::headerInt($headers, 'X-RateLimit-Reset'),
        );
    }

    /**
     * @param  array<string, string>  $headers
     */
    private static function headerInt(array $headers, string $name): ?int
    {
        $target = strtolower($name);
        foreach ($headers as $k => $v) {
            if (strtolower($k) === $target && is_numeric(trim($v))) {
                return (int) trim($v);
            }
        }

        return null;
    }
}
