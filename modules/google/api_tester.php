<?php
/**
 * api_tester.php
 * Isolated Google API Test & Validation Module.
 *
 * PURPOSE: Test and validate Google API connectivity from the Admin Panel.
 * This module is intentionally isolated from production API integrations.
 * All tests use read-only, non-destructive requests.
 *
 * REMOVABLE: This file can be safely deleted without affecting any production
 * API functionality. Production integrations do NOT depend on this module.
 *
 * Results are stored in the `app_settings` table under keys like:
 *   api_test_places_classic, api_test_oauth_credentials, etc.
 */

// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

class GoogleAPITester {

    // ── Status Constants ──────────────────────────────────────────────────────
    const STATUS_WORKING            = 'working';
    const STATUS_CONNECTED          = 'connected';
    const STATUS_NOT_CONFIGURED     = 'not_configured';
    const STATUS_UNTESTED           = 'untested';
    const STATUS_AUTH_FAILED        = 'auth_failed';
    const STATUS_PERMISSION_DENIED  = 'permission_denied';
    const STATUS_API_NOT_ENABLED    = 'api_not_enabled';
    const STATUS_ACCESS_NOT_GRANTED = 'access_not_granted';
    const STATUS_QUOTA_EXCEEDED     = 'quota_exceeded';
    const STATUS_INVALID_CREDENTIAL = 'invalid_credential';
    const STATUS_REQUEST_FAILED     = 'request_failed';
    const STATUS_NO_TOKEN           = 'no_oauth_token';

