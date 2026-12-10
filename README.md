# PostSyncer PHP SDK

Official PHP SDK for the [PostSyncer Unified Social Media API](https://postsyncer.com/docs). Zero external runtime dependencies — PHP 8.1+ with `ext-curl` and `ext-json`.

## Install

```bash
composer require postsyncer/postsyncer-php
```

## Quickstart (Multi-tenant SaaS)

```php
<?php

use PostSyncer\PostSyncerClient;

$client = new PostSyncerClient(getenv('POSTSYNCER_API_KEY'));

// 1. Provision or look up a tenant workspace by your own ID
$workspace = $client->workspaces->getOrCreate([
    'name' => 'Halden Coffee',
    'timezone' => 'America/New_York',
    'external_id' => 'tenant_halden_42',
]);

// 2. Create a headless OAuth connect link that sends the user straight back to your app
$link = $client->accounts->createConnectLink([
    'workspace_id' => $workspace['id'],
    'provider' => 'instagram',
    'headless' => true,
    'redirect_url' => 'https://app.example.com/social/callback',
    'callback_state' => 'tenant_42_nonce',
]);

// Redirect your user to $link['url']
```

## Verify Standard Webhooks signatures

```php
<?php

use PostSyncer\Webhooks;

$event = Webhooks::parseEvent(
    rawBody: file_get_contents('php://input'),
    headers: getallheaders(),
    secret: getenv('POSTSYNCER_WEBHOOK_SECRET'), // whsec_...
);
```

## Documentation

Full API reference and multi-tenant SaaS guide: https://postsyncer.com/docs
