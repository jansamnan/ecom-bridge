<?php

namespace Selomic\EcomBridge\Infrastructure\Shopify;

use Illuminate\Support\Facades\Log;

class WebhookRegistrar
{
    public function __construct(private readonly ShopifyApi $api) {}

    public function register(array $webhooks): void
    {
        foreach ($webhooks as $wh) {
            $query = <<<'GQL'
mutation webhookCreate($topic: WebhookSubscriptionTopic!, $callbackUrl: URL!, $format: WebhookSubscriptionFormat!) {
  webhookSubscriptionCreate(
    topic: $topic,
    webhookSubscription: { callbackUrl: $callbackUrl, format: $format }
  ) {
    userErrors { field message }
    webhookSubscription { id topic callbackUrl }
  }
}
GQL;

            $res = $this->api->graphql($query, [
                'topic'       => $wh['topic'],
                'callbackUrl' => $wh['address'],
                'format'      => strtoupper($wh['format'] ?? 'JSON'),
            ]);

            Log::info('Webhook create', ['topic' => $wh['topic'], 'res' => $res]);
        }
    }
}
