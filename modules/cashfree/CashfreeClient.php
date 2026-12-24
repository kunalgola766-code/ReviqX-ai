<?php
/**
 * CashfreeClient.php
 * Official Cashfree Payment Gateway REST API Client (x-api-version: 2023-08-01).
 * Docs: https://www.cashfree.com/docs/api-reference/payments/latest/orders/create
 */

class CashfreeClient {
    const SANDBOX_BASE    = 'https://sandbox.cashfree.com/pg';
    const PRODUCTION_BASE = 'https://api.cashfree.com/pg';
    const API_VERSION     = '2023-08-01';

    private $clientId;
    private $clientSecret;
    private $environment; // 'sandbox' or 'production'

    public function __construct($clientId, $clientSecret, $environment = 'sandbox') {
        $this->clientId     = trim((string)$clientId);
        $this->clientSecret = trim((string)$clientSecret);
        $this->environment  = (strtolower(trim((string)$environment)) === 'production') ? 'production' : 'sandbox';
    }

    public function getEnvironment() {
        return $this->environment;
    }

    private function getBaseUrl() {
        return ($this->environment === 'production') ? self::PRODUCTION_BASE : self::SANDBOX_BASE;
    }

    private function request($method, $path, $payload = null) {
        if ($this->clientId === '' || $this->clientSecret === '') {
            return [
                'http_code' => 0,
                'error'     => 'Cashfree App ID (Client ID) and Secret Key are required.',
                'data'      => null
            ];
        }

        $url = $this->getBaseUrl() . $path;
        $ch = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'x-api-version: ' . self::API_VERSION,
            'x-client-id: ' . $this->clientId,
            'x-client-secret: ' . $this->clientSecret,
        ];

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        // Windows PHP builds may lack a CA bundle. Use the OS trust store.
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }

        $raw      = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            error_log('Cashfree connection failed: ' . $curlErr);
            return ['http_code' => $httpCode, 'error' => 'Unable to connect to Cashfree. Check your payment status before retrying.', 'data' => null];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return [
                'http_code' => $httpCode,
                'error'     => 'Invalid JSON response from Cashfree (HTTP ' . $httpCode . ').',
                'data'      => null
            ];
        }

        return ['http_code' => $httpCode, 'error' => '', 'data' => $decoded];
    }

    public static function usesLocalPopup(string $url): bool {
        return parse_url($url, PHP_URL_SCHEME) === 'http'
            && in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);
    }

    public const LOCAL_LIVE_MESSAGE = 'Cashfree live checkout requires an approved HTTPS domain. For local testing, use Cashfree Sandbox with test credentials.';

    /**
     * Create a Cashfree Payment Gateway Order (returns payment_session_id)
     * POST /pg/orders
     */
    public function createOrder($orderId, $amount, array $customerDetails, $returnUrl, $currency = 'INR', $orderNote = '') {
        if ($this->environment === 'production' && self::usesLocalPopup($returnUrl)) {
            return ['status' => false, 'message' => self::LOCAL_LIVE_MESSAGE];
        }
        $rawDigits = preg_replace('/[^0-9]/', '', (string)($customerDetails['customer_phone'] ?? '9999999999'));
        $phone10 = strlen($rawDigits) >= 10 ? substr($rawDigits, -10) : '9999999999';

        $payload = [
            'order_id'       => (string)$orderId,
            'order_amount'   => round((float)$amount, 2),
            'order_currency' => strtoupper(trim($currency)) ?: 'INR',
            'customer_details' => [
                'customer_id'    => (string)($customerDetails['customer_id'] ?? 'cust_' . time()),
                'customer_phone' => $phone10,
                'customer_email' => (string)($customerDetails['customer_email'] ?? 'customer@example.com'),
                'customer_name'  => (string)($customerDetails['customer_name'] ?? 'Customer'),
            ],
        ];
        if (parse_url($returnUrl, PHP_URL_SCHEME) === 'https') {
            $payload['order_meta'] = ['return_url' => $returnUrl];
        } elseif (!self::usesLocalPopup($returnUrl)) {
            return ['status' => false, 'message' => 'Cashfree checkout requires an HTTPS site URL.'];
        }
        if ($orderNote !== '') {
            $payload['order_note'] = substr($orderNote, 0, 200);
        }

        $res = $this->request('POST', '/orders', $payload);
        if ($res['error'] !== '') {
            return ['status' => false, 'message' => $res['error'], 'raw' => $res['data']];
        }

        $data = $res['data'];
        if ($res['http_code'] >= 200 && $res['http_code'] < 300 && !empty($data['payment_session_id'])) {
            return ['status' => true, 'order' => $data];
        }

        $errMsg = $data['message'] ?? 'Failed to create Cashfree order.';
        return ['status' => false, 'message' => $errMsg, 'http_code' => $res['http_code'], 'raw' => $data];
    }

    /**
     * Fetch Order details
     * GET /pg/orders/{order_id}
     */
    public function getOrder($orderId) {
        $res = $this->request('GET', '/orders/' . rawurlencode($orderId));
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
     * Fetch Payments linked to a Cashfree Order
     * GET /pg/orders/{order_id}/payments
     */
    public function getOrderPayments($orderId) {
        $res = $this->request('GET', '/orders/' . rawurlencode($orderId) . '/payments');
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
     * Test Cashfree API credentials against GET /pg/orders/RF_PING_CHECK
     * Note: Cashfree returns HTTP 404 (order not found) when headers/credentials are valid,
     * and HTTP 401/403 when x-client-id or x-client-secret is invalid.
     */
    public function testConnection() {
        $start = microtime(true);
        if ($this->clientId === '' || $this->clientSecret === '') {
            return [
                'success'          => false,
                'http_code'        => 0,
                'response_time_ms' => 0,
                'message'          => 'Please enter both Cashfree Client ID (App ID) and Client Secret.'
            ];
        }

        $res = $this->request('GET', '/orders/RF_TEST_PING_CHECK');
        $ms = (int)round((microtime(true) - $start) * 1000);

        if ($res['error'] !== '') {
            return [
                'success'          => false,
                'http_code'        => $res['http_code'],
                'response_time_ms' => $ms,
                'message'          => $res['error']
            ];
        }

        $code = $res['http_code'];
        $data = $res['data'];

        if ($code === 200 || ($code === 404 && (
            (isset($data['code']) && stripos((string)$data['code'], 'order_not_found') !== false) ||
            (isset($data['message']) && stripos((string)$data['message'], 'does not exist') !== false)
        ))) {
            $envLabel = ucfirst($this->environment);
            return [
                'success'          => true,
                'http_code'        => $code,
                'response_time_ms' => $ms,
                'message'          => "Connection Successful! Cashfree {$envLabel} API credentials verified."
            ];
        }

        $errMsg = $data['message'] ?? ('Authentication failed (HTTP ' . $code . ').');
        return [
            'success'          => false,
            'http_code'        => $code,
            'response_time_ms' => $ms,
            'message'          => 'Cashfree error: ' . $errMsg
        ];
    }
}
