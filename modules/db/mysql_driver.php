<?php
/**
 * mysql_driver.php
 * MySQL database driver implementation using PDO.
 */

require_once __DIR__ . '/db_interface.php';
require_once __DIR__ . '/../security/security_helper.php';

class MySQLDriver implements DatabaseInterface {
    protected $pdo;

    public function __construct(array $config) {
        $host = $config['host'];
        $dbname = $config['dbname'];
        $username = $config['username'];
        $password = $config['password'];
        $charset = $config['charset'];
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true, // Enable multi-statement execution
            PDO::ATTR_PERSISTENT         => true, // Reuse connections across requests (reduces connection overhead under concurrent load)
            PDO::ATTR_TIMEOUT            => 10,   // Fail fast if DB is overloaded (seconds)
        ];
        
        $hostPart = $host;
        $portSegment = '';
        if (preg_match('/^([^:]+):(\d+)$/', (string)$host, $m)) {
            $hostPart = $m[1];
            $portSegment = ';port=' . $m[2];
        }

        try {
            $dsn = "mysql:host={$hostPart}{$portSegment};dbname={$dbname};charset={$charset}";
            $this->pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            // Check if database doesn't exist (Error code 1049)
            if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                $dsnNoDb = "mysql:host={$hostPart}{$portSegment};charset={$charset}";
                $tempPdo = new PDO($dsnNoDb, $username, $password, $options);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $tempPdo = null;
                
                $dsn = "mysql:host={$hostPart}{$portSegment};dbname={$dbname};charset={$charset}";
                $this->pdo = new PDO($dsn, $username, $password, $options);
            } else {
                throw $e;
            }
        }

        // Auto-initialize tables if missing
        try {
            $currentSchemaVersion = 49; // Increment this when changing schema
            $runMigrations = false;

            try {
                $stmt = $this->pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'schema_version'");
                $dbVersion = $stmt->fetchColumn();
                if ($dbVersion === false || (int)$dbVersion < $currentSchemaVersion) {
                    $runMigrations = true;
                }
            } catch (PDOException $e) {
                // Table app_settings does not exist, so migrations must run
                $runMigrations = true;
            }

            if ($runMigrations) {
                $tableCheck = $this->pdo->query("SHOW TABLES LIKE 'users'")->fetch();
                if (!$tableCheck) {
                    $schemaFile = __DIR__ . '/schema.sql';
                    if (file_exists($schemaFile)) {
                        $sql = file_get_contents($schemaFile);
                        // Remove CREATE DATABASE and USE statements to allow auto-import on restricted hosting (e.g. Hostinger)
                        $sql = preg_replace('/CREATE\s+DATABASE\s+[^;]+;/i', '', $sql);
                        $sql = preg_replace('/USE\s+[^;]+;/i', '', $sql);
                        $this->pdo->exec($sql);
                    }
                }
                
                // Ensure debug_logs table exists
                $debugTableCheck = $this->pdo->query("SHOW TABLES LIKE 'debug_logs'")->fetch();
                if (!$debugTableCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `debug_logs` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `category` VARCHAR(100) NOT NULL,
                        `message` TEXT NOT NULL,
                        `details` LONGTEXT DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }
                
                // Ensure schema columns exist (Self-healing migrations)
                $this->ensureColumnExists('debug_logs', 'is_fixed', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('users', 'google_id', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('users', 'google_email', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('users', 'payment_plan', "VARCHAR(100) DEFAULT 'Free Plan'");
                $this->ensureColumnExists('users', 'plan_status', "VARCHAR(50) DEFAULT 'active'");
                $this->ensureColumnExists('users', 'plan_expires_at', "DATETIME DEFAULT NULL");
                $this->ensureColumnExists('users', 'last_login_at', "DATETIME DEFAULT NULL");
                $this->ensureColumnExists('users', 'onboarding_completed', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('users', 'max_businesses', "INT DEFAULT 10");
                $this->ensureColumnExists('users', 'referral_code', "VARCHAR(50) DEFAULT NULL");
                $this->ensureColumnExists('users', 'referred_by_code', "VARCHAR(50) DEFAULT NULL");
                $this->ensureColumnExists('users', 'referrer_user_id', "INT DEFAULT NULL");
                $this->ensureColumnExists('users', 'referral_click_time', "INT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'website', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'phone', "VARCHAR(100) DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'custom_category', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'google_connected', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('businesses', 'auto_reply_enabled', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('businesses', 'auto_reply_rules', "TEXT DEFAULT NULL");
                
                $this->ensureColumnExists('businesses', 'google_access_token', "TEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'google_refresh_token', "TEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'google_token_expires', "INT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'google_location_name', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'logo_path', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'enable_negative_review_management', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('reviews', 'google_review_id', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('agency_settings', 'gemini_model', "VARCHAR(100) DEFAULT 'gemini-3.8-flash'");
                $this->ensureColumnExists('agency_settings', 'openai_model', "VARCHAR(100) DEFAULT 'gpt-4o-mini'");
                
                // Feature 12: Phone number field for users
                $this->ensureColumnExists('users', 'phone', "VARCHAR(50) DEFAULT NULL");
                $this->ensureColumnExists('users', 'phone_verified', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('users', 'welcome_email_sent', "TINYINT(1) DEFAULT 0");
                $this->ensureColumnExists('users', 'reminder_email_sent', "TINYINT(1) DEFAULT 0");
                
                // Feature 6: Custom Review Link for Manual Setup
                $this->ensureColumnExists('businesses', 'custom_review_link', "TEXT DEFAULT NULL");
                
                // AI Business Analyzer Module Data Store & Single Source GMB
                $this->ensureColumnExists('businesses', 'description', "TEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'gmb_data', "LONGTEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'gmb_data_updated_at', "DATETIME DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'analyzer_data', "LONGTEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'ai_review_info', "TEXT DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'last_review_sync_at', "DATETIME DEFAULT NULL");
                $this->ensureColumnExists('businesses', 'social_links', "LONGTEXT DEFAULT NULL");
                try { $this->pdo->exec("ALTER TABLE businesses MODIFY COLUMN `social_links` LONGTEXT DEFAULT NULL"); } catch (Exception $ex) {}
                
                // Ensure feedback table exists
                $feedbackTableCheck = $this->pdo->query("SHOW TABLES LIKE 'feedback'")->fetch();
                if (!$feedbackTableCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `feedback` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `place_id` VARCHAR(255) NOT NULL,
                        `rating` INT NOT NULL,
                        `message` TEXT NOT NULL,
                        `name` VARCHAR(255) DEFAULT NULL,
                        `contact` VARCHAR(255) DEFAULT NULL,
                        `status` VARCHAR(50) DEFAULT 'pending',
                        `internal_note` TEXT DEFAULT NULL,
                        `is_archived` TINYINT(1) DEFAULT 0,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        CONSTRAINT `fk_feedback_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                } else {
                    $this->ensureColumnExists('feedback', 'name', "VARCHAR(255) DEFAULT NULL");
                    $this->ensureColumnExists('feedback', 'contact', "VARCHAR(255) DEFAULT NULL");
                    $this->ensureColumnExists('feedback', 'status', "VARCHAR(50) DEFAULT 'pending'");
                    $this->ensureColumnExists('feedback', 'internal_note', "TEXT DEFAULT NULL");
                    $this->ensureColumnExists('feedback', 'is_archived', "TINYINT(1) DEFAULT 0");
                }
                
                // Bootstrap initial admin account only from environment variables when no admin exists yet
                // Avoids hardcoding sensitive admin credentials inside tracked source files.
                try {
                    $envAdminUser = trim((string)(getenv('REVIEWFLOW_ADMIN_USER') ?: ''));
                    $envAdminPass = (string)(getenv('REVIEWFLOW_ADMIN_PASS') ?: '');
                    if ($envAdminUser !== '' && $envAdminPass !== '') {
                        $hasAdmin = (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
                        if ($hasAdmin === 0) {
                            $envAdminHash = password_hash($envAdminPass, PASSWORD_DEFAULT);
                            $insertStmt = $this->pdo->prepare("INSERT INTO users (email, password, role, name, status, payment_plan, plan_status) VALUES (:email, :password, 'admin', 'Super Admin', 'active', 'Agency', 'active')");
                            $insertStmt->execute(['email' => $envAdminUser, 'password' => $envAdminHash]);
                        }
                    }
                } catch (Exception $adminSyncEx) {}

                // Ensure reviews table exists
                $reviewsTableCheck = $this->pdo->query("SHOW TABLES LIKE 'reviews'")->fetch();
                if (!$reviewsTableCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `reviews` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `place_id` VARCHAR(255) NOT NULL,
                        `reviewer_name` VARCHAR(255) NOT NULL,
                        `reviewer_email` VARCHAR(255) DEFAULT NULL,
                        `reviewer_avatar` VARCHAR(255) DEFAULT NULL,
                        `rating` INT NOT NULL,
                        `review_text` TEXT NOT NULL,
                        `review_date` VARCHAR(100) NOT NULL,
                        `source` VARCHAR(100) DEFAULT 'Google',
                        `reply_text` TEXT DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        CONSTRAINT `fk_reviews_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure mail_templates table exists
                $mailTemplatesCheck = $this->pdo->query("SHOW TABLES LIKE 'mail_templates'")->fetch();
                if (!$mailTemplatesCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `mail_templates` (
                        `template_type` VARCHAR(50) PRIMARY KEY,
                        `subject` VARCHAR(255) NOT NULL,
                        `body_html` TEXT NOT NULL,
                        `description` VARCHAR(255) NOT NULL,
                        `variables` VARCHAR(255) NOT NULL,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure mail_logs table exists
                $mailLogsCheck = $this->pdo->query("SHOW TABLES LIKE 'mail_logs'")->fetch();
                if (!$mailLogsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `mail_logs` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `template_type` VARCHAR(50) NOT NULL,
                        `recipient` VARCHAR(255) NOT NULL,
                        `subject` VARCHAR(255) NOT NULL,
                        `status` ENUM('sent', 'failed') NOT NULL,
                        `error_message` TEXT DEFAULT NULL,
                        `smtp_response` TEXT DEFAULT NULL,
                        `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $this->ensureColumnExists('mail_logs', 'smtp_response', "TEXT DEFAULT NULL");
                }

                // Ensure automated_reminders table exists
                $automatedRemindersCheck = $this->pdo->query("SHOW TABLES LIKE 'automated_reminders'")->fetch();
                if (!$automatedRemindersCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `automated_reminders` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `reminder_type` VARCHAR(100) NOT NULL,
                        `status` VARCHAR(50) DEFAULT 'pending',
                        `scheduled_at` DATETIME NOT NULL,
                        `sent_at` DATETIME DEFAULT NULL,
                        `error_message` TEXT DEFAULT NULL,
                        `retry_count` INT DEFAULT 0,
                        `billing_cycle_start` VARCHAR(100) DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        CONSTRAINT `fk_reminders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure api_usage_logs table exists
                $apiLogsCheck = $this->pdo->query("SHOW TABLES LIKE 'api_usage_logs'")->fetch();
                if (!$apiLogsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `api_usage_logs` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `api_name` VARCHAR(100) NOT NULL,
                        `account_identifier` VARCHAR(191) DEFAULT NULL,
                        `status` ENUM('success', 'failed') NOT NULL,
                        `error_message` TEXT DEFAULT NULL,
                        `requested_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                } else {
                    $this->ensureColumnExists('api_usage_logs', 'account_identifier', "VARCHAR(191) DEFAULT NULL AFTER `api_name`");
                }

                // Ensure gmb_account_usage table exists for tracking highest GMB API call accounts
                $gmbAccCheck = $this->pdo->query("SHOW TABLES LIKE 'gmb_account_usage'")->fetch();
                if (!$gmbAccCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `gmb_account_usage` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `account_identifier` VARCHAR(191) NOT NULL UNIQUE,
                        `business_name` VARCHAR(255) DEFAULT NULL,
                        `owner_name` VARCHAR(255) DEFAULT NULL,
                        `plan` VARCHAR(100) DEFAULT 'Free Trial',
                        `total_calls` INT DEFAULT 0,
                        `success_count` INT DEFAULT 0,
                        `failed_count` INT DEFAULT 0,
                        `last_error` TEXT DEFAULT NULL,
                        `last_call_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        INDEX `idx_total_calls` (`total_calls` DESC),
                        INDEX `idx_acc_ident` (`account_identifier`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                } else {
                    $this->ensureColumnExists('api_usage_logs', 'account_identifier', "VARCHAR(191) DEFAULT NULL AFTER `api_name`");
                }

                // Ensure gmb_account_usage table exists for tracking highest GMB API call accounts
                $gmbAccCheck = $this->pdo->query("SHOW TABLES LIKE 'gmb_account_usage'")->fetch();
                if (!$gmbAccCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `gmb_account_usage` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `account_identifier` VARCHAR(191) NOT NULL UNIQUE,
                        `business_name` VARCHAR(255) DEFAULT NULL,
                        `owner_name` VARCHAR(255) DEFAULT NULL,
                        `plan` VARCHAR(100) DEFAULT 'Free Trial',
                        `total_calls` INT DEFAULT 0,
                        `success_count` INT DEFAULT 0,
                        `failed_count` INT DEFAULT 0,
                        `last_error` TEXT DEFAULT NULL,
                        `last_call_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        INDEX `idx_total_calls` (`total_calls` DESC),
                        INDEX `idx_acc_ident` (`account_identifier`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure selected_reviews table exists
                $selectedReviewsCheck = $this->pdo->query("SHOW TABLES LIKE 'selected_reviews'")->fetch();
                if (!$selectedReviewsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `selected_reviews` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `place_id` VARCHAR(255) NOT NULL,
                        `review_text` TEXT NOT NULL,
                        `ip_address` VARCHAR(45) DEFAULT NULL,
                        `rating` INT DEFAULT 5,
                        `action_type` VARCHAR(50) DEFAULT 'copied_and_redirected',
                        `language` VARCHAR(50) DEFAULT 'English',
                        `session_token` VARCHAR(100) DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX `idx_sel_place` (`place_id`),
                        INDEX `idx_sel_created` (`created_at`),
                        CONSTRAINT `fk_selected_reviews_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    // Ensure columns exist on existing table
                    try {
                        $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `action_type` VARCHAR(50) DEFAULT 'copied_and_redirected' AFTER `rating`");
                    } catch (Exception $e) {}
                    try {
                        $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `language` VARCHAR(50) DEFAULT 'English' AFTER `action_type`");
                    } catch (Exception $e) {}
                    try {
                        $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `session_token` VARCHAR(100) DEFAULT NULL AFTER `language`");
                    } catch (Exception $e) {}
                }

                // Ensure api_usage_stats table exists
                $apiStatsCheck = $this->pdo->query("SHOW TABLES LIKE 'api_usage_stats'")->fetch();
                if (!$apiStatsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `api_usage_stats` (
                        `api_name` VARCHAR(100) PRIMARY KEY,
                        `request_count` INT DEFAULT 0,
                        `success_count` INT DEFAULT 0,
                        `failed_count` INT DEFAULT 0,
                        `last_request_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        `last_error` TEXT DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure app_settings table exists
                $appSettingsCheck = $this->pdo->query("SHOW TABLES LIKE 'app_settings'")->fetch();
                if (!$appSettingsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `app_settings` (
                        `setting_key` VARCHAR(100) PRIMARY KEY,
                        `setting_value` TEXT DEFAULT NULL,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Ensure agency tables exist
                $agencySettingsCheck = $this->pdo->query("SHOW TABLES LIKE 'agency_settings'")->fetch();
                if (!$agencySettingsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `agency_settings` (
                        `owner_id` INT PRIMARY KEY,
                        `user_id` INT DEFAULT NULL,
                        `company_name` VARCHAR(255) DEFAULT NULL,
                        `contact_phone` VARCHAR(50) DEFAULT NULL,
                        `gemini_api_key` TEXT DEFAULT NULL,
                        `gemini_model` VARCHAR(100) DEFAULT 'gemini-3.8-flash',
                        `openai_api_key` TEXT DEFAULT NULL,
                        `openai_model` VARCHAR(100) DEFAULT 'gpt-4o-mini',
                        `claude_api_key` TEXT DEFAULT NULL,
                        `openrouter_api_key` TEXT DEFAULT NULL,
                        `openrouter_model` VARCHAR(255) DEFAULT 'openai/gpt-4o-mini',
                        `active_provider` VARCHAR(50) DEFAULT 'openai',
                        `max_businesses` INT DEFAULT 10,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    // Self-heal: add missing columns if they don't exist
                    $cols = $this->pdo->query("SHOW COLUMNS FROM agency_settings")->fetchAll(\PDO::FETCH_COLUMN);
                    if (!in_array('company_name', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `company_name` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('contact_phone', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `contact_phone` VARCHAR(50) DEFAULT NULL");
                    }
                    if (!in_array('user_id', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `user_id` INT DEFAULT NULL");
                    }
                    // Feature 8: OpenRouter API key and model for agency
                    if (!in_array('openrouter_api_key', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `openrouter_api_key` TEXT DEFAULT NULL");
                    }
                    if (!in_array('openrouter_model', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `openrouter_model` VARCHAR(255) DEFAULT 'openai/gpt-4o-mini'");
                    }
                    if (!in_array('max_businesses', $cols)) {
                        $this->pdo->exec("ALTER TABLE agency_settings ADD COLUMN `max_businesses` INT DEFAULT 10");
                    }
                    $this->ensureColumnExists('users', 'max_businesses', "INT DEFAULT 10");
                }

                $agencyBizCheck = $this->pdo->query("SHOW TABLES LIKE 'agency_businesses'")->fetch();
                if (!$agencyBizCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `agency_businesses` (
                        `place_id` VARCHAR(255) PRIMARY KEY,
                        `review_link` TEXT DEFAULT NULL,
                        `description` TEXT DEFAULT NULL,
                        `logo_path` VARCHAR(255) DEFAULT NULL,
                        `flyer_theme` VARCHAR(100) DEFAULT 'theme-modern',
                        `flyer_template` VARCHAR(100) DEFAULT 'normal',
                        `flyer_show_name` TINYINT(1) DEFAULT 1,
                        `flyer_custom_name` VARCHAR(255) DEFAULT NULL,
                        `flyer_offer_text` VARCHAR(255) DEFAULT NULL,
                        `flyer_qr_size` INT DEFAULT 120,
                        `flyer_padding` INT DEFAULT 15,
                        `flyer_font_scale` DECIMAL(3,2) DEFAULT 1.00,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $this->ensureColumnExists('agency_businesses', 'flyer_theme', "VARCHAR(100) DEFAULT 'theme-modern'");
                    $this->ensureColumnExists('agency_businesses', 'flyer_template', "VARCHAR(100) DEFAULT 'normal'");
                    $this->ensureColumnExists('agency_businesses', 'flyer_show_name', "TINYINT(1) DEFAULT 1");
                    $this->ensureColumnExists('agency_businesses', 'flyer_custom_name', "VARCHAR(255) DEFAULT NULL");
                    $this->ensureColumnExists('agency_businesses', 'flyer_offer_text', "VARCHAR(255) DEFAULT NULL");
                    $this->ensureColumnExists('agency_businesses', 'flyer_qr_size', "INT DEFAULT 120");
                    $this->ensureColumnExists('agency_businesses', 'flyer_padding', "INT DEFAULT 15");
                    $this->ensureColumnExists('agency_businesses', 'flyer_font_scale', "DECIMAL(3,2) DEFAULT 1.00");
                }

                // Feature 4: Remember tokens table for persistent login
                $rememberTokensCheck = $this->pdo->query("SHOW TABLES LIKE 'remember_tokens'")->fetch();
                if (!$rememberTokensCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `remember_tokens` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `token` VARCHAR(255) NOT NULL UNIQUE,
                        `expires_at` DATETIME NOT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX `idx_token` (`token`),
                        INDEX `idx_user_id` (`user_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Feature 2: Plan upgrade requests table
                $upgradeRequestsCheck = $this->pdo->query("SHOW TABLES LIKE 'plan_upgrade_requests'")->fetch();
                if (!$upgradeRequestsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `plan_upgrade_requests` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `requested_plan` VARCHAR(100) NOT NULL,
                        `request_status` ENUM('pending','approved','rejected') DEFAULT 'pending',
                        `admin_note` TEXT DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        INDEX `idx_user_id` (`user_id`),
                        INDEX `idx_status` (`request_status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Feature: Physical QR orders table
                $physicalQrOrdersCheck = $this->pdo->query("SHOW TABLES LIKE 'physical_qr_orders'")->fetch();
                if (!$physicalQrOrdersCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `physical_qr_orders` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `customer_name` VARCHAR(255) NOT NULL,
                        `mobile_number` VARCHAR(50) NOT NULL,
                        `delivery_address` TEXT NOT NULL,
                        `product_name` VARCHAR(255) NOT NULL,
                        `product_type` VARCHAR(100) NOT NULL,
                        `quantity` INT NOT NULL DEFAULT 1,
                        `product_price` DECIMAL(10, 2) NOT NULL,
                        `total_amount` DECIMAL(10, 2) NOT NULL,
                        `payment_status` VARCHAR(50) NOT NULL DEFAULT 'Payment Pending',
                        `transaction_number` VARCHAR(255) DEFAULT NULL,
                        `order_status` VARCHAR(50) NOT NULL DEFAULT 'Payment Pending',
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `payment_date` DATETIME DEFAULT NULL,
                        `admin_notes` TEXT DEFAULT NULL,
                        `shop_name` VARCHAR(255) DEFAULT NULL,
                        `business_name` VARCHAR(255) DEFAULT NULL,
                        `address_line` TEXT DEFAULT NULL,
                        `landmark` VARCHAR(255) DEFAULT NULL,
                        `city` VARCHAR(255) DEFAULT NULL,
                        `state` VARCHAR(255) DEFAULT NULL,
                        `pin_code` VARCHAR(20) DEFAULT NULL,
                        CONSTRAINT `fk_physical_qr_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $physicalCols = $this->pdo->query("SHOW COLUMNS FROM physical_qr_orders")->fetchAll(\PDO::FETCH_COLUMN);
                    if (!in_array('admin_notes', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `admin_notes` TEXT DEFAULT NULL");
                    }
                    if (!in_array('shop_name', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `shop_name` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('business_name', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `business_name` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('address_line', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `address_line` TEXT DEFAULT NULL");
                    }
                    if (!in_array('landmark', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `landmark` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('city', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `city` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('state', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `state` VARCHAR(255) DEFAULT NULL");
                    }
                    if (!in_array('pin_code', $physicalCols)) {
                        $this->pdo->exec("ALTER TABLE physical_qr_orders ADD COLUMN `pin_code` VARCHAR(20) DEFAULT NULL");
                    }
                    // Auto-update setting value for plan_agency_name
                    $this->pdo->exec("UPDATE app_settings SET setting_value = 'Multi-Business Plan' WHERE setting_key = 'plan_agency_name' AND setting_value = 'Agency Plan'");
                }

                // Feature: Payment transactions table
                $paymentsCheck = $this->pdo->query("SHOW TABLES LIKE 'payments'")->fetch();
                if (!$paymentsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `order_id` VARCHAR(100) NOT NULL UNIQUE,
                        `user_id` INT NOT NULL,
                        `plan` VARCHAR(50) NOT NULL,
                        `amount` DECIMAL(10,2) NOT NULL,
                        `currency` VARCHAR(10) DEFAULT 'INR',
                        `payment_url` TEXT DEFAULT NULL,
                        `status` ENUM('pending','completed','failed','cancelled') DEFAULT 'pending',
                        `utr` VARCHAR(100) DEFAULT NULL,
                        `gateway` VARCHAR(50) DEFAULT 'webpresspay',
                        `raw_response` TEXT DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        INDEX `idx_user_id` (`user_id`),
                        INDEX `idx_status` (`status`),
                        INDEX `idx_order_id` (`order_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // OTP Logins and Password Resets table
                $otpLoginsCheck = $this->pdo->query("SHOW TABLES LIKE 'otp_logins'")->fetch();
                if (!$otpLoginsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `otp_logins` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `email` VARCHAR(255) NOT NULL,
                        `otp_code` VARCHAR(10) NOT NULL,
                        `attempts` INT DEFAULT 0,
                        `resend_count` INT DEFAULT 0,
                        `last_sent_at` DATETIME NOT NULL,
                        `expires_at` DATETIME NOT NULL,
                        `is_used` TINYINT(1) DEFAULT 0,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX `idx_otp_email` (`email`),
                        INDEX `idx_otp_code` (`otp_code`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Brute-force Login Attempts tracking table
                $loginAttemptsCheck = $this->pdo->query("SHOW TABLES LIKE 'login_attempts'")->fetch();
                if (!$loginAttemptsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `login_attempts` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `ip_address` VARCHAR(45) NOT NULL,
                        `identifier` VARCHAR(191) NOT NULL,
                        `attempts` INT DEFAULT 1,
                        `last_attempt` DATETIME NOT NULL,
                        `locked_until` DATETIME DEFAULT NULL,
                        `is_admin` TINYINT(1) DEFAULT 0,
                        INDEX `idx_login_ip_ident` (`ip_address`, `identifier`),
                        INDEX `idx_login_locked` (`locked_until`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Seed / upgrade modern SaaS default mail templates
                require_once __DIR__ . '/../mail/mail_templates_data.php';
                $requiredTemplates = MailTemplatesData::getDefaultTemplates();

                // Query and insert/update templates
                $stmtSelect = $this->pdo->prepare("SELECT template_type FROM mail_templates WHERE template_type = :template_type");
                $stmtInsert = $this->pdo->prepare("INSERT INTO mail_templates (template_type, subject, body_html, description, variables) VALUES (:template_type, :subject, :body_html, :description, :variables)");
                $stmtUpdate = $this->pdo->prepare("UPDATE mail_templates SET subject = :subject, body_html = :body_html, description = :description, variables = :variables WHERE template_type = :template_type");
                
                foreach ($requiredTemplates as $type => $tmpl) {
                    $stmtSelect->execute(['template_type' => $type]);
                    $params = [
                        'template_type' => $type,
                        'subject' => $tmpl['subject'],
                        'body_html' => $tmpl['body_html'] ?? $tmpl['body'] ?? '',
                        'description' => $tmpl['description'] ?? '',
                        'variables' => $tmpl['variables'] ?? ''
                    ];
                    if (!$stmtSelect->fetch()) {
                        $stmtInsert->execute($params);
    
                        // Automatically upgrade existing templates to modern layout
                        $stmtUpdate->execute($params);
                    }
                }

                // Feature 5: Seed WhatsApp support settings defaults
                $waCheck = $this->pdo->prepare("INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)");
                $waCheck->execute(['whatsapp_support_number', '']);
                $waCheck->execute(['whatsapp_support_enabled', '0']);
                $waCheck->execute(['whatsapp_support_message', 'Hi! I need help with Reviqx AI.']);
                $waCheck->execute(['physical_qr_price', '499']);
                $waCheck->execute(['physical_qr_whatsapp', '']);

                // Feature 13: Seed Firebase phone auth configuration settings
                $waCheck->execute(['firebase_api_key', '']);
                $waCheck->execute(['firebase_auth_domain', '']);
                $waCheck->execute(['firebase_project_id', '']);
                $waCheck->execute(['firebase_app_id', '']);

                // Feature 15: Seed plan pricing and details settings
                $waCheck->execute(['plan_monthly_name', 'Monthly Plan']);
                $waCheck->execute(['plan_monthly_price', '499']);
                $waCheck->execute(['plan_yearly_name', 'Yearly Plan']);
                $waCheck->execute(['plan_yearly_price', '1999']);
                $waCheck->execute(['plan_pro_monthly_name', 'Pro Monthly Plan']);
                // Pro prices are configured by the administrator. Missing periods stay unavailable.
                $waCheck->execute(['plan_pro_yearly_name', 'Pro Yearly Plan']);
                $waCheck->execute(['plan_agency_name', 'Multi-Business Plan']);
                $waCheck->execute(['plan_agency_price', '4999']);
                $waCheck->execute(['payment_upi_id', '']);
                $waCheck->execute(['payment_qr_code', '']);
                $waCheck->execute(['payment_instructions', 'Please complete the payment to the UPI ID or scan the QR code above. Once payment is completed, enter the UTR / Transaction Reference Number below. Our team will verify and activate your plan within 1-2 hours.']);

                // Referral Program Default Settings (20% commission, ₹1000 minimum withdrawal, 48 hours window)
                $waCheck->execute(['referral_commission_rate', '20']);
                $waCheck->execute(['referral_min_withdrawal', '1000']);
                $waCheck->execute(['referral_tracking_window_hours', '48']);

                // Auto-sync 20% referral commission in existing databases if previously set to 40
                try {
                    $this->pdo->exec("UPDATE app_settings SET setting_value = '20' WHERE setting_key = 'referral_commission_rate' AND setting_value = '40'");
                } catch (Exception $e) {}

                // Referral Clicks Table
                $refClicksCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_clicks'")->fetch();
                if (!$refClicksCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_clicks` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `referral_code` VARCHAR(50) NOT NULL,
                        `referrer_user_id` INT DEFAULT NULL,
                        `ip_address` VARCHAR(45) DEFAULT NULL,
                        `user_agent` TEXT DEFAULT NULL,
                        `clicked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX `idx_ref_clicks_code` (`referral_code`),
                        INDEX `idx_ref_clicks_referrer` (`referrer_user_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Referral Commissions Table (Stores 40% of plan price at time of purchase)
                $refCommCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_commissions'")->fetch();
                if (!$refCommCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_commissions` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `referrer_user_id` INT NOT NULL,
                        `referred_user_id` INT NOT NULL,
                        `order_id` VARCHAR(100) DEFAULT NULL,
                        `plan_name` VARCHAR(100) NOT NULL,
                        `plan_price` DECIMAL(10, 2) NOT NULL,
                        `commission_rate` DECIMAL(5, 2) NOT NULL DEFAULT 40.00,
                        `commission_amount` DECIMAL(10, 2) NOT NULL,
                        `status` ENUM('credited', 'paid', 'cancelled') DEFAULT 'credited',
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX `idx_ref_comm_referrer` (`referrer_user_id`),
                        INDEX `idx_ref_comm_referred` (`referred_user_id`),
                        INDEX `idx_ref_comm_order` (`order_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Referral Payout Details (UPI and Bank details for withdrawal)
                $refPayoutCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_payout_details'")->fetch();
                if (!$refPayoutCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_payout_details` (
                        `user_id` INT PRIMARY KEY,
                        `full_name` VARCHAR(255) DEFAULT NULL,
                        `upi_id` VARCHAR(100) DEFAULT NULL,
                        `bank_name` VARCHAR(255) DEFAULT NULL,
                        `account_number` VARCHAR(100) DEFAULT NULL,
                        `ifsc_code` VARCHAR(50) DEFAULT NULL,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        CONSTRAINT `fk_payout_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Referral Withdrawals Table (₹1000 minimum limit)
                $refWithCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_withdrawals'")->fetch();
                if (!$refWithCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_withdrawals` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `amount` DECIMAL(10, 2) NOT NULL,
                        `payout_method` VARCHAR(50) NOT NULL,
                        `payout_details` TEXT NOT NULL,
                        `status` ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
                        `admin_notes` TEXT DEFAULT NULL,
                        `requested_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `processed_at` DATETIME DEFAULT NULL,
                        INDEX `idx_with_user` (`user_id`),
                        INDEX `idx_with_status` (`status`),
                        CONSTRAINT `fk_withdrawal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // ── SEPARATE REFERRAL PROGRAM TABLES ──
                // Dedicated referral partners table (kept completely separate from normal business users)
                $refPartnersCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_partners'")->fetch();
                if (!$refPartnersCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_partners` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(255) NOT NULL,
                        `email` VARCHAR(255) NOT NULL,
                        `password` VARCHAR(255) NOT NULL,
                        `phone` VARCHAR(50) DEFAULT NULL,
                        `referral_code` VARCHAR(50) NOT NULL,
                        `status` VARCHAR(50) DEFAULT 'active',
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `last_login_at` DATETIME DEFAULT NULL,
                        UNIQUE KEY `uq_ref_partner_email` (`email`),
                        UNIQUE KEY `uq_ref_partner_code` (`referral_code`),
                        INDEX `idx_ref_partner_code` (`referral_code`),
                        INDEX `idx_ref_partner_email` (`email`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Dedicated Referral Partner Payout Details (UPI / Bank Account)
                $refPartPayoutCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_partner_payout_details'")->fetch();
                if (!$refPartPayoutCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_partner_payout_details` (
                        `partner_id` INT PRIMARY KEY,
                        `full_name` VARCHAR(255) DEFAULT NULL,
                        `upi_id` VARCHAR(100) DEFAULT NULL,
                        `bank_name` VARCHAR(255) DEFAULT NULL,
                        `account_number` VARCHAR(100) DEFAULT NULL,
                        `ifsc_code` VARCHAR(50) DEFAULT NULL,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        CONSTRAINT `fk_payout_partner` FOREIGN KEY (`partner_id`) REFERENCES `referral_partners` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Dedicated Referral Partner Withdrawals
                $refPartWithCheck = $this->pdo->query("SHOW TABLES LIKE 'referral_partner_withdrawals'")->fetch();
                if (!$refPartWithCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `referral_partner_withdrawals` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `partner_id` INT NOT NULL,
                        `amount` DECIMAL(10, 2) NOT NULL,
                        `payout_method` VARCHAR(50) NOT NULL,
                        `payout_details` TEXT NOT NULL,
                        `status` ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
                        `admin_notes` TEXT DEFAULT NULL,
                        `requested_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `processed_at` DATETIME DEFAULT NULL,
                        INDEX `idx_with_partner` (`partner_id`),
                        INDEX `idx_with_partner_status` (`status`),
                        CONSTRAINT `fk_withdrawal_partner` FOREIGN KEY (`partner_id`) REFERENCES `referral_partners` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Add partner_id to referral_commissions and referral_clicks
                $this->ensureColumnExists('referral_commissions', 'partner_id', "INT DEFAULT NULL");
                $this->ensureColumnExists('referral_clicks', 'partner_id', "INT DEFAULT NULL");

                // Ensure referrer_user_id in referral_commissions can be NULL for partner-attributed commissions
                try {
                    $this->pdo->exec("ALTER TABLE `referral_commissions` MODIFY `referrer_user_id` INT DEFAULT NULL");
                } catch (Exception $alterEx) {}

                // Separate Datatable for Advanced Export System: export_leads
                // Preserves leads even if users or businesses are deleted from panel
                $leadsCheck = $this->pdo->query("SHOW TABLES LIKE 'export_leads'")->fetch();
                if (!$leadsCheck) {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS `export_leads` (
                        `id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT DEFAULT NULL,
                        `user_name` VARCHAR(255) DEFAULT NULL,
                        `user_email` VARCHAR(255) DEFAULT NULL,
                        `user_phone` VARCHAR(50) DEFAULT NULL,
                        `account_status` VARCHAR(50) DEFAULT 'active',
                        `registration_date` DATETIME DEFAULT NULL,
                        `last_login_date` DATETIME DEFAULT NULL,
                        `current_plan` VARCHAR(100) DEFAULT 'Free Trial',
                        `plan_expiry_date` DATETIME DEFAULT NULL,
                        `business_id` VARCHAR(255) DEFAULT NULL,
                        `business_name` VARCHAR(255) DEFAULT NULL,
                        `business_website` VARCHAR(255) DEFAULT NULL,
                        `business_address` TEXT DEFAULT NULL,
                        `business_phone` VARCHAR(100) DEFAULT NULL,
                        `google_connected` TINYINT(1) DEFAULT 0,
                        `connected_business_date` DATETIME DEFAULT NULL,
                        `referred_by_code` VARCHAR(50) DEFAULT NULL,
                        `is_deleted_account` TINYINT(1) DEFAULT 0,
                        `deleted_at` DATETIME DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        UNIQUE KEY `uq_export_user_biz` (`user_id`, `business_id`),
                        INDEX `idx_lead_email` (`user_email`),
                        INDEX `idx_lead_uid` (`user_id`),
                        INDEX `idx_lead_reg` (`registration_date`),
                        INDEX `idx_lead_plan` (`current_plan`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }

                // Auto-generate 5-digit referral code for any existing user who doesn't have one
                try {
                    $usersWithoutCode = $this->pdo->query("SELECT id, email, name FROM users WHERE (referral_code IS NULL OR referral_code = '') AND role != 'admin'")->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($usersWithoutCode)) {
                        $codeStmt = $this->pdo->prepare("UPDATE users SET referral_code = :code WHERE id = :id");
                        foreach ($usersWithoutCode as $uRow) {
                            $code = $this->generateUniqueReferralCode($uRow['email'] ?? $uRow['name'] ?? '');
                            $codeStmt->execute(['code' => $code, 'id' => (int)$uRow['id']]);
                        }
                    }
                } catch (Exception $e) {}

                // Initial sync to export_leads from existing users and businesses if table is empty
                try {
                    $leadsCount = (int)$this->pdo->query("SELECT COUNT(*) FROM export_leads")->fetchColumn();
                    if ($leadsCount === 0) {
                        $this->pdo->exec("
                            INSERT IGNORE INTO export_leads (
                                user_id, user_name, user_email, user_phone, account_status,
                                registration_date, last_login_date, current_plan, plan_expiry_date,
                                business_id, business_name, business_website, business_address, business_phone,
                                google_connected, connected_business_date, referred_by_code
                            )
                            SELECT 
                                u.id, u.name, u.email, u.phone, u.status,
                                u.created_at, u.last_login_at, u.payment_plan, u.plan_expires_at,
                                b.place_id, b.business_name, b.website, b.address, b.phone,
                                b.google_connected, b.created_at, u.referred_by_code
                            FROM users u
                            LEFT JOIN businesses b ON u.id = b.owner_id
                            WHERE u.role != 'admin'
                        ");
                    }
                } catch (Exception $e) {}

                // Schema 40: Payments coupon and referral columns
                $this->ensurePaymentsTableExists();
                $this->ensureColumnExists('payments', 'customer_name', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('payments', 'customer_email', "VARCHAR(255) DEFAULT NULL");
                $this->ensureColumnExists('payments', 'customer_phone', "VARCHAR(50) DEFAULT NULL");
                $this->ensureColumnExists('payments', 'coupon_code', "VARCHAR(50) DEFAULT NULL");
                $this->ensureColumnExists('payments', 'discount_amount', "DECIMAL(10, 2) DEFAULT 0.00");
                $this->ensureColumnExists('payments', 'referral_code', "VARCHAR(50) DEFAULT NULL");

                // Schema 41: Performance composite indexes & uniqueness constraints
                $this->ensureIndexExists('analytics_events', 'idx_ae_place_event', '`place_id`, `event_type`');
                $this->ensureIndexExists('analytics_events', 'idx_ae_place_created', '`place_id`, `created_at`');
                $this->ensureIndexExists('feedback', 'idx_fb_place_created', '`place_id`, `created_at`');
                $this->ensureIndexExists('reviews', 'idx_rev_place_date', '`place_id`, `review_date`');
                $this->ensureIndexExists('businesses', 'idx_biz_owner', '`owner_id`');
                $this->ensureIndexExists('referral_commissions', 'uq_ref_comm_order', '`order_id`', true);

                // Schema 45: High-speed telemetry, conversion & analytics indexing (resolves slow queries)
                $this->ensureIndexExists('analytics_events', 'idx_ae_event_created', '`event_type`, `created_at`');
                $this->ensureIndexExists('analytics_events', 'idx_ae_created', '`created_at`');
                $this->ensureIndexExists('selected_reviews', 'idx_sr_created_at', '`created_at`');
                $this->ensureIndexExists('selected_reviews', 'idx_sr_place_created', '`place_id`, `created_at`');
                $this->ensureIndexExists('users', 'idx_users_role_status', '`role`, `status`');
                $this->ensureIndexExists('users', 'idx_users_payment_plan', '`payment_plan`');
                $this->ensureIndexExists('users', 'idx_users_created_at', '`created_at`');
                $this->ensureIndexExists('payments', 'idx_pay_status_created', '`status`, `created_at`');
                $this->ensureIndexExists('payments', 'idx_pay_user_status', '`user_id`, `status`');

                // Schema 48: reversible store archiving and efficient store directory filters.
                $this->ensureColumnExists('businesses', 'archived_at', "DATETIME DEFAULT NULL");
                $this->ensureIndexExists('businesses', 'idx_biz_created_at', '`created_at`');
                $this->ensureIndexExists('businesses', 'idx_biz_owner_created', '`owner_id`, `created_at`');
                $this->ensureIndexExists('users', 'idx_users_plan_expiry', '`plan_status`, `plan_expires_at`');
                $this->ensureIndexExists('payments', 'idx_pay_user_created', '`user_id`, `created_at`');

                require_once __DIR__ . '/../coupons/CouponService.php';
                CouponService::install($this->pdo);
                require_once __DIR__ . '/../business/AdminStore.php';
                AdminStore::install($this->pdo);

                // Write/update the schema version in database settings
                $stmtVersion = $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES ('schema_version', :version) ON DUPLICATE KEY UPDATE setting_value = :version2");
                $stmtVersion->execute(['version' => $currentSchemaVersion, 'version2' => $currentSchemaVersion]);
            }
        } catch (Exception $ex) {
            // Log schema import exceptions
            error_log("Failed to seed database schema: " . $ex->getMessage());
        }
    }

    // --- Referral Code Generator (Alphanumeric based on email/username + 2-3 numbers) ---

    public function generateUniqueReferralCode($seed = '') {
        $prefix = '';
        if (!empty($seed)) {
            $parts = explode('@', (string)$seed);
            $rawPrefix = preg_replace('/[^a-zA-Z]/', '', $parts[0]);
            if (strlen($rawPrefix) >= 3) {
                $prefix = strtoupper(substr($rawPrefix, 0, 6));
            }
        }
        if (empty($prefix)) {
            $prefix = 'REF';
        }

        $maxAttempts = 100;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $suffix = (string)rand(1000, 99999);
            $code = $prefix . $suffix;
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE referral_code = :code LIMIT 1");
            $stmt->execute(['code' => $code]);
            if (!$stmt->fetch()) {
                return $code;
            }
        }
        return $prefix . strtoupper(bin2hex(random_bytes(3)));
    }

    // --- User Operations ---

    public function getUserById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getUserByEmail($email) {
        $cleanEmail = strtolower(trim((string)$email));
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE LOWER(TRIM(email)) = :email LIMIT 1");
        $stmt->execute(['email' => $cleanEmail]);
        return $stmt->fetch();
    }

    public function createUser($email, $passwordHash, $role, $name, $phone = null, $phoneVerified = 0) {
        $email = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($email);
        if ($existing) {
            throw new \Exception('An account with this email already exists. Please log in instead.');
        }

        $referralCode = $this->generateUniqueReferralCode($email ?: $name);
        
        // Check for referral tracking (cookie or session)
        $refByCode = null;
        $refUserId = null;
        $refClickTime = null;
        
        $candidateCode = $_COOKIE['rf_ref_code'] ?? ($_SESSION['ref_code'] ?? null);
        if (!empty($candidateCode)) {
            $candidateCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($candidateCode));
            $partner = $this->getReferralPartnerByCode($candidateCode);
            if ($partner) {
                $refByCode = $candidateCode;
                $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
            } else {
                $refUser = $this->getUserByReferralCode($candidateCode);
                if ($refUser) {
                    $refByCode = $candidateCode;
                    $refUserId = (int)$refUser['id'];
                    $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
                }
            }
        }

        // New business accounts require a paid subscription.
        $stmt = $this->pdo->prepare("INSERT INTO users (email, password, role, name, phone, phone_verified, status, payment_plan, plan_status, plan_expires_at, last_login_at, referral_code, referred_by_code, referrer_user_id, referral_click_time) 
            VALUES (:email, :password, :role, :name, :phone, :phone_verified, 'active', :payment_plan, :plan_status, NULL, NOW(), :referral_code, :referred_by_code, :referrer_user_id, :referral_click_time)");
        
        try {
            $stmt->execute([
                'email' => $email,
                'password' => $passwordHash,
                'role' => $role,
                'name' => $name,
                'phone' => $phone,
                'phone_verified' => (int)$phoneVerified,
                'payment_plan' => $role === 'admin' ? 'Agency' : 'Unpaid',
                'plan_status' => $role === 'admin' ? 'active' : 'inactive',
                'referral_code' => $referralCode,
                'referred_by_code' => $refByCode,
                'referrer_user_id' => $refUserId,
                'referral_click_time' => $refClickTime
            ]);
            $newId = (int)$this->pdo->lastInsertId();

            if ($newId) {
                try {
                    $this->syncExportLead($newId);
                } catch (\Throwable $leadEx) {
                    write_debug_log('LeadSync Error', 'Failed to sync lead on createUser: ' . $leadEx->getMessage());
                }
            }
            return $newId;
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062') !== false || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'email') !== false || strpos($e->getMessage(), 'key \'email\'') !== false) {
                    throw new \Exception('An account with this email already exists. Please log in instead.');
                }
                // Collision on referral code: retry with random suffix
                $referralCode = $this->generateUniqueReferralCode($email . bin2hex(random_bytes(3)));
                $stmt->execute([
                    'email' => $email,
                    'password' => $passwordHash,
                    'role' => $role,
                    'name' => $name,
                    'phone' => $phone,
                    'phone_verified' => (int)$phoneVerified,
                    'payment_plan' => $role === 'admin' ? 'Agency' : 'Unpaid',
                    'plan_status' => $role === 'admin' ? 'active' : 'inactive',
                    'referral_code' => $referralCode,
                    'referred_by_code' => $refByCode,
                    'referrer_user_id' => $refUserId,
                    'referral_click_time' => $refClickTime
                ]);
                $newId = (int)$this->pdo->lastInsertId();
                if ($newId) {
                    try {
                        $this->syncExportLead($newId);
                    } catch (\Throwable $leadEx) {}
                }
                return $newId;
            }
            throw $e;
        }
    }

    public function createAgencyUser($email, $passwordHash, $name, $company = '', $phone = '', $trialHours = 48) {
        $email = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($email);
        if ($existing) {
            throw new \Exception('An account with this email already exists. Please log in instead.');
        }

        $referralCode = $this->generateUniqueReferralCode($email ?: $name);
        
        // Check for referral tracking (cookie or session)
        $refByCode = null;
        $refUserId = null;
        $refClickTime = null;
        
        $candidateCode = $_COOKIE['rf_ref_code'] ?? ($_SESSION['ref_code'] ?? null);
        if (!empty($candidateCode)) {
            $candidateCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($candidateCode));
            $partner = $this->getReferralPartnerByCode($candidateCode);
            if ($partner) {
                $refByCode = $candidateCode;
                $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
            } else {
                $refUser = $this->getUserByReferralCode($candidateCode);
                if ($refUser) {
                    $refByCode = $candidateCode;
                    $refUserId = (int)$refUser['id'];
                    $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
                }
            }
        }

        // 48-hour Free Trial setup with automatic active approval
        $limit10 = (int)$this->getAppSetting('plan_agency_10_limit', 10);

        $stmt = $this->pdo->prepare(
            "INSERT INTO users (email, password, role, name, phone, phone_verified, status, payment_plan, plan_status, plan_expires_at, last_login_at, max_businesses, referral_code, referred_by_code, referrer_user_id, referral_click_time)
             VALUES (:email, :password, 'business', :name, :phone, 1, 'active', 'Agency', 'active', DATE_ADD(NOW(), INTERVAL :trial_hours HOUR), NOW(), :max_businesses, :referral_code, :referred_by_code, :referrer_user_id, :referral_click_time)"
        );

        try {
            $stmt->execute([
                'email'               => $email,
                'password'            => $passwordHash,
                'name'                => $name,
                'phone'               => $phone,
                'trial_hours'         => (int)$trialHours,
                'max_businesses'      => $limit10,
                'referral_code'       => $referralCode,
                'referred_by_code'    => $refByCode,
                'referrer_user_id'    => $refUserId,
                'referral_click_time' => $refClickTime
            ]);
            $userId = (int)$this->pdo->lastInsertId();

            // Persist extra metadata in agency_settings table
            if ($userId) {
                try {
                    $this->pdo->prepare(
                        "INSERT INTO agency_settings (owner_id, user_id, company_name, contact_phone, max_businesses)
                         VALUES (:uid, :uid2, :company, :phone, :max_biz)
                         ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), contact_phone = VALUES(contact_phone), max_businesses = VALUES(max_businesses)"
                    )->execute([
                        'uid'      => $userId,
                        'uid2'     => $userId,
                        'company'  => $company,
                        'phone'    => $phone,
                        'max_biz'  => $limit10
                    ]);
                } catch (\Throwable $e) {
                    write_debug_log('AgencySettings Error', 'Failed to save agency settings: ' . $e->getMessage());
                }
                try {
                    $this->syncExportLead($userId);
                } catch (\Throwable $leadEx) {
                    write_debug_log('LeadSync Error', 'Failed to sync agency lead: ' . $leadEx->getMessage());
                }
            }
            return $userId;
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062') !== false || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'email') !== false || strpos($e->getMessage(), 'key \'email\'') !== false) {
                    throw new \Exception('An account with this email already exists. Please log in instead.');
                }
                // Collision on referral code: retry with random bytes
                $referralCode = $this->generateUniqueReferralCode($email . bin2hex(random_bytes(3)));
                $stmt->execute([
                    'email'               => $email,
                    'password'            => $passwordHash,
                    'name'                => $name,
                    'phone'               => $phone,
                    'trial_hours'         => (int)$trialHours,
                    'max_businesses'      => $limit10,
                    'referral_code'       => $referralCode,
                    'referred_by_code'    => $refByCode,
                    'referrer_user_id'    => $refUserId,
                    'referral_click_time' => $refClickTime
                ]);
                $userId = (int)$this->pdo->lastInsertId();
                if ($userId) {
                    try {
                        $this->pdo->prepare(
                            "INSERT INTO agency_settings (owner_id, user_id, company_name, contact_phone, max_businesses)
                             VALUES (:uid, :uid2, :company, :phone, :max_biz)
                             ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), contact_phone = VALUES(contact_phone), max_businesses = VALUES(max_businesses)"
                        )->execute([
                            'uid'      => $userId,
                            'uid2'     => $userId,
                            'company'  => $company,
                            'phone'    => $phone,
                            'max_biz'  => $limit10
                        ]);
                    } catch (\Throwable $e) {}
                    try {
                        $this->syncExportLead($userId);
                    } catch (\Throwable $leadEx) {}
                }
                return $userId;
            }
            throw $e;
        }
    }

    public function createPendingUser($email, $passwordHash, $name, $company = '', $phone = '') {
        $email = strtolower(trim((string)$email));
        // Automatically approve with 48-hour free trial
        return $this->createAgencyUser($email, $passwordHash, $name, $company, $phone, 48);
    }


    public function getAllUsers() {
        $stmt = $this->pdo->query("SELECT id, email, role, name, status, phone, payment_plan, plan_status, plan_expires_at, onboarding_completed, referral_code, referred_by_code, referrer_user_id, created_at, last_login_at FROM users ORDER BY (CASE WHEN role = 'admin' THEN 1 ELSE 0 END) ASC, created_at DESC");
        return $stmt->fetchAll();
    }

    /**
     * Optimized single-query joined user & business fetch to completely eliminate N+1 queries on user listings.
     * Uses GROUP BY to ensure each user is returned strictly once even if they own multiple businesses (e.g. Agency accounts).
     */
    public function getAllUsersWithBusinesses() {
        $sql = "SELECT u.id, u.email, u.role, u.name, u.status, u.phone, u.payment_plan, 
                       u.plan_status, u.plan_expires_at, u.onboarding_completed, 
                       u.referral_code, u.referred_by_code, u.referrer_user_id, 
                       u.created_at, u.last_login_at,
                       MAX(b.place_id) as business_place_id, 
                       MAX(b.business_name) as business_name,
                       COUNT(b.id) as business_count
                FROM users u 
                LEFT JOIN businesses b ON u.id = b.owner_id 
                GROUP BY u.id, u.email, u.role, u.name, u.status, u.phone, u.payment_plan, 
                         u.plan_status, u.plan_expires_at, u.onboarding_completed, 
                         u.referral_code, u.referred_by_code, u.referrer_user_id, 
                         u.created_at, u.last_login_at
                ORDER BY (CASE WHEN u.role = 'admin' THEN 1 ELSE 0 END) ASC, u.created_at DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Batch fetch analytics metrics across multiple place_ids in 2 queries, eliminating N+1 metric loops.
     */
    public function getBatchMetricsByPlaceIds(array $placeIds) {
        $result = [];
        $cleanPlaceIds = array_values(array_unique(array_filter(array_map('trim', $placeIds))));
        if (empty($cleanPlaceIds)) return $result;

        foreach ($cleanPlaceIds as $pId) {
            $result[$pId] = [
                'clicks' => 0, 'redirects' => 0, 'generations' => 0,
                'selections' => 0, 'copies' => 0, 'feedbacks' => 0,
                'qr_scans' => 0, 'conversion_rate' => 0.0
            ];
        }

        $placeholders = implode(',', array_fill(0, count($cleanPlaceIds), '?'));
        
        try {
            $sql = "SELECT place_id, event_type, COUNT(*) as cnt 
                    FROM analytics_events 
                    WHERE place_id IN ($placeholders) 
                    GROUP BY place_id, event_type";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($cleanPlaceIds);
            while ($row = $stmt->fetch()) {
                $pId = $row['place_id'];
                $evt = $row['event_type'];
                $cnt = (int)$row['cnt'];
                if (!isset($result[$pId])) continue;
                switch ($evt) {
                    case 'click': $result[$pId]['clicks'] = $cnt; break;
                    case 'redirect': $result[$pId]['redirects'] = $cnt; break;
                    case 'generate_review': $result[$pId]['generations'] = $cnt; break;
                    case 'select_review': $result[$pId]['selections'] = $cnt; break;
                    case 'copy_review': $result[$pId]['copies'] = $cnt; break;
                    case 'submit_feedback': $result[$pId]['feedbacks'] = $cnt; break;
                    case 'qr_scan': $result[$pId]['qr_scans'] = $cnt; break;
                }
            }

            // Cross-reference selected_reviews
            $sqlSr = "SELECT place_id, COUNT(*) as cnt FROM selected_reviews WHERE place_id IN ($placeholders) GROUP BY place_id";
            $stmtSr = $this->pdo->prepare($sqlSr);
            $stmtSr->execute($cleanPlaceIds);
            while ($row = $stmtSr->fetch()) {
                $pId = $row['place_id'];
                if (isset($result[$pId])) {
                    $cnt = (int)$row['cnt'];
                    if ($cnt > $result[$pId]['selections']) {
                        $result[$pId]['selections'] = $cnt;
                    }
                }
            }

            foreach ($result as $pId => &$m) {
                $effectiveSubmissions = max($m['redirects'], $m['selections']);
                $m['redirects'] = $effectiveSubmissions;
                if ($m['clicks'] > 0) {
                    $m['conversion_rate'] = round(($m['redirects'] / $m['clicks']) * 100, 1);
                }
            }
            unset($m);
        } catch (Exception $e) {}

        return $result;
    }

    public function getUnonboardedUsers($limit = null) {
        $sql = "SELECT u.id, u.name, u.email, u.phone, u.payment_plan, u.plan_status, u.status, u.created_at, u.last_login_at
                FROM users u 
                LEFT JOIN businesses b ON u.id = b.owner_id 
                WHERE u.role != 'admin' 
                  AND (u.onboarding_completed = 0 OR u.onboarding_completed IS NULL) 
                  AND b.id IS NULL
                ORDER BY u.created_at DESC";
        if ($limit !== null && (int)$limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getUnonboardedUsersCount() {
        $sql = "SELECT COUNT(*)
                FROM users u 
                LEFT JOIN businesses b ON u.id = b.owner_id 
                WHERE u.role != 'admin' 
                  AND (u.onboarding_completed = 0 OR u.onboarding_completed IS NULL) 
                  AND b.id IS NULL";
        return (int)$this->pdo->query($sql)->fetchColumn();
    }

    public function updateUserStatus($userId, $status) {
        // Security: Admin accounts cannot be suspended or deactivated
        $checkStmt = $this->pdo->prepare("SELECT role FROM users WHERE id = :id");
        $checkStmt->execute(['id' => $userId]);
        $targetRole = $checkStmt->fetchColumn();
        if ($targetRole === 'admin' && $status !== 'active') {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE users SET status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $userId]);
    }

    public function updateUserWelcomeSent($userId, $val) {
        $stmt = $this->pdo->prepare("UPDATE users SET welcome_email_sent = :val WHERE id = :id");
        return $stmt->execute(['val' => (int)$val, 'id' => $userId]);
    }

    public function updateUserReminderSent($userId, $val) {
        $stmt = $this->pdo->prepare("UPDATE users SET reminder_email_sent = :val WHERE id = :id");
        return $stmt->execute(['val' => (int)$val, 'id' => $userId]);
    }

    public function updateUserLastLogin($userId) {
        $stmt = $this->pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
        return $stmt->execute(['id' => $userId]);
    }

    public function updateUserOnboardingStatus($userId, $completed = 1) {
        $stmt = $this->pdo->prepare("UPDATE users SET onboarding_completed = :status WHERE id = :id");
        return $stmt->execute(['status' => (int)$completed, 'id' => (int)$userId]);
    }

    // --- Business Operations ---

    public function getBusinessByOwnerId($ownerId) {
        $activeBusinessId = (int)($_SESSION['active_business_id'] ?? 0);
        $currentUserId = (int)($_SESSION['user']['id'] ?? 0);
        if ($activeBusinessId > 0 && $currentUserId === (int)$ownerId) {
            $stmt = $this->pdo->prepare("SELECT * FROM businesses WHERE owner_id = :owner_id AND id = :business_id AND archived_at IS NULL");
            $stmt->execute(['owner_id' => $ownerId, 'business_id' => $activeBusinessId]);
            $active = $stmt->fetch();
            if ($active) return $active;
            unset($_SESSION['active_business_id']);
        }
        $stmt = $this->pdo->prepare("SELECT * FROM businesses WHERE owner_id = :owner_id AND archived_at IS NULL ORDER BY id ASC LIMIT 1");
        $stmt->execute(['owner_id' => $ownerId]);
        return $stmt->fetch();
    }

    public function getBusinessByPlaceId($placeId) {
        $stmt = $this->pdo->prepare("SELECT b.*, ab.review_link, ab.description as agency_description, ab.logo_path as agency_logo_path,
                                            ab.flyer_theme, ab.flyer_template, ab.flyer_show_name, ab.flyer_custom_name, 
                                            ab.flyer_offer_text, ab.flyer_qr_size, ab.flyer_padding, ab.flyer_font_scale 
                                     FROM businesses b 
                                     LEFT JOIN agency_businesses ab ON b.place_id = ab.place_id 
                                     WHERE b.place_id = :place_id");
        $stmt->execute(['place_id' => $placeId]);
        $row = $stmt->fetch();
        if ($row && !empty($row['agency_logo_path'])) {
            $row['logo_path'] = $row['agency_logo_path'];
        }
        return $row;
    }

    public function saveBusiness($ownerId, $businessName, $address, $placeId, $latitude, $longitude, $businessType, $monthlyCustomers, $discoverySource, $funnelLink, $qrCodePath) {
        $latitude = (isset($latitude) && is_numeric($latitude)) ? (float)$latitude : 0.0;
        $longitude = (isset($longitude) && is_numeric($longitude)) ? (float)$longitude : 0.0;
        $sql = "INSERT INTO businesses (owner_id, business_name, address, place_id, latitude, longitude, business_type, monthly_customers, discovery_source, funnel_link, qr_code_path) 
                VALUES (:owner_id, :business_name, :address, :place_id, :latitude, :longitude, :business_type, :monthly_customers, :discovery_source, :funnel_link, :qr_code_path)
                ON DUPLICATE KEY UPDATE 
                owner_id = VALUES(owner_id),
                business_name = VALUES(business_name),
                address = VALUES(address),
                latitude = VALUES(latitude),
                longitude = VALUES(longitude),
                business_type = VALUES(business_type),
                monthly_customers = VALUES(monthly_customers),
                discovery_source = VALUES(discovery_source),
                funnel_link = VALUES(funnel_link),
                qr_code_path = VALUES(qr_code_path)";
        
        $stmt = $this->pdo->prepare($sql);
        $res = $stmt->execute([
            'owner_id' => $ownerId,
            'business_name' => $businessName,
            'address' => $address,
            'place_id' => $placeId,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'business_type' => $businessType,
            'monthly_customers' => $monthlyCustomers,
            'discovery_source' => $discoverySource,
            'funnel_link' => $funnelLink,
            'qr_code_path' => $qrCodePath
        ]);

        if ($res) {
            $this->updateUserOnboardingStatus($ownerId, 1);
            if (isset($_SESSION['user']) && $_SESSION['user']['id'] == $ownerId) {
                $_SESSION['user']['onboarding_completed'] = 1;
            }
            $this->syncExportLead($ownerId);
        }
        return $res;
    }

    public function disconnectBusinessByOwnerId($ownerId) {
        $stmt = $this->pdo->prepare("DELETE FROM businesses WHERE owner_id = :owner_id");
        $res = $stmt->execute(['owner_id' => (int)$ownerId]);
        $this->updateUserOnboardingStatus($ownerId, 0);
        if (isset($_SESSION['user']) && $_SESSION['user']['id'] == $ownerId) {
            $_SESSION['user']['onboarding_completed'] = 0;
        }
        if ($res) {
            $this->syncExportLead($ownerId);
        }
        return $res;
    }

    public function updateBusiness($placeId, array $data, $ownerId = null) {
        $fields = [];
        $params = ['place_id' => $placeId];
        $cleanData = [];

        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$key);
            if ($cleanKey !== '' && $cleanKey !== 'place_id' && $cleanKey !== 'id' && $cleanKey !== 'owner_id') {
                $fields[] = "`{$cleanKey}` = :{$cleanKey}";
                $params[$cleanKey] = $value;
                $cleanData[$cleanKey] = $value;
            }
        }
        
        if (empty($fields)) return false;
        
        $sql = "UPDATE businesses SET " . implode(', ', $fields) . " WHERE place_id = :place_id";
        if ($ownerId !== null) {
            $sql .= " AND owner_id = :_rls_owner_id";
            $params['_rls_owner_id'] = (int)$ownerId;
        }
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S22' || strpos($e->getMessage(), 'Unknown column') !== false) {
                foreach ($cleanData as $key => $value) {
                    $colDef = ($key === 'description' || strpos($key, 'data') !== false || strpos($key, 'json') !== false || strpos($key, 'social') !== false || strpos($key, 'links') !== false) ? "LONGTEXT DEFAULT NULL" : "VARCHAR(255) DEFAULT NULL";
                    $this->ensureColumnExists('businesses', $key, $colDef);
                }
                $stmt = $this->pdo->prepare($sql);
                return $stmt->execute($params);
            }
            throw $e;
        }
    }

    /**
     * Saves full Google Maps Business Details JSON blob into gmb_data column.
     * This is the single-source store — populated once during onboarding,
     * refreshed only on explicit user request.
     */
    public function saveGmbData($placeId, array $gmbData) {
        $stmt = $this->pdo->prepare(
            "UPDATE businesses SET gmb_data = :gmb_data, gmb_data_updated_at = NOW() WHERE place_id = :place_id"
        );
        return $stmt->execute([
            'gmb_data' => json_encode($gmbData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'place_id' => $placeId
        ]);
    }

    /**
     * Updates a business record by owner ID. Used for refresh and settings updates.
     */
    public function updateBusinessByOwnerId($ownerId, array $data) {
        $fields = [];
        $params = ['owner_id' => $ownerId];
        $cleanData = [];

        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$key);
            if ($cleanKey !== '' && $cleanKey !== 'owner_id' && $cleanKey !== 'id') {
                $fields[] = "`{$cleanKey}` = :{$cleanKey}";
                $params[$cleanKey] = $value;
                $cleanData[$cleanKey] = $value;
            }
        }

        if (empty($fields)) return false;

        $sql = "UPDATE businesses SET " . implode(', ', $fields) . " WHERE owner_id = :owner_id";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S22' || strpos($e->getMessage(), 'Unknown column') !== false) {
                foreach ($cleanData as $key => $value) {
                    $colDef = ($key === 'description' || strpos($key, 'data') !== false || strpos($key, 'json') !== false || strpos($key, 'social') !== false || strpos($key, 'links') !== false) ? "LONGTEXT DEFAULT NULL" : "VARCHAR(255) DEFAULT NULL";
                    $this->ensureColumnExists('businesses', $key, $colDef);
                }
                $stmt = $this->pdo->prepare($sql);
                return $stmt->execute($params);
            }
            throw $e;
        }
    }



    public function getAllBusinesses() {
        $stmt = $this->pdo->query("SELECT b.*, u.email as owner_email, u.name as owner_name FROM businesses b JOIN users u ON b.owner_id = u.id ORDER BY b.created_at DESC");
        return $stmt->fetchAll();
    }

    // --- Feedback Operations ---

    public function saveFeedback($placeId, $rating, $message, $name = '', $contact = null) {
        $stmt = $this->pdo->prepare("INSERT INTO feedback (place_id, rating, message, name, contact) VALUES (:place_id, :rating, :message, :name, :contact)");
        $result = $stmt->execute([
            'place_id' => $placeId,
            'rating' => $rating,
            'message' => $message,
            'name' => $name,
            'contact' => $contact
        ]);
        
        if ($result) {
            $this->incrementMetric($placeId, 'submit_feedback');
        }
        return $result;
    }

    public function getFeedbackByPlaceId($placeId, $includeArchived = false) {
        $sql = "SELECT f.*, b.business_name 
                FROM feedback f 
                LEFT JOIN businesses b ON f.place_id = b.place_id 
                WHERE f.place_id = :place_id";
        if (!$includeArchived) {
            $sql .= " AND f.is_archived = 0";
        }
        $sql .= " ORDER BY f.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['place_id' => $placeId]);
        return $stmt->fetchAll();
    }

    public function getAllFeedback() {
        $stmt = $this->pdo->query("SELECT f.*, b.business_name FROM feedback f JOIN businesses b ON f.place_id = b.place_id ORDER BY f.created_at DESC");
        return $stmt->fetchAll();
    }

    // --- Analytics Operations ---

    public function incrementMetric($placeId, $metricName) {
        // Map logical metric names to event_types
        // click, redirect, generate_review, select_review, submit_feedback
        $stmt = $this->pdo->prepare("INSERT INTO analytics_events (place_id, event_type) VALUES (:place_id, :event_type)");
        return $stmt->execute([
            'place_id' => $placeId,
            'event_type' => $metricName
        ]);
    }

    public function getMetricsByPlaceId($placeId) {
        // Get tallies of all events
        $sql = "SELECT event_type, COUNT(*) as count FROM analytics_events WHERE place_id = :place_id GROUP BY event_type";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['place_id' => $placeId]);
        $rows = $stmt->fetchAll();

        $metrics = [
            'clicks' => 0,
            'redirects' => 0,
            'generations' => 0,
            'selections' => 0,
            'copies' => 0,
            'feedbacks' => 0,
            'qr_scans' => 0,
            'conversion_rate' => 0.0
        ];

        foreach ($rows as $row) {
            switch ($row['event_type']) {
                case 'click': $metrics['clicks'] = (int)$row['count']; break;
                case 'redirect': $metrics['redirects'] = (int)$row['count']; break;
                case 'generate_review': $metrics['generations'] = (int)$row['count']; break;
                case 'select_review': $metrics['selections'] = (int)$row['count']; break;
                case 'copy_review': $metrics['copies'] = (int)$row['count']; break;
                case 'submit_feedback': $metrics['feedbacks'] = (int)$row['count']; break;
                case 'qr_scan': $metrics['qr_scans'] = (int)$row['count']; break;
            }
        }

        // Also cross-reference selected_reviews table to ensure all submission attempts & copied reviews are accurately captured
        try {
            $stmtSr = $this->pdo->prepare("SELECT COUNT(*) FROM selected_reviews WHERE place_id = :place_id");
            $stmtSr->execute(['place_id' => $placeId]);
            $srCount = (int)$stmtSr->fetchColumn();
            if ($srCount > $metrics['selections']) {
                $metrics['selections'] = $srCount;
            }
        } catch (Exception $e) {}

        // Review submissions / redirects is the higher of recorded redirects or review selections
        $effectiveSubmissions = max($metrics['redirects'], $metrics['selections']);
        $metrics['redirects'] = $effectiveSubmissions;

        // Conversion Rate = (redirects / clicks) * 100
        if ($metrics['clicks'] > 0) {
            $metrics['conversion_rate'] = round(($metrics['redirects'] / $metrics['clicks']) * 100, 1);
        }

        return $metrics;
    }

    public function getGlobalMetrics() {
        $stats = [
            'total_users' => 0,
            'total_businesses' => 0,
            'total_clicks' => 0,
            'total_redirects' => 0,
            'conversion_rate' => 0.0,
            'total_feedback' => 0
        ];

        // Total users (excluding admin)
        $stats['total_users'] = (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
        
        // Total businesses
        $stats['total_businesses'] = (int)$this->pdo->query("SELECT COUNT(*) FROM businesses")->fetchColumn();

        // Total clicks
        $stats['total_clicks'] = (int)$this->pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click'")->fetchColumn();

        // Total redirects
        $stats['total_redirects'] = (int)$this->pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'redirect'")->fetchColumn();

        // Total feedback
        $stats['total_feedback'] = (int)$this->pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();

        // Conversion Rate
        if ($stats['total_clicks'] > 0) {
            $stats['conversion_rate'] = round(($stats['total_redirects'] / $stats['total_clicks']) * 100, 1);
        }

        return $stats;
    }

    public function getDailyFunnelAnalytics($placeId, $days = 7) {
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateStr = date('Y-m-d', strtotime("-$i days"));
            $data[$dateStr] = [
                'date' => $dateStr,
                'label' => date('D', strtotime("-$i days")),
                'qr_scan' => 0,
                'click' => 0,
                'generate_review' => 0,
                'redirect' => 0,
                'select_review' => 0,
                'submit_feedback' => 0
            ];
        }

        try {
            $sql = "SELECT DATE(created_at) as event_date, event_type, COUNT(*) as cnt 
                    FROM analytics_events 
                    WHERE place_id = :place_id AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                    GROUP BY DATE(created_at), event_type";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'place_id' => $placeId,
                'days' => $days
            ]);
            $rows = $stmt->fetchAll();

            foreach ($rows as $row) {
                $date = $row['event_date'];
                if (isset($data[$date])) {
                    $type = $row['event_type'];
                    if (array_key_exists($type, $data[$date])) {
                        $data[$date][$type] = (int)$row['cnt'];
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Failed to fetch daily funnel analytics: " . $e->getMessage());
        }

        return $data;
    }

    public function createUserWithGoogle($email, $name, $googleId) {
        $email = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($email);
        if ($existing) {
            if (empty($existing['google_id'])) {
                $this->updateUserGoogleInfo($existing['id'], $googleId, $email);
            }
            return (int)$existing['id'];
        }

        $referralCode = $this->generateUniqueReferralCode($email ?: $name);
        
        $refByCode = null;
        $refUserId = null;
        $refClickTime = null;
        
        $candidateCode = $_COOKIE['rf_ref_code'] ?? ($_SESSION['ref_code'] ?? null);
        if (!empty($candidateCode)) {
            $candidateCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($candidateCode));
            $partner = $this->getReferralPartnerByCode($candidateCode);
            if ($partner) {
                $refByCode = $candidateCode;
                $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
            } else {
                $refUser = $this->getUserByReferralCode($candidateCode);
                if ($refUser) {
                    $refByCode = $candidateCode;
                    $refUserId = (int)$refUser['id'];
                    $refClickTime = isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time();
                }
            }
        }

        $stmt = $this->pdo->prepare("INSERT INTO users (email, password, role, name, status, google_id, google_email, payment_plan, plan_status, plan_expires_at, referral_code, referred_by_code, referrer_user_id, referral_click_time) 
            VALUES (:email, '', 'business', :name, 'active', :google_id, :email, 'Unpaid', 'inactive', NULL, :referral_code, :referred_by_code, :referrer_user_id, :referral_click_time)");
        $stmt->execute([
            'email' => $email,
            'name' => $name,
            'google_id' => $googleId,
            'referral_code' => $referralCode,
            'referred_by_code' => $refByCode,
            'referrer_user_id' => $refUserId,
            'referral_click_time' => $refClickTime
        ]);
        $newId = (int)$this->pdo->lastInsertId();

        if ($newId) {
            $this->syncExportLead($newId);
        }
        return $newId;
    }

    public function updateUserGoogleInfo($userId, $googleId, $googleEmail) {
        $stmt = $this->pdo->prepare("UPDATE users SET google_id = :google_id, google_email = :google_email WHERE id = :id");
        $res = $stmt->execute([
            'google_id' => $googleId,
            'google_email' => $googleEmail,
            'id' => $userId
        ]);
        if ($res) {
            $this->syncExportLead($userId);
        }
        return $res;
    }

    public function updateUserPlan($userId, $plan) {
        // Security: Admin accounts cannot be changed to Agency or any other plan
        $checkStmt = $this->pdo->prepare("SELECT role FROM users WHERE id = :id");
        $checkStmt->execute(['id' => $userId]);
        $targetRole = $checkStmt->fetchColumn();
        if ($targetRole === 'admin') {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE users SET payment_plan = :plan WHERE id = :id");
        $res = $stmt->execute([
            'plan' => $plan,
            'id' => $userId
        ]);
        if ($res) {
            $this->syncExportLead($userId);
        }
        return $res;
    }

    public function deleteUser($userId) {
        // Security: Admin accounts cannot be deleted via general delete
        $checkStmt = $this->pdo->prepare("SELECT role FROM users WHERE id = :id");
        $checkStmt->execute(['id' => $userId]);
        $targetRole = $checkStmt->fetchColumn();
        if ($targetRole === 'admin') {
            return false;
        }

        // Even if user/admin deletes account, keep data safely stored in export_leads
        $this->markExportLeadDeleted($userId);

        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $userId]);
    }

    // --- Review Operations ---

    public function getReviewsByPlaceId($placeId, $search = '', $rating = null) {
        $sql = "SELECT * FROM reviews WHERE place_id = :place_id";
        $params = ['place_id' => $placeId];
        
        if (!empty($search)) {
            $sql .= " AND (reviewer_name LIKE :search OR review_text LIKE :search OR reviewer_email LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }
        
        if ($rating !== null && $rating !== '') {
            $sql .= " AND rating = :rating";
            $params['rating'] = (int)$rating;
        }
        
        $sql .= " ORDER BY created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function saveReviewReply($reviewId, $replyText) {
        $stmt = $this->pdo->prepare("UPDATE reviews SET reply_text = :reply_text WHERE id = :id");
        return $stmt->execute([
            'reply_text' => $replyText,
            'id' => $reviewId
        ]);
    }

    public function getReviewById($reviewId) {
        $stmt = $this->pdo->prepare("SELECT * FROM reviews WHERE id = :id");
        $stmt->execute(['id' => $reviewId]);
        return $stmt->fetch();
    }

    public function saveSyncedReview($placeId, array $data) {
        $existing = false;
        if (!empty($data['google_review_id'])) {
            $stmt = $this->pdo->prepare("SELECT id FROM reviews WHERE google_review_id = :google_review_id AND place_id = :place_id");
            $stmt->execute([
                'google_review_id' => $data['google_review_id'],
                'place_id' => $placeId
            ]);
            $existing = $stmt->fetch();
        }

        if ($existing) {
            $stmt = $this->pdo->prepare("UPDATE reviews SET 
                reviewer_name = :reviewer_name,
                reviewer_email = :reviewer_email,
                reviewer_avatar = :reviewer_avatar,
                rating = :rating,
                review_text = :review_text,
                review_date = :review_date,
                reply_text = :reply_text
                WHERE id = :id");
            return $stmt->execute([
                'reviewer_name' => $data['reviewer_name'],
                'reviewer_email' => isset($data['reviewer_email']) ? $data['reviewer_email'] : null,
                'reviewer_avatar' => isset($data['reviewer_avatar']) ? $data['reviewer_avatar'] : null,
                'rating' => $data['rating'],
                'review_text' => $data['review_text'],
                'review_date' => $data['review_date'],
                'reply_text' => isset($data['reply_text']) ? $data['reply_text'] : null,
                'id' => $existing['id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("INSERT INTO reviews 
                (place_id, reviewer_name, reviewer_email, reviewer_avatar, rating, review_text, review_date, source, reply_text, google_review_id) 
                VALUES 
                (:place_id, :reviewer_name, :reviewer_email, :reviewer_avatar, :rating, :review_text, :review_date, :source, :reply_text, :google_review_id)");
            return $stmt->execute([
                'place_id' => $placeId,
                'reviewer_name' => $data['reviewer_name'],
                'reviewer_email' => isset($data['reviewer_email']) ? $data['reviewer_email'] : null,
                'reviewer_avatar' => isset($data['reviewer_avatar']) ? $data['reviewer_avatar'] : null,
                'rating' => $data['rating'],
                'review_text' => $data['review_text'],
                'review_date' => $data['review_date'],
                'source' => isset($data['source']) ? $data['source'] : 'Google',
                'reply_text' => isset($data['reply_text']) ? $data['reply_text'] : null,
                'google_review_id' => isset($data['google_review_id']) ? $data['google_review_id'] : null
            ]);
        }
    }

    public function deleteReview($reviewId, $placeId) {
        $stmt = $this->pdo->prepare("DELETE FROM reviews WHERE id = :id AND place_id = :place_id");
        return $stmt->execute([
            'id' => (int)$reviewId,
            'place_id' => $placeId
        ]);
    }

    public function getGoogleConnectedBusinesses() {
        $stmt = $this->pdo->prepare("SELECT * FROM businesses WHERE google_connected = 1 AND google_location_name IS NOT NULL AND google_location_name != ''");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function ensureColumnExists($table, $column, $definition) {
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql') return;
        try {
            $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
            $cleanColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
            if (empty($cleanTable) || empty($cleanColumn)) {
                return;
            }
            $stmt = $this->pdo->prepare("SHOW COLUMNS FROM `{$cleanTable}` LIKE :column");
            $stmt->execute(['column' => $cleanColumn]);
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE `{$cleanTable}` ADD COLUMN `{$cleanColumn}` $definition");
            }
        } catch (Exception $e) {
            error_log("Failed to alter table $table for column $column: " . $e->getMessage());
        }
    }

    public function ensureIndexExists($table, $indexName, $columns, $isUnique = false) {
        try {
            $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
            $cleanIndex = preg_replace('/[^a-zA-Z0-9_]/', '', $indexName);
            if (empty($cleanTable) || empty($cleanIndex)) {
                return false;
            }
            $stmt = $this->pdo->prepare("SHOW INDEX FROM `{$cleanTable}` WHERE Key_name = :key_name");
            $stmt->execute(['key_name' => $cleanIndex]);
            if (!$stmt->fetch()) {
                $uniqueClause = $isUnique ? "UNIQUE" : "";
                $this->pdo->exec("ALTER TABLE `{$cleanTable}` ADD {$uniqueClause} INDEX `{$cleanIndex}` ({$columns})");
                return true;
            }
        } catch (Exception $e) {
            error_log("Failed to add index $indexName on $table: " . $e->getMessage());
        }
        return false;
    }

    public function beginTransaction() {
        if ($this->pdo && !$this->pdo->inTransaction()) {
            return $this->pdo->beginTransaction();
        }
        return false;
    }

    public function commit() {
        if ($this->pdo && $this->pdo->inTransaction()) {
            return $this->pdo->commit();
        }
        return false;
    }

    public function rollBack() {
        if ($this->pdo && $this->pdo->inTransaction()) {
            return $this->pdo->rollBack();
        }
        return false;
    }

    public function inTransaction() {
        return $this->pdo ? $this->pdo->inTransaction() : false;
    }

    // --- Debug Operations ---

    public function logDebug($category, $message, $details = null) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO debug_logs (category, message, details) VALUES (:category, :message, :details)");
            return $stmt->execute([
                'category' => $category,
                'message' => $message,
                'details' => is_array($details) || is_object($details) ? json_encode($details, JSON_PRETTY_PRINT) : $details
            ]);
        } catch (Exception $e) {
            error_log("Failed to insert debug log: " . $e->getMessage());
            return false;
        }
    }

    public function getRecentDebugLogs($limit = 100) {
        $stmt = $this->pdo->prepare("SELECT * FROM debug_logs ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getDebugLogsByCategories(array $categories, $limit = 15) {
        if (empty($categories)) {
            return $this->getRecentDebugLogs($limit);
        }
        $placeholders = implode(',', array_fill(0, count($categories), '?'));
        $sql = "SELECT * FROM debug_logs WHERE category IN ($placeholders) ORDER BY created_at DESC LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        foreach ($categories as $index => $cat) {
            $stmt->bindValue($index + 1, $cat);
        }
        $stmt->bindValue(count($categories) + 1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function clearDebugLogs() {
        return $this->pdo->exec("TRUNCATE TABLE debug_logs");
    }

    // --- Mail Operations ---

    public function getMailTemplate($type) {
        $stmt = $this->pdo->prepare("SELECT * FROM mail_templates WHERE template_type = :template_type");
        $stmt->execute(['template_type' => $type]);
        return $stmt->fetch();
    }

    public function saveMailTemplate($type, $subject, $bodyHtml) {
        $stmt = $this->pdo->prepare("UPDATE mail_templates SET subject = :subject, body_html = :body_html WHERE template_type = :template_type");
        return $stmt->execute([
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'template_type' => $type
        ]);
    }

    public function getMailTemplates() {
        $stmt = $this->pdo->query("SELECT * FROM mail_templates ORDER BY template_type ASC");
        return $stmt->fetchAll();
    }

    public function saveMailLog($type, $recipient, $subject, $status, $error = null, $smtpResponse = null) {
        $stmt = $this->pdo->prepare("INSERT INTO mail_logs (template_type, recipient, subject, status, error_message, smtp_response) VALUES (:template_type, :recipient, :subject, :status, :error_message, :smtp_response)");
        return $stmt->execute([
            'template_type' => $type,
            'recipient' => $recipient,
            'subject' => $subject,
            'status' => $status,
            'error_message' => $error,
            'smtp_response' => $smtpResponse
        ]);
    }

    public function getMailLogs($limit = 100) {
        $stmt = $this->pdo->prepare("SELECT * FROM mail_logs ORDER BY sent_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- API Usage Monitor Operations ---

    public function logApiCall($apiName, $status, $errorMessage = null, $accountIdentifier = null) {
        try {
            // Log to historical logs
            $stmt = $this->pdo->prepare("INSERT INTO api_usage_logs (api_name, account_identifier, status, error_message) VALUES (:api_name, :account_identifier, :status, :error_message)");
            $stmt->execute([
                'api_name' => $apiName,
                'account_identifier' => $accountIdentifier,
                'status' => $status,
                'error_message' => $errorMessage
            ]);
            
            // Log/update aggregated stats
            $isSuccess = ($status === 'success') ? 1 : 0;
            $isFailed = ($status === 'failed') ? 1 : 0;
            
            $sql = "INSERT INTO api_usage_stats (api_name, request_count, success_count, failed_count, last_error) 
                    VALUES (:api_name, 1, :success_val, :failed_val, :last_error)
                    ON DUPLICATE KEY UPDATE 
                    request_count = request_count + 1,
                    success_count = success_count + :success_val2,
                    failed_count = failed_count + :failed_val2,
                    last_error = :last_error2";
            $stmtStats = $this->pdo->prepare($sql);
            return $stmtStats->execute([
                'api_name' => $apiName,
                'success_val' => $isSuccess,
                'failed_val' => $isFailed,
                'last_error' => $errorMessage,
                'success_val2' => $isSuccess,
                'failed_val2' => $isFailed,
                'last_error2' => $errorMessage
            ]);
        } catch (Exception $e) {
            error_log("Failed to log API call in mysql driver: " . $e->getMessage());
            return false;
        }
    }

    public function getApiUsageStats() {
        $stmt = $this->pdo->query("SELECT * FROM api_usage_stats ORDER BY api_name ASC");
        return $stmt->fetchAll();
    }

    public function getApiUsageLogs($limit = 100) {
        $stmt = $this->pdo->prepare("SELECT * FROM api_usage_logs ORDER BY requested_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function recordGmbAccountCall($accountIdentifier, $success = true, $errorMessage = null, $businessName = null, $ownerName = null, $plan = null) {
        if (empty($accountIdentifier)) {
            $accountIdentifier = 'General / System';
        }
        try {
            // If business name, owner name, or plan are missing, look them up in users/businesses
            if ($accountIdentifier !== 'General / System' && (empty($businessName) || empty($ownerName) || empty($plan))) {
                $userStmt = $this->pdo->prepare("SELECT u.name, u.email, u.payment_plan, b.business_name 
                                                 FROM users u 
                                                 LEFT JOIN businesses b ON b.owner_id = u.id 
                                                 WHERE u.email = :email OR u.google_email = :g_email OR b.place_id = :p_id OR b.business_name = :b_name 
                                                 LIMIT 1");
                $userStmt->execute([
                    'email' => $accountIdentifier,
                    'g_email' => $accountIdentifier,
                    'p_id' => $accountIdentifier,
                    'b_name' => $accountIdentifier
                ]);
                $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);
                if ($userRow) {
                    if (empty($ownerName)) $ownerName = $userRow['name'] ?? null;
                    if (empty($businessName)) $businessName = $userRow['business_name'] ?? null;
                    if (empty($plan)) $plan = $userRow['payment_plan'] ?? 'Free Trial';
                }
            }
            if (empty($plan)) {
                $plan = 'Free Trial';
            }
            $isSuccess = $success ? 1 : 0;
            $isFailed = $success ? 0 : 1;
            $sql = "INSERT INTO gmb_account_usage 
                    (account_identifier, business_name, owner_name, plan, total_calls, success_count, failed_count, last_error, last_call_at)
                    VALUES 
                    (:acc_id, :biz_name, :owner_name, :plan, 1, :success, :failed, :last_error, NOW())
                    ON DUPLICATE KEY UPDATE
                    total_calls = total_calls + 1,
                    success_count = success_count + :success2,
                    failed_count = failed_count + :failed2,
                    last_error = :last_error2,
                    business_name = IF(:biz_name2 IS NOT NULL AND :biz_name2 != '', :biz_name2, business_name),
                    owner_name = IF(:owner_name2 IS NOT NULL AND :owner_name2 != '', :owner_name2, owner_name),
                    plan = IF(:plan2 IS NOT NULL AND :plan2 != '', :plan2, plan),
                    last_call_at = NOW()";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                'acc_id'       => $accountIdentifier,
                'biz_name'     => $businessName,
                'owner_name'   => $ownerName,
                'plan'         => $plan,
                'success'      => $isSuccess,
                'failed'       => $isFailed,
                'last_error'   => $errorMessage,
                'success2'     => $isSuccess,
                'failed2'      => $isFailed,
                'last_error2'  => $errorMessage,
                'biz_name2'    => $businessName,
                'owner_name2'  => $ownerName,
                'plan2'        => $plan
            ]);
        } catch (Exception $e) {
            error_log("Failed to record GMB account call in mysql driver: " . $e->getMessage());
            return false;
        }
    }

    public function getGmbTopAccounts($limit = 10, $offset = 0, $search = '') {
        try {
            $this->syncGmbAccountsFromDatabase();
            $search = trim($search);
            if ($search !== '') {
                $sql = "SELECT * FROM gmb_account_usage 
                        WHERE account_identifier LIKE :s1 
                           OR business_name LIKE :s2 
                           OR owner_name LIKE :s3 
                        ORDER BY total_calls DESC, last_call_at DESC 
                        LIMIT :limit OFFSET :offset";
                $stmt = $this->pdo->prepare($sql);
                $like = '%' . $search . '%';
                $stmt->bindValue(':s1', $like, PDO::PARAM_STR);
                $stmt->bindValue(':s2', $like, PDO::PARAM_STR);
                $stmt->bindValue(':s3', $like, PDO::PARAM_STR);
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $sql = "SELECT * FROM gmb_account_usage 
                        ORDER BY total_calls DESC, last_call_at DESC 
                        LIMIT :limit OFFSET :offset";
                $stmt = $this->pdo->prepare($sql);
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            error_log("Failed to get GMB top accounts: " . $e->getMessage());
            return [];
        }
    }

    public function getGmbTopAccountsCount($search = '') {
        try {
            $search = trim($search);
            if ($search !== '') {
                $sql = "SELECT COUNT(*) FROM gmb_account_usage 
                        WHERE account_identifier LIKE :s1 
                           OR business_name LIKE :s2 
                           OR owner_name LIKE :s3";
                $stmt = $this->pdo->prepare($sql);
                $like = '%' . $search . '%';
                $stmt->bindValue(':s1', $like, PDO::PARAM_STR);
                $stmt->bindValue(':s2', $like, PDO::PARAM_STR);
                $stmt->bindValue(':s3', $like, PDO::PARAM_STR);
                $stmt->execute();
                return (int)$stmt->fetchColumn();
            } else {
                $stmt = $this->pdo->query("SELECT COUNT(*) FROM gmb_account_usage");
                return (int)$stmt->fetchColumn();
            }
        } catch (Exception $e) {
            return 0;
        }
    }

    public function syncGmbAccountsFromDatabase() {
        try {
            $sql = "INSERT IGNORE INTO gmb_account_usage (account_identifier, business_name, owner_name, plan, total_calls, success_count, failed_count)
                    SELECT u.email, b.business_name, u.name, COALESCE(u.payment_plan, 'Free Trial'), 0, 0, 0
                    FROM users u
                    JOIN businesses b ON b.owner_id = u.id
                    WHERE (b.google_connected = 1 OR u.google_id IS NOT NULL)
                      AND u.email IS NOT NULL AND u.email != ''";
            $this->pdo->exec($sql);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    // --- App Settings Operations ---

    public function getAppSetting($key, $default = null) {
        try {
            $stmt = $this->pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = :key");
            $stmt->execute(['key' => $key]);
            $row = $stmt->fetch();
            $val = $row ? $row['setting_value'] : $default;
            if (is_string($val) && strpos($key, 'api_key') !== false && class_exists('SecurityHelper')) {
                return SecurityHelper::decryptApiKey($val);
            }
            return $val;
        } catch (Exception $e) {
            return $default;
        }
    }

    public function saveAppSetting($key, $value) {
        $storeVal = $value;
        if (is_string($value) && strpos($key, 'api_key') !== false && class_exists('SecurityHelper')) {
            $storeVal = SecurityHelper::encryptApiKey($value);
        }
        $stmt = $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = :value2");
        return $stmt->execute(['key' => $key, 'value' => $storeVal, 'value2' => $storeVal]);
    }

    public function getAllAppSettings() {
        try {
            $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM app_settings");
            $rows = $stmt->fetchAll();
            $result = [];
            foreach ($rows as $row) {
                $k = $row['setting_key'];
                $v = $row['setting_value'];
                if (is_string($v) && strpos($k, 'api_key') !== false && class_exists('SecurityHelper')) {
                    $v = SecurityHelper::decryptApiKey($v);
                }
                $result[$k] = $v;
            }
            return $result;
        } catch (Exception $e) {
            return [];
        }
    }

    // --- Agency & Plan Management Operations ---

    public function updateUserPlanDetails($userId, $plan, $status, $expiresAt) {
        // Security: Admin accounts cannot be changed to Agency or any customer plan
        $checkStmt = $this->pdo->prepare("SELECT role FROM users WHERE id = :id");
        $checkStmt->execute(['id' => $userId]);
        $targetRole = $checkStmt->fetchColumn();
        if ($targetRole === 'admin') {
            return false;
        }

        $accountStatus = in_array($status, ['expired', 'inactive']) ? 'inactive' : 'active';
        $stmt = $this->pdo->prepare("UPDATE users SET payment_plan = :plan, plan_status = :status, plan_expires_at = :expires_at, status = :acc_status WHERE id = :id");
        return $stmt->execute([
            'plan' => $plan,
            'status' => $status,
            'expires_at' => $expiresAt,
            'acc_status' => $accountStatus,
            'id' => $userId
        ]);
    }

    public function getAgencySettings($ownerId) {
        $stmt = $this->pdo->prepare("SELECT * FROM agency_settings WHERE owner_id = :owner_id");
        $stmt->execute(['owner_id' => $ownerId]);
        $row = $stmt->fetch();
        if ($row && class_exists('SecurityHelper')) {
            if (!empty($row['gemini_api_key']))     $row['gemini_api_key']     = SecurityHelper::decryptApiKey($row['gemini_api_key']);
            if (!empty($row['openai_api_key']))     $row['openai_api_key']     = SecurityHelper::decryptApiKey($row['openai_api_key']);
            if (!empty($row['claude_api_key']))     $row['claude_api_key']     = SecurityHelper::decryptApiKey($row['claude_api_key']);
            if (!empty($row['openrouter_api_key'])) $row['openrouter_api_key'] = SecurityHelper::decryptApiKey($row['openrouter_api_key']);
        }
        return $row;
    }

    public function saveAgencySettings($ownerId, array $data) {
        $gemini      = $data['gemini_api_key'] ?? null;
        $geminiModel = (!empty($data['gemini_model']) && $data['gemini_model'] !== 'gemini-2.5-flash') ? trim($data['gemini_model']) : 'gemini-3.8-flash';
        $openai      = $data['openai_api_key'] ?? null;
        $openaiModel = !empty($data['openai_model']) ? trim($data['openai_model']) : 'gpt-4o-mini';
        $claude      = $data['claude_api_key'] ?? null;
        $openrouter  = $data['openrouter_api_key'] ?? null;

        if (class_exists('SecurityHelper')) {
            if ($gemini !== null && $gemini !== '')         $gemini     = SecurityHelper::encryptApiKey($gemini);
            if ($openai !== null && $openai !== '')         $openai     = SecurityHelper::encryptApiKey($openai);
            if ($claude !== null && $claude !== '')         $claude     = SecurityHelper::encryptApiKey($claude);
            if ($openrouter !== null && $openrouter !== '') $openrouter = SecurityHelper::encryptApiKey($openrouter);
        }

        $this->ensureColumnExists('agency_settings', 'gemini_model', "VARCHAR(100) DEFAULT 'gemini-3.8-flash'");
        $this->ensureColumnExists('agency_settings', 'openai_model', "VARCHAR(100) DEFAULT 'gpt-4o-mini'");

        $stmt = $this->pdo->prepare("INSERT INTO agency_settings (owner_id, gemini_api_key, gemini_model, openai_api_key, openai_model, claude_api_key, openrouter_api_key, openrouter_model, active_provider) 
                                     VALUES (:owner_id, :gemini, :gemini_model, :openai, :openai_model, :claude, :openrouter, :openrouter_model, :provider)
                                     ON DUPLICATE KEY UPDATE 
                                     gemini_api_key = :gemini2,
                                     gemini_model = :gemini_model2,
                                     openai_api_key = :openai2,
                                     openai_model = :openai_model2,
                                     claude_api_key = :claude2,
                                     openrouter_api_key = :openrouter2,
                                     openrouter_model = :openrouter_model2,
                                     active_provider = :provider2");
        return $stmt->execute([
            'owner_id' => $ownerId,
            'gemini' => $gemini,
            'gemini_model' => $geminiModel,
            'openai' => $openai,
            'openai_model' => $openaiModel,
            'claude' => $claude,
            'openrouter' => $openrouter,
            'openrouter_model' => $data['openrouter_model'] ?? 'openai/gpt-4o-mini',
            'provider' => $data['active_provider'] ?? 'openai',
            'gemini2' => $gemini,
            'gemini_model2' => $geminiModel,
            'openai2' => $openai,
            'openai_model2' => $openaiModel,
            'claude2' => $claude,
            'openrouter2' => $openrouter,
            'openrouter_model2' => $data['openrouter_model'] ?? 'openai/gpt-4o-mini',
            'provider2' => $data['active_provider'] ?? 'openai'
        ]);
    }

    public function getAgencyBusinesses($ownerId) {
        $stmt = $this->pdo->prepare("SELECT b.*, ab.review_link, ab.description as agency_description, ab.logo_path as agency_logo_path,
                                            ab.flyer_theme, ab.flyer_template, ab.flyer_show_name, ab.flyer_custom_name, 
                                            ab.flyer_offer_text, ab.flyer_qr_size, ab.flyer_padding, ab.flyer_font_scale 
                                     FROM businesses b 
                                     JOIN agency_businesses ab ON b.place_id = ab.place_id 
                                     WHERE b.owner_id = :owner_id 
                                     ORDER BY b.created_at DESC");
        $stmt->execute(['owner_id' => $ownerId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            if (!empty($row['agency_logo_path'])) {
                $row['logo_path'] = $row['agency_logo_path'];
            }
        }
        return $rows;
    }

    public function getAgencyBusinessesCount($ownerId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM businesses b JOIN agency_businesses ab ON b.place_id = ab.place_id WHERE b.owner_id = :owner_id");
        $stmt->execute(['owner_id' => $ownerId]);
        return (int)$stmt->fetchColumn();
    }

    public function saveAgencyBusiness($ownerId, array $data) {
        $this->pdo->beginTransaction();
        try {
            // Database-level RLS check: prevent overwriting an existing business owned by another user
            $ownerCheck = $this->pdo->prepare("SELECT owner_id FROM businesses WHERE place_id = :place_id LIMIT 1");
            $ownerCheck->execute(['place_id' => $data['place_id']]);
            $existingOwner = $ownerCheck->fetchColumn();
            if ($existingOwner !== false && (int)$existingOwner !== (int)$ownerId) {
                throw new Exception('Access denied: business location belongs to another account.');
            }

            $aiReviewInfoJson = null;
            if (isset($data['ai_review_info'])) {
                $aiReviewInfoJson = is_array($data['ai_review_info']) ? json_encode($data['ai_review_info']) : $data['ai_review_info'];
            }
            $enableNegative = isset($data['enable_negative_review_management']) ? (int)$data['enable_negative_review_management'] : 1;
            $customCategory = $data['custom_category'] ?? (($data['business_type'] ?? '') === 'Other' ? ($data['custom_category'] ?? null) : null);

            // 1. Insert/Update in main businesses table
            $stmt1 = $this->pdo->prepare("INSERT INTO businesses (owner_id, business_name, address, place_id, latitude, longitude, business_type, monthly_customers, discovery_source, funnel_link, qr_code_path, website, phone, custom_category, description, custom_review_link, logo_path, ai_review_info, enable_negative_review_management) 
                                          VALUES (:owner_id, :business_name, :address, :place_id, 0.0, 0.0, :category, '50-200', 'Agency', :funnel_link, :qr_code_path, :website, :phone, :custom_category, :description, :review_link, :logo_path, :ai_review_info, :enable_negative)
                                          ON DUPLICATE KEY UPDATE 
                                          business_name = VALUES(business_name),
                                          address = VALUES(address),
                                          business_type = VALUES(business_type),
                                          website = VALUES(website),
                                          phone = VALUES(phone),
                                          custom_category = VALUES(custom_category),
                                          description = VALUES(description),
                                          custom_review_link = VALUES(custom_review_link),
                                          logo_path = IFNULL(VALUES(logo_path), logo_path),
                                          ai_review_info = VALUES(ai_review_info),
                                          enable_negative_review_management = VALUES(enable_negative_review_management)");
            $qrCodePath = !empty($data['qr_code_path']) ? $data['qr_code_path'] : 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($data['funnel_link'] ?? '');

            $stmt1->execute([
                'owner_id' => $ownerId,
                'business_name' => $data['business_name'],
                'address' => $data['address'],
                'place_id' => $data['place_id'],
                'category' => $data['business_type'],
                'funnel_link' => $data['funnel_link'],
                'qr_code_path' => $qrCodePath,
                'website' => $data['website'] ?? null,
                'phone' => $data['phone'] ?? null,
                'custom_category' => $customCategory,
                'description' => $data['description'] ?? null,
                'review_link' => $data['review_link'] ?? null,
                'logo_path' => $data['logo_path'] ?? null,
                'ai_review_info' => $aiReviewInfoJson,
                'enable_negative' => $enableNegative
            ]);

            // 2. Insert/Update custom fields in agency_businesses table
            $stmt2 = $this->pdo->prepare("INSERT INTO agency_businesses (place_id, review_link, description, logo_path) 
                                          VALUES (:place_id, :review_link, :description, :logo_path)
                                          ON DUPLICATE KEY UPDATE 
                                          review_link = VALUES(review_link),
                                          description = VALUES(description),
                                          logo_path = IFNULL(VALUES(logo_path), logo_path)");
            $stmt2->execute([
                'place_id' => $data['place_id'],
                'review_link' => $data['review_link'],
                'description' => $data['description'] ?? null,
                'logo_path' => $data['logo_path'] ?? null
            ]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getAgencySelectedReviews($ownerId, $placeId = null, $limit = 50) {
        try {
            if (!empty($placeId)) {
                $stmt = $this->pdo->prepare("SELECT sr.*, b.business_name 
                                              FROM selected_reviews sr 
                                              JOIN businesses b ON sr.place_id = b.place_id 
                                              WHERE sr.place_id = :place_id AND b.owner_id = :owner_id 
                                              ORDER BY sr.created_at DESC LIMIT :lim");
                $stmt->bindValue(':place_id', $placeId);
                $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
                $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            } else {
                $stmt = $this->pdo->prepare("SELECT sr.*, b.business_name 
                                              FROM selected_reviews sr 
                                              JOIN businesses b ON sr.place_id = b.place_id 
                                              WHERE b.owner_id = :owner_id 
                                              ORDER BY sr.created_at DESC LIMIT :lim");
                $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
                $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            }
        } catch (Exception $e) {
            error_log("Error in getAgencySelectedReviews: " . $e->getMessage());
            return [];
        }
    }

    public function deleteAgencyBusiness($placeId, $ownerId = null) {
        $this->pdo->beginTransaction();
        try {
            // Enforce Row-Level Security when $ownerId is provided
            if ($ownerId !== null) {
                $checkStmt = $this->pdo->prepare("SELECT id FROM businesses WHERE place_id = :place_id AND owner_id = :owner_id LIMIT 1");
                $checkStmt->execute(['place_id' => $placeId, 'owner_id' => (int)$ownerId]);
                if (!$checkStmt->fetchColumn()) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $stmt1 = $this->pdo->prepare("DELETE FROM agency_businesses WHERE place_id = :place_id");
            $stmt1->execute(['place_id' => $placeId]);

            if ($ownerId !== null) {
                $stmt2 = $this->pdo->prepare("DELETE FROM businesses WHERE place_id = :place_id AND owner_id = :owner_id");
                $stmt2->execute(['place_id' => $placeId, 'owner_id' => (int)$ownerId]);
            } else {
                $stmt2 = $this->pdo->prepare("DELETE FROM businesses WHERE place_id = :place_id");
                $stmt2->execute(['place_id' => $placeId]);
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getAgencies() {
        try {
            $stmt = $this->pdo->query("
                SELECT u.id, u.name, u.email, u.phone, u.status,
                       u.payment_plan, u.plan_status, u.plan_expires_at, u.created_at,
                       s.company_name, s.contact_phone,
                       COALESCE(s.max_businesses, 10) AS max_businesses,
                       (SELECT COUNT(*) FROM businesses b
                        JOIN agency_businesses ab ON b.place_id = ab.place_id
                        WHERE b.owner_id = u.id) AS businesses_count
                FROM users u
                LEFT JOIN agency_settings s ON s.owner_id = u.id
                WHERE u.payment_plan = 'Agency'
                  AND u.role != 'admin'
                ORDER BY u.created_at DESC");
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            $this->ensureColumnExists('agency_settings', 'max_businesses', "INT DEFAULT 10");
            $this->ensureColumnExists('users', 'max_businesses', "INT DEFAULT 10");
            try {
                $stmt = $this->pdo->query("
                    SELECT u.id, u.name, u.email, u.phone, u.status,
                           u.payment_plan, u.plan_status, u.plan_expires_at, u.created_at,
                           s.company_name, s.contact_phone,
                           10 AS max_businesses,
                           (SELECT COUNT(*) FROM businesses b
                            WHERE b.owner_id = u.id) AS businesses_count
                    FROM users u
                    LEFT JOIN agency_settings s ON s.owner_id = u.id
                    WHERE u.payment_plan = 'Agency'
                      AND u.role != 'admin'
                    ORDER BY u.created_at DESC");
                return $stmt->fetchAll();
            } catch (\Exception $e2) {
                return [];
            }
        }
    }

    public function getAgencyDetails($ownerId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.*,
                       s.company_name, s.contact_phone,
                       s.gemini_api_key, s.openai_api_key, s.claude_api_key,
                       s.openrouter_api_key, s.openrouter_model, s.active_provider,
                       COALESCE(s.max_businesses, 10) AS max_businesses,
                       (SELECT COUNT(*) FROM businesses b
                        JOIN agency_businesses ab ON b.place_id = ab.place_id
                        WHERE b.owner_id = u.id) AS businesses_count
                FROM users u
                LEFT JOIN agency_settings s ON s.owner_id = u.id
                WHERE u.id = :id");
            $stmt->execute(['id' => $ownerId]);
            return $stmt->fetch();
        } catch (\Exception $e) {
            $this->ensureColumnExists('agency_settings', 'max_businesses', "INT DEFAULT 10");
            $this->ensureColumnExists('users', 'max_businesses', "INT DEFAULT 10");
            try {
                $stmt = $this->pdo->prepare("
                    SELECT u.*,
                           s.company_name, s.contact_phone,
                           s.gemini_api_key, s.openai_api_key, s.claude_api_key,
                           s.openrouter_api_key, s.openrouter_model, s.active_provider,
                           10 AS max_businesses,
                           (SELECT COUNT(*) FROM businesses b
                            WHERE b.owner_id = u.id) AS businesses_count
                    FROM users u
                    LEFT JOIN agency_settings s ON s.owner_id = u.id
                    WHERE u.id = :id");
                $stmt->execute(['id' => $ownerId]);
                return $stmt->fetch();
            } catch (\Exception $e2) {
                return null;
            }
        }
    }

    public function updateAgencyMaxBusinesses($ownerId, $maxBusinesses) {
        $max = max(1, (int)$maxBusinesses);
        
        $this->ensureColumnExists('agency_settings', 'max_businesses', "INT DEFAULT 10");
        $this->ensureColumnExists('users', 'max_businesses', "INT DEFAULT 10");

        $stmt1 = $this->pdo->prepare("INSERT INTO agency_settings (owner_id, max_businesses) 
                                      VALUES (:owner_id, :max_biz) 
                                      ON DUPLICATE KEY UPDATE max_businesses = :max_biz2");
        $res1 = $stmt1->execute([
            'owner_id' => $ownerId,
            'max_biz' => $max,
            'max_biz2' => $max
        ]);
        
        try {
            $stmt2 = $this->pdo->prepare("UPDATE users SET max_businesses = :max_biz WHERE id = :id");
            $stmt2->execute(['max_biz' => $max, 'id' => $ownerId]);
        } catch (\Exception $e) {
            // Ignore if column sync fails
        }
        
        return $res1;
    }

    public function updateAgencyFlyerSettings($placeId, array $data, $ownerId = null) {
        if ($ownerId !== null) {
            $stmt = $this->pdo->prepare("UPDATE agency_businesses ab
                                         INNER JOIN businesses b ON b.place_id = ab.place_id
                                         SET ab.flyer_theme = :theme, 
                                             ab.flyer_template = :template, 
                                             ab.flyer_show_name = :show_name, 
                                             ab.flyer_custom_name = :custom_name, 
                                             ab.flyer_offer_text = :offer_text, 
                                             ab.flyer_qr_size = :qr_size, 
                                             ab.flyer_padding = :padding, 
                                             ab.flyer_font_scale = :font_scale 
                                         WHERE ab.place_id = :place_id AND b.owner_id = :owner_id");
            return $stmt->execute([
                'theme' => $data['flyer_theme'] ?? 'theme-modern',
                'template' => $data['flyer_template'] ?? 'normal',
                'show_name' => (int)($data['flyer_show_name'] ?? 1),
                'custom_name' => $data['flyer_custom_name'] ?? null,
                'offer_text' => $data['flyer_offer_text'] ?? null,
                'qr_size' => (int)($data['flyer_qr_size'] ?? 120),
                'padding' => (int)($data['flyer_padding'] ?? 15),
                'font_scale' => (float)($data['flyer_font_scale'] ?? 1.00),
                'place_id' => $placeId,
                'owner_id' => (int)$ownerId
            ]);
        }

        $stmt = $this->pdo->prepare("UPDATE agency_businesses SET 
                                     flyer_theme = :theme, 
                                     flyer_template = :template, 
                                     flyer_show_name = :show_name, 
                                     flyer_custom_name = :custom_name, 
                                     flyer_offer_text = :offer_text, 
                                     flyer_qr_size = :qr_size, 
                                     flyer_padding = :padding, 
                                     flyer_font_scale = :font_scale 
                                     WHERE place_id = :place_id");
        return $stmt->execute([
            'theme' => $data['flyer_theme'] ?? 'theme-modern',
            'template' => $data['flyer_template'] ?? 'normal',
            'show_name' => (int)($data['flyer_show_name'] ?? 1),
            'custom_name' => $data['flyer_custom_name'] ?? null,
            'offer_text' => $data['flyer_offer_text'] ?? null,
            'qr_size' => (int)($data['flyer_qr_size'] ?? 120),
            'padding' => (int)($data['flyer_padding'] ?? 15),
            'font_scale' => (float)($data['flyer_font_scale'] ?? 1.00),
            'place_id' => $placeId
        ]);
     }
 
    public function updateAgencyBusinessLogo($placeId, $logoPath, $ownerId = null) {
        if ($ownerId !== null) {
            $stmt = $this->pdo->prepare("UPDATE agency_businesses ab
                                         INNER JOIN businesses b ON b.place_id = ab.place_id
                                         SET ab.logo_path = :logo_path
                                         WHERE ab.place_id = :place_id AND b.owner_id = :owner_id");
            return $stmt->execute(['logo_path' => $logoPath, 'place_id' => $placeId, 'owner_id' => (int)$ownerId]);
        }
        $stmt = $this->pdo->prepare("UPDATE agency_businesses SET logo_path = :logo_path WHERE place_id = :place_id");
        return $stmt->execute(['logo_path' => $logoPath, 'place_id' => $placeId]);
    }

    // --- Feature 4: Remember Me / Persistent Login ---

    public function createRememberToken($userId, $token, $expiresAt) {
        // Clean up old expired tokens for this user first
        $this->pdo->prepare("DELETE FROM remember_tokens WHERE user_id = :uid AND expires_at < NOW()")
            ->execute(['uid' => $userId]);
        $stmt = $this->pdo->prepare(
            "INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)
             ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)"
        );
        return $stmt->execute(['user_id' => $userId, 'token' => $token, 'expires_at' => $expiresAt]);
    }

    public function getUserByRememberToken($token) {
        $stmt = $this->pdo->prepare(
            "SELECT u.* FROM users u 
             INNER JOIN remember_tokens rt ON u.id = rt.user_id 
             WHERE rt.token = :token AND rt.expires_at > NOW()"
        );
        $stmt->execute(['token' => $token]);
        return $stmt->fetch();
    }

    public function deleteRememberToken($token) {
        $stmt = $this->pdo->prepare("DELETE FROM remember_tokens WHERE token = :token");
        return $stmt->execute(['token' => $token]);
    }

    public function deleteAllRememberTokensForUser($userId) {
        $stmt = $this->pdo->prepare("DELETE FROM remember_tokens WHERE user_id = :user_id");
        return $stmt->execute(['user_id' => $userId]);
    }

    // --- Feature 2: Plan Upgrade Requests ---

    public function createPlanUpgradeRequest($userId, $plan) {
        // Cancel any existing pending request for this user first
        $this->pdo->prepare("UPDATE plan_upgrade_requests SET request_status = 'rejected', admin_note = 'Superseded by new request' WHERE user_id = :uid AND request_status = 'pending'")
            ->execute(['uid' => $userId]);
        $stmt = $this->pdo->prepare(
            "INSERT INTO plan_upgrade_requests (user_id, requested_plan, request_status) VALUES (:user_id, :plan, 'pending')"
        );
        $stmt->execute(['user_id' => $userId, 'plan' => $plan]);
        return $this->pdo->lastInsertId();
    }

    public function getPlanUpgradeRequests($status = null) {
        if ($status) {
            $stmt = $this->pdo->prepare(
                "SELECT pur.*, u.name as user_name, u.email as user_email, u.payment_plan as current_plan 
                 FROM plan_upgrade_requests pur
                 JOIN users u ON u.id = pur.user_id
                 WHERE pur.request_status = :status
                 ORDER BY pur.created_at DESC"
            );
            $stmt->execute(['status' => $status]);
        } else {
            $stmt = $this->pdo->query(
                "SELECT pur.*, u.name as user_name, u.email as user_email, u.payment_plan as current_plan 
                 FROM plan_upgrade_requests pur
                 JOIN users u ON u.id = pur.user_id
                 ORDER BY pur.created_at DESC"
            );
        }
        return $stmt->fetchAll();
    }

    public function getUserPendingUpgradeRequest($userId) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM plan_upgrade_requests WHERE user_id = :uid AND request_status = 'pending' ORDER BY created_at DESC LIMIT 1"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetch();
    }

    public function updatePlanUpgradeRequest($id, $status, $note = null) {
        $stmt = $this->pdo->prepare(
            "UPDATE plan_upgrade_requests SET request_status = :status, admin_note = :note WHERE id = :id"
        );
        return $stmt->execute(['status' => $status, 'note' => $note, 'id' => $id]);
    }

    // --- Feature 12: Update user phone ---

    public function updateUserPhone($userId, $phone) {
        $stmt = $this->pdo->prepare("UPDATE users SET phone = :phone WHERE id = :id");
        $res = $stmt->execute(['phone' => $phone, 'id' => $userId]);
        if ($res) {
            try { $this->syncExportLead($userId); } catch (\Throwable $e) {}
        }
        return $res;
    }

    public function updateUserPhoneAndVerified($userId, $phone, $verified) {
        $stmt = $this->pdo->prepare("UPDATE users SET phone = :phone, phone_verified = :verified WHERE id = :id");
        $res = $stmt->execute(['phone' => $phone, 'verified' => (int)$verified, 'id' => $userId]);
        if ($res) {
            try { $this->syncExportLead($userId); } catch (\Throwable $e) {}
        }
        return $res;
    }

    public function updateUserProfile($userId, $name, $email, $phone = null) {
        $stmt = $this->pdo->prepare("UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id");
        return $stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'id' => $userId]);
    }

    public function updateUserPassword($userId, $passwordHash) {
        $stmt = $this->pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
        return $stmt->execute(['password' => $passwordHash, 'id' => $userId]);
    }

    // --- Feedback Operations ---

    public function addFeedback($placeId, $rating, $message, $name = '', $contact = null) {
        $stmt = $this->pdo->prepare("INSERT INTO feedback (place_id, rating, message, name, contact, status, is_archived) VALUES (:place_id, :rating, :message, :name, :contact, 'pending', 0)");
        return $stmt->execute([
            'place_id' => $placeId,
            'rating' => (int)$rating,
            'message' => $message,
            'name' => $name,
            'contact' => $contact
        ]);
    }

    public function getFeedbackByOwnerId($ownerId, $includeArchived = false) {
        $sql = "SELECT f.*, b.business_name 
                FROM feedback f 
                JOIN businesses b ON f.place_id = b.place_id 
                WHERE b.owner_id = :owner_id";
        if (!$includeArchived) {
            $sql .= " AND f.is_archived = 0";
        }
        $sql .= " ORDER BY f.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['owner_id' => $ownerId]);
        return $stmt->fetchAll();
    }

    public function getFeedbackById($id) {
        $stmt = $this->pdo->prepare("SELECT f.*, b.business_name FROM feedback f JOIN businesses b ON f.place_id = b.place_id WHERE f.id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function updateFeedbackStatus($id, $status, $placeId = null) {
        if ($placeId !== null) {
            $stmt = $this->pdo->prepare("UPDATE feedback SET status = :status WHERE id = :id AND place_id = :place_id");
            return $stmt->execute(['status' => $status, 'id' => $id, 'place_id' => $placeId]);
        }
        $stmt = $this->pdo->prepare("UPDATE feedback SET status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function updateFeedbackNote($id, $note, $placeId = null) {
        if ($placeId !== null) {
            $stmt = $this->pdo->prepare("UPDATE feedback SET internal_note = :note WHERE id = :id AND place_id = :place_id");
            return $stmt->execute(['note' => $note, 'id' => $id, 'place_id' => $placeId]);
        }
        $stmt = $this->pdo->prepare("UPDATE feedback SET internal_note = :note WHERE id = :id");
        return $stmt->execute(['note' => $note, 'id' => $id]);
    }

    public function archiveFeedback($id, $isArchived = 1, $placeId = null) {
        if ($placeId !== null) {
            $stmt = $this->pdo->prepare("UPDATE feedback SET is_archived = :is_archived WHERE id = :id AND place_id = :place_id");
            return $stmt->execute(['is_archived' => (int)$isArchived, 'id' => $id, 'place_id' => $placeId]);
        }
        $stmt = $this->pdo->prepare("UPDATE feedback SET is_archived = :is_archived WHERE id = :id");
        return $stmt->execute(['is_archived' => (int)$isArchived, 'id' => $id]);
    }

    public function ensureSelectedReviewsColumns() {
        try {
            $selectedReviewsCheck = $this->pdo->query("SHOW TABLES LIKE 'selected_reviews'")->fetch();
            if (!$selectedReviewsCheck) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS `selected_reviews` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `place_id` VARCHAR(255) NOT NULL,
                    `review_text` TEXT NOT NULL,
                    `ip_address` VARCHAR(45) DEFAULT NULL,
                    `rating` INT DEFAULT 5,
                    `action_type` VARCHAR(50) DEFAULT 'copied_and_redirected',
                    `language` VARCHAR(50) DEFAULT 'English',
                    `session_token` VARCHAR(100) DEFAULT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_sel_place` (`place_id`),
                    INDEX `idx_sel_created` (`created_at`),
                    CONSTRAINT `fk_selected_reviews_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } else {
                $cols = $this->pdo->query("SHOW COLUMNS FROM `selected_reviews`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('action_type', $cols)) {
                    $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `action_type` VARCHAR(50) DEFAULT 'copied_and_redirected' AFTER `rating`");
                }
                if (!in_array('language', $cols)) {
                    $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `language` VARCHAR(50) DEFAULT 'English' AFTER `action_type`");
                }
                if (!in_array('session_token', $cols)) {
                    $this->pdo->exec("ALTER TABLE `selected_reviews` ADD COLUMN `session_token` VARCHAR(100) DEFAULT NULL AFTER `language`");
                }
            }
            return true;
        } catch (Exception $e) {
            error_log("Failed ensuring selected_reviews columns: " . $e->getMessage());
            return false;
        }
    }

    public function saveSelectedReview($placeId, $reviewText, $ipAddress, $rating = 5, $actionType = 'copied_and_redirected', $language = 'English', $sessionToken = '') {
        $attempt = 0;
        while ($attempt < 2) {
            $attempt++;
            try {
                // Deduplication check: prevent identical draft spamming in short window (30 seconds or same session)
                if (!empty($sessionToken)) {
                    $checkStmt = $this->pdo->prepare("SELECT id FROM selected_reviews 
                                                      WHERE place_id = :place_id 
                                                      AND (session_token = :token OR (review_text = :text AND created_at >= DATE_SUB(NOW(), INTERVAL 30 SECOND))) 
                                                      LIMIT 1");
                    $checkStmt->execute(['place_id' => $placeId, 'token' => $sessionToken, 'text' => $reviewText]);
                    if ($checkStmt->fetch()) {
                        return false; // Deduplicated
                    }

                    $checkStmt = $this->pdo->prepare("SELECT id FROM selected_reviews 
                                                      WHERE place_id = :place_id 
                                                      AND review_text = :text 
                                                      AND created_at >= DATE_SUB(NOW(), INTERVAL 30 SECOND) 
                                                      LIMIT 1");
                    $checkStmt->execute(['place_id' => $placeId, 'text' => $reviewText]);
                    if ($checkStmt->fetch()) {
                        return false; // Deduplicated
                    }
                }

                $stmt = $this->pdo->prepare("INSERT INTO selected_reviews (place_id, review_text, ip_address, rating, action_type, language, session_token) 
                                             VALUES (:place_id, :review_text, :ip_address, :rating, :action_type, :language, :session_token)");
                return $stmt->execute([
                    'place_id' => $placeId,
                    'review_text' => $reviewText,
                    'ip_address' => $ipAddress,
                    'rating' => (int)$rating,
                    'action_type' => $actionType,
                    'language' => $language,
                    'session_token' => $sessionToken
                ]);
            } catch (Exception $e) {
                if ($attempt === 1 && (strpos($e->getMessage(), 'Unknown column') !== false || strpos($e->getMessage(), "doesn't exist") !== false)) {
                    $this->ensureSelectedReviewsColumns();
                    continue;
                }
                error_log("Error in saveSelectedReview: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }

    public function getSelectedReviewsByPlaceId($placeId, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM selected_reviews WHERE place_id = :place_id ORDER BY created_at DESC LIMIT :lim");
            $stmt->bindValue(':place_id', $placeId);
            $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error in getSelectedReviewsByPlaceId: " . $e->getMessage());
            return [];
        }
    }

    // --- OTP Login & Password Reset Operations ---

    public function ensureOtpLoginsTableExists() {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `otp_logins` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `email` VARCHAR(255) NOT NULL,
                `otp_code` VARCHAR(10) NOT NULL,
                `attempts` INT DEFAULT 0,
                `resend_count` INT DEFAULT 0,
                `last_sent_at` DATETIME NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `is_used` TINYINT(1) DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_otp_email` (`email`),
                INDEX `idx_otp_code` (`otp_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            return true;
        } catch (Exception $e) {
            error_log("Failed to ensure otp_logins table: " . $e->getMessage());
            return false;
        }
    }

    public function createOtpLogin($email, $otpCode, $resendCount = 0, $expiresInMinutes = 10) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO otp_logins (email, otp_code, resend_count, last_sent_at, expires_at, is_used) 
                                         VALUES (:email, :otp_code, :resend_count, NOW(), DATE_ADD(NOW(), INTERVAL :mins MINUTE), 0)");
            $stmt->execute([
                'email' => $email,
                'otp_code' => $otpCode,
                'resend_count' => (int)$resendCount,
                'mins' => (int)$expiresInMinutes
            ]);
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || strpos($e->getMessage(), 'otp_logins') !== false) {
                $this->ensureOtpLoginsTableExists();
                $stmt = $this->pdo->prepare("INSERT INTO otp_logins (email, otp_code, resend_count, last_sent_at, expires_at, is_used) 
                                             VALUES (:email, :otp_code, :resend_count, NOW(), DATE_ADD(NOW(), INTERVAL :mins MINUTE), 0)");
                $stmt->execute([
                    'email' => $email,
                    'otp_code' => $otpCode,
                    'resend_count' => (int)$resendCount,
                    'mins' => (int)$expiresInMinutes
                ]);
                return (int)$this->pdo->lastInsertId();
            }
            throw $e;
        }
    }

    public function getLatestOtpLogin($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM otp_logins WHERE email = :email ORDER BY id DESC LIMIT 1");
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || strpos($e->getMessage(), 'otp_logins') !== false) {
                $this->ensureOtpLoginsTableExists();
                return null;
            }
            throw $e;
        }
    }

    public function markOtpLoginUsed($id) {
        try {
            $stmt = $this->pdo->prepare("UPDATE otp_logins SET is_used = 1 WHERE id = :id AND is_used = 0");
            $stmt->execute(['id' => $id]);
            return ($stmt->rowCount() > 0);
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || strpos($e->getMessage(), 'otp_logins') !== false) {
                $this->ensureOtpLoginsTableExists();
                return false;
            }
            throw $e;
        }
    }

    public function incrementOtpAttempts($id) {
        try {
            $stmt = $this->pdo->prepare("UPDATE otp_logins SET attempts = attempts + 1 WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || strpos($e->getMessage(), 'otp_logins') !== false) {
                $this->ensureOtpLoginsTableExists();
                return false;
            }
            throw $e;
        }
    }

    public function invalidateOtpsForEmail($email) {
        try {
            $stmt = $this->pdo->prepare("UPDATE otp_logins SET is_used = 1 WHERE email = :email AND is_used = 0");
            return $stmt->execute(['email' => $email]);
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || strpos($e->getMessage(), 'otp_logins') !== false) {
                $this->ensureOtpLoginsTableExists();
                return false;
            }
            throw $e;
        }
    }

    // --- Feature: Payment Gateway & Transactions ---

    public function ensurePaymentsTableExists() {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `order_id` VARCHAR(100) NOT NULL UNIQUE,
                `user_id` INT NOT NULL,
                `customer_name` VARCHAR(255) DEFAULT NULL,
                `customer_email` VARCHAR(255) DEFAULT NULL,
                `customer_phone` VARCHAR(50) DEFAULT NULL,
                `plan` VARCHAR(50) NOT NULL,
                `amount` DECIMAL(10,2) NOT NULL,
                `currency` VARCHAR(10) DEFAULT 'INR',
                `payment_url` TEXT DEFAULT NULL,
                `status` ENUM('pending','completed','failed','cancelled') DEFAULT 'pending',
                `utr` VARCHAR(100) DEFAULT NULL,
                `gateway` VARCHAR(50) DEFAULT 'webpresspay',
                `coupon_code` VARCHAR(50) DEFAULT NULL,
                `discount_amount` DECIMAL(10, 2) DEFAULT 0.00,
                `referral_code` VARCHAR(50) DEFAULT NULL,
                `raw_response` TEXT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_user_id` (`user_id`),
                INDEX `idx_status` (`status`),
                INDEX `idx_order_id` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Migration: Ensure snapshot columns exist if table was created previously without them
            $this->ensureColumnExists('payments', 'customer_name', "VARCHAR(255) DEFAULT NULL");
            $this->ensureColumnExists('payments', 'customer_email', "VARCHAR(255) DEFAULT NULL");
            $this->ensureColumnExists('payments', 'customer_phone', "VARCHAR(50) DEFAULT NULL");
            $this->ensureColumnExists('payments', 'coupon_code', "VARCHAR(50) DEFAULT NULL");
            $this->ensureColumnExists('payments', 'discount_amount', "DECIMAL(10, 2) DEFAULT 0.00");
            $this->ensureColumnExists('payments', 'referral_code', "VARCHAR(50) DEFAULT NULL");

            // Ensure gateway accepts all active modules (razorpay, cashfree, payu, paypal, webpresspay, manual_upi)
            try {
                $this->pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `gateway` VARCHAR(50) DEFAULT 'webpresspay'");
            } catch (Exception $gwAltEx) {}

            // Auto-heal existing payments where snapshot customer_email is missing
            try {
                $this->pdo->exec("
                    UPDATE payments p 
                    LEFT JOIN users u ON p.user_id = u.id 
                    LEFT JOIN export_leads el ON p.user_id = el.user_id 
                    SET 
                        p.customer_name = COALESCE(p.customer_name, u.name, el.user_name),
                        p.customer_email = COALESCE(p.customer_email, u.email, el.user_email),
                        p.customer_phone = COALESCE(p.customer_phone, u.phone, el.user_phone)
                    WHERE p.customer_email IS NULL OR p.customer_name IS NULL
                ");
            } catch (Exception $healEx) {}

            return true;
        } catch (Exception $e) {
            error_log("Failed to ensure payments table: " . $e->getMessage());
            return false;
        }
    }

    public function createPaymentRecord($orderId, $userId, $plan, $amount, $paymentUrl = null, $gateway = 'webpresspay', $couponCode = null, $discountAmount = 0.00, $referralCode = null, $customerName = null, $customerEmail = null, $customerPhone = null) {
        $coupon = !empty($couponCode) ? strtoupper(trim($couponCode)) : null;
        $discount = (float)$discountAmount;
        $refCode = !empty($referralCode) ? trim($referralCode) : null;

        // Auto-resolve customer snapshot from users table if not provided
        if (empty($customerEmail) || empty($customerName)) {
            $user = $this->getUserById($userId);
            if ($user) {
                $customerName = $customerName ?: ($user['name'] ?? null);
                $customerEmail = $customerEmail ?: ($user['email'] ?? null);
                $customerPhone = $customerPhone ?: ($user['phone'] ?? null);
            }
        }

        try {
            $stmt = $this->pdo->prepare("INSERT INTO payments (order_id, user_id, customer_name, customer_email, customer_phone, plan, amount, payment_url, gateway, coupon_code, discount_amount, referral_code, status) VALUES (:order_id, :user_id, :customer_name, :customer_email, :customer_phone, :plan, :amount, :payment_url, :gateway, :coupon_code, :discount_amount, :referral_code, 'pending') ON DUPLICATE KEY UPDATE payment_url = VALUES(payment_url), gateway = VALUES(gateway), status = VALUES(status), coupon_code = VALUES(coupon_code), discount_amount = VALUES(discount_amount), referral_code = VALUES(referral_code), customer_name = COALESCE(VALUES(customer_name), customer_name), customer_email = COALESCE(VALUES(customer_email), customer_email), customer_phone = COALESCE(VALUES(customer_phone), customer_phone)");
            $stmt->execute([
                'order_id'        => $orderId,
                'user_id'         => (int)$userId,
                'customer_name'   => $customerName,
                'customer_email'  => $customerEmail,
                'customer_phone'  => $customerPhone,
                'plan'            => $plan,
                'amount'          => (float)$amount,
                'payment_url'     => $paymentUrl,
                'gateway'         => $gateway,
                'coupon_code'     => $coupon,
                'discount_amount' => $discount,
                'referral_code'   => $refCode
            ]);
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || $e->getCode() == '42S22' || strpos($e->getMessage(), 'payments') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $this->ensurePaymentsTableExists();
                $stmt = $this->pdo->prepare("INSERT INTO payments (order_id, user_id, customer_name, customer_email, customer_phone, plan, amount, payment_url, gateway, coupon_code, discount_amount, referral_code, status) VALUES (:order_id, :user_id, :customer_name, :customer_email, :customer_phone, :plan, :amount, :payment_url, :gateway, :coupon_code, :discount_amount, :referral_code, 'pending') ON DUPLICATE KEY UPDATE payment_url = VALUES(payment_url), gateway = VALUES(gateway), status = VALUES(status), coupon_code = VALUES(coupon_code), discount_amount = VALUES(discount_amount), referral_code = VALUES(referral_code), customer_name = COALESCE(VALUES(customer_name), customer_name), customer_email = COALESCE(VALUES(customer_email), customer_email), customer_phone = COALESCE(VALUES(customer_phone), customer_phone)");
                $stmt->execute([
                    'order_id'        => $orderId,
                    'user_id'         => (int)$userId,
                    'customer_name'   => $customerName,
                    'customer_email'  => $customerEmail,
                    'customer_phone'  => $customerPhone,
                    'plan'            => $plan,
                    'amount'          => (float)$amount,
                    'payment_url'     => $paymentUrl,
                    'gateway'         => $gateway,
                    'coupon_code'     => $coupon,
                    'discount_amount' => $discount,
                    'referral_code'   => $refCode
                ]);
                return (int)$this->pdo->lastInsertId();
            }
            throw $e;
        }
    }

    public function updatePaymentStatus($orderId, $status, $utr = null, $rawResponse = null) {
        if (!in_array($status, ['completed', 'failed'], true))
            return $this->updatePaymentStatusInternal($orderId, $status, $utr, $rawResponse);
        require_once __DIR__ . '/../coupons/CouponService.php';
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) $this->pdo->beginTransaction();
        try {
            $result = $this->updatePaymentStatusInternal($orderId, $status, $utr, $rawResponse);
            $q = $this->pdo->prepare('SELECT status FROM payments WHERE order_id = ?');
            $q->execute([$orderId]);
            if ($q->fetchColumn() === $status) CouponService::sync($this->pdo, $orderId, $status);
            if ($ownsTransaction) $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    private function updatePaymentStatusInternal($orderId, $status, $utr = null, $rawResponse = null) {
        try {
            $isComplete = ($status === 'completed');
            $sql = $isComplete
                ? "UPDATE payments SET status = :status, utr = COALESCE(:utr, utr), raw_response = COALESCE(:raw_response, raw_response) WHERE order_id = :order_id AND (status != 'completed' OR status IS NULL)"
                : "UPDATE payments SET status = :status, utr = COALESCE(:utr, utr), raw_response = COALESCE(:raw_response, raw_response) WHERE order_id = :order_id AND (status != 'completed' OR status IS NULL)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'status' => $status,
                'utr' => $utr,
                'raw_response' => is_array($rawResponse) ? json_encode($rawResponse) : $rawResponse,
                'order_id' => $orderId
            ]);
            return $isComplete ? ($stmt->rowCount() > 0) : true;
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || $e->getCode() == '42S22' || strpos($e->getMessage(), 'payments') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $this->ensurePaymentsTableExists();
                $isComplete = ($status === 'completed');
                $sql = $isComplete
                    ? "UPDATE payments SET status = :status, utr = COALESCE(:utr, utr), raw_response = COALESCE(:raw_response, raw_response) WHERE order_id = :order_id AND (status != 'completed' OR status IS NULL)"
                    : "UPDATE payments SET status = :status, utr = COALESCE(:utr, utr), raw_response = COALESCE(:raw_response, raw_response) WHERE order_id = :order_id AND (status != 'completed' OR status IS NULL)";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    'status' => $status,
                    'utr' => $utr,
                    'raw_response' => is_array($rawResponse) ? json_encode($rawResponse) : $rawResponse,
                    'order_id' => $orderId
                ]);
                return $isComplete ? ($stmt->rowCount() > 0) : true;
            }
            throw $e;
        }
    }

    public function getPaymentByOrderId($orderId) {
        try {
            $stmt = $this->pdo->prepare("SELECT p.*, 
                COALESCE(p.customer_name, u.name, el.user_name) as user_name, 
                COALESCE(p.customer_email, u.email, el.user_email) as user_email, 
                COALESCE(p.customer_phone, u.phone, el.user_phone) as user_phone,
                u.id as active_user_id,
                el.is_deleted_account
                FROM payments p 
                LEFT JOIN users u ON p.user_id = u.id 
                LEFT JOIN export_leads el ON p.user_id = el.user_id 
                WHERE p.order_id = :order_id LIMIT 1");
            $stmt->execute(['order_id' => $orderId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || $e->getCode() == '42S22' || strpos($e->getMessage(), 'payments') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $this->ensurePaymentsTableExists();
                return null;
            }
            throw $e;
        }
    }

    public function getPaymentsList($limit = 50, $offset = 0) {
        try {
            $limit = max(1, (int)$limit);
            $offset = max(0, (int)$offset);
            $stmt = $this->pdo->prepare("SELECT p.*, 
                COALESCE(p.customer_name, u.name, el.user_name) as user_name, 
                COALESCE(p.customer_email, u.email, el.user_email) as user_email, 
                COALESCE(p.customer_phone, u.phone, el.user_phone) as user_phone,
                u.id as active_user_id,
                el.is_deleted_account
                FROM payments p 
                LEFT JOIN users u ON p.user_id = u.id 
                LEFT JOIN export_leads el ON p.user_id = el.user_id 
                ORDER BY p.id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || $e->getCode() == '42S22' || strpos($e->getMessage(), 'payments') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $this->ensurePaymentsTableExists();
                return [];
            }
            throw $e;
        }
    }

    public function getUserPayments($userId, $limit = 50) {
        try {
            $limit = max(1, (int)$limit);
            $stmt = $this->pdo->prepare("SELECT * FROM payments WHERE user_id = :user_id ORDER BY id DESC LIMIT :limit");
            $stmt->bindValue(':user_id', (int)$userId, \PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() == '42S02' || $e->getCode() == '42S22' || strpos($e->getMessage(), 'payments') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $this->ensurePaymentsTableExists();
                return [];
            }
            throw $e;
        }
    }

    public function ensureDebugLogsTableExists() {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `debug_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `category` VARCHAR(100) NOT NULL,
                `message` TEXT NOT NULL,
                `details` LONGTEXT DEFAULT NULL,
                `is_fixed` TINYINT(1) DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {}
    }

    // ═══════════════════════════════════════════════════════════
    // REFERRAL PROGRAM METHODS
    // ═══════════════════════════════════════════════════════════

    public function getUserByReferralCode($code) {
        $code = trim($code);
        if (empty($code)) return null;
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE referral_code = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }

    public function updateUserReferralCode($userId, $newCode) {
        $newCode = trim($newCode);
        if (empty($newCode) || !preg_match('/^[a-zA-Z0-9_-]{3,30}$/', $newCode)) {
            return ['success' => false, 'error' => 'Invalid code format. Use 3-30 letters or numbers.'];
        }
        if (ctype_digit($newCode)) {
            return ['success' => false, 'error' => 'Referral code cannot be only numbers. Please include letters.'];
        }
        // Check uniqueness
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE referral_code = :code AND id != :id LIMIT 1");
        $stmt->execute(['code' => $newCode, 'id' => $userId]);
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'This referral code is already taken. Please pick another.'];
        }

        $upd = $this->pdo->prepare("UPDATE users SET referral_code = :code WHERE id = :id");
        $res = $upd->execute(['code' => $newCode, 'id' => $userId]);
        return ['success' => $res, 'code' => $newCode];
    }

    // ── DEDICATED REFERRAL PARTNER METHODS (SEPARATE SYSTEM) ──

    public function generateUniqueReferralPartnerCode($seed = '') {
        $prefix = '';
        if (!empty($seed)) {
            $parts = explode('@', (string)$seed);
            $rawPrefix = preg_replace('/[^a-zA-Z]/', '', $parts[0]);
            if (strlen($rawPrefix) >= 3) {
                $prefix = strtoupper(substr($rawPrefix, 0, 6));
            }
        }
        if (empty($prefix)) {
            $prefix = 'PARTNER';
        }

        $maxAttempts = 100;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $suffix = (string)rand(10, 999);
            $code = $prefix . $suffix;
            $stmt = $this->pdo->prepare("SELECT id FROM referral_partners WHERE referral_code = :code LIMIT 1");
            $stmt->execute(['code' => $code]);
            if (!$stmt->fetch()) {
                return $code;
            }
        }
        return $prefix . rand(10, 999);
    }

    public function createReferralPartner($name, $email, $passwordHash, $phone = '') {
        $seed = !empty($email) ? $email : $name;
        $code = $this->generateUniqueReferralPartnerCode($seed);
        $stmt = $this->pdo->prepare("
            INSERT INTO referral_partners (name, email, password, phone, referral_code, status, created_at) 
            VALUES (:name, :email, :password, :phone, :code, 'active', NOW())
        ");
        $stmt->execute([
            'name' => $name,
            'email' => strtolower(trim($email)),
            'password' => $passwordHash,
            'phone' => trim($phone),
            'code' => $code
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getReferralPartnerByEmail($email) {
        $email = strtolower(trim($email));
        if (empty($email)) return null;
        $stmt = $this->pdo->prepare("SELECT * FROM referral_partners WHERE LOWER(email) = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    public function getReferralPartnerById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM referral_partners WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => (int)$id]);
        return $stmt->fetch();
    }

    public function getReferralPartnerByCode($code) {
        $code = trim($code);
        if (empty($code)) return null;
        $stmt = $this->pdo->prepare("SELECT * FROM referral_partners WHERE referral_code = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }

    public function updateReferralPartnerLastLogin($id) {
        $stmt = $this->pdo->prepare("UPDATE referral_partners SET last_login_at = NOW() WHERE id = :id");
        return $stmt->execute(['id' => (int)$id]);
    }

    public function updateReferralPartnerCode($partnerId, $newCode) {
        $newCode = trim($newCode);
        if (empty($newCode) || !preg_match('/^[a-zA-Z0-9_-]{3,30}$/', $newCode)) {
            return ['success' => false, 'error' => 'Invalid code format. Use 3-30 letters or numbers.'];
        }
        if (ctype_digit($newCode)) {
            return ['success' => false, 'error' => 'Referral code cannot be only numbers. Please include letters.'];
        }
        $stmt = $this->pdo->prepare("SELECT id FROM referral_partners WHERE referral_code = :code AND id != :id LIMIT 1");
        $stmt->execute(['code' => $newCode, 'id' => (int)$partnerId]);
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'This referral code is already taken. Please pick another.'];
        }
        $upd = $this->pdo->prepare("UPDATE referral_partners SET referral_code = :code WHERE id = :id");
        $res = $upd->execute(['code' => $newCode, 'id' => (int)$partnerId]);
        return ['success' => $res, 'code' => $newCode];
    }

    public function getReferralPartnerStats($partnerId) {
        $partner = $this->getReferralPartnerById($partnerId);
        if (!$partner) return null;

        $refCode = $partner['referral_code'] ?? '';
        if (empty($refCode)) {
            $refCode = $this->generateUniqueReferralPartnerCode($partner['email'] ?? $partner['name'] ?? '');
            $this->pdo->prepare("UPDATE referral_partners SET referral_code = :code WHERE id = :id")->execute(['code' => $refCode, 'id' => $partnerId]);
            $partner['referral_code'] = $refCode;
        }

        // Clicks
        $clicksStmt = $this->pdo->prepare("SELECT COUNT(*) FROM referral_clicks WHERE partner_id = :pid OR referral_code = :code");
        $clicksStmt->execute(['pid' => $partnerId, 'code' => $refCode]);
        $clicksCount = (int)$clicksStmt->fetchColumn();

        // Referrals (Users in users table who registered with this partner's code)
        $refStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by_code = :code");
        $refStmt->execute(['code' => $refCode]);
        $referralCount = (int)$refStmt->fetchColumn();

        // Onboarded businesses
        $bizStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT b.id) 
            FROM businesses b 
            JOIN users u ON b.owner_id = u.id 
            WHERE u.referred_by_code = :code
        ");
        $bizStmt->execute(['code' => $refCode]);
        $onboardedBizCount = (int)$bizStmt->fetchColumn();

        // Total earnings
        $earnStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE partner_id = :pid AND status IN ('credited', 'paid')");
        $earnStmt->execute(['pid' => $partnerId]);
        $totalEarnings = (float)$earnStmt->fetchColumn();

        // Paid earnings
        $paidStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE partner_id = :pid AND status = 'paid'");
        $paidStmt->execute(['pid' => $partnerId]);
        $paidEarnings = (float)$paidStmt->fetchColumn();

        // Credited (unpaid) earnings
        $credStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE partner_id = :pid AND status = 'credited'");
        $credStmt->execute(['pid' => $partnerId]);
        $creditedEarnings = (float)$credStmt->fetchColumn();

        // Pending partner withdrawals
        $withStmt = $this->pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM referral_partner_withdrawals WHERE partner_id = :pid AND status = 'pending'");
        $withStmt->execute(['pid' => $partnerId]);
        $pendingWithdrawal = (float)$withStmt->fetchColumn();

        $availableBalance = max(0, $creditedEarnings - $pendingWithdrawal);

        return [
            'id' => $partner['id'],
            'name' => $partner['name'],
            'email' => $partner['email'],
            'phone' => $partner['phone'],
            'referral_code' => $refCode,
            'total_clicks' => $clicksCount,
            'total_referrals' => $referralCount,
            'onboarded_businesses' => $onboardedBizCount,
            'total_earnings' => $totalEarnings,
            'paid_earnings' => $paidEarnings,
            'credited_earnings' => $creditedEarnings,
            'pending_withdrawals' => $pendingWithdrawal,
            'available_balance' => $availableBalance
        ];
    }

    public function getReferralPartnerCommissions($partnerId, $limit = 100) {
        $stmt = $this->pdo->prepare("
            SELECT rc.*, u.name AS referred_user_name, u.email AS referred_user_email 
            FROM referral_commissions rc
            LEFT JOIN users u ON rc.referred_user_id = u.id
            WHERE rc.partner_id = :pid 
            ORDER BY rc.created_at DESC 
            LIMIT :lim
        ");
        $stmt->bindValue(':pid', (int)$partnerId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getReferralPartnerPayoutDetails($partnerId) {
        $stmt = $this->pdo->prepare("SELECT * FROM referral_partner_payout_details WHERE partner_id = :pid LIMIT 1");
        $stmt->execute(['pid' => (int)$partnerId]);
        return $stmt->fetch();
    }

    public function saveReferralPartnerPayoutDetails($partnerId, array $data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO referral_partner_payout_details (partner_id, full_name, upi_id, bank_name, account_number, ifsc_code) 
            VALUES (:pid, :full_name, :upi_id, :bank_name, :account_number, :ifsc_code)
            ON DUPLICATE KEY UPDATE 
                full_name = VALUES(full_name),
                upi_id = VALUES(upi_id),
                bank_name = VALUES(bank_name),
                account_number = VALUES(account_number),
                ifsc_code = VALUES(ifsc_code)
        ");
        return $stmt->execute([
            'pid' => (int)$partnerId,
            'full_name' => $data['full_name'] ?? '',
            'upi_id' => $data['upi_id'] ?? '',
            'bank_name' => $data['bank_name'] ?? '',
            'account_number' => $data['account_number'] ?? '',
            'ifsc_code' => $data['ifsc_code'] ?? ''
        ]);
    }

    public function requestReferralPartnerWithdrawal($partnerId, $amount, $method, $details) {
        $stats = $this->getReferralPartnerStats($partnerId);
        if (!$stats) {
            return ['success' => false, 'error' => 'Partner account not found.'];
        }

        $minLimit = 1000.00;
        if ($amount < $minLimit) {
            return ['success' => false, 'error' => "Minimum withdrawal amount is ₹" . number_format($minLimit, 2) . "."];
        }

        if ($amount > $stats['available_balance']) {
            return ['success' => false, 'error' => "Insufficient available balance. You currently have ₹" . number_format($stats['available_balance'], 2) . " available to withdraw."];
        }

        $detailsStr = is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : (string)$details;

        $stmt = $this->pdo->prepare("
            INSERT INTO referral_partner_withdrawals (partner_id, amount, payout_method, payout_details, status) 
            VALUES (:pid, :amount, :method, :details, 'pending')
        ");
        $res = $stmt->execute([
            'pid' => (int)$partnerId,
            'amount' => $amount,
            'method' => $method,
            'details' => $detailsStr
        ]);

        return ['success' => $res, 'id' => $this->pdo->lastInsertId()];
    }

    public function getReferralPartnerWithdrawals($partnerId) {
        $stmt = $this->pdo->prepare("SELECT * FROM referral_partner_withdrawals WHERE partner_id = :pid ORDER BY requested_at DESC");
        $stmt->execute(['pid' => (int)$partnerId]);
        return $stmt->fetchAll();
    }

    public function updateReferralPartnerWithdrawalStatus($withdrawalId, $status, $adminNotes = '') {
        $stmt = $this->pdo->prepare("UPDATE referral_partner_withdrawals SET status = :status, admin_notes = :notes, processed_at = NOW() WHERE id = :id");
        $res = $stmt->execute([
            'status' => $status,
            'notes' => $adminNotes,
            'id' => (int)$withdrawalId
        ]);

        if ($res && $status === 'completed') {
            $wStmt = $this->pdo->prepare("SELECT partner_id, amount FROM referral_partner_withdrawals WHERE id = :id");
            $wStmt->execute(['id' => (int)$withdrawalId]);
            $w = $wStmt->fetch();
            if ($w) {
                $partnerId = (int)$w['partner_id'];
                $amountToCover = (float)$w['amount'];
                $credComms = $this->pdo->prepare("SELECT id, commission_amount FROM referral_commissions WHERE partner_id = :pid AND status = 'credited' ORDER BY created_at ASC");
                $credComms->execute(['pid' => $partnerId]);
                $comms = $credComms->fetchAll();
                $updateComm = $this->pdo->prepare("UPDATE referral_commissions SET status = 'paid' WHERE id = :id");
                foreach ($comms as $comm) {
                    if ($amountToCover <= 0) break;
                    $updateComm->execute(['id' => $comm['id']]);
                    $amountToCover -= (float)$comm['commission_amount'];
                }
            }
        }
        return $res;
    }

    public function recordReferralClick($code, $ip = null, $userAgent = null) {
        try {
            $partner = $this->getReferralPartnerByCode($code);
            $partnerId = $partner ? (int)$partner['id'] : null;

            $referrerId = null;
            if (!$partnerId) {
                $user = $this->getUserByReferralCode($code);
                $referrerId = $user ? (int)$user['id'] : null;
            }

            $stmt = $this->pdo->prepare("INSERT INTO referral_clicks (referral_code, referrer_user_id, partner_id, ip_address, user_agent) VALUES (:code, :referrer, :partner_id, :ip, :ua)");
            return $stmt->execute([
                'code' => $code,
                'referrer' => $referrerId,
                'partner_id' => $partnerId,
                'ip' => $ip,
                'ua' => substr($userAgent ?? '', 0, 500)
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getReferralStats($userId) {
        $user = $this->getUserById($userId);
        if (!$user) return null;

        $refCode = $user['referral_code'] ?? '';
        if (empty($refCode)) {
            $refCode = $this->generateUniqueReferralCode($user['email'] ?? $user['name'] ?? '');
            $this->pdo->prepare("UPDATE users SET referral_code = :code WHERE id = :id")->execute(['code' => $refCode, 'id' => $userId]);
            $user['referral_code'] = $refCode;
        }

        // Clicks
        $clicksStmt = $this->pdo->prepare("SELECT COUNT(*) FROM referral_clicks WHERE referrer_user_id = :uid OR referral_code = :code");
        $clicksStmt->execute(['uid' => $userId, 'code' => $refCode]);
        $clicksCount = (int)$clicksStmt->fetchColumn();

        // Referrals (Users who registered with this code)
        $refStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE referrer_user_id = :uid OR referred_by_code = :code");
        $refStmt->execute(['uid' => $userId, 'code' => $refCode]);
        $referralCount = (int)$refStmt->fetchColumn();

        // Onboarded businesses from these referrals
        $bizStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT b.id) 
            FROM businesses b 
            JOIN users u ON b.owner_id = u.id 
            WHERE (u.referrer_user_id = :uid OR u.referred_by_code = :code)
        ");
        $bizStmt->execute(['uid' => $userId, 'code' => $refCode]);
        $onboardedBizCount = (int)$bizStmt->fetchColumn();

        // Total earnings
        $earnStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE referrer_user_id = :uid AND status IN ('credited', 'paid')");
        $earnStmt->execute(['uid' => $userId]);
        $totalEarnings = (float)$earnStmt->fetchColumn();

        // Paid earnings
        $paidStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE referrer_user_id = :uid AND status = 'paid'");
        $paidStmt->execute(['uid' => $userId]);
        $paidEarnings = (float)$paidStmt->fetchColumn();

        // Credited (unpaid) earnings
        $credStmt = $this->pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM referral_commissions WHERE referrer_user_id = :uid AND status = 'credited'");
        $credStmt->execute(['uid' => $userId]);
        $creditedEarnings = (float)$credStmt->fetchColumn();

        // Pending withdrawals
        $withStmt = $this->pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM referral_withdrawals WHERE user_id = :uid AND status = 'pending'");
        $withStmt->execute(['uid' => $userId]);
        $pendingWithdrawal = (float)$withStmt->fetchColumn();

        $availableBalance = max(0, $creditedEarnings - $pendingWithdrawal);

        return [
            'referral_code' => $refCode,
            'total_clicks' => $clicksCount,
            'total_referrals' => $referralCount,
            'onboarded_businesses' => $onboardedBizCount,
            'total_earnings' => $totalEarnings,
            'paid_earnings' => $paidEarnings,
            'credited_earnings' => $creditedEarnings,
            'pending_withdrawals' => $pendingWithdrawal,
            'available_balance' => $availableBalance
        ];
    }

    public function getReferralCommissions($userId, $limit = 100) {
        $stmt = $this->pdo->prepare("
            SELECT rc.*, u.name AS referred_user_name, u.email AS referred_user_email 
            FROM referral_commissions rc
            LEFT JOIN users u ON rc.referred_user_id = u.id
            WHERE rc.referrer_user_id = :uid 
            ORDER BY rc.created_at DESC 
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', (int)$userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getReferralPayoutDetails($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM referral_payout_details WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetch();
    }

    public function saveReferralPayoutDetails($userId, array $data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO referral_payout_details (user_id, full_name, upi_id, bank_name, account_number, ifsc_code) 
            VALUES (:uid, :full_name, :upi_id, :bank_name, :account_number, :ifsc_code)
            ON DUPLICATE KEY UPDATE 
                full_name = VALUES(full_name),
                upi_id = VALUES(upi_id),
                bank_name = VALUES(bank_name),
                account_number = VALUES(account_number),
                ifsc_code = VALUES(ifsc_code)
        ");
        return $stmt->execute([
            'uid' => $userId,
            'full_name' => $data['full_name'] ?? '',
            'upi_id' => $data['upi_id'] ?? '',
            'bank_name' => $data['bank_name'] ?? '',
            'account_number' => $data['account_number'] ?? '',
            'ifsc_code' => $data['ifsc_code'] ?? ''
        ]);
    }

    public function requestReferralWithdrawal($userId, $amount, $method, $details) {
        $stats = $this->getReferralStats($userId);
        if (!$stats) {
            return ['success' => false, 'error' => 'User not found.'];
        }

        $minLimit = 1000.00;
        if ($amount < $minLimit) {
            return ['success' => false, 'error' => "Minimum withdrawal amount is ₹" . number_format($minLimit, 2) . "."];
        }

        if ($amount > $stats['available_balance']) {
            return ['success' => false, 'error' => "Insufficient available balance. You currently have ₹" . number_format($stats['available_balance'], 2) . " available to withdraw."];
        }

        $detailsStr = is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : (string)$details;

        $stmt = $this->pdo->prepare("
            INSERT INTO referral_withdrawals (user_id, amount, payout_method, payout_details, status) 
            VALUES (:uid, :amount, :method, :details, 'pending')
        ");
        $res = $stmt->execute([
            'uid' => $userId,
            'amount' => $amount,
            'method' => $method,
            'details' => $detailsStr
        ]);

        return ['success' => $res, 'id' => $this->pdo->lastInsertId()];
    }

    public function getUserReferralWithdrawals($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM referral_withdrawals WHERE user_id = :uid ORDER BY requested_at DESC");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAllReferralsForAdmin() {
        // 1. Referral Partners Overview (Dedicated referral_partners table)
        $partnersStmt = $this->pdo->query("
            SELECT 
                rp.id, rp.name, rp.email, rp.phone, rp.referral_code, rp.status, rp.created_at, rp.last_login_at,
                'Partner' AS partner_type,
                pd.full_name AS payout_name, pd.upi_id, pd.bank_name, pd.account_number, pd.ifsc_code,
                COUNT(DISTINCT u.id) AS referred_users_count,
                COUNT(DISTINCT b.id) AS onboarded_businesses_count,
                COALESCE(SUM(rc.commission_amount), 0) AS total_commission_earned
            FROM referral_partners rp
            LEFT JOIN referral_partner_payout_details pd ON rp.id = pd.partner_id
            LEFT JOIN users u ON (u.referred_by_code = rp.referral_code AND rp.referral_code IS NOT NULL AND rp.referral_code != '')
            LEFT JOIN businesses b ON (u.id = b.owner_id)
            LEFT JOIN referral_commissions rc ON (rp.id = rc.partner_id AND rc.status IN ('credited', 'paid'))
            GROUP BY rp.id
            ORDER BY total_commission_earned DESC, referred_users_count DESC
        ");
        $partners = $partnersStmt ? $partnersStmt->fetchAll() : [];

        // 2. All Commissions (attributed to either partner or user)
        $commStmt = $this->pdo->query("
            SELECT 
                rc.*,
                COALESCE(rp.name, uRef.name, 'Partner') AS referrer_name,
                COALESCE(rp.email, uRef.email, '') AS referrer_email,
                COALESCE(rp.referral_code, uRef.referral_code, '') AS referral_code,
                IF(rc.partner_id IS NOT NULL, 'Partner', 'User') AS partner_type,
                uBuy.name AS buyer_name, uBuy.email AS buyer_email
            FROM referral_commissions rc
            LEFT JOIN referral_partners rp ON rc.partner_id = rp.id
            LEFT JOIN users uRef ON rc.referrer_user_id = uRef.id
            LEFT JOIN users uBuy ON rc.referred_user_id = uBuy.id
            ORDER BY rc.created_at DESC
        ");
        $commissions = $commStmt ? $commStmt->fetchAll() : [];

        // 3. All withdrawal requests (from both dedicated referral_partner_withdrawals and referral_withdrawals)
        $withStmt = $this->pdo->query("
            SELECT 
                rpw.id, rpw.partner_id AS user_id, rpw.amount, rpw.payout_method, rpw.payout_details,
                rpw.status, rpw.admin_notes, rpw.requested_at, rpw.processed_at,
                1 AS is_partner_withdrawal,
                rp.name AS user_name, rp.email AS user_email, rp.referral_code,
                pd.upi_id, pd.bank_name, pd.account_number, pd.ifsc_code, pd.full_name AS bank_holder_name
            FROM referral_partner_withdrawals rpw
            JOIN referral_partners rp ON rpw.partner_id = rp.id
            LEFT JOIN referral_partner_payout_details pd ON rp.id = pd.partner_id

            UNION ALL

            SELECT 
                rw.id, rw.user_id, rw.amount, rw.payout_method, rw.payout_details,
                rw.status, rw.admin_notes, rw.requested_at, rw.processed_at,
                0 AS is_partner_withdrawal,
                u.name AS user_name, u.email AS user_email, u.referral_code,
                pd2.upi_id, pd2.bank_name, pd2.account_number, pd2.ifsc_code, pd2.full_name AS bank_holder_name
            FROM referral_withdrawals rw
            JOIN users u ON rw.user_id = u.id
            LEFT JOIN referral_payout_details pd2 ON u.id = pd2.user_id

            ORDER BY requested_at DESC
        ");
        $withdrawals = $withStmt ? $withStmt->fetchAll() : [];

        // 4. Aggregate metrics
        $totalCommissionPaid = 0;
        $totalCommissionPending = 0;
        foreach ($commissions as $c) {
            if ($c['status'] === 'paid') {
                $totalCommissionPaid += (float)$c['commission_amount'];
            } elseif ($c['status'] === 'credited') {
                $totalCommissionPending += (float)$c['commission_amount'];
            }
        }

        $totalReferralPartners = count($partners);
        $totalReferredCustomers = (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE referrer_user_id IS NOT NULL OR (referred_by_code IS NOT NULL AND referred_by_code != '')")->fetchColumn();
        $totalOnboardedBusinesses = (int)$this->pdo->query("
            SELECT COUNT(DISTINCT b.id) 
            FROM businesses b 
            JOIN users u ON b.owner_id = u.id 
            WHERE u.referrer_user_id IS NOT NULL OR (u.referred_by_code IS NOT NULL AND u.referred_by_code != '')
        ")->fetchColumn();

        return [
            'partners' => $partners,
            'commissions' => $commissions,
            'withdrawals' => $withdrawals,
            'metrics' => [
                'total_partners' => $totalReferralPartners,
                'total_referred_customers' => $totalReferredCustomers,
                'total_onboarded_businesses' => $totalOnboardedBusinesses,
                'total_commission_paid' => $totalCommissionPaid,
                'total_commission_pending' => $totalCommissionPending,
                'total_commission_all' => $totalCommissionPaid + $totalCommissionPending
            ]
        ];
    }

    public function updateWithdrawalStatus($withdrawalId, $status, $adminNotes = '', $isPartnerWithdrawal = true) {
        if ($isPartnerWithdrawal) {
            $stmt = $this->pdo->prepare("UPDATE referral_partner_withdrawals SET status = :status, admin_notes = :notes, processed_at = NOW() WHERE id = :id");
            $res = $stmt->execute([
                'status' => $status,
                'notes' => $adminNotes,
                'id' => (int)$withdrawalId
            ]);

            if ($res && $status === 'completed') {
                $wStmt = $this->pdo->prepare("SELECT partner_id, amount FROM referral_partner_withdrawals WHERE id = :id");
                $wStmt->execute(['id' => (int)$withdrawalId]);
                $w = $wStmt->fetch();
                if ($w) {
                    $partnerId = (int)$w['partner_id'];
                    $amountToCover = (float)$w['amount'];
                    $credComms = $this->pdo->prepare("SELECT id, commission_amount FROM referral_commissions WHERE partner_id = :pid AND status = 'credited' ORDER BY created_at ASC");
                    $credComms->execute(['pid' => $partnerId]);
                    $comms = $credComms->fetchAll();
                    $updateComm = $this->pdo->prepare("UPDATE referral_commissions SET status = 'paid' WHERE id = :id");
                    foreach ($comms as $comm) {
                        if ($amountToCover <= 0) break;
                        $updateComm->execute(['id' => $comm['id']]);
                        $amountToCover -= (float)$comm['commission_amount'];
                    }
                }
            }
            return $res;
        }

        $stmt = $this->pdo->prepare("UPDATE referral_withdrawals SET status = :status, admin_notes = :notes, processed_at = NOW() WHERE id = :id");
        $res = $stmt->execute([
            'status' => $status,
            'notes' => $adminNotes,
            'id' => (int)$withdrawalId
        ]);

        if ($res && $status === 'completed') {
            $wStmt = $this->pdo->prepare("SELECT user_id, amount FROM referral_withdrawals WHERE id = :id");
            $wStmt->execute(['id' => $withdrawalId]);
            $w = $wStmt->fetch();
            if ($w) {
                $userId = (int)$w['user_id'];
                $amountToCover = (float)$w['amount'];
                $credComms = $this->pdo->prepare("SELECT id, commission_amount FROM referral_commissions WHERE referrer_user_id = :uid AND status = 'credited' ORDER BY created_at ASC");
                $credComms->execute(['uid' => $userId]);
                $comms = $credComms->fetchAll();
                $updateComm = $this->pdo->prepare("UPDATE referral_commissions SET status = 'paid' WHERE id = :id");
                foreach ($comms as $comm) {
                    if ($amountToCover <= 0) break;
                    $updateComm->execute(['id' => $comm['id']]);
                    $amountToCover -= (float)$comm['commission_amount'];
                }
            }
        }
        return $res;
    }

    // ═══════════════════════════════════════════════════════════
    // ADVANCED EXPORT SYSTEM / EXPORT LEADS
    // ═══════════════════════════════════════════════════════════

    public function syncExportLead($userId) {
        try {
            $user = $this->getUserById($userId);
            if (!$user || ($user['role'] ?? '') === 'admin') {
                return false;
            }
            $biz = $this->getBusinessByOwnerId($userId);
            $bizPlaceId = !empty($biz['place_id']) ? $biz['place_id'] : null;

            // Check if a lead entry already exists for this user
            $existingLeadId = null;
            if ($bizPlaceId !== null) {
                $chk = $this->pdo->prepare("SELECT id FROM export_leads WHERE user_id = :uid AND business_id = :bid LIMIT 1");
                $chk->execute(['uid' => $user['id'], 'bid' => $bizPlaceId]);
                $existingLeadId = $chk->fetchColumn();
            } else {
                $chk = $this->pdo->prepare("SELECT id FROM export_leads WHERE user_id = :uid AND (business_id IS NULL OR business_id = '') LIMIT 1");
                $chk->execute(['uid' => $user['id']]);
                $existingLeadId = $chk->fetchColumn();
            }

            if ($existingLeadId) {
                $upd = $this->pdo->prepare("
                    UPDATE export_leads SET
                        user_name = :user_name,
                        user_email = :user_email,
                        user_phone = :user_phone,
                        account_status = :account_status,
                        last_login_date = :last_login_date,
                        current_plan = :current_plan,
                        plan_expiry_date = :plan_expiry_date,
                        business_id = :business_id,
                        business_name = :business_name,
                        business_website = :business_website,
                        business_address = :business_address,
                        business_phone = :business_phone,
                        google_connected = :google_connected,
                        connected_business_date = :connected_business_date,
                        referred_by_code = :referred_by_code
                    WHERE id = :id
                ");
                return $upd->execute([
                    'id' => $existingLeadId,
                    'user_name' => $user['name'] ?? '',
                    'user_email' => $user['email'] ?? '',
                    'user_phone' => $user['phone'] ?? null,
                    'account_status' => $user['status'] ?? 'active',
                    'last_login_date' => $user['last_login_at'] ?? null,
                    'current_plan' => $user['payment_plan'] ?? 'Free Trial',
                    'plan_expiry_date' => $user['plan_expires_at'] ?? null,
                    'business_id' => $bizPlaceId,
                    'business_name' => $biz['business_name'] ?? null,
                    'business_website' => $biz['website'] ?? null,
                    'business_address' => $biz['address'] ?? null,
                    'business_phone' => $biz['phone'] ?? null,
                    'google_connected' => !empty($biz['google_connected']) ? 1 : 0,
                    'connected_business_date' => $biz['created_at'] ?? null,
                    'referred_by_code' => $user['referred_by_code'] ?? null
                ]);
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO export_leads (
                    user_id, user_name, user_email, user_phone, account_status,
                    registration_date, last_login_date, current_plan, plan_expiry_date,
                    business_id, business_name, business_website, business_address, business_phone,
                    google_connected, connected_business_date, referred_by_code, is_deleted_account
                ) VALUES (
                    :user_id, :user_name, :user_email, :user_phone, :account_status,
                    :registration_date, :last_login_date, :current_plan, :plan_expiry_date,
                    :business_id, :business_name, :business_website, :business_address, :business_phone,
                    :google_connected, :connected_business_date, :referred_by_code, 0
                ) ON DUPLICATE KEY UPDATE
                    user_name = VALUES(user_name),
                    user_email = VALUES(user_email),
                    user_phone = VALUES(user_phone),
                    account_status = VALUES(account_status),
                    last_login_date = VALUES(last_login_date),
                    current_plan = VALUES(current_plan),
                    plan_expiry_date = VALUES(plan_expiry_date),
                    business_name = VALUES(business_name),
                    business_website = VALUES(business_website),
                    business_address = VALUES(business_address),
                    business_phone = VALUES(business_phone),
                    google_connected = VALUES(google_connected),
                    connected_business_date = VALUES(connected_business_date),
                    referred_by_code = VALUES(referred_by_code)
            ");

            return $stmt->execute([
                'user_id' => $user['id'],
                'user_name' => $user['name'] ?? '',
                'user_email' => $user['email'] ?? '',
                'user_phone' => $user['phone'] ?? null,
                'account_status' => $user['status'] ?? 'active',
                'registration_date' => $user['created_at'] ?? date('Y-m-d H:i:s'),
                'last_login_date' => $user['last_login_at'] ?? null,
                'current_plan' => $user['payment_plan'] ?? 'Free Trial',
                'plan_expiry_date' => $user['plan_expires_at'] ?? null,
                'business_id' => $bizPlaceId,
                'business_name' => $biz['business_name'] ?? null,
                'business_website' => $biz['website'] ?? null,
                'business_address' => $biz['address'] ?? null,
                'business_phone' => $biz['phone'] ?? null,
                'google_connected' => !empty($biz['google_connected']) ? 1 : 0,
                'connected_business_date' => $biz['created_at'] ?? null,
                'referred_by_code' => $user['referred_by_code'] ?? null
            ]);
        } catch (Throwable $e) {
            error_log("Failed to sync export lead: " . $e->getMessage());
            return false;
        }
    }

    public function markExportLeadDeleted($userId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE export_leads SET is_deleted_account = 1, deleted_at = NOW(), account_status = 'deleted' WHERE user_id = :user_id");
            return $stmt->execute(['user_id' => (int)$userId]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getExportLeads($filters = []) {
        $sql = "SELECT * FROM export_leads WHERE 1=1";
        $params = [];

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND account_status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['reg_from'])) {
            $sql .= " AND registration_date >= :reg_from";
            $params['reg_from'] = $filters['reg_from'] . ' 00:00:00';
        }

        if (!empty($filters['reg_to'])) {
            $sql .= " AND registration_date <= :reg_to";
            $params['reg_to'] = $filters['reg_to'] . ' 23:59:59';
        }

        if (!empty($filters['onboarding']) && $filters['onboarding'] !== 'all') {
            if ($filters['onboarding'] === 'completed') {
                $sql .= " AND (business_name IS NOT NULL AND business_name != '')";
            } else {
                $sql .= " AND (business_name IS NULL OR business_name = '')";
            }
        }

        if (!empty($filters['plan']) && $filters['plan'] !== 'all') {
            $sql .= " AND current_plan = :plan";
            $params['plan'] = $filters['plan'];
        }

        if (!empty($filters['gmb']) && $filters['gmb'] !== 'all') {
            if ($filters['gmb'] === 'connected') {
                $sql .= " AND google_connected = 1";
            } else {
                $sql .= " AND (google_connected = 0 OR google_connected IS NULL)";
            }
        }

        if (isset($filters['is_deleted']) && $filters['is_deleted'] !== 'all') {
            $sql .= " AND is_deleted_account = :is_del";
            $params['is_del'] = (int)$filters['is_deleted'];
        }

        $sql .= " ORDER BY registration_date DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPdo() {
        return $this->pdo;
    }
}



