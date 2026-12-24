<?php
/**
 * WebPress Pay — Order Status Verification Example (PHP SDK)
 * 
 * Demonstrates how to verify the real-time payment status of an order
 * using the order ID and merchant user token.
 */

require_once __DIR__ . '/WebPressPay.php';

// 1. Configure Gateway & API Credentials
$gatewayUrl = 'https://pay.yourdomain.com'; // Replace with your WebPress Pay gateway base URL
$userToken  = 'YOUR_MERCHANT_USER_TOKEN';    // Replace with your 32-char user_token

$client = new WebPressPay($userToken, $gatewayUrl);

// 2. Order ID to Check
$orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : 'ORD_1700000000_123';

// 3. Query Real-Time Status from Gateway
$statusData = $client->checkOrderStatus($orderId);

// 4. Handle Status Result
if (!empty($statusData['status']) && $statusData['status'] === 'COMPLETED') {
    $res = $statusData['result'] ?? array();
    
    echo "<h3>Payment Status: COMPLETED (SUCCESS)</h3>";
    echo "<ul>";
    echo "<li><b>Order ID:</b> " . htmlspecialchars($res['orderId'] ?? $orderId) . "</li>";
    echo "<li><b>Transaction Status:</b> " . htmlspecialchars($res['txnStatus'] ?? 'COMPLETED') . "</li>";
    echo "<li><b>Amount Paid:</b> ₹" . htmlspecialchars($res['amount'] ?? '0.00') . "</li>";
    echo "<li><b>Bank UTR / Ref:</b> " . htmlspecialchars($res['utr'] ?? 'N/A') . "</li>";
    echo "<li><b>Payment Date:</b> " . htmlspecialchars($res['date'] ?? date('Y-m-d H:i:s')) . "</li>";
    echo "</ul>";
} else {
    echo "<h3>Payment Verification Status: " . htmlspecialchars($statusData['status'] ?? 'PENDING/FAILED') . "</h3>";
    echo "<p><b>Message:</b> " . htmlspecialchars($statusData['message'] ?? 'Transaction is pending or not found.') . "</p>";
}
?>
