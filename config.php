<?php
/**
 * config.php
 * Configuration parameters for the AI Google Review Funnel System.
 */

if (!function_exists('write_debug_log')) {
    function write_debug_log($category, $message, $details = null) {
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
        $logFile = __DIR__ . '/debug.log';
        if (file_exists($logFile) && @filesize($logFile) > 10 * 1024 * 1024) {
            @rename($logFile, __DIR__ . '/debug.log.1');
        }
        @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
}

// Prevent direct script execution
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

// Dynamic App URL resolution based on active server request
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

$protocol      = $isHttps ? 'https' : 'http';
$host          = $_SERVER['HTTP_HOST'] ?? '';
$scriptDir     = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$cleanScriptDir = str_replace(' ', '%20', $scriptDir);
$detectedAppUrl = !empty($host) ? ($protocol . '://' . $host . ($cleanScriptDir === '/' || $cleanScriptDir === '\\' ? '' : $cleanScriptDir)) : 'http://localhost';

$isLocalHost = empty($host) || strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false || strpos($host, '::1') !== false;

// Database connection details are provided by config.local.php
$mysqlConfig = [
    'host'     => '',
    'dbname'   => '',
    'username' => '',
    'password' => '',
    'charset'  => 'utf8mb4'
];

$defaultConfig = [
    // Script Identity & License State
    'script_id'   => 'review-flow-ai-2025',
    'script_slug' => 'review-flow-ai',
    'license'     => [
        'key'         => '',
        'domain'      => '',
        'signature'   => '',
        'status'      => '',
        'verified_at' => ''
    ],

    // Per-installation Security & Cron Secrets (provided by config.local.php)
    'app_key'     => '',
    'cron_secret' => '',

    // General Settings
    'app_name' => 'Reviqx AI',
    'app_url'  => $detectedAppUrl,

    // Database System configuration
    // Toggle between: 'mysql' or 'firebase'
    'db_provider' => 'mysql', 

    // MySQL Configurations
    'mysql' => $mysqlConfig,

    // Firebase Configurations
    'firebase' => [
        'project_id' => '',
        'api_key' => '',
        'database_url' => '',
        'auth_domain' => '',
        'storage_bucket' => '',
        'messaging_sender_id' => '',
        'app_id' => ''
    ],

    // Google API Keys & OAuth Integration
    'google' => [
        'places_api_key' => '',
        'maps_api_key' => '',
        'oauth_client_id' => '',
        'oauth_client_secret' => '',
        'oauth_scopes' => 'openid email profile https://www.googleapis.com/auth/business.manage'
    ],

    // Artificial Intelligence Config
    'ai' => [
        // Default Provider ('openai', 'gemini', or 'claude')
        'active_provider' => 'openai', 
        
        'providers' => [
            'gemini' => [
                'api_key' => '',
                'model' => 'gemini-3.8-flash'
            ],
            'openai' => [
                'api_key' => '',
                'model' => 'gpt-4o-mini'
            ],
            'claude' => [
                'api_key' => '',
                'model' => 'claude-3-5-sonnet-20241022'
            ],
            'openrouter' => [
                'api_key' => '',
                'model' => 'openai/gpt-4o-mini'
            ]
        ]
    ],

    // Analytics Configuration (Optional)
    'analytics' => [
        'ga_measurement_id' => ''
    ]
];

// Merge local settings override if present
$localConfigPath = __DIR__ . '/config.local.php';
if (file_exists($localConfigPath)) {
    $localConfig = include $localConfigPath;
    if (is_array($localConfig)) {
        $defaultConfig = array_replace_recursive($defaultConfig, $localConfig);
    }
}

if (empty($defaultConfig['app_name'])) {
    $defaultConfig['app_name'] = 'Reviqx AI';
}

// Dynamic App URL environment resolution (Prevents unwanted redirects between localhost and live server)
if ($isLocalHost) {
    if (empty($defaultConfig['app_url']) || strpos($defaultConfig['app_url'], 'localhost') === false) {
        $defaultConfig['app_url'] = $detectedAppUrl;
    }
} else {
    if (empty($defaultConfig['app_url']) || strpos($defaultConfig['app_url'], 'localhost') !== false) {
        $defaultConfig['app_url'] = $detectedAppUrl;
    }
}

if (!defined('SCRIPT_ID')) {
    define('SCRIPT_ID', 'review-flow-ai-2025');
}
if (!defined('SCRIPT_SLUG')) {
    define('SCRIPT_SLUG', 'review-flow-ai');
}

return $defaultConfig;
