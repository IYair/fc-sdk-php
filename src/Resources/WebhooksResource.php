<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\WebhookDelivery;
use FactuLink\Dto\WebhookEndpoint;
use FactuLink\HttpClient;

final class WebhooksResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * @param array{url: string, events: array<int, string>} $params
     */
    public function create(array $params): WebhookEndpoint
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/webhooks', $params);

        return WebhookEndpoint::fromArray($data);
    }

    /**
     * @return array<int, WebhookEndpoint>
     */
    public function list(): array
    {
        $data = $this->client->get('/api/v1/webhooks');
        if (!is_array($data)) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', 'Expected array response from /api/v1/webhooks');
        }
        $items = [];
        foreach ($data as $idx => $row) {
            if (!is_array($row)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Webhook row at index {$idx} is not an object");
            }
            /* @var array<string, mixed> $row */
            $items[] = WebhookEndpoint::fromArray($row);
        }

        return $items;
    }

    /**
     * @param array{url?: string, events?: array<int, string>, estado?: string} $params
     */
    public function update(string $id, array $params): WebhookEndpoint
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->patch('/api/v1/webhooks/' . rawurlencode($id), $params);

        return WebhookEndpoint::fromArray($data);
    }

    public function delete(string $id): void
    {
        $this->client->delete('/api/v1/webhooks/' . rawurlencode($id));
    }

    /**
     * @return array<int, WebhookDelivery>
     */
    public function deliveries(string $id): array
    {
        $path = '/api/v1/webhooks/' . rawurlencode($id) . '/deliveries';
        $data = $this->client->get($path);
        if (!is_array($data)) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Expected array response from {$path}");
        }
        $items = [];
        foreach ($data as $idx => $row) {
            if (!is_array($row)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Delivery row at index {$idx} is not an object");
            }
            /* @var array<string, mixed> $row */
            $items[] = WebhookDelivery::fromArray($row);
        }

        return $items;
    }

    /**
     * @return array{success: bool}
     */
    public function test(string $id): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/webhooks/' . rawurlencode($id) . '/test');

        if (!array_key_exists('success', $data) || !is_bool($data['success'])) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Webhook test response missing boolean 'success' field");
        }

        return ['success' => $data['success']];
    }
}
