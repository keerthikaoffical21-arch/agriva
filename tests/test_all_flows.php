<?php
/**
 * AGRIVA Comprehensive Automated Test Suite
 * Tests all 9 critical user journeys and business logic flows
 */

$baseUrl = 'http://127.0.0.1:8080';
$cookieFile = __DIR__ . '/test_cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

function makeRequest($method, $url, $data = [], $useCookie = true, $isJson = false) {
    global $baseUrl, $cookieFile;
    $ch = curl_init();
    
    $fullUrl = str_starts_with($url, 'http') ? $url : $baseUrl . $url;
    curl_setopt($ch, CURLOPT_URL, $fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    if ($useCookie) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($isJson) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $json = json_decode($response, true);
    return ['code' => $httpCode, 'body' => $response, 'json' => $json];
}

function assertTest($name, $condition, $details = '') {
    if ($condition) {
        echo "  [✓ PASS] $name\n";
    } else {
        echo "  [✗ FAIL] $name - Details: $details\n";
        exit(1);
    }
}

echo "\n======================================================\n";
echo "       AGRIVA AUTOMATED FULL-STACK VERIFICATION\n";
echo "======================================================\n\n";

// Test 1: Storefront & Catalog
echo "1. Testing Public Storefront & Catalog API...\n";
$res = makeRequest('GET', '/');
assertTest("Homepage returns HTTP 200", $res['code'] === 200);

$res = makeRequest('GET', '/api/products');
assertTest("Products catalog API returns success", !empty($res['json']['success']));
assertTest("Produce items count >= 15", ($res['json']['count'] ?? 0) >= 15);

// Test 2: Quick Demo Auth & Role Middleware
echo "\n2. Testing Authentication & Multi-Role Demo Switcher...\n";
$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'customer']);
assertTest("Customer demo login succeeds", !empty($res['json']['success']));
assertTest("Customer role is 'customer'", $res['json']['user']['role_name'] === 'customer');

// Test 3: Cart Stock & Live Price Validation
echo "\n3. Testing Cart Stock & Dynamic Daily Price Engine...\n";
$cartPayload = [
    'items' => [
        ['product_id' => 1, 'quantity' => 2], // Tomatoes
        ['product_id' => 5, 'quantity' => 1], // Alphonso Mangoes
    ]
];
$res = makeRequest('POST', '/api/cart/validate', $cartPayload, true, true);
assertTest("Cart validation succeeds", !empty($res['json']['success']));
assertTest("Cart identifies 2 distinct farmers", ($res['json']['farmers_count'] ?? 0) === 2);
assertTest("Cart calculates positive subtotal", ($res['json']['subtotal'] ?? 0) > 0);

// Test 4: Multi-Farmer Checkout & Transactional Order Split
echo "\n4. Testing Multi-Farmer Checkout & Order Dispatch...\n";
$checkoutPayload = [
    'items' => [
        ['product_id' => 1, 'quantity' => 2],
        ['product_id' => 5, 'quantity' => 1]
    ],
    'fulfillment_type' => 'home_delivery',
    'payment_method' => 'online_card_upi',
    'address' => 'Flat 4B, Emerald Heights, Race Course Road',
    'city' => 'Coimbatore',
    'pincode' => '641018',
    'instructions' => 'Call customer upon arrival'
];
$res = makeRequest('POST', '/api/orders/checkout', $checkoutPayload, true, true);
assertTest("Multi-farmer checkout creates master order", !empty($res['json']['success']));
$createdOrderId = $res['json']['order_id'] ?? 0;
assertTest("Master Order ID generated ($createdOrderId)", $createdOrderId > 0);

// Test 5: Order Tracking & Handover OTP Verification
echo "\n5. Testing Live Order Tracking & Sub-Orders Breakdown...\n";
$res = makeRequest('GET', "/api/orders/$createdOrderId");
assertTest("Fetch order details returns HTTP 200", $res['code'] === 200);
$orderData = $res['json']['order'] ?? [];
assertTest("Order has 2 farmer sub-orders", count($orderData['farmer_orders'] ?? []) === 2);
$handoverOtp = $orderData['delivery_handover_otp'] ?? '';
assertTest("Generated Handover OTP: $handoverOtp", !empty($handoverOtp));

// Test 6: Farmer Daily Availability & Order Acceptance
echo "\n6. Testing Farmer Portal (Selvam) & Daily Pricing Updates...\n";
$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'farmer']);
assertTest("Farmer login succeeds", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/products/daily-availability', [
    'product_id' => 1,
    'daily_price' => 44.50,
    'available_qty' => 48,
    'is_available' => 1,
    'harvest_time_notes' => 'Dawn Harvest Batch'
]);
assertTest("Farmer updates today's price and stock", !empty($res['json']['success']));

$subOrderId = $orderData['farmer_orders'][0]['id'] ?? 1;
$res = makeRequest('POST', "/api/farmer/orders/$subOrderId/status", ['status' => 'packed']);
assertTest("Farmer marks sub-order as packed", !empty($res['json']['success']));

// Test 7: Delivery Partner Online Shift, Mission Acceptance & OTP Handover
echo "\n7. Testing Delivery Partner Portal & OTP Fulfillment...\n";
$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'delivery_partner']);
assertTest("Delivery partner login succeeds", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/delivery/toggle-online', ['is_online' => 1, 'latitude' => 10.591, 'longitude' => 76.974]);
assertTest("Delivery partner toggles Online", !empty($res['json']['success']));

$deliveryId = $orderData['delivery_id'] ?? 1;
$res = makeRequest('POST', '/api/delivery/accept', ['delivery_id' => $deliveryId]);
assertTest("Delivery partner accepts mission", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/delivery/mark-picked-up', ['delivery_id' => $deliveryId]);
assertTest("Delivery partner marks farm pickup complete", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/delivery/complete', ['delivery_id' => $deliveryId, 'otp' => $handoverOtp]);
assertTest("Delivery partner completes mission with Customer OTP", !empty($res['json']['success']));

// Test 8: Staff Farmer Verification & Financial Settlements
echo "\n8. Testing Staff Verification & Finance Settlements...\n";
$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'staff.verify@agriva.com']);
assertTest("Verification staff login succeeds", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/staff/verify-farmer', ['farmer_id' => 1, 'status' => 'verified']);
assertTest("Staff verifies farmer certification", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'staff.finance@agriva.com']);
assertTest("Finance staff login succeeds", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/staff/process-settlement', ['settlement_id' => 1]);
assertTest("Finance staff releases farmer settlement payout", !empty($res['json']['success']));

// Test 9: Super Admin Command Center & Audit Trail
echo "\n9. Testing Super Admin Oversight & Audit Logging...\n";
$res = makeRequest('POST', '/api/auth/quick-login', ['role_or_email' => 'super_admin']);
assertTest("Super Admin login succeeds", !empty($res['json']['success']));

$res = makeRequest('POST', '/api/admin/setting', ['setting_key' => 'min_order_amount', 'setting_value' => '60.00']);
assertTest("Super admin updates platform parameter", !empty($res['json']['success']));

echo "\n======================================================\n";
echo "  ALL 9 AGRIVA SYSTEM FLOWS VERIFIED SUCCESSFULLY!\n";
echo "======================================================\n\n";
