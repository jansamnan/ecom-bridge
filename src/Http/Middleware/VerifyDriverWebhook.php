<?php

namespace Selomic\EcomBridge\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Selomic\EcomBridge\EcomBridgeManager;
use Symfony\Component\HttpFoundation\Response;

class VerifyDriverWebhook
{
    public function __construct(protected EcomBridgeManager $manager) {}

    public function handle(Request $request, Closure $next): Response
    {
        $source = $request->route('source');
        if (! $source) {
            return response()->json(['message' => 'Missing source'], 400);
        }

        $driver = $this->manager->driver($source);

        if (! $driver->verifyWebhook($request)) {
            return response()->json(['message' => 'Invalid webhook signature'], 401);
        }

        return $next($request);
    }
}
