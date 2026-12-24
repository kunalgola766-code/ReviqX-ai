<?php
/**
 * index.php
 * Front Controller and Router for AI Google Review Funnel System.
 */

// Dynamic environment resolution
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

$rawHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
$rawHostNoPort = preg_replace('/:[0-9]+$/', '', $rawHost);
$isLocalHost = ($rawHostNoPort === '' || in_array($rawHostNoPort, ['localhost', '127.0.0.1', '::1', '[::1]'], true));

// Resolve trusted hosts early from config.local.php (if present) for safe HTTPS redirect & CORS
$earlyTrustedHosts = [];
$earlyLocalCfgFile = __DIR__ . '/config.local.php';
if (is_file($earlyLocalCfgFile)) {
    $earlyLocalCfg = @include $earlyLocalCfgFile;
    if (is_array($earlyLocalCfg) && !empty($earlyLocalCfg['app_url'])) {
        $parsedAppHost = strtolower((string)parse_url($earlyLocalCfg['app_url'], PHP_URL_HOST));
        if ($parsedAppHost !== '') {
            $earlyTrustedHosts[] = $parsedAppHost;
            if (strpos($parsedAppHost, 'www.') === 0) {
                $earlyTrustedHosts[] = substr($parsedAppHost, 4);
            } else {
                $earlyTrustedHosts[] = 'www.' . $parsedAppHost;
            }
        }
    }
}

// Enforce HTTPS in production using validated host (prevents Host Header Injection)
if (!$isLocalHost && !$isHttps && php_sapi_name() !== 'cli') {
    $safeRedirectHost = (!empty($earlyTrustedHosts) && in_array($rawHostNoPort, $earlyTrustedHosts, true))
        ? $rawHost
        : ($earlyTrustedHosts[0] ?? 'localhost');
    $safeUri = str_replace(["\r", "\n"], '', (string)($_SERVER['REQUEST_URI'] ?? '/'));
    $redirectUrl = 'https://' . $safeRedirectHost . $safeUri;
    header('Location: ' . $redirectUrl, true, 301);
    exit;
}

// Debug Mode Off in Production by default (overridden below only if $config['app_debug'] === true)
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

// Security Headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), microphone=(), camera=()');
header('X-Permitted-Cross-Domain-Policies: none');
header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}
header("Content-Security-Policy: default-src 'self' https: data: blob: 'unsafe-inline' 'unsafe-eval'; frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self' https:;");

// Lock Down CORS dynamically to configured app domain (and localhost in local dev)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header('Vary: Origin');
    $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
    $isAllowedOrigin = ($originHost !== '' && (
        in_array($originHost, $earlyTrustedHosts, true)
        || ($rawHostNoPort !== '' && $originHost === $rawHostNoPort)
        || ($isLocalHost && in_array($originHost, ['localhost', '127.0.0.1'], true))
    ));

    if ($isAllowedOrigin) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');
        header('Access-Control-Max-Age: 86400');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code($isAllowedOrigin ? 204 : 403);
        exit;
    }
}

// Block known malicious vulnerability scanner requests (wp-login, .env, eval-stdin, path traversal)
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
if (preg_match('/(\.env|wp-login|\.git|eval-stdin|phpunit|xmlrpc\.php|\.\.\/|\.\.\\\\)/i', $requestUri)) {
    http_response_code(403);
    exit('Access Forbidden');
}

// Enable runtime error logging to debug.log
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/debug.log');
error_reporting(E_ALL);
ob_start();

// Load unified security helper early
require_once __DIR__ . '/modules/security/security_helper.php';

// Register custom exception handler
set_exception_handler(function ($exception) {
    $logMessage = sprintf(
        "[%s] Uncaught Exception: %s in %s on line %d\nStack trace:\n%s\n\n",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    @file_put_contents(__DIR__ . '/debug.log', $logMessage, FILE_APPEND);
    @file_put_contents(__DIR__ . '/error.log', $logMessage, FILE_APPEND);
    
    // Output error page
    http_response_code(500);
    include __DIR__ . '/pages/error.php';
    exit;
});

// Register custom error handler
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    $typeStr = 'Error';
    switch ($errno) {
        case E_USER_ERROR: $typeStr = 'User Error'; break;
        case E_USER_WARNING: $typeStr = 'User Warning'; break;
        case E_USER_NOTICE: $typeStr = 'User Notice'; break;
        case E_WARNING: $typeStr = 'Warning'; break;
        case E_NOTICE: $typeStr = 'Notice'; break;
        case E_DEPRECATED: $typeStr = 'Deprecated'; break;
    }
    $logMessage = sprintf(
        "[%s] PHP %s: %s in %s on line %d\n",
        date('Y-m-d H:i:s'),
        $typeStr,
        $errstr,
        $errfile,
        $errline
    );
    @file_put_contents(__DIR__ . '/debug.log', $logMessage, FILE_APPEND);
    return false; // Bubble to standard handler
});

