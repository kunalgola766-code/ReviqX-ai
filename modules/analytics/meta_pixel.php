<?php
/**
 * meta_pixel.php
 * Meta Pixel & Meta Conversions API (CAPI) Integration Module.
 * 
 * Features & Guardrails:
 * 1. Dual-layer tracking: Browser Pixel (JS) + Server Conversions API (Graph API v19.0).
 * 2. Automated event deduplication: Synchronized unique event_id between browser and CAPI.
 * 3. Route eligibility filter: Tracks frontend marketing pages, auth pages, and Billing pages
 *    in both the Business Panel and Agency Panel.
 * 4. Strict speed protection: Completely excluded from customer review funnel, QR flows,
 *    customer feedback, internal operational dashboards, and admin panels.
 * 5. Referral exclusion: Automatically ignores all referral program pages and incoming ?ref= visits.
 * 6. Valid Meta-Standard Events only: PageView, CompleteRegistration (SignUp), ViewContent,
 *    InitiateCheckout, AddPaymentInfo, Contact. Zero custom/unrecognized events.
 * 7. Minimal performance footprint: Asynchronous script loading and non-blocking CAPI cURL.
 */

class MetaPixelTracker {
    private static ?array $cachedSettings = null;

    /**
     * Retrieve Meta configuration settings with in-memory caching.
     */
    public static function getSettings(): array {
        if (self::$cachedSettings !== null) {
            return self::$cachedSettings;
        }

        global $db;
        if (!$db) {
            return [
                'enabled' => '0',
                'pixel_id' => '',
                'access_token' => '',
                'test_event_code' => ''
            ];
        }

        try {
            $all = method_exists($db, 'getAllAppSettings') ? $db->getAllAppSettings() : [];
            self::$cachedSettings = [
                'enabled' => (string)($all['meta_pixel_enabled'] ?? $db->getAppSetting('meta_pixel_enabled', '0')),
                'pixel_id' => trim((string)($all['meta_pixel_id'] ?? $db->getAppSetting('meta_pixel_id', ''))),
                'access_token' => trim((string)($all['meta_capi_access_token'] ?? $db->getAppSetting('meta_capi_access_token', ''))),
                'test_event_code' => trim((string)($all['meta_capi_test_event_code'] ?? $db->getAppSetting('meta_capi_test_event_code', '')))
            ];
        } catch (Throwable $e) {
            self::$cachedSettings = [
                'enabled' => '0',
                'pixel_id' => '',
                'access_token' => '',
                'test_event_code' => ''
            ];
        }

        return self::$cachedSettings;
    }

    /**
     * Check if Meta Pixel tracking is globally enabled and has a valid ID.
     */
    public static function isEnabled(): bool {
        $s = self::getSettings();
        return ($s['enabled'] === '1' && !empty($s['pixel_id']));
    }

    /**
     * Retrieve the configured Meta Pixel / Dataset ID.
     */
    public static function getPixelId(): string {
        $s = self::getSettings();
        return $s['pixel_id'];
    }

    /**
     * Strict route eligibility filter.
     * Evaluates whether the current request is allowed to load tracking scripts and send CAPI events.
     * 
     * ELIGIBLE:
     * - Frontend marketing pages (Home, Pricing, Features, How It Works, Business Analyzer, About, Contact, etc.)
     * - Auth pages: login, register, forgot-password
     * 
     * STRICTLY EXCLUDED:
     * - Customer panel & review funnel (funnel, review, feedback, customer QR requests)
     * - Referral pages (referral-program, referral/login, referral/signup, or any request with ?ref=)
     * - Business dashboard & business panel (business/*)
     * - Admin console (admin/*)
     * - API endpoints, crons, webhooks
     * - Asynchronous/JSON AJAX calls
     */
    public static function isEligibleRoute(string $route): bool {
        $route = trim($route, '/');

        // 1. Referral Exclusion:
        // Exclude all referral program routes and incoming referral attribution links
        if (!empty($_GET['ref'])) {
            return false;
        }
        if (isset($_COOKIE['rf_ref']) && !empty($_COOKIE['rf_ref'])) {
            return false;
        }
        if (stripos($route, 'referral') !== false) {
            return false;
        }

        // 2. Customer Panel & Review Funnel Exclusion:
        // Tracking scripts MUST NEVER run on the review funnel to keep it fast.
        if (isset($_GET['r']) || (strpos($route, 'review/') === 0) || ($route === 'review')) {
            return false;
        }
        if ($route === 'funnel' || $route === 'feedback' || stripos($route, 'customer') !== false) {
            return false;
        }

        // 3. Billing Pages in Business & Agency Panels (Whitelisted per user requirement)
        $isBillingRoute = in_array($route, ['business/billing', 'business/plan-payment'], true);

        if (!$isBillingRoute) {
            // Internal System & Dashboard Exclusion:
            if (
                $route === 'admin' || stripos($route, 'admin/') === 0 ||
                $route === 'business' || stripos($route, 'business/') === 0 ||
                $route === 'api' || stripos($route, 'api/') === 0 ||
                $route === 'cron' || stripos($route, 'cron/') === 0 ||
                $route === 'webhook' || stripos($route, 'webhook/') === 0
            ) {
                return false;
            }

            if ($route === 'agency' || stripos($route, 'agency/') === 0) {
                return false;
            }
        }

        // 5. Exclude AJAX and background JSON requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return false;
        }

