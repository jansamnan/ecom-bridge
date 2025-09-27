<?php

namespace Selomic\EcomBridge\DTO;

class Result
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?array $data = null,
        public readonly ?string $redirectTo = null,
        public readonly ?array $errors = null,
        public readonly int $status = 200,
    ) {}

    public static function ok(array $data = [], int $status = 200): self {
        return new self(true, $data, null, null, $status);
    }
    public static function redirect(string $to): self {
        return new self(true, null, $to);
    }
    public static function error(array $errors, int $status = 400): self {
        return new self(false, null, null, $errors, $status);
    }
}
