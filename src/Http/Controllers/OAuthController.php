<?php

namespace Selomic\EcomBridge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Selomic\EcomBridge\DTO\InstallData;
use Selomic\EcomBridge\EcomBridgeManager;
use Selomic\EcomBridge\Http\Requests\InstallRequest;

class OAuthController extends Controller
{
    public function __construct(protected EcomBridgeManager $manager) {}

    public function connect(string $source, InstallRequest $request)
    {
        $result = $this->manager->driver($source)->install($request);

        if($result->data['type'] === 'uri') {
            $url = $result->data["result"]['url'] ?? '';

            return redirect()->away($url);
        }
        return response()->json([
            'success' => true,
            'source' => $source,
            'result' => $result->data["result"] ?? null,
        ]);
    }

    public function callback(string $source, request $request)
    {
        $result = $this->manager->driver($source)->handleCallback($request);
dd($result);
        return response()->json([
            'message' => 'Connected',
            'data' => [
                'connection_id' => $result->connectionId,
                'source'        => $result->source,
                'external_id'   => $result->externalShopId,
                'domain'        => $result->shopDomain,
                'scopes'        => $result->scopes,
                'meta'          => $result->meta,
            ],
        ]);
    }
}
