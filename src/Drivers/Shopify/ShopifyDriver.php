<?php

namespace Selomic\EcomBridge\Drivers\Shopify;

use Illuminate\Http\Request;
use Selomic\EcomBridge\DTO\StoreDTO;
use Selomic\EcomBridge\Trait\Shopify\Core;
use Selomic\EcomBridge\Trait\Shopify\OAuth;
use Selomic\EcomBridge\Contracts\PlatformDriver;

class ShopifyDriver implements PlatformDriver
{
    use Core,OAuth;

    public function __construct(protected array $config) {}

    public function store(Request $request): StoreDTO
    {

        // In real life, you might create a "store" record locally or on remote admin APIs
        return StoreDTO::fromArray([
            'id' => 'shopify:demo',
            'name' => $request['name'] ?? 'Demo Store',
            'domain' => $request['domain'] ?? null,
            'meta' => ['driver' => 'shopify'],
        ]);
    }

    public function update(string $id, Request $request): StoreDTO
    {
        return StoreDTO::fromArray([
            'id' => $id,
            'name' => $request['name'] ?? 'Updated',
            'meta' => $request
        ]);
    }

    public function delete(string $id): bool
    {
        return true;
    }

    public function retrieve(string $id): StoreDTO
    {
        return StoreDTO::fromArray(['id' => $id, 'name' => 'My Shopify', 'meta' => []]);
    }

    public function list(array $filters = []): array
    {
        return [$this->retrieve('shopify:1')];
    }
}
