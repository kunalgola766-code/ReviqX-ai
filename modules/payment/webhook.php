<?php
/**
 * WebPress Pay — Instant Payment Notification (IPN) Webhook Handler (PHP SDK)
 * 
 * Set this script URL in WebPress Pay Merchant Portal -> API Credentials -> Webhook URL.
 * When a customer completes a UPI payment, WebPress Pay immediately sends a POST notification here.
 */

require_once __DIR__ . '/WebPressPay.php';

// Ensure the request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(array('status' => false, 'message' => 'Method Not Allowed'));
    exit;
}

// Retrieve incoming POST data
$postData = $_POST;

$client = new WebPressPay('YOUR_MERCHANT_USER_TOKEN', 'https://pay.yourdomain.com');
$verification = $client->verifyWebhook($postData);

if ($verification['verified']) {
    $orderId = $verification['order_id'];
    $data    = $verification['data'];
    $amount  = $data['amount'] ?? '';
    $utr     = $data['utr'] ?? '';

    // =========================================================================
    // TODO: Update your internal database / order management system here!
    // Example:
    // markOrderAsPaidInDatabase($orderId, $amount, $utr);
    // =========================================================================

    // Optional: Log payment event
    // file_put_contents(__DIR__ . '/webhook_log.txt', date('[Y-m-d H:i:s] ') . "Order Paid: " . json_encode($data) . PHP_EOL, FILE_APPEND);

    // Respond with HTTP 200 OK to acknowledge receipt
    http_response_code(200);
    echo json_encode(array('status' => true, 'message' => 'Webhook received and order fulfilled successfully'));
    exit;
} else {
    // Unverified or pending webhook payload
    http_response_code(400);
    echo json_encode(array('status' => false, 'message' => 'Invalid or unverified webhook status'));
    exit;
}
?>
