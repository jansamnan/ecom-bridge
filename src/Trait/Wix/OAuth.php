<?php

namespace Selomic\EcomBridge\Trait\Wix;

use Selomic\EcomBridge\DTO\Result;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Selomic\EcomBridge\DTO\InstallData;
use Illuminate\Support\Facades\Validator;
use Selomic\EcomBridge\Infrastructure\Wix\WixApi;

trait OAuth
{
    public function install(Request $request): Result
    {
        $v = Validator::make($request->all(), ['shop' => ['required', 'string', 'shop' => ['required', 'string']]]);
        if ($v->fails()) return Result::error(['validation' => $v->errors()->toArray()], 422);
        // Expect ?shop=your-shop.myshopify.com on frontend:
        $shop  = $this->sanitize($request->shop);
        $apiKey = $this->config['api_key'] ?? '';
        $scopes = urlencode($this->config['scopes'])  ?? '';
        $redirect = urlencode(url($this->config['redirect']))  ?? '';
        $state = bin2hex(random_bytes(16));

        Cache::put("wix_oauth_state:{$state}", $state, now()->addMinutes(15));
        if ($request->store_id) Cache::put("connect_store_id:{$state}", $request->store_id, now()->addMinutes(30));

        $qs = http_build_query([
            'appId'    => $this->config['app_id'] ?? '',
            'redirectUrl' => $this->config['redirect']  ?? '',
            'state'        => $state,
        ]);

        return Result::ok([
            'type' => 'uri',
            'result' => [
                'shop' => $shop,
                'url' => "https://www.wix.com/installer/install?{$qs}",
                'request' => $request->all(),
                'api_key' => $apiKey,
                'scopes' => $scopes,
                'redirect' => $redirect,
                'state' => $state,

            ],

        ]);
    }

    public function handleCallback(Request $request)
    {
        $v = Validator::make($request->all(), [
            'code' => ['required', 'string'],
        ]);

        if ($v->fails()) return Result::error(['validation' => $v->errors()->toArray()], 422);

        $state   = $request->state;

        $expect  = Cache::pull("wix_oauth_state:{$state}");

        if (!$expect) {
            return Result::error(['state' => ['Invalid or expired OAuth state']], 419);
        }
        $code        = $request->code;
        $appId       = config('ecom-bridge.drivers.wix.app_id');
        $appSecret   = config('ecom-bridge.drivers.wix.app_secret');
        $redirectUri = url(config('ecom-bridge.drivers.wix.redirect'));
        $api = new \Selomic\EcomBridge\Infrastructure\Wix\WixApi();
        $resp = $api->exchangeToken($code, $appId, $appSecret, $redirectUri);

        if ($resp->failed()) {
            return Result::error(['oauth' => ['Wix token exchange failed', $resp->body()]], 400);
        }

        $tokens       = $resp->json();
        $accessToken  = $tokens['access_token']  ?? null;
        $refreshToken = $tokens['refresh_token'] ?? null;
        $expiresIn    = $tokens['expires_in']    ?? null;

        if (!$tokens) return Result::error(['token' => ['Unable to exchange access token']], 400);

        $apiAuth = new \Selomic\EcomBridge\Infrastructure\Wix\WixApi($accessToken);

        // This is your “shop/site” info anchor on Wix
        $instance = $apiAuth->getAppInstance();  // includes instance/site data
        // For now, store minimal connection meta.
        if (!$instance) {
            return Result::error(['instance' => ['Unable to fetch app instance']], 502);
        }

        $instanceId  = (string)($instance['instanceId'] ?? '');
        $siteInfo    = $instance['site'] ?? []; // name, url, etc depending on scopes
        $properties  = $apiAuth->getSiteProperties(); // optional extra details

        event(new \Selomic\EcomBridge\Events\HandleCallback(
            'shopify',
            ['shop_id' => $instance, "token" => $accessToken, 'properties' => $properties]
        ));

        $modelClass = \Selomic\EcomBridge\Support\ModelResolver::connectionModel();
        $storeId = Cache::pull("connect_store_id:{$expect}");
        if (!$storeId) {
            $existing   = $modelClass::query()
                ->where('organization_id', $data->organizationId)
                ->where('source', 'wix')
                ->whereNull('external_shop_id')
                ->first();
            // Optional: derive current owner context
            $currentUserId = auth()->id();
            $currentOrgId  = request()->user()->organization_id ?? null; // adapt to your app

            if ($existing) {
                $belongsToSomeoneElse =
                    (($existing->user_id ?? null) && $existing->user_id !== $currentUserId)
                    || (($existing->organization_id ?? null) && $existing->organization_id !== $currentOrgId);

                $isActive = ($existing->status ?? 'connected') !== 'revoked';

                if ($belongsToSomeoneElse && $isActive) {
                    return Result::error(['shop' => ['This Wix site is already connected under another account/organization']], 409);
                }
                // If it's ours or previously revoked, we will update it below.
            }
        }

        // Persist connection like before (encrypted via casts)
        /** @var \Selomic\EcomBridge\Models\EcomConnection $model */
        $modelClass::query()->updateOrCreate(
            ['id' => $storeId],
            [
                'organization_id'             => $siteInfo['displayName'] ?? 'Wix Site',
                'name'             => $siteInfo['displayName'] ?? 'Wix Site',
                'domain'           => $siteInfo['url'] ?? null,
                'access_token'     => $accessToken,
                'refresh_token'    => $refreshToken,
                'token_type'       => 'bearer',
                'token_expires_at' => $expiresIn ? now()->addSeconds((int)$expiresIn) : null,
                'scopes'           => explode(' ', (string)config('ecom-bridge.drivers.wix.scopes')),
                'meta'             => ['shop_id' => $instance, "token" => $accessToken, 'properties' => $properties] ?? [],
                'status'           => 'connected',
                'connected_at'     => now(),
                'source' => 'wix',
                'external_shop_id' => $instanceId
            ]
        );

        return Result::ok(['message' => 'Wix store connected successfully.']);
    }
}