// Start the user session with secure cookie parameters
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Global debug logging helper
function write_debug_log($category, $message, $details = null) {
    static $isLogging = false;
    if ($isLogging) {
        return;
    }
    $isLogging = true;
    
    // Format the details string if provided
    $detailsStr = '';
    if ($details !== null) {
        $detailsStr = is_string($details) ? $details : json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    
    $logLine = sprintf(
        "[%s] [%s] %s%s\n",
        date('d-M-Y H:i:s e'),
        strtoupper($category),
        $message,
        $detailsStr ? " | Details: " . $detailsStr : ""
    );
    
    // Write all diagnostic logs to debug.log with automatic 10MB rotation
    $logFile = __DIR__ . '/debug.log';
    if (file_exists($logFile) && @filesize($logFile) > 10 * 1024 * 1024) {
        @rename($logFile, __DIR__ . '/debug.log.1');
    }
    @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    
    // Identify actual system errors, uncaught exceptions, or critical failures
    $isError = false;
    $lowerCategory = strtolower(trim($category));
    $lowerMessage = strtolower($message);
    
    // Ignore notices, info logs, and known client/rate-limit notices
    $isNotice = (
        strpos($lowerCategory, 'notice') !== false ||
        strpos($lowerCategory, 'info') !== false ||
        strpos($lowerCategory, 'success') !== false ||
        in_array($lowerCategory, ['oauth', 'places', 'details', 'autocomplete', 'database', 'system']) ||
        (strpos($lowerMessage, 'google business') !== false && (strpos($lowerMessage, '429') !== false || strpos($lowerMessage, '403') !== false || strpos($lowerMessage, 'notice') !== false)) ||
        strpos($lowerMessage, 'active error cooldown') !== false ||
        strpos($lowerMessage, 'skipping') !== false
    );

    if (!$isNotice) {
        if (
            in_array($lowerCategory, ['error', 'user error', 'exception', 'critical', 'fatal error', 'ai_call_alert', 'ai api error', 'ai_analyzer_error', 'sync error', 'reply error', 'db error']) ||
            strpos($lowerCategory, 'error') !== false ||
            strpos($lowerCategory, 'exception') !== false
        ) {
            $isError = true;
        }
    }
    
    // Write errors to error.log
    if ($isError) {
        @file_put_contents(__DIR__ . '/error.log', $logLine, FILE_APPEND);
    }
    
    global $db;
    if ($db && method_exists($db, 'logDebug')) {
        try {
            $db->logDebug($category, $message, $details);
        } catch (Throwable $e) {
            // Avoid recursion
        }
    }
    $isLogging = false;
}

// Reusable developer console rendering helper
function renderPageDebugPanel($categories = []) {
    // Disabled on all user-facing pages as per security rules
    return;
}

// Load core configuration
$config = require_once __DIR__ . '/config.php';
if (!empty($config['app_debug'])) {
    ini_set('display_errors', '1');
}

$isDbConfigured = ($config['db_provider'] ?? '') === 'supabase' || (($config['db_provider'] ?? 'mysql') === 'mysql'
    ? (!empty($config['mysql']['host']) && !empty($config['mysql']['dbname']) && isset($config['mysql']['username']) && $config['mysql']['username'] !== '')
    : (!empty($config['firebase']['project_id']) && !empty($config['firebase']['api_key'])));
$isLicenseValid = !empty($config['license']['key']) && ($config['license']['status'] ?? '') === 'active';
$localDevelopment = PHP_SAPI === 'cli-server' && !empty($config['local_development'])
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && in_array($rawHostNoPort, ['localhost', '127.0.0.1'], true);

if (PHP_SAPI !== 'cli' && (!$isDbConfigured || (!$localDevelopment && !$isLicenseValid))) {
    http_response_code(503);
    include __DIR__ . '/pages/error.php';
    exit;
}

// Helper function to redirect
function redirect($path) {
    global $config;
    header("Location: " . $config['app_url'] . $path);
    exit;
}

// Initialize Database connection based on selected driver
require_once __DIR__ . '/modules/db/db_interface.php';
$db = null;

try {
    if ($config['db_provider'] === 'supabase') {
        require_once __DIR__ . '/modules/db/supabase_driver.php';
        $db = new SupabaseDriver();
    } elseif ($config['db_provider'] === 'mysql') {
        require_once __DIR__ . '/modules/db/mysql_driver.php';
        $db = new MySQLDriver($config['mysql']);
    } else {
        require_once __DIR__ . '/modules/db/firebase_driver.php';
        $db = new FirebaseDriver($config['firebase']);
    }
} catch (Exception $e) {
    // Log exception to file and load error page
    trigger_error("Database connection failure.", E_USER_WARNING);
    http_response_code(500);
    include __DIR__ . '/pages/error.php';
    exit;
}

// Global DB instance access
$GLOBALS['db'] = $db;

// Track incoming referral link (48-hour attribution window)
if (!empty($_GET['ref'])) {
    require_once __DIR__ . '/modules/referral/ReferralManager.php';
    ReferralManager::trackVisit($_GET['ref']);
}

// Resolve clean path or route query parameters early to optimize database requests
$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';

// Fallback to reading URL path if routing parameter is empty (e.g. index.php/admin/dashboard or /referral/login/)
if (empty($route)) {
    $requestUri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    
    // 1. Extract pure URL path component (before any query string)
    $rawPath = parse_url($requestUri, PHP_URL_PATH);
    $path = urldecode($rawPath ?? '');

    // 2. Determine base directory of scriptName (normalize Windows/Linux slashes)
    $basePath = !empty($scriptName) ? dirname($scriptName) : '';
    $basePath = str_replace('\\', '/', $basePath);
    // Strip trailing slash, but if it was just '/', rtrim makes it empty string ''
    $basePath = rtrim($basePath, '/');

    // 3. Strip basePath prefix if present at start of path
    if (!empty($basePath) && strpos($path, $basePath) === 0) {
        $path = substr($path, strlen($basePath));
    }

    // 4. Normalize route
    $route = trim($path, '/');
}

// Normalize route (strip index.php if resolved as path)
if ($route === 'index.php') {
    $route = '';
}

// Enforce platform-owner-only access before any admin route or admin endpoint runs.
require_once __DIR__ . '/modules/auth/SuperAdminAccess.php';
if (strpos($route, 'admin/') === 0 && $route !== 'admin/switch-back'
    && !SuperAdminAccess::isCurrentUser()) {
    http_response_code(isset($_SESSION['user']) ? 403 : 401);
    exit('Super Admin access required.');
}

// Clean SEO URL normalization for public frontend routes
$cleanPublicRoutes = [
    'login'              => '/login/',
    'register'           => '/register/',
    'forgot-password'    => '/forgot-password/',
    'pricing'            => '/pricing/',
    'vs-normal-qr'       => '/vs-normal-qr/',
    'ai-powered-nfc-qr-code' => '/ai-powered-nfc-qr-code/',
    'nfc-qr-code'        => '/ai-powered-nfc-qr-code/',
    'business-analyzer'  => '/business-analyzer/',
    'how-it-works'       => '/how-it-works/',
    'features'           => '/features/',
    'growing-businesses' => '/growing-businesses/',
    'demo'               => '/demo/',
    'about'              => '/about/',
    'contact'            => '/features/',
    'faq'                => '/faq/',
    'privacy-policy'     => '/privacy-policy/',
    'terms-of-service'   => '/terms-of-service/',
    'refund-policy'      => '/refund-policy/',
    'cookie-policy'      => '/cookie-policy/',
    'sitemap'            => '/sitemap/',
    'referral/signup'    => '/referral/signup/',
    'referral/register'  => '/referral/signup/',
    'referral-signup'    => '/referral/signup/',
    'referral-register'  => '/referral/signup/',
    'referral/login'     => '/referral/login/',
    'referral/signin'    => '/referral/login/',
    'referral-login'     => '/referral/login/',
];

// If accessed with legacy index.php?route=... or /pricing/index.php?route=... via GET, 301 redirect to clean canonical URL
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    !empty($route) &&
    isset($cleanPublicRoutes[$route]) &&
    (isset($_GET['route']) || strpos($_SERVER['REQUEST_URI'] ?? '', 'index.php') !== false)
) {
    $queryParams = $_GET;
    unset($queryParams['route']);
    $queryString = !empty($queryParams) ? '?' . http_build_query($queryParams) : '';
    $cleanTarget = rtrim($config['app_url'], '/') . $cleanPublicRoutes[$route] . $queryString;
    header('Location: ' . $cleanTarget, true, 301);
    exit;
}

// AI Crawler & Bot Performance Accelerator: cache public pages & pre-optimize response
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isAiCrawler = (bool)preg_match('/(GPTBot|ChatGPT-User|ClaudeBot|PerplexityBot|Bytespider|Google-Extended|Googlebot|bingbot)/i', $userAgent);
if ($isAiCrawler && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');
    header('Vary: User-Agent, Accept-Encoding');
}

// Extract dynamic blog slug if route starts with 'blog/'
if (strpos($route, 'blog/') === 0) {
    $parts = explode('/', $route);
    $slug = isset($parts[1]) ? trim($parts[1]) : '';
    if (!empty($slug)) {
        $_GET['slug'] = $slug;
        $route = 'blog-single';
    }
}

// Determine if the current request is a public customer review page or QR scan redirect
$isPublicReviewRequest = isset($_GET['r']) || (strpos($route, 'review/') === 0) || ($route === 'review');

// Load dynamic plan pricing and info settings only if NOT a public review request to speed up loading
global $paymentSettings;
$planMonthlyName = 'Monthly Plan';
$planMonthlyPrice = '499';
$planYearlyName = 'Yearly Plan';
$planYearlyPrice = '1999';
$planProMonthlyName = 'Pro Monthly Plan';
$planProMonthlyPrice = null;
$planProYearlyName = 'Pro Yearly Plan';
$planProYearlyPrice = null;
$paymentUpiId = 'reviewflow@upi';
$paymentQrCode = '';
$paymentInstructions = '';

if (!$isPublicReviewRequest && $db) {
    try {
        // Batch load all app settings in a single query instead of 9 separate round-trips
        $_allSettings = $db->getAllAppSettings();
        $planMonthlyName     = $_allSettings['plan_monthly_name']     ?? 'Monthly Plan';
        $planMonthlyPrice    = $_allSettings['plan_monthly_price']    ?? '499';
        $planQuarterlyName   = $_allSettings['plan_quarterly_name']   ?? 'Standard 3-Month Plan';
        $planQuarterlyPrice  = $_allSettings['plan_quarterly_price']  ?? '1299';
        $planYearlyName      = $_allSettings['plan_yearly_name']      ?? 'Yearly Plan';
        $planYearlyPrice     = $_allSettings['plan_yearly_price']     ?? '1999';
        $planProMonthlyName  = $_allSettings['plan_pro_monthly_name']  ?? 'Pro Monthly Plan';
        $planProMonthlyPrice = $_allSettings['plan_pro_monthly_price'] ?? null;
        $planProQuarterlyName= $_allSettings['plan_pro_quarterly_name']?? 'Pro 3-Month Plan';
        $planProQuarterlyPrice= $_allSettings['plan_pro_quarterly_price']?? null;
        $planProYearlyName   = $_allSettings['plan_pro_yearly_name']   ?? 'Pro Yearly Plan';
        $planProYearlyPrice  = $_allSettings['plan_pro_yearly_price']  ?? null;
        $planLifetimeName    = $_allSettings['plan_lifetime_name']    ?? 'Standard Lifetime Plan';
        $planLifetimePrice   = $_allSettings['plan_lifetime_price']   ?? '3999';
        $planProLifetimeName = $_allSettings['plan_pro_lifetime_name'] ?? 'Pro Lifetime Plan';
        $planProLifetimePrice = $_allSettings['plan_pro_lifetime_price'] ?? null;
        $paymentUpiId        = $_allSettings['payment_upi_id']        ?? 'reviewflow@upi';
        $paymentQrCode       = $_allSettings['payment_qr_code']       ?? '';
        $paymentInstructions = $_allSettings['payment_instructions']  ?? 'Please complete the payment to the UPI ID or scan the QR code above. Once payment is completed, enter the UTR / Transaction Reference Number below. Our team will verify and activate your plan within 1-2 hours.';
    } catch (Exception $e) {
        // Non-fatal fallback
    }
}

