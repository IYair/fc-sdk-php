<?php

declare(strict_types=1);

namespace FactuLink\Tests\Feature;

use FactuLink\FactuLink;
use FactuLink\Laravel\FactuLinkServiceProvider;
use Orchestra\Testbench\TestCase;

final class LaravelIntegrationTest extends TestCase
{
    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [FactuLinkServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('factulink.api_key', 'sk_test_laravel');
        $app['config']->set('factulink.base_url', 'https://api.factulink.com.mx');
    }

    public function testServiceProviderBindsFactuLinkClient(): void
    {
        /** @var FactuLink $fc */
        $fc = $this->app->make(FactuLink::class);

        $this->assertInstanceOf(FactuLink::class, $fc);
    }

    public function testFactuLinkBindingIsSingleton(): void
    {
        $a = $this->app->make(FactuLink::class);
        $b = $this->app->make(FactuLink::class);

        $this->assertSame($a, $b);
    }

    public function testMissingApiKeyThrowsRuntimeException(): void
    {
        $this->app['config']->set('factulink.api_key', null);
        $this->app->forgetInstance(FactuLink::class);

        $this->expectException(\RuntimeException::class);
        $this->app->make(FactuLink::class);
    }

    public function testInvalidBaseUrlThrowsInsteadOfSilentDefault(): void
    {
        $this->app['config']->set('factulink.base_url', ['array', 'instead', 'of', 'string']);
        $this->app->forgetInstance(FactuLink::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('FACTULINK_BASE_URL');
        $this->app->make(FactuLink::class);
    }

    public function testEmptyBaseUrlStringThrows(): void
    {
        $this->app['config']->set('factulink.base_url', '');
        $this->app->forgetInstance(FactuLink::class);

        $this->expectException(\RuntimeException::class);
        $this->app->make(FactuLink::class);
    }

    public function testZeroTimeoutThrows(): void
    {
        $this->app['config']->set('factulink.timeout', 0);
        $this->app->forgetInstance(FactuLink::class);

        $this->expectException(\RuntimeException::class);
        $this->app->make(FactuLink::class);
    }

    public function testInvalidTimeoutThrows(): void
    {
        $this->app['config']->set('factulink.timeout', 'thirty');
        $this->app->forgetInstance(FactuLink::class);

        $this->expectException(\RuntimeException::class);
        $this->app->make(FactuLink::class);
    }
}
