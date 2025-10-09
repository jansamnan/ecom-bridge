<?php

namespace Selomic\EcomBridge\Trait\Shopify;

use Selomic\EcomBridge\DTO\Result;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;
use Selomic\EcomBridge\DTO\InstallData;
use Illuminate\Support\Facades\Validator;
use Selomic\EcomBridge\Infrastructure\Shopify\ShopifyApi;

trait OAuth
{
    public function install(InstallData $context): Result
    {
        $v = Validator::make($context->payload, ['shop' => ['required', 'string']]);
        if ($v->fails()) return Result::error(['validation' => $v->errors()->toArray()], 422);
        // Expect ?shop=your-shop.myshopify.com on frontend:
        $shop  = $this->sanitize($context->payload['shop']);
        $apiKey = $this->config['api_key'] ?? '';
        $scopes = urlencode($this->config['scopes'])  ?? '';
        $redirect = urlencode(url($this->config['redirect']))  ?? '';
        $state = bin2hex(random_bytes(16));

        Cache::put("shopify_oauth_state:{$shop}", $state, now()->addMinutes(15));
        if ($context->storeId) Cache::put("connect_store_id:{$shop}", $context->storeId, now()->addMinutes(30));

        $qs = http_build_query([
            'client_id'    => $this->config['api_key'] ?? '',
            'scope'        => urlencode($this->config['scopes'])  ?? '',
            'redirect_uri' => $this->config['redirect']  ?? '',
            'state'        => $state,
        ]);

        return Result::ok([
            'type' => 'uri',
            'result' => [
                'shop' => $shop,
                'url' => "https://{$shop}/admin/oauth/authorize?{$qs}",
                'context' => $context,
                'api_key' => $apiKey,
                'scopes' => $scopes,
                'redirect' => $redirect,
                'state' => $state,

            ],

        ]);
    }

    public function handleCallback(InstallData $data)
    {
        $v = Validator::make($data->payload, [
            'shop' => ['required', 'string'],
            'code' => ['required', 'string'],
            'hmac' => ['required', 'string'],
            'timestamp' => ['required'],
            'state' => ['required', 'string'],
        ]);
        if ($v->fails()) return Result::error(['validation' => $v->errors()->toArray()], 422);

        $shop    = $this->sanitize($data->payload['shop']);
        $state   = $data->payload['state'];
        $expect  = Cache::pull("shopify_oauth_state:{$shop}");
        if (!$expect || !hash_equals($expect, $state)) {
            return Result::error(['state' => ['Invalid or expired OAuth state']], 419);
        }

        $api     = new ShopifyApi($shop);
        $token   = $api->exchangeToken($data->payload['code']);
        if (!$token) return Result::error(['token' => ['Unable to exchange access token']], 400);

        $apiAuth = new ShopifyApi($shop, $token);
        $shopData = $apiAuth->shop();
        if (!$shopData) return Result::error(['shop' => ['Unable to fetch shop data']], 502);

        event(new \Selomic\EcomBridge\Events\HandleCallback(
            'shopify',
            ['shop_id' => $shopData['id'], "token" => $token, 'properties' => $shopData]
        ));

        if ($topics = $this->config['webhooks']['shopify'] ?? []) {
            if (empty($topics)) {
                foreach ($topics as $topic) {
                    $webhooks[] = [
                        'topic' => $topic,
                        'address' => route('ecom-bridge.webhook', ['source' => 'shopify', 'topic' => $topic]),
                        'format' => 'json',
                    ];
                }
                (new \Selomic\EcomBridge\Infrastructure\Shopify\WebhookRegistrar($apiAuth))->register($webhooks);
            }
        }

        $modelClass = \Selomic\EcomBridge\Support\ModelResolver::connectionModel();
        $existing = $modelClass::query()->where('external_shop_id', $shopData['id'])->first();

        if ($existing) return Result::error(['shop' => ['This shop is already connected with another account']], 409);

        $storeId = Cache::pull("connect_store_id:{$shop}");
        // Persist connection like before (encrypted via casts)
        /** @var \Selomic\EcomBridge\Models\EcomConnection $model */
        $connection = $modelClass::query()->updateOrCreate(
            ['id' => $storeId],
            [
                'name'             => $siteInfo['displayName'] ?? 'Wix Site',
                'domain'           => $siteInfo['url'] ?? null,
                'access_token'     => $token,
                'refresh_token'    => null,
                'token_type'       => 'bearer',
                'token_expires_at' =>  null,
                'scopes'           => explode(' ', (string)config('ecom-bridge.drivers.shopify.scopes')),
                'meta'             => ['shop_id' => $shopData['id'], "token" => $token, 'properties' => $shopData],
                'status'           => 'connected',
                'connected_at'     => now(),
                'source' => 'wix',
                'external_shop_id' => $instanceId
            ]
        );
        // $existing = $this->stores->findByShopId((string)$shopData['id']);
        // if ($existing) return Result::error(['shop' => ['This shop is already connected with another account']], 409);

        // $storeId = Cache::pull("connect_store_id:{$shop}");
        // $store = $storeId ? $this->stores->findById($storeId) : ($this->stores->findByDomain(null) ?? new Store());
        // if (!$store) $store = new Store();

        // $store->name         = $store->name ?: ($shopData['name'] ?? $shop);
        // $store->domain       = $shop;
        // $store->shop_id      = (string)$shopData['id'];
        // $store->access_token = $token;
        // $this->stores->save($store);



        return Result::ok(['message' => 'Shopify store connected successfully.']);
    }
}
