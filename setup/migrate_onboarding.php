<?php
// Run from the command line before deploying the guided onboarding flow.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
$config = require __DIR__ . '/../config.php';
require_once __DIR__ . '/../modules/db/mysql_driver.php';
$db = new MySQLDriver($config['mysql']);
$pdo = $db->getPdo();
$pdo->exec("CREATE TABLE IF NOT EXISTS onboarding_drafts (
    user_id INT NOT NULL PRIMARY KEY,
    plan_key VARCHAR(50) NOT NULL,
    business_data TEXT NULL,
    review_data TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS onboarding_orders (
    order_id VARCHAR(100) NOT NULL PRIMARY KEY,
    user_id INT NOT NULL,
    plan_key VARCHAR(50) NOT NULL,
    payload LONGTEXT NOT NULL,
    provisioned_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_onboarding_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "Onboarding tables are ready.\n";