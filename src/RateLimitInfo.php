<?php

declare(strict_types=1);

namespace PostSyncer;

final class RateLimitInfo
{
    public function __construct(
        public readonly ?int $limit = null,
        public readonly ?int $remaining = null,
        public readonly ?int $retryAfter = null,
        public readonly ?int $reset = null,
    ) {}
}
