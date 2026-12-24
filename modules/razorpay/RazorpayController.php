<?php
/**
 * RazorpayController.php
 * Handles Razorpay Orders API checkout, Standard Checkout launcher, callback verification, and diagnostics.
 */

require_once __DIR__ . '/RazorpayClient.php';
require_once __DIR__ . '/../payment/PaymentController.php';

class RazorpayController {

    public static function getClient($db, $keyIdOverride = null, $keySecretOverride = null) {
        $keyId     = $keyIdOverride !== null ? trim((string)$keyIdOverride) : trim((string)$db->getAppSetting('razorpay_key_id', ''));
        $keySecret = $keySecretOverride !== null ? trim((string)$keySecretOverride) : trim((string)$db->getAppSetting('razorpay_key_secret', ''));
        return new RazorpayClient($keyId, $keySecret);
    }

    /**
     * Initiate Checkout via Razorpay Orders API
     */
    public static function initiateCheckout($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null) {
        global $db, $config;

        $prep = PaymentController::prepareCheckoutOrder($userId, $plan, $customMobile, $couponCode, $referralCode, 'RZP_RF_');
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
        $orderRes = $client->createOrder($finalAmount, $orderId, [
            'internal_order_id' => $orderId,
            'plan'              => $planInfo['plan_key'],
            'user_id'           => (string)$userId
        ], 'INR');

        if (empty($orderRes['status']) || empty($orderRes['order']['id'])) {
            $errMsg = $orderRes['message'] ?? 'Failed to initialize Razorpay order. Please check API keys.';
            write_debug_log('Razorpay Error', "Order creation failed for user #{$userId}: {$errMsg}", json_encode($orderRes));
            return ['success' => false, 'error' => $errMsg];
        }

        $rzpOrder   = $orderRes['order'];
        $checkoutUrl = rtrim($config['app_url'], '/') . '/?route=razorpay/checkout&order_id=' . urlencode($orderId);

        try {
            $db->createPaymentRecord(
                $orderId,
                $userId,
                $planInfo['plan_key'],
                $finalAmount,
                $checkoutUrl,
                'razorpay',
                $appliedCoupon,
                $discountAmount,
                $appliedRefCode,
                $user['name'] ?? null,
                $user['email'] ?? null,
                $mobile
            );
            $db->updatePaymentStatus($orderId, 'pending', $rzpOrder['id'], [
                'razorpay_order_id' => $rzpOrder['id'],
                'amount_paise'      => $rzpOrder['amount'] ?? 0,
                'currency'          => $rzpOrder['currency'] ?? 'INR',
                'user_name'         => $user['name'] ?? '',
                'user_email'        => $user['email'] ?? '',
                'user_phone'        => $mobile
            ]);
            $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);
        } catch (\Throwable $e) {
            write_debug_log('Razorpay DB Error', 'Failed recording Razorpay order: ' . $e->getMessage());
        }

        write_debug_log('Razorpay', "Created Razorpay order {$rzpOrder['id']} (internal {$orderId}) for user #{$userId}, ₹{$finalAmount}");

