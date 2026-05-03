<?php

declare(strict_types=1);

namespace FactuLink\Tests\Unit;

use FactuLink\Errors\ApiError;
use FactuLink\Errors\AuthError;
use FactuLink\Errors\FactuLinkError;
use FactuLink\Errors\RateLimitError;
use PHPUnit\Framework\TestCase;

final class ErrorsTest extends TestCase
{
    public function testApiErrorCarriesStatusCodeAndDetails(): void
    {
        $err = new ApiError(422, 'VALIDATION_FAILED', 'Invalid', [['field' => 'rfc', 'msg' => 'bad']]);

        $this->assertSame(422, $err->status);
        $this->assertSame('VALIDATION_FAILED', $err->errorCode);
        $this->assertSame('VALIDATION_FAILED', $err->code());
        $this->assertSame('Invalid', $err->getMessage());
        $this->assertCount(1, $err->details);
    }

    public function testAuthErrorIsApiErrorWith401(): void
    {
        $err = new AuthError();

        $this->assertInstanceOf(ApiError::class, $err);
        $this->assertInstanceOf(FactuLinkError::class, $err);
        $this->assertSame(401, $err->status);
        $this->assertSame('AUTH_ERROR', $err->errorCode);
    }

    public function testRateLimitErrorExposesRetryAfter(): void
    {
        $err = new RateLimitError(45);

        $this->assertSame(429, $err->status);
        $this->assertSame(45, $err->retryAfter);
        $this->assertStringContainsString('45', $err->getMessage());
    }
}
