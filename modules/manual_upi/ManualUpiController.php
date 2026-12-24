<?php
/**
 * ManualUpiController.php
 * Standalone Module for Manual UPI Payment Verification Requests.
 * Never activates subscriptions automatically — requires explicit Admin approval.
 */

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../mail/mail_manager.php';
require_once __DIR__ . '/../payment/PaymentController.php';

class ManualUpiController {

    /**
     * Ensure the manual_upi_requests table exists in MySQL
     *
     * @param object|null $db
     * @return bool
     */
    public static function ensureTableExists($db) {
        if (!$db || !method_exists($db, 'getPdo')) {
            return false;
        }
        $pdo = $db->getPdo();
        if (!$pdo) {
            return false;
        }

        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql') return true;
            $pdo->exec("CREATE TABLE IF NOT EXISTS `manual_upi_requests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `order_id` VARCHAR(100) NOT NULL UNIQUE,
                `user_id` INT NOT NULL,
                `customer_name` VARCHAR(255) DEFAULT NULL,
                `customer_email` VARCHAR(255) DEFAULT NULL,
                `customer_phone` VARCHAR(50) DEFAULT NULL,
                `plan` VARCHAR(50) NOT NULL,
                `amount` DECIMAL(10,2) NOT NULL,
                `original_amount` DECIMAL(10,2) DEFAULT NULL,
                `coupon_code` VARCHAR(50) DEFAULT NULL,
                `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
                `referral_code` VARCHAR(50) DEFAULT NULL,
                `upi_id_used` VARCHAR(150) DEFAULT NULL,
                `utr_reference` VARCHAR(150) DEFAULT NULL,
                `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
                `admin_note` TEXT DEFAULT NULL,
                `reviewed_by` INT DEFAULT NULL,
                `reviewed_at` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_manual_upi_user` (`user_id`),
                INDEX `idx_manual_upi_status` (`status`),
                INDEX `idx_manual_upi_order` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            return true;
        } catch (\Throwable $e) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Manual UPI DB Error', 'Failed ensuring manual_upi_requests table: ' . $e->getMessage());
            }
            return false;
        }
    }

    /**
     * Validate and apply coupon and referral codes cleanly
     *
     * @param object $db
     * @param int    $userId
     * @param float  $baseAmount
     * @param string|null $couponCode
     * @param string|null $referralCode
     * @return array
     */
    public static function resolveDiscountsAndReferral($db, $userId, $baseAmount, $couponCode = null, $referralCode = null, $plan = null) {
        require_once __DIR__ . '/../coupons/CouponService.php';
        $appliedCoupon = null;
        $discountAmount = 0.00;
        $finalAmount = $baseAmount;
        if ($couponCode !== null && $couponCode !== '') {
            try {
                $quote = CouponService::quote($db, $userId, $plan, $baseAmount, $couponCode);
                $appliedCoupon = $quote['code'];
                $discountAmount = $quote['discount'];
                $finalAmount = $quote['final'];
            } catch (CouponException $e) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }

        $appliedRefCode = null;
        $normRef = !empty($referralCode) ? trim($referralCode) : '';

        if ($normRef !== '') {
            $partner = $db->getReferralPartnerByCode($normRef);
            $refUser = !$partner ? $db->getUserByReferralCode($normRef) : null;

            if ($partner) {
                $appliedRefCode = $partner['referral_code'];
                try {
                    $pdo = $db->getPdo();
                    if ($pdo) {
                        $upd = $pdo->prepare("UPDATE users SET referred_by_code = :code, referral_click_time = :click_time WHERE id = :id");
                        $upd->execute(['code' => $appliedRefCode, 'click_time' => time(), 'id' => $userId]);
                    }
                } catch (\Throwable $e) {}
            } elseif ($refUser) {
                if ((int)$refUser['id'] !== (int)$userId) {
                    $appliedRefCode = $refUser['referral_code'];
                    try {
                        $pdo = $db->getPdo();
                        if ($pdo) {
                            $upd = $pdo->prepare("UPDATE users SET referred_by_code = :code, referrer_user_id = :ref_uid, referral_click_time = :click_time WHERE id = :id");
                            $upd->execute(['code' => $appliedRefCode, 'ref_uid' => (int)$refUser['id'], 'click_time' => time(), 'id' => $userId]);
                        }
                    } catch (\Throwable $e) {}
                } else {
                    return ['success' => false, 'error' => 'You cannot use your own referral code.'];
                }
            } else {
                return ['success' => false, 'error' => 'Referral code not found. Please verify and try again.'];
            }
        }

        return [
            'success'         => true,
            'final_amount'    => $finalAmount,
            'applied_coupon'  => $appliedCoupon,
            'discount_amount' => $discountAmount,
            'applied_ref'     => $appliedRefCode
        ];
    }

    /**
     * Submit a Manual UPI payment verification request (when user clicks "I Paid")
     * Does NOT activate subscription — awaits manual Admin approval.
     *
     * @param int         $userId
     * @param string      $plan
     * @param string|null $customMobile
     * @param string|null $couponCode
     * @param string|null $referralCode
     * @param string|null $utrReference
     * @return array
     */
    public static function submitPaymentRequest($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null, $utrReference = null) {
        global $db;

        if (!$db) {
            return ['success' => false, 'error' => 'Database service unavailable.'];
        }

        $user = $db->getUserById($userId);
        if (!$user) {
            return ['success' => false, 'error' => 'User account not found.'];
        }
        $plan = PaymentController::proKey($plan);
        if (!$plan) return ['success' => false, 'error' => 'Invalid plan.'];
        $planInfo = PaymentController::getPlanDetails($db, $plan);
        $baseAmount = (float)$planInfo['price'];
        if (isset($_POST['quoted_price']) && (string)$baseAmount !== $_POST['quoted_price']) {
            return ['success' => false, 'error' => 'The price changed. Refresh checkout and confirm the new total.'];
        }
        if ($baseAmount <= 0) {
            return ['success' => false, 'error' => 'Invalid plan pricing.'];
        }

        $calc = self::resolveDiscountsAndReferral($db, $userId, $baseAmount, $couponCode, $referralCode, $plan);
        if (empty($calc['success'])) {
            return $calc;
        }

        if ((float)$calc['final_amount'] <= 0) return ['success' => false, 'error' => 'Use complimentary checkout for this coupon.'];
        $finalAmount    = $calc['final_amount'];
        $appliedCoupon  = $calc['applied_coupon'];
        $discountAmount = $calc['discount_amount'];
        $appliedRefCode = $calc['applied_ref'];

        $mobile = !empty($customMobile)
            ? preg_replace('/[^0-9]/', '', $customMobile)
            : (!empty($user['phone']) ? preg_replace('/[^0-9]/', '', $user['phone']) : '');

        $utrClean = trim((string)$utrReference);
        if (strlen($utrClean) > 120) {
            $utrClean = substr($utrClean, 0, 120);
        }

        $upiIdUsed = trim((string)$db->getAppSetting('payment_upi_id', 'reviewflow@upi'));
        $orderId   = 'MANUAL_UPI_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4));
        try {
            if ($appliedCoupon !== null) {
                $quote = CouponService::reserve($db, $orderId, $userId, $plan, $baseAmount, $appliedCoupon);
                $finalAmount = $quote['final'];
                $discountAmount = $quote['discount'];
                $_SESSION['coupon_attempt_order'] = $orderId;
            }
            OnboardingFlow::reserveOrder($db, $userId, $plan, $orderId, $GLOBALS['config']['app_url'] ?? '');
        } catch (Throwable $e) {
            if ($appliedCoupon !== null) CouponService::release($db, $orderId);
            return ['success' => false, 'error' => $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Could not prepare checkout.'];
        }

        self::ensureTableExists($db);
        $pdo = $db->getPdo();
        if (!$pdo) {
            return ['success' => false, 'error' => 'Database connection unavailable.'];
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO manual_upi_requests
                (order_id, user_id, customer_name, customer_email, customer_phone, plan, amount, original_amount, coupon_code, discount_amount, referral_code, upi_id_used, utr_reference, status)
                VALUES
                (:order_id, :user_id, :customer_name, :customer_email, :customer_phone, :plan, :amount, :original_amount, :coupon_code, :discount_amount, :referral_code, :upi_id_used, :utr_reference, 'pending')");

            $stmt->execute([
                'order_id'        => $orderId,
                'user_id'         => (int)$userId,
                'customer_name'   => $user['name'] ?? null,
                'customer_email'  => $user['email'] ?? null,
                'customer_phone'  => $mobile ?: ($user['phone'] ?? null),
                'plan'            => $planInfo['plan_key'],
                'amount'          => $finalAmount,
                'original_amount' => $baseAmount,
                'coupon_code'     => $appliedCoupon,
                'discount_amount' => $discountAmount,
                'referral_code'   => $appliedRefCode,
                'upi_id_used'     => $upiIdUsed,
                'utr_reference'   => $utrClean !== '' ? $utrClean : null,
            ]);

            $requestId = (int)$pdo->lastInsertId();

            // Record pending transaction under gateway = 'manual_upi'
            $db->createPaymentRecord(
                $orderId,
                $userId,
                $planInfo['plan_key'],
                $finalAmount,
                null,
                'manual_upi',
                $appliedCoupon,
                $discountAmount,
                $appliedRefCode,
                $user['name'] ?? null,
                $user['email'] ?? null,
                $mobile ?: ($user['phone'] ?? null)
            );

            if ($utrClean !== '') {
                $db->updatePaymentStatus($orderId, 'pending', $utrClean, [
                    'gateway'       => 'manual_upi',
                    'utr_reference' => $utrClean,
                    'submitted_at'  => date('Y-m-d H:i:s')
                ]);
            }

            // Record pending upgrade request so billing banner reflects awaiting verification
            $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);

            if (function_exists('write_debug_log')) {
                write_debug_log(
                    'Manual UPI Request',
                    "User #{$userId} clicked 'I Paid' for Plan {$planInfo['plan_key']} (₹{$finalAmount}). Order: {$orderId}" . ($utrClean ? " | UTR: {$utrClean}" : '')
                );
            }

            return [
                'success'    => true,
                'request_id' => $requestId,
                'order_id'   => $orderId,
                'amount'     => $finalAmount,
                'plan'       => $planInfo['display_name'],
                'utr'        => $utrClean
            ];
        } catch (\Throwable $e) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Manual UPI Error', 'Failed submitting manual UPI request: ' . $e->getMessage());
            }
            return ['success' => false, 'error' => 'Could not submit payment verification request. Please try again.'];
        }
    }

    /**
     * Get Manual UPI payment requests for Admin Panel
     *
     * @param object $db
     * @param string $statusFilter
     * @param string $search
     * @return array
     */
    public static function getRequests($db, $statusFilter = '', $search = '') {
        self::ensureTableExists($db);
        $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : null;
        if (!$pdo) {
            return [];
        }

        $where = ['1=1'];
        $params = [];

        if (in_array($statusFilter, ['pending', 'approved', 'rejected'])) {
            $where[] = 'r.status = :status';
            $params['status'] = $statusFilter;
        }

        $search = trim($search);
        if ($search !== '') {
            $where[] = '(r.order_id LIKE :s1 OR r.utr_reference LIKE :s2 OR r.customer_name LIKE :s3 OR r.customer_email LIKE :s4 OR u.name LIKE :s5 OR u.email LIKE :s6 OR r.customer_phone LIKE :s7)';
            $like = '%' . $search . '%';
            for ($i = 1; $i <= 7; $i++) {
                $params['s' . $i] = $like;
            }
        }

        $sql = "SELECT r.*,
                COALESCE(r.customer_name, u.name) AS resolved_name,
                COALESCE(r.customer_email, u.email) AS resolved_email,
                COALESCE(r.customer_phone, u.phone) AS resolved_phone,
                u.payment_plan AS current_plan,
                u.id AS active_user_id
                FROM manual_upi_requests r
                LEFT JOIN users u ON r.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), r.created_at DESC, r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Fetch a single request by Order ID
     *
     * @param object $db
     * @param string $orderId
     * @return array|null
     */
    public static function getRequestByOrderId($db, $orderId) {
        self::ensureTableExists($db);
        $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : null;
        if (!$pdo || trim($orderId) === '') {
            return null;
        }
        $stmt = $pdo->prepare("SELECT * FROM manual_upi_requests WHERE order_id = :order_id LIMIT 1");
        $stmt->execute(['order_id' => trim($orderId)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Count pending Manual UPI payment verification requests
     *
     * @param object|null $db
     * @return int
     */
    public static function getPendingCount($db) {
        if (!$db || !method_exists($db, 'getPdo')) {
            return 0;
        }
        $pdo = $db->getPdo();
        if (!$pdo) {
            return 0;
        }
        try {
            $check = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql' || $pdo->query("SHOW TABLES LIKE 'manual_upi_requests'")->fetch();
            if (!$check) {
                return 0;
            }
            return (int)$pdo->query("SELECT COUNT(*) FROM manual_upi_requests WHERE status = 'pending'")->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Manually approve a Manual UPI payment request and activate user plan
     *
     * @param object $db
     * @param int    $requestId
     * @param int    $adminId
     * @param string $adminNote
     * @param string $utrOverride
     * @return array
     */
    public static function approveRequest($db, $requestId, $adminId, $adminNote = '', $utrOverride = '') {
        self::ensureTableExists($db);
        $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : null;
        if (!$pdo) {
            return ['success' => false, 'error' => 'Database connection unavailable.'];
        }

        $stmt = $pdo->prepare("SELECT * FROM manual_upi_requests WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => (int)$requestId]);
        $req = $stmt->fetch();

        if (!$req) {
            return ['success' => false, 'error' => 'Manual UPI request not found.'];
        }
        if ($req['status'] !== 'pending') {
            return ['success' => false, 'error' => 'This request has already been ' . $req['status'] . '.'];
        }

        $finalUtr = trim($utrOverride) !== '' ? trim($utrOverride) : ($req['utr_reference'] ?: 'MANUAL_UPI_VERIFIED');
        $noteToSave = trim($adminNote) !== '' ? trim($adminNote) : 'Manually verified & approved by admin';

        if (OnboardingFlow::hasOrder($db, $req['order_id'])) {
            $result = PaymentController::fulfillCompletedOrder($req['order_id'], 'Manual UPI', $finalUtr,
                ['gateway' => 'manual_upi', 'approved_by' => (int)$adminId, 'admin_note' => $noteToSave],
                (float)$req['amount'], ['id' => (int)$requestId, 'admin_id' => (int)$adminId, 'note' => $noteToSave]);
            if (!$result['success']) return $result;
            if (class_exists('SecurityHelper')) SecurityHelper::logAdminAction('approve_manual_upi_payment', 'Order #' . $req['order_id']);
            return ['success' => true, 'order_id' => $req['order_id'], 'user_id' => (int)$req['user_id'], 'plan' => $req['plan'], 'utr' => $finalUtr];
        }

        // Atomic transition from pending -> approved
        $upd = $pdo->prepare("UPDATE manual_upi_requests
            SET status = 'approved', utr_reference = :utr, admin_note = :note, reviewed_by = :admin_id, reviewed_at = NOW()
            WHERE id = :id AND status = 'pending'");
        $upd->execute([
            'utr'      => $finalUtr,
            'note'     => $noteToSave,
            'admin_id' => (int)$adminId,
            'id'       => (int)$requestId
        ]);

        if ($upd->rowCount() === 0) {
            return ['success' => false, 'error' => 'Request was already processed concurrently.'];
        }

        $orderId = $req['order_id'];
        $userId  = (int)$req['user_id'];
        $planKey = $req['plan'];
        $amount  = (float)$req['amount'];

        // Mark payment completed
        $db->updatePaymentStatus($orderId, 'completed', $finalUtr, [
            'gateway'     => 'manual_upi',
            'approved_by' => (int)$adminId,
            'admin_note'  => $noteToSave,
            'approved_at' => date('Y-m-d H:i:s')
        ]);

        // Activate plan cleanly
        $planInfo = PaymentController::getPlanDetails($db, $planKey);
        $expiresAt = PaymentController::subscriptionExpiry($db->getUserById($userId), $planInfo);
        $userPlanToStore = (strpos($planKey, 'Agency') === 0) ? 'Agency' : $planKey;

        $db->updateUserPlanDetails($userId, $userPlanToStore, 'active', $expiresAt);
        $db->updateUserStatus($userId, 'active');

        if (!empty($planInfo['max_businesses']) && method_exists($db, 'updateAgencyMaxBusinesses')) {
            $db->updateAgencyMaxBusinesses($userId, (int)$planInfo['max_businesses']);
        }

        // Process referral commission if applicable
        try {
            require_once __DIR__ . '/../referral/ReferralManager.php';
            ReferralManager::processCommissionOnPayment($userId, $amount, $planKey, $orderId);
        } catch (\Throwable $refEx) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Referral Error', 'Manual UPI approval referral failed: ' . $refEx->getMessage());
            }
        }

        // Approve any matching pending plan upgrade request
        try {
            $pendingReq = $db->getUserPendingUpgradeRequest($userId);
            if ($pendingReq) {
                $db->updatePlanUpgradeRequest($pendingReq['id'], 'approved', "Manual UPI approved (#{$orderId}, UTR: {$finalUtr})");
            }
        } catch (\Throwable $ex) {}

        // Send plan activation email
        $targetUser = $db->getUserById($userId);
        if ($targetUser) {
            try {
                MailManager::sendPlanUpdated($targetUser);
            } catch (\Throwable $mailEx) {}
        }

        if (class_exists('SecurityHelper')) {
            SecurityHelper::logAdminAction('approve_manual_upi_payment', "Order #{$orderId}, User #{$userId}, Plan {$planKey}");
        }

        return [
            'success'  => true,
            'order_id' => $orderId,
            'user_id'  => $userId,
            'plan'     => $planInfo['display_name'],
            'utr'      => $finalUtr
        ];
    }

    /**
     * Manually reject a Manual UPI payment request without activating plan
     *
     * @param object $db
     * @param int    $requestId
     * @param int    $adminId
     * @param string $adminNote
     * @return array
     */
    public static function rejectRequest($db, $requestId, $adminId, $adminNote = '') {
        self::ensureTableExists($db);
        $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : null;
        if (!$pdo) {
            return ['success' => false, 'error' => 'Database connection unavailable.'];
        }

        $stmt = $pdo->prepare("SELECT * FROM manual_upi_requests WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => (int)$requestId]);
        $req = $stmt->fetch();

        if (!$req) {
            return ['success' => false, 'error' => 'Manual UPI request not found.'];
        }
        if ($req['status'] !== 'pending') {
            return ['success' => false, 'error' => 'This request has already been ' . $req['status'] . '.'];
        }

        $noteToSave = trim($adminNote) !== '' ? trim($adminNote) : 'Payment not received / rejected by admin';

        $upd = $pdo->prepare("UPDATE manual_upi_requests
            SET status = 'rejected', admin_note = :note, reviewed_by = :admin_id, reviewed_at = NOW()
            WHERE id = :id AND status = 'pending'");
        $upd->execute([
            'note'     => $noteToSave,
            'admin_id' => (int)$adminId,
            'id'       => (int)$requestId
        ]);

        if ($upd->rowCount() === 0) {
            return ['success' => false, 'error' => 'Request was already processed concurrently.'];
        }

        $orderId = $req['order_id'];
        $userId  = (int)$req['user_id'];

        $db->updatePaymentStatus($orderId, 'failed', $req['utr_reference'] ?: null, [
            'gateway'     => 'manual_upi',
            'rejected_by' => (int)$adminId,
            'admin_note'  => $noteToSave,
            'rejected_at' => date('Y-m-d H:i:s')
        ]);

        try {
            $pendingReq = $db->getUserPendingUpgradeRequest($userId);
            if ($pendingReq) {
                $db->updatePlanUpgradeRequest($pendingReq['id'], 'rejected', $noteToSave);
            }
        } catch (\Throwable $ex) {}

        if (class_exists('SecurityHelper')) {
            SecurityHelper::logAdminAction('reject_manual_upi_payment', "Order #{$orderId}, User #{$userId}, Reason: {$noteToSave}");
        }

        return [
            'success'  => true,
            'order_id' => $orderId,
            'user_id'  => $userId
        ];
    }

    /**
     * Handle AJAX Manual UPI verification request submission from checkout popup ("I Paid")
     * Outputs JSON and terminates execution.
     */
    public static function handleAjaxSubmit() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (ob_get_length()) {
            ob_clean();
        }
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                exit;
            }

            if (!isset($_SESSION['user']) || empty($_SESSION['user']['id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Please login to submit your payment request.']);
                exit;
            }

            if (!class_exists('Csrf') || !Csrf::validateRequest()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Security validation failed. Please refresh the page and try again.']);
                exit;
            }

            global $db;
            $userId = (int)$_SESSION['user']['id'];

            $isEnabled = false;
            if ($db) {
                $activeGw = $db->getAppSetting('active_payment_gateway', 'webpresspay');
                $manualEnabled = $db->getAppSetting('manual_upi_enabled', '0');
                if ($activeGw === 'manual_upi' || $manualEnabled === '1') {
                    $isEnabled = true;
                }
            }
            if (!$isEnabled) {
                echo json_encode(['success' => false, 'error' => 'Manual UPI Payment is currently disabled by the administrator.']);
                exit;
            }

            // Anti-spam throttle (5 seconds per user)
            $throttleKey = 'last_payment_init_' . $userId;
            if (isset($_SESSION[$throttleKey]) && (time() - (int)$_SESSION[$throttleKey] < 5)) {
                echo json_encode(['success' => false, 'error' => 'Please wait a few seconds before submitting another request.']);
                exit;
            }
            $_SESSION[$throttleKey] = time();

            $plan = trim($_POST['plan'] ?? '');
            if ($plan === '') {
                echo json_encode(['success' => false, 'error' => 'Invalid plan selected.']);
                exit;
            }

            $couponCode   = trim($_POST['coupon_code'] ?? '');
            $referralCode = trim($_POST['referral_code'] ?? '');
            $utrReference = trim($_POST['utr_reference'] ?? '');
            $customMobile = trim($_POST['custom_mobile'] ?? '');

            $res = self::submitPaymentRequest(
                $userId,
                $plan,
                $customMobile !== '' ? $customMobile : null,
                $couponCode !== '' ? $couponCode : null,
                $referralCode !== '' ? $referralCode : null,
                $utrReference !== '' ? $utrReference : null
            );

            CouponService::releaseUnlinkedAttempt($db);
            echo json_encode($res);
        } catch (\Throwable $e) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Manual UPI AJAX Error', $e->getMessage());
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Server error while submitting payment request. Please try again.']);
        }
        exit;
    }
}
