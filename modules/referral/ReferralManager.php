<?php
/**
 * ReferralManager.php
 * Module handling Referral Program logic, tracking, commission calculation, and payouts.
 */

class ReferralManager {

    const COMMISSION_RATE_PERCENT = 20.00; // 20% commission of the current plan price
    const MIN_WITHDRAWAL_LIMIT = 1000.00;   // ₹1,000 minimum withdrawal limit
    const TRACKING_WINDOW_SECONDS = 172800; // 48-hour referral tracking cycle (48 * 3600)

    /**
     * Track an incoming referral click/visit via ?ref=XXXXX
     */
    public static function trackVisit($refCode) {
        global $db;
        $cleanCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string)$refCode));
        if (empty($cleanCode)) {
            return false;
        }

        // 48-hour cookie and session tracking
        setcookie('rf_ref_code', $cleanCode, time() + self::TRACKING_WINDOW_SECONDS, '/');
        $_SESSION['ref_code'] = $cleanCode;
        $_SESSION['ref_time'] = time();

        if ($db) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $db->recordReferralClick($cleanCode, $ip, $ua);
        }
        return true;
    }

    /**
     * Attach referral information when a new user registers
     */
    public static function getActiveReferralTracking() {
        global $db;
        $candidateCode = $_COOKIE['rf_ref_code'] ?? ($_SESSION['ref_code'] ?? null);
        if (empty($candidateCode)) {
            return null;
        }

        $cleanCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string)$candidateCode));
        if (empty($cleanCode) || !$db) {
            return null;
        }

        $partner = $db->getReferralPartnerByCode($cleanCode);
        if ($partner) {
            return [
                'code' => $cleanCode,
                'partner_id' => (int)$partner['id'],
                'referrer_id' => null,
                'click_time' => isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time()
            ];
        }

        $referrer = $db->getUserByReferralCode($cleanCode);
        if (!$referrer) {
            return null;
        }

        return [
            'code' => $cleanCode,
            'partner_id' => null,
            'referrer_id' => (int)$referrer['id'],
            'click_time' => isset($_SESSION['ref_time']) ? (int)$_SESSION['ref_time'] : time()
        ];
    }

    /**
     * Calculate and credit 40% referral commission upon successful plan purchase
     */
    public static function processCommissionOnPayment($userId, $planAmount, $planName, $orderId) {
        global $db;
        if (!$db) return false;

        $user = $db->getUserById($userId);
        if (!$user) return false;

        $referrerId = !empty($user['referrer_user_id']) ? (int)$user['referrer_user_id'] : null;
        $referredByCode = $user['referred_by_code'] ?? null;
        $partnerId = null;

        // Dedicated Referral Partner check (Primary)
        if (!empty($referredByCode)) {
            $partner = $db->getReferralPartnerByCode($referredByCode);
            if ($partner) {
                $partnerId = (int)$partner['id'];
            }
        }

        // Fallback user check (for legacy referral links)
        if (!$partnerId && !$referrerId && !empty($referredByCode)) {
            $refUser = $db->getUserByReferralCode($referredByCode);
            if ($refUser) {
                $referrerId = (int)$refUser['id'];
            }
        }

        if (!$partnerId && !$referrerId) {
            return false; // Not a referred purchase
        }

        // Prevent self-referral for user-based referrals
        if ($referrerId && $referrerId === (int)$userId) {
            return false;
        }

        // Check 48-hour referral cycle
        $clickTime = !empty($user['referral_click_time']) ? (int)$user['referral_click_time'] : null;
        $userCreatedAt = !empty($user['created_at']) ? strtotime($user['created_at']) : time();
        $now = time();

        $isWithinCycle = false;
        if ($clickTime && ($now - $clickTime) <= self::TRACKING_WINDOW_SECONDS) {
            $isWithinCycle = true;
        } elseif (($now - $userCreatedAt) <= self::TRACKING_WINDOW_SECONDS) {
            $isWithinCycle = true;
        }

        if (!$isWithinCycle) {
            write_debug_log('Referral Notice', "Payment for User #{$userId} occurred outside the 48-hour referral window. No commission credited.");
            return false;
        }

        // Prevent duplicate commission for the same order
        $pdo = $db->getPdo();
        if ($pdo) {
            $checkStmt = $pdo->prepare("SELECT id FROM referral_commissions WHERE order_id = :order_id LIMIT 1");
            $checkStmt->execute(['order_id' => $orderId]);
            if ($checkStmt->fetch()) {
                return false; // Already credited
            }
        }

        // Calculate 20% of the actual plan price paid at the time of purchase
        $planPrice = (float)$planAmount;
        if ($planPrice <= 0) {
            return false;
        }

        $rate = (float)($db->getAppSetting('referral_commission_rate', (string)self::COMMISSION_RATE_PERCENT));
        if ($rate <= 0) $rate = self::COMMISSION_RATE_PERCENT;

        $commissionAmount = round($planPrice * ($rate / 100.0), 2);

        try {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO referral_commissions (
                    partner_id, referrer_user_id, referred_user_id, order_id, 
                    plan_name, plan_price, commission_rate, commission_amount, status
                ) VALUES (
                    :partner_id, :referrer_id, :referred_id, :order_id, 
                    :plan_name, :plan_price, :rate, :amount, 'credited'
                )
            ");

            $credited = $stmt->execute([
                'partner_id' => $partnerId,
                'referrer_id' => $referrerId,
                'referred_id' => $userId,
                'order_id' => $orderId,
                'plan_name' => $planName,
                'plan_price' => $planPrice,
                'rate' => $rate,
                'amount' => $commissionAmount
            ]);

            if ($credited && $stmt->rowCount() > 0) {
                $targetLabel = $partnerId ? "Partner #{$partnerId}" : "Referrer #{$referrerId}";
                write_debug_log('Referral Success', "Credited ₹{$commissionAmount} ({$rate}% of ₹{$planPrice}) commission to {$targetLabel} for User #{$userId} Plan: {$planName}, Order: {$orderId}");
                return true;
            }
            return false;
        } catch (Exception $e) {
            write_debug_log('Referral Error', "Failed inserting commission: " . $e->getMessage());
            return false;
        }
    }
}
