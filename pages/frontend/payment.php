<?php
/**
 * payment.php
 * Clean, modern public payment checkout page with instant UPI gateway integration.
 */
global $config, $db;

$seo_title       = "Complete Subscription Payment - Page 2 of 2 | Reviqx AI";
$seo_description = "Securely complete your subscription payment with instant activation via WebPress Pay.";

include __DIR__ . '/header.php';

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
require_once __DIR__ . '/../../modules/razorpay/RazorpayController.php';
require_once __DIR__ . '/../../modules/cashfree/CashfreeController.php';
require_once __DIR__ . '/../../modules/payu/PayUController.php';
require_once __DIR__ . '/../../modules/paypal/PayPalController.php';
require_once __DIR__ . '/../../modules/manual_upi/ManualUpiController.php';

$planName = PaymentController::proKey($_GET['plan'] ?? 'Pro_Monthly');
$planDetails = $planName ? PaymentController::getPlanDetails($db, $planName) : null;
if (!$planDetails || $planDetails['price'] === null) {
    http_response_code(404);
    echo '<p style="padding:4rem;text-align:center">This billing period is unavailable. <a href="' . htmlspecialchars($config['app_url']) . '/pricing/">View pricing</a></p>';
    include __DIR__ . '/footer.php';
    return;
}
$planDisplayName = $planDetails['display_name'];
$amount = $planDetails['price'];
$duration = $planDetails['period_label'];

    $allFeatures = [
        'Human-Like AI Written Reviews',
        'Custom Keywords, Services, Products & Names',
        'Emoji Support & Multiple Review Styles',
        'Personalized AI Review Suggestions',
        'Smart & Customizable Google Review QR Code',
        'Printable QR Standee & Direct Review Link',
        'Review, Rating & Growth Analytics',
        'AI Google Business Profile Analyzer',
        'Customer Review Tracking',
        'No Review Drop/Loss',
        '100% Ad-Free',
        'Priority Support'
    ];

$supportedGateways = ['webpresspay', 'razorpay', 'cashfree', 'payu', 'paypal', 'manual_upi'];
$activeGateway = $db->getAppSetting('active_payment_gateway', 'webpresspay');
if (!in_array($activeGateway, $supportedGateways, true)) {
    $activeGateway = 'webpresspay';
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
        $defaultEn = ($gwKey === 'webpresspay') ? '1' : '0';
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
if (isset($_GET['manual_submitted']) && $_GET['manual_submitted'] === '1' && !empty($_GET['order_id']) && isset($_SESSION['user'])) {
    $candidateReq = ManualUpiController::getRequestByOrderId($db, trim($_GET['order_id']));
    if ($candidateReq && (int)$candidateReq['user_id'] === (int)$_SESSION['user']['id']) {
        $submittedManualReq = $candidateReq;
    }
}

$errorMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'initiate_payment') {
    if (!isset($_SESSION['user'])) {
        redirect('/?route=register&plan=' . urlencode($planName));
    }
    if (!Csrf::validateRequest()) {
        $errorMsg = 'Security validation failed: invalid CSRF token. Please refresh the page and try again.';
    } else {
        $userId = (int)$_SESSION['user']['id'];
        $lastInitKey = 'last_payment_init_' . $userId;
        $now = time();
        if (isset($_SESSION[$lastInitKey]) && ($now - $_SESSION[$lastInitKey]) < 5) {
            $errorMsg = 'A payment request is already in progress. Please wait a moment before trying again.';
        } else {
            $_SESSION[$lastInitKey] = $now;
            $mobile = trim($_POST['mobile'] ?? '');
            $utrRef = trim($_POST['utr_reference'] ?? '');
            $postedMethod = trim($_POST['payment_method'] ?? $activeGateway);
            $chosenMethod = ($allowMethodSwitch && in_array($postedMethod, $enabledMethods, true)) ? $postedMethod : $activeGateway;

            if ($chosenMethod === 'manual_upi') {
                $res = ManualUpiController::submitPaymentRequest($userId, $planName, $mobile, null, null, $utrRef);
                if (!empty($res['success']) && !empty($res['order_id'])) {
                    header('Location: index.php?route=payment&plan=' . urlencode($planName) . '&manual_submitted=1&order_id=' . urlencode($res['order_id']));
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'Could not submit Manual UPI verification request.';
                }
            } elseif ($chosenMethod === 'razorpay') {
                $res = RazorpayController::initiateCheckout($userId, $planName, $mobile);
                if (!empty($res['success']) && !empty($res['payment_url'])) {
                    header('Location: ' . $res['payment_url']);
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'Razorpay initialization failed. Please try again or contact support.';
                }
            } elseif ($chosenMethod === 'cashfree') {
                $res = CashfreeController::initiateCheckout($userId, $planName, $mobile);
                if (!empty($res['success']) && !empty($res['payment_url'])) {
                    header('Location: ' . $res['payment_url']);
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'Cashfree initialization failed. Please try again or contact support.';
                }
            } elseif ($chosenMethod === 'payu') {
                $res = PayUController::initiateCheckout($userId, $planName, $mobile);
                if (!empty($res['success']) && !empty($res['payment_url'])) {
                    header('Location: ' . $res['payment_url']);
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'PayU initialization failed. Please try again or contact support.';
                }
            } elseif ($chosenMethod === 'paypal') {
                $res = PayPalController::initiateCheckout($userId, $planName, $mobile);
                if (!empty($res['success']) && !empty($res['payment_url'])) {
                    header('Location: ' . $res['payment_url']);
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'PayPal initialization failed. Please try again or contact support.';
                }
            } else {
                $res = PaymentController::initiateCheckout($userId, $planName, $mobile);
                if ($res['success'] && !empty($res['payment_url'])) {
                    header('Location: ' . $res['payment_url']);
                    exit;
                } else {
                    unset($_SESSION[$lastInitKey]);
                    $errorMsg = $res['error'] ?? 'Payment initialization failed. Please try again or contact support.';
                }
            }
        }
    }
}
?>

