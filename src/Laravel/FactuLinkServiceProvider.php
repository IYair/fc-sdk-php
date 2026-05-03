<?php

declare(strict_types=1);

namespace FactuLink\Laravel;

use FactuLink\FactuLink;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;

class FactuLinkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/factulink.php', 'factulink');

        $this->app->singleton(FactuLink::class, function (Container $app): FactuLink {
            /** @var ConfigRepository $config */
            $config = $app->make('config');
            /** @var array<string, mixed> $cfg */
            $cfg = $config->get('factulink', []);

            $apiKey = is_string($cfg['api_key'] ?? null) ? $cfg['api_key'] : '';
            if ($apiKey === '') {
                throw new \RuntimeException('FactuLink API key not configured. Set FACTULINK_API_KEY in your .env file.');
            }

            // Strict type checks: a misconfigured base_url silently defaulting to prod is a foot-gun
            // (would route sandbox traffic to live PAC). Validate type, default only when unset.
            $baseUrl = 'https://api.factulink.com.mx';
            if (array_key_exists('base_url', $cfg) && $cfg['base_url'] !== null) {
                if (!is_string($cfg['base_url']) || $cfg['base_url'] === '') {
                    throw new \RuntimeException('FACTULINK_BASE_URL must be a non-empty string.');
                }
                $baseUrl = $cfg['base_url'];
            }

            $timeout = 30;
            if (array_key_exists('timeout', $cfg) && $cfg['timeout'] !== null) {
                if (!is_int($cfg['timeout']) && !(is_string($cfg['timeout']) && ctype_digit($cfg['timeout']))) {
                    throw new \RuntimeException('FACTULINK_TIMEOUT must be a positive integer.');
                }
                $timeout = (int) $cfg['timeout'];
                if ($timeout <= 0) {
                    throw new \RuntimeException('FACTULINK_TIMEOUT must be greater than zero.');
                }
            }

            $retries = 2;
            if (array_key_exists('retries', $cfg) && $cfg['retries'] !== null) {
                if (!is_int($cfg['retries']) && !(is_string($cfg['retries']) && ctype_digit($cfg['retries']))) {
                    throw new \RuntimeException('FACTULINK_RETRIES must be a non-negative integer.');
                }
                $retries = (int) $cfg['retries'];
                if ($retries < 0) {
                    throw new \RuntimeException('FACTULINK_RETRIES must be zero or greater.');
                }
            }

            return new FactuLink([
                'apiKey' => $apiKey,
                'baseUrl' => $baseUrl,
                'timeout' => $timeout,
                'retries' => $retries,
            ]);
        });

        $this->app->alias(FactuLink::class, 'factulink');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/config/factulink.php' => $this->configPath('factulink.php'),
            ], 'factulink-config');
        }
    }

    /**
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [FactuLink::class, 'factulink'];
    }

    private function configPath(string $file): string
    {
        if (function_exists('config_path')) {
            return config_path($file);
        }

        return $this->app->basePath('config/' . $file);
    }
}