    // ── All supported API IDs ─────────────────────────────────────────────────
    public static $apiIds = [
        'places_classic',
        'places_new',
        'maps_js',
        'oauth_credentials',
        'account_management',
        'business_information',
        'business_performance',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // MAIN ENTRY POINT
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Run a test for a specific API, save and return the result.
     */
    public static function runTest($apiId, $config) {
        global $db;

        switch ($apiId) {
            case 'places_classic':
                $result = self::testPlacesClassic($config['google']['places_api_key'] ?? '');
                break;
            case 'places_new':
                $result = self::testPlacesNew($config['google']['places_api_key'] ?? '');
                break;
            case 'maps_js':
                $result = self::testMapsJs($config['google']['maps_api_key'] ?? '');
                break;
            case 'oauth_credentials':
                $result = self::testOAuthCredentials($config['google'] ?? [], $db);
                break;
            case 'account_management':
                $result = self::testAccountManagement($db, $config);
                break;
            case 'business_information':
                $result = self::testBusinessInformation($db, $config);
                break;
            case 'business_performance':
                $result = self::testPerformanceAPI($db, $config);
                break;
            default:
                $result = self::makeResult(self::STATUS_REQUEST_FAILED, 'Unknown API ID: ' . htmlspecialchars($apiId));
        }

        // Persist result
        self::saveResult($apiId, $result, $db);

        // Log failures to Debug Center (tagged as API_TEST — not production)
        $failStatuses = [
            self::STATUS_AUTH_FAILED, self::STATUS_PERMISSION_DENIED,
            self::STATUS_API_NOT_ENABLED, self::STATUS_ACCESS_NOT_GRANTED,
            self::STATUS_QUOTA_EXCEEDED, self::STATUS_INVALID_CREDENTIAL,
            self::STATUS_REQUEST_FAILED,
        ];
        if (in_array($result['status'], $failStatuses)) {
            write_debug_log(
                'API_TEST',
                "[API Test] $apiId failed — " . $result['message'],
                ['status' => $result['status'], 'http_code' => $result['http_code'] ?? 0]
            );
        }

        return $result;
    }

    /**
     * Handle AJAX test request from admin panel.
     * Sends JSON response and exits.
     */
    public static function handleAjaxTest($apiId, $config, $db) {
        header('Content-Type: application/json');

        if (!in_array($apiId, self::$apiIds)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid API ID']);
            return;
        }

        try {
            $result = self::runTest($apiId, $config);
            echo json_encode([
                'success'   => true,
                'result'    => $result,
                'api_id'    => $apiId,
                'tested_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error'   => 'Test execution error: ' . $e->getMessage(),
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // INDIVIDUAL API TESTS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Test Places API (Classic / Legacy Maps Platform).
     * Uses findplacefromtext — completely read-only.
     */
    public static function testPlacesClassic($apiKey) {
        if (empty($apiKey) || in_array($apiKey, ['YOUR_PLACES_API_KEY', 'YOUR_GOOGLE_API_KEY'])) {
            return self::makeResult(self::STATUS_NOT_CONFIGURED, 'Places API key is not configured. Add it in the Google Services section below.');
        }

        $url = 'https://maps.googleapis.com/maps/api/place/findplacefromtext/json'
             . '?input=coffee+shop&inputtype=textquery&fields=name,place_id&key=' . urlencode($apiKey);

        [$httpCode, $response] = self::curlGet($url);

        if ($httpCode === 0) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not reach Google Places API. Check server internet connectivity.', 0);
        }

        $data = json_decode($response, true);
        $status = $data['status'] ?? 'UNKNOWN';

        if ($httpCode === 200 && in_array($status, ['OK', 'ZERO_RESULTS'])) {
            $count = isset($data['candidates']) ? count($data['candidates']) : 0;
            return self::makeResult(self::STATUS_WORKING, "API key is valid. Test search returned {$count} result(s).", $httpCode);
        }

        $errMsg = $data['error_message'] ?? "Status: $status";

        switch ($status) {
            case 'REQUEST_DENIED':
                return self::makeResult(self::STATUS_INVALID_CREDENTIAL, "API key denied: $errMsg", $httpCode);
            case 'OVER_QUERY_LIMIT':
                return self::makeResult(self::STATUS_QUOTA_EXCEEDED, "Quota exceeded: $errMsg", $httpCode);
            case 'INVALID_REQUEST':
                return self::makeResult(self::STATUS_REQUEST_FAILED, "Invalid request format: $errMsg", $httpCode);
            default:
                return self::makeResult(self::STATUS_REQUEST_FAILED, "Unexpected status '$status': $errMsg", $httpCode);
        }
    }

    /**
     * Test Places API (New / v1).
     * Uses searchText endpoint — read-only.
     * Note: Uses the same API key as the classic Places API, but the
     * "Places API (New)" must be separately enabled in Google Cloud Console.
     */
    public static function testPlacesNew($apiKey) {
        if (empty($apiKey) || in_array($apiKey, ['YOUR_PLACES_API_KEY', 'YOUR_GOOGLE_API_KEY'])) {
            return self::makeResult(self::STATUS_NOT_CONFIGURED, 'API key not configured. Places API (New) uses the same key as the classic Places API, but must be enabled separately in Google Cloud Console.');
        }

        $url  = 'https://places.googleapis.com/v1/places:searchText';
        $body = json_encode(['textQuery' => 'coffee shop']);
        $headers = [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: places.displayName,places.id',
        ];

        [$httpCode, $response] = self::curlPost($url, $body, $headers);

        if ($httpCode === 0) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not reach Places API (New). Check server internet connectivity.', 0);
        }

        if ($httpCode === 200) {
            $data  = json_decode($response, true);
            $count = isset($data['places']) ? count($data['places']) : 0;
            return self::makeResult(self::STATUS_WORKING, "Places API (New) is working. Test search returned {$count} result(s).", $httpCode);
        }

        $data    = json_decode($response, true);
        $errCode = $data['error']['status'] ?? '';
        $errMsg  = $data['error']['message'] ?? "HTTP $httpCode";

        if ($httpCode === 403) {
            if (stripos($errMsg, 'API key') !== false || stripos($errCode, 'INVALID') !== false) {
                return self::makeResult(self::STATUS_INVALID_CREDENTIAL, "Invalid API key: $errMsg", $httpCode);
            }
            if (stripos($errMsg, 'not been used') !== false || stripos($errMsg, 'is disabled') !== false || $errCode === 'SERVICE_DISABLED') {
                return self::makeResult(self::STATUS_API_NOT_ENABLED, "Places API (New) is not enabled in your Google Cloud project. Go to console.cloud.google.com → APIs & Services → Enable 'Places API (New)'. Details: $errMsg", $httpCode);
            }
            return self::makeResult(self::STATUS_PERMISSION_DENIED, "Access denied: $errMsg", $httpCode);
        }
        if ($httpCode === 401) {
            return self::makeResult(self::STATUS_AUTH_FAILED, "API key authentication failed: $errMsg", $httpCode);
        }
        if ($httpCode === 429) {
            return self::makeResult(self::STATUS_QUOTA_EXCEEDED, "Quota exceeded: $errMsg", $httpCode);
        }

        return self::makeResult(self::STATUS_REQUEST_FAILED, "HTTP {$httpCode}: $errMsg", $httpCode);
    }

    /**
     * Test Maps Javascript API Key format & HTTP load via maps.googleapis.com/maps/api/js
     */
    public static function testMapsJs($apiKey) {
        if (empty($apiKey) || in_array($apiKey, ['YOUR_MAPS_API_KEY', 'YOUR_GOOGLE_API_KEY'])) {
            return self::makeResult(self::STATUS_NOT_CONFIGURED, 'Maps JS API key is not configured.');
        }

        $url = 'https://maps.googleapis.com/maps/api/js?key=' . urlencode($apiKey);
        [$httpCode, $response] = self::curlGet($url);

        if ($httpCode === 0) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not reach Google Maps JS API. Check internet connectivity.', 0);
        }

        if ($httpCode === 200 && stripos((string)$response, 'InvalidKeyMapError') === false && stripos((string)$response, 'ApiNotActivatedMapError') === false) {
            return self::makeResult(self::STATUS_WORKING, 'Maps Javascript API script responded cleanly (HTTP 200).', $httpCode);
        }

        return self::makeResult(self::STATUS_INVALID_CREDENTIAL, 'Maps JS API key check returned HTTP ' . $httpCode . '.', $httpCode);
    }

    /**
     * Test OAuth Credentials (client_id + client_secret validity).
     * If a connected business token is available, also verifies live token.
     */
    public static function testOAuthCredentials($googleConfig, $db) {
        $clientId     = $googleConfig['oauth_client_id']     ?? '';
        $clientSecret = $googleConfig['oauth_client_secret'] ?? '';

        if (empty($clientId) || in_array($clientId, ['YOUR_GOOGLE_CLIENT_ID', ''])) {
            return self::makeResult(self::STATUS_NOT_CONFIGURED, 'OAuth Client ID is not configured.');
        }
        if (empty($clientSecret) || in_array($clientSecret, ['YOUR_GOOGLE_CLIENT_SECRET', 'GOCSPX-'])) {
            return self::makeResult(self::STATUS_NOT_CONFIGURED, 'OAuth Client Secret is not configured.');
        }
        if (strpos($clientId, '.apps.googleusercontent.com') === false) {
            return self::makeResult(self::STATUS_INVALID_CREDENTIAL, 'OAuth Client ID format is invalid. It must end with .apps.googleusercontent.com');
        }

        // Try to verify a live token from any connected business
        $tokenData = self::getAvailableToken($db);

        if (!$tokenData) {
            return self::makeResult(
                self::STATUS_CONNECTED,
                'OAuth credentials are configured (Client ID format is valid). No connected Google Business account was found to verify a live token. Connect a business Google account first, then re-test.',
                200,
                ['note' => 'credentials_set_no_live_token']
            );
        }

        // Verify the token
        $tokenResult = self::verifyAccessToken($tokenData['google_access_token'] ?? '');
        if ($tokenResult['valid']) {
            return self::makeResult(self::STATUS_WORKING, 'OAuth credentials are configured and a valid access token was found for the connected business. Token expires in ' . $tokenResult['expires_in'] . 's.', 200);
        }

        // Try refresh
        $refreshed = self::doRefreshToken($clientId, $clientSecret, $tokenData['google_refresh_token'] ?? '');
        if ($refreshed) {
            return self::makeResult(self::STATUS_WORKING, 'OAuth credentials are valid. The access token was refreshed successfully.', 200);
        }

        return self::makeResult(self::STATUS_AUTH_FAILED, 'OAuth credentials are set but the access token is expired and could not be refreshed. Re-authenticate by reconnecting a Google Business account.', 401);
    }

    /**
     * Test My Business Account Management API.
     * Uses GET /v1/accounts — read-only.
     */
    public static function testAccountManagement($db, $config) {
        $token = self::getWorkingToken($db, $config);
        if ($token === null)  return self::makeResult(self::STATUS_NO_TOKEN, 'No connected Google Business account found. Connect a business Google account to test this API.');
        if ($token === false) return self::makeResult(self::STATUS_AUTH_FAILED, 'Access token is expired and could not be refreshed. Re-authenticate by reconnecting a Google Business account.');

        $url = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';
        [$httpCode, $response] = self::curlGet($url, $token);

        if ($httpCode === 0) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not reach My Business Account Management API (network error).');
        }

        $data = json_decode($response, true);

        if ($httpCode === 200) {
            $count = isset($data['accounts']) ? count($data['accounts']) : 0;
            return self::makeResult(self::STATUS_WORKING, "API is working. Found {$count} Google Business account(s) linked to the authenticated user.", $httpCode);
        }

        return self::parseOAuthError($httpCode, $data, 'My Business Account Management API');
    }

    /**
     * Test My Business Business Information API.
     * Uses GET /v1/{account}/locations?readMask=name — read-only.
     */
    public static function testBusinessInformation($db, $config) {
        $token = self::getWorkingToken($db, $config);
        if ($token === null)  return self::makeResult(self::STATUS_NO_TOKEN, 'No connected Google Business account found. Connect a business Google account to test this API.');
        if ($token === false) return self::makeResult(self::STATUS_AUTH_FAILED, 'Access token is expired and could not be refreshed.');

        // First test accounts/-/locations wildcard endpoint
        $wildcardUrl = 'https://mybusinessbusinessinformation.googleapis.com/v1/accounts/-/locations?readMask=name,title&pageSize=5';
        [$wCode, $wResp] = self::curlGet($wildcardUrl, $token);
        if ($wCode === 200) {
            $wData = json_decode($wResp, true);
            $count = isset($wData['locations']) ? count($wData['locations']) : 0;
            return self::makeResult(self::STATUS_WORKING, "Business Information API is working. Found {$count} location(s) via accounts/-/locations.", $wCode);
        }

        // Fallback: fetch accounts then query specific account locations
        [$acctCode, $acctResp] = self::curlGet('https://mybusinessaccountmanagement.googleapis.com/v1/accounts', $token);
        if ($acctCode !== 200) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not retrieve accounts or locations from Business Information API. Verify Account Management API works first.');
        }

        $acctData = json_decode($acctResp, true);
        if (empty($acctData['accounts'])) {
            return self::makeResult(self::STATUS_WORKING, 'Business Information API is accessible. No Google Business accounts or locations were found under this user.', $acctCode, ['note' => 'no_accounts']);
        }

        $accountName = $acctData['accounts'][0]['name']; // e.g. "accounts/123456"
        $locUrl = 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $accountName
                . '/locations?readMask=name,title&pageSize=5';

        [$locCode, $locResp] = self::curlGet($locUrl, $token);
        $locData = json_decode($locResp, true);

        if ($locCode === 200) {
            $count = isset($locData['locations']) ? count($locData['locations']) : 0;
            return self::makeResult(self::STATUS_WORKING, "Business Information API is working. Found {$count} location(s) under account '{$accountName}'.", $locCode);
        }

        return self::parseOAuthError($locCode, $locData, 'My Business Business Information API');
    }

