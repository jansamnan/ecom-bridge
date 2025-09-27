<?php

namespace Selomic\EcomBridge\DTO;

class StoreDTO
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $domain = null,
        public array $meta = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['name'] ?? '',
            $data['domain'] ?? null,
            $data['meta'] ?? [],
        );
    }

    public function toArray(): array
    {
        return [
            'id'     => $this->id,
            'name'   => $this->name,
            'domain' => $this->domain,
            'meta'   => $this->meta,
        ];
    }
}
