<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit\Resources;

use FactuLink\HttpClient;
use FactuLink\Resources\CatalogsResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class CatalogsResourceTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $history = [];

    private function makeResource(MockHandler $mock): CatalogsResource
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $client = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);

        return new CatalogsResource($client);
    }

    public function testProductsAddsQueryParam(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            ['clave' => '01010101', 'descripcion' => 'No existe en el catalogo'],
        ]))]);
        $resource = $this->makeResource($mock);

        $items = $resource->products('laptop');

        $this->assertCount(1, $items);
        $this->assertSame('01010101', $items[0]->clave);
        $this->assertStringContainsString('q=laptop', (string) $this->history[0]['request']->getUri());
    }

    public function testTaxRegimesNoQuery(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            ['clave' => '601', 'descripcion' => 'General de Ley'],
        ]))]);
        $resource = $this->makeResource($mock);

        $items = $resource->taxRegimes();

        $this->assertCount(1, $items);
        $this->assertSame('601', $items[0]->clave);
    }

    public function testUnitsOptionalQuery(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([]))]);
        $resource = $this->makeResource($mock);

        $resource->units();

        $uri = (string) $this->history[0]['request']->getUri();
        $this->assertStringNotContainsString('q=', $uri);
    }
}
