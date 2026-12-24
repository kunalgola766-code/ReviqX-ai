<?php
/**
 * PayUController.php
 * Handles PayU Hosted Checkout (SHA-512 signed POST), callback verification (reverse hash + verify_payment WS), and diagnostics.
 */

require_once __DIR__ . '/PayUClient.php';
require_once __DIR__ . '/../payment/PaymentController.php';

class PayUController {

    public static function getClient($db, $keyOverride = null, $saltOverride = null, $envOverride = null) {
        $key  = $keyOverride !== null ? trim((string)$keyOverride) : trim((string)$db->getAppSetting('payu_merchant_key', ''));
        $salt = $saltOverride !== null ? trim((string)$saltOverride) : trim((string)$db->getAppSetting('payu_merchant_salt', ''));
        $env  = $envOverride !== null ? trim((string)$envOverride) : trim((string)$db->getAppSetting('payu_env', 'test'));
        return new PayUClient($key, $salt, $env);
    }

    /**
     * Initiate Checkout with PayU Hosted Checkout
     */
    public static function initiateCheckout($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null) {
        global $db, $config;

        $prep = PaymentController::prepareCheckoutOrder($userId, $plan, $customMobile, $couponCode, $referralCode, 'PAYU_RF_');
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

        $client = self::getClient($db);
        if ($client->getMerchantKey() === '' || trim((string)$db->getAppSetting('payu_merchant_salt', '')) === '') {
            return ['success' => false, 'error' => 'PayU Merchant Key and Salt are not configured in Admin Panel.'];
        }

        $amountStr   = number_format((float)$finalAmount, 2, '.', '');
        $productinfo = preg_replace('/[^a-zA-Z0-9 _\-]/', '', $planInfo['display_name']) ?: 'Reviqx AI Plan';
        $firstname   = preg_replace('/[^a-zA-Z0-9 _\-]/', '', (string)($user['name'] ?? 'Customer')) ?: 'Customer';
        $email       = filter_var((string)($user['email'] ?? ''), FILTER_VALIDATE_EMAIL) ? $user['email'] : 'customer@example.com';

        $callbackUrl = rtrim($config['app_url'], '/') . '/?route=payu/callback&order_id=' . urlencode($orderId);
        $hash        = $client->generateRequestHash($orderId, $amountStr, $productinfo, $firstname, $email);
        $checkoutUrl = rtrim($config['app_url'], '/') . '/?route=payu/checkout&order_id=' . urlencode($orderId);

        $payuParams = [
            'action_url'  => $client->getPaymentUrl(),
            'key'         => $client->getMerchantKey(),
            'txnid'       => $orderId,
            'amount'      => $amountStr,
            'productinfo' => $productinfo,
            'firstname'   => $firstname,
            'email'       => $email,
            'phone'       => $mobile,
            'surl'        => $callbackUrl,
            'furl'        => $callbackUrl,
            'hash'        => $hash
        ];

        try {
            $db->createPaymentRecord(
                $orderId,
                $userId,
                $planInfo['plan_key'],
                $finalAmount,
                $checkoutUrl,
                'payu',
                $appliedCoupon,
                $discountAmount,
                $appliedRefCode,
                $user['name'] ?? null,
                $user['email'] ?? null,
                $mobile
            );
            $db->updatePaymentStatus($orderId, 'pending', null, $payuParams);
            $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);
        } catch (\Throwable $e) {
            write_debug_log('PayU DB Error', 'Failed recording PayU order: ' . $e->getMessage());
        }

        write_debug_log('PayU', "Initiated PayU order {$orderId} for user #{$userId}, ₹{$amountStr}");