$paymentSettings = [
    'plan_monthly_name'     => $planMonthlyName,
    'plan_monthly_price'    => $planMonthlyPrice,
    'plan_quarterly_name'   => $planQuarterlyName,
    'plan_quarterly_price'  => $planQuarterlyPrice,
    'plan_yearly_name'      => $planYearlyName,
    'plan_yearly_price'     => $planYearlyPrice,
    'plan_pro_monthly_name' => $planProMonthlyName,
    'plan_pro_monthly_price'=> $planProMonthlyPrice,
    'plan_pro_quarterly_name'=> $planProQuarterlyName,
    'plan_pro_quarterly_price'=> $planProQuarterlyPrice,
    'plan_pro_yearly_name'  => $planProYearlyName,
    'plan_pro_yearly_price' => $planProYearlyPrice,
    'plan_lifetime_name'     => $planLifetimeName,
    'plan_lifetime_price'    => $planLifetimePrice,
    'plan_pro_lifetime_name' => $planProLifetimeName,
    'plan_pro_lifetime_price'=> $planProLifetimePrice,
    'payment_upi_id'        => $paymentUpiId,
    'payment_qr_code'       => $paymentQrCode,
    'payment_instructions'  => $paymentInstructions
];

// Feature 4: Persistent Login — restore session from remember_token cookie (bypassed for review funnel)
if (!$isPublicReviewRequest && !isset($_SESSION['user']) && isset($_COOKIE['remember_token']) && $db) {
    try {
        $rememberedUser = $db->getUserByRememberToken($_COOKIE['remember_token']);
        if ($rememberedUser && $rememberedUser['status'] === 'active') {
            $_SESSION['user'] = [
                'id'    => $rememberedUser['id'],
                'email' => $rememberedUser['email'],
                'role'  => $rememberedUser['role'],
                'name'  => $rememberedUser['name']
            ];
        } elseif (!$rememberedUser) {
            // Token expired or invalid – clear it
            setcookie('remember_token', '', time() - 3600, '/', '', $isHttps, true);
        }
    } catch (Exception $e) {
        // Non-fatal, ignore
    }
}

// Short URL redirection support
if (isset($_GET['r'])) {
    $shortId = trim($_GET['r']);
    try {
        $db->incrementMetric($shortId, 'qr_scan');
    } catch (Exception $e) {
        error_log("Failed to log qr_scan event: " . $e->getMessage());
    }
    redirect('/?route=review/' . urlencode($shortId));
}

// If root route, decide landing page depending on session
if (empty($route)) {
    $showLiveSite = ($_SESSION['user']['role'] ?? '') === 'admin' && ($_GET['live'] ?? '') === '1';
    if (isset($_SESSION['user']) && !$showLiveSite) {
        require_once __DIR__ . '/modules/business/SubscriptionAccess.php';
        redirect(SubscriptionAccess::destination($db, $_SESSION['user']['id']));
    } else {
        // Load Home page with demo options
        include __DIR__ . '/pages/frontend/home.php';
        exit;
    }
}

