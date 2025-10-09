<?php

namespace Selomic\EcomBridge\Infrastructure\Wix;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WixApi
{
    public function __construct(
        private readonly ?string $accessToken = null,
    ) {}

    private function headers(): array
    {
        return $this->accessToken
            ? ['Authorization' => "Bearer {$this->accessToken}", 'Accept' => 'application/json']
            : ['Accept' => 'application/json'];
    }

    private function base(string $path): string
    {
        return "https://www.wixapis.com/" . config('shopify.api_version') . "/{$path}";
    }

    /** OAuth: exchange code -> tokens */
    public function exchangeToken(string $code, string $appId, string $appSecret, string $redirectUri)
    {
        // Docs: https://dev.wix.com/docs/api-reference/app-management/oauth-2/create-access-token
        return Http::asJson()->post('https://www.wixapis.com/oauth/access', [
            'grant_type'    => 'authorization_code',
            'client_id'     => $appId,
            'client_secret' => $appSecret,
            'code'          => $code,
            'redirect_uri'  => $redirectUri,
        ]);
    }
    /** Like “shop info” in Shopify: returns installation + site info */
    public function getAppInstance(): ?array
    {
        // Docs: https://www.wixapis.com/apps/v1/instance
        $r = Http::withHeaders($this->headers())->get('https://www.wixapis.com/apps/v1/instance');
        return $r->successful() ? $r->json() : null;
    }
    /** Site properties: name, locales, urls etc */
    public function getSiteProperties(): ?array
    {
        // Docs: https://www.wixapis.com/site-properties/v4/properties
        $r = Http::withHeaders($this->headers())->get('https://www.wixapis.com/site-properties/v4/properties');
        return $r->successful() ? $r->json() : null;
    }

    /** Example GraphQL if you need it later (Wix has multiple services; use the relevant REST endpoints first) */
    public function graphql(string $endpoint, string $query, array $variables = []): ?array
    {
        // endpoint example (if/when needed): https://www.wixapis.com/graphql
        $r = Http::withHeaders($this->headers())->post($endpoint, compact('query', 'variables'));
        if (!$r->successful()) {
            Log::warning('Wix GQL error', ['res' => $r->json()]);
            return null;
        }
        return $r->json();
    }
}
