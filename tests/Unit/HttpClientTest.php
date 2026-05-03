<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit;

use FactuLink\Errors\ApiError;
use FactuLink\Errors\AuthError;
use FactuLink\Errors\RateLimitError;
use FactuLink\HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class HttpClientTest extends TestCase
{
    /** @var array<int, array{request: RequestInterface, options: array<string, mixed>}> */
    private array $history = [];

    private function makeClient(MockHandler $mock, int $retries = 2): HttpClient
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        return new HttpClient([
            'apiKey' => 'sk_test_abc123',
            'baseUrl' => 'https://api.factulink.com.mx',
            'timeout' => 5,
            'retries' => $retries,
            'handler' => $stack,
            'sleeper' => static function (int $microseconds): void {
                // no-op for tests
            },
        ]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonResponse(array $body, int $status = 200, string $retryAfter = ''): Response
    {
        $headers = ['Content-Type' => 'application/json'];
        if ($retryAfter !== '') {
            $headers['Retry-After'] = $retryAfter;
        }

        return new Response($status, $headers, (string) json_encode($body));
    }

    public function testGetSendsAuthorizationHeader(): void
    {
        $mock = new MockHandler([$this->jsonResponse(['id' => '1', 'name' => 'test'])]);
        $client = $this->makeClient($mock);

        $client->get('/v1/clients');

        $this->assertCount(1, $this->history);
        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://api.factulink.com.mx/v1/clients', (string) $request->getUri());
        $this->assertSame('Bearer sk_test_abc123', $request->getHeaderLine('Authorization'));
        $this->assertStringStartsWith('factulink-php/', $request->getHeaderLine('User-Agent'));
    }

    public function testPostSendsJsonBodyAndReturnsParsedResponse(): void
    {
        $mock = new MockHandler([$this->jsonResponse(['id' => '42', 'rfc' => 'XAXX010101000'], 201)]);
        $client = $this->makeClient($mock);

        $result = $client->post('/v1/clients', ['rfc' => 'XAXX010101000', 'nombre' => 'Test']);

        $this->assertCount(1, $this->history);
        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));

        $sent = json_decode((string) $request->getBody(), true);
        $this->assertSame(['rfc' => 'XAXX010101000', 'nombre' => 'Test'], $sent);
        $this->assertSame(['id' => '42', 'rfc' => 'XAXX010101000'], $result);
    }

    public function test401ResponseThrowsAuthError(): void
    {
        $mock = new MockHandler([
            $this->jsonResponse(['error' => ['code' => 'AUTH_ERROR', 'message' => 'No autenticado', 'details' => []]], 401),
        ]);
        $client = $this->makeClient($mock);

        $this->expectException(AuthError::class);
        $client->get('/v1/clients');
    }

    public function test429ResponseThrowsRateLimitErrorWithRetryAfter(): void
    {
        $mock = new MockHandler([
            $this->jsonResponse(['error' => ['code' => 'RATE_LIMIT', 'message' => 'Rate limit exceeded']], 429, '30'),
            $this->jsonResponse(['error' => ['code' => 'RATE_LIMIT', 'message' => 'Rate limit exceeded']], 429, '30'),
            $this->jsonResponse(['error' => ['code' => 'RATE_LIMIT', 'message' => 'Rate limit exceeded']], 429, '30'),
        ]);
        $client = $this->makeClient($mock);

        try {
            $client->get('/v1/clients');
            $this->fail('Expected RateLimitError');
        } catch (RateLimitError $e) {
            $this->assertSame(30, $e->retryAfter);
        }
    }

    public function test500ResponseRetriesAndSucceedsOnSecondAttempt(): void
    {
        $mock = new MockHandler([
            $this->jsonResponse(['error' => ['code' => 'SERVER_ERROR', 'message' => 'Internal']], 500),
            $this->jsonResponse(['id' => '1']),
        ]);
        $client = $this->makeClient($mock);

        $result = $client->get('/v1/clients');

        $this->assertCount(2, $this->history);
        $this->assertSame(['id' => '1'], $result);
    }

    public function testExhaustsRetriesAndThrowsApiError(): void
    {
        $mock = new MockHandler([
            $this->jsonResponse(['error' => ['code' => 'SERVER_ERROR', 'message' => 'Internal']], 500),
            $this->jsonResponse(['error' => ['code' => 'SERVER_ERROR', 'message' => 'Internal']], 500),
            $this->jsonResponse(['error' => ['code' => 'SERVER_ERROR', 'message' => 'Internal']], 500),
        ]);
        $client = $this->makeClient($mock);

        try {
            $client->get('/v1/clients');
            $this->fail('Expected ApiError');
        } catch (ApiError $e) {
            $this->assertSame(500, $e->status);
            $this->assertSame('SERVER_ERROR', $e->errorCode);
            $this->assertCount(3, $this->history); // 1 initial + 2 retries
        }
    }

    public function testIncludesIdempotencyKeyHeaderWhenProvided(): void
    {
        $mock = new MockHandler([$this->jsonResponse(['id' => '1'])]);
        $client = $this->makeClient($mock);

        $client->post('/v1/cfdis', [], 'idem-key-xyz');

        $this->assertSame('idem-key-xyz', $this->history[0]['request']->getHeaderLine('Idempotency-Key'));
    }

    public function testGetRawReturnsBinaryBody(): void
    {
        $bytes = "%PDF\x00\x01\x02";
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/pdf'], $bytes)]);
        $client = $this->makeClient($mock);

        $result = $client->getRaw('/v1/cfdis/123/pdf');

        $this->assertSame($bytes, $result);
    }

    public function testQueryParametersAreAppendedToUrl(): void
    {
        $mock = new MockHandler([$this->jsonResponse(['data' => [], 'pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 50]])]);
        $client = $this->makeClient($mock);

        $client->get('/v1/cfdis', ['estado' => 'timbrado', 'limit' => 50]);

        $uri = (string) $this->history[0]['request']->getUri();
        $this->assertStringContainsString('estado=timbrado', $uri);
        $this->assertStringContainsString('limit=50', $uri);
    }

    public function testNullParamsAreOmittedFromQuery(): void
    {
        $mock = new MockHandler([$this->jsonResponse([])]);
        $client = $this->makeClient($mock);

        $client->get('/v1/cfdis', ['estado' => 'timbrado', 'serie' => null]);

        $uri = (string) $this->history[0]['request']->getUri();
        $this->assertStringContainsString('estado=timbrado', $uri);
        $this->assertStringNotContainsString('serie', $uri);
    }

    public function testMissingApiKeyThrowsInvalidArgument(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HttpClient(['apiKey' => '']);
    }

    public function testBaseUrlTrailingSlashIsStripped(): void
    {
        $mock = new MockHandler([$this->jsonResponse(['ok' => true])]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        $client = new HttpClient([
            'apiKey' => 'sk_test_x',
            'baseUrl' => 'https://api.factulink.com.mx/',
            'handler' => $stack,
            'sleeper' => static fn () => null,
        ]);
        $client->get('/v1/x');

        $this->assertSame('https://api.factulink.com.mx/v1/x', (string) $this->history[0]['request']->getUri());
    }
}