<style>
    :root {
        --green-50: var(--rx-cloud-white);
        --green-100: var(--rx-ice-blue);
        --green-200: var(--rx-ice-blue);
        --green-500: var(--rx-deep-blue);
        --green-600: var(--rx-deep-blue);
        --green-700: var(--rx-deep-blue);
        --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
        --gray-50: var(--rx-cloud-white);
        --gray-100: var(--rx-cloud-white);
        --gray-200: var(--rx-border);
        --gray-300: var(--rx-border);
        --gray-500: var(--rx-text-secondary);
        --gray-700: var(--rx-deep-blue);
        --gray-900: var(--rx-navy);
        --white: var(--rx-white);
        --radius-md: 14px;
        --radius-lg: 20px;
    }

    .public-checkout-wrapper {
        min-height: 80vh;
        padding: 7rem 1.5rem 4rem;
        background: var(--rx-cloud-white);
        font-family: var(--rx-font-body);
    }

    .checkout-container {
        max-width: 960px;
        margin: 0 auto;
    }

    .checkout-heading-block {
        text-align: center;
        margin-bottom: 2rem;
    }

    .checkout-page-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.35rem 0.85rem;
        background: var(--green-50);
        border: 1px solid var(--green-200);
        color: var(--green-700);
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 800;
        margin-bottom: 0.6rem;
    }

    .checkout-heading-block h1 {
        font-size: 2rem;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.03em;
    }

    .checkout-heading-block p {
        font-size: 0.95rem;
        color: var(--gray-500);
        margin-top: 0.35rem;
    }

    .checkout-columns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.75rem;
        align-items: start;
    }
    @media (max-width: 800px) {
        .checkout-columns { grid-template-columns: 1fr; }
        .public-checkout-wrapper { padding: 6.5rem 1rem 3rem; }
        .checkout-heading-block h1 { font-size: 1.65rem; }
        .card-box { padding: 1.25rem 1rem; }
    }

    .card-box {
        background: var(--rx-white);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-lg);
        padding: 1.75rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
    }

    .plan-header-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.25rem;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid var(--gray-100);
    }
    .plan-tag {
        font-size: 0.78rem;
        font-weight: 800;
        padding: 0.25rem 0.65rem;
        background: var(--green-50);
        color: var(--green-700);
        border: 1px solid var(--green-200);
        border-radius: 6px;
    }
    .plan-price-text {
        font-size: 1.8rem;
        font-weight: 900;
        color: var(--gray-900);
        letter-spacing: -0.02em;
    }
    .plan-period-text {
        font-size: 0.8rem;
        color: var(--gray-500);
        font-weight: 600;
    }

    .feature-item-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
        margin-bottom: 1.5rem;
    }
    .feature-item-list li {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 0.85rem;
        color: var(--gray-700);
        padding: 0.4rem 0.6rem;
        background: var(--gray-50);
        border-radius: 8px;
    }
    .check-icon-wrap {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: var(--rx-ice-blue);
        color: var(--rx-deep-blue);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .summary-table {
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.45rem 0;
        font-size: 0.88rem;
    }
    .summary-row.total {
        border-top: 1px dashed var(--gray-300);
        margin-top: 0.5rem;
        padding-top: 0.85rem;
    }

    .btn-checkout-primary {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: var(--green-gradient);
        color: var(--rx-white);
        width: 100%;
        padding: 1.1rem;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 800;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 4px 18px rgba(52,168,83,0.3);
    }
    .btn-checkout-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 25px rgba(52,168,83,0.4);
    }

    .upi-pill-group {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 1.25rem;
        font-size: 0.76rem;
        color: var(--gray-500);
    }
    .upi-pill {
        background: var(--rx-white);
        border: 1px solid var(--gray-200);
        padding: 0.2rem 0.5rem;
        border-radius: 6px;
        font-weight: 600;
    }
