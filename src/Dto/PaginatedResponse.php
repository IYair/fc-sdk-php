<?php

declare(strict_types=1);

namespace FactuLink\Dto;

/**
 * @template T of object
 */
final class PaginatedResponse
{
    /**
     * @param array<int, T> $data
     */
    public function __construct(
        public readonly array $data,
        public readonly Pagination $pagination,
    ) {
    }

    /**
     * @template U of object
     * @param array<string, mixed> $payload
     * @param callable(array<string, mixed>): U $itemFactory
     * @return self<U>
     */
    public static function fromArray(array $payload, callable $itemFactory): self
    {
        if (!isset($payload['data']) || !is_array($payload['data'])) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Paginated response missing 'data' array");
        }
        if (!isset($payload['pagination']) || !is_array($payload['pagination'])) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Paginated response missing 'pagination' object");
        }

        $items = [];
        foreach ($payload['data'] as $idx => $item) {
            if (!is_array($item)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Paginated row at index {$idx} is not an object");
            }
            /* @var array<string, mixed> $item */
            $items[] = $itemFactory($item);
        }

        /** @var array<string, mixed> $paginationData */
        $paginationData = $payload['pagination'];

        return new self(
            data: $items,
            pagination: Pagination::fromArray($paginationData),
        );
    }
}
