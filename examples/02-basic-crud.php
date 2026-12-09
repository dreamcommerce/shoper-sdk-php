<?php
/**
 * Example 02 — Basic CRUD on products.
 */
require __DIR__ . '/../vendor/autoload.php';

use Shoper\Sdk\Rest\Products\Requests\ListProductsRequest;
use Shoper\Sdk\Rest\Products\Requests\ProductInsert;
use Shoper\Sdk\Rest\Products\Requests\ProductUpdate;
use Shoper\Sdk\Rest\Products\Types\ProductInsertStock;
use Shoper\Sdk\Rest\Products\Types\ProductInsertTranslationsValue;
use Shoper\Sdk\Rest\Products\Types\ProductUpdateStock;
use Shoper\Sdk\ShoperClient;

$client = new ShoperClient(getenv('SHOPER_SHOP_URL'), getenv('SHOPER_ACCESS_TOKEN'));

// List
$page = $client->products()->list(new ListProductsRequest(['limit' => 10, 'page' => 1]));
echo "Page 1: {$page->pages} pages total, " . count($page->list) . " items shown\n";

// Create
$newProductId = (string) $client->products()->create(new ProductInsert([
    'categoryId' => 1,
    'code' => 'DEMO-001',
    'translations' => [
        'pl_PL' => new ProductInsertTranslationsValue(['name' => 'Demo product', 'description' => 'A test product.']),
    ],
    'stock' => new ProductInsertStock(['price' => 49.99, 'stock' => 10]),
]));
echo "Created product id=$newProductId\n";

// Get
$product = $client->products()->get($newProductId);
echo "Fetched: {$product->translations['pl_PL']->name}\n";

// Update
$client->products()->update($newProductId, new ProductUpdate(['stock' => new ProductUpdateStock(['price' => 39.99])]));
echo "Price updated\n";

// Delete
$client->products()->delete($newProductId);
echo "Deleted\n";
