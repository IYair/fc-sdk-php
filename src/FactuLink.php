<?php

declare(strict_types=1);

namespace FactuLink;

use FactuLink\Resources\AiResource;
use FactuLink\Resources\ApiKeysResource;
use FactuLink\Resources\CatalogsResource;
use FactuLink\Resources\CertificatesResource;
use FactuLink\Resources\CfdisResource;
use FactuLink\Resources\ClientsResource;
use FactuLink\Resources\WebhooksResource;

final class FactuLink
{
    public readonly CfdisResource $cfdis;
    public readonly ClientsResource $clients;
    public readonly CertificatesResource $certificates;
    public readonly CatalogsResource $catalogs;
    public readonly WebhooksResource $webhooks;
    public readonly AiResource $ai;
    public readonly ApiKeysResource $apiKeys;

    private readonly HttpClient $http;

    /**
     * @param array{
     *     apiKey: string,
     *     baseUrl?: string,
     *     timeout?: int,
     *     retries?: int,
     *     handler?: \GuzzleHttp\HandlerStack,
     *     httpClient?: \GuzzleHttp\ClientInterface,
     *     sleeper?: callable,
     * }|HttpClient $config
     */
    public function __construct(array|HttpClient $config)
    {
        $this->http = $config instanceof HttpClient ? $config : new HttpClient($config);

        $this->cfdis = new CfdisResource($this->http);
        $this->clients = new ClientsResource($this->http);
        $this->certificates = new CertificatesResource($this->http);
        $this->catalogs = new CatalogsResource($this->http);
        $this->webhooks = new WebhooksResource($this->http);
        $this->ai = new AiResource($this->http);
        $this->apiKeys = new ApiKeysResource($this->http);
    }

    public function http(): HttpClient
    {
        return $this->http;
    }

    public function cfdis(): CfdisResource
    {
        return $this->cfdis;
    }

    public function clients(): ClientsResource
    {
        return $this->clients;
    }

    public function certificates(): CertificatesResource
    {
        return $this->certificates;
    }

    public function catalogs(): CatalogsResource
    {
        return $this->catalogs;
    }

    public function webhooks(): WebhooksResource
    {
        return $this->webhooks;
    }

    public function ai(): AiResource
    {
        return $this->ai;
    }

    public function apiKeys(): ApiKeysResource
    {
        return $this->apiKeys;
    }
}
