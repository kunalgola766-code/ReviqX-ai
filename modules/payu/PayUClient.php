<?php
/**
 * PayUClient.php
 * Official PayU Hosted Checkout & Web Service Verification API Client (SHA-512).
 * Docs: https://docs.payu.in/docs/payu-hosted-checkout
 */

class PayUClient {
    const TEST_PAYMENT_URL = 'https://test.payu.in/_payment';
    const PROD_PAYMENT_URL = 'https://secure.payu.in/_payment';
    const TEST_WS_URL      = 'https://test.payu.in/merchant/postservice.php?form=2';
    const PROD_WS_URL      = 'https://info.payu.in/merchant/postservice.php?form=2';

    private $merchantKey;
    private $merchantSalt;
    private $environment; // 'test' or 'production'

    public function __construct($merchantKey, $merchantSalt, $environment = 'test') {
        $this->merchantKey  = trim((string)$merchantKey);
        $this->merchantSalt = trim((string)$merchantSalt);
        $this->environment  = (strtolower(trim((string)$environment)) === 'production') ? 'production' : 'test';
    }

    public function getMerchantKey() {
        return $this->merchantKey;
    }

    public function getEnvironment() {
        return $this->environment;
    }

    public function getPaymentUrl() {
        return ($this->environment === 'production') ? self::PROD_PAYMENT_URL : self::TEST_PAYMENT_URL;
    }

    public function getWebServiceUrl() {
        return ($this->environment === 'production') ? self::PROD_WS_URL : self::TEST_WS_URL;
    }

    /**
     * Generate Forward Request SHA-512 Hash
     * Formula: sha512(key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||salt)
     */
    public function generateRequestHash($txnid, $amount, $productinfo, $firstname, $email, $udf = []) {
        $udf1 = (string)($udf[1] ?? '');
        $udf2 = (string)($udf[2] ?? '');
        $udf3 = (string)($udf[3] ?? '');
        $udf4 = (string)($udf[4] ?? '');
        $udf5 = (string)($udf[5] ?? '');

        $hashSeq = implode('|', [
            $this->merchantKey,
            $txnid,
            $amount,
            $productinfo,
            $firstname,
            $email,
            $udf1,
            $udf2,
            $udf3,
            $udf4,
            $udf5,
            '', '', '', '', '',
            $this->merchantSalt
        ]);

        return strtolower(hash('sha512', $hashSeq));
    }

    /**
     * Verify PayU Reverse Response SHA-512 Hash
     * Formula: sha512([additionalCharges|]salt|status||||||udf5|udf4|udf3|udf2|udf1|email|firstname|productinfo|amount|txnid|key)
     */
    public function verifyResponseHash(array $postData) {
        if ($this->merchantKey === '' || $this->merchantSalt === '' || empty($postData['hash'])) {
            return false;
        }

        $status      = (string)($postData['status'] ?? '');
        $firstname   = (string)($postData['firstname'] ?? '');
        $amount      = (string)($postData['amount'] ?? '');
        $txnid       = (string)($postData['txnid'] ?? '');
        $postedHash  = strtolower((string)$postData['hash']);
        $key         = (string)($postData['key'] ?? $this->merchantKey);
        $productinfo = (string)($postData['productinfo'] ?? '');
        $email       = (string)($postData['email'] ?? '');
        $udf1        = (string)($postData['udf1'] ?? '');
        $udf2        = (string)($postData['udf2'] ?? '');
        $udf3        = (string)($postData['udf3'] ?? '');
        $udf4        = (string)($postData['udf4'] ?? '');
        $udf5        = (string)($postData['udf5'] ?? '');

        $seq = implode('|', [
            $this->merchantSalt,
            $status,
            '', '', '', '', '',
            $udf5,
            $udf4,
            $udf3,
            $udf2,
            $udf1,
            $email,
            $firstname,
            $productinfo,
            $amount,
            $txnid,
            $key
        ]);

        if (!empty($postData['additionalCharges'])) {
            $seq = $postData['additionalCharges'] . '|' . $seq;
        }

        $expectedHash = strtolower(hash('sha512', $seq));
        return hash_equals($expectedHash, $postedHash);
    }

    /**
     * Server-side verify_payment Web Service Call
     * Hash: sha512(key|command|var1|salt)
     */
    public function verifyPaymentStatus($txnid) {
        if ($this->merchantKey === '' || $this->merchantSalt === '') {
            return ['status' => false, 'http_code' => 0, 'message' => 'PayU Merchant Key and Salt are required.'];
        }

        $command = 'verify_payment';
        $hashStr = $this->merchantKey . '|' . $command . '|' . $txnid . '|' . $this->merchantSalt;
        $hash = strtolower(hash('sha512', $hashStr));

        $ch = curl_init($this->getWebServiceUrl());
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_POSTFIELDS     => http_build_query([
                'key'     => $this->merchantKey,
                'command' => $command,
                'var1'    => $txnid,
                'hash'    => $hash
            ]),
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
            return [
                'status'    => false,
                'http_code' => $httpCode,
                'message'   => 'Invalid JSON response from PayU (HTTP ' . $httpCode . ').'
            ];
        }

        return [
            'status'    => !empty($decoded['status']),
            'http_code' => $httpCode,
            'message'   => $decoded['msg'] ?? '',
            'data'      => $decoded
        ];
    }

    /**
     * Test PayU Merchant Key & Salt via verify_payment web service endpoint
     */
    public function testConnection() {
        $start = microtime(true);
        if ($this->merchantKey === '' || $this->merchantSalt === '') {
            return [
                'success'          => false,
                'http_code'        => 0,
                'response_time_ms' => 0,
                'message'          => 'Please enter both PayU Merchant Key and Merchant Salt.'
            ];
        }

        $res = $this->verifyPaymentStatus('RF_TEST_PING_000');
        $ms = (int)round((microtime(true) - $start) * 1000);
        $msg = (string)($res['message'] ?? '');

        $isAuthError = (
            stripos($msg, 'invalid hash') !== false ||
            stripos($msg, 'invalid merchant') !== false ||
            stripos($msg, 'invalid key') !== false ||
            stripos($msg, 'checksum') !== false ||
            stripos($msg, 'unauthorized') !== false ||
            stripos($msg, 'network error') !== false ||
            stripos($msg, 'invalid json') !== false
        );

        $isMissingPingTx = (
            stripos($msg, 'not found') !== false ||
            stripos($msg, 'no data') !== false
        );

        if (!$isAuthError && (!empty($res['status']) || (isset($res['data']['status']) && (int)$res['data']['status'] === 1) || $isMissingPingTx)) {
            $envLabel = ($this->environment === 'production') ? 'Production' : 'Test / Sandbox';
            return [
                'success'          => true,
                'http_code'        => $res['http_code'],
                'response_time_ms' => $ms,
                'message'          => "Connection Successful! PayU {$envLabel} Merchant Key and Salt verified."
            ];
        }

        return [
            'success'          => false,
            'http_code'        => $res['http_code'],
            'response_time_ms' => $ms,
            'message'          => 'PayU verification failed: ' . ($msg ?: 'Invalid Merchant Key or Salt')
        ];
    }
}
