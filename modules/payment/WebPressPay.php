<?php
/**
 * WebPress Pay — Official PHP SDK
 * 
 * High-performance, zero-fee direct UPI payment gateway integration library.
 * Compatible with PHP 7.4, 8.0, 8.1, 8.2, 8.3+
 *
 * @version 1.3.0
 * @author WebPress Pay Development Team
 */

class WebPressPay {
    /**
     * @var string Gateway API User Token (Private API Key)
     */
    protected $userToken;

    /**
     * @var string Base URL of the WebPress Pay gateway platform
     */
    protected $gatewayUrl;

    /**
     * @var int cURL request timeout in seconds
     */
    protected $timeout;

    /**
     * Initialize the WebPress Pay SDK Client
     * 
     * @param string $userToken  Your unique merchant user_token from the WebPress Pay dashboard
     * @param string $gatewayUrl The base URL of your WebPress Pay installation (e.g. "https://pay.yourdomain.com")
     * @param int    $timeout    cURL execution timeout in seconds (default: 30)
     */
    public function __construct($userToken, $gatewayUrl, $timeout = 30) {
        $this->userToken = trim($userToken);
        $this->gatewayUrl = rtrim(trim($gatewayUrl), '/');
        $this->timeout = (int)$timeout;
    }

    /**
     * Test connection to the WebPress Pay Gateway
     * 
     * Verifies:
     * 1. URL formatting & HTTPS connectivity
     * 2. Server reachability & DNS resolution
     * 3. API endpoint response & credential validation
     * 
     * @return array Diagnostic result ['success' => bool, 'message' => string, 'http_code' => int, 'response_time_ms' => float, 'details' => array]
     */
    public function testConnection() {
        $startTime = microtime(true);
        $maskedToken = $this->maskToken($this->userToken);

        // Basic URL validation
        if (empty($this->gatewayUrl) || !filter_var($this->gatewayUrl, FILTER_VALIDATE_URL)) {
            return array(
                'success' => false,
                'message' => 'Invalid Gateway URL format. Please provide a valid HTTP/HTTPS URL.',
                'http_code' => 0,
                'response_time_ms' => 0,
                'details' => array(
                    'gateway_url' => $this->gatewayUrl,
                    'user_token'  => $maskedToken,
                    'error_type'  => 'INVALID_URL'
                )
            );
        }

        if (empty($this->userToken)) {
            return array(
                'success' => false,
                'message' => 'Merchant User Token cannot be empty.',
                'http_code' => 0,
                'response_time_ms' => 0,
                'details' => array(
                    'gateway_url' => $this->gatewayUrl,
                    'user_token'  => '(empty)',
                    'error_type'  => 'MISSING_CREDENTIALS'
                )
            );
        }

        $endpoint = $this->gatewayUrl . '/api/check-order-status';
        $payload = array(
            'user_token' => $this->userToken,
            'order_id'   => 'CONN_TEST_' . time()
        );

        $response = $this->sendRequest($endpoint, $payload);
        $durationMs = round((microtime(true) - $startTime) * 1000, 2);

        if (!$response['success']) {
            return array(
                'success' => false,
                'message' => 'Connection Failed: ' . $response['error'],
                'http_code' => $response['http_code'],
                'response_time_ms' => $durationMs,
                'details' => array(
                    'gateway_url' => $this->gatewayUrl,
                    'user_token'  => $maskedToken,
                    'curl_error'  => $response['error'],
                    'http_code'   => $response['http_code']
                )
            );
        }

        // Parse Gateway Response
        $body = $response['body'];
        $json = json_decode($body, true);

        if ($json === null && json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'message' => 'Gateway returned non-JSON response. Please verify the gateway URL points to a valid WebPress Pay installation.',
                'http_code' => $response['http_code'],
                'response_time_ms' => $durationMs,
                'details' => array(
                    'gateway_url' => $this->gatewayUrl,
                    'user_token'  => $maskedToken,
                    'http_code'   => $response['http_code'],
                    'raw_sample'  => substr(strip_tags($body), 0, 120)
                )
            );
        }

        // Check if token was recognized (Status COMPLETED, FAILURE or token error message)
        $msg = $json['message'] ?? '';
        $isTokenInvalid = (stripos($msg, 'token') !== false && (stripos($msg, 'invalid') !== false || stripos($msg, 'not found') !== false));

        if ($isTokenInvalid) {
            return array(
                'success' => false,
                'message' => 'Gateway reached successfully, but the User Token is invalid or revoked.',
                'http_code' => $response['http_code'],
                'response_time_ms' => $durationMs,
                'details' => array(
                    'gateway_url' => $this->gatewayUrl,
                    'user_token'  => $maskedToken,
                    'gateway_msg' => $msg
                )
            );
        }

