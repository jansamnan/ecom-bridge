<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default guard / ownership
    |--------------------------------------------------------------------------
    */
    'user_model' => env('ECOM_BRIDGE_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    | Each driver implements Contracts\PlatformDriver.
    */
    'drivers' => [
        'shopify' => [
            'class' => \Selomic\EcomBridge\Drivers\Shopify\ShopifyDriver::class,
            'api_key' => env('SHOPIFY_CLIENT_ID'),
            'api_secret' => env('SHOPIFY_CLIENT_SECRET'),
            'scopes' => env('SHOPIFY_SCOPES', 'read_products,write_products'),
            'redirect' => env('SHOPIFY_REDIRECT_URL', '/api/ecom-bridge/shopify/callback'),
            'api_version' => env('SHOPIFY_API_VERSION', '2025-01'),
        ],

        'woocommerce' => [
            'class' => \Selomic\EcomBridge\Drivers\WooCommerce\WooCommerceDriver::class,
            'consumer_key' => env('WC_CONSUMER_KEY'),
            'consumer_secret' => env('WC_CONSUMER_SECRET'),
        ],

        'magento' => [
            'class' => \Selomic\EcomBridge\Drivers\Magento\MagentoDriver::class,
            'base_url' => env('MAGENTO_BASE_URL'),
            'access_token' => env('MAGENTO_ACCESS_TOKEN'), // or OAuth
        ],

        'wix' => [
            'class' => \Selomic\EcomBridge\Drivers\Wix\WixDriver::class,
            'app_id' => env('WIX_APP_ID'),
            'app_secret' => env('WIX_APP_SECRET'),
            'scopes' => env('WIX_SCOPES', 'ecommerce.read ecom.orders.read'),
            'redirect' => env('WIX_REDIRECT', '/api/ecom-bridge/wix/callback'),
            'webhooks_public_key' => env('WIX_WEBHOOKS_PUBLIC_KEY'),
        ],
    ],

    'webhooks' => [
        'shopify' => [
            'APP_UNINSTALLED',
            'BULK_OPERATIONS_FINISH',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    */
    'route' => [
        'prefix' => 'ecom-bridge',
        'middleware' => ['web'],
    ],
    'models' => [
        'connection' => \Selomic\EcomBridge\Models\EcomConnection::class,
    ],
];
