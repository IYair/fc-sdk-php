<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit\Resources;

use FactuLink\HttpClient;
use FactuLink\Resources\ClientsResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ClientsResourceTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $history = [];

    private function makeResource(MockHandler $mock): ClientsResource
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $client = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);

        return new ClientsResource($client);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(): array
    {
        return [
            'id' => 'cli_1',
            'rfc' => 'XAXX010101000',
            'nombre' => 'Cliente',
            'regimen_fiscal' => '601',
            'domicilio_fiscal' => '06600',
            'uso_cfdi' => 'G03',
            'email' => 'a@b.com',
            'created_at' => '2026-05-02',
        ];
    }

    public function testCreateReturnsClient(): void
    {
        $mock = new MockHandler([new Response(201, ['Content-Type' => 'application/json'], (string) json_encode($this->fixture()))]);
        $resource = $this->makeResource($mock);

        $cli = $resource->create(['rfc' => 'XAXX010101000', 'nombre' => 'Cliente']);

        $this->assertSame('cli_1', $cli->id);
        $this->assertSame('XAXX010101000', $cli->rfc);
    }

    public function testListUsesQueryParam(): void
    {
        $body = ['data' => [$this->fixture()], 'pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 50]];
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($body))]);
        $resource = $this->makeResource($mock);

        $page = $resource->list(['q' => 'cliente']);

        $this->assertCount(1, $page->data);
        $this->assertStringContainsString('q=cliente', (string) $this->history[0]['request']->getUri());
    }

    public function testUpdateUsesPatch(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($this->fixture()))]);
        $resource = $this->makeResource($mock);

        $resource->update('cli_1', ['email' => 'nuevo@b.com']);

        $this->assertSame('PATCH', $this->history[0]['request']->getMethod());
    }

    public function testDeleteUsesDelete(): void
    {
        $mock = new MockHandler([new Response(204)]);
        $resource = $this->makeResource($mock);

        $resource->delete('cli_1');

        $this->assertSame('DELETE', $this->history[0]['request']->getMethod());
        $this->assertStringEndsWith('/api/v1/clients/cli_1', (string) $this->history[0]['request']->getUri());
    }
}
