<?php

namespace Selomic\EcomBridge\DTO;

class ConnectResult
{
    public function __construct(
        public string $connectionId,
        public string $source,
        public string $externalShopId,
        public ?string $shopDomain = null,
        public array $scopes = [],
        public array $meta = [],
    ) {}
}
