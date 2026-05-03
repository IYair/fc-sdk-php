<?php

declare(strict_types=1);

namespace FactuLink\Errors;

class RateLimitError extends ApiError
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct(429, 'RATE_LIMIT', "Rate limit exceeded. Retry after {$retryAfter}s");
    }
}
