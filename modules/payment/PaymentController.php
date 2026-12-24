<?php
/**
 * PaymentController.php
 * WebPress Pay Gateway Core Controller.
 * Handles checkout initialization, IPN webhooks, callback return handling, and plan activation.
 */

require_once __DIR__ . '/WebPressPay.php';
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../mail/mail_manager.php';
require_once __DIR__ . '/../business/OnboardingFlow.php';
require_once __DIR__ . '/../coupons/CouponService.php';

class PaymentController {

    /**
     * Get initialized WebPressPay client from database settings or override parameters
     */
    public static function getClient($db, $tokenOverride = null, $urlOverride = null) {
        $token = $tokenOverride !== null ? trim($tokenOverride) : trim($db->getAppSetting('payment_gateway_token', ''));
        $url   = $urlOverride !== null ? trim($urlOverride) : trim($db->getAppSetting('payment_gateway_url', ''));

        if (empty($url)) {
            $url = 'https://pay.webpress.in'; // Default platform fallback
        }

        return new WebPressPay($token, $url);
    }

    // Only these existing plan keys can be used for new orders.
    public const PRO_TERMS = [
        'Pro_Monthly'   => ['label' => 'Monthly',   'months' => 1,  'setting' => 'plan_pro_monthly_price', 'original_setting' => 'plan_pro_monthly_original_price',   'hash' => '1-month'],
        'Pro_Quarterly' => ['label' => 'Quarterly', 'months' => 3,  'setting' => 'plan_pro_quarterly_price', 'original_setting' => 'plan_pro_quarterly_original_price', 'hash' => '3-months'],
        'Pro_Yearly'    => ['label' => 'Annual',    'months' => 12, 'setting' => 'plan_pro_yearly_price', 'original_setting' => 'plan_pro_yearly_original_price',    'hash' => 'yearly'],
    ];

    public static function proKey($value) {
        if (!is_string($value)) return null;
        foreach (self::PRO_TERMS as $key => $term) {
            if (strcasecmp(trim($value), $key) === 0) return $key;
        }
        return null;
    }

    public static function validPrice($price) {
        return is_scalar($price) && preg_match('/^[1-9][0-9]{0,7}$/D', (string)$price) === 1;
    }

    public static function validOriginalPrice($value, $price) {
        return is_string($value) && ($value === '' || (self::validPrice($value) && (float)$value >= (float)$price));
    }
    // Extend remaining paid time. Clamp month-end dates instead of overflowing into the next month.
    public static function subscriptionExpiry($user, $planInfo, $now = null) {
        $now = $now ?? time();
        if (empty($planInfo['months'])) {
            return date('Y-m-d H:i:s', strtotime($planInfo['duration'], $now));
        }
        $start = $now;
        if (($user['plan_status'] ?? '') === 'active'
            && !in_array($user['payment_plan'] ?? '', ['', 'Free Trial', 'Free Plan', 'trial'], true)) {
            $start = max($start, (int)strtotime($user['plan_expires_at'] ?? ''));
        }
        $base = (new DateTimeImmutable())->setTimestamp($start);
        $end = $base->modify('first day of this month')->modify('+' . $planInfo['months'] . ' months');
        return $end->setDate((int)$end->format('Y'), (int)$end->format('m'),
            min((int)$base->format('d'), (int)$end->format('t')))->format('Y-m-d H:i:s');
    }

