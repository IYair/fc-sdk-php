<?php

declare(strict_types=1);

namespace FactuLink\Resources;

use FactuLink\Dto\CatalogItem;
use FactuLink\HttpClient;

final class CatalogsResource
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function products(string $query): array
    {
        return $this->fetchList('/api/v1/catalogs/productos', ['q' => $query]);
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function units(?string $query = null): array
    {
        return $this->fetchList('/api/v1/catalogs/unidades', $query !== null ? ['q' => $query] : []);
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function taxRegimes(): array
    {
        return $this->fetchList('/api/v1/catalogs/regimenes');
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function cfdiUsages(): array
    {
        return $this->fetchList('/api/v1/catalogs/usos-cfdi');
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function paymentForms(): array
    {
        return $this->fetchList('/api/v1/catalogs/formas-pago');
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function paymentMethods(): array
    {
        return $this->fetchList('/api/v1/catalogs/metodos-pago');
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function currencies(): array
    {
        return $this->fetchList('/api/v1/catalogs/monedas');
    }

    /**
     * @return array<int, CatalogItem>
     */
    public function countries(): array
    {
        return $this->fetchList('/api/v1/catalogs/paises');
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<int, CatalogItem>
     */
    private function fetchList(string $path, array $params = []): array
    {
        $data = $this->client->get($path, $params);
        if (!is_array($data)) {
            throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Expected array response from {$path}");
        }
        $items = [];
        foreach ($data as $idx => $row) {
            if (!is_array($row)) {
                throw new \FactuLink\Errors\ApiError(0, 'INVALID_RESPONSE', "Row at index {$idx} from {$path} is not an object");
            }
            /* @var array<string, mixed> $row */
            $items[] = CatalogItem::fromArray($row);
        }

        return $items;
    }
}
