# WebPress Pay — Official PHP SDK

Official PHP integration SDK for **WebPress Pay** zero-fee instant UPI payment gateway.

---

## 📦 Files Overview

| File | Description |
|---|---|
| `WebPressPay.php` | Main SDK class client with connection testing, order creation, order status checking, and webhook validation. |
| `test_connection.php` | Interactive browser & CLI diagnostic script to test gateway reachability and API credentials. |
| `index.php` | Quick-start example to initiate payment and redirect customers to checkout. |
| `callback.php` | Example of checking real-time order / UTR status. |
| `webhook.php` | Production-ready Instant Payment Notification (IPN) webhook listener. |

---

## 🚀 Quick Start

### 1. Initialize Client
```php
require_once __DIR__ . '/WebPressPay.php';

$gatewayUrl = 'https://pay.yourdomain.com'; // Your WebPress Pay platform URL
$userToken  = 'YOUR_MERCHANT_USER_TOKEN';    // 32-character API User Token

$pay = new WebPressPay($userToken, $gatewayUrl);
```

### 2. Test Connection
```php
$diagnostic = $pay->testConnection();

if ($diagnostic['success']) {
    echo "Connection verified! Latency: " . $diagnostic['response_time_ms'] . " ms";
} else {
    echo "Error: " . $diagnostic['message'];
}
```

### 3. Create Payment Order
```php
$response = $pay->createOrder([
    'amount'          => 100.00,
    'order_id'        => 'ORDER_' . time(),
    'redirect_url'    => 'https://yourwebsite.com/success',
    'customer_mobile' => '9876543210',
    'remark1'         => 'Order #1001'
]);

if (!empty($response['status']) && !empty($response['result']['payment_url'])) {
    // Redirect customer
    header('Location: ' . $response['result']['payment_url']);
    exit;
} else {
    echo "Payment initialization failed: " . $response['message'];
}
```

### 4. Check Order Status
```php
$status = $pay->checkOrderStatus('ORDER_123456');

if ($status['status'] === 'COMPLETED') {
    $utr = $status['result']['utr'];
    echo "Order paid via UPI! Bank UTR: " . $utr;
}
```

---

## 🔒 Security Best Practices
- Keep your `user_token` confidential on your server.
- Never expose the `user_token` in frontend JavaScript or public repositories.
- Use HTTPS for all production checkout redirects and webhook callbacks.
