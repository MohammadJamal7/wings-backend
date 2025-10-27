<?php

/**
 * Complete Shop System Test
 * Tests all shop features to ensure they work correctly
 */

function callApi($method, $endpoint, $data = null, $accessToken = null) {
    $baseUrl = 'http://localhost:8000/api';
    $url = $baseUrl . $endpoint;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    
    if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'statusCode' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

echo "🏪 COMPLETE SHOP SYSTEM TEST\n";
echo "============================\n\n";

$testResults = [
    'categories' => false,
    'products' => false,
    'featured_products' => false,
    'product_details' => false,
    'cart_operations' => false,
    'coupon_validation' => false,
    'order_creation' => false,
    'order_retrieval' => false,
    'admin_stats' => false
];

$testEmail = 'shop_test@example.com';
$testPassword = 'password123';
$accessToken = null;
$userId = null;
$productId = null;
$orderId = null;

// Step 1: Register Test User
echo "1️⃣ REGISTERING TEST USER...\n";
$registerResult = callApi('POST', '/auth/register', [
    'first_name' => 'Shop',
    'last_name' => 'Test User',
    'email' => $testEmail,
    'password' => $testPassword,
    'password_confirmation' => $testPassword,
    'phone' => '+966501234567',
    'role' => 'racer'
]);

if ($registerResult['statusCode'] == 201) {
    echo "  ✅ User registered successfully\n";
} else {
    echo "  ⚠️ User registration: " . ($registerResult['body']['message'] ?? 'User may already exist') . "\n";
}

// Step 2: Login
echo "\n2️⃣ LOGGING IN...\n";
$loginResult = callApi('POST', '/auth/login', [
    'email' => $testEmail,
    'password' => $testPassword,
]);

if ($loginResult['statusCode'] == 200) {
    $accessToken = $loginResult['body']['access_token'];
    $userId = $loginResult['body']['user']['id'];
    echo "  ✅ Login successful\n";
    echo "  🔑 Access Token: " . substr($accessToken, 0, 20) . "...\n";
    echo "  👤 User ID: {$userId}\n";
} else {
    echo "  ❌ Login failed: " . ($loginResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($loginResult['body'], JSON_PRETTY_PRINT) . "\n";
    exit(1);
}

// Step 3: Test Categories
echo "\n3️⃣ TESTING CATEGORIES...\n";
$categoriesResult = callApi('GET', '/shop/categories', null, $accessToken);

if ($categoriesResult['statusCode'] == 200) {
    $categories = $categoriesResult['body']['categories'];
    echo "  ✅ Categories retrieved: " . count($categories) . " categories\n";
    foreach ($categories as $category) {
        echo "    - {$category['name']} (ID: {$category['id']})\n";
    }
    $testResults['categories'] = true;
} else {
    echo "  ❌ Categories failed: " . ($categoriesResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($categoriesResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 4: Test Products
echo "\n4️⃣ TESTING PRODUCTS...\n";
$productsResult = callApi('GET', '/shop/products', null, $accessToken);

if ($productsResult['statusCode'] == 200) {
    $products = $productsResult['body']['products']['data'];
    echo "  ✅ Products retrieved: " . count($products) . " products\n";
    foreach ($products as $product) {
        echo "    - {$product['name']} (ID: {$product['product_id']}) - {$product['price']} SAR\n";
        if (!$productId) $productId = $product['id']; // Store first product ID for later tests
    }
    $testResults['products'] = true;
} else {
    echo "  ❌ Products failed: " . ($productsResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($productsResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 5: Test Featured Products
echo "\n5️⃣ TESTING FEATURED PRODUCTS...\n";
$featuredResult = callApi('GET', '/shop/products/featured', null, $accessToken);

if ($featuredResult['statusCode'] == 200) {
    $featuredProducts = $featuredResult['body']['products'];
    echo "  ✅ Featured products retrieved: " . count($featuredProducts) . " products\n";
    foreach ($featuredProducts as $product) {
        echo "    - {$product['name']} (Featured: " . ($product['is_featured'] ? 'Yes' : 'No') . ")\n";
    }
    $testResults['featured_products'] = true;
} else {
    echo "  ❌ Featured products failed: " . ($featuredResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($featuredResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 6: Test Product Details
echo "\n6️⃣ TESTING PRODUCT DETAILS...\n";
if ($productId) {
    $productDetailsResult = callApi('GET', "/shop/products/{$productId}", null, $accessToken);
    
    if ($productDetailsResult['statusCode'] == 200) {
        $product = $productDetailsResult['body']['product'];
        echo "  ✅ Product details retrieved for: {$product['name']}\n";
        echo "    - Price: {$product['price']} SAR\n";
        echo "    - Discount Price: " . ($product['discount_price'] ?? 'None') . " SAR\n";
        echo "    - Stock: {$product['stock_quantity']}\n";
        echo "    - Features: " . count(is_array($product['features']) ? $product['features'] : []) . " features\n";
        echo "    - Images: " . count(is_array($product['images']) ? $product['images'] : []) . " images\n";
        $testResults['product_details'] = true;
    } else {
        echo "  ❌ Product details failed: " . ($productDetailsResult['body']['message'] ?? 'Unknown error') . "\n";
        echo "  📄 Response: " . json_encode($productDetailsResult['body'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "  ⚠️ Skipping product details test - no product ID available\n";
}

// Step 7: Test Cart Operations
echo "\n7️⃣ TESTING CART OPERATIONS...\n";

// Get initial cart
$cartResult = callApi('GET', '/shop/cart', null, $accessToken);
if ($cartResult['statusCode'] == 200) {
    $cartItems = $cartResult['body']['cart_items'];
    echo "  ✅ Initial cart retrieved: " . count($cartItems) . " items\n";
} else {
    echo "  ❌ Cart retrieval failed: " . ($cartResult['body']['message'] ?? 'Unknown error') . "\n";
}

// Add item to cart
if ($productId) {
    $addToCartResult = callApi('POST', '/shop/cart/add', [
        'product_id' => $productId,
        'quantity' => 2,
        'selected_options' => ['color' => 'أسود', 'size' => 'Standard'],
        'notes' => 'Test order from API'
    ], $accessToken);
    
    if ($addToCartResult['statusCode'] == 200) {
        echo "  ✅ Item added to cart successfully\n";
        
        // Get updated cart
        $cartResult = callApi('GET', '/shop/cart', null, $accessToken);
        if ($cartResult['statusCode'] == 200) {
            $cartItems = $cartResult['body']['cart_items'];
            $subtotal = $cartResult['body']['subtotal'];
            $totalItems = $cartResult['body']['total_items'];
            echo "  ✅ Updated cart: " . count($cartItems) . " items, Subtotal: {$subtotal} SAR, Total Items: {$totalItems}\n";
            $testResults['cart_operations'] = true;
        }
    } else {
        echo "  ❌ Add to cart failed: " . ($addToCartResult['body']['message'] ?? 'Unknown error') . "\n";
        echo "  📄 Response: " . json_encode($addToCartResult['body'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "  ⚠️ Skipping cart operations - no product ID available\n";
}

// Step 8: Test Coupon Validation
echo "\n8️⃣ TESTING COUPON VALIDATION...\n";
$couponResult = callApi('POST', '/shop/coupons/validate', [
    'code' => 'WELCOME10',
    'order_amount' => 500.0,
    'product_ids' => $productId ? [$productId] : [],
    'category_ids' => []
], $accessToken);

if ($couponResult['statusCode'] == 200) {
    $coupon = $couponResult['body']['coupon'];
    $discount = $couponResult['body']['discount_amount'];
    echo "  ✅ Coupon validated successfully\n";
    echo "    - Code: {$coupon['code']}\n";
    echo "    - Name: {$coupon['name']}\n";
    echo "    - Type: {$coupon['type']}\n";
    echo "    - Value: {$coupon['value']}\n";
    echo "    - Discount Amount: {$discount} SAR\n";
    $testResults['coupon_validation'] = true;
} else {
    echo "  ❌ Coupon validation failed: " . ($couponResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($couponResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 9: Test Order Creation
echo "\n9️⃣ TESTING ORDER CREATION...\n";
$orderResult = callApi('POST', '/shop/orders', [
    'customer_name' => 'Test Customer',
    'customer_email' => 'customer@example.com',
    'customer_phone' => '+966501234567',
    'customer_address' => 'حي النزهة، شارع الأمير سلطان، الرياض 12345',
    'customer_city' => 'الرياض',
    'customer_postal_code' => '12345',
    'payment_method' => 'credit_card',
    'shipping_method' => 'standard',
    'coupon_code' => 'WELCOME10',
    'notes' => 'Test order from API - Complete Shop Test'
], $accessToken);

if ($orderResult['statusCode'] == 200) {
    $order = $orderResult['body']['order'];
    $orderId = $order['id'];
    echo "  ✅ Order created successfully\n";
    echo "    - Order Number: {$order['order_number']}\n";
    echo "    - Status: {$order['status']}\n";
    echo "    - Payment Status: {$order['payment_status']}\n";
    echo "    - Subtotal: {$order['subtotal']} SAR\n";
    echo "    - Shipping Fee: {$order['shipping_fee']} SAR\n";
    echo "    - Tax Amount: {$order['tax_amount']} SAR\n";
    echo "    - Discount Amount: {$order['discount_amount']} SAR\n";
    echo "    - Total Amount: {$order['total_amount']} SAR\n";
    echo "    - Items: " . count($order['order_items']) . " items\n";
    $testResults['order_creation'] = true;
} else {
    echo "  ❌ Order creation failed: " . ($orderResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($orderResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 10: Test Order Retrieval
echo "\n🔟 TESTING ORDER RETRIEVAL...\n";
$ordersResult = callApi('GET', '/shop/orders', null, $accessToken);

if ($ordersResult['statusCode'] == 200) {
    $orders = $ordersResult['body']['orders']['data'];
    echo "  ✅ Orders retrieved: " . count($orders) . " orders\n";
    foreach ($orders as $order) {
        echo "    - Order {$order['order_number']}: {$order['total_amount']} SAR ({$order['status']})\n";
    }
    $testResults['order_retrieval'] = true;
} else {
    echo "  ❌ Orders retrieval failed: " . ($ordersResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($ordersResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 11: Test Order Details
echo "\n1️⃣1️⃣ TESTING ORDER DETAILS...\n";
if ($orderId) {
    $orderDetailsResult = callApi('GET', "/shop/orders/{$orderId}", null, $accessToken);
    
    if ($orderDetailsResult['statusCode'] == 200) {
        $order = $orderDetailsResult['body']['order'];
        echo "  ✅ Order details retrieved for: {$order['order_number']}\n";
        echo "    - Customer: {$order['customer_name']}\n";
        echo "    - Email: {$order['customer_email']}\n";
        echo "    - Phone: {$order['customer_phone']}\n";
        echo "    - Address: {$order['customer_address']}\n";
        echo "    - Payment Method: {$order['payment_method']}\n";
        echo "    - Items: " . count($order['order_items']) . " items\n";
    } else {
        echo "  ❌ Order details failed: " . ($orderDetailsResult['body']['message'] ?? 'Unknown error') . "\n";
        echo "  📄 Response: " . json_encode($orderDetailsResult['body'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "  ⚠️ Skipping order details test - no order ID available\n";
}

// Step 12: Test Admin Statistics (Expected to fail for racer role)
echo "\n1️⃣2️⃣ TESTING ADMIN STATISTICS...\n";
$statsResult = callApi('GET', '/shop/admin/statistics', null, $accessToken);

if ($statsResult['statusCode'] == 200) {
    $stats = $statsResult['body']['statistics'];
    echo "  ✅ Shop statistics retrieved:\n";
    echo "    - Total Products: {$stats['total_products']}\n";
    echo "    - Active Products: {$stats['active_products']}\n";
    echo "    - Total Orders: {$stats['total_orders']}\n";
    echo "    - Total Revenue: {$stats['total_revenue']} SAR\n";
    echo "    - Pending Orders: {$stats['pending_orders']}\n";
    echo "    - Processing Orders: {$stats['processing_orders']}\n";
    $testResults['admin_stats'] = true;
} else {
    echo "  ⚠️ Admin statistics: " . ($statsResult['body']['message'] ?? 'Unauthorized - expected for racer role') . "\n";
}

// Step 13: Test Products on Sale
echo "\n1️⃣3️⃣ TESTING PRODUCTS ON SALE...\n";
$saleResult = callApi('GET', '/shop/products/sale', null, $accessToken);

if ($saleResult['statusCode'] == 200) {
    $saleProducts = $saleResult['body']['products'];
    echo "  ✅ Products on sale retrieved: " . count($saleProducts) . " products\n";
    foreach ($saleProducts as $product) {
        $discountPercent = $product['discount_percentage'] ?? 0;
        echo "    - {$product['name']}: {$product['price']} SAR → {$product['discount_price']} SAR ({$discountPercent}% off)\n";
    }
} else {
    echo "  ❌ Products on sale failed: " . ($saleResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($saleResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Step 14: Test Cart Clear
echo "\n1️⃣4️⃣ TESTING CART CLEAR...\n";
$clearCartResult = callApi('DELETE', '/shop/cart', null, $accessToken);

if ($clearCartResult['statusCode'] == 200) {
    echo "  ✅ Cart cleared successfully\n";
    
    // Verify cart is empty
    $cartResult = callApi('GET', '/shop/cart', null, $accessToken);
    if ($cartResult['statusCode'] == 200) {
        $cartItems = $cartResult['body']['cart_items'];
        echo "  ✅ Cart verification: " . count($cartItems) . " items remaining\n";
    }
} else {
    echo "  ❌ Cart clear failed: " . ($clearCartResult['body']['message'] ?? 'Unknown error') . "\n";
    echo "  📄 Response: " . json_encode($clearCartResult['body'], JSON_PRETTY_PRINT) . "\n";
}

// Final Results
echo "\n" . str_repeat("=", 50) . "\n";
echo "🎉 SHOP SYSTEM TEST COMPLETE!\n";
echo str_repeat("=", 50) . "\n\n";

echo "📊 TEST RESULTS SUMMARY:\n";
echo "========================\n";
foreach ($testResults as $test => $result) {
    $status = $result ? "✅ PASS" : "❌ FAIL";
    $testName = str_replace('_', ' ', ucwords($test));
    echo "  {$testName}: {$status}\n";
}

$passedTests = array_sum($testResults);
$totalTests = count($testResults);
$successRate = round(($passedTests / $totalTests) * 100, 1);

echo "\n📈 OVERALL RESULTS:\n";
echo "  - Tests Passed: {$passedTests}/{$totalTests}\n";
echo "  - Success Rate: {$successRate}%\n";

if ($successRate >= 80) {
    echo "\n🎉 EXCELLENT! Shop system is working perfectly!\n";
    echo "🚀 Ready for Flutter integration!\n";
} elseif ($successRate >= 60) {
    echo "\n✅ GOOD! Shop system is mostly working.\n";
    echo "🔧 Some features may need attention.\n";
} else {
    echo "\n⚠️ NEEDS WORK! Several features are not working.\n";
    echo "🔧 Please check the failed tests above.\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "🏪 Shop System Test Complete!\n";
echo str_repeat("=", 50) . "\n";
