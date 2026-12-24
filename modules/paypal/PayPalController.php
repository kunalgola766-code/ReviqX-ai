<?php
/**
 * PayPalController.php
 * Handles PayPal Orders REST API v2 checkout creation, approve redirect, server-side capture on return, and OAuth test diagnostics.
 */

require_once __DIR__ . '/PayPalClient.php';
require_once __DIR__ . '/../payment/PaymentController.php';

class PayPalController {

    public static function getClient($db, $clientIdOverride = null, $clientSecretOverride = null, $envOverride = null) {
        $clientId     = $clientIdOverride !== null ? trim((string)$clientIdOverride) : trim((string)$db->getAppSetting('paypal_client_id', ''));
        $clientSecret = $clientSecretOverride !== null ? trim((string)$clientSecretOverride) : trim((string)$db->getAppSetting('paypal_client_secret', ''));
        $env          = $envOverride !== null ? trim((string)$envOverride) : trim((string)$db->getAppSetting('paypal_env', 'sandbox'));
        return new PayPalClient($clientId, $clientSecret, $env);
    }

    /**
     * Initiate Checkout via PayPal Orders API v2
     */
    public static function initiateCheckout($userId, $plan, $customMobile = null, $couponCode = null, $referralCode = null) {
        global $db, $config;

        $prep = PaymentController::prepareCheckoutOrder($userId, $plan, $customMobile, $couponCode, $referralCode, 'PP_RF_');
        if (empty($prep['success'])) {
            return $prep;
        }

        $user           = $prep['user'];
        $planInfo       = $prep['plan_info'];
        $finalAmountInr = $prep['final_amount'];
        $appliedCoupon  = $prep['applied_coupon'];
        $discountAmount = $prep['discount_amount'];
        $appliedRefCode = $prep['applied_ref'];
        $mobile         = $prep['mobile'];
        $orderId        = $prep['order_id'];

        $currency = strtoupper(trim((string)$db->getAppSetting('paypal_currency', 'USD'))) ?: 'USD';
        $inrRate  = (float)$db->getAppSetting('paypal_inr_rate', '85');
        if ($inrRate <= 0) {
            $inrRate = 85.0;
        }

        // Convert INR plan amount to PayPal currency if non-INR (minimum 0.50 in international currency)
        $paypalAmount = ($currency === 'INR')
            ? round($finalAmountInr, 2)
            : max(0.50, round($finalAmountInr / $inrRate, 2));

        $returnUrl = rtrim($config['app_url'], '/') . '/?route=paypal/callback&order_id=' . urlencode($orderId);
        $cancelUrl = rtrim($config['app_url'], '/') . '/?route=paypal/callback&cancel=1&order_id=' . urlencode($orderId);

        $client = self::getClient($db);
        $orderRes = $client->createOrder(
            $paypalAmount,
            $currency,
            $orderId,
            'Reviqx AI - ' . $planInfo['display_name'],
            $returnUrl,
            $cancelUrl
        );

        if (empty($orderRes['status']) || empty($orderRes['approve_url'])) {
            $errMsg = $orderRes['message'] ?? 'Failed to create PayPal checkout order. Please verify PayPal credentials.';
            write_debug_log('PayPal Error', "Order creation failed for user #{$userId}: {$errMsg}", json_encode($orderRes));
            return ['success' => false, 'error' => $errMsg];
        }

        $ppOrder    = $orderRes['order'];
        $approveUrl = $orderRes['approve_url'];

        try {
            $db->createPaymentRecord(
                $orderId,
                $userId,
                $planInfo['plan_key'],
                $finalAmountInr,
                $approveUrl,
                'paypal',
                $appliedCoupon,
                $discountAmount,
                $appliedRefCode,
                $user['name'] ?? null,
                $user['email'] ?? null,
                $mobile
            );
            $db->updatePaymentStatus($orderId, 'pending', $ppOrder['id'], [
                'paypal_order_id' => $ppOrder['id'],
                'paypal_currency' => $currency,
                'paypal_amount'   => $paypalAmount,
                'environment'     => $client->getEnvironment()
            ]);
            $db->createPlanUpgradeRequest($userId, $planInfo['plan_key']);
        } catch (\Throwable $e) {
            write_debug_log('PayPal DB Error', 'Failed recording PayPal order: ' . $e->getMessage());
        }

        write_debug_log('PayPal', "Created PayPal order {$ppOrder['id']} ({$currency} {$paypalAmount}) for user #{$userId}");

        return [
            'success'     => true,
            'order_id'    => $orderId,
            'payment_url' => $approveUrl,
            'amount'      => $finalAmountInr,
            'plan'        => $planInfo['display_name']
        ];
    }

    /**
     * Handle PayPal Return / Cancel Callback & Capture Order Server-Side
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
            } elseif (!empty($_GET['cancel'])) {
                $orderStatus = 'FAILURE';
                $db->updatePaymentStatus($orderId, 'failed', null, ['cancelled_by_user' => true]);
            } else {
                $rawStored = json_decode((string)($payment['raw_response'] ?? ''), true);
                $expectedPpOrderId = trim((string)($rawStored['paypal_order_id'] ?? ''));
                $ppOrderId = trim((string)($_GET['token'] ?? $expectedPpOrderId));

                if ($expectedPpOrderId !== '' && $ppOrderId !== '' && hash_equals($expectedPpOrderId, $ppOrderId)) {
                    $client = self::getClient($db);
                    $capRes = $client->captureOrder($ppOrderId);
                    $capData = $capRes['data'] ?? [];
                    $capStatus = strtoupper((string)($capData['status'] ?? ''));

                    if ($capStatus !== 'COMPLETED') {
                        // Also check order status directly in case it was already captured
                        $ordCheck = $client->getOrder($ppOrderId);
                        if (!empty($ordCheck['status']) && strtoupper((string)($ordCheck['data']['status'] ?? '')) === 'COMPLETED') {
                            $capStatus = 'COMPLETED';
                            $capData = $ordCheck['data'];
                        }
                    }

                    if ($capStatus === 'COMPLETED' && OnboardingFlow::hasOrder($db, $orderId)) {
                        $capture = $capData['purchase_units'][0]['payments']['captures'][0] ?? [];
                        $capturedAmount = $capture['amount'] ?? [];
                        if (($capture['status'] ?? '') !== 'COMPLETED'
                            || ($capturedAmount['currency_code'] ?? '') !== ($rawStored['paypal_currency'] ?? null)
                            || !isset($rawStored['paypal_amount'], $capturedAmount['value'])
                            || round((float)$capturedAmount['value'] * 100) !== round((float)$rawStored['paypal_amount'] * 100)) {
                            $capStatus = 'PENDING';
                        }
                    }
                    if ($capStatus === 'COMPLETED') {
                        $captureId = $capData['purchase_units'][0]['payments']['captures'][0]['id'] ?? $ppOrderId;
                        $utr = (string)$captureId;
                        $result = PaymentController::fulfillCompletedOrder($orderId, 'PayPal', $utr, $capData, $amount);
                        $orderStatus = $result['success'] ? 'COMPLETED' : 'PENDING';
                    }
                }
            }
        }

        include __DIR__ . '/../../pages/frontend/payment_callback.php';
    }

    /**
     * Admin Diagnostics: Test PayPal REST OAuth Connection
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
