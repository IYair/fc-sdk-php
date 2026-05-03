<?php

declare(strict_types=1);

namespace FactuLink;

use FactuLink\Errors\ApiError;
use FactuLink\Errors\AuthError;
use FactuLink\Errors\RateLimitError;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\ResponseInterface;

final class HttpClient
{
    public const SDK_VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.factulink.com.mx';
    public const DEFAULT_TIMEOUT = 30;
    public const DEFAULT_RETRIES = 2;
    public const RETRYABLE_STATUS = [429, 500, 502, 503, 504];

    private readonly string $apiKey;
    private readonly string $baseUrl;
    private readonly int $timeout;
    private readonly int $maxRetries;
    private readonly ClientInterface $http;
    /** @var callable */
    private $sleeper;

    /**
     * @param array{
     *     apiKey: string,
     *     baseUrl?: string,
     *     timeout?: int,
     *     retries?: int,
     *     handler?: HandlerStack,
     *     httpClient?: ClientInterface,
     *     sleeper?: callable,
     * } $config
     */
    public function __construct(array $config)
    {
        if (empty($config['apiKey'])) {
            throw new \InvalidArgumentException('apiKey is required');
        }

        $this->apiKey = $config['apiKey'];
        $this->baseUrl = rtrim($config['baseUrl'] ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = $config['timeout'] ?? self::DEFAULT_TIMEOUT;
        $this->maxRetries = $config['retries'] ?? self::DEFAULT_RETRIES;
        $this->sleeper = $config['sleeper'] ?? static function (int $microseconds): void {
            usleep($microseconds);
        };

        if (isset($config['httpClient'])) {
            $this->http = $config['httpClient'];
        } else {
            $clientConfig = [
                'http_errors' => false,
                'timeout' => $this->timeout,
                'connect_timeout' => $this->timeout,
            ];
            if (isset($config['handler'])) {
                $clientConfig['handler'] = $config['handler'];
            }
            $this->http = new GuzzleClient($clientConfig);
        }
    }

    /**
     * @param array<string, scalar|null> $params
     */
    public function get(string $path, array $params = [], ?string $idempotencyKey = null): mixed
    {
        return $this->request('GET', $path, null, $params, $idempotencyKey);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function post(string $path, ?array $body = null, ?string $idempotencyKey = null): mixed
    {
        return $this->request('POST', $path, $body, [], $idempotencyKey);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function patch(string $path, ?array $body = null, ?string $idempotencyKey = null): mixed
    {
        return $this->request('PATCH', $path, $body, [], $idempotencyKey);
    }

    public function delete(string $path, ?string $idempotencyKey = null): mixed
    {
        return $this->request('DELETE', $path, null, [], $idempotencyKey);
    }

    /**
     * Raw binary GET. Returns response body as string of bytes.
     */
    public function getRaw(string $path): string
    {
        $url = $this->buildUrl($path);
        $headers = $this->buildHeaders(json: false);

        try {
            $response = $this->http->request('GET', $url, [
                'headers' => $headers,
                'timeout' => $this->timeout,
            ]);
        } catch (ConnectException|RequestException $e) {
            $response = $this->extractResponse($e);
            if ($response === null) {
                throw $e;
            }
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw $this->buildError($response);
        }

        return (string) $response->getBody();
    }

    /**
     * Multipart POST for file uploads (CSDs).
     *
     * @param array<int, array{name: string, contents: mixed, filename?: string, headers?: array<string, string>}> $multipart
     */
    public function postMultipart(string $path, array $multipart): mixed
    {
        $url = $this->buildUrl($path);
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'User-Agent' => 'factulink-php/' . self::SDK_VERSION,
            'Accept' => 'application/json',
        ];

        try {
            $response = $this->http->request('POST', $url, [
                'headers' => $headers,
                'multipart' => $multipart,
                'timeout' => $this->timeout,
            ]);
        } catch (ConnectException|RequestException $e) {
            $response = $this->extractResponse($e);
            if ($response === null) {
                throw $e;
            }
        }

        return $this->handleResponse($response);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, scalar|null> $params
     */
    private function request(
        string $method,
        string $path,
        ?array $body,
        array $params,
        ?string $idempotencyKey,
    ): mixed {
        $url = $this->buildUrl($path, $params);
        $headers = $this->buildHeaders(json: $body !== null || $method === 'POST' || $method === 'PATCH');

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $options = [
            'headers' => $headers,
            'timeout' => $this->timeout,
        ];
        if ($body !== null) {
            $options['body'] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        }

        $lastError = null;

        for ($attempt = 0; $attempt <= $this->maxRetries; ++$attempt) {
            if ($attempt > 0) {
                $backoffMs = min(1000 * (2 ** ($attempt - 1)), 10_000);
                ($this->sleeper)($backoffMs * 1000);
            }

            try {
                $response = $this->http->request($method, $url, $options);
            } catch (ConnectException $e) {
                // Network-level error — do not retry
                throw $e;
            } catch (RequestException $e) {
                $extracted = $this->extractResponse($e);
                if ($extracted === null) {
                    throw $e;
                }
                $response = $extracted;
            } catch (GuzzleException $e) {
                throw $e;
            }

            $status = $response->getStatusCode();
            $isOk = $status >= 200 && $status < 300;

            if (!$isOk && in_array($status, self::RETRYABLE_STATUS, true) && $attempt < $this->maxRetries) {
                $lastError = $this->buildError($response);
                continue;
            }

            if (!$isOk) {
                throw $this->buildError($response);
            }

            return $this->handleResponse($response);
        }

        throw $lastError ?? new ApiError(0, 'UNKNOWN_ERROR', 'Retry loop exhausted without response');
    }

    private function handleResponse(ResponseInterface $response): mixed
    {
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw $this->buildError($response);
        }

        $body = (string) $response->getBody();
        if ($body === '') {
            return null;
        }

        try {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiError($status, 'INVALID_RESPONSE', 'Invalid JSON response: ' . $e->getMessage());
        }
    }

    private function buildError(ResponseInterface $response): ApiError
    {
        $status = $response->getStatusCode();

        if ($status === 401) {
            return new AuthError();
        }

        if ($status === 429) {
            $headerValue = $response->getHeaderLine('Retry-After');
            $retryAfter = is_numeric($headerValue) ? (int) $headerValue : 60;

            return new RateLimitError($retryAfter);
        }

        $code = 'API_ERROR';
        $message = "HTTP {$status}";
        $details = [];

        $body = (string) $response->getBody();
        if ($body !== '') {
            try {
                $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded) && isset($decoded['error']) && is_array($decoded['error'])) {
                    $err = $decoded['error'];
                    $code = is_string($err['code'] ?? null) ? $err['code'] : $code;
                    $message = is_string($err['message'] ?? null) ? $err['message'] : $message;
                    if (isset($err['details']) && is_array($err['details'])) {
                        $details = $err['details'];
                    }
                }
            } catch (\JsonException $e) {
                // Surface non-JSON error bodies (HTML proxy errors, plain-text gateway timeouts)
                // by attaching a truncated snippet to details so consumers can debug upstream issues.
                $snippet = strlen($body) > 512 ? substr($body, 0, 512) . '…' : $body;
                $details = [
                    [
                        'parse_error' => $e->getMessage(),
                        'raw_body' => $snippet,
                        'content_type' => $response->getHeaderLine('Content-Type'),
                    ],
                ];
            }
        }

        return new ApiError($status, $code, $message, $details);
    }

    private function extractResponse(\Throwable $e): ?ResponseInterface
    {
        if ($e instanceof RequestException && $e->hasResponse()) {
            return $e->getResponse();
        }

        return null;
    }

    /**
     * @param array<string, scalar|null> $params
     */
    private function buildUrl(string $path, array $params = []): string
    {
        $url = $this->baseUrl . $path;
        $query = [];
        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }
            $query[$key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $url;
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(bool $json = true): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'User-Agent' => 'factulink-php/' . self::SDK_VERSION,
            'Accept' => 'application/json',
        ];
        if ($json) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }
}
