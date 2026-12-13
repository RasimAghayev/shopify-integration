<?php

declare(strict_types=1);

return [
    'api' => [
        // Shared-secret bearer token guarding the admin API. Empty = fail
        // closed (all protected routes return 401). Set in every environment.
        'admin_token' => env('API_ADMIN_TOKEN', ''),
    ],

    'shopify' => [
        'api_key' => env('SHOPIFY_API_KEY', ''),
        'api_secret' => env('SHOPIFY_API_SECRET', ''),
        'store_domain' => env('SHOPIFY_STORE_DOMAIN', ''),
        'access_token' => env('SHOPIFY_ACCESS_TOKEN', ''),
        'api_version' => env('SHOPIFY_API_VERSION', '2026-01'),
        'webhook_secret' => env('SHOPIFY_WEBHOOK_SECRET', ''),
        'saved_catalog' => env('SHOPIFY_SAVED_CATALOG', ''),
        'use_mock' => env('SHOPIFY_USE_MOCK', false),
    ],
];
