<?php

namespace Selomic\EcomBridge\Contracts;

use Illuminate\Http\Request;
use Selomic\EcomBridge\DTO\Result;
use Selomic\EcomBridge\DTO\StoreDTO;
use Illuminate\Http\RedirectResponse;
use Selomic\EcomBridge\DTO\InstallData;
use Selomic\EcomBridge\DTO\ConnectResult;

interface PlatformDriver
{
    // OAuth / connection
    public function install(InstallData $contex): Result;          // build authorization URL or instructions
    public function handleCallback(InstallData $request);  // exchange code, persist tokens, return connection info

    // Webhook signature verification
    public function verifyWebhook(Request $request): bool;

    // CRUD – “stores” (example module; pattern repeats for products/orders)
    public function store(Request $request): StoreDTO;                  // create new store (remote or local meta)
    public function update(string $id, Request $request): StoreDTO;
    public function delete(string $id): bool;
    public function retrieve(string $id): StoreDTO;
    public function list(array $filters = []): array;                 // array<StoreDTO>
}