// API Routes (Prefix check)
if (strpos($route, 'api/') === 0) {
    header('Content-Type: application/json');
    $apiRoute = substr($route, 4); // Strip 'api/'
    
    switch ($apiRoute) {
        case 'onboarding/payment-status':
            if ($_SERVER['REQUEST_METHOD'] !== 'GET' || ($_SESSION['user']['role'] ?? '') !== 'business') {
                http_response_code(403); echo json_encode(['ready' => false]); exit;
            }
            if (!SecurityHelper::checkRateLimit('onboarding_payment_status_' . (int)$_SESSION['user']['id'], 30, 60)) {
                http_response_code(429); echo json_encode(['ready' => false]); exit;
            }
            require_once __DIR__ . '/modules/business/OnboardingFlow.php';
            $orderId = $_GET['order_id'] ?? '';
            $ready = is_string($orderId) && preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $orderId)
                && OnboardingFlow::isProvisionedFor($db, $orderId, $_SESSION['user']['id']);
            if ($ready) {
                $_SESSION['user'] = $db->getUserById($_SESSION['user']['id']);
                unset($_SESSION['pro_selection']);
            }
            echo json_encode(['ready' => (bool)$ready]);
            break;
        case 'onboarding/places':
            if ($_SERVER['REQUEST_METHOD'] !== 'GET' || empty($_SESSION['user'])
                || !in_array($_SESSION['user']['role'] ?? '', ['business','agency','admin'], true)) {
                http_response_code(403); echo json_encode(['error' => 'Sign in to search for a business.']); exit;
            }
            if (!SecurityHelper::checkRateLimit('onboarding_places_' . (int)$_SESSION['user']['id'], 30, 60)) {
                http_response_code(429); echo json_encode(['error' => 'Too many searches. Please try again shortly.']); exit;
            }
            require_once __DIR__ . '/modules/google/OnboardingPlaces.php';
            try {
                $action = $_GET['action'] ?? '';
                $q = $_GET['q'] ?? '';
                $key = $config['google']['places_api_key'] ?? '';
                if ($action === 'search') $result = OnboardingPlaces::search($q, $key);
                elseif ($action === 'resolve') $result = ['place_id' => OnboardingPlaces::placeIdFromLink($q)];
                elseif ($action === 'details') $result = OnboardingPlaces::select($q, $key);
                else throw new InvalidArgumentException('Invalid request.');
                echo json_encode($result);
            } catch (Throwable $e) {
                http_response_code(400); echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        case 'places/autocomplete':
            // Rate limit autocomplete requests to prevent Google API quota exhaustion
            if (!SecurityHelper::checkRateLimit('places_autocomplete', 45, 60)) {
                http_response_code(429);
                echo json_encode(['error' => 'Too many requests. Please slow down.']);
                exit;
            }
            require_once __DIR__ . '/modules/google/places.php';
            PlacesController::autocomplete($config['google']['places_api_key']);
            break;
            
        case 'places/details':
            // Rate limit details requests
            if (!SecurityHelper::checkRateLimit('places_details', 45, 60)) {
                http_response_code(429);
                echo json_encode(['error' => 'Too many requests. Please slow down.']);
                exit;
            }
            require_once __DIR__ . '/modules/google/places.php';
            PlacesController::details($config['google']['places_api_key']);
            break;
            
        case 'ai/generate-review':
            require_once __DIR__ . '/modules/security/honeypot.php';
            $securityCheck = Honeypot::validate('funnel_form', $_GET, $db);
            if (!$securityCheck['valid']) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $securityCheck['error']]);
                exit;
            }
            require_once __DIR__ . '/modules/ai/ai_manager.php';
            AIPromptController::generateReview($config['ai']);
            break;
            
        case 'ai/generate-reply':
            if (($_SESSION['user']['role'] ?? '') !== 'admin') {
                if (($_SESSION['user']['role'] ?? '') !== 'business') {
                    http_response_code(403); echo json_encode(['success'=>false,'error'=>'An active store subscription is required.']); exit;
                }
                require_once __DIR__ . '/modules/business/SubscriptionAccess.php';
                if (SubscriptionAccess::state($db, $db->getUserById($_SESSION['user']['id'])) !== 'active') {
                    http_response_code(403); echo json_encode(['success'=>false,'error'=>'An active store subscription is required.']); exit;
                }
            }
            require_once __DIR__ . '/modules/ai/ai_manager.php';
            AIPromptController::generateReply($config['ai']);
            break;
            
        case 'cron/sync-reviews':
            $cronSecret = trim((string)($config['cron_secret'] ?? ''));
            $hasValidCronKey = ($cronSecret !== '' && isset($_GET['key']) && hash_equals($cronSecret, (string)$_GET['key']));
            if (php_sapi_name() !== 'cli' && !$hasValidCronKey) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Access Forbidden: Admin or authorized cron trigger only.']);
                    exit;
                }
            }
            require_once __DIR__ . '/modules/google/review_sync_cron.php';
            $force = isset($_GET['force']) && ($_GET['force'] == '1' || $_GET['force'] === 'true');
            $syncResults = ReviewSyncCron::process($db, $config, $force);
            echo json_encode($syncResults);
            exit;

        case 'cron/reminders':
            $cronSecret = trim((string)($config['cron_secret'] ?? ''));
            $hasValidCronKey = ($cronSecret !== '' && isset($_GET['key']) && hash_equals($cronSecret, (string)$_GET['key']));
            if (php_sapi_name() !== 'cli' && !$hasValidCronKey) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Access Forbidden: Admin or authorized cron trigger only.']);
                    exit;
                }
            }
            require_once __DIR__ . '/modules/mail/reminder_manager.php';
            ReminderManager::process($db, $config);
            echo json_encode(['success' => true, 'message' => 'Automated reminders processed successfully.']);
            exit;

        case 'payment/webhook':
            require_once __DIR__ . '/modules/payment/PaymentController.php';
            PaymentController::handleWebhook();
            exit;

        case 'payment/test-connection':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/payment/PaymentController.php';
            PaymentController::testGatewayConnection();
            exit;

        case 'razorpay/test-connection':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/razorpay/RazorpayController.php';
            RazorpayController::testGatewayConnection();
            exit;

        case 'cashfree/test-connection':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/cashfree/CashfreeController.php';
            CashfreeController::testGatewayConnection();
            exit;

        case 'payu/test-connection':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/payu/PayUController.php';
            PayUController::testGatewayConnection();
            exit;

        case 'paypal/test-connection':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/paypal/PayPalController.php';
            PayPalController::testGatewayConnection();
            exit;

        case 'manual-upi/submit':
            require_once __DIR__ . '/modules/manual_upi/ManualUpiController.php';
            ManualUpiController::handleAjaxSubmit();
            exit;

        case 'google-api-test':
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit;
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
                exit;
            }
            require_once __DIR__ . '/modules/google/api_tester.php';
            $apiId = trim((string)($_POST['api'] ?? ''));
            $testConfig = $config;
            if (isset($_POST['places_api_key']) && trim((string)$_POST['places_api_key']) !== '') {
                $testConfig['google']['places_api_key'] = trim((string)$_POST['places_api_key']);
            }
            if (isset($_POST['maps_api_key']) && trim((string)$_POST['maps_api_key']) !== '') {
                $testConfig['google']['maps_api_key'] = trim((string)$_POST['maps_api_key']);
            }
            if (isset($_POST['oauth_client_id']) && trim((string)$_POST['oauth_client_id']) !== '') {
                $testConfig['google']['oauth_client_id'] = trim((string)$_POST['oauth_client_id']);
            }
            if (isset($_POST['oauth_client_secret']) && trim((string)$_POST['oauth_client_secret']) !== '') {
                $testConfig['google']['oauth_client_secret'] = trim((string)$_POST['oauth_client_secret']);
            }
            GoogleAPITester::handleAjaxTest($apiId, $testConfig, $db);
            exit;

        case 'meta/test-connection':
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit;
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/analytics/meta_pixel.php';
            $pId = $_POST['pixel_id'] ?? null;
            $token = $_POST['token'] ?? null;
            $testCode = $_POST['test_code'] ?? null;
            echo json_encode(MetaPixelTracker::testConnection($pId, $token, $testCode));
            exit;

        case 'ai/test-connection':
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit;
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Security validation failed: invalid CSRF token.']);
                exit;
            }
            require_once __DIR__ . '/modules/ai/ai_manager.php';
            $provider = trim($_POST['provider'] ?? 'gemini');
            $apiKey = trim($_POST['api_key'] ?? '');
            $model = trim($_POST['model'] ?? '');
            header('Content-Type: application/json');
            echo json_encode(AIManager::testConnection($provider, $apiKey, $model));
            exit;
            
        case 'customer/feedback':
            require_once __DIR__ . '/modules/customer/feedback_handler.php';
            break;

        case 'analytics/track':
            if (!SecurityHelper::checkRateLimit('analytics_events', 60, 60)) {
                http_response_code(429);
                echo json_encode(['error' => 'Rate limit exceeded.']);
                exit;
            }
            require_once __DIR__ . '/modules/analytics/tracker.php';
            AnalyticsController::track($db);
            break;

        case 'analytics/select-review':
            if (!SecurityHelper::checkRateLimit('analytics_events', 60, 60)) {
                http_response_code(429);
                echo json_encode(['error' => 'Rate limit exceeded.']);
                exit;
            }
            $placeId = isset($_POST['place_id']) ? trim($_POST['place_id']) : '';
            $reviewText = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';
            $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
            $actionType = isset($_POST['action_type']) ? trim($_POST['action_type']) : 'copied_and_redirected';
            $language = isset($_POST['language']) ? trim($_POST['language']) : 'English';
            $sessionToken = isset($_POST['session_token']) ? trim($_POST['session_token']) : '';
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

            if (!empty($placeId) && !empty($reviewText)) {
                $saved = $db->saveSelectedReview($placeId, $reviewText, $ipAddress, $rating, $actionType, $language, $sessionToken);
                $pdo = $db->getPdo();
                if ($pdo && $saved) {
                    $stmt = $pdo->prepare("INSERT INTO analytics_events (place_id, event_type) VALUES (:place_id, 'select_review')");
                    $stmt->execute(['place_id' => $placeId]);

                    if ($actionType === 'copied_and_redirected' || $actionType === 'copied') {
                        $stmtCopy = $pdo->prepare("INSERT INTO analytics_events (place_id, event_type) VALUES (:place_id, 'copy_review')");
                        $stmtCopy->execute(['place_id' => $placeId]);
                    }
                }
            }
            echo json_encode(['success' => true]);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'API endpoint not found']);
            break;
    }
    exit;
}

// Keep the selected billing period through the existing login, signup and checkout pages.
if ((in_array($route, ['register', 'login', 'business/onboard'], true) || ($route === 'business/plan-payment' && empty($_SESSION['user'])))
    && (isset($_GET['plan']) || isset($_POST['plan']))) {
    require_once __DIR__ . '/modules/payment/PaymentController.php';
    $selectedTerm = PaymentController::proKey($_POST['plan'] ?? $_GET['plan']);
    if ($selectedTerm) {
        $_SESSION['pro_selection'] = ['key' => $selectedTerm];
    }
}

// Normal Views Routing
// Helper check for Session Role Protections
$isAdminRoute    = strpos($route, 'admin/')    === 0;
$isBusinessRoute = strpos($route, 'business/') === 0;
$isReferralRoute = strpos($route, 'referral/') === 0 && !in_array($route, ['referral/login', 'referral/signup'], true);

// Enforce strict CSRF Validation for all authenticated State-Changing POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($isAdminRoute || $isBusinessRoute || $isReferralRoute)) {
    if (isset($_SESSION['user']) || isset($_SESSION['referral_partner'])) {
        $submittedCsrf = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($submittedCsrf) || !Csrf::validateToken($submittedCsrf)) {
            write_debug_log('SECURITY', 'CSRF validation failed on POST route: ' . $route, [
                'ip' => class_exists('BruteForceLockout') ? BruteForceLockout::getClientIp() : ($_SERVER['REMOTE_ADDR'] ?? ''),
                'user_id' => $_SESSION['user']['id'] ?? ($_SESSION['referral_partner']['id'] ?? 0)
            ]);
            http_response_code(403);
            exit('Security Error: Invalid or missing CSRF token. Please refresh the page.');
        }
    }
}