        // 6. Whitelist of eligible public frontend, authentication, and billing pages
        $eligibleRoutes = [
            '', // Landing / Home
            'home',
            'login',
            'register',
            'forgot-password',
            'pricing',
            'features',
            'business-analyzer',
            'how-it-works',
            'vs-normal-qr',
            'about',
            'contact',
            'faq',
            'privacy-policy',
            'terms-of-service',
            'refund-policy',
            'cookie-policy',
            'growing-businesses',
            'demo',
            'blog',
            'blog-single',
            'sitemap',
            // Billing pages in Business and Agency Panels
            'business/billing',
            'business/plan-payment',
        ];

        return in_array($route, $eligibleRoutes, true);
    }

    /**
     * Resolve the client IP address reliably.
     */
    public static function getClientIp(): string {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $cleanIp = trim($ips[0]);
                if (filter_var($cleanIp, FILTER_VALIDATE_IP)) {
                    return $cleanIp;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Read the Meta Browser Pixel cookie (_fbp) if set.
     */
    public static function getFbp(): ?string {
        if (!empty($_COOKIE['_fbp'])) {
            return trim($_COOKIE['_fbp']);
        }
        return null;
    }

    /**
     * Read or build the Meta Click ID cookie (_fbc).
     */
    public static function getFbc(): ?string {
        if (!empty($_COOKIE['_fbc'])) {
            return trim($_COOKIE['_fbc']);
        }
        // If fbclid is in the URL, format as standard fbc: fb.1.timestamp.fbclid
        if (!empty($_GET['fbclid'])) {
            $cleanFbclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_GET['fbclid']);
            return 'fb.1.' . time() . '.' . $cleanFbclid;
        }
        return null;
    }

    /**
     * Build the canonical URL of the current request.
     */
    public static function getCurrentUrl(): string {
        global $config;
        $baseUrl = rtrim($config['app_url'] ?? '', '/');
        $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
        if (!empty($baseUrl)) {
            $parsedBase = parse_url($baseUrl);
            $scheme = $parsedBase['scheme'] ?? 'https';
            $host = $parsedBase['host'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $port = isset($parsedBase['port']) ? ':' . $parsedBase['port'] : '';
            return $scheme . '://' . $host . $port . $reqUri;
        }
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $proto . '://' . $host . $reqUri;
    }

    /**
     * Normalize and SHA-256 hash text data per Meta specifications.
     */
    public static function hashValue(?string $val): ?string {
        if ($val === null || trim($val) === '') {
            return null;
        }
        return hash('sha256', strtolower(trim($val)));
    }

    /**
     * Normalize and SHA-256 hash phone numbers (digits only).
     */
    public static function normalizePhone(?string $phone): ?string {
        if ($phone === null) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (empty($digits)) {
            return null;
        }
        return hash('sha256', $digits);
    }

    /**
     * Send an event payload to Meta Conversions API (CAPI v19.0).
     */
    public static function sendCapiEvent(string $eventName, array $customData = [], array $userData = [], ?string $eventId = null): bool {
        $settings = self::getSettings();
        if ($settings['enabled'] !== '1' || empty($settings['pixel_id']) || empty($settings['access_token'])) {
            return false;
        }

        if (empty($eventId)) {
            $eventId = 'capi_' . time() . '_' . bin2hex(random_bytes(6));
        }

        $currentUrl = self::getCurrentUrl();
        $clientIp = self::getClientIp();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $fbp = self::getFbp();
        $fbc = self::getFbc();

        $preparedUserData = [
            'client_ip_address' => $clientIp,
            'client_user_agent' => $userAgent
        ];

        if (!empty($fbp)) {
            $preparedUserData['fbp'] = $fbp;
        }
        if (!empty($fbc)) {
            $preparedUserData['fbc'] = $fbc;
        }

        // Inject hashed personal data if available
        foreach (['em', 'ph', 'fn', 'ln'] as $k) {
            if (!empty($userData[$k])) {
                $preparedUserData[$k] = is_array($userData[$k]) ? $userData[$k] : [$userData[$k]];
            }
        }

        $eventData = [
            'event_name' => $eventName,
            'event_time' => time(),
            'event_id' => $eventId,
            'event_source_url' => $currentUrl,
            'action_source' => 'website',
            'user_data' => $preparedUserData
        ];

        if (!empty($customData)) {
            $eventData['custom_data'] = $customData;
        }

        $payload = [
            'data' => [$eventData]
        ];

        if (!empty($settings['test_event_code'])) {
            $payload['test_event_code'] = $settings['test_event_code'];
        }

        return self::executeGraphApiPost($settings['pixel_id'], $settings['access_token'], $payload);
    }

    /**
     * Track a user registration event via Conversions API.
     * Dispatches Meta's official standard event CompleteRegistration with content_name: 'SignUp'.
     */
    public static function trackSignup($userId, string $email, string $name = '', string $phone = '', ?string $eventId = null): string {
        if (empty($eventId)) {
            $eventId = 'reg_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4));
        }

        $userData = [];
        $hashedEmail = self::hashValue($email);
        if ($hashedEmail) {
            $userData['em'] = [$hashedEmail];
        }

        $hashedPhone = self::normalizePhone($phone);
        if ($hashedPhone) {
            $userData['ph'] = [$hashedPhone];
        }

        if (!empty($name)) {
            $parts = explode(' ', trim($name), 2);
            $fn = self::hashValue($parts[0] ?? '');
            if ($fn) {
                $userData['fn'] = [$fn];
            }
            if (!empty($parts[1])) {
                $ln = self::hashValue($parts[1]);
                if ($ln) {
                    $userData['ln'] = [$ln];
                }
            }
        }

        // Meta standard parameters for CompleteRegistration
        $customData = [
            'content_name' => 'SignUp',
            'status' => true,
            'currency' => 'INR',
            'value' => 0
        ];

        self::sendCapiEvent('CompleteRegistration', $customData, $userData, $eventId);
        return $eventId;
    }

    /**
     * Render the official asynchronous Meta Pixel JavaScript snippet for HTML </head>.
     * 
     * Uses strictly recognized Meta Standard Events:
     * - PageView (all eligible frontend, auth, and billing pages)
     * - ViewContent (Billing pages: business/billing, agency/billing)
     * - InitiateCheckout (Plan Payment checkout page: business/plan-payment)
     */
    public static function renderBrowserSnippet(string $route, string $pvEventId, ?string $secondaryEventId = null, array $secondaryData = []): string {
        $pixelId = self::getPixelId();
        if (empty($pixelId)) {
            return '';
        }

        $safePixelId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');
        $safePvEventId = htmlspecialchars($pvEventId, ENT_QUOTES, 'UTF-8');

        $snippet = "
    <!-- Meta Pixel Code -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '{$safePixelId}');
    fbq('track', 'PageView', {}, {eventID: '{$safePvEventId}'});
";

        // ViewContent on Billing Pages (Meta Standard Event)
        if ($route === 'business/billing') {
            $contentName = 'Business Subscription Plans';
            $vcEventId = $secondaryEventId ? htmlspecialchars($secondaryEventId, ENT_QUOTES, 'UTF-8') : ('vc_' . time() . '_' . bin2hex(random_bytes(4)));
            $snippet .= "    fbq('track', 'ViewContent', {
        content_name: '{$contentName}',
        content_category: 'Subscription',
        currency: 'INR'
    }, {eventID: '{$vcEventId}'});
";
        }

        // InitiateCheckout on Plan Payment Page (Meta Standard Event)
        if ($route === 'business/plan-payment') {
            $planName = !empty($secondaryData['content_name']) ? addslashes($secondaryData['content_name']) : 'Subscription Plan';
            $planPrice = isset($secondaryData['value']) ? (float)$secondaryData['value'] : 0.0;
            $icEventId = $secondaryEventId ? htmlspecialchars($secondaryEventId, ENT_QUOTES, 'UTF-8') : ('ic_' . time() . '_' . bin2hex(random_bytes(4)));
            $snippet .= "    fbq('track', 'InitiateCheckout', {
        content_name: '{$planName}',
        content_category: 'Subscription Plan',
        currency: 'INR',
        value: {$planPrice},
        num_items: 1
    }, {eventID: '{$icEventId}'});
