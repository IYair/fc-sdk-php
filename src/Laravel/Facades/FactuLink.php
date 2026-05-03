<?php

declare(strict_types=1);

namespace FactuLink\Laravel\Facades;

use FactuLink\FactuLink as FactuLinkClient;
use FactuLink\Resources\AiResource;
use FactuLink\Resources\ApiKeysResource;
use FactuLink\Resources\CatalogsResource;
use FactuLink\Resources\CertificatesResource;
use FactuLink\Resources\CfdisResource;
use FactuLink\Resources\ClientsResource;
use FactuLink\Resources\WebhooksResource;
use Illuminate\Support\Facades\Facade;

/**
 * @method static CfdisResource cfdis()
 * @method static ClientsResource clients()
 * @method static CertificatesResource certificates()
 * @method static CatalogsResource catalogs()
 * @method static WebhooksResource webhooks()
 * @method static AiResource ai()
 * @method static ApiKeysResource apiKeys()
 *
 * @see FactuLinkClient
 */
class FactuLink extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FactuLinkClient::class;
    }
}