// Check plan expiry and status for business users on system access (bypassed for review requests)
// Cache the $user object here so business/agency route guards below can reuse it without a second query.
$_cachedUser = null;
if (!$isPublicReviewRequest && empty($_SESSION['admin_preview_mode']) && isset($_SESSION['user']) && in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    $_cachedUser = $db->getUserById($_SESSION['user']['id']);
    if ($_cachedUser) {
        $user = $_cachedUser;
        // Welcome Email: Send welcome email after successful registration (dispatched in shutdown function for instant redirect)
        if (isset($user['welcome_email_sent']) && !$user['welcome_email_sent']) {
            $userCopy = $user;
            register_shutdown_function(function() use ($userCopy, $db) {
                try {
                    require_once __DIR__ . '/modules/mail/mail_manager.php';
                    MailManager::sendWelcome($userCopy);
                    $db->updateUserWelcomeSent($userCopy['id'], 1);
                } catch (\Throwable $mailEx) {
                    write_debug_log('Welcome Mail Error', "Welcome mail failed: " . $mailEx->getMessage());
                }
            });
            $user['welcome_email_sent'] = 1; // Mark local copy so subsequent steps know it was triggered
            $_cachedUser = $user;
        }

        $isExpired = false;
        if (!empty($user['plan_expires_at'])) {
            $expiryTime = strtotime($user['plan_expires_at']);
            if ($expiryTime < time() && ($user['status'] ?? '') !== 'suspended') {
                $isExpired = true;
                if (($user['plan_status'] ?? '') !== 'expired' || ($user['status'] ?? '') !== 'inactive') {
                    $db->updateUserPlanDetails($user['id'], $user['payment_plan'], 'expired', $user['plan_expires_at']);
                    $db->updateUserStatus($user['id'], 'inactive');
                }
            }
        }
    }
}

// Timezone-aware throttled cron check to process automated onboarding and billing reminders.
// Skip on pure auth-page routes (login/register/logout) to reduce latency for those high-traffic pages.
$_skipCronRoutes = ['login', 'register', 'logout', 'forgot-password'];
if (!$isPublicReviewRequest && $db && !in_array($route, $_skipCronRoutes)) {
    try {
        // Use the already-loaded $_allSettings if available to avoid a second DB query
        $lastRunTime = isset($_allSettings['reminder_system_last_run_time'])
            ? (int)$_allSettings['reminder_system_last_run_time']
            : (int)$db->getAppSetting('reminder_system_last_run_time', '0');
        if (time() - $lastRunTime >= 60) {
            require_once __DIR__ . '/modules/mail/reminder_manager.php';
            ReminderManager::process($db, $config);
            $db->saveAppSetting('reminder_system_last_run_time', (string)time());
        }
    } catch (Exception $remEx) {
        // Silent fail
    }

    // 24-hour check for automated Google reviews fetch & AI reply process
    try {
        $lastReviewSyncTime = isset($_allSettings['last_review_sync_cron_time'])
            ? (int)$_allSettings['last_review_sync_cron_time']
            : (int)$db->getAppSetting('last_review_sync_cron_time', '0');
        if (time() - $lastReviewSyncTime >= 86400) {
            $db->saveAppSetting('last_review_sync_cron_time', (string)time());
            // Asynchronously dispatch the review sync cron runner
            $cmd = 'php ' . escapeshellarg(__DIR__ . '/cron/sync_reviews.php');
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                @pclose(@popen("start /B " . $cmd . " > NUL 2>&1", "r"));
            } else {
                @exec($cmd . " > /dev/null 2>&1 &");
            }
        }
    } catch (Throwable $syncCronEx) {
        // Silent fail
    }
}

if ($route === 'admin/switch-back') {
    if (SuperAdminAccess::isAuthorizedUser($_SESSION['original_admin'] ?? null)) {
        $_SESSION['user'] = $_SESSION['original_admin'];
        unset($_SESSION['original_admin']);
        unset($_SESSION['admin_preview_mode']);
        unset($_SESSION['active_business_id']);
        $referrer = $_SESSION['original_admin_referrer'] ?? '/?route=admin/dashboard';
        unset($_SESSION['original_admin_referrer']);
        redirect($referrer);
    } else {
        http_response_code(403);
        exit('Super Admin access required.');
    }
}

$guestPlanCheckout = false;
if ($route === 'business/onboard' && $_SERVER['REQUEST_METHOD'] === 'GET'
    && empty($_SESSION['user']) && isset($_GET['plan'])) {
    require_once __DIR__ . '/modules/payment/PaymentController.php';
    $guestPlanCheckout = PaymentController::proKey($_GET['plan']) !== null;
}

if ($isAdminRoute || ($isBusinessRoute && !$guestPlanCheckout)) {
    // Check if user is logged in
    if (!isset($_SESSION['user'])) {
        redirect('/?route=login');
    }
    
    $currentUserRole = $_SESSION['user']['role'] ?? '';
    $isAdminPreview = !empty($_SESSION['admin_preview_mode'])
        && SuperAdminAccess::isAuthorizedUser($_SESSION['original_admin'] ?? null);

    if ($isBusinessRoute && $isAdminPreview && $_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(403);
        exit('Store panel preview is read-only. Return to the Super Admin panel to make changes.');
    }

    // Admin routes protection: Only admins may access admin panel
    if ($isAdminRoute) {
        if ($currentUserRole !== 'admin') {
                redirect('/?route=business/dashboard');
        }
    }
    
    // Business routes protection: Accessible to business, agency, and admin roles
    if ($isBusinessRoute) {
        if (!in_array($currentUserRole, ['business', 'agency', 'admin']) && !$isAdminPreview) {
            redirect('/?route=login');
        }

        // For non-admin accounts, apply plan routing & feature gating
        if ($currentUserRole !== 'admin' && !$isAdminPreview) {
            // Reuse $_cachedUser from plan-check block above to avoid a duplicate DB query
            $user = $_cachedUser ?? $db->getUserById($_SESSION['user']['id']);
            require_once __DIR__ . '/modules/auth/auth.php';
            if (!$user) redirect('/?route=login');
            if ($currentUserRole === 'business') {
                require_once __DIR__ . '/modules/business/SubscriptionAccess.php';
                $accessState = SubscriptionAccess::state($db, $user);
                if ($accessState === 'blocked') redirect('/?route=account/unavailable');
                if ($accessState === 'expired' && !in_array($route, ['business/billing', 'business/plan-payment', 'business/onboard'], true)) {
                    $_SESSION['subscription_notice'] = 'renewal';
                    redirect('/?route=business/billing');
                }
                if ($accessState === 'unpaid' && !in_array($route, ['business/onboard', 'business/billing', 'business/plan-payment', 'business/personal-setup', 'business/review-setup'], true)) {
                    $_SESSION['subscription_notice'] = 'welcome';
                    redirect('/pricing/');
                }
            }
            if ($currentUserRole === 'business' ? $accessState === 'unpaid' : AuthController::requiresInitialPayment($user)) {
                if ($currentUserRole === 'business' && $route === 'business/billing') redirect('/pricing/');
                $selection = $_SESSION['pro_selection']['key'] ?? '';
                if (!in_array($route, ['business/onboard', 'business/billing', 'business/plan-payment', 'business/personal-setup', 'business/review-setup'], true)) {
                    redirect($selection !== '' ? '/?route=business/onboard&plan=' . urlencode($selection) : '/?route=business/billing');
                }
                if ($route === 'business/plan-payment' && !$db->getBusinessByOwnerId($user['id'])) {
                    require_once __DIR__ . '/modules/business/OnboardingFlow.php';
                    require_once __DIR__ . '/modules/payment/PaymentController.php';
                    $draft = OnboardingFlow::draft($db, $user['id']);
                    if (!empty($draft['business']['complete']) && !empty($draft['review']['complete'])
                        && $draft['plan_key'] === PaymentController::proKey($_GET['plan'] ?? '')) {
                        // Guided checkout is ready for payment.
                    } else {
                    require_once __DIR__ . '/modules/payment/PaymentController.php';
                    $selectedTerm = PaymentController::proKey($_GET['plan'] ?? '');
                    redirect($selectedTerm ? '/?route=business/onboard&plan=' . urlencode($selectedTerm) : '/?route=business/billing');
                    }
                }
            }
            if ($route === 'business/reviews' && $currentUserRole === 'business') {
                redirect('/?route=business/dashboard');
            }
            if ($route === 'business/reviews') {
                $userPlan = $user['payment_plan'] ?? 'Free Trial';
                $isProPlan = in_array($userPlan, ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Agency', 'Pro_Lifetime']);
                $isTrialPlan = in_array($userPlan, ['Free Trial', 'Free Plan', '']);
                if (!$isProPlan && !$isTrialPlan) {
                    $_SESSION['billing_error'] = 'AI Review Reply is not available on your current plan. Please upgrade to a Pro plan to access and use Review Reply.';
                    redirect('/?route=business/billing');
                }
            }
        }
    }

}

if ($isReferralRoute && !in_array($route, ['referral/signup', 'referral/register', 'referral-signup', 'referral-register', 'referral/login', 'referral/signin', 'referral-login', 'referral/logout', 'referrallogin', 'referralsignup'])) {
    if (!isset($_SESSION['referral_partner'])) {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            redirect('/referral/login/');
        }
    }
}

