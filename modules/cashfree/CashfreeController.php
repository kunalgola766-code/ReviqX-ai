<?php
/**
 * CashfreeController.php
 * Handles Cashfree Payment Gateway (v2023-08-01) order creation, JS v3 SDK checkout, callback verification, and diagnostics.
 */

require_once __DIR__ . '/CashfreeClient.php';
require_once __DIR__ . '/../payment/PaymentController.php';

class CashfreeController {

    public static function getClient($db, $clientIdOverride = null, $clientSecretOverride = null, $envOverride = null) {
        global $config;
        $localCashfree = is_array($config['cashfree_gateway'] ?? null) ? $config['cashfree_gateway'] : [];
        $storedClientId = trim((string)$db->getAppSetting('cashfree_client_id', ''));
        $storedClientSecret = trim((string)$db->getAppSetting('cashfree_client_secret', ''));
        $storedEnvironment = trim((string)$db->getAppSetting('cashfree_env', ''));
        $clientId     = $clientIdOverride !== null ? trim((string)$clientIdOverride) : ($storedClientId !== '' ? $storedClientId : trim((string)($localCashfree['client_id'] ?? '')));
        $clientSecret = $clientSecretOverride !== null ? trim((string)$clientSecretOverride) : ($storedClientSecret !== '' ? $storedClientSecret : trim((string)($localCashfree['client_secret'] ?? '')));
        $env          = $envOverride !== null ? trim((string)$envOverride) : ($storedEnvironment !== '' ? $storedEnvironment : trim((string)($localCashfree['environment'] ?? 'sandbox')));
        return new CashfreeClient($clientId, $clientSecret, $env);
    }

    /**
     * Initiate Checkout via Cashfree Orders API
     */
    public static function initiateCheckout($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null) {
        global $db, $config;

        $client = self::getClient($db);
        if ($client->getEnvironment() === 'production' && CashfreeClient::usesLocalPopup($config['app_url'])) {
            return ['success' => false, 'error' => CashfreeClient::LOCAL_LIVE_MESSAGE];
        }
        $prep = PaymentController::prepareCheckoutOrder($userId, $plan, $customMobile, $couponCode, $referralCode, 'CF_RF_');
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

        $returnUrl = rtrim($config['app_url'], '/') . '/?route=cashfree/callback&order_id=' . urlencode($orderId);

        $orderRes = $client->createOrder($orderId, $finalAmount, [
            'customer_id'    => 'user_' . $userId,
            'customer_phone' => $mobile,
            'customer_email' => (string)($user['email'] ?? 'customer@example.com'),
            'customer_name'  => (string)($user['name'] ?? 'Reviqx AI User')
        ], $returnUrl, 'INR', 'Reviqx AI Plan: ' . $planInfo['display_name']);

        if (empty($orderRes['status']) || empty($orderRes['order']['payment_session_id'])) {
            $errMsg = $orderRes['message'] ?? 'Failed to initialize Cashfree order. Please check App ID & Secret Key.';
            write_debug_log('Cashfree Error', "Order creation failed for user #{$userId}: {$errMsg}", json_encode($orderRes));
            return ['success' => false, 'error' => $errMsg];
        }

        $cfOrder     = $orderRes['order'];
        $checkoutUrl = rtrim($config['app_url'], '/') . '/?route=cashfree/checkout&order_id=' . urlencode($orderId);

        try {
            $db->createPaymentRecord(
                $orderId,
                $userId,
                $planInfo['plan_key'],
                $finalAmount,
                $checkoutUrl,
                'cashfree',
                $appliedCoupon,
                $discountAmount,
                $appliedRefCode,
                $user['name'] ?? null,
                $user['email'] ?? null,
                $mobile
            );
            $db->updatePaymentStatus($orderId, 'pending', $cfOrder['cf_order_id'] ?? null, [
                'cf_order_id'        => $cfOrder['cf_order_id'] ?? '',
                'payment_session_id' => $cfOrder['payment_session_id'],
                'environment'        => $client->getEnvironment()
            ]);
            $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);
        } catch (\Throwable $e) {
            write_debug_log('Cashfree DB Error', 'Failed recording Cashfree order: ' . $e->getMessage());
        }

