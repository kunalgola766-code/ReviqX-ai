<?php
/**
 * migrate_free_trial.php
 * One-time migration script to transition eligible users registered from 01 July 2026 onward to the 30-day Free Trial plan.
 * Run via browser: http://[your-domain]/setup/migrate_free_trial.php
 * Or via CLI: php setup/migrate_free_trial.php
 */

define('ROOT_PATH', dirname(__DIR__));
$config = require ROOT_PATH . '/config.php';

$dbCfg  = $config['mysql'] ?? [];
$host   = $dbCfg['host'] ?? '';
$dbname = $dbCfg['dbname'] ?? '';
$user   = $dbCfg['username'] ?? '';
$pass   = $dbCfg['password'] ?? '';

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

    // Select all existing business users to move them to Free Trial plan (including 'Individual', 'Free Plan', etc.)
    $sql = "SELECT id, email, name, payment_plan, plan_status, plan_expires_at, created_at 
            FROM users 
            WHERE (role = 'business' OR role IS NULL OR role = '')
              AND (payment_plan IS NULL OR payment_plan = '' OR payment_plan IN ('Free Plan', 'Individual', 'Free Trial', 'free'))";
    
    $stmt = $pdo->query($sql);
    $eligibleUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $migratedCount = 0;

    $updateStmt = $pdo->prepare("UPDATE users SET payment_plan = 'Free Trial', plan_status = 'active', plan_expires_at = :expires_at WHERE id = :id");

    $now = time();
    $thirtyDaysFromNow = $now + (30 * 86400);

    foreach ($eligibleUsers as $usr) {
        $createdAtTime = !empty($usr['created_at']) ? strtotime($usr['created_at']) : $now;
        $expiresAt = date('Y-m-d H:i:s', max($createdAtTime + (30 * 86400), $thirtyDaysFromNow));

        // Skip if already assigned to active Free Trial with valid expiration
        if ($usr['payment_plan'] === 'Free Trial' && !empty($usr['plan_expires_at']) && strtotime($usr['plan_expires_at']) > $now) {
            $results[] = "– Skipped User #{$usr['id']} ({$usr['email']}): Already on Free Trial expiring on {$usr['plan_expires_at']}";
            continue;
        }

        $updateStmt->execute([
            'expires_at' => $expiresAt,
            'id' => $usr['id']
        ]);

        $migratedCount++;
        $results[] = "✓ Updated User #{$usr['id']} ({$usr['email']}): Assigned 'Free Trial' (Active until {$expiresAt})";
    }

    echo "<pre style='font-family:monospace; font-size:14px; padding:1.5rem; background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px;'>";
    echo "<strong style='color:#15803D;'>Free Trial Migration Complete</strong>\n";
    echo "Eligible Users Evaluated: " . count($eligibleUsers) . "\n";
    echo "Users Successfully Migrated: {$migratedCount}\n\n";
    echo "--------------------------------------------------------\n";
    foreach ($results as $r) { echo $r . "\n"; }
    echo "</pre>";

} catch (Exception $e) {
    http_response_code(500);
    echo "<pre style='color:red; font-family:monospace;'>Migration FAILED: " . htmlspecialchars($e->getMessage()) . "</pre>";
}
