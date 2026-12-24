<?php
/**
 * WebPress Pay — Create Order Example (PHP SDK)
 * 
 * Demonstrates how to create an instant UPI payment session and
 * redirect the customer to the WebPress Pay checkout page.
 */

require_once __DIR__ . '/WebPressPay.php';

// 1. Configure Gateway & API Credentials
$gatewayUrl = 'https://pay.yourdomain.com'; // Replace with your WebPress Pay gateway base URL
$userToken  = 'YOUR_MERCHANT_USER_TOKEN';    // Replace with your 32-char user_token from Merchant Portal

$client = new WebPressPay($userToken, $gatewayUrl);

// 2. Prepare Order Payload
$orderData = array(
    'amount'          => 100.00,                     // Amount in INR
    'order_id'        => 'ORD_' . time() . '_' . mt_rand(100, 999), // Unique Order ID
    'redirect_url'    => 'https://yourwebsite.com/payment-success.php', // Customer return URL
    'customer_mobile' => '9876543210',               // Customer mobile number
    'remark1'         => 'E-Commerce Order #1001',   // Optional remark
    'remark2'         => 'Standard Checkout'         // Optional secondary remark
);

// 3. Initiate Payment Session
$response = $client->createOrder($orderData);

// 4. Handle Gateway Response
if (!empty($response['status']) && !empty($response['result']['payment_url'])) {
    $paymentUrl = $response['result']['payment_url'];
    $orderId    = $response['result']['orderId'];

    // In a live web application, redirect the customer to the payment page:
    // header('Location: ' . $paymentUrl);
    // exit;

    echo "<h3>Order Created Successfully!</h3>";
    echo "<p><b>Order ID:</b> " . htmlspecialchars($orderId) . "</p>";
    echo "<p><a href='" . htmlspecialchars($paymentUrl) . "' style='display:inline-block; padding:10px 20px; background:#059669; color:#fff; text-decoration:none; border-radius:6px;'>Proceed to WebPress Pay Checkout &rarr;</a></p>";
} else {
    echo "<h3>Failed to Create Order</h3>";
    echo "<p style='color:red;'><b>Error:</b> " . htmlspecialchars($response['message'] ?? 'Unknown gateway error') . "</p>";
}
?>