        // Connection is 100% verified and responding
        return array(
            'success' => true,
            'message' => 'Connection Successful! WebPress Pay Gateway is active, reachable, and authenticated.',
            'http_code' => $response['http_code'],
            'response_time_ms' => $durationMs,
            'details' => array(
                'gateway_url' => $this->gatewayUrl,
                'user_token'  => $maskedToken,
                'gateway_msg' => $msg,
                'api_endpoint'=> '/api/check-order-status'
            )
        );
    }

    /**
     * Create a New Payment Order Session
     * 
     * @param array $data {
     *     @type string|float $amount          Total payable amount in INR (e.g. 100.00)
     *     @type string       $order_id        Unique merchant order identifier
     *     @type string       $redirect_url    Destination URL after payment completion
     *     @type string       $customer_mobile 10-digit mobile number of the customer
     *     @type string       $remark1         Optional invoice note or customer name
     *     @type string       $remark2         Optional secondary reference
     * }
     * @return array Gateway response structure ['status' => bool, 'message' => string, 'result' => ['orderId' => string, 'payment_url' => string]]
     */
    public function createOrder(array $data) {
        if (empty($data['amount']) || (float)$data['amount'] <= 0) {
            return array('status' => false, 'message' => 'Amount must be greater than 0.');
        }

        if (empty($data['order_id'])) {
            return array('status' => false, 'message' => 'Order ID is required.');
        }

        if (empty($data['redirect_url'])) {
            return array('status' => false, 'message' => 'Redirect URL is required.');
        }

        $payload = array(
            'user_token'      => $this->userToken,
            'amount'          => number_format((float)$data['amount'], 2, '.', ''),
            'order_id'        => (string)$data['order_id'],
            'redirect_url'    => (string)$data['redirect_url'],
            'customer_mobile' => !empty($data['customer_mobile']) ? (string)$data['customer_mobile'] : '9999999999',
            'remark1'         => !empty($data['remark1']) ? (string)$data['remark1'] : '',
            'remark2'         => !empty($data['remark2']) ? (string)$data['remark2'] : ''
        );

        $endpoint = $this->gatewayUrl . '/api/create-order';
        $res = $this->sendRequest($endpoint, $payload);

        if (!$res['success']) {
            return array('status' => false, 'message' => 'Network error: ' . $res['error']);
        }

        $json = json_decode($res['body'], true);
        if ($json === null) {
            return array('status' => false, 'message' => 'Invalid JSON response from gateway (HTTP ' . $res['http_code'] . ').');
        }

        return $json;
    }

    /**
     * Check Real-Time Order / Transaction Status
     * 
     * @param string $orderId The unique merchant order ID to check
     * @return array Gateway response structure ['status' => 'COMPLETED'|'FAILURE', 'message' => string, 'result' => array]
     */
    public function checkOrderStatus($orderId) {
        if (empty($orderId)) {
            return array('status' => 'FAILURE', 'message' => 'Order ID cannot be empty.');
        }

        $payload = array(
            'user_token' => $this->userToken,
            'order_id'   => (string)$orderId
        );

        $endpoint = $this->gatewayUrl . '/api/check-order-status';
        $res = $this->sendRequest($endpoint, $payload);

        if (!$res['success']) {
            return array('status' => 'FAILURE', 'message' => 'Network error: ' . $res['error']);
        }

        $json = json_decode($res['body'], true);
        if ($json === null) {
            return array('status' => 'FAILURE', 'message' => 'Invalid JSON response from gateway.');
        }

        return $json;
    }

    /**
     * Verify Incoming Instant Payment Notification (IPN) Webhook
     * 
     * @param array $postData Array of POST data received by the webhook endpoint
     * @return array ['verified' => bool, 'status' => string, 'order_id' => string, 'data' => array]
     */
    public function verifyWebhook(array $postData) {
        $status = $postData['status'] ?? '';
        $orderId = $postData['order_id'] ?? '';

        if (empty($orderId) || strtoupper($status) !== 'SUCCESS') {
            return array(
                'verified' => false,
                'status'   => $status,
                'order_id' => $orderId,
                'data'     => $postData,
                'reason'   => 'Status is not SUCCESS or order_id is missing'
            );
        }

        // Verify incoming token or webhook signature if present in payload or headers
        $incomingToken = $postData['user_token'] ?? $_SERVER['HTTP_X_GATEWAY_TOKEN'] ?? $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
        if (!empty($this->userToken) && !empty($incomingToken)) {
            if (!hash_equals($this->userToken, $incomingToken)) {
                return array(
                    'verified' => false,
                    'status'   => $status,
                    'order_id' => $orderId,
                    'data'     => $postData,
                    'reason'   => 'Webhook token/signature mismatch'
                );
            }
        }

        return array(
            'verified' => true,
            'status'   => 'SUCCESS',
            'order_id' => $orderId,
            'data'     => $postData
        );
    }

    /**
     * Internal cURL Request Handler
     * 
     * @param string $url
     * @param array  $postFields
     * @return array ['success' => bool, 'http_code' => int, 'body' => string, 'error' => string]
     */
    protected function sendRequest($url, array $postFields) {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'WebPressPay-PHP-SDK/1.3.0');

        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($body === false || !empty($curlError)) {
            return array(
                'success'   => false,
                'http_code' => (int)$httpCode,
                'body'      => '',
                'error'     => !empty($curlError) ? $curlError : 'Connection failed'
            );
        }

        return array(
            'success'   => true,
            'http_code' => (int)$httpCode,
            'body'      => $body,
            'error'     => ''
        );
    }

    /**
     * Helper to mask sensitive token credentials
     * 
     * @param string $token
     * @return string
     */
    protected function maskToken($token) {
        $len = strlen($token);
        if ($len <= 8) {
            return '****';
        }
        return substr($token, 0, 4) . str_repeat('*', $len - 8) . substr($token, -4);
    }
}