// Customer Review Funnel mapping
// Format: review/place_id or review?id=place_id
$isReviewRoute = (strpos($route, 'review/') === 0) || ($route === 'review');
if ($isReviewRoute) {
    $placeId = '';
    if (strpos($route, 'review/') === 0) {
        $parts = explode('/', $route);
        $placeId = isset($parts[1]) ? $parts[1] : '';
    } else {
        $placeId = isset($_GET['id']) ? $_GET['id'] : '';
    }
    
    if (empty($placeId)) {
        http_response_code(400);
        exit('Invalid Review Access: Place ID is missing.');
    }
    
    $_GET['place_id'] = $placeId; // Set globally for access in template
    include __DIR__ . '/pages/customer/funnel.php';
    exit;
}

// Page Handlers
switch ($route) {
    case 'auth/google-login':
        include __DIR__ . '/pages/auth/google_auth.php';
        break;
        
    case 'auth/google-callback':
        require_once __DIR__ . '/modules/auth/auth.php';
        $code = isset($_GET['code']) ? trim($_GET['code']) : '';
        $state = isset($_GET['state']) ? trim($_GET['state']) : '';
        
        if (!empty($code)) {
            $res = AuthController::googleCallback($code, $state);
        } else {
            $email = isset($_GET['email']) ? trim($_GET['email']) : '';
            $name = isset($_GET['name']) ? trim($_GET['name']) : '';
            $googleId = isset($_GET['google_id']) ? trim($_GET['google_id']) : '';
            $res = AuthController::googleCallback($email, $name, $googleId);
        }
        
        if ($res['success']) {
            global $db;
            require_once __DIR__ . '/modules/business/SubscriptionAccess.php';
            $destination = SubscriptionAccess::destination($db, $_SESSION['user']['id']);
            if (($_SESSION['user']['role'] ?? '') !== 'admin' && $destination === '/?route=business/dashboard') {
                if ($state === 'onboard') redirect('/?route=business/onboard');
                if (in_array($state, ['reviews', 'connect_reviews', 'connect'], true))
                    redirect('/?route=business/reviews&select_business=1');
            }
            redirect($destination);
        } else {
            $_SESSION['auth_error'] = $res['error'];
            if ($state === 'reviews' || $state === 'connect_reviews' || $state === 'connect') {
                redirect('/?route=business/reviews&auth_error=1');
            }
            if ($state === 'onboard') {
                redirect('/?route=business/onboard&auth_error=1');
            }
            redirect('/?route=login');
        }
        break;

    case 'account/unavailable':
        http_response_code(403);
        include __DIR__ . '/pages/auth/account_unavailable.php';
        break;

    case 'home':
        include __DIR__ . '/pages/frontend/home.php';
        break;

    case 'login':
        include __DIR__ . '/pages/auth/login.php';
        break;

    case 'forgot-password':
        include __DIR__ . '/pages/auth/forgot_password.php';
        break;
        
    case 'register':
        include __DIR__ . '/pages/auth/register.php';
        break;
        
    case 'logout':
        require_once __DIR__ . '/modules/auth/auth.php';
        AuthController::logout();
        break;
        
    case 'admin/dashboard':
        include __DIR__ . '/pages/admin/dashboard.php';
        break;
        
    case 'admin/create-store':
        include __DIR__ . '/pages/admin/create_store.php';
        break;

    case 'admin/stores':
        include __DIR__ . '/pages/admin/stores.php';
        break;
        
    case 'admin/users':
        include __DIR__ . '/pages/admin/users.php';
        break;
        
    case 'admin/user-detail':
        include __DIR__ . '/pages/admin/user_detail.php';
        break;
        
    case 'admin/businesses':
        include __DIR__ . '/pages/admin/businesses.php';
        break;
        
    case 'admin/business-detail':
        include __DIR__ . '/pages/admin/business_detail.php';
        break;
        
    case 'admin/analytics':
        include __DIR__ . '/pages/admin/analytics.php';
        break;
        
    case 'admin/physical-orders':
        include __DIR__ . '/pages/admin/physical_orders.php';
        break;
        
    case 'admin/coupons':
        include __DIR__ . '/pages/admin/coupons.php';
        break;

    case 'admin/payments':
        include __DIR__ . '/pages/admin/payments.php';
        break;

    case 'admin/manual-upi':
        include __DIR__ . '/pages/admin/manual_upi.php';
        break;

    case 'admin/payment-gateway':
        include __DIR__ . '/pages/admin/payment_gateway.php';
        break;
        
    case 'admin/api-settings':
        include __DIR__ . '/pages/admin/api_settings.php';
        break;
        
    case 'admin/api-monitor':
        include __DIR__ . '/pages/admin/api_monitor.php';
        break;
        
    case 'admin/mails':
        include __DIR__ . '/pages/admin/mails.php';
        break;
        
    case 'admin/exports':
        include __DIR__ . '/pages/admin/exports.php';
        break;

    case 'admin/referrals':
        include __DIR__ . '/pages/admin/referrals.php';
        break;
        
    case 'admin/mail-debug':
        include __DIR__ . '/pages/admin/mail_debug.php';
        break;
        
    case 'admin/debug-center':
        include __DIR__ . '/pages/admin/debug_center.php';
        break;
        
    case 'admin/settings':
        include __DIR__ . '/pages/admin/settings.php';
        break;

    case 'admin/account':
        include __DIR__ . '/pages/admin/account.php';
        break;
        
    case 'admin/database':
    case 'admin/database-health':
        include __DIR__ . '/pages/admin/database.php';
        break;
        
    case 'business/billing':
            include __DIR__ . '/pages/business/billing.php';
        break;

    case 'business/select-store':
        if (($_SESSION['user']['role'] ?? '') !== 'business' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validateRequest()) {
            http_response_code(403);
            exit('Store selection was not authorized.');
        }
        $selectedStoreId = (int)($_POST['store_id'] ?? 0);
        $ownedStore = $db->getPdo()->prepare('SELECT id FROM businesses WHERE id=? AND owner_id=? AND archived_at IS NULL');
        $ownedStore->execute([$selectedStoreId,(int)$_SESSION['user']['id']]);
        if (!$selectedStoreId || !$ownedStore->fetchColumn()) {
            http_response_code(404);
            exit('That store is unavailable for this account.');
        }
        $_SESSION['active_business_id'] = $selectedStoreId;
        redirect('/?route=business/dashboard');
        break;

    case 'business/plan-payment':
        include __DIR__ . '/pages/business/plan_payment.php';
        break;
        
    case 'business/dashboard':
        if (($_SESSION['user']['role'] ?? '') === 'business' && !$db->getBusinessByOwnerId($_SESSION['user']['id'])) {
            $selection = $_SESSION['pro_selection']['key'] ?? '';
            redirect($selection ? '/?route=business/onboard&plan=' . urlencode($selection) : '/pricing/');
        }
        include __DIR__ . '/pages/business/dashboard.php';
        break;

    case 'business/services':
        include __DIR__ . '/pages/business/services.php';
        break;
        
    case 'business/analytics':
        include __DIR__ . '/pages/business/analytics.php';
        break;

    case 'business/seo-analytics':
        include __DIR__ . '/pages/business/seo_analytics.php';
        break;

    case 'business/refresh-business':
        include __DIR__ . '/pages/business/refresh_business.php';
        break;
        
    case 'business/onboard':
        if (empty($_SESSION['user'])) {
            include __DIR__ . '/pages/business/onboard.php';
        } elseif (($_SESSION['user']['role'] ?? '') === 'business') {
            require_once __DIR__ . '/modules/payment/PaymentController.php';
            $existingStore = $db->getBusinessByOwnerId($_SESSION['user']['id']);
            $selectedPlan = PaymentController::proKey($_POST['plan'] ?? $_GET['plan'] ?? '');
            if ($existingStore) {
                redirect($selectedPlan ? '/?route=business/plan-payment&plan=' . urlencode($selectedPlan) : '/?route=business/dashboard');
            }
            $selectedPlan = $selectedPlan ?: PaymentController::proKey($_SESSION['pro_selection']['key'] ?? '');
            if (!$selectedPlan) redirect('/pricing/');
            $_GET['plan'] = $selectedPlan;
            $onboardingStep = 'business';
            include __DIR__ . '/pages/business/onboarding_flow.php';
        } else {
            include __DIR__ . '/pages/business/onboard.php';
        }
        break;
    case 'business/personal-setup':
        $onboardingStep = 'personal';
        include __DIR__ . '/pages/business/onboarding_flow.php';
        break;
    case 'business/review-setup':
        $onboardingStep = 'review';
        include __DIR__ . '/pages/business/onboarding_flow.php';
        break;

        
    case 'business/profile':
        include __DIR__ . '/pages/business/profile.php';
        break;

    case 'business/social-links':
    case 'business/social-media':
        include __DIR__ . '/pages/business/social_links.php';
        break;
        
    case 'business/ai-tools':
        include __DIR__ . '/pages/business/ai_tools.php';
        break;
        
    case 'business/settings':
        include __DIR__ . '/pages/business/settings.php';
        break;
        
    case 'business/reviews':
        include __DIR__ . '/pages/business/reviews.php';
        break;
        
    case 'business/qr':
        include __DIR__ . '/pages/business/qr_code.php';
        break;

    case 'business/physical-stand':
    case 'business/stand':
        include __DIR__ . '/pages/business/physical_stand.php';
        break;
        
    case 'business/feedback':
        include __DIR__ . '/pages/business/feedback.php';
        break;
        
    case 'flyer/preview':
        include __DIR__ . '/pages/business/flyer_preview.php';
        break;

    // Public Frontend Pages
    case 'business-analyzer':
        include __DIR__ . '/pages/frontend/business_analyzer.php';
        break;

    case 'features':
        include __DIR__ . '/pages/frontend/features.php';
        break;

    case 'pricing':
        include __DIR__ . '/pages/frontend/pricing.php';
        break;

    case 'referral':
    case 'referral-program':
        redirect('/');
        break;

    case 'referral/signup':
    case 'referral/register':
    case 'referral-signup':
    case 'referral-register':
    case 'referralsignup':
        include __DIR__ . '/pages/frontend/referral_signup.php';
        break;

    case 'referral/login':
    case 'referral/signin':
    case 'referral-login':
    case 'referral-signin':
    case 'referrallogin':
        include __DIR__ . '/pages/frontend/referral_login.php';
        break;

    case 'referral/logout':
        if (isset($_SESSION['referral_partner'])) {
            unset($_SESSION['referral_partner']);
        }
        redirect('/referral/login/');
        break;

    case 'referral/dashboard':
        include __DIR__ . '/modules/referral/views/dashboard.php';
        break;

    case 'referral/earnings':
        include __DIR__ . '/modules/referral/views/earnings.php';
        break;

    case 'referral/links':
        include __DIR__ . '/modules/referral/views/links.php';
        break;

    case 'referral/withdraw':
        include __DIR__ . '/modules/referral/views/withdraw.php';
        break;

    case 'demo':
        include __DIR__ . '/pages/frontend/demo.php';
        break;

    case 'how-it-works':
        include __DIR__ . '/pages/frontend/how-it-works.php';
        break;

    case 'about':
        include __DIR__ . '/pages/frontend/about.php';
        break;

    case 'contact':
        redirect('/features/');
        break;

    case 'growing-businesses':
        include __DIR__ . '/pages/frontend/growing_businesses.php';
        break;

    case 'faq':
        include __DIR__ . '/pages/frontend/faq.php';
        break;

    case 'blog':
        include __DIR__ . '/pages/frontend/blog.php';
        break;

    case 'blog-single':
        include __DIR__ . '/pages/frontend/blog-single.php';
        break;

    case 'solutions/review-management':
        include __DIR__ . '/pages/frontend/review-management-software.php';
        break;

    case 'solutions/ai-generator':
        include __DIR__ . '/pages/frontend/ai-review-generator.php';
        break;

    case 'solutions/ai-replies':
        include __DIR__ . '/pages/frontend/ai-review-replies.php';
        break;

    case 'solutions/qr-flyers':
        include __DIR__ . '/pages/frontend/qr-review-flyers.php';
        break;

    case 'solutions/google-review':
        include __DIR__ . '/pages/frontend/google-review-management.php';
        break;

    case 'privacy-policy':
        include __DIR__ . '/pages/frontend/privacy-policy.php';
        break;

    case 'terms-of-service':
        include __DIR__ . '/pages/frontend/terms-of-service.php';
        break;

    case 'refund-policy':
        include __DIR__ . '/pages/frontend/refund-policy.php';
        break;

    case 'cookie-policy':
        include __DIR__ . '/pages/frontend/cookie-policy.php';
        break;

    case 'sitemap':
        include __DIR__ . '/pages/frontend/sitemap.php';
        break;

    case 'sitemap.xml':
        header('Content-Type: application/xml; charset=utf-8');
        $baseUrl = rtrim($config['app_url'], '/');
        $routes = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => '/pricing/', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => '/vs-normal-qr/', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => '/business-analyzer/', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/how-it-works/', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => '/features/', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => '/growing-businesses/', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/demo/', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/about/', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/faq/', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/privacy-policy/', 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => '/terms-of-service/', 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => '/refund-policy/', 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => '/cookie-policy/', 'priority' => '0.5', 'changefreq' => 'yearly'],
        ];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($routes as $r) {
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($baseUrl . $r['loc']) . "</loc>\n";
            echo "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
            echo "    <changefreq>" . $r['changefreq'] . "</changefreq>\n";
            echo "    <priority>" . $r['priority'] . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
        exit;

    case 'vs-normal-qr':
        include __DIR__ . '/pages/frontend/vs-normal-qr.php';
        break;

    case 'ai-powered-nfc-qr-code':
    case 'nfc-qr-code':
    case 'nfc':
        include __DIR__ . '/pages/frontend/nfc-qr-code.php';
        break;

    case 'payment':
        include __DIR__ . '/pages/frontend/payment.php';
        break;

    case 'payment/callback':
        require_once __DIR__ . '/modules/payment/PaymentController.php';
        PaymentController::handleCallback();
        break;

    case 'api/payment/webhook':
        require_once __DIR__ . '/modules/payment/PaymentController.php';
        PaymentController::handleWebhook();
        break;

    case 'api/payment/test-connection':
        require_once __DIR__ . '/modules/payment/PaymentController.php';
        PaymentController::testGatewayConnection();
        break;

    case 'razorpay/checkout':
        require_once __DIR__ . '/modules/razorpay/RazorpayController.php';
        RazorpayController::renderCheckout();
        break;

    case 'razorpay/callback':
        require_once __DIR__ . '/modules/razorpay/RazorpayController.php';
        RazorpayController::handleCallback();
        break;

    case 'cashfree/checkout':
        require_once __DIR__ . '/modules/cashfree/CashfreeController.php';
        CashfreeController::renderCheckout();
        break;

    case 'cashfree/callback':
        require_once __DIR__ . '/modules/cashfree/CashfreeController.php';
        CashfreeController::handleCallback();
        break;

    case 'payu/checkout':
        require_once __DIR__ . '/modules/payu/PayUController.php';
        PayUController::renderCheckout();
        break;

    case 'payu/callback':
        require_once __DIR__ . '/modules/payu/PayUController.php';
        PayUController::handleCallback();
        break;

    case 'paypal/callback':
        require_once __DIR__ . '/modules/paypal/PayPalController.php';
        PayPalController::handleCallback();
        break;

    case 'api/meta/test-connection':
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
        require_once __DIR__ . '/modules/analytics/meta_pixel.php';
        $pId = $_POST['pixel_id'] ?? null;
        $token = $_POST['token'] ?? null;
        $testCode = $_POST['test_code'] ?? null;
        header('Content-Type: application/json');
        echo json_encode(MetaPixelTracker::testConnection($pId, $token, $testCode));
        exit;

    case 'api/ai/test-connection':
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
        require_once __DIR__ . '/modules/ai/ai_manager.php';
        $provider = trim($_POST['provider'] ?? 'gemini');
        $apiKey = trim($_POST['api_key'] ?? '');
        $model = trim($_POST['model'] ?? '');
        header('Content-Type: application/json');
        echo json_encode(AIManager::testConnection($provider, $apiKey, $model));
        exit;
        
    case 'api/cron/reminders':
        $cronSecret = trim((string)($config['cron_secret'] ?? ''));
        $hasValidCronKey = ($cronSecret !== '' && isset($_GET['key']) && hash_equals($cronSecret, (string)$_GET['key']));
        if (php_sapi_name() !== 'cli' && !$hasValidCronKey) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Access Forbidden: Admin or authorized cron trigger only.']);
                exit;
            }
        }
        require_once __DIR__ . '/modules/mail/reminder_manager.php';
        ReminderManager::process($db, $config);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Automated reminders processed successfully.']);
        exit;

    case 'api/cron/sync-reviews':
    case 'cron/sync-reviews':
        $cronSecret = trim((string)($config['cron_secret'] ?? ''));
        $hasValidCronKey = ($cronSecret !== '' && isset($_GET['key']) && hash_equals($cronSecret, (string)$_GET['key']));
        if (php_sapi_name() !== 'cli' && !$hasValidCronKey) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Access Forbidden: Admin or authorized cron trigger only.']);
                exit;
            }
        }
        require_once __DIR__ . '/modules/google/review_sync_cron.php';
        $force = isset($_GET['force']) && ($_GET['force'] == '1' || $_GET['force'] === 'true');
        $syncResults = ReviewSyncCron::process($db, $config, $force);
        header('Content-Type: application/json');
        echo json_encode($syncResults);
        exit;
        
    default:
        http_response_code(404);
        include __DIR__ . '/pages/404.php';
        break;
}

