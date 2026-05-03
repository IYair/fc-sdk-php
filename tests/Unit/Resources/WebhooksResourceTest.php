<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit\Resources;

use FactuLink\HttpClient;
use FactuLink\Resources\WebhooksResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class WebhooksResourceTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $history = [];

    private function makeResource(MockHandler $mock): WebhooksResource
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $client = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);

        return new WebhooksResource($client);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $id = 'wh_1'): array
    {
        return [
            'id' => $id,
            'url' => 'https://hooks.example.com/x',
            'events' => ['cfdi.created'],
            'estado' => 'ACTIVO',
            'consecutive_failures' => 0,
            'created_at' => '2026-05-02',
        ];
    }

    public function testCreateReturnsEndpoint(): void
    {
        $mock = new MockHandler([new Response(201, ['Content-Type' => 'application/json'], (string) json_encode($this->fixture()))]);
        $resource = $this->makeResource($mock);

        $wh = $resource->create(['url' => 'https://hooks.example.com/x', 'events' => ['cfdi.created']]);

        $this->assertSame('wh_1', $wh->id);
        $this->assertSame(['cfdi.created'], $wh->events);
    }

    public function testListReturnsArray(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([$this->fixture('a'), $this->fixture('b')]))]);
        $resource = $this->makeResource($mock);

        $items = $resource->list();

        $this->assertCount(2, $items);
        $this->assertSame('a', $items[0]->id);
    }

    public function testTestReturnsSuccessFlag(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['success' => true]))]);
        $resource = $this->makeResource($mock);

        $result = $resource->test('wh_1');

        $this->assertTrue($result['success']);
    }
}
