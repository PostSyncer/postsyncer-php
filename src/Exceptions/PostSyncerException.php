<?php

declare(strict_types=1);

namespace PostSyncer\Exceptions;

use PostSyncer\RateLimitInfo;
use RuntimeException;

class PostSyncerException extends RuntimeException
{
    /**
     * @param  array<string, array<int, string>>|null  $errors
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        public readonly ?array $errors = null,
        public readonly mixed $body = null,
        public readonly ?RateLimitInfo $rateLimit = null,
    ) {
        parent::__construct($message, $status);
    }
}
