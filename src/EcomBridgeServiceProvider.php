<?php

namespace Selomic\EcomBridge;

use Spatie\LaravelPackageTools\Package;
use Selomic\EcomBridge\EcomBridgeManager;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class EcomBridgeServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('ecom-bridge')
            ->hasConfigFile()
            ->hasMigrations([
                'create_ecom_connections_table',
                'create_ecom_webhook_logs_table',
            ])
            ->runsMigrations()
            ->hasRoutes('api');             // looks for routes/api.php at package root
    }

    public function registeringPackage()
    {
        $this->app->singleton(
            EcomBridgeManager::class,
            fn($app) => new EcomBridgeManager(config('ecom-bridge'), __CLASS__)
        );
    }

    public function bootingPackage()
    {
        $this->app['router']->aliasMiddleware(
            'ecom-bridge.verify-webhook',
            \Selomic\EcomBridge\Http\Middleware\VerifyDriverWebhook::class
        );
    }
}
