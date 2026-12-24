<?php
/**
 * cron/sync_reviews.php
 * CLI Runner for 24-hour Google Review Fetching & AI Reply Cron.
 *
 * Usage:
 *   php cron/sync_reviews.php
 *   php cron/sync_reviews.php --force
 */

$config = require __DIR__ . '/../config.php';

// Only allow execution via CLI or authorized cron triggers
$cronSecret = trim((string)($config['cron_secret'] ?? ''));
$hasValidCronKey = ($cronSecret !== '' && isset($_GET['key']) && hash_equals($cronSecret, (string)$_GET['key']));
if (php_sapi_name() !== 'cli' && !$hasValidCronKey) {
    // If accessed via web without valid secret, require admin session
    session_start();
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        die("Access Forbidden: CLI or Admin only.");
    }
}

require_once __DIR__ . '/../modules/db/db_interface.php';

$db = null;
if ($config['db_provider'] === 'supabase') {
    require_once __DIR__ . '/../modules/db/supabase_driver.php';
    $db = new SupabaseDriver();
} elseif ($config['db_provider'] === 'mysql') {
    require_once __DIR__ . '/../modules/db/mysql_driver.php';
    $db = new MySQLDriver($config['mysql']);
} else {
    require_once __DIR__ . '/../modules/db/firebase_driver.php';
    $db = new FirebaseDriver($config['firebase']);
}

require_once __DIR__ . '/../modules/google/review_sync_cron.php';

$force = false;
if (php_sapi_name() === 'cli') {
    global $argv;
    if (isset($argv) && in_array('--force', $argv)) {
        $force = true;
    }
} elseif (isset($_GET['force']) && $_GET['force'] == '1') {
    $force = true;
}

$isCli = (php_sapi_name() === 'cli');

$logger = function ($msg) use ($isCli) {
    $line = date('[Y-m-d H:i:s] ') . $msg;
    if ($isCli) {
        echo $line . PHP_EOL;
    } else {
        echo htmlspecialchars($line) . "<br>\n";
        @flush();
    }
};

$logger("=== Initializing Google Reviews 24-Hour Sync & AI Reply Cron ===" . ($force ? " (FORCE MODE)" : ""));
$res = ReviewSyncCron::process($db, $config, $force, $logger);
$logger("=== Finished: " . json_encode($res) . " ===");