        return [
            'success'     => true,
            'order_id'    => $orderId,
            'payment_url' => $checkoutUrl,
            'amount'      => $finalAmount,
            'plan'        => $planInfo['display_name']
        ];
    }

    /**
     * Render auto-submitting PayU Hosted Checkout POST form
     */
    public static function renderCheckout() {
        global $db, $config;

        $orderId = trim((string)($_GET['order_id'] ?? ''));
        if ($orderId === '' || !$db) {
            redirect('/?route=business/billing');
        }

        $payment = $db->getPaymentByOrderId($orderId);
        if (!$payment || ($payment['gateway'] ?? '') !== 'payu') {
            redirect('/?route=business/billing');
        }
        if (empty($_SESSION['user']) || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && ($_SESSION['user']['role'] ?? '') !== 'admin')) {
            http_response_code(403);
            redirect('/?route=login');
        }

        if (($payment['status'] ?? '') === 'completed') {
            redirect('/?route=payu/callback&order_id=' . urlencode($orderId));
        }

        $raw = json_decode((string)($payment['raw_response'] ?? ''), true);
        if (!is_array($raw) || empty($raw['action_url']) || empty($raw['hash'])) {
            redirect('/?route=business/billing');
        }

        $appName = $config['app_name'] ?? 'Reviqx AI';
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to PayU | <?php echo htmlspecialchars($appName); ?></title>
    <style>
        body { font-family: 'IBM Plex Sans', -apple-system, sans-serif; background: #F0FDF4; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.25rem; color: #0F172A; }
        .card { background: #fff; border: 1px solid #BBF7D0; border-radius: 16px; max-width: 420px; width: 100%; padding: 2rem; text-align: center; box-shadow: 0 12px 30px rgba(52,168,83,0.12); }
        .btn { background: linear-gradient(135deg, #34A853 0%, #2D9248 100%); color: #fff; border: none; border-radius: 10px; padding: 0.85rem 1.4rem; font-size: 0.92rem; font-weight: 700; cursor: pointer; width: 100%; margin-top: 1rem; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin: 0 0 0.45rem; font-size: 1.2rem;">Redirecting to PayU...</h2>
        <p style="margin: 0; color: #475569; font-size: 0.85rem;">Please wait while we securely transfer you to PayU Hosted Checkout for ₹<?php echo htmlspecialchars($raw['amount']); ?>.</p>
        <form id="payuCheckoutForm" method="POST" action="<?php echo htmlspecialchars($raw['action_url']); ?>">
            <input type="hidden" name="key" value="<?php echo htmlspecialchars($raw['key']); ?>">
            <input type="hidden" name="txnid" value="<?php echo htmlspecialchars($raw['txnid']); ?>">
            <input type="hidden" name="amount" value="<?php echo htmlspecialchars($raw['amount']); ?>">
            <input type="hidden" name="productinfo" value="<?php echo htmlspecialchars($raw['productinfo']); ?>">
            <input type="hidden" name="firstname" value="<?php echo htmlspecialchars($raw['firstname']); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($raw['email']); ?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($raw['phone']); ?>">
            <input type="hidden" name="surl" value="<?php echo htmlspecialchars($raw['surl']); ?>">
            <input type="hidden" name="furl" value="<?php echo htmlspecialchars($raw['furl']); ?>">
            <input type="hidden" name="udf1" value="">
            <input type="hidden" name="udf2" value="">
            <input type="hidden" name="udf3" value="">
            <input type="hidden" name="udf4" value="">
            <input type="hidden" name="udf5" value="">
            <input type="hidden" name="hash" value="<?php echo htmlspecialchars($raw['hash']); ?>">
            <button type="submit" class="btn">Proceed to PayU</button>
        </form>
    </div>
    <script>document.getElementById('payuCheckoutForm').submit();</script>
</body>
</html>
        <?php
        exit;
    }

    /**
     * Handle PayU Callback (Verify Reverse SHA-512 Hash & Server-to-Server verify_payment)
     */
    public static function handleCallback() {
        global $db, $config;

        $orderId = trim((string)($_POST['txnid'] ?? ($_GET['order_id'] ?? '')));
        if ($orderId === '') {
            redirect('/?route=business/billing');
        }

        $payment = $db ? $db->getPaymentByOrderId($orderId) : null;
        $orderStatus = 'PENDING';
        $utr = '';
        $planName = $payment ? $payment['plan'] : 'Subscription Plan';
        $amount = $payment ? (float)$payment['amount'] : 0;

        if ($payment) {
            if (($payment['status'] ?? '') === 'completed') {
                $orderStatus = 'COMPLETED';
                $utr = $payment['utr'] ?? '';
            } else {
                $client = self::getClient($db);
                $postStatus = strtolower(trim((string)($_POST['status'] ?? '')));
                $hashValid = !empty($_POST) && $client->verifyResponseHash($_POST);

                $wsRes = $client->verifyPaymentStatus($orderId);
                $wsTx = $wsRes['data']['transaction_details'][$orderId] ?? null;
                $wsStatus = strtolower(trim((string)($wsTx['status'] ?? '')));

                $signedSuccess = $hashValid && $postStatus === 'success';
                $paidAmt = $signedSuccess ? ($_POST['amount'] ?? null) : ($wsTx['amt'] ?? $wsTx['transaction_amount'] ?? null);
                if (($signedSuccess || $wsStatus === 'success') && PaymentController::matchesOrderAmount($payment, $paidAmt)) {
                    $utr = (string)($_POST['bank_ref_num'] ?? ($_POST['mihpayid'] ?? ($wsTx['bank_ref_num'] ?? ($wsTx['mihpayid'] ?? $orderId))));
                    $result = PaymentController::fulfillCompletedOrder($orderId, 'PayU', $utr, $signedSuccess ? $_POST : ($wsTx ?: []), $paidAmt);
                    $orderStatus = $result['success'] ? 'COMPLETED' : 'PENDING';
                } elseif (in_array($postStatus, ['failure', 'failed', 'cancel', 'cancelled'], true) || $wsStatus === 'failure') {
                    $orderStatus = 'FAILURE';
                    $db->updatePaymentStatus($orderId, 'failed', null, $_POST ?: ($wsTx ?: []));
                }
            }
        }

        include __DIR__ . '/../../pages/frontend/payment_callback.php';
    }

    /**
     * Admin Diagnostics: Test PayU Merchant Key & Salt Connection
     */
    public static function testGatewayConnection() {
        global $db;
        header('Content-Type: application/json');

        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $key  = isset($_POST['key']) ? trim((string)$_POST['key']) : null;
        $salt = isset($_POST['salt']) ? trim((string)$_POST['salt']) : null;
        $env  = isset($_POST['env']) ? trim((string)$_POST['env']) : null;

        $client = self::getClient($db, $key, $salt, $env);
        echo json_encode($client->testConnection());
        exit;
    }
}