// Capture output buffer and inject analytics scripts if configured
$htmlOutput = ob_get_clean();

$isAdminRoute = ($route === 'admin' || strpos($route, 'admin/') === 0);

$gaMeasurementId = trim((string)($config['analytics']['ga_measurement_id'] ?? ($db ? $db->getAppSetting('ga_measurement_id', '') : '')));
if (!$isAdminRoute && $gaMeasurementId !== '') {
    $safeGaId = htmlspecialchars($gaMeasurementId, ENT_QUOTES, 'UTF-8');
    $gaSnippet = "
        <!-- Google tag (gtag.js) -->
        <script async src=\"https://www.googletagmanager.com/gtag/js?id={$safeGaId}\"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('js', new Date());
    
          gtag('config', '{$safeGaId}');
        </script>
    ";
    
    if (stripos($htmlOutput, '</head>') !== false) {
        $htmlOutput = str_ireplace('</head>', $gaSnippet . '</head>', $htmlOutput);
    } else {
        // Fallback to prepending if no head tag found
        $htmlOutput = $gaSnippet . $htmlOutput;
    }
}

// Meta Pixel & Conversions API Tracking
// Whitelisted: Frontend marketing pages, auth pages, and Billing pages in Business & Agency panels.
// Excluded: Customer review funnel, customer panel, operational dashboards, and referral pages.
require_once __DIR__ . '/modules/analytics/meta_pixel.php';

