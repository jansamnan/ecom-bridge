<?php

namespace Selomic\EcomBridge\Support;

class ModelResolver
{
    public static function connectionModel(): string
    {
        return config('ecom-bridge.models.connection', \Selomic\EcomBridge\Models\EcomConnection::class);
    }
}
