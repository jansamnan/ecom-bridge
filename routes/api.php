<?php

use Illuminate\Support\Facades\Route;
use Selomic\EcomBridge\Http\Controllers\IntegrationController;
use Selomic\EcomBridge\Http\Controllers\OAuthController;
use Selomic\EcomBridge\Http\Controllers\WebhookController;

Route::prefix(config('ecom-bridge.route.prefix'))
    ->middleware(config('ecom-bridge.route.middleware'))
    ->group(function () {

        // OAuth/connect
        Route::get('{source}/connect', [OAuthController::class, 'connect']);
        Route::get('{source}/callback', [OAuthController::class, 'callback']);

        // CRUD example (stores)
        Route::post('{source}/stores', [IntegrationController::class, 'store']);
        Route::get('{source}/stores/{id}', [IntegrationController::class, 'show']);
        Route::put('{source}/stores/{id}', [IntegrationController::class, 'update']);
        Route::delete('{source}/stores/{id}', [IntegrationController::class, 'destroy']);
        Route::get('{source}/stores', [IntegrationController::class, 'index']);

        // Webhook
        Route::post('{source}/{source}/{topic}/webhook', [WebhookController::class, 'handle'])
            ->name('ecom-bridge.webhook')
            ->middleware('ecom-bridge.verify-webhook');
    });
