<?php

declare(strict_types=1);

namespace FactuLink\Dto;

final class WebhookEndpoint
{
    /**
     * @param array<int, string> $events
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly array $events,
        public readonly string $estado,
        public readonly int $consecutiveFailures,
        public readonly string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $events = [];
        if (isset($data['events']) && is_array($data['events'])) {
            foreach ($data['events'] as $event) {
                if (is_string($event)) {
                    $events[] = $event;
                }
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            url: (string) ($data['url'] ?? ''),
            events: $events,
            estado: (string) ($data['estado'] ?? ''),
            consecutiveFailures: (int) ($data['consecutive_failures'] ?? 0),
            createdAt: (string) ($data['created_at'] ?? ''),
        );
    }
}
