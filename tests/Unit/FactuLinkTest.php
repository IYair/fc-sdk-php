<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit;

use FactuLink\FactuLink;
use FactuLink\HttpClient;
use FactuLink\Resources\AiResource;
use FactuLink\Resources\ApiKeysResource;
use FactuLink\Resources\CatalogsResource;
use FactuLink\Resources\CertificatesResource;
use FactuLink\Resources\CfdisResource;
use FactuLink\Resources\ClientsResource;
use FactuLink\Resources\WebhooksResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use PHPUnit\Framework\TestCase;

final class FactuLinkTest extends TestCase
{
    public function testExposesAllResources(): void
    {
        $fc = new FactuLink([
            'apiKey' => 'sk_test',
            'handler' => HandlerStack::create(new MockHandler()),
            'sleeper' => static fn () => null,
        ]);

        $this->assertInstanceOf(CfdisResource::class, $fc->cfdis);
        $this->assertInstanceOf(ClientsResource::class, $fc->clients);
        $this->assertInstanceOf(CertificatesResource::class, $fc->certificates);
        $this->assertInstanceOf(CatalogsResource::class, $fc->catalogs);
        $this->assertInstanceOf(WebhooksResource::class, $fc->webhooks);
        $this->assertInstanceOf(AiResource::class, $fc->ai);
        $this->assertInstanceOf(ApiKeysResource::class, $fc->apiKeys);
    }

    public function testMethodAccessorsMatchProperties(): void
    {
        $fc = new FactuLink([
            'apiKey' => 'sk_test',
            'handler' => HandlerStack::create(new MockHandler()),
            'sleeper' => static fn () => null,
        ]);

        $this->assertSame($fc->cfdis, $fc->cfdis());
        $this->assertSame($fc->webhooks, $fc->webhooks());
    }

    public function testAcceptsExistingHttpClient(): void
    {
        $http = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => HandlerStack::create(new MockHandler()),
            'sleeper' => static fn () => null,
        ]);

        $fc = new FactuLink($http);

        $this->assertSame($http, $fc->http());
    }
}
