<?php
/**
 * Example 04 — Iterate all pages with Paginator.
 */
require __DIR__ . '/../vendor/autoload.php';

use Shoper\Sdk\Paginator;
use Shoper\Sdk\Rest\Products\Requests\ListProductsRequest;
use Shoper\Sdk\ShoperClient;

$client = new ShoperClient(getenv('SHOPER_SHOP_URL'), getenv('SHOPER_ACCESS_TOKEN'));

$fetchFn = function (array $params) use ($client): array {
    $response = $client->products()->list(new ListProductsRequest($params));
    return ['list' => $response->list ?? [], 'pages' => $response->pages ?? 1];
};

$paginator = new Paginator($fetchFn, limit: 50);

$count = 0;
foreach ($paginator as $product) {
    $count++;
    if ($count <= 5 || $count % 100 === 0) {
        echo "[$count] {$product->productId}: {$product->code}\n";
    }
}
echo "Total: $count products\n";
