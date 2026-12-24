-- SQL Database Schema for AI Google Review Funnel System

CREATE DATABASE IF NOT EXISTS `google_review_funnel` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `google_review_funnel`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'business') NOT NULL DEFAULT 'business',
    `name` VARCHAR(255) NOT NULL,
    `status` VARCHAR(50) DEFAULT 'active',
    `google_id` VARCHAR(255) DEFAULT NULL,
    `google_email` VARCHAR(255) DEFAULT NULL,
    `payment_plan` VARCHAR(100) DEFAULT 'Free Plan',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Businesses Table
CREATE TABLE IF NOT EXISTS `businesses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT NOT NULL,
    `business_name` VARCHAR(255) NOT NULL,
    `address` TEXT NOT NULL,
    `place_id` VARCHAR(255) UNIQUE NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `business_type` VARCHAR(255) NOT NULL,
    `monthly_customers` VARCHAR(100) NOT NULL,
    `discovery_source` VARCHAR(255) NOT NULL,
    `funnel_link` VARCHAR(555) NOT NULL,
    `qr_code_path` VARCHAR(255) NOT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(100) DEFAULT NULL,
    `custom_category` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `google_connected` TINYINT(1) DEFAULT 0,
    `auto_reply_enabled` TINYINT(1) DEFAULT 0,
    `auto_reply_rules` TEXT DEFAULT NULL,
    `social_links` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_business_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Feedback Table (Private negative feedback for ratings 1-3)
CREATE TABLE IF NOT EXISTS `feedback` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `place_id` VARCHAR(255) NOT NULL,
    `rating` INT NOT NULL,
    `message` TEXT NOT NULL,
    `contact` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_feedback_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Analytics Events Table (Chronological metrics tracking)
CREATE TABLE IF NOT EXISTS `analytics_events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `place_id` VARCHAR(255) NOT NULL,
    `event_type` VARCHAR(50) NOT NULL, -- 'click', 'redirect', 'generate_review', 'select_review', 'submit_feedback'
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_analytics_business` FOREIGN KEY (`place_id`) REFERENCES `businesses` (`place_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Physical QR Orders Table
CREATE TABLE IF NOT EXISTS `physical_qr_orders` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments Gateway Transactions Table
CREATE TABLE IF NOT EXISTS `payments` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Note: Admin credentials are intentionally omitted from version-controlled schema files.
-- Bootstrap initial admin credentials via REVIEWFLOW_ADMIN_USER / REVIEWFLOW_ADMIN_PASS environment variables
-- or directly in the `users` table (role = 'admin'), and manage them from Admin Panel -> Settings -> Admin Account.

