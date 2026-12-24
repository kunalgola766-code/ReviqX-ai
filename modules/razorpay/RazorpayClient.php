<?php
/**
 * RazorpayClient.php
 * Official Razorpay REST API v1 Client (Orders, Payment Lookup, Signature Verification & Diagnostics).
 * Docs: https://razorpay.com/docs/api/orders/
 */

class RazorpayClient {
    const API_BASE = 'https://api.razorpay.com/v1';

    private $keyId;
    private $keySecret;

    public function __construct($keyId, $keySecret) {
        $this->keyId     = trim((string)$keyId);
        $this->keySecret = trim((string)$keySecret);
    }

    public function getKeyId() {
        return $this->keyId;
    }

    /**
     * Send HTTP request to Razorpay API v1 with Basic Auth
     */
    private function request($method, $path, $payload = null) {
        if ($this->keyId === '' || $this->keySecret === '') {
            return [
                'http_code' => 0,
                'error'     => 'Razorpay Key ID and Key Secret are required.',
                'data'      => null
            ];
        }

        $url = self::API_BASE . $path;
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];

        if (strtoupper($method) === 'POST') {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERPWD        => $this->keyId . ':' . $this->keySecret,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['http_code' => $httpCode, 'error' => 'Network error: ' . $curlErr, 'data' => null];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return [
                'http_code' => $httpCode,
                'error'     => 'Invalid JSON response from Razorpay (HTTP ' . $httpCode . ').',
                'data'      => null
            ];
        }

        return ['http_code' => $httpCode, 'error' => '', 'data' => $decoded];
    }

    /**
     * Create a Razorpay Order (amount converted to subunits/paise)
     * POST https://api.razorpay.com/v1/orders
     */
    public function createOrder($amountInMajorUnits, $receiptOrderId, $notes = [], $currency = 'INR') {
        $amountSubunits = (int)round((float)$amountInMajorUnits * 100);
        if ($amountSubunits < 100) {
            return ['status' => false, 'message' => 'Minimum order amount is 1.00 ' . $currency . '.'];
        }

        $payload = [
            'amount'   => $amountSubunits,
            'currency' => strtoupper(trim($currency)) ?: 'INR',
            'receipt'  => substr((string)$receiptOrderId, 0, 40),
            'notes'    => $notes
        ];

        $res = $this->request('POST', '/orders', $payload);
        if ($res['error'] !== '') {
            return ['status' => false, 'message' => $res['error'], 'raw' => $res['data']];
        }

        $data = $res['data'];
        if ($res['http_code'] >= 200 && $res['http_code'] < 300 && !empty($data['id'])) {
            return ['status' => true, 'order' => $data];
        }

        $errDesc = $data['error']['description'] ?? ($data['message'] ?? 'Failed to create Razorpay order.');
        return ['status' => false, 'message' => $errDesc, 'http_code' => $res['http_code'], 'raw' => $data];
    }

    /**
     * Fetch Payments for a Razorpay Order
     * GET https://api.razorpay.com/v1/orders/{order_id}/payments
     */
    public function fetchOrderPayments($razorpayOrderId) {
        $res = $this->request('GET', '/orders/' . rawurlencode($razorpayOrderId) . '/payments');
        if ($res['error'] !== '') {
            return ['status' => false, 'message' => $res['error']];
        }
        return [
            'status'    => ($res['http_code'] >= 200 && $res['http_code'] < 300),
            'http_code' => $res['http_code'],
            'data'      => $res['data']
        ];
    }

    /**
     * Verify HMAC-SHA256 Razorpay Checkout Payment Signature
     * signature = hmac_sha256(razorpay_order_id + "|" + razorpay_payment_id, key_secret)
     */
    public function verifyPaymentSignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature) {
        if ($this->keySecret === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $this->keySecret);
        return hash_equals($expected, (string)$razorpaySignature);
    }

    /**
     * Test API Key ID & Key Secret authentication against GET /v1/orders?count=1
     */
    public function testConnection() {
        $start = microtime(true);
        if ($this->keyId === '' || $this->keySecret === '') {
            return [
                'success'          => false,
                'http_code'        => 0,
                'response_time_ms' => 0,
                'message'          => 'Please enter both Razorpay Key ID and Key Secret.'
            ];
        }

        $res = $this->request('GET', '/orders?count=1');
        $ms = (int)round((microtime(true) - $start) * 1000);

        if ($res['error'] !== '') {
            return [
                'success'          => false,
                'http_code'        => $res['http_code'],
                'response_time_ms' => $ms,
                'message'          => $res['error']
            ];
        }

        if ($res['http_code'] === 200 && isset($res['data']['entity'])) {
            $modeLabel = (strpos($this->keyId, 'rzp_live_') === 0) ? 'Live Mode' : 'Test / Sandbox Mode';
            return [
                'success'          => true,
                'http_code'        => $res['http_code'],
                'response_time_ms' => $ms,
                'message'          => "Connection Successful! Authenticated with Razorpay ({$modeLabel})."
            ];
        }

        $errDesc = $res['data']['error']['description'] ?? 'Invalid Razorpay API credentials.';
        return [
            'success'          => false,
            'http_code'        => $res['http_code'],
            'response_time_ms' => $ms,
            'message'          => 'Razorpay authentication failed: ' . $errDesc
        ];
    }
}
