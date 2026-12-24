<?php
/**
 * physical_qr_manager.php
 * Modular manager for Physical QR product orders.
 */

class PhysicalQRManager {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
        $this->ensureTableExists();
    }
    
    private function ensureTableExists() {
        try {
            $pdo = $this->db->getPdo();
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql') return;
            if (!$pdo) return;
            $tableCheck = $pdo->query("SHOW TABLES LIKE 'physical_qr_orders'")->fetch();
            if (!$tableCheck) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS `physical_qr_orders` (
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
            } else {
                $cols = $pdo->query("SHOW COLUMNS FROM physical_qr_orders")->fetchAll(\PDO::FETCH_COLUMN);
                $requiredCols = [
                    'admin_notes' => "TEXT DEFAULT NULL",
                    'shop_name' => "VARCHAR(255) DEFAULT NULL",
                    'business_name' => "VARCHAR(255) DEFAULT NULL",
                    'address_line' => "TEXT DEFAULT NULL",
                    'landmark' => "VARCHAR(255) DEFAULT NULL",
                    'city' => "VARCHAR(255) DEFAULT NULL",
                    'state' => "VARCHAR(255) DEFAULT NULL",
                    'pin_code' => "VARCHAR(20) DEFAULT NULL"
                ];
                foreach ($requiredCols as $col => $typeDef) {
                    if (!in_array($col, $cols)) {
                        $pdo->exec("ALTER TABLE `physical_qr_orders` ADD COLUMN `{$col}` {$typeDef}");
                    }
                }
            }
        } catch (\Exception $e) {
            // Self-healing table check safety catch
        }
    }
    
    public function createOrder($userId, $customerName, $mobile, $productName, $productType, $qty, $price, $shopName = '', $businessName = '', $addressLine = '', $landmark = '', $city = '', $state = '', $pinCode = '') {
        $pdo = $this->db->getPdo();
        $total = (int)$qty * (float)$price;
        
        // Construct concatenated delivery address for backward compatibility
        $parts = [];
        if (!empty($shopName)) $parts[] = $shopName;
        if (!empty($businessName)) $parts[] = $businessName;
        if (!empty($addressLine)) $parts[] = $addressLine;
        if (!empty($landmark)) $parts[] = "Landmark: " . $landmark;
        if (!empty($city)) $parts[] = $city;
        if (!empty($state)) $parts[] = $state;
        if (!empty($pinCode)) $parts[] = "PIN: " . $pinCode;
        $deliveryAddress = implode(', ', $parts);

        $stmt = $pdo->prepare("INSERT INTO `physical_qr_orders` 
            (user_id, customer_name, mobile_number, delivery_address, product_name, product_type, quantity, product_price, total_amount, payment_status, order_status, shop_name, business_name, address_line, landmark, city, state, pin_code)
            VALUES (:user_id, :customer_name, :mobile_number, :delivery_address, :product_name, :product_type, :quantity, :product_price, :total_amount, 'Payment Pending', 'Payment Pending', :shop_name, :business_name, :address_line, :landmark, :city, :state, :pin_code)");
        $stmt->execute([
            'user_id' => $userId,
            'customer_name' => $customerName,
            'mobile_number' => $mobile,
            'delivery_address' => $deliveryAddress,
            'product_name' => $productName,
            'product_type' => $productType,
            'quantity' => $qty,
            'product_price' => $price,
            'total_amount' => $total,
            'shop_name' => $shopName,
            'business_name' => $businessName,
            'address_line' => $addressLine,
            'landmark' => $landmark,
            'city' => $city,
            'state' => $state,
            'pin_code' => $pinCode
        ]);
        return $pdo->lastInsertId();
    }
    
    public function getOrder($orderId) {
        $pdo = $this->db->getPdo();
        $stmt = $pdo->prepare("SELECT o.*, u.name as user_name, u.email as user_email, b.business_name as business_name
                               FROM `physical_qr_orders` o
                               JOIN `users` u ON u.id = o.user_id
                               LEFT JOIN `businesses` b ON b.owner_id = o.user_id
                               WHERE o.id = :id");
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetch();
    }
    
    public function updatePaymentStatus($orderId, $utr, $status = 'Paid') {
        $pdo = $this->db->getPdo();
        $orderStatus = ($status === 'Paid') ? 'Processing' : 'Payment Pending';
        $stmt = $pdo->prepare("UPDATE `physical_qr_orders` 
                               SET transaction_number = :utr, payment_status = :status, payment_date = NOW(), order_status = :order_status
                               WHERE id = :id");
        return $stmt->execute([
            'id' => $orderId,
            'utr' => $utr,
            'status' => $status,
            'order_status' => $orderStatus
        ]);
    }
    
    public function updateOrderStatus($orderId, $status) {
        $pdo = $this->db->getPdo();
        $stmt = $pdo->prepare("UPDATE `physical_qr_orders` 
                               SET order_status = :status 
                               WHERE id = :id");
        return $stmt->execute([
            'id' => $orderId,
            'status' => $status
        ]);
    }

    public function updateFullOrderStatus($orderId, $paymentStatus, $orderStatus, $utr, $adminNotes) {
        $pdo = $this->db->getPdo();
        
        // If payment status becomes paid and was not paid, set payment_date
        $existing = $this->getOrder($orderId);
        $paymentDate = $existing['payment_date'] ?? null;
        if ($paymentStatus === 'Paid' && $existing['payment_status'] !== 'Paid') {
            $paymentDate = date('Y-m-d H:i:s');
        }

        $stmt = $pdo->prepare("UPDATE `physical_qr_orders` 
                               SET payment_status = :payment_status, 
                                   order_status = :order_status, 
                                   transaction_number = :utr, 
                                   admin_notes = :admin_notes,
                                   payment_date = :payment_date
                               WHERE id = :id");
        return $stmt->execute([
            'id' => $orderId,
            'payment_status' => $paymentStatus,
            'order_status' => $orderStatus,
            'utr' => empty($utr) ? null : $utr,
            'admin_notes' => empty($adminNotes) ? null : $adminNotes,
            'payment_date' => $paymentDate
        ]);
    }
    
    public function getAllOrders() {
        $pdo = $this->db->getPdo();
        $stmt = $pdo->query("SELECT o.*, u.name as user_name, u.email as user_email, b.business_name as business_name
                             FROM `physical_qr_orders` o
                             JOIN `users` u ON u.id = o.user_id
                             LEFT JOIN `businesses` b ON b.owner_id = o.user_id
                             ORDER BY o.created_at DESC");
        return $stmt->fetchAll();
    }
    
    public function getOrdersByUserId($userId) {
        $pdo = $this->db->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM `physical_qr_orders` WHERE user_id = :user_id ORDER BY created_at DESC");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
