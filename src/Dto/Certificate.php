<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class Certificate
{
    public function __construct(
        public readonly string $id,
        public readonly string $numeroCertificado,
        public readonly string $rfc,
        public readonly string $vigenteDesde,
        public readonly string $vigenteHasta,
        public readonly string $estado,
        public readonly bool $esDefault,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            numeroCertificado: (string) ($data['numero_certificado'] ?? ''),
            rfc: (string) ($data['rfc'] ?? ''),
            vigenteDesde: (string) ($data['vigente_desde'] ?? ''),
            vigenteHasta: (string) ($data['vigente_hasta'] ?? ''),
            estado: (string) ($data['estado'] ?? ''),
            esDefault: (bool) ($data['es_default'] ?? false),
        );
    }
}
