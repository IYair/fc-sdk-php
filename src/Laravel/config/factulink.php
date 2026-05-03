<?php

declare(strict_types=1);

return [
    'api_key' => env('FACTULINK_API_KEY'),
    'base_url' => env('FACTULINK_BASE_URL', 'https://api.factulink.com.mx'),
    // Validation happens in FactuLinkServiceProvider so misconfigured values fail loudly.
    'timeout' => env('FACTULINK_TIMEOUT', 30),
    'retries' => env('FACTULINK_RETRIES', 2),
];