    public static function matchesOrderAmount($payment, $paid) {
        if (($payment['gateway'] ?? '') === 'complimentary' && is_numeric($paid)
            && (float)$paid === 0.0 && (float)$payment['amount'] === 0.0) return true;
        return is_numeric($paid) && (float)$paid > 0
            && round((float)$paid * 100) === round((float)$payment['amount'] * 100);
    }
    /**
     * Get plan configuration (Display name, Price in INR, and Expiration duration)
     */
    public static function getPlanDetails($db, $plan) {
        $plan = trim($plan);
        if (isset(self::PRO_TERMS[$plan])) {
            $term = self::PRO_TERMS[$plan];
            $price = $db->getAppSetting($term['setting']);
            $original = $db->getAppSetting($term['original_setting']);
            $hasDiscount = self::validPrice($price) && self::validPrice($original) && (float)$original > (float)$price;
            $period = $term['months'] === 1 ? '1 month' : $term['months'] . ' months';
            return [
                'plan_key' => $plan,
                'display_name' => 'Pro Plan - ' . $term['label'],
                'price' => self::validPrice($price) ? (float)$price : null,
                'original_price' => $hasDiscount ? (float)$original : null,
                'discount_percent' => $hasDiscount ? round(((float)$original - (float)$price) * 100 / (float)$original, 1) : null,
                'months' => $term['months'],
                'duration' => '+' . $period,
                'period_label' => $period,
            ];
        }
        // Legacy metadata remains available for orders created before the change.
        $planMonthlyName     = $db->getAppSetting('plan_monthly_name', 'Monthly Plan');
        $planMonthlyPrice    = (float)$db->getAppSetting('plan_monthly_price', '499');
        $planQuarterlyName   = $db->getAppSetting('plan_quarterly_name', 'Standard 3-Month Plan');
        $planQuarterlyPrice  = (float)$db->getAppSetting('plan_quarterly_price', '1299');
        $planYearlyName      = $db->getAppSetting('plan_yearly_name', 'Yearly Plan');
        $planYearlyPrice     = (float)$db->getAppSetting('plan_yearly_price', '1999');
        $planLifetimeName    = $db->getAppSetting('plan_lifetime_name', 'Standard Lifetime Plan');
        $planLifetimePrice   = (float)$db->getAppSetting('plan_lifetime_price', '3999');
        $planProLifetimeName = $db->getAppSetting('plan_pro_lifetime_name', 'Pro Lifetime Plan');
        $planProLifetimePrice = (float)$db->getAppSetting('plan_pro_lifetime_price', '6999');
        $planAgencyName      = $db->getAppSetting('plan_agency_name', 'Multi-Business Plan');
        $planAgencyPrice     = (float)$db->getAppSetting('plan_agency_price', '4999');

        // Multi-Business Plans Settings (10, 50, 100 locations)
        $planAgency10Name    = $db->getAppSetting('plan_agency_10_name', '10 Locations Agency Plan');
        $planAgency10Price   = (float)$db->getAppSetting('plan_agency_10_price', '2999');
        $planAgency10Limit   = (int)$db->getAppSetting('plan_agency_10_limit', '10');

        $planAgency50Name    = $db->getAppSetting('plan_agency_50_name', '50 Locations Agency Plan');
        $planAgency50Price   = (float)$db->getAppSetting('plan_agency_50_price', '7999');
        $planAgency50Limit   = (int)$db->getAppSetting('plan_agency_50_limit', '50');

        $planAgency100Name   = $db->getAppSetting('plan_agency_100_name', '100 Locations Agency Plan');
        $planAgency100Price  = (float)$db->getAppSetting('plan_agency_100_price', '14999');
        $planAgency100Limit  = (int)$db->getAppSetting('plan_agency_100_limit', '100');

        switch ($plan) {
            case 'Starter':
            case 'Monthly':
                return [
                    'plan_key'     => 'Starter',
                    'display_name' => $planMonthlyName,
                    'price'        => $planMonthlyPrice,
                    'duration'     => '+30 days',
                    'period_label' => 'Month'
                ];
            case 'Standard_Quarterly':
            case 'Quarterly':
                return [
                    'plan_key'     => 'Standard_Quarterly',
                    'display_name' => $planQuarterlyName,
                    'price'        => $planQuarterlyPrice,
                    'duration'     => '+90 days',
                    'period_label' => '3 Months'
                ];
            case 'Standard_Lifetime':
            case 'Lifetime':
                return [
                    'plan_key'     => 'Standard_Lifetime',
                    'display_name' => $planLifetimeName,
                    'price'        => $planLifetimePrice,
                    'duration'     => '+100 years',
                    'period_label' => 'Lifetime'
                ];
            case 'Pro_Lifetime':
                return [
                    'plan_key'     => 'Pro_Lifetime',
                    'display_name' => $planProLifetimeName,
                    'price'        => $planProLifetimePrice,
                    'duration'     => '+100 years',
                    'period_label' => 'Lifetime'
                ];
            case 'Agency_10':
                return [
                    'plan_key'       => 'Agency_10',
                    'base_plan'      => 'Agency',
                    'display_name'   => $planAgency10Name,
                    'price'          => $planAgency10Price,
                    'max_businesses' => $planAgency10Limit,
                    'duration'       => '+1 year',
                    'period_label'   => 'Year'
                ];
            case 'Agency_50':
                return [
                    'plan_key'       => 'Agency_50',
                    'base_plan'      => 'Agency',
                    'display_name'   => $planAgency50Name,
                    'price'          => $planAgency50Price,
                    'max_businesses' => $planAgency50Limit,
                    'duration'       => '+1 year',
                    'period_label'   => 'Year'
                ];
            case 'Agency_100':
                return [
                    'plan_key'       => 'Agency_100',
                    'base_plan'      => 'Agency',
                    'display_name'   => $planAgency100Name,
                    'price'          => $planAgency100Price,
                    'max_businesses' => $planAgency100Limit,
                    'duration'       => '+1 year',
                    'period_label'   => 'Year'
                ];
            case 'Agency':
                return [
                    'plan_key'       => 'Agency',
                    'base_plan'      => 'Agency',
                    'display_name'   => $planAgencyName,
                    'price'          => $planAgencyPrice,
                    'max_businesses' => 10,
                    'duration'       => '+1 year',
                    'period_label'   => 'Year'
                ];
            case 'Individual':
            case 'Yearly':
            default:
                return [
                    'plan_key'     => 'Individual',
                    'display_name' => $planYearlyName,
                    'price'        => $planYearlyPrice,
                    'duration'     => '+1 year',
                    'period_label' => 'Year'
                ];
        }
    }

