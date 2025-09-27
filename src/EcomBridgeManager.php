<?php

namespace Selomic\EcomBridge;

use InvalidArgumentException;

class EcomBridgeManager
{
    public function __construct(protected array $config,protected string $className = '') {}

    public function driver(string $source)
    {
        $drivers = $this->config['drivers'] ?? [];
        if (! isset($drivers[$source]['class'])) {
            throw new InvalidArgumentException("Driver [$source] not configured.");
        }

        $class = $drivers[$source]['class'];

        return app($class, ['config' => $drivers[$source],'className'=> $this->className]);
    }
}
