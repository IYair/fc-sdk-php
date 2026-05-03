<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class SatStatus
{
    public function __construct(
        public readonly string $estado,
        public readonly string $esCancelable,
        public readonly ?string $estatusCancelacion,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            estado: (string) ($data['estado'] ?? ''),
            esCancelable: (string) ($data['es_cancelable'] ?? ''),
            estatusCancelacion: isset($data['estatus_cancelacion']) && $data['estatus_cancelacion'] !== null
                ? (string) $data['estatus_cancelacion']
                : null,
        );
    }
}