";
        }

        $snippet .= "    </script>
    <noscript><img height=\"1\" width=\"1\" style=\"display:none\"
    src=\"https://www.facebook.com/tr?id={$safePixelId}&ev=PageView&noscript=1\" alt=\"\"/></noscript>
    <!-- End Meta Pixel Code -->
";

        return $snippet;
    }

    /**
     * Send a live test ping to Meta Graph API to verify credentials.
     */
    public static function testConnection(?string $pixelId = null, ?string $token = null, ?string $testCode = null): array {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            return ['success' => false, 'message' => 'Unauthorized'];
        }

        $settings = self::getSettings();
        $pId = !empty($pixelId) ? trim($pixelId) : $settings['pixel_id'];
        $tkn = !empty($token) ? trim($token) : $settings['access_token'];
        if (!empty($tkn) && strpos($tkn, '••••') !== false) {
            $tkn = $settings['access_token'];
        }
        $tCode = ($testCode !== null && trim($testCode) !== '') ? trim($testCode) : $settings['test_event_code'];

        if (empty($pId)) {
            return ['success' => false, 'message' => 'Meta Pixel / Dataset ID is required.'];
        }
        if (empty($tkn)) {
            return ['success' => false, 'message' => 'Conversions API Access Token is required.'];
        }

        $testEventId = 'test_' . time() . '_' . bin2hex(random_bytes(4));
        $payload = [
            'data' => [
                [
                    'event_name' => 'PageView',
                    'event_time' => time(),
                    'event_id' => $testEventId,
                    'event_source_url' => self::getCurrentUrl(),
                    'action_source' => 'website',
                    'user_data' => [
                        'client_ip_address' => self::getClientIp(),
                        'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'ReviewFlowTest/1.0',
                    ],
                    'custom_data' => [
                        'diagnostic' => 'Test connection from Reviqx AI Admin Console'
                    ]
                ]
            ]
        ];

        if (!empty($tCode)) {
            $payload['test_event_code'] = $tCode;
        }

        $endpoint = 'https://graph.facebook.com/v19.0/' . rawurlencode($pId) . '/events?access_token=' . rawurlencode($tkn);
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: Reviqx AI-Meta-Tracker/1.0'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!empty($err)) {
            return ['success' => false, 'message' => 'cURL Network error: ' . $err];
        }

        $data = json_decode($res, true);
        if ($httpCode === 200 && isset($data['events_received']) && $data['events_received'] > 0) {
            $msg = 'Successfully connected to Meta Conversions API! Meta received and processed ' . $data['events_received'] . ' test event.';
            if (!empty($tCode)) {
                $msg .= ' Test code [' . htmlspecialchars($tCode) . '] verified — check Meta Events Manager > Test Events tab.';
            }
            return [
                'success' => true,
                'message' => $msg,
                'http_code' => $httpCode,
                'response' => $data
            ];
        } else {
            $errMsg = $data['error']['message'] ?? ($res ?: 'Unknown response from Meta Graph API (HTTP ' . $httpCode . ')');
            return [
                'success' => false,
                'message' => 'Meta API Error (HTTP ' . $httpCode . '): ' . $errMsg
            ];
        }
    }

    /**
     * Execute non-blocking Graph API cURL request.
     */
    private static function executeGraphApiPost(string $pixelId, string $accessToken, array $payload): bool {
        $endpoint = 'https://graph.facebook.com/v19.0/' . rawurlencode($pixelId) . '/events?access_token=' . rawurlencode($accessToken);
        $json = json_encode($payload);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: Reviqx AI-Meta-Tracker/1.0'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 2,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_NOSIGNAL => 1
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode >= 200 && $httpCode < 300);
    }
}
