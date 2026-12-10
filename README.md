# Shoper PHP SDK

Official PHP SDK for the [Shoper REST API](https://developers.shoper.pl/). Generated from OpenAPI 3.1 (Fern), with hand-written ergonomic helpers (`ShoperClient`, `OAuthManager`, `WebhookVerifier`, `Paginator`, `BulkRequestBuilder`, `RateLimitHandler`).

- PHP 8.1+
- PSR-18 HTTP client (any compliant implementation, e.g. Guzzle 7 — auto-discovered via `php-http/discovery` or injected via constructor)
- 74 typed sub-clients covering the full REST surface

## Install

```bash
composer require shoper/sdk
```

## Quick start

### Authenticate (admin Basic Auth → token)
```php
use Shoper\Sdk\ShoperClient;

$client = new ShoperClient('https://yourshop.shoparena.pl');
$client->authenticate('admin-user', 'admin-pass');   // fetches and stores the token
```

### Authenticate (OAuth authorization-code, AppStore apps)
```php
$auth = $client->authenticateOAuth($clientId, $clientSecret, $authorizationCode);
// later, when access_token expires:
$auth = $client->refreshToken($clientId, $clientSecret, $auth['refresh_token']);
```
Both calls store the new access token on the client automatically. An existing token can also be injected directly: `new ShoperClient($url, $accessToken)` or `$client->setToken($accessToken)`.

### List products
```php
$page = $client->products()->listProducts();   // typed ListProductsResponse, default page
foreach ($page->list as $p) {
    echo $p->productId . ' ' . $p->translations['pl_PL']->name . "\n";
}
```

### Iterate every page
```php
use Shoper\Sdk\Paginator;
use Shoper\Sdk\Rest\Products\Requests\ListProductsRequest;

$fetch = fn (array $params) => (array) $client->products()->listProducts(new ListProductsRequest($params));

foreach (new Paginator($fetch, limit: 50) as $product) {
    // streams across all pages, transparent
}
```

### Verify a webhook
```php
use Shoper\Sdk\WebhookVerifier;

$verifier = new WebhookVerifier($appstoreSecret, $webhookSecret);
if (!$verifier->verifyFromGlobals(file_get_contents('php://input'))) {
    http_response_code(401);
    exit;
}
```
`verifyFromGlobals()` reads the `X-Webhook-Id`, `X-Webhook-Name`, `X-Shop-License`, `X-Webhook-Signature`, `X-Webhook-Timestamp`, `X-Webhook-Delivery-Id` and `X-Webhook-SHA1` headers; `verifyFromPsr7($request)` does the same for a PSR-7 request; `verifyHeaders($headers, $rawBody)` takes any header map (case-insensitive). See `examples/03-webhook-verification.php`.

Notes:
- `appstoreSecret` and `webhookSecret` are server-side secrets. Anyone holding both can sign webhooks for every shop of the application; rotate them in App Store if they leak.
- `WebhookVerifier::fromShopSecret($secret)` verifies with a per-installation secret (or the raw secret of a webhook created through `POST /webapi/rest/webhooks`) instead of the application master keys.
- When `X-Webhook-Signature: sha256=<hmac>` is present it is verified on its own (HMAC-SHA256 over `timestamp.deliveryId.webhookId.event:body`, where `event` is the `X-Webhook-Name` value such as `order.create`; no fallback to SHA1) and the timestamp must be within 300 seconds of the server clock (keep NTP running or use `withTolerance()`). A missing or empty `X-Webhook-Name` is rejected. The signature covers the event name, so after verification route the delivery by `X-Webhook-Name`.
- `withReplayGuard(fn (string $deliveryId, int $timestamp): bool)` rejects repeated deliveries (keep seen delivery ids in a store shared across requests, such as cache or DB, at least until `$timestamp` plus the tolerance); `withShopGuard(fn (string $shopHash): bool)` rejects shops where the application is not installed.
- Legacy `X-Webhook-SHA1` is still accepted when the delivery has none of `X-Webhook-Signature`, `X-Webhook-Timestamp` and `X-Webhook-Delivery-Id`. It does not cover the timestamp, the delivery id or the event name, so the time window and the event name check do not apply to it. With `withReplayGuard()` a SHA1-only delivery is rejected, because it has no delivery id to check. Call `withoutLegacySha1()` to reject it once your integration receives the new header. Until then a delivery with all three new headers removed is accepted as SHA1 without the time window. These rules apply to `verifyHeaders()`, `verifyFromGlobals()` and `verifyFromPsr7()`; `verify()` only checks the SHA1 value it is given.
- Empty signatures, ids or key material are always rejected.

## All 74 sub-clients

Every public REST resource is a typed getter on `ShoperClient`:
```php
$client->products();           // \Shoper\Sdk\Rest\Products\ProductsClient
$client->orders();             // \Shoper\Sdk\Rest\Orders\OrdersClient
$client->categories();
// ... 71 more — see scripts/sub-clients.expected.php for the canonical list
```

For brand-new resources Fern adds before this README is regenerated, the magic `__call` fallback still works.

## Features

- OAuth 2.0 authorization_code + refresh_token flows
- Admin Basic authentication
- Type-safe response DTOs (generated from OpenAPI spec)
- `Paginator` — iterate through all pages
- `BulkRequestBuilder` — batch up to 25 operations in one call
- `RateLimitHandler` — automatic retry on 429 with `Retry-After` honor
- `WebhookVerifier` — HMAC signature verification

## Examples

See `examples/` directory for end-to-end scenarios:

- `01-oauth-flow.php` — full AppStore OAuth flow
- `02-basic-crud.php` — list / create / update / delete
- `03-webhook-verification.php` — receive and verify webhooks
- `04-pagination.php` — iterate all pages
- `05-bulk-requests.php` — batch updates
- `06-rate-limit.php` — retry with backoff
- `07-error-handling.php` — typed exceptions

## Reference
- API docs: https://developers.shoper.pl
- Issue tracker / source: https://github.com/dreamcommerce/shoper-sdk-php
- Packagist: https://packagist.org/packages/shoper/sdk

## Support

**Bug reports and feature requests:** contact Shoper support. **This repository does not accept public issues or direct PRs to auto-generated code.**

Community PRs are welcome to:
- `src/ShoperClient.php` and other root helpers (`src/*.php`)
- `README.md`, `examples/`, `tests/Helpers/`
- `CHANGELOG.md`, `.github/`

Paths `src/Rest/**` are auto-generated from the OpenAPI spec and cannot be modified directly — PRs touching them will be auto-closed.

## License

MIT — see [LICENSE](LICENSE).
