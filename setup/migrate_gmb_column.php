<?php
/**
 * migrate_gmb_column.php
 * One-time safe migration to add gmb_data columns to the businesses table.
 * Run once via browser: http://localhost/[project]/setup/migrate_gmb_column.php
 * Or via CLI: php setup/migrate_gmb_column.php
 */

define('ROOT_PATH', dirname(__DIR__));
$config = require ROOT_PATH . '/config.php';

$dbCfg  = $config['mysql'] ?? ($config['db'] ?? []);
$host   = $dbCfg['host'] ?? '';
$dbname = $dbCfg['dbname'] ?? ($dbCfg['name'] ?? '');
$user   = $dbCfg['username'] ?? ($dbCfg['user'] ?? '');
$pass   = $dbCfg['password'] ?? ($dbCfg['pass'] ?? '');

if (empty($host) || empty($dbname) || $user === '') {
    http_response_code(500);
    exit("Database is not configured. Please complete the one-time setup first.");
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $results = [];

    // Check if gmb_data column exists
    $existing = $pdo->query("SHOW COLUMNS FROM businesses LIKE 'gmb_data'")->fetchAll();
    if (empty($existing)) {
        $pdo->exec("ALTER TABLE businesses ADD COLUMN gmb_data LONGTEXT NULL DEFAULT NULL COMMENT 'Full GMB place details JSON — populated at onboarding and refreshed on demand'");
        $results[] = "✓ Added column: gmb_data (LONGTEXT)";
    } else {
        $results[] = "– Column already exists: gmb_data";
    }

    // Check if gmb_data_updated_at column exists
    $existing2 = $pdo->query("SHOW COLUMNS FROM businesses LIKE 'gmb_data_updated_at'")->fetchAll();
    if (empty($existing2)) {
        $pdo->exec("ALTER TABLE businesses ADD COLUMN gmb_data_updated_at DATETIME NULL DEFAULT NULL COMMENT 'Timestamp of last gmb_data refresh'");
        $results[] = "✓ Added column: gmb_data_updated_at (DATETIME)";
    } else {
        $results[] = "– Column already exists: gmb_data_updated_at";
    }

    echo "<pre style='font-family:monospace; font-size:14px; padding:1rem;'>";
    echo "Migration complete:\n\n";
    foreach ($results as $r) { echo $r . "\n"; }
    echo "\nYou may now delete this file or restrict access to it.\n";
    echo "</pre>";

} catch (Exception $e) {
    http_response_code(500);
    echo "<pre style='color:red'>Migration FAILED: " . htmlspecialchars($e->getMessage()) . "</pre>";
}
