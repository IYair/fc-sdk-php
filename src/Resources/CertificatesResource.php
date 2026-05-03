<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\Certificate;
use FactuLink\Dto\PaginatedResponse;
use FactuLink\HttpClient;

final class CertificatesResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * Upload CSD certificate.
     *
     * @param string $cer Binary contents of .cer file
     * @param string $key Binary contents of .key file
     * @param string $password Private key password
     */
    public function upload(string $cer, string $key, string $password): Certificate
    {
        $multipart = [
            ['name' => 'cer', 'contents' => $cer, 'filename' => 'cert.cer'],
            ['name' => 'key', 'contents' => $key, 'filename' => 'cert.key'],
            ['name' => 'password', 'contents' => $password],
        ];
        /** @var array<string, mixed> $data */
        $data = $this->client->postMultipart('/api/v1/csds', $multipart);

        return Certificate::fromArray($data);
    }

    /**
     * @return PaginatedResponse<Certificate>
     */
    public function list(): PaginatedResponse
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/csds');

        return PaginatedResponse::fromArray($data, fn (array $item) => Certificate::fromArray($item));
    }

    public function get(string $id): Certificate
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/csds/' . rawurlencode($id));

        return Certificate::fromArray($data);
    }

    /**
     * @param array{es_default?: bool} $params
     */
    public function update(string $id, array $params): Certificate
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->patch('/api/v1/csds/' . rawurlencode($id), $params);

        return Certificate::fromArray($data);
    }

    public function delete(string $id): void
    {
        $this->client->delete('/api/v1/csds/' . rawurlencode($id));
    }
}
