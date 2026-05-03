<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class ApiKey
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $prefix,
        public readonly string $createdAt,
        public readonly ?string $lastUsedAt,
        public readonly ?string $key = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            prefix: (string) ($data['prefix'] ?? ''),
            createdAt: (string) ($data['created_at'] ?? ''),
            lastUsedAt: isset($data['last_used_at']) && $data['last_used_at'] !== null
                ? (string) $data['last_used_at']
                : null,
            key: isset($data['key']) && is_string($data['key']) ? $data['key'] : null,
        );
    }
}
