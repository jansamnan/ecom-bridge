<?php

namespace Selomic\EcomBridge\Trait\Shopify;

use Illuminate\Http\Request;

trait Core
{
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