</style>

<div class="public-checkout-wrapper">
    <div class="checkout-container">

        <div class="checkout-heading-block">
            <span class="checkout-page-pill">Page 2 of 2 &bull; Instant Checkout</span>
            <h1>Complete Your Subscription</h1>
            <p>100% automated instant UPI payment via WebPress Pay Gateway.</p>
        </div>

        <?php if (!empty($errorMsg)): ?>
            <div style="background: #FEF2F2; border: 1px solid #F87171; color: #991B1B; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.75rem; display: flex; align-items: center; gap: 0.6rem; font-size: 0.88rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?php echo htmlspecialchars($errorMsg); ?></span>
            </div>
        <?php endif; ?>

        <div class="checkout-columns">

            <!-- Left Column: Plan Benefits -->
            <div class="card-box">
                <div class="plan-header-strip">
                    <span class="plan-tag"><?php echo htmlspecialchars($planDisplayName); ?></span>
                    <div class="plan-price-text">
                        ₹<?php echo number_format($amount); ?>
                        <span class="plan-period-text">/ <?php echo htmlspecialchars($duration); ?></span>
                    </div>
                </div>

                <div style="font-weight: 800; font-size: 0.88rem; color: var(--gray-900); margin-bottom: 0.85rem;">
                    All Included Features:
                </div>

                <ul class="feature-item-list">
                    <?php foreach ($allFeatures as $feat): ?>
                        <li>
                            <div class="check-icon-wrap">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <span><?php echo htmlspecialchars($feat); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div style="background: var(--green-50); border: 1px solid var(--green-200); border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.8rem; color: var(--green-800); display: flex; align-items: center; gap: 0.6rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Instant automatic account activation after UPI payment.</span>
                </div>
            </div>

            <!-- Right Column: Checkout Action -->
            <div class="card-box">
                <?php if ($submittedManualReq): ?>
                    <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.35rem;">Payment Verification Request Sent</h2>
                    <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Your Manual UPI payment has been submitted to the Admin Panel for manual verification.</p>
                    <div style="background:#FFFBEB; border:1px solid #FDE68A; border-left:4px solid #D97706; border-radius:12px; padding:0.9rem 1rem; margin-bottom:1.1rem; font-size:0.82rem; color:#92400E;">
                        <strong>Pending Admin Approval:</strong> Once verified by our admin, your <strong><?php echo htmlspecialchars($planDisplayName); ?></strong> plan will be activated.
                    </div>
                    <div class="summary-table">
                        <div class="summary-row">
                            <span style="color:var(--gray-500);">Order ID</span>
                            <code><?php echo htmlspecialchars($submittedManualReq['order_id']); ?></code>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--gray-500);">Amount Paid</span>
                            <strong>₹<?php echo number_format((float)$submittedManualReq['amount'], 2); ?></strong>
                        </div>
                        <div class="summary-row total">
                            <span style="color:var(--gray-700); font-weight:700;">Status</span>
                            <strong style="color:#B45309;">● <?php echo htmlspecialchars(ucfirst($submittedManualReq['status'])); ?></strong>
                        </div>
                    </div>
                    <a href="index.php?route=business/billing" class="btn-checkout-primary">Go to Billing &amp; Plans &rarr;</a>
                <?php else: ?>
                <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.35rem;">Order Summary</h2>
                <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Verify your payment details before completing checkout.</p>

                <div class="summary-table">
                    <div class="summary-row">
                        <span style="color: var(--gray-500);">Plan</span>
                        <strong style="color: var(--gray-900);"><?php echo htmlspecialchars($planDisplayName); ?></strong>
                    </div>
                    <div class="summary-row">
                        <span style="color: var(--gray-500);">Duration</span>
                        <span style="color: var(--gray-700); font-weight: 600;">1 <?php echo htmlspecialchars($duration); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span style="color: var(--gray-700); font-weight: 700; font-size: 0.95rem;">Total Due</span>
                        <strong style="color: var(--green-600); font-size: 1.35rem; font-weight: 800;">₹<?php echo number_format($amount); ?></strong>
                    </div>
                </div>

                <?php if (count($enabledMethods) > 1): ?>
                <div style="margin-bottom: 1rem; background:var(--rx-white); border:1px solid var(--gray-200); border-radius:12px; padding:0.85rem;">
                    <div style="font-size:0.74rem; font-weight:700; color:var(--gray-700); margin-bottom:0.5rem;">Select Payment Method</div>
                    <div style="display:flex; flex-direction:column; gap:0.45rem;">
                        <?php
                        $pubLabels = [
                            'webpresspay' => 'WebPress Pay (Instant UPI)',
                            'razorpay'    => 'Razorpay (UPI, Cards & NetBanking)',
                            'cashfree'    => 'Cashfree Payments',
                            'payu'        => 'PayU Checkout',
                            'paypal'      => 'PayPal',
                            'manual_upi'  => 'Manual UPI Payment'
                        ];
                        foreach ($enabledMethods as $mKey):
                        ?>
                        <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.82rem; font-weight:600; cursor:pointer;">
                            <input type="radio" name="pub_ui_method" value="<?php echo htmlspecialchars($mKey); ?>" <?php echo ($selectedMethod === $mKey) ? 'checked' : ''; ?> onchange="setPublicPayMethod(this.value)">
                            <span><?php echo htmlspecialchars($pubLabels[$mKey] ?? $mKey); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div id="pub_auto_notice" style="<?php echo ($selectedMethod === 'manual_upi') ? 'display:none;' : 'display:flex;'; ?> background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 12px; padding: 0.85rem 1rem; margin-bottom: 1.5rem; gap: 0.65rem; align-items: center;">
                    <div style="background: var(--rx-ice-blue); color: var(--rx-deep-blue); width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <div style="font-size: 0.78rem; color: var(--rx-deep-blue); line-height: 1.4;">
                        <strong>Direct UPI Payment</strong> — Instant activation upon payment.
                    </div>
                </div>

                <form method="POST" id="pub_checkout_form">
                    <?php echo Csrf::renderToken(); ?>
                    <input type="hidden" name="action" value="initiate_payment">
                    <input type="hidden" name="quoted_price" value="<?= $amount ?>">
                    <input type="hidden" name="payment_method" id="pub_hidden_method" value="<?php echo htmlspecialchars($selectedMethod); ?>">

                    <?php if (!isset($_SESSION['user'])): ?>
                        <div style="margin-bottom: 1rem;">
                            <a href="index.php?route=register&plan=<?php echo urlencode($planName); ?>" class="btn-checkout-primary">
                                Sign Up & Proceed to Payment →
                            </a>
                            <div style="text-align: center; margin-top: 0.85rem; font-size: 0.85rem; color: var(--gray-500);">
                                Already have an account? <a href="index.php?route=login" style="color: var(--green-600); font-weight: 700; text-decoration: none;">Log in here</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button type="submit" class="btn-checkout-primary" id="pub_btn_submit">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            <span id="pub_btn_text">
                                <?php
                                $pubBtnLabels = [
                                    'manual_upi' => 'Pay ₹' . number_format($amount) . ' with Manual UPI →',
                                    'razorpay'   => 'Pay ₹' . number_format($amount) . ' with Razorpay →',
                                    'cashfree'   => 'Pay ₹' . number_format($amount) . ' with Cashfree →',
                                    'payu'       => 'Pay ₹' . number_format($amount) . ' with PayU →',
                                    'paypal'     => 'Pay ₹' . number_format($amount) . ' with PayPal →',
                                ];
                                echo htmlspecialchars($pubBtnLabels[$selectedMethod] ?? ('Pay ₹' . number_format($amount) . ' with UPI Now →'));
                                ?>
                            </span>
                        </button>
                    <?php endif; ?>
                </form>

                <?php if (isset($_SESSION['user'])): ?>
                <?php
                $pubUpiLink = 'upi://pay?pa=' . rawurlencode($manualUpiId) . '&pn=' . rawurlencode($manualUpiName) . '&am=' . number_format((float)$amount, 2, '.', '') . '&cu=INR&tn=' . rawurlencode('Reviqx AI ' . $planDisplayName);
                $pubQrSrc = !empty($manualUpiQrPath) ? rtrim($config['app_url'], '/') . '/' . ltrim($manualUpiQrPath, '/') : 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($pubUpiLink);
                ?>
                <!-- Manual UPI Popup Modal -->
                <div id="pubManualUpiModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:1rem;" role="dialog" aria-modal="true" aria-labelledby="pubManualUpiTitle">
                    <div style="background:var(--rx-white); border-radius:18px; max-width:460px; width:100%; padding:1.5rem; box-shadow:0 25px 60px rgba(0,0,0,0.28); position:relative; max-height:92vh; overflow-y:auto;">
                        <button type="button" id="pubBtnCloseX" aria-label="Close" style="position:absolute; top:14px; right:14px; width:32px; height:32px; border-radius:999px; border:1px solid var(--rx-ice-blue); background:var(--rx-cloud-white); color:var(--rx-deep-blue); font-size:1.1rem; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center;">&times;</button>

                        <!-- Step 1: QR Code, Details & 1-Minute Timer -->
                        <div id="pubModalStepPay">
                            <div style="margin-bottom:0.85rem; padding-right:2rem;">
                                <h3 id="pubManualUpiTitle" style="margin:0 0 0.25rem; font-size:1.08rem; font-weight:800; color:var(--rx-navy);">Scan &amp; Pay via UPI</h3>
                                <div style="font-size:0.8rem; color:var(--rx-deep-blue);">Payable Amount: <strong style="color:var(--rx-deep-blue); font-size:0.95rem;">₹<?php echo number_format($amount); ?></strong></div>
                            </div>

                            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:12px; padding:0.95rem; margin-bottom:0.9rem;">
                                <p style="font-size:0.76rem; color:var(--rx-deep-blue); line-height:1.45; margin:0 0 0.75rem;"><?php echo htmlspecialchars($manualUpiInstructions); ?></p>
                                <div style="text-align:center; background:var(--rx-white); border:1px solid var(--rx-ice-blue); border-radius:10px; padding:0.85rem; margin-bottom:0.75rem;">
                                    <img src="<?php echo htmlspecialchars($pubQrSrc); ?>" alt="UPI QR" style="width:185px; height:185px; object-fit:contain; margin:0 auto 0.55rem; display:block; border-radius:8px;">
                                    <div style="font-size:0.75rem; color:var(--rx-deep-blue); margin-bottom:0.35rem;">
                                        UPI ID: <strong style="color:var(--rx-navy); font-family:monospace;"><?php echo htmlspecialchars($manualUpiId); ?></strong>
                                        <button type="button" id="pubBtnCopyUpi" style="margin-left:6px; font-size:0.68rem; padding:2px 8px; border-radius:5px; border:1px solid var(--rx-ice-blue); background:var(--rx-cloud-white); cursor:pointer; font-weight:700;">Copy</button>
                                    </div>
                                    <div style="font-size:0.72rem; color:var(--rx-text-secondary); margin-bottom:0.45rem;">
                                        Payee Name: <strong style="color:var(--rx-navy);"><?php echo htmlspecialchars($manualUpiName); ?></strong>
                                    </div>
                                    <a href="<?php echo htmlspecialchars($pubUpiLink); ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.76rem; font-weight:700; color:var(--rx-deep-blue); text-decoration:none; padding:0.35rem 0.75rem; background:var(--rx-ice-blue); border-radius:8px;">
                                        Open UPI App to Pay
                                    </a>
                                </div>
                                <label for="pub_modal_utr_input" style="display:block; font-size:0.72rem; font-weight:700; color:var(--rx-deep-blue); margin-bottom:0.25rem;">UTR / Reference Number (Optional)</label>
                                <input type="text" id="pub_modal_utr_input" placeholder="e.g. 423891234567" style="width:100%; padding:0.55rem 0.7rem; border:1px solid var(--rx-ice-blue); border-radius:8px; font-size:0.82rem; font-family:monospace; background:var(--rx-white); box-sizing:border-box;">
                            </div>

                            <div id="pubManualUpiTimerBox" style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:12px; padding:0.85rem 1rem; margin-bottom:0.85rem;">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.45rem;">
                                    <span style="font-size:0.78rem; font-weight:700; color:#92400E;">Please complete your payment</span>
                                    <span id="pubCountdownText" style="font-family:monospace; font-size:0.95rem; font-weight:800; color:#B45309; background:#FEF3C7; padding:0.15rem 0.55rem; border-radius:999px;">01:00</span>
                                </div>
                                <div style="width:100%; height:6px; background:#FEF3C7; border-radius:999px; overflow:hidden; margin-bottom:0.45rem;">
                                    <div id="pubProgressBar" style="width:100%; height:100%; background:#D97706; transition:width 0.9s linear;"></div>
                                </div>
                                <div style="font-size:0.72rem; color:#92400E; line-height:1.4;">
                                    The <strong>I Paid</strong> button will appear automatically after the 1-minute timer ends.
                                </div>
                            </div>

                            <div id="pubModalError" style="display:none; background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.7rem 0.85rem; border-radius:10px; font-size:0.78rem; margin-bottom:0.85rem;"></div>

                            <button type="button" id="pub_btn_modal_i_paid" class="btn-checkout-primary" style="display:none; width:100%; justify-content:center;">
                                I Paid &rarr; Confirm Payment
                            </button>
                        </div>

                        <!-- Step 2: Process Information & Close Button -->
                        <div id="pubModalStepDone" style="display:none; text-align:center;">
                            <div style="width:56px; height:56px; border-radius:999px; background:var(--rx-ice-blue); color:var(--rx-deep-blue); display:flex; align-items:center; justify-content:center; margin:0 auto 0.85rem; font-size:1.5rem; font-weight:800;">&#10003;</div>
                            <h3 style="margin:0 0 0.35rem; font-size:1.15rem; font-weight:800; color:var(--rx-navy);">Verification Request Submitted</h3>
                            <p style="font-size:0.82rem; color:var(--rx-deep-blue); margin:0 0 1rem; line-height:1.5;">
                                Thank you! We have received your Manual UPI payment confirmation and sent it to our Admin team for verification.
                            </p>

                            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:12px; padding:0.9rem 1rem; text-align:left; margin-bottom:1rem; font-size:0.8rem;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                                    <span style="color:var(--rx-text-secondary);">Order ID</span>
                                    <strong id="pubDoneOrderId" style="color:var(--rx-navy); font-family:monospace;">-</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                                    <span style="color:var(--rx-text-secondary);">Plan</span>
                                    <strong id="pubDonePlanName" style="color:var(--rx-navy);">-</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.45rem;">
                                    <span style="color:var(--rx-text-secondary);">Paid Amount</span>
                                    <strong id="pubDoneAmount" style="color:var(--rx-deep-blue);">-</strong>
                                </div>
                                <div id="pubDoneUtrRow" style="display:none; justify-content:space-between; margin-bottom:0.45rem;">
                                    <span style="color:var(--rx-text-secondary);">UTR / Reference</span>
                                    <strong id="pubDoneUtr" style="color:var(--rx-navy); font-family:monospace;">-</strong>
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
                                    <li>You will receive a confirmation update and can check your status anytime in your Billing panel.</li>
                                </ul>
                            </div>

                            <button type="button" id="pub_btn_modal_done_close" class="btn-checkout-primary" style="width:100%; justify-content:center;">
                                Close
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <script>
                function setPublicPayMethod(m) {
                    var hid = document.getElementById('pub_hidden_method');
                    if (hid) hid.value = m;
                    var notice = document.getElementById('pub_auto_notice');
                    var txt = document.getElementById('pub_btn_text');
                    if (notice) notice.style.display = (m === 'manual_upi') ? 'none' : 'flex';
                    if (txt) {
                        var pubMap = {
                            manual_upi: 'Pay ₹<?php echo number_format($amount); ?> with Manual UPI →',
                            razorpay:   'Pay ₹<?php echo number_format($amount); ?> with Razorpay →',
                            cashfree:   'Pay ₹<?php echo number_format($amount); ?> with Cashfree →',
                            payu:       'Pay ₹<?php echo number_format($amount); ?> with PayU →',
                            paypal:     'Pay ₹<?php echo number_format($amount); ?> with PayPal →'
                        };
                        txt.textContent = pubMap[m] || 'Pay ₹<?php echo number_format($amount); ?> with UPI Now →';
                    }
                }

                (function() {
                    var pubForm = document.getElementById('pub_checkout_form');
                    var pubModal = document.getElementById('pubManualUpiModal');
                    if (!pubForm || !pubModal) return;

                    var stepPay = document.getElementById('pubModalStepPay');
                    var stepDone = document.getElementById('pubModalStepDone');
                    var timerBox = document.getElementById('pubManualUpiTimerBox');
                    var countdownEl = document.getElementById('pubCountdownText');
                    var progressEl = document.getElementById('pubProgressBar');
                    var errorEl = document.getElementById('pubModalError');
                    var btnIPaid = document.getElementById('pub_btn_modal_i_paid');
                    var btnCloseX = document.getElementById('pubBtnCloseX');
                    var btnDoneClose = document.getElementById('pub_btn_modal_done_close');
                    var btnCopy = document.getElementById('pubBtnCopyUpi');
                    var pubTimer = null;

                    function closeModal() {
                        if (pubTimer) {
                            clearInterval(pubTimer);
                            pubTimer = null;
                        }
                        pubModal.style.display = 'none';
                    }

                    function openModal() {
                        stepPay.style.display = 'block';
                        stepDone.style.display = 'none';
                        errorEl.style.display = 'none';
                        btnIPaid.style.display = 'none';
                        btnIPaid.disabled = false;
                        btnIPaid.textContent = 'I Paid → Confirm Payment';
                        timerBox.style.display = 'block';

                        var remaining = 60;
                        countdownEl.textContent = '01:00';
                        progressEl.style.width = '100%';
                        if (pubTimer) clearInterval(pubTimer);
                        pubModal.style.display = 'flex';

                        pubTimer = setInterval(function() {
                            remaining--;
                            if (remaining <= 0) {
                                clearInterval(pubTimer);
                                pubTimer = null;
                                countdownEl.textContent = '00:00';
                                progressEl.style.width = '0%';
                                timerBox.style.display = 'none';
                                btnIPaid.style.display = 'flex';
                                return;
                            }
                            var m = String(Math.floor(remaining / 60)).padStart(2, '0');
                            var s = String(remaining % 60).padStart(2, '0');
                            countdownEl.textContent = m + ':' + s;
                            progressEl.style.width = Math.round((remaining / 60) * 100) + '%';
                        }, 1000);
                    }

                    pubForm.addEventListener('submit', function(e) {
                        var hid = document.getElementById('pub_hidden_method');
                        if (hid && hid.value === 'manual_upi') {
                            e.preventDefault();
                            openModal();
                        }
                    });

                    if (btnCopy) {
                        btnCopy.addEventListener('click', function() {
                            navigator.clipboard.writeText('<?php echo htmlspecialchars(addslashes($manualUpiId)); ?>');
                            btnCopy.textContent = 'Copied!';
                            setTimeout(function() { btnCopy.textContent = 'Copy'; }, 1500);
                        });
                    }
                    if (btnCloseX) btnCloseX.addEventListener('click', closeModal);
                    if (btnDoneClose) btnDoneClose.addEventListener('click', closeModal);
                    pubModal.addEventListener('click', function(ev) {
                        if (ev.target === pubModal) closeModal();
                    });

                    if (btnIPaid) {
                        btnIPaid.addEventListener('click', function() {
                            errorEl.style.display = 'none';
                            btnIPaid.disabled = true;
                            btnIPaid.textContent = 'Submitting Request...';

                            var csrfInput = pubForm.querySelector('input[name="csrf_token"]');
                            var fd = new FormData();
                            if (csrfInput) fd.append('csrf_token', csrfInput.value);
                            fd.append('quoted_price', '<?= $amount ?>');
            fd.append('plan', '<?php echo htmlspecialchars(addslashes($planName)); ?>');
                            var utrInput = document.getElementById('pub_modal_utr_input');
                            fd.append('utr_reference', utrInput ? utrInput.value.trim() : '');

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
                                    btnIPaid.disabled = false;
                                    btnIPaid.textContent = 'I Paid → Confirm Payment';
                                    errorEl.textContent = (data && data.error) ? data.error : 'Unable to submit payment request. Please try again.';
                                    errorEl.style.display = 'block';
                                    return;
                                }
                                document.getElementById('pubDoneOrderId').textContent = data.order_id || '-';
                                document.getElementById('pubDonePlanName').textContent = data.plan || '<?php echo htmlspecialchars(addslashes($planDisplayName)); ?>';
                                document.getElementById('pubDoneAmount').textContent = '₹' + Number(data.amount || <?php echo (float)$amount; ?>).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                var utrRow = document.getElementById('pubDoneUtrRow');
                                if (data.utr) {
                                    document.getElementById('pubDoneUtr').textContent = data.utr;
                                    utrRow.style.display = 'flex';
                                } else {
                                    utrRow.style.display = 'none';
                                }
                                stepPay.style.display = 'none';
                                stepDone.style.display = 'block';
                            })
                            .catch(function() {
                                btnIPaid.disabled = false;
                                btnIPaid.textContent = 'I Paid → Confirm Payment';
                                errorEl.textContent = 'Network error submitting request. Please check your connection and try again.';
                                errorEl.style.display = 'block';
                            });
                        });
                    }
                })();
                </script>
                <?php endif; ?>

                <div class="upi-pill-group">
                    <span>Pay with:</span>
                    <span class="upi-pill">Google Pay</span>
                    <span class="upi-pill">PhonePe</span>
                    <span class="upi-pill">Paytm</span>
                    <span class="upi-pill">BHIM</span>
                    <span class="upi-pill">Cred</span>
                </div>

                <div style="display: flex; align-items: center; justify-content: center; gap: 0.4rem; margin-top: 1.5rem; font-size: 0.78rem; color: var(--gray-400);">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>256-Bit SSL Encrypted Direct UPI Gateway</span>
                </div>

            </div>

        </div>

    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
