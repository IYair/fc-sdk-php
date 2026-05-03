<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\Cfdi;
use FactuLink\Dto\PaginatedResponse;
use FactuLink\Dto\SatStatus;
use FactuLink\HttpClient;

final class CfdisResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function create(array $params, ?string $idempotencyKey = null): Cfdi
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/cfdis', $params, $idempotencyKey);

        return Cfdi::fromArray($data);
    }

    /**
     * @param array<string, scalar|null> $params
     * @return PaginatedResponse<Cfdi>
     */
    public function list(array $params = []): PaginatedResponse
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/cfdis', $params);

        return PaginatedResponse::fromArray($data, fn (array $item) => Cfdi::fromArray($item));
    }

    public function get(string $uuid): Cfdi
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/cfdis/' . rawurlencode($uuid));

        return Cfdi::fromArray($data);
    }

    /**
     * @param array{motivo: string, sustitucion?: string} $params
     */
    public function cancel(string $uuid, array $params): Cfdi
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/cfdis/' . rawurlencode($uuid) . '/cancel', $params);

        return Cfdi::fromArray($data);
    }

    public function downloadXml(string $uuid): string
    {
        return $this->client->getRaw('/api/v1/cfdis/' . rawurlencode($uuid) . '/xml');
    }

    public function downloadPdf(string $uuid): string
    {
        return $this->client->getRaw('/api/v1/cfdis/' . rawurlencode($uuid) . '/pdf');
    }

    public function satStatus(string $uuid): SatStatus
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->get('/api/v1/cfdis/' . rawurlencode($uuid) . '/sat-status');

        return SatStatus::fromArray($data);
    }

    /**
     * @param array<string, mixed> $params
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function validate(array $params): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->client->post('/api/v1/cfdis/validate', $params);

        if (!array_key_exists('valid', $data) || !is_bool($data['valid'])) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Validate response missing boolean 'valid' field");
        }
        $errorsRaw = $data['errors'] ?? [];
        if (!is_array($errorsRaw)) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Validate response 'errors' is not an array");
        }
        $errors = [];
        foreach ($errorsRaw as $err) {
            if (!is_string($err)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', 'Validate response contains non-string error entry');
            }
            $errors[] = $err;
        }

        return [
            'valid' => $data['valid'],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, scalar|null> $params
     * @return \Generator<int, Cfdi>
     */
    public function listAutoPaginate(array $params = []): \Generator
    {
        $cursor = null;
        do {
            $query = $params;
            if ($cursor !== null) {
                $query['cursor'] = $cursor;
            }
            $page = $this->list($query);
            foreach ($page->data as $item) {
                yield $item;
            }
            $cursor = $page->pagination->hasMore ? $page->pagination->nextCursor : null;
        } while ($cursor !== null);
    }
}
