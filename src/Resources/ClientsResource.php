<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\Client;
use FactuLink\Dto\PaginatedResponse;
use FactuLink\HttpClient;

final class ClientsResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function create(array $params): Client
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/clients', $params);

        return Client::fromArray($data);
    }

    /**
     * @param array<string, scalar|null> $params
     * @return PaginatedResponse<Client>
     */
    public function list(array $params = []): PaginatedResponse
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/clients', $params);

        return PaginatedResponse::fromArray($data, fn (array $item) => Client::fromArray($item));
    }

    public function get(string $id): Client
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/clients/' . rawurlencode($id));

        return Client::fromArray($data);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function update(string $id, array $params): Client
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->patch('/api/v1/clients/' . rawurlencode($id), $params);

        return Client::fromArray($data);
    }

    public function delete(string $id): void
    {
        $this->client->delete('/api/v1/clients/' . rawurlencode($id));
    }
}
