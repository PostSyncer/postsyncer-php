<?php

declare(strict_types=1);

namespace PostSyncer\Exceptions;

use PostSyncer\RateLimitInfo;

class RateLimitException extends PostSyncerException
{
    public function __construct(
        string $message = 'Rate limit exceeded.',
        mixed $body = null,
        ?RateLimitInfo $rateLimit = null,
    ) {
        parent::__construct(
            message: $message,
            status: 429,
            errorCode: 'rate_limit_exceeded',
            errors: null,
            body: $body,
            rateLimit: $rateLimit,
        );
    }
}
