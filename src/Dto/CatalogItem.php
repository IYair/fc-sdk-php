<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class CatalogItem
{
    public function __construct(
        public readonly string $clave,
        public readonly string $descripcion,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            clave: (string) ($data['clave'] ?? ''),
            descripcion: (string) ($data['descripcion'] ?? ''),
        );
    }
}
