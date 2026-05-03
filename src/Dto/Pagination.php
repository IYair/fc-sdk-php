<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class Pagination
{
    public function __construct(
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
        public readonly int $limit,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            hasMore: (bool) ($data['has_more'] ?? false),
            nextCursor: isset($data['next_cursor']) && is_string($data['next_cursor']) ? $data['next_cursor'] : null,
            limit: (int) ($data['limit'] ?? 0),
        );
    }
}
