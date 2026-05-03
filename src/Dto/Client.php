<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class Client
{
    public function __construct(
        public readonly string $id,
        public readonly string $rfc,
        public readonly string $nombre,
        public readonly string $regimenFiscal,
        public readonly string $domicilioFiscal,
        public readonly string $usoCfdi,
        public readonly ?string $email,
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
            rfc: (string) ($data['rfc'] ?? ''),
            nombre: (string) ($data['nombre'] ?? ''),
            regimenFiscal: (string) ($data['regimen_fiscal'] ?? ''),
            domicilioFiscal: (string) ($data['domicilio_fiscal'] ?? ''),
            usoCfdi: (string) ($data['uso_cfdi'] ?? ''),
            email: isset($data['email']) && $data['email'] !== null ? (string) $data['email'] : null,
            createdAt: (string) ($data['created_at'] ?? ''),
        );
    }
}
