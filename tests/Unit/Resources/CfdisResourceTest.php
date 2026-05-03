<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit\Resources;

use FactuLink\Dto\Cfdi;
use FactuLink\HttpClient;
use FactuLink\Resources\CfdisResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class CfdisResourceTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $history = [];

    private function makeResource(MockHandler $mock): CfdisResource
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        $client = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);

        return new CfdisResource($client);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixtureCfdi(string $uuid = 'aaaa-bbbb-cccc'): array
    {
        return [
            'id' => 'cfdi_1',
            'uuid' => $uuid,
            'tipo' => 'I',
            'serie' => 'A',
            'folio' => 1,
            'subtotal' => 1500.0,
            'total' => 1740.0,
            'estado' => 'timbrado',
            'receptor_rfc' => 'XAXX010101000',
            'receptor_nombre' => 'Cliente Test',
            'fecha_emision' => '2026-05-02T12:00:00Z',
            'fecha_timbrado' => '2026-05-02T12:00:01Z',
            'created_at' => '2026-05-02T12:00:00Z',
        ];
    }

    public function testCreatePostsAndReturnsCfdi(): void
    {
        $mock = new MockHandler([
            new Response(201, ['Content-Type' => 'application/json'], (string) json_encode($this->fixtureCfdi())),
        ]);
        $resource = $this->makeResource($mock);

        $cfdi = $resource->create(['tipo' => 'I'], idempotencyKey: 'idem-1');

        $this->assertInstanceOf(Cfdi::class, $cfdi);
        $this->assertSame('aaaa-bbbb-cccc', $cfdi->uuid);
        $this->assertSame('idem-1', $this->history[0]['request']->getHeaderLine('Idempotency-Key'));
    }

    public function testListReturnsPaginatedResponse(): void
    {
        $body = [
            'data' => [$this->fixtureCfdi('uuid-1'), $this->fixtureCfdi('uuid-2')],
            'pagination' => ['has_more' => true, 'next_cursor' => 'cur_2', 'limit' => 50],
        ];
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($body))]);
        $resource = $this->makeResource($mock);

        $page = $resource->list(['estado' => 'timbrado']);

        $this->assertCount(2, $page->data);
        $this->assertTrue($page->pagination->hasMore);
        $this->assertSame('cur_2', $page->pagination->nextCursor);
    }

    public function testGetReturnsCfdi(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($this->fixtureCfdi('uuid-z')))]);
        $resource = $this->makeResource($mock);

        $cfdi = $resource->get('uuid-z');

        $this->assertSame('uuid-z', $cfdi->uuid);
        $this->assertStringEndsWith('/api/v1/cfdis/uuid-z', (string) $this->history[0]['request']->getUri());
    }

    public function testCancelPostsToCancelEndpoint(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['id' => 'c1', 'uuid' => 'uuid-z', 'tipo' => 'I', 'subtotal' => 0, 'total' => 0, 'estado' => 'cancelado', 'receptor_rfc' => '', 'receptor_nombre' => '', 'fecha_emision' => '', 'created_at' => '']))]);
        $resource = $this->makeResource($mock);

        $cfdi = $resource->cancel('uuid-z', ['motivo' => '02']);

        $this->assertSame('cancelado', $cfdi->estado);
        $this->assertStringEndsWith('/api/v1/cfdis/uuid-z/cancel', (string) $this->history[0]['request']->getUri());
    }

    public function testDownloadXmlReturnsRawBytes(): void
    {
        $xml = '<?xml version="1.0"?><cfdi:Comprobante/>';
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/xml'], $xml)]);
        $resource = $this->makeResource($mock);

        $bytes = $resource->downloadXml('uuid-z');

        $this->assertSame($xml, $bytes);
    }

    public function testListAutoPaginateYieldsAllPages(): void
    {
        $page1 = [
            'data' => [$this->fixtureCfdi('u1')],
            'pagination' => ['has_more' => true, 'next_cursor' => 'cur_2', 'limit' => 1],
        ];
        $page2 = [
            'data' => [$this->fixtureCfdi('u2')],
            'pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 1],
        ];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($page1)),
            new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($page2)),
        ]);
        $resource = $this->makeResource($mock);

        $uuids = [];
        foreach ($resource->listAutoPaginate() as $cfdi) {
            $uuids[] = $cfdi->uuid;
        }

        $this->assertSame(['u1', 'u2'], $uuids);

        $secondUri = (string) $this->history[1]['request']->getUri();
        $this->assertStringContainsString('cursor=cur_2', $secondUri);
    }
}
