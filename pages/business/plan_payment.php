<?php
/**
 * plan_payment.php
 * Ultra-Modern SaaS Plan Checkout & Instant UPI Payment Gateway Interface.
 * Standardized with the Business Dashboard and Services design system.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$userId = (int)$_SESSION['user']['id'];

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
$plan = PaymentController::proKey($_GET['plan'] ?? '');
if (!$plan) redirect('/?route=business/billing');
$option = PaymentController::getPlanDetails($db, $plan);
$isBusinessOwner = ($_SESSION['user']['role'] ?? '') === 'business';
$existingStore = $isBusinessOwner ? $db->getBusinessByOwnerId($userId) : null;
$isNewStoreCheckout = $isBusinessOwner && !$existingStore;
$checkoutUser = $isBusinessOwner ? $db->getUserById($userId) : null;
$isPrePaymentCheckout = $isBusinessOwner && ($isNewStoreCheckout || ($checkoutUser && AuthController::requiresInitialPayment($checkoutUser)));
if ($isNewStoreCheckout) {
    $draft = OnboardingFlow::draft($db, $userId);
    if (empty($draft['business']['complete']) || empty($draft['review']['complete']) || ($draft['plan_key'] ?? '') !== $plan)
        redirect('/?route=business/onboard&plan=' . urlencode($plan));
}
if ($option['price'] === null) {
    $_SESSION['billing_error'] = 'This billing period is currently unavailable.';
    redirect('/?route=business/billing');
}
require_once __DIR__ . '/../../modules/razorpay/RazorpayController.php';
require_once __DIR__ . '/../../modules/cashfree/CashfreeController.php';
require_once __DIR__ . '/../../modules/payu/PayUController.php';
require_once __DIR__ . '/../../modules/paypal/PayPalController.php';
require_once __DIR__ . '/../../modules/manual_upi/ManualUpiController.php';

$details = [
    'name' => $option['display_name'],
    'price' => '₹' . number_format($option['price']),
    'raw_price' => $option['price'],
    'period' => $option['period_label'],
    'limit' => '1 Single Business Profile',
    'badge' => 'Pro Plan',
];
$rawPrice = (float)$details['raw_price'];
$errorMsg = '';

// Load Admin-configured Payment Methods
$supportedGateways = ['razorpay', 'cashfree', 'manual_upi'];
$activeGateway = $db->getAppSetting('active_payment_gateway', 'cashfree');
if (!in_array($activeGateway, $supportedGateways, true)) {
    $activeGateway = 'cashfree';
}
$dualGatewayEnabled = $db->getAppSetting('dual_gateway_enabled', '0') === '1';
$secondaryGateway = $db->getAppSetting('secondary_payment_gateway', '');
if (!in_array($secondaryGateway, $supportedGateways, true) || $secondaryGateway === $activeGateway) {
    $secondaryGateway = '';
}
$allowMethodSwitch = $dualGatewayEnabled || ($db->getAppSetting('checkout_allow_method_switch', '0') === '1');

$enabledMethods = [];
if ($dualGatewayEnabled && $secondaryGateway !== '') {
    $enabledMethods = [$activeGateway, $secondaryGateway];
} elseif ($allowMethodSwitch) {
    foreach ($supportedGateways as $gwKey) {
        $defaultEn = ($gwKey === 'cashfree') ? '1' : '0';
        if ($db->getAppSetting($gwKey . '_enabled', $defaultEn) === '1' || $activeGateway === $gwKey) {
            $enabledMethods[] = $gwKey;
        }
    }
}
if (empty($enabledMethods)) {
    $enabledMethods = [$activeGateway];
}

$selectedMethod = $activeGateway;
if ($allowMethodSwitch && isset($_POST['payment_method']) && in_array($_POST['payment_method'], $enabledMethods, true)) {
    $selectedMethod = $_POST['payment_method'];
} elseif ($allowMethodSwitch && isset($_GET['method']) && in_array($_GET['method'], $enabledMethods, true)) {
    $selectedMethod = $_GET['method'];
}

$manualUpiId           = trim((string)$db->getAppSetting('payment_upi_id', 'reviewflow@upi'));
$manualUpiName         = trim((string)$db->getAppSetting('payment_upi_name', $config['app_name'] ?? 'Reviqx AI'));
$manualUpiQrPath       = trim((string)$db->getAppSetting('payment_qr_code', ''));
$manualUpiInstructions = trim((string)$db->getAppSetting('payment_instructions', 'Complete the UPI payment below and click I Paid to send a verification request to Admin.'));

$submittedManualReq = null;
if (isset($_GET['manual_submitted']) && $_GET['manual_submitted'] === '1' && !empty($_GET['order_id'])) {
    $candidateReq = ManualUpiController::getRequestByOrderId($db, trim($_GET['order_id']));
    if ($candidateReq && (int)$candidateReq['user_id'] === $userId) {
        $submittedManualReq = $candidateReq;
    }
}

// Pre-fill referral code if available
$userObj = $db->getUserById($userId);
$prefillRefCode = $userObj['referred_by_code'] ?? ($_COOKIE['rf_ref_code'] ?? ($_SESSION['ref_code'] ?? ''));

// Handle AJAX and form requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'validate_coupon') {
        header('Content-Type: application/json');
        if (!Csrf::validateRequest() || !SecurityHelper::checkRateLimit('coupon_' . $userId, 60, 60)) {
            echo json_encode(['valid' => false, 'message' => 'Please refresh the page and try again.']);
            exit;
        }
        try {
            $quote = CouponService::quote($db, $userId, $plan, $rawPrice, $_POST['coupon_code'] ?? '');
            echo json_encode(['valid' => true, 'coupon' => $quote['code'], 'discount' => $quote['discount'],
                'final' => $quote['final'], 'formatted_discount' => '-₹' . number_format($quote['discount'], 2),
                'formatted_final' => '₹' . number_format($quote['final'], 2),
                'message' => 'Coupon applied successfully! You saved ₹' . number_format($quote['discount'], 2) . '.']);
        } catch (CouponException $e) {
            echo json_encode(['valid' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            echo json_encode(['valid' => false, 'message' => 'Unable to validate the coupon right now.']);
        }
        exit;
    }

    if ($_POST['action'] === 'validate_referral') {
        header('Content-Type: application/json');
        $ref = trim($_POST['referral_code'] ?? '');
        if (empty($ref)) {
            echo json_encode(['valid' => false, 'message' => 'Please enter a referral code.']);
            exit;
        }
        $partner = $db->getReferralPartnerByCode($ref);
        $refUser = !$partner ? $db->getUserByReferralCode($ref) : null;
        if ($partner) {
            echo json_encode(['valid' => true, 'code' => $partner['referral_code'], 'message' => '✓ Referral Partner code verified']);
        } elseif ($refUser) {
            if ((int)$refUser['id'] === (int)$userId) {
                echo json_encode(['valid' => false, 'message' => 'You cannot use your own referral code.']);
            } else {
                echo json_encode(['valid' => true, 'code' => $refUser['referral_code'], 'message' => '✓ Referral code verified']);
            }
        } else {
            echo json_encode(['valid' => false, 'message' => 'Referral code not found.']);
        }
        exit;
    }

    if ($_POST['action'] === 'initiate_payment') {
        if (!Csrf::validateRequest()) {
            $errorMsg = 'Security validation failed: invalid session or CSRF token. Please refresh the page and try again.';
        } else {
            // Anti-spam throttling: prevent creating duplicate payment orders within 5 seconds
            $lastInitKey = 'last_payment_init_' . $userId;
            $now = time();
            if (isset($_SESSION[$lastInitKey]) && ($now - $_SESSION[$lastInitKey]) < 5) {
                $errorMsg = 'A payment request is already in progress. Please wait a moment before trying again.';
            } else {
                $_SESSION[$lastInitKey] = $now;
                $mobile       = trim($_POST['mobile'] ?? '');
                $couponCode   = trim($_POST['coupon_code'] ?? '');
                $referralCode = trim($_POST['referral_code'] ?? '');
                $utrReference = trim($_POST['utr_reference'] ?? '');

                $postedMethod = trim($_POST['payment_method'] ?? $activeGateway);
                $chosenMethod = ($allowMethodSwitch && in_array($postedMethod, $enabledMethods, true))
                    ? $postedMethod
                    : $activeGateway;

                $couponError = null;
                $complimentary = false;
                if ($couponCode !== '') {
                    try {
                        $quote = CouponService::quote($db, $userId, $plan, $rawPrice, $couponCode);
                        $complimentary = (float)$quote['final'] === 0.0;
                    } catch (CouponException $e) {
                        $couponError = $e->getMessage();
                    }
                }
                if ($couponError !== null) {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $couponError;
                } elseif ($complimentary) {
                    $res = PaymentController::completeComplimentary($userId, $plan, $couponCode, $mobile, $referralCode);
                    if (!empty($res['success'])) redirect('/?route=business/dashboard');
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'Could not activate the complimentary plan.';
                } elseif ($chosenMethod === 'manual_upi') {
                    $res = ManualUpiController::submitPaymentRequest($userId, $plan, $mobile, $couponCode, $referralCode, $utrReference);
                    if (!empty($res['success']) && !empty($res['order_id'])) {
                        header('Location: index.php?route=business/plan-payment&plan=' . urlencode($plan) . '&manual_submitted=1&order_id=' . urlencode($res['order_id']));
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'Could not submit Manual UPI verification request.';
                    }
                } elseif ($chosenMethod === 'razorpay') {
                    $res = RazorpayController::initiateCheckout($userId, $plan, $mobile, $couponCode, $referralCode);
                    if (!empty($res['success']) && !empty($res['payment_url'])) {
                        header('Location: ' . $res['payment_url']);
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'Razorpay initialization failed. Please verify Razorpay API settings.';
                    }
                } elseif ($chosenMethod === 'cashfree') {
                    $res = CashfreeController::initiateCheckout($userId, $plan, $mobile, $couponCode, $referralCode);
                    if (!empty($res['success']) && !empty($res['payment_url'])) {
                        header('Location: ' . $res['payment_url']);
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'Cashfree initialization failed. Please verify Cashfree credentials.';
                    }
                } elseif ($chosenMethod === 'payu') {
                    $res = PayUController::initiateCheckout($userId, $plan, $mobile, $couponCode, $referralCode);
                    if (!empty($res['success']) && !empty($res['payment_url'])) {
                        header('Location: ' . $res['payment_url']);
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'PayU initialization failed. Please verify PayU Key & Salt.';
                    }
                } elseif ($chosenMethod === 'paypal') {
                    $res = PayPalController::initiateCheckout($userId, $plan, $mobile, $couponCode, $referralCode);
                    if (!empty($res['success']) && !empty($res['payment_url'])) {
                        header('Location: ' . $res['payment_url']);
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'PayPal initialization failed. Please verify PayPal REST credentials.';
                    }
                } else {
                    $res = PaymentController::initiateCheckout($userId, $plan, $mobile, $couponCode, $referralCode);
                    if ($res['success'] && !empty($res['payment_url'])) {
                        header('Location: ' . $res['payment_url']);
                        exit;
                    } else {
                        unset($_SESSION[$lastInitKey]);
                        $errorMsg = $res['error'] ?? 'Payment initialization failed. Please verify gateway settings or contact administrator.';
                    }
                }
                CouponService::releaseUnlinkedAttempt($db);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Plan Checkout | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-600: var(--rx-steel-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-ice-blue);
            --gray-300: var(--rx-ice-blue);
            --gray-400: var(--rx-steel-blue);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --radius-md: 14px;
            --radius-lg: 18px;
            --radius-xl: 24px;
            --radius-pill: 999px;
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.05);
            --shadow-md: 0 10px 30px rgba(15, 23, 42, 0.07);
            --shadow-lg: 0 20px 45px rgba(15, 23, 42, 0.12);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white); color: var(--gray-900); font-size: 14px; line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }
        .main-content {
            position: relative; flex: 1; padding: 1.5rem 2rem 3rem; max-width: 1200px; margin: 0 auto; width: 100%;
        }

        @media (max-width: 768px) {
            .main-content { padding: 1rem; }
        }

        .background-decoration {
            position: absolute; inset: 0; pointer-events: none; z-index: -1; overflow: hidden;
        }
        .background-decoration::before {
            content: ""; position: absolute; width: 500px; height: 500px; right: -150px; top: -150px;
            border-radius: 50%; background: radial-gradient(circle, rgba(52, 168, 83, 0.15), transparent 68%); filter: blur(10px);
        }
        .background-decoration::after {
            content: ""; position: absolute; width: 400px; height: 400px; left: -180px; top: 450px;
            border-radius: 50%; background: radial-gradient(circle, rgba(37, 99, 235, 0.09), transparent 70%);
        }

        /* Top Stepper */
        .stepper-header {
            display: flex; align-items: center; justify-content: center; gap: 1.25rem;
            margin-bottom: 1.75rem; flex-wrap: wrap;
        }

        .step-pill {
            display: inline-flex; align-items: center; gap: 0.6rem; padding: 0.5rem 1rem;
            border-radius: var(--radius-pill); font-size: 0.8rem; font-weight: 700; text-decoration: none; transition: all 0.2s ease;
        }
        .step-pill.completed {
            background: var(--white); border: 1px solid var(--gray-300); color: var(--gray-600); box-shadow: var(--shadow-sm);
        }
        .step-pill.completed:hover { border-color: var(--green-500); color: var(--green-600); }

        .step-pill.active {
            background: var(--green-gradient); color: var(--rx-white); box-shadow: 0 4px 14px rgba(52,168,83,0.3); border: 1px solid transparent;
        }

        .step-number {
            width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 0.72rem; font-weight: 800; background: rgba(255,255,255,0.25); color: inherit;
        }
        .step-pill.completed .step-number { background: var(--green-100); color: var(--green-700); }
        .step-divider { color: var(--gray-400); font-size: 1rem; font-weight: 800; }

        /* Top Header */
        .pay-header {
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-md);
            padding: 1.25rem 1.75rem; margin-bottom: 1.75rem; box-shadow: var(--shadow-sm); border-left: 4px solid var(--green-500);
        }
        .pay-header-left { display: flex; align-items: center; gap: 1rem; }
        .pay-header-icon {
            width: 46px; height: 46px; border-radius: 12px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; color: var(--rx-white); flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(52,168,83,0.25);
        }
        .pay-header-text h1 { font-size: 1.3rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; }
        .pay-header-text p { font-size: 0.82rem; color: var(--gray-500); }

        .page-badge-wrapper { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
        .page-num-pill {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.85rem;
            background: var(--gray-100); border: 1px solid var(--gray-300); border-radius: var(--radius-pill);
            font-size: 0.76rem; font-weight: 800; color: var(--gray-800);
        }
        .secure-pill {
            display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.4rem 0.9rem;
            background: var(--green-50); border: 1px solid var(--green-200); border-radius: var(--radius-pill);
            font-size: 0.76rem; font-weight: 700; color: var(--green-700);
        }
        .secure-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--green-500); }

        /* Checkout 2-Column Grid */
        .checkout-grid {
            display: grid; grid-template-columns: 1.15fr 1fr; gap: 2rem; align-items: start;
        }
        @media (max-width: 900px) {
            .checkout-grid { grid-template-columns: 1fr; }
        }

        .checkout-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-xl);
            padding: 2rem; box-shadow: var(--shadow-md);
        }

        .card-step-label {
            font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--green-600); display: block; margin-bottom: 0.25rem;
        }
        .card-step-title {
            font-size: 1.2rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin-bottom: 0.25rem;
        }
        .card-step-desc { font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem; }

        /* Plan Summary Box */
        .plan-summary-box {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 100%);
            border: 1px solid var(--green-200); border-radius: 14px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
        }
        .plan-tag-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .plan-badge {
            display: inline-block; padding: 0.3rem 0.75rem; background: var(--green-600); color: var(--rx-white);
            border-radius: 6px; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.04em;
        }
        .plan-limit-text { font-size: 0.78rem; font-weight: 700; color: var(--gray-600); }
        .plan-price-display {
            font-size: 2.3rem; font-weight: 900; color: var(--gray-900); letter-spacing: -0.03em; line-height: 1.1; margin: 0.35rem 0;
        }
        .plan-price-period { font-size: 0.88rem; font-weight: 600; color: var(--gray-400); }

        .features-list { list-style: none; display: flex; flex-direction: column; gap: 0.55rem; margin-bottom: 1.5rem; }
        .features-list li {
            display: flex; align-items: center; gap: 0.65rem; font-size: 0.83rem; color: var(--gray-700);
            padding: 0.4rem 0.65rem; background: var(--gray-50); border-radius: 8px;
        }
        .icon-check {
            width: 17px; height: 17px; border-radius: 50%; background: var(--rx-ice-blue); color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue); display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }

        /* Order Breakdown Card */
        .order-breakdown-card {
            background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: 12px;
            padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
        }
        .order-row {
            display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; font-size: 0.88rem;
        }
        .order-row.total {
            border-top: 1px dashed var(--gray-300); margin-top: 0.5rem; padding-top: 0.85rem;
        }

        .btn-pay-now {
            width: 100%; border: none; cursor: pointer; padding: 1.1rem 1.5rem;
            background: var(--green-gradient); color: var(--rx-white); border-radius: 12px;
            font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; justify-content: center;
            gap: 0.6rem; box-shadow: 0 6px 20px rgba(52, 168, 83, 0.35); transition: all 0.2s ease;
        }
        .btn-pay-now:hover {
            transform: translateY(-2px); box-shadow: 0 8px 25px rgba(52, 168, 83, 0.45);
        }

        .upi-app-strip {
            display: flex; align-items: center; justify-content: center; gap: 0.6rem; flex-wrap: wrap;
            margin-top: 1.25rem; font-size: 0.76rem; color: var(--gray-500);
        }
        .upi-badge {
            background: var(--rx-white); border: 1px solid var(--gray-200); padding: 0.2rem 0.55rem; border-radius: 6px; font-weight: 700;
        }

        .btn-back-link {
            display: inline-block; margin-top: 1.25rem; text-align: center; width: 100%;
            color: var(--gray-500); font-size: 0.82rem; font-weight: 600; text-decoration: none;
        }
        .btn-back-link:hover { color: var(--gray-700); text-decoration: underline; }

        /* ==========================================================
           Reviqx AI — PLAN CHECKOUT PREMIUM SAAS V2
           ========================================================== */
        html,body,.layout-container,.main-content{height:auto!important;min-height:0!important}
        body{
            background:radial-gradient(circle at 95% 2%,rgba(52,168,83,.085),transparent 24rem),
                       radial-gradient(circle at 5% 58%,rgba(37,99,235,.035),transparent 26rem),
                       linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%)!important;
            color:var(--rx-deep-blue)!important;font-size:15px!important;line-height:1.62!important;
        }
        .main-content{max-width:1320px!important;margin:0 auto!important;padding:1.3rem 1.5rem 2rem!important}

        .checkout-progress{
                width: 100% !important;
    justify-content: space-evenly;gap:.55rem!important;margin:0 0 .85rem!important;padding:.35rem!important;
            border:1px solid var(--rx-border);border-radius:12px;background:rgba(255,255,255,.82);
            box-shadow:0 5px 16px rgba(18,38,25,.025);width:max-content;max-width:100% !important;
        }
        .checkout-progress .step-pill{min-height:34px!important;padding:.4rem .62rem!important;border-radius:9px!important;font-size:.66rem!important}
        .checkout-progress .step-number{width:20px!important;height:20px!important;font-size:.63rem!important}
        .checkout-progress .step-divider{font-size:.72rem!important;color:var(--rx-text-secondary)!important}

        .checkout-hero{
            position:relative!important;overflow:hidden!important;margin-bottom:1rem!important;padding:1.05rem 1.15rem!important;
            border:1px solid var(--rx-ice-blue)!important;border-left:0!important;border-radius:17px!important;
            background:radial-gradient(circle at 100% 0%,rgba(52,168,83,.10),transparent 30%),linear-gradient(135deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%)!important;
            box-shadow:0 9px 25px rgba(18,38,25,.05)!important;
        }
        .checkout-hero::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--green-gradient)}
        .checkout-hero .pay-header-icon{width:44px!important;height:44px!important;border-radius:13px!important}
        .checkout-hero .pay-header-text h1{font-size:1.22rem!important;font-weight:700!important;letter-spacing:-.025em!important}
        .checkout-hero .pay-header-text p{margin-top:.08rem!important;font-size:.75rem!important;line-height:1.45!important}
        .page-num-pill,.secure-pill{min-height:29px!important;padding:.35rem .62rem!important;font-size:.62rem!important}

        .checkout-grid{display:block!important}.checkout-combined{max-width:900px;margin-inline:auto}.payment-card{position:static!important;border-top:1px solid var(--rx-ice-blue);padding:1.1rem 0 0!important;margin-top:1.1rem}
        .checkout-card{
            padding:1.05rem!important;border:1px solid var(--rx-border)!important;border-radius:16px!important;
            background:linear-gradient(180deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%)!important;box-shadow:0 8px 24px rgba(18,38,25,.04)!important;
        }
        .payment-card{
            position:sticky!important;top:1rem!important;
            background:radial-gradient(circle at 100% 0%,rgba(52,168,83,.055),transparent 32%),var(--rx-white)!important;
        }
        .card-step-label{margin-bottom:.12rem!important;font-size:.58rem!important;letter-spacing:.055em!important}
        .card-step-title{margin-bottom:.12rem!important;color:var(--rx-navy)!important;font-size:.98rem!important;font-weight:700!important}
        .card-step-desc{margin-bottom:.75rem!important;color:var(--rx-text-secondary)!important;font-size:.71rem!important;line-height:1.48!important}

        .plan-summary-premium{
            margin-bottom:.8rem!important;padding:.8rem .85rem!important;border:1px solid var(--rx-ice-blue)!important;border-radius:12px!important;
            background:radial-gradient(circle at 100% 0%,rgba(52,168,83,.08),transparent 30%),linear-gradient(135deg,var(--rx-cloud-white),var(--rx-white))!important;
        }
        .plan-tag-row{margin-bottom:.25rem!important;gap:.5rem!important}
        .plan-badge{padding:.26rem .5rem!important;border-radius:8px!important;font-size:.58rem!important;font-weight:700!important}
        .plan-limit-text{color:var(--rx-text-secondary)!important;font-size:.63rem!important;text-align:right}
        .plan-price-display{margin:.22rem 0 0!important;color:var(--rx-navy)!important;font-size:1.8rem!important;font-weight:750!important;letter-spacing:-.04em!important}
        .plan-price-period{font-size:.7rem!important}

        .features-heading-row{display:flex;align-items:flex-end;justify-content:space-between;gap:.65rem;margin:.8rem 0 .5rem}
        .features-heading-kicker{display:block;margin-bottom:.02rem;color:var(--rx-text-secondary);font-size:.52rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
        .features-heading-row h3{margin:0;color:var(--rx-deep-blue);font-size:.79rem;font-weight:700}
        .features-count{
            display:inline-flex;align-items:center;min-height:23px;padding:.24rem .45rem;border-radius:999px;
            background:var(--rx-cloud-white);border:1px solid var(--rx-border);color:var(--rx-text-secondary);font-size:.55rem;font-weight:700
        }
        .features-list{
            display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:.38rem!important;margin-bottom:.8rem!important
        }
        .features-list li{
            min-width:0;gap:.45rem!important;padding:.48rem .52rem!important;border:1px solid var(--rx-border);border-radius:9px!important;
            background:var(--rx-cloud-white)!important;color:var(--rx-deep-blue)!important;font-size:.68rem!important;line-height:1.4!important
        }
        .features-list li:hover{border-color:var(--rx-ice-blue);background:var(--rx-cloud-white)!important}
        .features-list .icon-check{width:18px!important;height:18px!important;flex-basis:18px!important}

        .instant-activation-panel{
            display:grid;grid-template-columns:32px minmax(0,1fr);gap:.55rem;align-items:center;padding:.6rem .65rem;
            border:1px solid var(--rx-ice-blue);border-radius:10px;background:linear-gradient(135deg,var(--rx-cloud-white),var(--rx-white))
        }
        .instant-activation-icon{
            display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:9px;background:var(--rx-cloud-white);color:var(--rx-deep-blue)
        }
        .instant-activation-icon svg{width:16px;height:16px}
        .instant-activation-panel strong{display:block;color:var(--rx-deep-blue);font-size:.66rem;font-weight:700}
        .instant-activation-panel p{margin:.03rem 0 0;color:var(--rx-text-secondary);font-size:.59rem;line-height:1.4}

        .payment-mini-summary{
            display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin:-.15rem 0 .7rem;padding:.42rem .55rem;
            border-radius:8px;background:var(--rx-cloud-white);color:var(--rx-text-secondary);font-size:.6rem
        }
        .payment-mini-summary strong{color:var(--rx-deep-blue);font-size:.63rem;font-weight:700;text-align:right}

        .order-summary-premium{
            margin-bottom:.75rem!important;padding:.7rem .75rem!important;border:1px solid var(--rx-border)!important;border-radius:11px!important;background:var(--rx-cloud-white)!important
        }
        .order-row{padding:.42rem 0!important;font-size:.73rem!important}
        .order-row.total{margin-top:.3rem!important;padding-top:.65rem!important}
        .order-row.total strong{font-size:1.15rem!important}

        .payment-trust-panel{display:grid;grid-template-columns:1fr 1fr;gap:.45rem;margin-bottom:.75rem}
        .payment-trust-item{
            display:grid;grid-template-columns:24px minmax(0,1fr);align-items:start;gap:.42rem;padding:.5rem .52rem;
            border:1px solid var(--rx-border);border-radius:9px;background:var(--rx-cloud-white)
        }
        .payment-trust-icon{
            display:flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:7px;background:var(--rx-cloud-white);color:var(--rx-deep-blue);font-size:.58rem;font-weight:800
        }
        .payment-trust-item strong{display:block;color:var(--rx-deep-blue);font-size:.61rem;font-weight:700}
        .payment-trust-item small{display:block;margin-top:.03rem;color:var(--rx-text-secondary);font-size:.52rem;line-height:1.35}

        .btn-pay-now{
            min-height:48px!important;padding:.75rem 1rem!important;border-radius:11px!important;font-size:.82rem!important;font-weight:700!important;
            box-shadow:0 8px 20px rgba(52,168,83,.22)!important
        }
        .btn-pay-now:hover{box-shadow:0 12px 26px rgba(52,168,83,.28)!important}
        .pay-helper-note{display:flex;align-items:center;justify-content:center;gap:.35rem;margin-top:.48rem;color:var(--rx-text-secondary);font-size:.55rem;text-align:center}
        .pay-helper-dot{width:5px;height:5px;border-radius:50%;background:var(--rx-deep-blue);box-shadow:0 0 0 3px rgba(52,168,83,.08)}
        .upi-app-strip{margin-top:.65rem!important;gap:.35rem!important;font-size:.58rem!important}
        .upi-badge{padding:.18rem .4rem!important;border-radius:7px!important;font-size:.55rem!important}
        .btn-back-link{margin-top:.65rem!important;font-size:.64rem!important}

        @media(max-width:900px){
            .checkout-grid{grid-template-columns:1fr!important}
            .payment-card{position:static!important}
        }
        @media(max-width:700px){
            .main-content{padding:.8rem .7rem 1.3rem!important}
            .checkout-progress{width:100%;overflow-x:auto;flex-wrap:nowrap!important}
            .checkout-hero{align-items:flex-start!important;padding:.9rem!important}
            .page-badge-wrapper{width:100%}
            .features-list{grid-template-columns:1fr!important}
            .payment-trust-panel{grid-template-columns:1fr!important}
        }
        @media(max-width:480px){
            .checkout-card{padding:.85rem!important}
            .plan-tag-row{align-items:flex-start!important;flex-direction:column}
            .plan-limit-text{text-align:left}
        }

    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php if (!$isPrePaymentCheckout) include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <div class="background-decoration"></div>

        <nav class="stepper-header checkout-progress" aria-label="Checkout back navigation">
            <?php if ($isNewStoreCheckout): ?>
            <a href="index.php?route=business/review-setup&amp;plan=<?= rawurlencode($plan) ?>" class="step-pill completed"><span class="step-number">&larr;</span><span>Back to review settings</span></a>
            <?php else: ?>
            <a href="<?= $isPrePaymentCheckout ? '/pricing/' : 'index.php?route=business/billing' ?>" class="step-pill completed"><span class="step-number">&larr;</span><span>Back to plans</span></a>
            <?php endif; ?>
        </nav>

        <!-- Top Bar Header -->
        <header class="pay-header checkout-hero">
            <div class="pay-header-left">
                <div class="pay-header-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                </div>
                <div class="pay-header-text">
                    <h1>Instant UPI Plan Checkout</h1>
                    <p>Upgrade your Google Business Profile account with automated instant activation.</p>
                </div>
            </div>
            <div class="page-badge-wrapper">
                <div class="secure-pill">
                    <span class="secure-dot"></span>
                    <span>256-Bit Encrypted Gateway</span>
                </div>
            </div>
        </header>

        <?php if (!empty($errorMsg)): ?>
            <div style="background: #FEF2F2; border: 1px solid #F87171; color: #991B1B; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem; font-size: 0.88rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?php echo htmlspecialchars($errorMsg); ?></span>
            </div>
        <?php endif; ?>

        <!-- Plan and payment are kept together for a shorter checkout. -->
        <section class="checkout-card checkout-combined">
            <div class="plan-review-card">
                <h2 class="card-step-title">Selected Plan</h2>
                <p class="card-step-desc">Review your selected subscription.</p>

                <div class="plan-summary-box plan-summary-premium">
                    <div class="plan-tag-row">
                        <span class="plan-badge"><?php echo htmlspecialchars($details['name']); ?></span>
                        <span class="plan-limit-text"><?php echo htmlspecialchars($details['limit']); ?></span>
                    </div>
                    <div class="plan-price-display">
                        <?php echo $details['price']; ?>
                        <span class="plan-price-period">/ <?php echo htmlspecialchars($details['period']); ?></span>
                    </div>
                </div>

            </div>
            <div class="payment-card">
                <?php if ($submittedManualReq): ?>
                    <span class="card-step-label">Verification Request Sent</span>
                    <h2 class="card-step-title">Awaiting Manual Admin Verification</h2>
                    <p class="card-step-desc">Thank you! Your Manual UPI payment confirmation has been sent to the Admin Panel for verification.</p>

                    <div style="background:#FFFBEB; border:1px solid #FDE68A; border-left:4px solid #D97706; border-radius:12px; padding:1rem 1.15rem; margin-bottom:1.1rem; font-size:0.84rem; color:#92400E; line-height:1.5;">
                        <strong><i class="fa-solid fa-clock"></i> Pending Admin Approval:</strong> Manual UPI payments are verified manually by our team. Your <strong><?php echo htmlspecialchars($details['name']); ?></strong> plan will be activated as soon as the admin approves your payment.
                    </div>

                    <div class="order-breakdown-card order-summary-premium" style="margin-bottom:1.25rem;">
                        <div class="order-row">
                            <span style="color:var(--gray-500);">Request Order ID</span>
                            <code style="font-weight:700; color:var(--gray-900);"><?php echo htmlspecialchars($submittedManualReq['order_id']); ?></code>
                        </div>
                        <div class="order-row">
                            <span style="color:var(--gray-500);">Plan</span>
                            <strong style="color:var(--gray-900);"><?php echo htmlspecialchars($details['name']); ?></strong>
                        </div>
                        <div class="order-row">
                            <span style="color:var(--gray-500);">Amount Paid</span>
                            <strong style="color:var(--green-600);">₹<?php echo number_format((float)$submittedManualReq['amount'], 2); ?></strong>
                        </div>
                        <?php if (!empty($submittedManualReq['utr_reference'])): ?>
                        <div class="order-row">
                            <span style="color:var(--gray-500);">UTR / Reference</span>
                            <code><?php echo htmlspecialchars($submittedManualReq['utr_reference']); ?></code>
                        </div>
                        <?php endif; ?>
                        <div class="order-row total">
                            <span style="color:var(--gray-700); font-weight:700;">Verification Status</span>
                            <strong style="color:#B45309; font-weight:800;">● <?php echo htmlspecialchars(ucfirst($submittedManualReq['status'])); ?></strong>
                        </div>
                    </div>

                    <a href="index.php?route=business/billing" class="btn-pay-now" style="text-decoration:none;">
                        &larr; Return to Billing &amp; Plans
                    </a>
                <?php else: ?>
                <h2 class="card-step-title">Complete Payment</h2>
                <p class="card-step-desc" id="checkout_method_subtitle">
                    <?php if ($selectedMethod === 'manual_upi'): ?>
                        Click <strong>Pay</strong> below to view the UPI QR code &amp; payment details in a popup.
                    <?php elseif ($selectedMethod === 'razorpay'): ?>
                        Proceed to complete payment securely via Razorpay (UPI, Cards, NetBanking).
                    <?php elseif ($selectedMethod === 'cashfree'): ?>
                        Proceed to complete payment securely via Cashfree Payments.
                    <?php elseif ($selectedMethod === 'payu'): ?>
                        Proceed to complete payment securely via PayU Hosted Checkout.
                    <?php elseif ($selectedMethod === 'paypal'): ?>
                        Proceed to complete payment securely via PayPal Checkout.
                    <?php else: ?>
                        Proceed to our secure automated UPI payment gateway.
                    <?php endif; ?>
                </p>
                <div class="payment-mini-summary">
                    <span>Selected Plan</span>
                    <strong><?php echo htmlspecialchars($details['name']); ?></strong>
                </div>

                <!-- Coupon Code Box -->
                <div class="checkout-codes-card" style="margin-bottom: 0.85rem; padding: 0.85rem 0.95rem; background: var(--rx-white); border: 1px solid var(--rx-border); border-radius: 11px;">
                    <!-- Coupon Code Input -->
                    <div>
                        <label for="coupon_input" style="display: flex; align-items: center; justify-content: space-between; font-size: 0.72rem; font-weight: 700; color: var(--rx-deep-blue); margin-bottom: 0.35rem;">
                            <span><i class="fa-solid fa-tag" style="color: var(--green-600); margin-right: 4px;"></i> Coupon Code</span>
                            <span id="coupon_badge" style="display:none; font-size: 0.65rem; color: var(--rx-deep-blue); font-weight: 700; background: var(--rx-ice-blue); padding: 0.12rem 0.45rem; border-radius: 999px;">Applied</span>
                        </label>
                        <div style="display: flex; gap: 0.4rem;">
                            <input type="text" id="coupon_input" placeholder="Enter coupon code" autocomplete="off" style="flex: 1; padding: 0.5rem 0.65rem; border: 1px solid var(--rx-border); border-radius: 8px; font-size: 0.78rem; text-transform: uppercase; font-weight: 600; outline: none; font-family: inherit;">
                            <button type="button" id="btn_apply_coupon" style="padding: 0.5rem 0.95rem; font-size: 0.75rem; font-weight: 700; border-radius: 8px; background: var(--rx-cloud-white); cursor: pointer; border: 1px solid var(--rx-border); color: var(--rx-deep-blue); font-family: inherit;">Apply</button>
                        </div>
                        <div id="coupon_msg" style="font-size: 0.68rem; margin-top: 0.3rem; display: none;"></div>
                    </div>

                </div>

                <div class="order-breakdown-card order-summary-premium">
                    <div class="order-row">
                        <span style="color: var(--gray-500);">Plan Name</span>
                        <strong style="color: var(--gray-900);"><?php echo htmlspecialchars($details['name']); ?></strong>
                    </div>
                    <div class="order-row">
                        <span style="color: var(--gray-500);">Billing Cycle</span>
                        <span style="color: var(--gray-700); font-weight: 600;">1 <?php echo ucfirst($details['period']); ?></span>
                    </div>
                    <div class="order-row" id="row_original_price">
                        <span style="color: var(--gray-500);">Original Price</span>
                        <span style="color: var(--gray-700); font-weight: 600;"><?php echo $details['price']; ?></span>
                    </div>
                    <div class="order-row" id="row_discount" style="display: none; padding-top: 0.25rem; padding-bottom: 0.25rem;">
                        <span style="color: var(--rx-deep-blue); font-weight: 600; display: flex; align-items: center; gap: 4px;">
                            <span>Discount (<span id="coupon_name_display"></span>)</span>
                            <button type="button" id="btn_remove_coupon" style="background: none; border: none; color: var(--rx-text-secondary); cursor: pointer; font-size: 0.75rem; line-height: 1; padding: 0;" title="Remove coupon">&times;</button>
                        </span>
                        <strong style="color: var(--rx-deep-blue);" id="discount_amount_display">-₹0.00</strong>
                    </div>
                    <div class="order-row total">
                        <span style="color: var(--gray-700); font-weight: 700; font-size: 0.95rem;">Total Payable Amount</span>
                        <strong style="color: var(--green-600); font-size: 1.45rem; font-weight: 800;" id="total_payable_display"><?php echo $details['price']; ?></strong>
                    </div>
                </div>

                <?php if (count($enabledMethods) > 1): ?>
                <div style="margin-bottom: 0.95rem; background:var(--rx-white); border:1px solid var(--rx-border); border-radius:11px; padding:0.85rem 0.95rem;">
                    <div style="font-size:0.72rem; font-weight:700; color:var(--rx-deep-blue); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.55rem;">Select Payment Method</div>
                    <div style="display:flex; flex-direction:column; gap:0.45rem;">
                        <?php
                        $methodMeta = [
                            'webpresspay' => ['label' => 'WebPress Pay (Instant UPI)', 'desc' => 'Automated UPI gateway redirect'],
                            'razorpay'    => ['label' => 'Razorpay', 'desc' => 'UPI, Cards, Wallets & NetBanking'],
                            'cashfree'    => ['label' => 'Cashfree Payments', 'desc' => 'Instant UPI, Cards & NetBanking'],
                            'payu'        => ['label' => 'PayU', 'desc' => 'Hosted checkout via UPI, Cards & NetBanking'],
                            'paypal'      => ['label' => 'PayPal', 'desc' => 'PayPal balance & international cards'],
                            'manual_upi'  => ['label' => 'Manual UPI Payment', 'desc' => 'Scan/Pay via UPI and click I Paid (Admin verified)'],
                        ];
                        foreach ($enabledMethods as $mKey):
                            $mInfo = $methodMeta[$mKey] ?? ['label' => ucfirst($mKey), 'desc' => ''];
                        ?>
                        <label style="display:flex; align-items:flex-start; gap:0.55rem; padding:0.55rem 0.7rem; border-radius:8px; border:1px solid <?php echo ($selectedMethod === $mKey) ? 'var(--green-500)' : '#E5E7EB'; ?>; background:<?php echo ($selectedMethod === $mKey) ? 'var(--green-50)' : '#F9FAFB'; ?>; cursor:pointer;">
                            <input type="radio" name="ui_payment_method" value="<?php echo htmlspecialchars($mKey); ?>" <?php echo ($selectedMethod === $mKey) ? 'checked' : ''; ?> onchange="selectCheckoutPaymentMethod(this.value)" style="margin-top:2px; accent-color:var(--green-600);">
                            <div>
                                <div style="font-size:0.8rem; font-weight:700; color:var(--rx-navy);"><?php echo htmlspecialchars($mInfo['label']); ?></div>
                                <div style="font-size:0.7rem; color:var(--rx-text-secondary);"><?php echo htmlspecialchars($mInfo['desc']); ?></div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="payment-trust-panel" id="auto_trust_panel" style="<?php echo ($selectedMethod === 'manual_upi') ? 'display:none;' : ''; ?>">
                    <div class="payment-trust-item">
                        <span class="payment-trust-icon">✓</span>
                        <div><strong>Automatic Verification</strong><small>No manual activation after successful payment.</small></div>
                    </div>
                    <div class="payment-trust-item">
                        <span class="payment-trust-icon">✓</span>
                        <div><strong>Any UPI App</strong><small>Google Pay, PhonePe, Paytm, BHIM, Cred &amp; more.</small></div>
                    </div>
                </div>

                <form method="POST" id="checkout_pay_form">
                    <?php echo Csrf::renderToken(); ?>
                    <input type="hidden" name="action" value="initiate_payment">
                    <input type="hidden" name="quoted_price" value="<?= $rawPrice ?>">
                    <input type="hidden" name="payment_method" id="hidden_payment_method" value="<?php echo htmlspecialchars($selectedMethod); ?>">
                    <input type="hidden" name="coupon_code" id="hidden_coupon_code" value="">
                    <input type="hidden" name="referral_code" id="hidden_referral_code" value="<?php echo htmlspecialchars($prefillRefCode); ?>">

                    <button type="submit" class="btn-pay-now" id="btn_pay_submit">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        <span id="btn_pay_text">
                            <?php
                            $btnMethodLabels = [
                                'manual_upi' => 'Pay ' . $details['price'] . ' with Manual UPI →',
                                'razorpay'   => 'Pay ' . $details['price'] . ' with Razorpay →',
                                'cashfree'   => 'Pay ' . $details['price'] . ' with Cashfree →',
                                'payu'       => 'Pay ' . $details['price'] . ' with PayU →',
                                'paypal'     => 'Pay ' . $details['price'] . ' with PayPal →',
                            ];
                            echo htmlspecialchars($btnMethodLabels[$selectedMethod] ?? ('Pay ' . $details['price'] . ' with UPI →'));
                            ?>
                        </span>
                    </button>
                </form>

                <div class="pay-helper-note" id="checkout_helper_note">
                    <span class="pay-helper-dot"></span>
                    <?php if ($selectedMethod === 'manual_upi'): ?>
                        Manual UPI verification · QR code &amp; details open when you click Pay
                    <?php else: ?>
                        Secure UPI checkout · Instant status update after payment
                    <?php endif; ?>
                </div>

                <div class="upi-app-strip">
                    <span>Supported UPI Apps:</span>
                    <span class="upi-badge">Google Pay</span>
                    <span class="upi-badge">PhonePe</span>
                    <span class="upi-badge">Paytm</span>
                    <span class="upi-badge">BHIM</span>
                    <span class="upi-badge">Cred</span>
                </div>

                <a href="index.php?route=business/billing" class="btn-back-link">&larr; Return to plans</a>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<?php
$upiDeepLink = 'upi://pay?pa=' . rawurlencode($manualUpiId)
    . '&pn=' . rawurlencode($manualUpiName)
    . '&am=' . number_format($rawPrice, 2, '.', '')
    . '&cu=INR&tn=' . rawurlencode('Reviqx AI ' . $details['name']);
$qrSrc = !empty($manualUpiQrPath)
    ? rtrim($config['app_url'], '/') . '/' . ltrim($manualUpiQrPath, '/')
    : 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($upiDeepLink);
?>
<!-- Manual UPI Popup Modal -->
<div id="manualUpiModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:1rem;" role="dialog" aria-modal="true" aria-labelledby="manualUpiModalTitle">
    <div style="background:var(--rx-white); border-radius:18px; max-width:460px; width:100%; padding:1.5rem; box-shadow:0 25px 60px rgba(0,0,0,0.28); position:relative; max-height:92vh; overflow-y:auto;">
        <button type="button" id="btnManualUpiCloseX" aria-label="Close" style="position:absolute; top:14px; right:14px; width:32px; height:32px; border-radius:999px; border:1px solid var(--rx-ice-blue); background:var(--rx-cloud-white); color:var(--rx-deep-blue); font-size:1.1rem; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center;">&times;</button>

        <!-- Step 1: QR Code, Details, 1-Minute Timer & Delayed I Paid Button -->
        <div id="manualUpiModalStepPay">
            <div style="display:flex; align-items:center; gap:0.65rem; margin-bottom:0.85rem; padding-right:2rem;">
                <div style="width:40px; height:40px; border-radius:11px; background:var(--rx-ice-blue); color:var(--rx-deep-blue); display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <div>
                    <h3 id="manualUpiModalTitle" style="margin:0; font-size:1.05rem; font-weight:800; color:var(--rx-navy);">Scan &amp; Pay via UPI</h3>
                    <div style="font-size:0.78rem; color:var(--rx-deep-blue);">Payable Amount: <strong id="manualUpiModalAmount" style="color:var(--rx-deep-blue); font-size:0.9rem;"><?php echo htmlspecialchars($details['price']); ?></strong></div>
                </div>
            </div>

            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:12px; padding:0.9rem; margin-bottom:0.9rem;">
                <p style="font-size:0.76rem; color:var(--rx-deep-blue); line-height:1.45; margin:0 0 0.75rem;">
                    <?php echo htmlspecialchars($manualUpiInstructions); ?>
                </p>

                <div style="text-align:center; background:var(--rx-white); border:1px solid var(--rx-ice-blue); border-radius:10px; padding:0.85rem; margin-bottom:0.75rem;">
                    <img id="manual_upi_qr_img" src="<?php echo htmlspecialchars($qrSrc); ?>" data-is-static="<?php echo !empty($manualUpiQrPath) ? '1' : '0'; ?>" alt="Manual UPI QR Code" style="width:185px; height:185px; object-fit:contain; margin:0 auto 0.55rem; display:block; border-radius:8px;">
                    <div style="font-size:0.75rem; color:var(--rx-deep-blue); margin-bottom:0.4rem;">
                        UPI ID: <strong id="manual_upi_id_text" style="color:var(--rx-navy); font-family:monospace;"><?php echo htmlspecialchars($manualUpiId); ?></strong>
                        <button type="button" id="btnCopyManualUpiId" style="margin-left:6px; font-size:0.68rem; padding:2px 8px; border-radius:5px; border:1px solid var(--rx-ice-blue); background:var(--rx-cloud-white); cursor:pointer; font-weight:700;">Copy</button>
                    </div>
                    <div style="font-size:0.72rem; color:var(--rx-text-secondary); margin-bottom:0.45rem;">
                        Payee Name: <strong style="color:var(--rx-navy);"><?php echo htmlspecialchars($manualUpiName); ?></strong>
                    </div>
                    <a id="manual_upi_app_link" href="<?php echo htmlspecialchars($upiDeepLink); ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.76rem; font-weight:700; color:var(--rx-deep-blue); text-decoration:none; padding:0.35rem 0.75rem; background:var(--rx-ice-blue); border-radius:8px;">
                        <i class="fa-solid fa-mobile-screen-button"></i> Open UPI App to Pay
                    </a>
                </div>

                <label for="modal_utr_reference" style="display:block; font-size:0.72rem; font-weight:700; color:var(--rx-deep-blue); margin-bottom:0.25rem;">UTR / Reference Number (Optional)</label>
                <input type="text" id="modal_utr_reference" placeholder="e.g. 423891234567" style="width:100%; padding:0.55rem 0.7rem; border:1px solid var(--rx-ice-blue); border-radius:8px; font-size:0.82rem; font-family:monospace; background:var(--rx-white); box-sizing:border-box;">
            </div>

            <!-- 1-Minute Countdown Box -->
            <div id="manualUpiTimerBox" style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:12px; padding:0.85rem 1rem; margin-bottom:0.85rem;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.45rem;">
                    <span style="font-size:0.78rem; font-weight:700; color:#92400E;">
                        <i class="fa-regular fa-clock"></i> Please complete your payment
                    </span>
                    <span id="manualUpiCountdownText" style="font-family:monospace; font-size:0.95rem; font-weight:800; color:#B45309; background:#FEF3C7; padding:0.15rem 0.55rem; border-radius:999px;">01:00</span>
                </div>
                <div style="width:100%; height:6px; background:#FEF3C7; border-radius:999px; overflow:hidden; margin-bottom:0.45rem;">
                    <div id="manualUpiProgressBar" style="width:100%; height:100%; background:#D97706; transition:width 0.9s linear;"></div>
                </div>
                <div style="font-size:0.72rem; color:#92400E; line-height:1.4;">
                    The <strong>I Paid</strong> confirmation button will unlock automatically once the 1-minute timer ends.
                </div>
            </div>

            <div id="manualUpiModalError" style="display:none; background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.7rem 0.85rem; border-radius:10px; font-size:0.78rem; margin-bottom:0.85rem;"></div>

            <button type="button" id="btn_modal_i_paid" class="btn-pay-now" style="display:none; width:100%; justify-content:center;">
                <i class="fa-solid fa-circle-check"></i>
                <span>I Paid &rarr; Confirm Payment</span>
            </button>
        </div>

        <!-- Step 2: Verification Process Information & Close Button -->
        <div id="manualUpiModalStepDone" style="display:none; text-align:center;">
            <div style="width:56px; height:56px; border-radius:999px; background:var(--rx-ice-blue); color:var(--rx-deep-blue); display:flex; align-items:center; justify-content:center; margin:0 auto 0.85rem; font-size:1.5rem;">
                <i class="fa-solid fa-check"></i>
            </div>
            <h3 style="margin:0 0 0.35rem; font-size:1.15rem; font-weight:800; color:var(--rx-navy);">Verification Request Submitted</h3>
            <p style="font-size:0.82rem; color:var(--rx-deep-blue); margin:0 0 1rem; line-height:1.5;">
                Thank you! We have received your Manual UPI payment confirmation and sent it to our Admin team for verification.
            </p>

            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:12px; padding:0.9rem 1rem; text-align:left; margin-bottom:1rem; font-size:0.8rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                    <span style="color:var(--rx-text-secondary);">Order ID</span>
                    <strong id="doneOrderId" style="color:var(--rx-navy); font-family:monospace;">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                    <span style="color:var(--rx-text-secondary);">Plan</span>
                    <strong id="donePlanName" style="color:var(--rx-navy);">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                    <span style="color:var(--rx-text-secondary);">Paid Amount</span>
                    <strong id="doneAmount" style="color:var(--rx-deep-blue);">-</strong>
                </div>
                <div id="doneUtrRow" style="display:none; justify-content:space-between; margin-bottom:0.45rem;">
                    <span style="color:var(--rx-text-secondary);">UTR / Reference</span>
                    <strong id="doneUtr" style="color:var(--rx-navy); font-family:monospace;">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding-top:0.45rem; border-top:1px dashed var(--rx-ice-blue);">
                    <span style="color:var(--rx-text-secondary);">Status</span>
                    <strong style="color:#B45309;">Pending Admin Approval</strong>
                </div>
            </div>

            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:12px; padding:0.9rem 1rem; text-align:left; margin-bottom:1.1rem; font-size:0.76rem; color:var(--rx-deep-blue); line-height:1.55;">
                <div style="font-weight:800; color:var(--rx-deep-blue); margin-bottom:0.35rem;">What happens next?</div>
                <ul style="margin:0; padding-left:1.1rem;">
                    <li>Our team manually verifies the UPI transaction against our bank statement.</li>
                    <li>Once verified, your subscription plan will be activated automatically.</li>
                    <li>You will receive a confirmation update and can check your status anytime on your Billing page.</li>
                </ul>
            </div>

            <button type="button" id="btn_modal_done_close" class="btn-pay-now" style="width:100%; justify-content:center;">
                Close
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const couponInput = document.getElementById('coupon_input');
    const btnApplyCoupon = document.getElementById('btn_apply_coupon');
    const couponBadge = document.getElementById('coupon_badge');
    const couponMsg = document.getElementById('coupon_msg');
    const hiddenCoupon = document.getElementById('hidden_coupon_code');

    const rowDiscount = document.getElementById('row_discount');
    const couponNameDisplay = document.getElementById('coupon_name_display');
    const discountAmountDisplay = document.getElementById('discount_amount_display');
    const totalPayableDisplay = document.getElementById('total_payable_display');
    const btnPayText = document.getElementById('btn_pay_text');
    const btnRemoveCoupon = document.getElementById('btn_remove_coupon');

    const defaultPriceText = "<?php echo addslashes($details['price']); ?>";
    const defaultRawPrice = <?php echo (float)$details['raw_price']; ?>;
    let currentPayableText = defaultPriceText;
    let currentPayableNum = defaultRawPrice;

    function updateDynamicCheckoutUI() {
        const hiddenMethod = document.getElementById('hidden_payment_method');
        const method = hiddenMethod ? hiddenMethod.value : 'webpresspay';
        const trustPanel = document.getElementById('auto_trust_panel');
        const subtitle = document.getElementById('checkout_method_subtitle');
        const helperNote = document.getElementById('checkout_helper_note');
        const qrImg = document.getElementById('manual_upi_qr_img');
        const appLink = document.getElementById('manual_upi_app_link');

        if (trustPanel) trustPanel.style.display = (method === 'manual_upi') ? 'none' : 'grid';

        if (btnPayText) {
            const payButtonMap = {
                manual_upi: 'Pay ' + currentPayableText + ' with Manual UPI →',
                razorpay:   'Pay ' + currentPayableText + ' with Razorpay →',
                cashfree:   'Pay ' + currentPayableText + ' with Cashfree →',
                payu:       'Pay ' + currentPayableText + ' with PayU →',
                paypal:     'Pay ' + currentPayableText + ' with PayPal →'
            };
            btnPayText.textContent = payButtonMap[method] || ('Pay ' + currentPayableText + ' with UPI →');
        }

        if (subtitle) {
            const subMap = {
                manual_upi: 'Click <strong>Pay</strong> below to view the UPI QR code &amp; payment details in a popup.',
                razorpay:   'Proceed to complete payment securely via Razorpay (UPI, Cards, NetBanking).',
                cashfree:   'Proceed to complete payment securely via Cashfree Payments.',
                payu:       'Proceed to complete payment securely via PayU Hosted Checkout.',
                paypal:     'Proceed to complete payment securely via PayPal Checkout.'
            };
            subtitle.innerHTML = subMap[method] || 'Proceed to our secure automated UPI payment gateway.';
        }

        if (helperNote) {
            helperNote.innerHTML = (method === 'manual_upi')
                ? '<span class="pay-helper-dot"></span> Manual UPI verification · QR code &amp; details open when you click Pay'
                : '<span class="pay-helper-dot"></span> Secure UPI checkout · Instant status update after payment';
        }

        const upiLink = 'upi://pay?pa=<?php echo rawurlencode($manualUpiId); ?>&pn=<?php echo rawurlencode($manualUpiName); ?>&am=' + Number(currentPayableNum).toFixed(2) + '&cu=INR&tn=<?php echo rawurlencode("Reviqx AI " . $details["name"]); ?>';
        if (appLink) appLink.href = upiLink;
        if (qrImg && qrImg.getAttribute('data-is-static') !== '1') {
            qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(upiLink);
        }
    }

    window.selectCheckoutPaymentMethod = function(method) {
        const hiddenMethod = document.getElementById('hidden_payment_method');
        if (hiddenMethod) hiddenMethod.value = method;
        document.querySelectorAll('input[name="ui_payment_method"]').forEach(function(r) {
            const lbl = r.closest('label');
            if (lbl) {
                lbl.style.borderColor = (r.value === method) ? 'var(--green-500)' : '#E5E7EB';
                lbl.style.background = (r.value === method) ? 'var(--green-50)' : '#F9FAFB';
            }
        });
        updateDynamicCheckoutUI();
    };

    const hiddenReferral = document.getElementById('hidden_referral_code');

    // Apply Coupon
    btnApplyCoupon.addEventListener('click', function() {
        const code = couponInput.value.trim();
        if (!code) {
            couponMsg.style.display = 'block';
            couponMsg.style.color = '#DC2626';
            couponMsg.textContent = 'Please enter a coupon code.';
            return;
        }

        btnApplyCoupon.disabled = true;
        btnApplyCoupon.textContent = 'Checking...';

        const formData = new FormData();
        formData.append('action', 'validate_coupon');
        formData.append('coupon_code', code);
        const csrf = document.querySelector('#checkout_pay_form input[name="csrf_token"]');
        if (csrf) formData.append('csrf_token', csrf.value);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnApplyCoupon.disabled = false;
            btnApplyCoupon.textContent = 'Apply';

            if (data.valid) {
                hiddenCoupon.value = data.coupon;
                couponBadge.style.display = 'inline-block';
                couponMsg.style.display = 'block';
                couponMsg.style.color = '#15803D';
                couponMsg.textContent = data.message;

                couponNameDisplay.textContent = data.coupon.toUpperCase();
                discountAmountDisplay.textContent = data.formatted_discount;
                rowDiscount.style.display = 'flex';
                totalPayableDisplay.textContent = data.formatted_final;
                currentPayableText = data.formatted_final;
                currentPayableNum = Number(data.final);
                updateDynamicCheckoutUI();
            } else {
                hiddenCoupon.value = '';
                couponBadge.style.display = 'none';
                couponMsg.style.display = 'block';
                couponMsg.style.color = '#DC2626';
                couponMsg.textContent = data.message || 'Invalid coupon code.';

                rowDiscount.style.display = 'none';
                totalPayableDisplay.textContent = defaultPriceText;
                currentPayableText = defaultPriceText;
                currentPayableNum = defaultRawPrice;
                updateDynamicCheckoutUI();
            }
        })
        .catch(err => {
            btnApplyCoupon.disabled = false;
            btnApplyCoupon.textContent = 'Apply';
            couponMsg.style.display = 'block';
            couponMsg.style.color = '#DC2626';
            couponMsg.textContent = 'Unable to validate coupon right now.';
        });
    });

    // Remove Coupon
    if (btnRemoveCoupon) {
        btnRemoveCoupon.addEventListener('click', function() {
            hiddenCoupon.value = '';
            couponInput.value = '';
            couponBadge.style.display = 'none';
            couponMsg.style.display = 'none';
            rowDiscount.style.display = 'none';
            totalPayableDisplay.textContent = defaultPriceText;
            currentPayableText = defaultPriceText;
            currentPayableNum = defaultRawPrice;
            updateDynamicCheckoutUI();
        });
    }

    // Manual UPI Modal & Countdown Timer
    const manualUpiModal = document.getElementById('manualUpiModal');
    const stepPayBox = document.getElementById('manualUpiModalStepPay');
    const stepDoneBox = document.getElementById('manualUpiModalStepDone');
    const modalAmountEl = document.getElementById('manualUpiModalAmount');
    const timerBox = document.getElementById('manualUpiTimerBox');
    const countdownText = document.getElementById('manualUpiCountdownText');
    const progressBar = document.getElementById('manualUpiProgressBar');
    const modalError = document.getElementById('manualUpiModalError');
    const btnModalIPaid = document.getElementById('btn_modal_i_paid');
    const btnModalCloseX = document.getElementById('btnManualUpiCloseX');
    const btnModalDoneClose = document.getElementById('btn_modal_done_close');
    const btnCopyUpi = document.getElementById('btnCopyManualUpiId');
    let manualUpiCountdownTimer = null;

    function closeManualUpiModal() {
        if (manualUpiCountdownTimer) {
            clearInterval(manualUpiCountdownTimer);
            manualUpiCountdownTimer = null;
        }
        if (manualUpiModal) manualUpiModal.style.display = 'none';
    }

    function openManualUpiModal() {
        if (!manualUpiModal) return;
        updateDynamicCheckoutUI();
        if (modalAmountEl) modalAmountEl.textContent = currentPayableText;
        if (stepPayBox) stepPayBox.style.display = 'block';
        if (stepDoneBox) stepDoneBox.style.display = 'none';
        if (modalError) modalError.style.display = 'none';
        if (btnModalIPaid) {
            btnModalIPaid.style.display = 'none';
            btnModalIPaid.disabled = false;
            btnModalIPaid.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>I Paid &rarr; Confirm Payment</span>';
        }
        if (timerBox) timerBox.style.display = 'block';

        let remaining = 60;
        if (countdownText) countdownText.textContent = '01:00';
        if (progressBar) progressBar.style.width = '100%';

        if (manualUpiCountdownTimer) clearInterval(manualUpiCountdownTimer);
        manualUpiModal.style.display = 'flex';

        manualUpiCountdownTimer = setInterval(function() {
            remaining--;
            if (remaining <= 0) {
                clearInterval(manualUpiCountdownTimer);
                manualUpiCountdownTimer = null;
                if (countdownText) countdownText.textContent = '00:00';
                if (progressBar) progressBar.style.width = '0%';
                if (timerBox) timerBox.style.display = 'none';
                if (btnModalIPaid) btnModalIPaid.style.display = 'flex';
                return;
            }
            const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
            const secs = String(remaining % 60).padStart(2, '0');
            if (countdownText) countdownText.textContent = mins + ':' + secs;
            if (progressBar) progressBar.style.width = Math.round((remaining / 60) * 100) + '%';
        }, 1000);
    }

    if (btnCopyUpi) {
        btnCopyUpi.addEventListener('click', function() {
            navigator.clipboard.writeText('<?php echo htmlspecialchars(addslashes($manualUpiId)); ?>');
            btnCopyUpi.textContent = 'Copied!';
            setTimeout(function() { btnCopyUpi.textContent = 'Copy'; }, 1500);
        });
    }
    if (btnModalCloseX) btnModalCloseX.addEventListener('click', closeManualUpiModal);
    if (btnModalDoneClose) btnModalDoneClose.addEventListener('click', closeManualUpiModal);
    if (manualUpiModal) {
        manualUpiModal.addEventListener('click', function(ev) {
            if (ev.target === manualUpiModal) closeManualUpiModal();
        });
    }

    if (btnModalIPaid) {
        btnModalIPaid.addEventListener('click', function() {
            if (modalError) modalError.style.display = 'none';
            btnModalIPaid.disabled = true;
            btnModalIPaid.innerHTML = '<span>Submitting Request...</span>';

            const checkoutPayForm = document.getElementById('checkout_pay_form');
            const csrfInput = checkoutPayForm ? checkoutPayForm.querySelector('input[name="csrf_token"]') : null;
            const fd = new FormData();
            if (csrfInput) fd.append('csrf_token', csrfInput.value);
            fd.append('quoted_price', '<?= $rawPrice ?>');
            fd.append('plan', '<?php echo htmlspecialchars(addslashes($plan)); ?>');
            fd.append('coupon_code', hiddenCoupon ? hiddenCoupon.value : '');
            fd.append('referral_code', hiddenReferral ? hiddenReferral.value : '');
            const utrEl = document.getElementById('modal_utr_reference');
            fd.append('utr_reference', utrEl ? utrEl.value.trim() : '');

            fetch('index.php?route=api/manual-upi/submit', {
                method: 'POST',
                body: fd
            })
            .then(function(r) {
                return r.text().then(function(txt) {
                    try {
                        return JSON.parse(txt);
                    } catch (e) {
                        return { success: false, error: 'Server error (HTTP ' + r.status + '). Please refresh and try again.' };
                    }
                });
            })
            .then(function(data) {
                if (!data || !data.success) {
                    btnModalIPaid.disabled = false;
                    btnModalIPaid.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>I Paid &rarr; Confirm Payment</span>';
                    if (modalError) {
                        modalError.textContent = (data && data.error) ? data.error : 'Unable to submit payment request. Please try again.';
                        modalError.style.display = 'block';
                    }
                    return;
                }
                const elOrder = document.getElementById('doneOrderId');
                const elPlan = document.getElementById('donePlanName');
                const elAmt = document.getElementById('doneAmount');
                const elUtrRow = document.getElementById('doneUtrRow');
                const elUtr = document.getElementById('doneUtr');
                if (elOrder) elOrder.textContent = data.order_id || '-';
                if (elPlan) elPlan.textContent = data.plan || '<?php echo htmlspecialchars(addslashes($details['name'])); ?>';
                if (elAmt) elAmt.textContent = '₹' + Number(data.amount || currentPayableNum).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (data.utr && elUtr && elUtrRow) {
                    elUtr.textContent = data.utr;
                    elUtrRow.style.display = 'flex';
                } else if (elUtrRow) {
                    elUtrRow.style.display = 'none';
                }
                if (stepPayBox) stepPayBox.style.display = 'none';
                if (stepDoneBox) stepDoneBox.style.display = 'block';
                if (data.order_id) {
                    const checkPayment = async () => {
                        try {
                            const url = new URL('index.php?route=api/onboarding/payment-status', window.location.href);
                            url.searchParams.set('order_id', data.order_id);
                            const response = await fetch(url, {credentials: 'same-origin'});
                            const status = await response.json();
                            if (status.ready) {
                                window.location.href = 'index.php?route=business/dashboard';
                                return;
                            }
                        } catch (error) {}
                        setTimeout(checkPayment, 15000);
                    };
                    setTimeout(checkPayment, 15000);
                }
            })
            .catch(function() {
                btnModalIPaid.disabled = false;
                btnModalIPaid.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>I Paid &rarr; Confirm Payment</span>';
                if (modalError) {
                    modalError.textContent = 'Network error submitting request. Please check your connection and try again.';
                    modalError.style.display = 'block';
                }
            });
        });
    }

    // Intercept Pay click for Manual UPI & track AddPaymentInfo
    const checkoutPayForm = document.getElementById('checkout_pay_form');
    if (checkoutPayForm) {
        checkoutPayForm.addEventListener('submit', function(e) {
            if (typeof fbq === 'function') {
                fbq('track', 'AddPaymentInfo', {
                    content_name: '<?php echo addslashes($details['name']); ?>',
                    content_category: 'Subscription Plan',
                    currency: 'INR',
                    value: <?php echo (float)$details['raw_price']; ?>
                });
            }
            const hiddenMethod = document.getElementById('hidden_payment_method');
            if (hiddenMethod && hiddenMethod.value === 'manual_upi' && currentPayableNum > 0) {
                e.preventDefault();
                openManualUpiModal();
            }
        });
    }
});
</script>
</body>
</html>
