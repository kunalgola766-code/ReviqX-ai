<?php
/**
 * PayPalClient.php
 * Official PayPal REST API v2 Client (OAuth 2.0 Token, Create Order, Capture Order & Diagnostics).
 * Docs: https://developer.paypal.com/docs/api/orders/v2/
 */

class PayPalClient {
    const SANDBOX_BASE = 'https://api-m.sandbox.paypal.com';
    const LIVE_BASE    = 'https://api-m.paypal.com';

    private $clientId;
    private $clientSecret;
    private $environment; // 'sandbox' or 'live'

    public function __construct($clientId, $clientSecret, $environment = 'sandbox') {
        $this->clientId     = trim((string)$clientId);
        $this->clientSecret = trim((string)$clientSecret);
        $this->environment  = (strtolower(trim((string)$environment)) === 'live') ? 'live' : 'sandbox';
    }

    public function getEnvironment() {
        return $this->environment;
    }

    private function getBaseUrl() {
        return ($this->environment === 'live') ? self::LIVE_BASE : self::SANDBOX_BASE;
    }

    /**
     * Request OAuth 2.0 Access Token from /v1/oauth2/token
     */
    public function getAccessToken() {
        if ($this->clientId === '' || $this->clientSecret === '') {
            return ['status' => false, 'http_code' => 0, 'message' => 'PayPal Client ID and Client Secret are required.'];
        }

        $ch = curl_init($this->getBaseUrl() . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERPWD        => $this->clientId . ':' . $this->clientSecret,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Accept-Language: en_US',
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['status' => false, 'http_code' => $httpCode, 'message' => 'Network error: ' . $curlErr];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return ['status' => false, 'http_code' => $httpCode, 'message' => 'Invalid JSON response from PayPal (HTTP ' . $httpCode . ').'];
        }

        if ($httpCode === 200 && !empty($decoded['access_token'])) {
            return [
                'status'       => true,
                'http_code'    => $httpCode,
                'access_token' => $decoded['access_token'],
                'data'         => $decoded
            ];
        }

        $errDesc = $decoded['error_description'] ?? ($decoded['message'] ?? 'PayPal OAuth authentication failed.');
        return ['status' => false, 'http_code' => $httpCode, 'message' => $errDesc, 'data' => $decoded];
    }

    private function apiRequest($method, $path, $accessToken, $payload = null) {
        $ch = curl_init($this->getBaseUrl() . $path);
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ];

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload !== null ? json_encode($payload) : '{}');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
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
        return ['http_code' => $httpCode, 'error' => '', 'data' => is_array($decoded) ? $decoded : null];
    }

    /**
     * Create PayPal Order v2 (intent = CAPTURE)
     * POST /v2/checkout/orders
     */
    public function createOrder($amountValue, $currencyCode, $referenceId, $description, $returnUrl, $cancelUrl) {
        $tokenRes = $this->getAccessToken();
        if (empty($tokenRes['status'])) {
            return ['status' => false, 'message' => $tokenRes['message']];
        }

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => (string)$referenceId,
                    'custom_id'    => substr((string)$referenceId, 0, 127),
                    'description'  => substr((string)$description, 0, 127),
                    'amount'       => [
                        'currency_code' => strtoupper(trim($currencyCode)) ?: 'USD',
                        'value'         => number_format((float)$amountValue, 2, '.', '')
                    ]
                ]
            ],
            'application_context' => [
                'return_url'  => (string)$returnUrl,
                'cancel_url'  => (string)$cancelUrl,
                'user_action' => 'PAY_NOW'
            ]
        ];

        $res = $this->apiRequest('POST', '/v2/checkout/orders', $tokenRes['access_token'], $payload);
        if ($res['error'] !== '') {
            return ['status' => false, 'message' => $res['error']];
        }

        $data = $res['data'];
        if ($res['http_code'] >= 200 && $res['http_code'] < 300 && !empty($data['id'])) {
            $approveUrl = '';
            foreach (($data['links'] ?? []) as $lnk) {
                if (($lnk['rel'] ?? '') === 'approve' && !empty($lnk['href'])) {
                    $approveUrl = $lnk['href'];
                    break;
                }
            }
            return ['status' => true, 'order' => $data, 'approve_url' => $approveUrl];
        }

        $errMsg = $data['details'][0]['description'] ?? ($data['message'] ?? 'Failed to create PayPal order.');
        return ['status' => false, 'message' => $errMsg, 'http_code' => $res['http_code'], 'raw' => $data];
    }

    /**
     * Capture approved PayPal Order
     * POST /v2/checkout/orders/{id}/capture
     */
    public function captureOrder($paypalOrderId) {
        $tokenRes = $this->getAccessToken();
        if (empty($tokenRes['status'])) {
            return ['status' => false, 'message' => $tokenRes['message']];
        }

        $res = $this->apiRequest('POST', '/v2/checkout/orders/' . rawurlencode($paypalOrderId) . '/capture', $tokenRes['access_token']);
        if ($res['error'] !== '') {
            return ['status' => false, 'message' => $res['error']];
        }

        $data = $res['data'];
        return [
            'status'    => ($res['http_code'] >= 200 && $res['http_code'] < 300),
            'http_code' => $res['http_code'],
            'data'      => $data
        ];
    }

    /**
     * Fetch PayPal Order details
     * GET /v2/checkout/orders/{id}
     */
    public function getOrder($paypalOrderId) {
        $tokenRes = $this->getAccessToken();
        if (empty($tokenRes['status'])) {
            return ['status' => false, 'message' => $tokenRes['message']];
        }

        $res = $this->apiRequest('GET', '/v2/checkout/orders/' . rawurlencode($paypalOrderId), $tokenRes['access_token']);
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
     * Test PayPal OAuth 2.0 Credentials
     */
    public function testConnection() {
        $start = microtime(true);
        $tokenRes = $this->getAccessToken();
        $ms = (int)round((microtime(true) - $start) * 1000);

        if (!empty($tokenRes['status'])) {
            $envLabel = ($this->environment === 'live') ? 'Live' : 'Sandbox';
            return [
                'success'          => true,
                'http_code'        => $tokenRes['http_code'],
                'response_time_ms' => $ms,
                'message'          => "Connection Successful! PayPal {$envLabel} OAuth 2.0 token generated."
            ];
        }

        return [
            'success'          => false,
            'http_code'        => $tokenRes['http_code'] ?? 0,
            'response_time_ms' => $ms,
            'message'          => 'PayPal authentication failed: ' . ($tokenRes['message'] ?? 'Unknown error')
        ];
    }
}
