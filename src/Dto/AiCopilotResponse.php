<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class AiCopilotResponse
{
    /**
     * @param array<int, array{type: string, reference: string}> $sources
     */
    public function __construct(
        public readonly string $answer,
        public readonly array $sources,
        public readonly string $conversationId,
        public readonly string $disclaimer,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $sources = [];
        if (isset($data['sources']) && is_array($data['sources'])) {
            foreach ($data['sources'] as $src) {
                if (is_array($src) && isset($src['type'], $src['reference'])
                    && is_string($src['type']) && is_string($src['reference'])) {
                    $sources[] = ['type' => $src['type'], 'reference' => $src['reference']];
                }
            }
        }

        return new self(
            answer: (string) ($data['answer'] ?? ''),
            sources: $sources,
            conversationId: (string) ($data['conversation_id'] ?? ''),
            disclaimer: (string) ($data['disclaimer'] ?? ''),
        );
    }
}
