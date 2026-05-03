<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class WebhookDelivery
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $id,
        public readonly string $endpointId,
        public readonly string $eventType,
        public readonly array $payload,
        public readonly ?int $responseCode,
        public readonly ?string $responseBody,
        public readonly int $attempts,
        public readonly string $estado,
        public readonly string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $payload = [];
        if (isset($data['payload']) && is_array($data['payload'])) {
            /** @var array<string, mixed> $payload */
            $payload = $data['payload'];
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            endpointId: (string) ($data['endpoint_id'] ?? ''),
            eventType: (string) ($data['event_type'] ?? ''),
            payload: $payload,
            responseCode: isset($data['response_code']) && $data['response_code'] !== null
                ? (int) $data['response_code']
                : null,
            responseBody: isset($data['response_body']) && $data['response_body'] !== null
                ? (string) $data['response_body']
                : null,
            attempts: (int) ($data['attempts'] ?? 0),
            estado: (string) ($data['estado'] ?? ''),
            createdAt: (string) ($data['created_at'] ?? ''),
        );
    }
}