    /**
     * Test Business Profile Performance API.
     * Uses fetchMultiDailyMetricTimeSeries — read-only.
     */
    public static function testPerformanceAPI($db, $config) {
        $token = self::getWorkingToken($db, $config);
        if ($token === null)  return self::makeResult(self::STATUS_NO_TOKEN, 'No connected Google Business account found. Connect a business Google account to test this API.');
        if ($token === false) return self::makeResult(self::STATUS_AUTH_FAILED, 'Access token is expired and could not be refreshed.');

        // Get a location name
        $locationName = self::discoverLocationName($token, $db);
        if (empty($locationName)) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, 'Could not find a Google Business location to test the Performance API. Ensure a business location is connected and visible in the Business Information API.');
        }

        // 7-day read-only range
        $endParts   = explode('-', date('Y-m-d'));
        $startParts = explode('-', date('Y-m-d', strtotime('-7 days')));

        $url = 'https://businessprofileperformance.googleapis.com/v1/' . $locationName
             . ':fetchMultiDailyMetricTimeSeries'
             . '?dailyMetrics=WEBSITE_CLICKS'
             . '&dailyRange.startDate.year='  . $startParts[0]
             . '&dailyRange.startDate.month=' . (int)$startParts[1]
             . '&dailyRange.startDate.day='   . (int)$startParts[2]
             . '&dailyRange.endDate.year='    . $endParts[0]
             . '&dailyRange.endDate.month='   . (int)$endParts[1]
             . '&dailyRange.endDate.day='     . (int)$endParts[2];

        [$httpCode, $response] = self::curlGet($url, $token);
        $data = json_decode($response, true);

        if ($httpCode === 200) {
            return self::makeResult(self::STATUS_WORKING, "Performance API is working. Successfully retrieved 7-day performance data for location '{$locationName}'.", $httpCode);
        }

        return self::parseOAuthError($httpCode, $data, 'Business Profile Performance API');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // TOKEN HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get a ready-to-use access token from any connected business.
     * Returns: string (valid token) | false (expired, refresh failed) | null (no token at all)
     */
    private static function getWorkingToken($db, $config) {
        $tokenData = self::getAvailableToken($db);
        if (!$tokenData) return null;

        $token   = $tokenData['google_access_token']  ?? '';
        $expires = (int)($tokenData['google_token_expires'] ?? 0);
        $refresh = $tokenData['google_refresh_token']  ?? '';
        $bizId   = $tokenData['id'] ?? null;

        // Token still valid (expires > 60s from now)
        if (!empty($token) && $expires > time() + 60) {
            return $token;
        }

        // Attempt refresh
        if (!empty($refresh)) {
            $clientId     = $config['google']['oauth_client_id']     ?? '';
            $clientSecret = $config['google']['oauth_client_secret'] ?? '';
            $newTokens    = self::doRefreshToken($clientId, $clientSecret, $refresh);

            if ($newTokens && !empty($newTokens['access_token'])) {
                $newExpires = time() + (int)($newTokens['expires_in'] ?? 3600);
                // Persist refreshed token
                try {
                    $pdo = $db->getPdo();
                    if ($pdo && $bizId) {
                        $pdo->prepare("UPDATE businesses SET google_access_token = ?, google_token_expires = ? WHERE id = ?")
                            ->execute([$newTokens['access_token'], $newExpires, $bizId]);
                    }
                } catch (Exception $e) { /* non-fatal */ }
                return $newTokens['access_token'];
            }
        }

        // Return possibly-expired token as last resort (some APIs still accept it briefly)
        return !empty($token) ? false : null;
    }

    /**
     * Query DB for the first connected business with an access token.
     */
    private static function getAvailableToken($db) {
        if (!$db) return null;
        try {
            $pdo = $db->getPdo();
            if (!$pdo) return null;
            $stmt = $pdo->query(
                "SELECT id, google_access_token, google_refresh_token, google_token_expires, google_location_name
                 FROM businesses
                 WHERE google_connected = 1 AND google_access_token IS NOT NULL
                 ORDER BY id ASC LIMIT 1"
            );
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Verify an access token via Google tokeninfo endpoint.
     */
    private static function verifyAccessToken($token) {
        if (empty($token)) return ['valid' => false];
        [$code, $resp] = self::curlGet('https://www.googleapis.com/oauth2/v1/tokeninfo?access_token=' . urlencode($token));
        if ($code === 200) {
            $data = json_decode($resp, true);
            $exp  = (int)($data['expires_in'] ?? 0);
            return ['valid' => $exp > 0, 'expires_in' => $exp];
        }
        return ['valid' => false];
    }

    /**
     * Refresh access token using client credentials.
     */
    private static function doRefreshToken($clientId, $clientSecret, $refreshToken) {
        if (empty($clientId) || empty($clientSecret) || empty($refreshToken)) return null;
        [$code, $resp] = self::curlPost(
            'https://oauth2.googleapis.com/token',
            http_build_query([
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'refresh_token' => $refreshToken,
                'grant_type'    => 'refresh_token',
            ]),
            ['Content-Type: application/x-www-form-urlencoded']
        );
        if ($code === 200) return json_decode($resp, true);
        return null;
    }

    /**
     * Discover a location resource name from the connected business.
     */
    private static function discoverLocationName($token, $db) {
        // Try from DB first
        if ($db) {
            try {
                $pdo = $db->getPdo();
                if ($pdo) {
                    $row = $pdo->query("SELECT google_location_name FROM businesses WHERE google_connected = 1 AND google_location_name IS NOT NULL AND google_location_name != '' LIMIT 1")->fetch();
                    if ($row && !empty($row['google_location_name'])) {
                        return $row['google_location_name'];
                    }
                }
            } catch (Exception $e) { /* fall through */ }
        }

        // Discover via API
        [$acctCode, $acctResp] = self::curlGet('https://mybusinessaccountmanagement.googleapis.com/v1/accounts', $token);
        if ($acctCode !== 200) return '';
        $acctData = json_decode($acctResp, true);
        if (empty($acctData['accounts'])) return '';

        $accountName = $acctData['accounts'][0]['name'];
        [$locCode, $locResp] = self::curlGet(
            'https://mybusinessbusinessinformation.googleapis.com/v1/' . $accountName . '/locations?readMask=name&pageSize=1',
            $token
        );
        if ($locCode !== 200) return '';
        $locData = json_decode($locResp, true);
        return $locData['locations'][0]['name'] ?? '';
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ERROR PARSING
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Parse a Google OAuth API error response into a structured result.
     */
    private static function parseOAuthError($httpCode, $data, $apiName) {
        $errStatus = $data['error']['status']  ?? '';
        $errMsg    = $data['error']['message'] ?? "HTTP $httpCode";

        if ($httpCode === 0) {
            return self::makeResult(self::STATUS_REQUEST_FAILED, "$apiName: Could not reach the API (network error).", $httpCode);
        }

        if ($httpCode === 401 || $errStatus === 'UNAUTHENTICATED') {
            return self::makeResult(self::STATUS_AUTH_FAILED, "$apiName: Authentication failed. The access token is invalid or expired. $errMsg", $httpCode);
        }

        if ($httpCode === 403) {
            if ($errStatus === 'RESOURCE_EXHAUSTED' || stripos($errMsg, 'quota') !== false) {
                return self::makeResult(self::STATUS_QUOTA_EXCEEDED, "$apiName: Quota exceeded or rate limited. $errMsg", $httpCode);
            }
            if ($errStatus === 'SERVICE_DISABLED' || stripos($errMsg, 'not been used') !== false || stripos($errMsg, 'is disabled') !== false) {
                return self::makeResult(self::STATUS_API_NOT_ENABLED, "$apiName is not enabled in your Google Cloud project. Visit console.cloud.google.com → APIs & Services and enable it. Details: $errMsg", $httpCode);
            }
            // GBP-specific access errors
            if (stripos($errMsg, 'does not have access') !== false || stripos($errMsg, 'caller does not have permission') !== false || stripos($errMsg, 'business.manage') !== false) {
                return self::makeResult(self::STATUS_ACCESS_NOT_GRANTED, "$apiName: The authenticated account does not have Google Business Profile API access granted. $errMsg", $httpCode);
            }
            return self::makeResult(self::STATUS_PERMISSION_DENIED, "$apiName: Permission denied (HTTP 403). This may mean the API requires additional setup or your Google account lacks access. Error: $errMsg", $httpCode);
        }

        if ($httpCode === 429 || $errStatus === 'RESOURCE_EXHAUSTED') {
            return self::makeResult(self::STATUS_QUOTA_EXCEEDED, "$apiName: Rate limit or quota exceeded. $errMsg", $httpCode);
        }

        return self::makeResult(self::STATUS_REQUEST_FAILED, "$apiName: Request failed (HTTP $httpCode). $errMsg", $httpCode);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HTTP HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * GET request via cURL. Returns [$httpCode, $responseBody].
     */
    private static function curlGet($url, $bearerToken = null) {
        $headers = [];
        if ($bearerToken) {
            $headers[] = 'Authorization: Bearer ' . $bearerToken;
        }
        return self::curlRequest('GET', $url, null, $headers);
    }

    /**
     * POST request via cURL.
     */
    private static function curlPost($url, $body, $headers = []) {
        return self::curlRequest('POST', $url, $body, $headers);
    }

    private static function curlRequest($method, $url, $body, $headers) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            $response = json_encode(['error' => ['message' => "cURL error: $curlErr"]]);
            $httpCode = 0;
        }
        return [$httpCode, $response];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RESULT HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private static function makeResult($status, $message, $httpCode = 0, $extra = []) {
        return array_merge([
            'status'    => $status,
            'message'   => $message,
            'http_code' => $httpCode,
        ], $extra);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PERSISTENCE
    // ─────────────────────────────────────────────────────────────────────────

    public static function saveResult($apiId, $result, $db) {
        if (!$db) return;
        try {
            $payload = json_encode(array_merge($result, ['tested_at' => date('Y-m-d H:i:s')]));
            $db->saveAppSetting('api_test_' . $apiId, $payload);
        } catch (Exception $e) { /* non-fatal */ }
    }

    public static function loadResult($apiId, $db) {
        if (!$db) return null;
        try {
            $raw = $db->getAppSetting('api_test_' . $apiId, '');
            if (empty($raw)) return null;
            $data = json_decode($raw, true);
            return is_array($data) ? $data : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function loadAllResults($db) {
        $results = [];
        foreach (self::$apiIds as $id) {
            $results[$id] = self::loadResult($id, $db);
        }
        return $results;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // UI HELPERS (PHP-side status rendering)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get display info for a status value.
     * Returns ['label' => string, 'css_class' => string, 'is_ok' => bool]
     */
    public static function statusInfo($status) {
        $map = [
            self::STATUS_WORKING            => ['label' => '✅ Working',             'css_class' => 'apist-working',            'is_ok' => true],
            self::STATUS_CONNECTED          => ['label' => '🔗 Connected',           'css_class' => 'apist-connected',          'is_ok' => true],
            self::STATUS_NOT_CONFIGURED     => ['label' => '○ Not Configured',       'css_class' => 'apist-not-configured',     'is_ok' => false],
            self::STATUS_UNTESTED           => ['label' => '○ Not Tested',           'css_class' => 'apist-untested',           'is_ok' => false],
            self::STATUS_AUTH_FAILED        => ['label' => '❌ Auth Failed',          'css_class' => 'apist-auth-failed',        'is_ok' => false],
            self::STATUS_PERMISSION_DENIED  => ['label' => '🚫 Permission Denied',   'css_class' => 'apist-permission-denied',  'is_ok' => false],
            self::STATUS_API_NOT_ENABLED    => ['label' => '⚠️ API Not Enabled',     'css_class' => 'apist-api-not-enabled',    'is_ok' => false],
            self::STATUS_ACCESS_NOT_GRANTED => ['label' => '🔒 Access Not Granted',  'css_class' => 'apist-access-not-granted', 'is_ok' => false],
            self::STATUS_QUOTA_EXCEEDED     => ['label' => '⏱️ Quota Exceeded',      'css_class' => 'apist-quota-exceeded',     'is_ok' => false],
            self::STATUS_INVALID_CREDENTIAL => ['label' => '❌ Invalid Credential',  'css_class' => 'apist-invalid-credential', 'is_ok' => false],
            self::STATUS_REQUEST_FAILED     => ['label' => '❌ Request Failed',      'css_class' => 'apist-request-failed',     'is_ok' => false],
            self::STATUS_NO_TOKEN           => ['label' => '○ No OAuth Token',       'css_class' => 'apist-no-token',           'is_ok' => false],
        ];
        return $map[$status] ?? ['label' => ucwords(str_replace('_', ' ', $status)), 'css_class' => 'apist-unknown', 'is_ok' => false];
    }
}
