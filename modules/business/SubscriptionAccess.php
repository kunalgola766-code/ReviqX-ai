<?php
/** Resolve store access from current database records, never from a session plan label. */
class SubscriptionAccess {
    public static function state($db, array $user) {
        if (($user['role'] ?? '') !== 'business') return 'other';
        if (in_array($user['status'] ?? '', ['suspended', 'pending'], true)) return 'blocked';
        $store = $db->getBusinessByOwnerId($user['id']);
        $q = $db->getPdo()->prepare("SELECT 1 FROM payments WHERE user_id = ? AND status = 'completed' LIMIT 1");
        $q->execute([(int)$user['id']]);
        $paid = (bool)$q->fetchColumn();
        $hasQr = $store && (!empty($store['qr_code_path']) || !empty($store['funnel_link']));
        if (!$paid || !$hasQr) return 'unpaid';
        $expiry = !empty($user['plan_expires_at']) ? strtotime($user['plan_expires_at']) : false;
        $lifetime = in_array($user['payment_plan'] ?? '', ['Pro_Lifetime', 'Standard_Lifetime', 'Lifetime'], true);
        if (($user['status'] ?? '') === 'active' && ($user['plan_status'] ?? '') === 'active'
            && (($expiry !== false && $expiry > time()) || ($expiry === false && $lifetime))) return 'active';
        return 'expired';
    }

    public static function destination($db, $userId, $requestedPlan = null) {
        $user = $db->getUserById($userId);
        if (!$user) return '/?route=login';
        if (($user['role'] ?? '') === 'admin') return '/?route=admin/dashboard';
        if (($user['role'] ?? '') !== 'business') return '/?route=business/dashboard';
        $state = self::state($db, $user);
        unset($_SESSION['subscription_notice']);
        if ($state === 'active') return '/?route=business/dashboard';
        if ($state === 'blocked') return '/?route=account/unavailable';
        if ($state === 'expired') {
            $_SESSION['subscription_notice'] = 'renewal';
            return '/?route=business/billing';
        }
        // An explicitly selected plan resumes the existing onboarding flow.
        require_once __DIR__ . '/../payment/PaymentController.php';
        $plan = PaymentController::proKey($requestedPlan);
        if ($plan) return '/?route=business/personal-setup&plan=' . rawurlencode($plan);
        $_SESSION['subscription_notice'] = 'welcome';
        return '/pricing/';
    }
}
