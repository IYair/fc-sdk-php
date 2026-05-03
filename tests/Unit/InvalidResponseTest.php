<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit;

use FactuLink\Errors\ApiError;
use FactuLink\HttpClient;
use FactuLink\Resources\ApiKeysResource;
use FactuLink\Resources\CatalogsResource;
use FactuLink\Resources\CfdisResource;
use FactuLink\Resources\WebhooksResource;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class InvalidResponseTest extends TestCase
{
    private function makeClient(MockHandler $mock): HttpClient
    {
        $stack = HandlerStack::create($mock);

        return new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);
    }

    public function testPaginatedResponseMissingDataThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 50]]))]);
        $resource = new CfdisResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage("missing 'data'");
        $resource->list();
    }

    public function testPaginatedResponseMissingPaginationThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['data' => []]))]);
        $resource = new CfdisResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage("missing 'pagination'");
        $resource->list();
    }

    public function testPaginatedResponseNonArrayRowThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            'data' => ['not-an-object'],
            'pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 50],
        ]))]);
        $resource = new CfdisResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage('row at index 0');
        $resource->list();
    }

    public function testCatalogNonArrayResponseThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode('not-an-array'))]);
        $resource = new CatalogsResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $resource->taxRegimes();
    }

    public function testWebhookListNonArrayRowThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['scalar-instead-of-object']))]);
        $resource = new WebhooksResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage('Webhook row at index 0');
        $resource->list();
    }

    public function testApiKeysListNonArrayRowThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([42]))]);
        $resource = new ApiKeysResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage('API key row at index 0');
        $resource->list();
    }

    public function testValidateMissingValidThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['errors' => []]))]);
        $resource = new CfdisResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $this->expectExceptionMessage("'valid' field");
        $resource->validate([]);
    }

    public function testWebhookTestMissingSuccessThrows(): void
    {
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], (string) json_encode(['ok' => true]))]);
        $resource = new WebhooksResource($this->makeClient($mock));

        $this->expectException(ApiError::class);
        $resource->test('wh_1');
    }

    public function testNonJsonErrorBodyAttachesRawSnippetToDetails(): void
    {
        $mock = new MockHandler([new Response(502, ['Content-Type' => 'text/html'], '<html>Bad Gateway from CDN</html>')]);
        $stack = HandlerStack::create($mock);
        $client = new HttpClient([
            'apiKey' => 'sk_test',
            'handler' => $stack,
            'retries' => 0,
            'sleeper' => static fn () => null,
        ]);

        try {
            $client->get('/api/v1/anything');
            $this->fail('Expected ApiError');
        } catch (ApiError $e) {
            $this->assertSame(502, $e->status);
            $this->assertNotEmpty($e->details);
            $this->assertIsArray($e->details[0]);
            $this->assertArrayHasKey('raw_body', $e->details[0]);
            $this->assertStringContainsString('Bad Gateway', (string) $e->details[0]['raw_body']);
            $this->assertSame('text/html', $e->details[0]['content_type'] ?? null);
        }
    }
}