$isMetaEligible = MetaPixelTracker::isEnabled() && MetaPixelTracker::isEligibleRoute($route);
$metaPvEventId = null;
$secondaryEventId = null;
$secondaryData = [];

if ($isMetaEligible) {
    // Generate synchronized event IDs for browser & server deduplication
    $metaPvEventId = 'pv_' . time() . '_' . bin2hex(random_bytes(6));

    // Prepare Meta-standard events for Billing and Checkout pages
    if ($route === 'business/billing') {
        $secondaryEventId = 'vc_' . time() . '_' . bin2hex(random_bytes(6));
        $secondaryData = [
            'content_name'     => 'Business Subscription Plans',
            'content_category' => 'Subscription',
            'currency'         => 'INR'
        ];
    } elseif ($route === 'business/plan-payment') {
        $secondaryEventId = 'ic_' . time() . '_' . bin2hex(random_bytes(6));
        $planParam = isset($_GET['plan']) ? trim($_GET['plan']) : 'Subscription';
        $secondaryData = [
            'content_name'     => $planParam,
            'content_category' => 'Subscription Plan',
            'currency'         => 'INR',
            'num_items'        => 1
        ];
    }

    // Inject lightweight asynchronous Meta Pixel snippet before </head>
    $metaSnippet = MetaPixelTracker::renderBrowserSnippet($route, $metaPvEventId, $secondaryEventId, $secondaryData);
    if (!empty($metaSnippet)) {
        if (stripos($htmlOutput, '</head>') !== false) {
            $htmlOutput = str_ireplace('</head>', $metaSnippet . '</head>', $htmlOutput);
        } else {
            $htmlOutput = $metaSnippet . $htmlOutput;
        }
    }
}

echo $htmlOutput;

// Zero-latency background execution: flush HTML output to visitor's browser first
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}

// Dispatch server-side Conversions API (CAPI) events asynchronously
if ($isMetaEligible && !empty($metaPvEventId)) {
    try {
        // Build hashed user data if user is logged in (e.g. on billing pages)
        $capiUserData = [];
        if (!empty($_SESSION['user']['email'])) {
            $capiUserData['em'] = [MetaPixelTracker::hashValue($_SESSION['user']['email'])];
        }
        if (!empty($_SESSION['user']['name'])) {
            $nameParts = explode(' ', trim($_SESSION['user']['name']), 2);
            $fn = MetaPixelTracker::hashValue($nameParts[0]);
            if ($fn) $capiUserData['fn'] = [$fn];
            if (!empty($nameParts[1])) {
                $ln = MetaPixelTracker::hashValue($nameParts[1]);
                if ($ln) $capiUserData['ln'] = [$ln];
            }
        }
        if (!empty($_SESSION['user']['phone'])) {
            $ph = MetaPixelTracker::normalizePhone($_SESSION['user']['phone']);
            if ($ph) $capiUserData['ph'] = [$ph];
        }

        // 1. PageView CAPI event (Meta standard event)
        MetaPixelTracker::sendCapiEvent('PageView', [
            'page_title' => $route ? ucfirst(str_replace(['-', '_'], ' ', $route)) : 'Home'
        ], $capiUserData, $metaPvEventId);

        // 2. ViewContent CAPI event on Billing pages (Meta standard event)
        if (($route === 'business/billing') && !empty($secondaryEventId)) {
            MetaPixelTracker::sendCapiEvent('ViewContent', $secondaryData, $capiUserData, $secondaryEventId);
        }

        // 3. InitiateCheckout CAPI event on Plan Payment checkout page (Meta standard event)
        if ($route === 'business/plan-payment' && !empty($secondaryEventId)) {
            MetaPixelTracker::sendCapiEvent('InitiateCheckout', $secondaryData, $capiUserData, $secondaryEventId);
        }
    } catch (\Throwable $capiEx) {
        // Silent fail to ensure zero impact on user experience
    }
}
