<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class Cfdi
{
    public function __construct(
        public readonly string $id,
        public readonly string $uuid,
        public readonly string $tipo,
        public readonly ?string $serie,
        public readonly ?int $folio,
        public readonly float $subtotal,
        public readonly float $total,
        public readonly string $estado,
        public readonly string $receptorRfc,
        public readonly string $receptorNombre,
        public readonly string $fechaEmision,
        public readonly ?string $fechaTimbrado,
        public readonly string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            uuid: (string) ($data['uuid'] ?? ''),
            tipo: (string) ($data['tipo'] ?? ''),
            serie: isset($data['serie']) && $data['serie'] !== null ? (string) $data['serie'] : null,
            folio: isset($data['folio']) && $data['folio'] !== null ? (int) $data['folio'] : null,
            subtotal: (float) ($data['subtotal'] ?? 0),
            total: (float) ($data['total'] ?? 0),
            estado: (string) ($data['estado'] ?? ''),
            receptorRfc: (string) ($data['receptor_rfc'] ?? ''),
            receptorNombre: (string) ($data['receptor_nombre'] ?? ''),
            fechaEmision: (string) ($data['fecha_emision'] ?? ''),
            fechaTimbrado: isset($data['fecha_timbrado']) && $data['fecha_timbrado'] !== null
                ? (string) $data['fecha_timbrado']
                : null,
            createdAt: (string) ($data['created_at'] ?? ''),
        );
    }
}
