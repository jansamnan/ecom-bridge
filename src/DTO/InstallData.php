<?php

namespace Selomic\EcomBridge\DTO;

class InstallData
{
    public function __construct(
        public readonly ?int $storeId,
        public readonly ?string $type,
        public readonly array $payload
    ) {}
}