        return [
            'success'     => true,
            'order_id'    => $orderId,
            'payment_url' => $checkoutUrl,
            'amount'      => $finalAmount,
            'plan'        => $planInfo['display_name']
        ];
    }

    /**
     * Render hosted launcher page that opens Razorpay Standard Checkout modal
     */
    public static function renderCheckout() {
        global $db, $config;

        $orderId = trim((string)($_GET['order_id'] ?? ''));
        if ($orderId === '' || !$db) {
            redirect('/?route=business/billing');
        }

        $payment = $db->getPaymentByOrderId($orderId);
        if (!$payment || ($payment['gateway'] ?? '') !== 'razorpay') {
            redirect('/?route=business/billing');
        }
        if (empty($_SESSION['user']) || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && ($_SESSION['user']['role'] ?? '') !== 'admin')) {
            http_response_code(403);
            redirect('/?route=login');
        }

        if (($payment['status'] ?? '') === 'completed') {
            redirect('/?route=razorpay/callback&order_id=' . urlencode($orderId));
        }

        $raw = json_decode((string)($payment['raw_response'] ?? ''), true);
        $rzpOrderId = $raw['razorpay_order_id'] ?? ($payment['utr'] ?? '');
        if ($rzpOrderId === '') {
            redirect('/?route=business/billing');
        }

        $client = self::getClient($db);
        $keyId = $client->getKeyId();
        $planInfo = PaymentController::getPlanDetails($db, $payment['plan']);
        $user = $db->getUserById((int)$payment['user_id']);

        $appName     = $config['app_name'] ?? 'Reviqx AI';
        $callbackUrl = rtrim($config['app_url'], '/') . '/?route=razorpay/callback&order_id=' . urlencode($orderId);
        $cancelUrl   = rtrim($config['app_url'], '/') . '/?route=business/plan-payment&plan=' . urlencode($payment['plan']);
        $amountPaise = (int)round((float)$payment['amount'] * 100);
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment via Razorpay | <?php echo htmlspecialchars($appName); ?></title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        body { font-family: 'IBM Plex Sans', -apple-system, sans-serif; background: #F0FDF4; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.25rem; color: #0F172A; }
        .card { background: #fff; border: 1px solid #BBF7D0; border-radius: 16px; max-width: 440px; width: 100%; padding: 2rem; text-align: center; box-shadow: 0 12px 30px rgba(52,168,83,0.12); }
        .btn { background: linear-gradient(135deg, #34A853 0%, #2D9248 100%); color: #fff; border: none; border-radius: 10px; padding: 0.85rem 1.4rem; font-size: 0.95rem; font-weight: 700; cursor: pointer; width: 100%; margin-top: 1rem; }
        .back { display: inline-block; margin-top: 1rem; color: #64748B; font-size: 0.82rem; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin: 0 0 0.4rem; font-size: 1.25rem;">Razorpay Secure Checkout</h2>
        <p style="margin: 0 0 1rem; color: #475569; font-size: 0.88rem;">
            Plan: <strong><?php echo htmlspecialchars($planInfo['display_name']); ?></strong> &bull;
            Amount: <strong style="color:#15803D;">₹<?php echo number_format((float)$payment['amount'], 2); ?></strong>
        </p>
        <p style="font-size: 0.8rem; color: #64748B; margin: 0;">Opening the Razorpay payment window... If it does not open automatically, click below.</p>
        <div id="rzpErrBox" style="display:none; background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.7rem; border-radius:8px; margin-top:0.85rem; font-size:0.82rem;"></div>
        <button type="button" id="btnOpenRzp" class="btn">Pay ₹<?php echo number_format((float)$payment['amount'], 2); ?> with Razorpay</button>
        <a href="<?php echo htmlspecialchars($cancelUrl); ?>" class="back">&larr; Back to Checkout</a>
    </div>
    <script>
        function launchRazorpay() {
            var errEl = document.getElementById('rzpErrBox');
            if (errEl) errEl.style.display = 'none';
            if (typeof Razorpay === 'undefined') {
                if (errEl) {
                    errEl.textContent = 'Razorpay Checkout script failed to load. Please refresh the page.';
                    errEl.style.display = 'block';
                }
                return;
            }
            var options = {
                key: <?php echo json_encode($keyId); ?>,
                amount: <?php echo $amountPaise; ?>,
                currency: "INR",
                name: <?php echo json_encode($appName); ?>,
                description: <?php echo json_encode($planInfo['display_name']); ?>,
                order_id: <?php echo json_encode($rzpOrderId); ?>,
                callback_url: <?php echo json_encode($callbackUrl); ?>,
                redirect: true,
                prefill: {
                    name: <?php echo json_encode((string)($user['name'] ?? ($raw['user_name'] ?? ''))); ?>,
                    email: <?php echo json_encode((string)($user['email'] ?? ($raw['user_email'] ?? ''))); ?>,
                    contact: <?php echo json_encode((string)($user['phone'] ?? ($raw['user_phone'] ?? ''))); ?>
                },
                theme: { color: "#34A853" },
                modal: {
                    ondismiss: function() {
                        if (errEl) {
                            errEl.textContent = 'Payment popup closed. Click the button below whenever you are ready to retry.';
                            errEl.style.display = 'block';
                        }
                    }
                }
            };
            var rzp = new Razorpay(options);
            rzp.on('payment.failed', function(response) {
                if (errEl) {
                    var msg = (response && response.error && response.error.description) ? response.error.description : 'Payment failed or was cancelled.';
                    errEl.textContent = msg;
                    errEl.style.display = 'block';
                }
            });
            rzp.open();
        }
        document.getElementById('btnOpenRzp').addEventListener('click', launchRazorpay);
        window.addEventListener('load', launchRazorpay);
    </script>
</body>
</html>
        <?php
        exit;
    }

    /**
     * Handle Razorpay Callback & Verify Signature / Order Payments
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
                $rawStored = json_decode((string)($payment['raw_response'] ?? ''), true);
                $expectedRzpOrderId = $rawStored['razorpay_order_id'] ?? '';

                $rzpPayId  = trim((string)($_POST['razorpay_payment_id'] ?? ($_GET['razorpay_payment_id'] ?? '')));
                $rzpOrdId  = trim((string)($_POST['razorpay_order_id'] ?? ($_GET['razorpay_order_id'] ?? $expectedRzpOrderId)));
                $rzpSig    = trim((string)($_POST['razorpay_signature'] ?? ($_GET['razorpay_signature'] ?? '')));

                $verified = false;
                $verifyPayload = $_POST ?: $_GET;

                if ($rzpPayId !== '' && $rzpOrdId !== '' && $rzpSig !== '') {
                    $orderMatches = ($expectedRzpOrderId !== '' && hash_equals($expectedRzpOrderId, $rzpOrdId));
                    if ($orderMatches && $client->verifyPaymentSignature($rzpOrdId, $rzpPayId, $rzpSig)) {
                        $verified = true;
                        $utr = $rzpPayId;
                    }
                } elseif ($expectedRzpOrderId !== '') {
                    // Fallback server-side check against Razorpay /orders/{id}/payments
                    $expectedPaise = (int)round($amount * 100);
                    $paymentsRes = $client->fetchOrderPayments($expectedRzpOrderId);
                    if (!empty($paymentsRes['status']) && !empty($paymentsRes['data']['items'])) {
                        foreach ($paymentsRes['data']['items'] as $item) {
                            $st = strtolower((string)($item['status'] ?? ''));
                            $paidPaise = (int)($item['amount'] ?? 0);
                            if (($st === 'captured' || $st === 'authorized') && $paidPaise >= $expectedPaise) {
                                $verified = true;
                                $utr = (string)($item['id'] ?? $expectedRzpOrderId);
                                $verifyPayload = $item;
                                break;
                            }
                        }
                    }
                }

                if ($verified && OnboardingFlow::hasOrder($db, $orderId)) {
                    $verified = false;
                    $capture = $client->fetchOrderPayments($expectedRzpOrderId);
                    foreach (($capture['data']['items'] ?? []) as $item) {
                        if (($item['status'] ?? '') === 'captured' && ($item['currency'] ?? '') === 'INR'
                            && (int)($item['amount'] ?? 0) === (int)round($amount * 100)
                            && (string)($item['id'] ?? '') === (string)$utr) {
                            $verified = true; $verifyPayload = $item; break;
                        }
                    }
                }
                if ($verified) {
                    $result = PaymentController::fulfillCompletedOrder($orderId, 'Razorpay', $utr, $verifyPayload, $amount);
                    $orderStatus = $result['success'] ? 'COMPLETED' : 'PENDING';
                } elseif (!empty($_POST['error'])) {
                    $orderStatus = 'FAILURE';
                    $db->updatePaymentStatus($orderId, 'failed', null, $_POST['error']);
                }
            }
        }

        include __DIR__ . '/../../pages/frontend/payment_callback.php';
    }

    /**
     * Admin Diagnostics: Test Razorpay Connection
     */
    public static function testGatewayConnection() {
        global $db;
        header('Content-Type: application/json');

        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $keyId     = isset($_POST['key_id']) ? trim((string)$_POST['key_id']) : null;
        $keySecret = isset($_POST['key_secret']) ? trim((string)$_POST['key_secret']) : null;

        $client = self::getClient($db, $keyId, $keySecret);
        echo json_encode($client->testConnection());
        exit;
    }
}
