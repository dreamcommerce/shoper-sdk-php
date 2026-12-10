<?php
/**
 * Example 03 — Webhook endpoint handler.
 *
 * Deploy this as HTTP endpoint (e.g. /webhooks) in your app.
 * Configure Shoper AppStore webhook to POST here.
 *
 * withReplayGuard() rejects deliveries signed only with X-Webhook-SHA1, because they carry
 * no delivery id. Shops that do not send X-Webhook-Signature yet need a verifier without
 * withReplayGuard() (or with it only for deliveries that have X-Webhook-Delivery-Id).
 */
require __DIR__ . '/../vendor/autoload.php';

use Shoper\Sdk\WebhookVerifier;

$appstoreSecret = getenv('SHOPER_APPSTORE_SECRET');
$webhookSecret = getenv('SHOPER_WEBHOOK_SECRET');

$installedShops = ['shop-hash-1' => true];
$deliveryDir = sys_get_temp_dir() . '/shoper-webhook-deliveries';
if (!is_dir($deliveryDir)) {
    mkdir($deliveryDir, 0700, true);
}

$verifier = (new WebhookVerifier((string) $appstoreSecret, (string) $webhookSecret))
    ->withShopGuard(static fn (string $shopHash): bool => isset($installedShops[$shopHash]))
    ->withReplayGuard(static function (string $deliveryId, int $timestamp) use ($deliveryDir): bool {
        $marker = @fopen($deliveryDir . '/' . hash('sha256', $deliveryId), 'x');
        if ($marker === false) {
            return false;
        }
        fwrite($marker, (string) $timestamp);
        fclose($marker);
        return true;
    });

$rawBody = file_get_contents('php://input');
if (!$verifier->verifyFromGlobals($rawBody)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid webhook signature']);
    exit;
}

$payload = json_decode($rawBody, true);
$event = (string) ($_SERVER['HTTP_X_WEBHOOK_NAME'] ?? '');

switch ($event) {
    case 'order.create':
        // handle new order
        break;
    case 'product.edit':
        // handle product update
        break;
}

http_response_code(200);
echo json_encode(['ok' => true]);
