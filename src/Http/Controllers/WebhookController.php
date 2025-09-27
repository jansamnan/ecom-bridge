<?php

namespace Selomic\EcomBridge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Selomic\EcomBridge\EcomBridgeManager;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function __construct(protected EcomBridgeManager $manager) {}

    public function handle(string $source, Request $request)
    {
        $driver = $this->manager->driver($source);
        $valid = $driver->verifyWebhook($request);

        DB::table('ecom_webhook_logs')->insert([
            'source' => $source,
            'topic' => $request->header('X-Topic') ?? $request->query('topic'),
            'connection_id' => $request->query('connection_id'),
            'signature_valid' => $valid ? 'yes' : 'no',
            'headers' => json_encode($request->headers->all()),
            'payload' => $request->getContent(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if (! $valid) {
            return response()->json(['ok' => false], 400);
        }

        $driver->handleWebhook($request);

        // Optionally dispatch to Jobs/Events based on topic here…
        return response()->json(['ok' => true]);
    }
}