        write_debug_log('Cashfree', "Created Cashfree order {$orderId} for user #{$userId}, ₹{$finalAmount}");

        return [
            'success'     => true,
            'order_id'    => $orderId,
            'payment_url' => $checkoutUrl,
            'amount'      => $finalAmount,
            'plan'        => $planInfo['display_name']
        ];
    }

    /**
     * Render Cashfree JS SDK v3 Checkout Launcher
     */
    public static function renderCheckout() {
        global $db, $config;

        $orderId = trim((string)($_GET['order_id'] ?? ''));
        if ($orderId === '' || !$db) {
            redirect('/?route=business/billing');
        }

        $payment = $db->getPaymentByOrderId($orderId);
        if (!$payment || ($payment['gateway'] ?? '') !== 'cashfree') {
            redirect('/?route=business/billing');
        }
        $shared = false;
        if (str_starts_with($orderId, 'AS_') && $payment['status'] === 'pending') {
            parse_str(parse_url($payment['payment_url'] ?? '', PHP_URL_QUERY) ?? '', $query);
            $shared = !empty($query['access']) && hash_equals($query['access'], (string)($_GET['access'] ?? ''));
        }
        if (!$shared && (empty($_SESSION['user']) || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && ($_SESSION['user']['role'] ?? '') !== 'admin'))) {
            http_response_code(403);
            redirect('/?route=login');
        }

        if (($payment['status'] ?? '') === 'completed') {
            redirect('/?route=cashfree/callback&order_id=' . urlencode($orderId));
        }

        $raw = json_decode((string)($payment['raw_response'] ?? ''), true);
        $paymentSessionId = $raw['payment_session_id'] ?? '';
        $mode = ($raw['environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
        if ($mode === 'production' && CashfreeClient::usesLocalPopup($config['app_url'])) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<p>' . htmlspecialchars(CashfreeClient::LOCAL_LIVE_MESSAGE) . '</p>';
            echo '<a href="/?route=cashfree/callback&amp;order_id=' . urlencode($orderId) . '">Check existing payment status</a>';
            exit;
        }
        if ($paymentSessionId === '') {
            redirect('/?route=business/billing');
        }

        $planInfo  = PaymentController::getPlanDetails($db, $payment['plan']);
        $appName   = $config['app_name'] ?? 'Reviqx AI';
        $cancelUrl = rtrim($config['app_url'], '/') . '/?route=business/plan-payment&plan=' . urlencode($payment['plan']);
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment via Cashfree | <?php echo htmlspecialchars($appName); ?></title>
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    <style>
        body { font-family: 'IBM Plex Sans', -apple-system, sans-serif; background: #F0FDF4; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.25rem; color: #0F172A; }
        .card { background: #fff; border: 1px solid #BBF7D0; border-radius: 16px; max-width: 440px; width: 100%; padding: 2rem; text-align: center; box-shadow: 0 12px 30px rgba(52,168,83,0.12); }
        .btn { background: linear-gradient(135deg, #34A853 0%, #2D9248 100%); color: #fff; border: none; border-radius: 10px; padding: 0.85rem 1.4rem; font-size: 0.95rem; font-weight: 700; cursor: pointer; width: 100%; margin-top: 1rem; }
        .back { display: inline-block; margin-top: 1rem; color: #64748B; font-size: 0.82rem; text-decoration: none; font-weight: 600; }
        .err { display: none; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 0.7rem; border-radius: 8px; margin-top: 0.85rem; font-size: 0.82rem; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin: 0 0 0.4rem; font-size: 1.25rem;">Cashfree Secure Checkout</h2>
        <p style="margin: 0 0 1rem; color: #475569; font-size: 0.88rem;">
            Plan: <strong><?php echo htmlspecialchars($planInfo['display_name']); ?></strong> &bull;
            Amount: <strong style="color:#15803D;">₹<?php echo number_format((float)$payment['amount'], 2); ?></strong>
        </p>
        <p style="font-size: 0.8rem; color: #64748B; margin: 0;"><?= CashfreeClient::usesLocalPopup($config['app_url']) ? 'Click below to open Cashfree checkout.' : 'Redirecting to Cashfree Checkout... Click below if nothing happens.' ?></p>
        <div id="cfErr" class="err"></div>
        <button type="button" id="btnOpenCf" class="btn">Pay ₹<?php echo number_format((float)$payment['amount'], 2); ?> with Cashfree</button>
        <a href="<?php echo htmlspecialchars($cancelUrl); ?>" class="back">&larr; Back to Checkout</a>
    </div>
    <script>
        const cashfree = Cashfree({ mode: <?php echo json_encode($mode); ?> });
        const localPopup = <?= json_encode(CashfreeClient::usesLocalPopup($config['app_url'])) ?>;
        const verifyUrl = <?= json_encode('/?route=cashfree/callback&order_id=' . urlencode($orderId)) ?>;
        function launchCashfree() {
            cashfree.checkout({
                paymentSessionId: <?php echo json_encode($paymentSessionId); ?>,
                redirectTarget: localPopup ? "_modal" : "_self"
            }).then(function(result) {
                if (result && result.error) {
                    var errEl = document.getElementById('cfErr');
                    errEl.textContent = result.error.message || 'Unable to launch Cashfree checkout.';
                    errEl.style.display = 'block';
                } else if (localPopup) {
                    window.location.assign(verifyUrl);
                }
            });
        }
        document.getElementById('btnOpenCf').addEventListener('click', launchCashfree);
        if (!localPopup) {
            window.addEventListener('load', launchCashfree);
        }
    </script>
</body>
</html>
        <?php
        exit;
    }

    /**
     * Handle Cashfree Return Callback & Verify Order Status Server-Side
     */
    public static function handleCallback() {
        global $db, $config;

        $orderId = trim((string)($_GET['order_id'] ?? ''));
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
                $orderCheck = $client->getOrder($orderId);
                $cfOrderData = $orderCheck['data'] ?? [];
                $cfStatus = strtoupper((string)($cfOrderData['order_status'] ?? ''));
                $cfPaidAmount = (float)($cfOrderData['order_amount'] ?? 0);

                if ($cfStatus === 'PAID' && ($cfOrderData['order_id'] ?? '') === $orderId && ($cfOrderData['order_currency'] ?? '') === 'INR'
                    && PaymentController::matchesOrderAmount($payment, $cfPaidAmount)) {
                    $paymentsRes = $client->getOrderPayments($orderId);
                    $utr = (string)($cfOrderData['cf_order_id'] ?? $orderId);
                    if (!empty($paymentsRes['status']) && is_array($paymentsRes['data'])) {
                        foreach ($paymentsRes['data'] as $pItem) {
                            if (strtoupper((string)($pItem['payment_status'] ?? '')) === 'SUCCESS') {
                                $utr = (string)($pItem['bank_reference'] ?: ($pItem['cf_payment_id'] ?: $utr));
                                break;
                            }
                        }
                    }
                    $result = PaymentController::fulfillCompletedOrder($orderId, 'Cashfree', $utr, $cfOrderData, $cfPaidAmount);
                    $orderStatus = $result['success'] ? 'COMPLETED' : 'PENDING';
                } elseif (in_array($cfStatus, ['EXPIRED', 'TERMINATED', 'CANCELLED'], true)) {
                    $orderStatus = 'FAILURE';
                    $db->updatePaymentStatus($orderId, 'failed', null, $cfOrderData);
                }
            }
        }

        include __DIR__ . '/../../pages/frontend/payment_callback.php';
    }

    /**
     * Admin Diagnostics: Test Cashfree API Connection
     */
    public static function testGatewayConnection() {
        global $db;
        header('Content-Type: application/json');

        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $clientId     = isset($_POST['client_id']) ? trim((string)$_POST['client_id']) : null;
        $clientSecret = isset($_POST['client_secret']) ? trim((string)$_POST['client_secret']) : null;
        $env          = isset($_POST['env']) ? trim((string)$_POST['env']) : null;

        $client = self::getClient($db, $clientId, $clientSecret, $env);
        echo json_encode($client->testConnection());
        exit;
    }
}
