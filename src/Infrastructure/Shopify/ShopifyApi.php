<?php

namespace Selomic\EcomBridge\Infrastructure\Shopify;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShopifyApi
{
    public function __construct(
        private readonly string $shop,
        private readonly ?string $accessToken = null,
    ) {}

    private function base(string $path): string {
        return "https://{$this->shop}/admin/api/".config('shopify.api_version')."/{$path}";
    }
    private function headers(): array {
        return $this->accessToken ? ['X-Shopify-Access-Token'=>$this->accessToken,'Accept'=>'application/json'] : ['Accept'=>'application/json'];
    }

    public function exchangeToken(string $code): ?string
    {
        $r = Http::retry(3, 200)->post("https://{$this->shop}/admin/oauth/access_token", [
            'client_id'     => config('shopify.client_id'),
            'client_secret' => config('shopify.client_secret'),
            'code'          => $code,
        ]);
        return $r->successful() ? ($r->json()['access_token'] ?? null) : null;
    }

    public function shop(): ?array
    {
        $r = Http::withHeaders($this->headers())->get($this->base('shop.json'));
        return $r->successful() ? ($r->json()['shop'] ?? null) : null;
    }

    public function graphql(string $query, array $variables = []): ?array
    {
        $r = Http::withHeaders($this->headers())->post($this->base('graphql.json'), compact('query','variables'));
        if (!$r->successful()) { Log::warning('Shopify GQL error', ['res'=>$r->json()]); return null; }
        return $r->json();
    }

    public function verifyWebhook(Request $request): bool
    {
        $hmacHeader = $request->header('X-Shopify-Hmac-Sha256');
        $calculated = base64_encode(hash_hmac('sha256', $request->getContent(), $this->config['api_secret'], true));
        return hash_equals($hmacHeader ?? '', $calculated);
    }


    protected function sanitize(string $shop): string
    {
        $host = parse_url(str_starts_with($shop, 'http') ? $shop : "https://{$shop}", PHP_URL_HOST) ?? $shop;
        return preg_replace('#^www\.#i', '', $host);
    }

}
