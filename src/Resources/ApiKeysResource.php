<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\ApiKey;
use FactuLink\HttpClient;

final class ApiKeysResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * @param array{name: string} $params
     */
    public function create(array $params): ApiKey
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/api-keys', $params);

        return ApiKey::fromArray($data);
    }

    /**
     * @return array<int, ApiKey>
     */
    public function list(): array
    {
        $data = $this->client->get('/api/v1/api-keys');
        if (!is_array($data)) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', 'Expected array response from /api/v1/api-keys');
        }
        $items = [];
        foreach ($data as $idx => $row) {
            if (!is_array($row)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "API key row at index {$idx} is not an object");
            }
            /* @var array<string, mixed> $row */
            $items[] = ApiKey::fromArray($row);
        }

        return $items;
    }

    public function revoke(string $id): void
    {
        $this->client->delete('/api/v1/api-keys/' . rawurlencode($id));
    }
}
