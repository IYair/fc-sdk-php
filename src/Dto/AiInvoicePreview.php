<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class AiInvoicePreview
{
    /**
     * @param array<string, mixed> $preview
     * @param array<int, string> $warnings
     */
    public function __construct(
        public readonly array $preview,
        public readonly float $confidence,
        public readonly array $warnings,
        public readonly string $confirmationToken,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $preview = [];
        if (isset($data['preview']) && is_array($data['preview'])) {
            /** @var array<string, mixed> $preview */
            $preview = $data['preview'];
        }

        $warnings = [];
        if (isset($data['warnings']) && is_array($data['warnings'])) {
            foreach ($data['warnings'] as $w) {
                if (is_string($w)) {
                    $warnings[] = $w;
                }
            }
        }

        return new self(
            preview: $preview,
            confidence: (float) ($data['confidence'] ?? 0),
            warnings: $warnings,
            confirmationToken: (string) ($data['confirmation_token'] ?? ''),
        );
    }
}