    /**
     * Validate user, apply coupon & referral rules, compute payable amount, and generate unique order ID.
     * Shared across all payment gateways to keep pricing, coupon, and referral logic unified.
     */
    public static function prepareCheckoutOrder($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null, $orderPrefix = 'ORDER_RF_', $allowComplimentary = false) {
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
        $planInfo = self::getPlanDetails($db, $plan);
        $amount   = (float)$planInfo['price'];

        if (isset($_POST['quoted_price']) && (string)$amount !== $_POST['quoted_price']) {
            return ['success' => false, 'error' => 'The price changed. Refresh checkout and confirm the new total.'];
        }
        if ($amount <= 0) {
            return ['success' => false, 'error' => 'Invalid plan pricing.'];
        }

        $appliedCoupon = null;
        $discountAmount = 0.00;
        $finalAmount = $amount;
        if ($couponCode !== null && $couponCode !== '') {
            try {
                $quote = CouponService::quote($db, $userId, $plan, $amount, $couponCode);
                $appliedCoupon = $quote['code'];
                $discountAmount = $quote['discount'];
                $finalAmount = $quote['final'];
            } catch (CouponException $e) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }

        if ($finalAmount === 0.0 || $finalAmount === 0) {
            if (!$allowComplimentary) return ['success' => false, 'error' => 'Use complimentary checkout for this coupon.'];
        }

        // Process Referral Code
        $appliedRefCode = null;
        $normRef = !empty($referralCode) ? trim($referralCode) : '';

        if (!empty($normRef)) {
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
                } catch (Exception $e) {
                    write_debug_log('Referral Attribution Error', "Failed to update user referred_by_code: " . $e->getMessage());
                }
            } elseif ($refUser) {
                if ((int)$refUser['id'] !== (int)$userId) {
                    $appliedRefCode = $refUser['referral_code'];
                    try {
                        $pdo = $db->getPdo();
                        if ($pdo) {
                            $upd = $pdo->prepare("UPDATE users SET referred_by_code = :code, referrer_user_id = :ref_uid, referral_click_time = :click_time WHERE id = :id");
                            $upd->execute(['code' => $appliedRefCode, 'ref_uid' => (int)$refUser['id'], 'click_time' => time(), 'id' => $userId]);
                        }
                    } catch (Exception $e) {
                        write_debug_log('Referral Attribution Error', "Failed to update user referred_by_code: " . $e->getMessage());
                    }
                } else {
                    return ['success' => false, 'error' => 'You cannot use your own referral code.'];
                }
            } else {
                return ['success' => false, 'error' => 'Referral code not found. Please verify and try again.'];
            }
        }

        $mobile = !empty($customMobile) ? preg_replace('/[^0-9]/', '', $customMobile) : (!empty($user['phone']) ? preg_replace('/[^0-9]/', '', $user['phone']) : '9999999999');
        if (strlen($mobile) < 10) {
            $mobile = '9999999999';
        }

        $orderId = $orderPrefix . $userId . '_' . time() . '_' . bin2hex(random_bytes(4));
        try {
            if ($appliedCoupon !== null) {
                $quote = CouponService::reserve($db, $orderId, $userId, $plan, $amount, $appliedCoupon);
                $discountAmount = $quote['discount'];
                $finalAmount = $quote['final'];
                $_SESSION['coupon_attempt_order'] = $orderId;
            }
            OnboardingFlow::reserveOrder($db, $userId, $plan, $orderId, $GLOBALS['config']['app_url'] ?? '');
        } catch (Throwable $e) {
            if ($appliedCoupon !== null) CouponService::release($db, $orderId);
            return ['success' => false, 'error' => $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Could not prepare checkout. Please try again.'];
        }

        return [
            'success'         => true,
            'order_id'        => $orderId,
            'user'            => $user,
            'plan_info'       => $planInfo,
            'original_amount' => $amount,
            'final_amount'    => $finalAmount,
            'applied_coupon'  => $appliedCoupon,
            'discount_amount' => $discountAmount,
            'applied_ref'     => $appliedRefCode,
            'mobile'          => $mobile
        ];
    }

    /**
     * Atomically mark a verified payment completed, activate plan, credit referrals, and notify user.
     * Shared across all payment gateway callbacks & webhooks.
     */
    public static function fulfillCompletedOrder($orderId, $gatewayLabel, $utr = '', $rawResponse = [], $paidAmountOverride = null, $manual = null) {
        global $db;
        if (!$db || empty($orderId)) {
            return ['success' => false, 'already_completed' => false];
        }

        if (OnboardingFlow::hasOrder($db, $orderId)) {
            $result = OnboardingFlow::complete($db, $orderId, $gatewayLabel, $utr, $rawResponse, $paidAmountOverride, $manual);
            if (!$result['success'] || !empty($result['already_completed'])) return $result;
            $payment = $result['payment'];
            $userId = (int)$payment['user_id'];
            $planKey = $payment['plan'];
            $planInfo = self::getPlanDetails($db, $planKey);
        } else {
        $payment = $db->getPaymentByOrderId($orderId);
        if (!$payment) {
            return ['success' => false, 'already_completed' => false];
        }

        if (($payment['status'] ?? '') === 'completed') {
            return ['success' => true, 'already_completed' => true, 'payment' => $payment];
        }

        if ($paidAmountOverride !== null && !self::matchesOrderAmount($payment, $paidAmountOverride)) {
            return ['success' => false, 'already_completed' => false, 'error' => 'Amount mismatch.'];
        }
        $statusUpdated = $db->updatePaymentStatus($orderId, 'completed', $utr, $rawResponse);
        if (!$statusUpdated) {
            return ['success' => true, 'already_completed' => true, 'payment' => $payment];
        }

        $userId   = (int)$payment['user_id'];
        $planKey  = $payment['plan'];
        $planInfo = self::getPlanDetails($db, $planKey);
        $expiresAt = PaymentController::subscriptionExpiry($db->getUserById($userId), $planInfo);
        $userPlanToStore = (strpos($planKey, 'Agency') === 0) ? 'Agency' : $planKey;

        $db->updateUserPlanDetails($userId, $userPlanToStore, 'active', $expiresAt);
        $db->updateUserStatus($userId, 'active');

        if (!empty($planInfo['max_businesses']) && method_exists($db, 'updateAgencyMaxBusinesses')) {
            $db->updateAgencyMaxBusinesses($userId, (int)$planInfo['max_businesses']);
        }

        }
        try {
            require_once __DIR__ . '/../referral/ReferralManager.php';
            $paidAmount = (float)($paidAmountOverride ?: ($payment['amount'] ?? 0));
            ReferralManager::processCommissionOnPayment($userId, $paidAmount, $planKey, $orderId);
        } catch (\Throwable $refEx) {
            write_debug_log('Referral Error', "Referral commission processing failed on {$gatewayLabel}: " . $refEx->getMessage());
        }

        try {
            $pendingReq = $db->getUserPendingUpgradeRequest($userId);
            if ($pendingReq) {
                $db->updatePlanUpgradeRequest($pendingReq['id'], 'approved', "Auto-activated via {$gatewayLabel} Order #{$orderId}" . ($utr ? " (Ref: {$utr})" : ''));
            }
        } catch (\Throwable $ex) {}

        $targetUser = $db->getUserById($userId);
        if ($targetUser) {
            try {
                MailManager::sendPlanUpdated($targetUser);
            } catch (\Throwable $mailEx) {}
        }

        if (isset($_SESSION['user']) && (int)$_SESSION['user']['id'] === $userId && $targetUser) {
            $_SESSION['user'] = $targetUser;
            unset($_SESSION['pro_selection']);
        }

        write_debug_log($gatewayLabel, "Order #{$orderId} fulfilled successfully. Plan '{$planKey}' activated for User #{$userId}. Ref: {$utr}");

        return ['success' => true, 'already_completed' => false, 'payment' => $payment];
    }

    // A fully discounted order is fulfilled locally after server-side coupon reservation.
    // No gateway request is made for a zero-value transaction.
    public static function completeComplimentary($userId, $plan, $couponCode, $mobile = null, $referral = null) {
        global $db;
        try {
            $price = self::getPlanDetails($db, $plan)['price'] ?? null;
            $quote = CouponService::quote($db, $userId, $plan, $price, $couponCode);
            if ((float)$quote['final'] !== 0.0) return ['success' => false, 'error' => 'Please review the updated total.'];
            $prep = self::prepareCheckoutOrder($userId, $plan, $mobile, $couponCode, $referral, 'PROMO_', true);
            if (empty($prep['success'])) return $prep;
            $order = $prep['order_id'];
            if ($prep['final_amount'] !== 0 && $prep['final_amount'] !== 0.0) {
                CouponService::release($db, $order);
                return ['success' => false, 'error' => 'Please review the updated total.'];
            }
            $db->createPaymentRecord($order, $userId, $plan, 0, null, 'complimentary',
                $prep['applied_coupon'], $prep['discount_amount'], $prep['applied_ref']);
            return self::fulfillCompletedOrder($order, 'Complimentary coupon', '', ['coupon' => $prep['applied_coupon']], 0);
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not activate this complimentary order. Please contact support.'];
        }
    }

    /**
     * Initiate Payment Checkout with WebPress Pay
     */
    public static function initiateCheckout($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null) {
        global $db, $config;

        $prep = self::prepareCheckoutOrder($userId, $plan, $customMobile, $couponCode, $referralCode, 'ORDER_RF_');
        if (empty($prep['success'])) {
            return $prep;
        }

        $user           = $prep['user'];
        $planInfo       = $prep['plan_info'];
        $finalAmount    = $prep['final_amount'];
        $appliedCoupon  = $prep['applied_coupon'];
        $discountAmount = $prep['discount_amount'];
        $appliedRefCode = $prep['applied_ref'];
        $mobile         = $prep['mobile'];
        $orderId        = $prep['order_id'];

        $redirectUrl = rtrim($config['app_url'], '/') . '/?route=payment/callback&order_id=' . urlencode($orderId);

        $client = self::getClient($db);
        $orderPayload = [
            'amount'          => $finalAmount,
            'order_id'        => $orderId,
            'redirect_url'    => $redirectUrl,
            'customer_mobile' => $mobile,
            'remark1'         => "Reviqx AI Plan: " . $planInfo['display_name'],
            'remark2'         => "User #" . $userId . " (" . $user['email'] . ")" . ($appliedCoupon ? " [Coupon: {$appliedCoupon}]" : "")
        ];

        write_debug_log('Payment', "Initiating WebPress Pay order for user #{$userId}, Plan: {$plan}, Amount: ₹{$finalAmount}" . ($appliedCoupon ? " (Coupon: {$appliedCoupon}, Disc: ₹{$discountAmount})" : "") . ($appliedRefCode ? " (RefCode: {$appliedRefCode})" : ""));

        $response = $client->createOrder($orderPayload);

        if (!empty($response['status']) && !empty($response['result']['payment_url'])) {
            $paymentUrl = $response['result']['payment_url'];

            // Record order in database with permanent customer snapshot
            try {
                $db->createPaymentRecord(
                    $orderId, 
                    $userId, 
                    $planInfo['plan_key'], 
                    $finalAmount, 
                    $paymentUrl, 
                    'webpresspay', 
                    $appliedCoupon, 
                    $discountAmount, 
                    $appliedRefCode,
                    $user['name'] ?? null,
                    $user['email'] ?? null,
                    $mobile
                );
                $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);
            } catch (Exception $e) {
                write_debug_log('Payment DB Error', "Failed to record payment order: " . $e->getMessage());
                if (!$db->getPaymentByOrderId($orderId)) {
                    return ['success' => false, 'error' => 'Could not save the order. Please try again.'];
                }
            }

            return [
                'success'     => true,
                'order_id'    => $orderId,
                'payment_url' => $paymentUrl,
                'amount'      => $finalAmount,
                'plan'        => $planInfo['display_name']
            ];
        } else {
            $errMsg = $response['message'] ?? 'Failed to initialize payment gateway order. Please check merchant token.';
            write_debug_log('Payment Error', "WebPress Pay order creation failed: " . $errMsg, json_encode($response));
            return [
                'success' => false,
                'error'   => $errMsg
            ];
        }
    }

    /**
     * Handle Instant Payment Notification (IPN) Webhook from Gateway
     */
    public static function handleWebhook() {
        global $db;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => 'Method Not Allowed']);
            exit;
        }

        $postData = $_POST;
        if (empty($postData)) {
            $rawInput = file_get_contents('php://input');
            $decoded = json_decode($rawInput, true);
            if (is_array($decoded)) {
                $postData = $decoded;
            }
        }

        $client = self::getClient($db);
        $verification = $client->verifyWebhook($postData);

        write_debug_log('Payment Webhook', "Received WebPress Pay webhook notification", json_encode($postData));

        if ($verification['verified']) {
            $orderId = $verification['order_id'];
            $data    = $verification['data'];
            $utr     = $data['utr'] ?? ($postData['utr'] ?? '');
            $amount  = (float)($data['amount'] ?? ($postData['amount'] ?? 0));

            // Security Hardening (Checklist Item 19): Authoritative server-to-server verification with gateway
            $statusCheck = $client->checkOrderStatus($orderId);
            $isGatewayConfirmed = !empty($statusCheck['status']) && strtoupper($statusCheck['status']) === 'COMPLETED';
            if (!$isGatewayConfirmed) {
                write_debug_log('Payment Webhook Alert', "Spoofed or unconfirmed webhook rejected for order #{$orderId}. Gateway status: " . ($statusCheck['status'] ?? 'NONE'), json_encode($statusCheck));
                http_response_code(400);
                header('Content-Type: application/json');
                echo json_encode(['status' => false, 'message' => 'Order verification failed with payment gateway']);
                exit;
            }

            // Sync UTR from gateway response if present
            if (!empty($statusCheck['result']['utr'])) {
                $utr = $statusCheck['result']['utr'];
            }

            $payment = $db->getPaymentByOrderId($orderId);

            // Never infer a subscription from the amount. Only an existing order fixes the price and term.
            $amount = $statusCheck['result']['amount'] ?? null;

            if ($payment && OnboardingFlow::hasOrder($db, $orderId)) {
                $result = self::fulfillCompletedOrder($orderId, 'WebPress Pay', $utr, $postData, $amount);
                http_response_code($result['success'] ? 200 : 500);
                header('Content-Type: application/json');
                echo json_encode(['status' => $result['success'], 'message' => $result['success'] ? 'Order fulfilled' : 'Provisioning requires retry']);
                exit;
            }
            if ($payment) {
                if (!self::matchesOrderAmount($payment, $amount)) {
                    write_debug_log('Payment Security Alert', "Webhook amount mismatch on Order #{$orderId}: expected {$payment['amount']}, got {$amount}");
                    http_response_code(400);
                    header('Content-Type: application/json');
                    echo json_encode(['status' => false, 'message' => 'Amount mismatch']);
                    exit;
                }
                if ($payment['status'] === 'completed') {
                    // Already fulfilled (idempotent response)
                    http_response_code(200);
                    header('Content-Type: application/json');
                    echo json_encode(['status' => true, 'message' => 'Order already fulfilled']);
                    exit;
                }

                // Activate subscription
                $userId   = (int)$payment['user_id'];
                $planKey  = $payment['plan'];
                $planInfo = self::getPlanDetails($db, $planKey);
                $expiresAt = PaymentController::subscriptionExpiry($db->getUserById($userId), $planInfo);

                // Atomically update payment status to completed (concurrency-safe)
                $statusUpdated = $db->updatePaymentStatus($orderId, 'completed', $utr, $postData);
                if (!$statusUpdated) {
                    // Already marked completed concurrently by another worker or callback
                    http_response_code(200);
                    header('Content-Type: application/json');
                    echo json_encode(['status' => true, 'message' => 'Order already fulfilled']);
                    exit;
                }

                $userPlanToStore = (strpos($planKey, 'Agency') === 0) ? 'Agency' : $planKey;

                $db->updateUserPlanDetails($userId, $userPlanToStore, 'active', $expiresAt);
                $db->updateUserStatus($userId, 'active');

                // If Multi-Business plan, update max_businesses location capacity
                if (!empty($planInfo['max_businesses']) && method_exists($db, 'updateAgencyMaxBusinesses')) {
                    $db->updateAgencyMaxBusinesses($userId, (int)$planInfo['max_businesses']);
                }

                // Credit referral commission if applicable (40% of plan price at time of purchase)
                try {
                    require_once __DIR__ . '/../referral/ReferralManager.php';
                    $paidAmount = (float)($payment['amount'] ?? 0);
                    ReferralManager::processCommissionOnPayment($userId, $paidAmount, $planKey, $orderId);
                } catch (Exception $refEx) {
                    write_debug_log('Referral Error', "Referral commission processing failed on webhook: " . $refEx->getMessage());
                }

                // Approve any pending upgrade requests for this user
                try {
                    $pendingReq = $db->getUserPendingUpgradeRequest($userId);
                    if ($pendingReq) {
                        $db->updatePlanUpgradeRequest($pendingReq['id'], 'approved', "Auto-activated via WebPress Pay Order #{$orderId} (UTR: {$utr})");
                    }
                } catch (Exception $ex) {
                    // Ignore upgrade request update exceptions
                }

                // Send confirmation email
                $targetUser = $db->getUserById($userId);
                if ($targetUser) {
                    try {
                        MailManager::sendPlanUpdated($targetUser);
                    } catch (Exception $mailEx) {
                        write_debug_log('Mail Error', "Plan update email failed on webhook: " . $mailEx->getMessage());
                    }
                }

                write_debug_log('Payment Webhook', "Order #{$orderId} fulfilled successfully. Plan '{$planKey}' activated for User #{$userId}. Bank UTR: {$utr}");

                http_response_code(200);
                header('Content-Type: application/json');
                echo json_encode(['status' => true, 'message' => 'Webhook received and plan activated successfully']);
                exit;
            } else {
                write_debug_log('Payment Webhook Notice', "Webhook received for unknown order ID: {$orderId}");
                http_response_code(200);
                header('Content-Type: application/json');
                echo json_encode(['status' => true, 'message' => 'Order not found in database']);
                exit;
            }
        } else {
            write_debug_log('Payment Webhook Notice', "Webhook verification failed or status is not SUCCESS", json_encode($postData));
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => 'Invalid or unverified webhook status']);
            exit;
        }
    }

    /**
     * Handle Customer Redirect Return Callback
     */
    public static function handleCallback() {
        global $db, $config;

        $orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';

        if (empty($orderId)) {
            redirect('/?route=business/billing');
        }

        $payment = $db ? $db->getPaymentByOrderId($orderId) : null;
        $orderStatus = 'PENDING';
        $utr = '';
        $planName = $payment ? $payment['plan'] : 'Subscription Plan';
        $amount = $payment ? (float)$payment['amount'] : 0;

        // Check real-time order status via gateway SDK
        $client = self::getClient($db);
        $statusCheck = $client->checkOrderStatus($orderId);
        // A price change must not alter an order that was already created.
        if (!$payment || ($payment['status'] ?? '') === 'completed') {
            $orderStatus = $payment ? 'COMPLETED' : 'PENDING';
            include __DIR__ . '/../../pages/frontend/payment_callback.php';
            return;
        }


        if (!empty($statusCheck['status']) && strtoupper($statusCheck['status']) === 'COMPLETED'
            && self::matchesOrderAmount($payment, $statusCheck['result']['amount'] ?? null)) {
            $orderStatus = 'COMPLETED';
            $res = $statusCheck['result'] ?? [];
            $utr = $res['utr'] ?? ($payment['utr'] ?? '');
            if (empty($amount) && !empty($res['amount'])) {
                $amount = (float)$res['amount'];
            }

            if ($payment && OnboardingFlow::hasOrder($db, $orderId)) {
                $result = self::fulfillCompletedOrder($orderId, 'WebPress Pay', $utr, $statusCheck, $statusCheck['result']['amount']);
                if (!$result['success']) $orderStatus = 'PENDING';
            } elseif ($payment) {
                $userId   = (int)$payment['user_id'];
                $planKey  = $payment['plan'];
                $planInfo = self::getPlanDetails($db, $planKey);
                $expiresAt = PaymentController::subscriptionExpiry($db->getUserById($userId), $planInfo);

                // Activate plan atomically if not already marked completed (concurrency-safe)
                $statusUpdated = $db->updatePaymentStatus($orderId, 'completed', $utr, $statusCheck);
                if ($statusUpdated) {
                    $userPlanToStore = (strpos($planKey, 'Agency') === 0) ? 'Agency' : $planKey;

                    $db->updateUserPlanDetails($userId, $userPlanToStore, 'active', $expiresAt);
                    $db->updateUserStatus($userId, 'active');

                    // If Multi-Business plan, update max_businesses location capacity
                    if (!empty($planInfo['max_businesses']) && method_exists($db, 'updateAgencyMaxBusinesses')) {
                        $db->updateAgencyMaxBusinesses($userId, (int)$planInfo['max_businesses']);
                    }

                    // Credit referral commission if applicable (40% of plan price at time of purchase)
                    try {
                        require_once __DIR__ . '/../referral/ReferralManager.php';
                        $paidAmount = (float)($amount ?: ($payment['amount'] ?? 0));
                        ReferralManager::processCommissionOnPayment($userId, $paidAmount, $planKey, $orderId);
                    } catch (Exception $refEx) {
                        write_debug_log('Referral Error', "Referral commission processing failed on callback: " . $refEx->getMessage());
                    }

                    try {
                        $pendingReq = $db->getUserPendingUpgradeRequest($userId);
                        if ($pendingReq) {
                            $db->updatePlanUpgradeRequest($pendingReq['id'], 'approved', "Auto-activated via WebPress Pay Order #{$orderId} (UTR: {$utr})");
                        }
                    } catch (Exception $ex) {
                        // ignore
                    }

                    $targetUser = $db->getUserById($userId);
                    if ($targetUser) {
                        try {
                            MailManager::sendPlanUpdated($targetUser);
                        } catch (Exception $mailEx) {
                            // ignore
                        }
                    }
                }

                // Immediately refresh active session if user is logged in
                if (isset($_SESSION['user']) && (int)$_SESSION['user']['id'] === $userId) {
                    $refreshedUser = $db->getUserById($userId);
                    if ($refreshedUser) {
                        $_SESSION['user'] = $refreshedUser;
                    }
                }
            }
        } elseif (!empty($statusCheck['status']) && strtoupper($statusCheck['status']) === 'FAILURE') {
            $orderStatus = 'FAILURE';
            if ($payment) {
                $db->updatePaymentStatus($orderId, 'failed', null, $statusCheck);
            }
        }

        include __DIR__ . '/../../pages/frontend/payment_callback.php';
    }

    /**
     * Test Gateway Connection Diagnostics (for Admin Console)
     */
    public static function testGatewayConnection() {
        global $db;

        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $token = isset($_POST['token']) ? trim($_POST['token']) : null;
        $url   = isset($_POST['url'])   ? trim($_POST['url'])   : null;

        $client = self::getClient($db, $token, $url);
        $result = $client->testConnection();

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
}
