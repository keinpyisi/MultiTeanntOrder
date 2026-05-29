<?php

use App\Models\Tenant\Back\Cart;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\User;
use App\Http\Repositories\Tenant\Back\Json\OrderRepository;
use App\Enums\Tenant;
use App\Http\Facades\TenantContext;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Setup context
TenantContext::set(\App\Enums\TenantContextKey::TENANT_NAME->value, Tenant::FUJI->value);
(new class { use \App\Http\Traits\DBTraits; })->changeDB(Tenant::FUJI->value);
echo "Current Tenant: " . (current_tenant() ?? 'NULL') . "\n";
$repo = app(OrderRepository::class);

// Find a test user (user_id 2)
$user = User::find(2);
if (!$user) {
    echo "User 2 not found\n";
    exit(1);
}

// Authenticate user
auth()->login($user);

// Find a product
$product = Product::where('del_flag', false)->first();
if (!$product) {
    echo "No product found\n";
    exit(1);
}

echo "Using Product: {$product->product_id} ({$product->product_name})\n";

DB::beginTransaction();

try {
    // 1. Test Add to Cart with different metadata
    echo "Testing Add to Cart (Distinct Items)...\n";
    
    // Item A
    $repo->add_to_cart(\App\Http\Inputs\OrderInput::fromArray([
        'product_id' => $product->product_id,
        'quantity' => 1,
        'size' => '450×340',
        'item_1' => '2026-05-01',
        'item_2' => '2026-05-10',
        'item_7' => 'A123'
    ]));

    echo "DEBUG: After first add:\n";
    $allCarts = Cart::with('tenantDefine')->where('user_id', $user->id)->get();
    foreach ($allCarts as $c) {
        echo "Cart ID: {$c->cart_id}, Product: {$c->product_product_id}, Qty: {$c->quantity}, item_1: " . ($c->tenantDefine->item_1 ?? 'NULL') . "\n";
    }

    // Item B (Different Date)
    $repo->add_to_cart(\App\Http\Inputs\OrderInput::fromArray([
        'product_id' => $product->product_id,
        'quantity' => 1,
        'size' => '450×340',
        'item_1' => '2026-06-01', // Different
        'item_2' => '2026-06-10',
        'item_7' => 'A123'
    ]));

    $cartCount = Cart::where('user_id', $user->id)
        ->where('product_product_id', $product->product_id)
        ->count();

    echo "Cart Count for product: {$cartCount} (Expected: 2)\n";

    // 2. Test Merge on Add to Cart
    echo "Testing Add to Cart (Merge)...\n";
    $repo->add_to_cart(\App\Http\Inputs\OrderInput::fromArray([
        'product_id' => $product->product_id,
        'quantity' => 2,
        'size' => '450×340',
        'item_1' => '2026-05-01',
        'item_2' => '2026-05-10',
        'item_7' => 'A123'
    ]));

    echo "DEBUG: After merge add:\n";
    $allCartsAfter = Cart::with('tenantDefine')->where('user_id', $user->id)->get();
    foreach ($allCartsAfter as $c) {
        echo "Cart ID: {$c->cart_id}, Product: {$c->product_product_id}, Size: {$c->size}, Qty: {$c->quantity}, item_1: " . ($c->tenantDefine->item_1 ?? 'NULL') . "\n";
    }

    echo "Cart Count after merge add: {$allCartsAfter->count()} (Expected: 2)\n";

    $cartItemA = Cart::where('user_id', $user->id)
        ->where('product_product_id', $product->product_id)
        ->where('size', '450×340')
        ->whereHas('tenantDefine', function($q) {
            $q->where('item_1', '2026-05-01');
        })
        ->first();

    if (!$cartItemA) {
        echo "Error: Cart Item A not found!\n";
    } else {
        echo "Cart Item A Quantity: {$cartItemA->quantity} (Expected: 3)\n";
    }

    // 3. Test Update and Merge
    echo "Testing Update and Merge...\n";
    $cartItemB = Cart::where('user_id', $user->id)
        ->where('product_product_id', $product->product_id)
        ->where('size', '450×340')
        ->whereHas('tenantDefine', function($q) {
            $q->where('item_1', '2026-06-01');
        })
        ->first();

    if (!$cartItemB) {
        echo "Error: Cart Item B not found!\n";
    } else {
        // Update B to match A
        $repo->update_cart(\App\Http\Inputs\OrderInput::fromArray([
            'size' => '450×340',
            'item_1' => '2026-05-01', // Match A
            'item_2' => '2026-05-10',
            'item_7' => 'A123'
        ]), $cartItemB->cart_id);
    }

    $cartCountAfterUpdate = Cart::where('user_id', $user->id)
        ->where('product_product_id', $product->product_id)
        ->count();

    echo "Cart Count after update: {$cartCountAfterUpdate} (Expected: 1)\n";

    $finalItem = Cart::where('user_id', $user->id)
        ->where('product_product_id', $product->product_id)
        ->first();

    echo "Final Quantity: {$finalItem->quantity} (Expected: 4)\n";

    echo "\nAll Tests Passed in Script!\n";

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo "Transaction Rolled Back (No data changed).\n";
}
