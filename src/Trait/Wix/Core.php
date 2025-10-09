<?php

namespace Selomic\EcomBridge\Trait\Wix;

use Firebase\JWT\JWT;
use Illuminate\Http\Request;

trait Core
{
    /**
     * Wix sends webhooks as a signed JWT in the request body.
     * Verify with your app’s PUBLIC KEY (PEM) from the Wix Dev Center → Webhooks → "Get Public Key".
     */
    public function verifyWebhook(Request $request): bool
    {
        $jwt = $request->getContent(); // body is the JWT string
        if (! is_string($jwt) || $jwt === '') {
            return false;
        }

        $publicKey = $this->config['webhooks_public_key'] ?? null;
        if (! $publicKey) {
            return false;
        }

        try {
            // Wix uses asymmetric signature (e.g., RS256). Verify using the public key.
            // No need for JWK URL if you paste the PEM key directly.
            \Firebase\JWT\JWT::decode($jwt, \Firebase\JWT\JWT::parseKey($publicKey), ['RS256', 'RS512']);
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }


    protected function sanitize(string $shop): string
    {
        $host = parse_url(str_starts_with($shop, 'http') ? $shop : "https://{$shop}", PHP_URL_HOST) ?? $shop;
        return preg_replace('#^www\.#i', '', $host);
    }

}
