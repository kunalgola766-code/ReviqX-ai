<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * payment_gateway.php
 * Premium SaaS Payment Gateway Console for ReviewFlow AI Admin Panel:
 * WebPress Pay, Razorpay, Cashfree, PayU, PayPal, and Manual UPI.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $config, $db;
$success = '';
$error = '';

$supportedGateways = ['razorpay', 'cashfree', 'manual_upi'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh the page.';
    } else {
        try {
            $activeGatewayVal = isset($_POST['active_payment_gateway']) ? trim((string)$_POST['active_payment_gateway']) : 'cashfree';
            if (!in_array($activeGatewayVal, $supportedGateways, true)) {
                $activeGatewayVal = 'cashfree';
            }

            $gatewayModeVal = (isset($_POST['gateway_mode']) && $_POST['gateway_mode'] === 'dual') ? 'dual' : 'single';
            $dualGatewayEnabledVal = ($gatewayModeVal === 'dual') ? '1' : '0';

            $secondaryGatewayVal = isset($_POST['secondary_payment_gateway']) ? trim((string)$_POST['secondary_payment_gateway']) : '';
            if (!in_array($secondaryGatewayVal, $supportedGateways, true) || $secondaryGatewayVal === $activeGatewayVal) {
                $secondaryGatewayVal = '';
                foreach ($supportedGateways as $candidateGw) {
                    if ($candidateGw !== $activeGatewayVal) {
                        $secondaryGatewayVal = $candidateGw;
                        break;
                    }
                }
            }

            $allowMethodSwitchVal = ($dualGatewayEnabledVal === '1' || isset($_POST['checkout_allow_method_switch'])) ? '1' : '0';

            $enabledMap = [];
            if ($dualGatewayEnabledVal === '1') {
                foreach ($supportedGateways as $gwKey) {
                    $enabledMap[$gwKey] = ($gwKey === $activeGatewayVal || $gwKey === $secondaryGatewayVal) ? '1' : '0';
                }
            } else {
                foreach ($supportedGateways as $gwKey) {
                    $enabledMap[$gwKey] = isset($_POST[$gwKey . '_enabled']) ? '1' : '0';
                }
                $enabledMap[$activeGatewayVal] = '1';
            }

            // Razorpay
            $rzpKeyIdVal     = isset($_POST['razorpay_key_id']) ? trim((string)$_POST['razorpay_key_id']) : '';
            $rzpKeySecretVal = isset($_POST['razorpay_key_secret']) ? trim((string)$_POST['razorpay_key_secret']) : '';

            // Cashfree
            $cfClientIdVal     = isset($_POST['cashfree_client_id']) ? trim((string)$_POST['cashfree_client_id']) : '';
            $cfClientSecretVal = isset($_POST['cashfree_client_secret']) ? trim((string)$_POST['cashfree_client_secret']) : '';
            $cfEnvVal          = (isset($_POST['cashfree_env']) && $_POST['cashfree_env'] === 'production') ? 'production' : 'sandbox';

            // Manual UPI
            $paymentUpiIdVal        = isset($_POST['payment_upi_id']) ? trim((string)$_POST['payment_upi_id']) : 'reviewflow@upi';
            $paymentUpiNameVal      = isset($_POST['payment_upi_name']) ? trim((string)$_POST['payment_upi_name']) : ($config['app_name'] ?? 'Reviqx AI');
            $paymentInstructionsVal = isset($_POST['payment_instructions']) ? trim((string)$_POST['payment_instructions']) : '';

            // Save Global Selection & Routing
            $db->saveAppSetting('active_payment_gateway', $activeGatewayVal);
            $db->saveAppSetting('dual_gateway_enabled', $dualGatewayEnabledVal);
            $db->saveAppSetting('secondary_payment_gateway', $secondaryGatewayVal);
            $db->saveAppSetting('checkout_allow_method_switch', $allowMethodSwitchVal);
            foreach ($enabledMap as $gwKey => $flag) {
                $db->saveAppSetting($gwKey . '_enabled', $flag);
            }

            // Save Razorpay
            $db->saveAppSetting('razorpay_key_id', $rzpKeyIdVal);
            $db->saveAppSetting('razorpay_key_secret', $rzpKeySecretVal);

            // Save Cashfree
            $db->saveAppSetting('cashfree_client_id', $cfClientIdVal);
            $db->saveAppSetting('cashfree_client_secret', $cfClientSecretVal);
            $db->saveAppSetting('cashfree_env', $cfEnvVal);

            // Save Manual UPI
            $db->saveAppSetting('payment_upi_id', $paymentUpiIdVal);
            $db->saveAppSetting('payment_upi_name', $paymentUpiNameVal);
            if ($paymentInstructionsVal !== '') {
                $db->saveAppSetting('payment_instructions', $paymentInstructionsVal);
            }

            // Optional Static QR Code Upload
            if (isset($_FILES['payment_qr_code_file']) && $_FILES['payment_qr_code_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $val = SecurityHelper::validateFileUpload($_FILES['payment_qr_code_file']);
                if ($val['valid']) {
                    $uploadFileDir = __DIR__ . '/../../uploads/img/';
                    if (!file_exists($uploadFileDir)) {
                        @mkdir($uploadFileDir, 0755, true);
                    }
                    $newFileName = 'payment_qr_' . time() . '.' . $val['ext'];
                    $destPath = $uploadFileDir . $newFileName;
                    if (@move_uploaded_file($_FILES['payment_qr_code_file']['tmp_name'], $destPath)) {
                        $db->saveAppSetting('payment_qr_code', 'uploads/img/' . $newFileName);
                    } else {
                        $error = 'QR Code upload failed: could not move uploaded file.';
                    }
                } else {
                    $error = 'QR Code upload failed: ' . $val['error'];
                }
            }

            if ($error === '') {
                $success = ($dualGatewayEnabledVal === '1')
                    ? 'Dual-gateway configuration saved! Both selected payment gateways are now active simultaneously at checkout.'
                    : 'Payment gateway settings saved successfully!';
            }
            SecurityHelper::logAdminAction('update_payment_gateway_settings', 'payment_gateway_configuration');
        } catch (\Throwable $e) {
            $error = 'Error saving payment gateway settings: ' . $e->getMessage();
        }
    }
}

$activePaymentGatewaySetting = $db->getAppSetting('active_payment_gateway', 'cashfree');
if (!in_array($activePaymentGatewaySetting, $supportedGateways, true)) {
    $activePaymentGatewaySetting = 'cashfree';
}
$dualGatewayEnabledSetting = $db->getAppSetting('dual_gateway_enabled', '0');
$secondaryPaymentGatewaySetting = $db->getAppSetting('secondary_payment_gateway', 'razorpay');
if (!in_array($secondaryPaymentGatewaySetting, $supportedGateways, true) || $secondaryPaymentGatewaySetting === $activePaymentGatewaySetting) {
    foreach ($supportedGateways as $candidateGw) {
        if ($candidateGw !== $activePaymentGatewaySetting) {
            $secondaryPaymentGatewaySetting = $candidateGw;
            break;
        }
    }
}
$checkoutAllowMethodSwitch = $db->getAppSetting('checkout_allow_method_switch', '0');

$gwEnabled = [];
foreach (['webpresspay', 'razorpay', 'cashfree', 'payu', 'paypal', 'manual_upi'] as $gwKey) {
    $gwEnabled[$gwKey] = $db->getAppSetting($gwKey . '_enabled', $gwKey === 'cashfree' ? '1' : '0');
}

// WebPress Pay Settings
$gatewayUrlSetting   = $db->getAppSetting('payment_gateway_url', '');
$gatewayTokenSetting = $db->getAppSetting('payment_gateway_token', '');
$webhookUrl          = rtrim($config['app_url'], '/') . '/?route=api/payment/webhook';

// Razorpay Settings
$razorpayKeyIdSetting     = $db->getAppSetting('razorpay_key_id', '');
$razorpayKeySecretSetting = $db->getAppSetting('razorpay_key_secret', '');
$razorpayCallbackUrl      = rtrim($config['app_url'], '/') . '/?route=razorpay/callback';

// Cashfree Settings
$localCashfreeSettings       = is_array($config['cashfree_gateway'] ?? null) ? $config['cashfree_gateway'] : [];
$cashfreeClientIdSetting     = trim((string)$db->getAppSetting('cashfree_client_id', '')) ?: trim((string)($localCashfreeSettings['client_id'] ?? ''));
$cashfreeClientSecretSetting = trim((string)$db->getAppSetting('cashfree_client_secret', '')) ?: trim((string)($localCashfreeSettings['client_secret'] ?? ''));
$cashfreeEnvSetting          = trim((string)$db->getAppSetting('cashfree_env', '')) ?: trim((string)($localCashfreeSettings['environment'] ?? 'sandbox'));
$cashfreeReturnUrl           = rtrim($config['app_url'], '/') . '/?route=cashfree/callback';

// PayU Settings
$payuKeySetting  = $db->getAppSetting('payu_merchant_key', '');
$payuSaltSetting = $db->getAppSetting('payu_merchant_salt', '');
$payuEnvSetting  = $db->getAppSetting('payu_env', 'test');
$payuCallbackUrl = rtrim($config['app_url'], '/') . '/?route=payu/callback';

// PayPal Settings
$paypalClientIdSetting     = $db->getAppSetting('paypal_client_id', '');
$paypalClientSecretSetting = $db->getAppSetting('paypal_client_secret', '');
$paypalEnvSetting          = $db->getAppSetting('paypal_env', 'sandbox');
$paypalCurrencySetting     = $db->getAppSetting('paypal_currency', 'USD');
$paypalInrRateSetting      = $db->getAppSetting('paypal_inr_rate', '85');
$paypalReturnUrl           = rtrim($config['app_url'], '/') . '/?route=paypal/callback';

// Manual UPI Settings
$paymentUpiIdSetting        = $db->getAppSetting('payment_upi_id', 'reviewflow@upi');
$paymentUpiNameSetting      = $db->getAppSetting('payment_upi_name', $config['app_name'] ?? 'Reviqx AI');
$paymentQrCodeSetting       = $db->getAppSetting('payment_qr_code', '');
$paymentInstructionsSetting = $db->getAppSetting('payment_instructions', 'Please complete the payment to the UPI ID or scan the QR code above. Once payment is completed, click I Paid so our team can verify and activate your plan.');

$activeGwTab = isset($_POST['active_gw_tab']) ? trim((string)$_POST['active_gw_tab']) : (isset($_GET['tab']) ? trim((string)$_GET['tab']) : $activePaymentGatewaySetting);
if (!in_array($activeGwTab, $supportedGateways, true)) {
    $activeGwTab = 'cashfree';
}

$gwConfigured = [
    'razorpay'    => ($razorpayKeyIdSetting !== '' && $razorpayKeySecretSetting !== ''),
    'cashfree'    => ($cashfreeClientIdSetting !== '' && $cashfreeClientSecretSetting !== ''),
    'manual_upi'  => ($paymentUpiIdSetting !== ''),
];
$configuredCount = count(array_filter($gwConfigured));

$gatewayCatalog = [
    'razorpay'    => ['title' => 'Razorpay',           'short' => 'Razorpay',   'desc' => 'UPI, Cards & NetBanking',    'tag' => 'Orders v1', 'accent' => '#2563EB', 'bg' => '#DBEAFE'],
    'cashfree'    => ['title' => 'Cashfree',           'short' => 'Cashfree',   'desc' => 'PG v2023-08-01 SDK',         'tag' => 'PG v3',     'accent' => '#7C3AED', 'bg' => '#EDE9FE'],
    'manual_upi'  => ['title' => 'Manual UPI Payment', 'short' => 'Manual UPI', 'desc' => 'QR / UPI + Admin verify',    'tag' => 'Manual',    'accent' => '#D97706', 'bg' => '#FEF3C7'],
];

$activeCatalogTitle    = $gatewayCatalog[$activePaymentGatewaySetting]['title'] ?? 'Cashfree';
$secondaryCatalogTitle = $gatewayCatalog[$secondaryPaymentGatewaySetting]['title'] ?? 'Razorpay';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Hub | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-300: var(--rx-soft-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --blue-50: var(--rx-cloud-white);
            --blue-200: var(--rx-ice-blue);
            --blue-700: var(--rx-deep-blue);
            --red-50: #FEF2F2;
            --red-200: #FECACA;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-ice-blue);
            --gray-300: var(--rx-ice-blue);
            --gray-400: var(--rx-steel-blue);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 2px 10px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 10px 28px rgba(15, 23, 42, 0.06);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 18px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 1.75rem 2.25rem;
            width: 100%;
            max-width: 1360px;
            overflow-x: hidden;
        }
        @media (max-width: 768px) { .main-content { padding: 1.15rem; } }

        /* ── Hero Header ── */
        .page-header-banner {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-lg);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 6px 20px rgba(52, 168, 83, 0.07);
        }

        .header-banner-left { display: flex; align-items: center; gap: 0.9rem; }

        .header-banner-icon {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(52, 168, 83, 0.28);
        }

        .header-banner-info h1 {
            font-size: 1.26rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.79rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .active-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            background: var(--white);
            border: 1px solid var(--green-200);
            color: var(--green-800);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            box-shadow: var(--shadow-sm);
        }

        .active-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.18);
        }

        /* ── Alerts ── */
        .alert {
            padding: 0.9rem 1.15rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.1rem;
            font-size: 0.83rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
        }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-600); color: var(--red-700); }
        .alert-title { font-weight: 800; margin-bottom: 0.08rem; }

        /* ── SaaS Overview Status Strip ── */
        .overview-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.8rem;
            margin-bottom: 1.25rem;
        }
        @media (max-width: 1020px) { .overview-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 540px)  { .overview-strip { grid-template-columns: 1fr; } }

        .ov-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 0.75rem 0.95rem;
            box-shadow: none;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }
        .ov-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-400);
        }
        .ov-value {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .ov-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.14rem 0.52rem;
            border-radius: 999px;
            background: var(--green-100);
            color: var(--green-800);
            width: fit-content;
        }
        .ov-badge.neutral {
            background: var(--gray-100);
            color: var(--gray-600);
        }

        /* ── Main Cards ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            padding: 1.15rem 1.3rem;
            box-shadow: none;
            margin-bottom: 1rem;
        }

        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding-bottom: 0.75rem;
            margin-bottom: 0.9rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .card-head h2 {
            font-size: 0.98rem;
            font-weight: 800;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.48rem;
        }

        .card-head p {
            font-size: 0.75rem;
            color: var(--gray-500);
            margin-top: 0.12rem;
        }

        /* ── Mode Switcher ── */
        .mode-switch-pill {
            display: inline-flex;
            align-items: center;
            background: var(--gray-100);
            border: 1px solid var(--gray-200);
            border-radius: 11px;
            padding: 0.24rem;
            gap: 0.22rem;
        }

        .mode-opt {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.42rem 0.82rem;
            border-radius: 8px;
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--gray-600);
            cursor: pointer;
            transition: all 0.16s ease;
            user-select: none;
        }
        .mode-opt input[type="radio"] { display: none; }
        .mode-opt.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 3px 10px rgba(52, 168, 83, 0.24);
        }

        /* ── Compact Selector Grids ── */
        .selector-subhead {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.6rem;
        }

        .selector-label {
            font-size: 0.73rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-600);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .slot-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.1rem 0.48rem;
            border-radius: 999px;
            font-size: 0.64rem;
            font-weight: 800;
            background: var(--green-100);
            color: var(--green-800);
        }
        .slot-badge.secondary {
            background: var(--blue-50);
            color: var(--blue-700);
            border: 1px solid var(--blue-200);
        }

        .gateway-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.65rem;
        }
        @media (max-width: 1280px) { .gateway-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 720px)  { .gateway-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 460px)  { .gateway-grid { grid-template-columns: 1fr; } }

        .gw-select-card {
            display: flex;
            flex-direction: column;
            gap: 0.24rem;
            padding: 0.75rem 0.82rem;
            border-radius: 12px;
            border: 1.5px solid var(--gray-200);
            background: var(--white);
            cursor: pointer;
            transition: all 0.16s ease;
            position: relative;
        }
        .gw-select-card:hover {
            border-color: var(--green-300);
            background: var(--rx-cloud-white);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        .gw-select-card.is-selected {
            border-color: var(--green-500);
            background: linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
            box-shadow: 0 0 0 2px rgba(52, 168, 83, 0.12), 0 4px 12px rgba(52, 168, 83, 0.1);
        }
        .gw-select-card.is-secondary-selected {
            border-color: var(--rx-deep-blue);
            background: linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12), 0 4px 12px rgba(37, 99, 235, 0.1);
        }
        .gw-select-card.is-conflict {
            opacity: 0.45;
            pointer-events: none;
            background: var(--gray-50);
        }

        .gw-select-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem;
        }

        .gw-select-title {
            display: flex;
            align-items: center;
            gap: 0.38rem;
            font-weight: 800;
            font-size: 0.81rem;
            color: var(--gray-900);
            min-width: 0;
        }
        .gw-select-title span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .gw-tag {
            font-size: 0.58rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.1rem 0.42rem;
            border-radius: 999px;
            background: var(--gray-100);
            color: var(--gray-600);
            flex-shrink: 0;
        }
        .gw-select-card.is-selected .gw-tag {
            background: var(--green-100);
            color: var(--green-800);
        }
        .gw-select-card.is-secondary-selected .gw-tag {
            background: var(--rx-ice-blue);
            color: var(--blue-700);
        }

        .gw-select-desc {
            font-size: 0.69rem;
            color: var(--gray-500);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .gw-select-state {
            margin-top: 0.12rem;
            font-size: 0.66rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.28rem;
        }

        .secondary-wrapper {
            margin-top: 0.95rem;
            padding-top: 0.9rem;
            border-top: 1px dashed var(--gray-200);
        }
        .secondary-wrapper.hidden { display: none; }

        .single-switch-bar {
            margin-top: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.68rem 0.9rem;
            border-radius: 10px;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            font-size: 0.76rem;
            color: var(--gray-700);
            cursor: pointer;
        }
        .single-switch-bar.hidden { display: none; }

        /* ── SaaS Segmented gw-tabs-bar ── */
        .gw-tabs-bar {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.25rem;
            background: var(--gray-100);
            border: none;
            border-radius: 10px;
            padding: 0.25rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1120px) { .gw-tabs-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 600px)  { .gw-tabs-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        .gw-tab-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            padding: 0.48rem 0.65rem;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--gray-600);
            font-size: 0.77rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.14s ease, color 0.14s ease;
            text-align: center;
            min-width: 0;
        }
        .gw-tab-btn:hover {
            background: rgba(255, 255, 255, 0.7);
            color: var(--gray-900);
        }
        .gw-tab-btn.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: 0 1px 4px rgba(52, 168, 83, 0.2);
        }

        .gw-tab-left {
            display: flex;
            align-items: center;
            gap: 0.42rem;
            min-width: 0;
        }
        .gw-tab-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tab-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--gray-400);
            flex-shrink: 0;
        }
        .tab-dot.on {
            background: var(--rx-steel-blue);
            box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.22);
        }
        .gw-tab-btn.active .tab-dot { background: rgba(255, 255, 255, 0.55); box-shadow: none; }
        .gw-tab-btn.active .tab-dot.on { background: var(--rx-ice-blue); }

        .gw-tab-role {
            font-size: 0.59rem;
            font-weight: 800;
            padding: 0.08rem 0.36rem;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            flex-shrink: 0;
            display: none;
        }
        .gw-tab-role.show-1st { display: inline-block; background: var(--green-100); color: var(--green-800); }
        .gw-tab-role.show-2nd { display: inline-block; background: var(--rx-ice-blue); color: var(--blue-700); }
        .gw-tab-btn.active .gw-tab-role { background: rgba(255, 255, 255, 0.24); color: var(--rx-white); }

        /* ── Flat Clean Module Workspace (.gw-panel.active & Inputs) ── */
        .gw-panel { display: none; }
        .gw-panel.active {
            display: block;
            animation: fadeUp 0.18s ease both;
        }

        .panel-compact-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.65rem;
            padding: 0 0 0.75rem 0;
            margin-bottom: 0.9rem;
            border-bottom: 1px solid var(--gray-200);
        }
        .panel-compact-title {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
        }
        .panel-compact-title strong {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--gray-900);
        }
        .panel-compact-meta {
            font-size: 0.73rem;
            color: var(--gray-500);
        }

        .gw-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            cursor: pointer;
            user-select: none;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--gray-600);
            position: relative;
        }
        .gw-switch input.gw-enable-chk {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .gw-switch-track {
            width: 34px;
            height: 19px;
            border-radius: 999px;
            background: var(--gray-300);
            position: relative;
            transition: background 0.16s ease;
            flex-shrink: 0;
        }
        .gw-switch-track::after {
            content: "";
            position: absolute;
            top: 2px;
            left: 2px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: var(--rx-white);
            transition: transform 0.16s ease;
        }
        .gw-switch input.gw-enable-chk:checked + .gw-switch-track {
            background: var(--green-500);
        }
        .gw-switch input.gw-enable-chk:checked + .gw-switch-track::after {
            transform: translateX(15px);
        }

        .compact-options-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 0.85rem;
        }
        .compact-options-grid.cols-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        @media (max-width: 960px) {
            .compact-options-grid,
            .compact-options-grid.cols-3 { grid-template-columns: 1fr; }
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
            min-width: 0;
        }

        .form-label {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--gray-700);
            margin: 0;
        }

        /* Crisp Single-Layer Inputs (override assets/css/style.css) */
        .sa-input,
        .sa-select {
            width: 100% !important;
            height: 39px !important;
            padding: 0 0.78rem !important;
            margin: 0 !important;
            border: 1px solid var(--rx-ice-blue) !important;
            border-radius: 8px !important;
            background: var(--rx-white) !important;
            box-shadow: none !important;
            font-family: inherit !important;
            font-size: 0.83rem !important;
            font-weight: 500 !important;
            color: var(--gray-900) !important;
            outline: none !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
        }
        .sa-input::placeholder {
            color: var(--gray-400);
            font-weight: 400;
        }
        .sa-input:hover,
        .sa-select:hover {
            border-color: var(--rx-deep-blue) !important;
        }
        .sa-input:focus,
        .sa-select:focus {
            border-color: var(--green-500) !important;
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12) !important;
        }
        .sa-input[readonly] {
            background: var(--gray-50) !important;
            color: var(--gray-600) !important;
        }
        .sa-input.has-eye {
            padding-right: 2.35rem !important;
        }

        .sa-select {
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            padding-right: 2.1rem !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='13' height='13' fill='none' stroke='%2364748B' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round' viewBox='0 0 24 24'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.72rem center !important;
        }

        .sa-pw-wrap {
            position: relative;
            width: 100%;
        }

        .pw-eye-btn {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--gray-400);
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.14s, background 0.14s;
        }
        .pw-eye-btn:hover { color: var(--green-700); background: var(--green-50); }

        .split-pair {
            display: grid;
            grid-template-columns: 92px 1fr;
            gap: 0.5rem;
        }

        .sa-file-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            height: 39px;
            border: 1px dashed var(--rx-ice-blue);
            border-radius: 8px;
            padding: 0 0.5rem;
            background: var(--rx-white);
        }
        .sa-file-row:hover { border-color: var(--green-500); }
        .sa-file-input {
            flex: 1;
            min-width: 0;
            font-size: 0.76rem;
            color: var(--gray-600);
            font-family: inherit;
        }
        .sa-file-input::file-selector-button {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
            border-radius: 6px;
            padding: 0.22rem 0.6rem;
            font-size: 0.72rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            margin-right: 0.5rem;
        }
        .sa-file-input::file-selector-button:hover {
            background: var(--green-50);
            color: var(--green-700);
            border-color: var(--green-200);
        }

        .endpoint-inline {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .endpoint-inline .sa-input {
            height: 36px !important;
            font-family: monospace !important;
            font-size: 0.76rem !important;
        }

        .panel-action-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding-top: 0.85rem;
            margin-top: 0.25rem;
            border-top: 1px solid var(--gray-100);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.56rem 1.05rem;
            font-size: 0.8rem;
            font-weight: 700;
            border-radius: 9px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.16s ease;
            border: none;
            font-family: inherit;
        }
        .btn-sm { padding: 0.45rem 0.82rem; font-size: 0.75rem; }
        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 3px 10px rgba(52, 168, 83, 0.22);
        }
        .btn-primary:hover {
            box-shadow: 0 5px 15px rgba(52, 168, 83, 0.32);
            transform: translateY(-1px);
        }
        .btn-secondary {
            background: var(--white);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        .btn-secondary:hover {
            background: var(--gray-50);
            border-color: var(--green-500);
            color: var(--green-700);
        }
        .btn-test {
            background: var(--green-50);
            color: var(--green-800);
            border: 1px solid var(--green-200);
        }
        .btn-test:hover {
            background: var(--green-100);
            border-color: var(--green-500);
        }

        .test-result-box {
            display: none;
            margin-top: 0.8rem;
            padding: 0.8rem 1rem;
            border-radius: 10px;
            font-size: 0.79rem;
            line-height: 1.45;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.28s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Payment Gateway Hub</h1>
                        <p class="header-subtitle">Configure Cashfree, Razorpay and Manual UPI with single or dual-gateway routing.</p>
                    </div>
                </div>
                <div class="header-actions">
                    <span class="active-pill" id="headerActiveSummary">
                        <span class="active-dot"></span>
                        <?php
if ($dualGatewayEnabledSetting === '1'): ?>
                            Dual Active: <?php
echo htmlspecialchars($activeCatalogTitle . ' + ' . $secondaryCatalogTitle); ?>
                        <?php
else: ?>
                            Primary: <?php
echo htmlspecialchars($activeCatalogTitle); ?>
                        <?php
endif; ?>
                    </span>
                    <a href="index.php?route=admin/payments" class="btn btn-secondary btn-sm">
                        Transactions &rarr;
                    </a>
                    <button type="submit" form="gwConfigForm" class="btn btn-primary btn-sm">
                        Save Changes
                    </button>
                </div>
            </div>

            <!-- ═══════ SAAS LIVE STATUS STRIP ═══════ -->
            <div class="overview-strip animate-fade">
                <div class="ov-card">
                    <span class="ov-label">Checkout Mode</span>
                    <div class="ov-value" id="ovModeText"><?php
echo ($dualGatewayEnabledSetting === '1') ? 'Dual (2 Active)' : 'Single Gateway'; ?></div>
                    <span class="ov-badge">Live Routing</span>
                </div>
                <div class="ov-card">
                    <span class="ov-label">1st Primary Gateway</span>
                    <div class="ov-value" id="ovPrimaryText"><?php
echo htmlspecialchars($activeCatalogTitle); ?></div>
                    <span class="ov-badge">Active Default</span>
                </div>
                <div class="ov-card">
                    <span class="ov-label">2nd Simultaneous Gateway</span>
                    <div class="ov-value" id="ovSecondaryText"><?php
echo ($dualGatewayEnabledSetting === '1') ? htmlspecialchars($secondaryCatalogTitle) : 'Disabled'; ?></div>
                    <span class="ov-badge <?php
echo ($dualGatewayEnabledSetting === '1') ? '' : 'neutral'; ?>" id="ovSecondaryBadge">
                        <?php
echo ($dualGatewayEnabledSetting === '1') ? 'Co-Active' : 'Single Mode'; ?>
                    </span>
                </div>
                <div class="ov-card">
                    <span class="ov-label">Configured Modules</span>
                    <div class="ov-value"><?php
echo (int)$configuredCount; ?> / 6 Ready</div>
                    <span class="ov-badge neutral">API Credentials</span>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php
if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;margin-top:1px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>
                        <p class="alert-title">Settings Saved</p>
                        <p><?php
echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <?php
if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div>
                        <p class="alert-title">Action Required</p>
                        <p><?php
echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <form method="POST" action="index.php?route=admin/payment-gateway" enctype="multipart/form-data" id="gwConfigForm">
                <?php
echo Csrf::inputField(); ?>
                <input type="hidden" name="active_gw_tab" id="active_gw_tab" value="<?php
echo htmlspecialchars($activeGwTab); ?>">

                <!-- ═══════ CARD 1: CHECKOUT ROUTING & DUAL-GATEWAY SELECTOR ═══════ -->
                <div class="card animate-fade">
                    <div class="card-head">
                        <div>
                            <h2>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                Checkout Gateway Selection
                            </h2>
                            <p>Run 1 default gateway or enable any 2 gateways simultaneously at checkout.</p>
                        </div>

                        <div class="mode-switch-pill" id="modeSwitchPill">
                            <label class="mode-opt <?php
echo ($dualGatewayEnabledSetting !== '1') ? 'active' : ''; ?>" data-mode-opt="single">
                                <input type="radio" name="gateway_mode" value="single" <?php
echo ($dualGatewayEnabledSetting !== '1') ? 'checked' : ''; ?>>
                                Single Gateway
                            </label>
                            <label class="mode-opt <?php
echo ($dualGatewayEnabledSetting === '1') ? 'active' : ''; ?>" data-mode-opt="dual">
                                <input type="radio" name="gateway_mode" value="dual" <?php
echo ($dualGatewayEnabledSetting === '1') ? 'checked' : ''; ?>>
                                Enable Any 2 Simultaneously
                            </label>
                        </div>
                    </div>

                    <!-- Primary Gateway Row -->
                    <div class="selector-subhead">
                        <span class="selector-label">
                            <span class="slot-badge">1st</span>
                            Primary Checkout Gateway
                        </span>
                        <span style="font-size:0.71rem;color:var(--gray-500);">Selecting a card activates it and opens its settings tab</span>
                    </div>

                    <div class="gateway-grid">
                        <?php
foreach ($gatewayCatalog as $gwKey => $gwMeta):
                            $isPrimary = ($activePaymentGatewaySetting === $gwKey);
                            $isEn = ($gwEnabled[$gwKey] ?? '0') === '1';
                        ?>
                        <label class="gw-select-card <?php
echo $isPrimary ? 'is-selected' : ''; ?>" data-gw-card="<?php
echo htmlspecialchars($gwKey); ?>">
                            <div class="gw-select-top">
                                <span class="gw-select-title">
                                    <input type="radio" name="active_payment_gateway" value="<?php
echo htmlspecialchars($gwKey); ?>" <?php
echo $isPrimary ? 'checked' : ''; ?> style="accent-color:var(--green-600);">
                                    <span><?php
echo htmlspecialchars($gwMeta['short']); ?></span>
                                </span>
                                <span class="gw-tag"><?php
echo htmlspecialchars($gwMeta['tag']); ?></span>
                            </div>
                            <span class="gw-select-desc"><?php
echo htmlspecialchars($gwMeta['desc']); ?></span>
                            <span class="gw-select-state" style="color: <?php
echo ($isPrimary || $isEn) ? 'var(--green-700)' : 'var(--gray-400)'; ?>;">
                                <span class="tab-dot <?php
echo ($isPrimary || $isEn) ? 'on' : ''; ?>"></span>
                                <span class="gw-primary-state-text"><?php
echo $isPrimary ? 'Primary Active' : ($isEn ? 'Enabled' : 'Standby'); ?></span>
                            </span>
                        </label>
                        <?php
endforeach; ?>
                    </div>

                    <!-- Secondary Simultaneous Gateway Row -->
                    <div class="secondary-wrapper <?php
echo ($dualGatewayEnabledSetting === '1') ? '' : 'hidden'; ?>" id="secondaryGatewaySection">
                        <div class="selector-subhead">
                            <span class="selector-label">
                                <span class="slot-badge secondary">2nd</span>
                                Second Simultaneous Gateway
                            </span>
                            <span style="font-size:0.71rem;color:var(--gray-500);">Available alongside Primary so customers can choose either option</span>
                        </div>

                        <div class="gateway-grid">
                            <?php
foreach ($gatewayCatalog as $gwKey => $gwMeta):
                                $isSecondary = ($secondaryPaymentGatewaySetting === $gwKey);
                                $isSameAsPrimary = ($activePaymentGatewaySetting === $gwKey);
                            ?>
                            <label class="gw-select-card <?php
echo $isSecondary ? 'is-secondary-selected' : ''; ?> <?php
echo $isSameAsPrimary ? 'is-conflict' : ''; ?>" data-gw2-card="<?php
echo htmlspecialchars($gwKey); ?>">
                                <div class="gw-select-top">
                                    <span class="gw-select-title">
                                        <input type="radio" name="secondary_payment_gateway" value="<?php
echo htmlspecialchars($gwKey); ?>" <?php
echo $isSecondary ? 'checked' : ''; ?> <?php
echo $isSameAsPrimary ? 'disabled' : ''; ?> style="accent-color:var(--rx-steel-blue);">
                                        <span><?php
echo htmlspecialchars($gwMeta['short']); ?></span>
                                    </span>
                                    <span class="gw-tag"><?php
echo htmlspecialchars($gwMeta['tag']); ?></span>
                                </div>
                                <span class="gw-select-desc"><?php
echo htmlspecialchars($gwMeta['desc']); ?></span>
                                <span class="gw-select-state" style="color: <?php
echo $isSecondary ? 'var(--blue-700)' : 'var(--gray-400)'; ?>;">
                                    <span class="tab-dot" style="background: <?php
echo $isSecondary ? '#2563EB' : 'var(--gray-300)'; ?>;"></span>
                                    <span class="gw-secondary-state-text"><?php
echo $isSameAsPrimary ? 'Selected as 1st' : ($isSecondary ? '2nd Active' : 'Select as 2nd'); ?></span>
                                </span>
                            </label>
                            <?php
endforeach; ?>
                        </div>
                    </div>

                    <label class="single-switch-bar <?php
echo ($dualGatewayEnabledSetting === '1') ? 'hidden' : ''; ?>" for="checkout_allow_method_switch" id="singleSwitchBar">
                        <input type="checkbox" id="checkout_allow_method_switch" name="checkout_allow_method_switch" value="1" <?php
echo ($checkoutAllowMethodSwitch === '1') ? 'checked' : ''; ?> style="accent-color:var(--green-600);width:16px;height:16px;flex-shrink:0;">
                        <span><strong>Allow Customer Method Switching:</strong> Show any additional enabled options from the modules below alongside Primary Gateway (or select <em>Enable Any 2 Simultaneously</em> above).</span>
                    </label>
                </div>

                <!-- ═══════ CARD 2: MODULE SETTINGS & LIVE DIAGNOSTICS ═══════ -->
                <div class="card animate-fade">
                    <div class="card-head">
                        <div>
                            <h2>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                Gateway Module Settings &amp; Live Diagnostics
                            </h2>
                            <p>Select a gateway module below to edit API credentials, callback URLs, and test live connectivity.</p>
                        </div>
                    </div>

                    <div class="gw-tabs-bar" id="gwTabsBar">
                        <?php
foreach ($gatewayCatalog as $gwKey => $gwMeta):
                            $isTabActive = ($activeGwTab === $gwKey);
                            $isEn = ($gwEnabled[$gwKey] ?? '0') === '1';
                            $isPrimary = ($activePaymentGatewaySetting === $gwKey);
                            $isSecondary = ($dualGatewayEnabledSetting === '1' && $secondaryPaymentGatewaySetting === $gwKey);
                            $roleClass = $isPrimary ? 'show-1st' : ($isSecondary ? 'show-2nd' : '');
                            $roleLabel = $isPrimary ? '1st' : ($isSecondary ? '2nd' : '');
                        ?>
                        <button type="button" class="gw-tab-btn <?php
echo $isTabActive ? 'active' : ''; ?>" data-gw-tab="<?php
echo htmlspecialchars($gwKey); ?>">
                            <span class="gw-tab-left">
                                <span class="tab-dot <?php
echo $isEn ? 'on' : ''; ?>" data-tab-dot="<?php
echo htmlspecialchars($gwKey); ?>"></span>
                                <span class="gw-tab-name"><?php
echo htmlspecialchars($gwMeta['short']); ?></span>
                            </span>
                            <span class="gw-tab-role <?php
echo $roleClass; ?>" data-tab-role="<?php
echo htmlspecialchars($gwKey); ?>"><?php
echo $roleLabel; ?></span>
                        </button>
                        <?php
endforeach; ?>
                    </div>

                    <!-- ── PANEL 1: WEBPRESS PAY ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'webpresspay') ? 'active' : ''; ?>" id="gw-panel-webpresspay">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['webpresspay'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>WebPress Pay Integration</strong>
                                <span class="panel-compact-meta">Instant UPI redirect gateway</span>
                            </div>
                            <label class="gw-switch">
                                <input type="checkbox" class="gw-enable-chk" data-gw-enable="webpresspay" name="webpresspay_enabled" value="1" <?php
echo ($gwEnabled['webpresspay'] === '1') ? 'checked' : ''; ?>>
                                <span class="gw-switch-track"></span>
                                <span>Enable Module</span>
                            </label>
                        </div>

                        <div class="compact-options-grid">
                            <div class="field-group">
                                <label class="form-label" for="payment_gateway_url">Gateway Base URL</label>
                                <input class="sa-input" type="url" id="payment_gateway_url" name="payment_gateway_url" value="<?php
echo htmlspecialchars($gatewayUrlSetting); ?>" placeholder="https://pay.webpress.in">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payment_gateway_token">Merchant API Token</label>
                                <div class="sa-pw-wrap">
                                    <input class="sa-input has-eye" type="password" id="payment_gateway_token" name="payment_gateway_token" value="<?php
echo htmlspecialchars($gatewayTokenSetting); ?>" placeholder="32-character merchant token" autocomplete="new-password" style="font-family:monospace;">
                                    <button type="button" class="pw-eye-btn" onclick="toggleSecretField('payment_gateway_token', this)" title="Show/Hide Token">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="field-group" style="margin-bottom:0.85rem;">
                            <label class="form-label" for="webhook_url_input">Webhook URL (IPN)</label>
                            <div class="endpoint-inline">
                                <input type="text" class="sa-input" readonly value="<?php
echo htmlspecialchars($webhookUrl); ?>" id="webhook_url_input">
                                <button type="button" class="btn btn-secondary btn-sm" style="height:36px;box-shadow:none;" onclick="copyFieldValue('webhook_url_input', this)">Copy</button>
                            </div>
                        </div>

                        <div class="panel-action-row">
                            <button type="button" class="btn btn-test" style="box-shadow:none;" id="btnTestWebpress" onclick="testWebpressConnection()">
                                Test WebPress Pay Connection
                            </button>
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                        <div class="test-result-box" id="resTestWebpress"></div>
                    </div>

                    <!-- ── PANEL 2: RAZORPAY ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'razorpay') ? 'active' : ''; ?>" id="gw-panel-razorpay">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['razorpay'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>Razorpay Orders API</strong>
                                <span class="panel-compact-meta">UPI, Cards, NetBanking &amp; HMAC-SHA256</span>
                            </div>
                            <label class="gw-switch">
                                <input type="checkbox" class="gw-enable-chk" data-gw-enable="razorpay" name="razorpay_enabled" value="1" <?php
echo ($gwEnabled['razorpay'] === '1') ? 'checked' : ''; ?>>
                                <span class="gw-switch-track"></span>
                                <span>Enable Module</span>
                            </label>
                        </div>

                        <div class="compact-options-grid">
                            <div class="field-group">
                                <label class="form-label" for="razorpay_key_id">Razorpay Key ID</label>
                                <input class="sa-input" type="text" id="razorpay_key_id" name="razorpay_key_id" value="<?php
echo htmlspecialchars($razorpayKeyIdSetting); ?>" placeholder="rzp_test_... or rzp_live_..." style="font-family:monospace;">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="razorpay_key_secret">Razorpay Key Secret</label>
                                <div class="sa-pw-wrap">
                                    <input class="sa-input has-eye" type="password" id="razorpay_key_secret" name="razorpay_key_secret" value="<?php
echo htmlspecialchars($razorpayKeySecretSetting); ?>" placeholder="Enter Razorpay Key Secret" autocomplete="new-password" style="font-family:monospace;">
                                    <button type="button" class="pw-eye-btn" onclick="toggleSecretField('razorpay_key_secret', this)" title="Show/Hide Secret">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="field-group" style="margin-bottom:0.85rem;">
                            <label class="form-label" for="rzp_cb_input">Callback URL</label>
                            <div class="endpoint-inline">
                                <input type="text" class="sa-input" readonly value="<?php
echo htmlspecialchars($razorpayCallbackUrl); ?>" id="rzp_cb_input">
                                <button type="button" class="btn btn-secondary btn-sm" style="height:36px;box-shadow:none;" onclick="copyFieldValue('rzp_cb_input', this)">Copy</button>
                            </div>
                        </div>

                        <div class="panel-action-row">
                            <button type="button" class="btn btn-test" style="box-shadow:none;" id="btnTestRazorpay" onclick="testRazorpayConnection()">
                                Test Razorpay Connection
                            </button>
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                        <div class="test-result-box" id="resTestRazorpay"></div>
                    </div>

                    <!-- ── PANEL 3: CASHFREE ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'cashfree') ? 'active' : ''; ?>" id="gw-panel-cashfree">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['cashfree'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>Cashfree PG (v2023-08-01)</strong>
                                <span class="panel-compact-meta">Orders API + JS SDK v3 checkout</span>
                            </div>
                            <label class="gw-switch">
                                <input type="checkbox" class="gw-enable-chk" data-gw-enable="cashfree" name="cashfree_enabled" value="1" <?php
echo ($gwEnabled['cashfree'] === '1') ? 'checked' : ''; ?>>
                                <span class="gw-switch-track"></span>
                                <span>Enable Module</span>
                            </label>
                        </div>

                        <div class="compact-options-grid cols-3">
                            <div class="field-group">
                                <label class="form-label" for="cashfree_client_id">App ID (<code>x-client-id</code>)</label>
                                <input class="sa-input" type="text" id="cashfree_client_id" name="cashfree_client_id" value="<?php
echo htmlspecialchars($cashfreeClientIdSetting); ?>" placeholder="Cashfree App ID" style="font-family:monospace;">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="cashfree_client_secret">Secret Key</label>
                                <div class="sa-pw-wrap">
                                    <input class="sa-input has-eye" type="password" id="cashfree_client_secret" name="cashfree_client_secret" value="<?php
echo htmlspecialchars($cashfreeClientSecretSetting); ?>" placeholder="Cashfree Secret Key" autocomplete="new-password" style="font-family:monospace;">
                                    <button type="button" class="pw-eye-btn" onclick="toggleSecretField('cashfree_client_secret', this)" title="Show/Hide Secret">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="cashfree_env">Environment</label>
                                <select class="sa-select" id="cashfree_env" name="cashfree_env">
                                    <option value="sandbox" <?php
echo ($cashfreeEnvSetting === 'sandbox') ? 'selected' : ''; ?>>Sandbox (sandbox.cashfree.com)</option>
                                    <option value="production" <?php
echo ($cashfreeEnvSetting === 'production') ? 'selected' : ''; ?>>Production (api.cashfree.com)</option>
                                </select>
                            </div>
                        </div>

                        <div class="field-group" style="margin-bottom:0.85rem;">
                            <label class="form-label" for="cf_cb_input">Return URL</label>
                            <div class="endpoint-inline">
                                <input type="text" class="sa-input" readonly value="<?php
echo htmlspecialchars($cashfreeReturnUrl); ?>" id="cf_cb_input">
                                <button type="button" class="btn btn-secondary btn-sm" style="height:36px;box-shadow:none;" onclick="copyFieldValue('cf_cb_input', this)">Copy</button>
                            </div>
                        </div>

                        <div class="panel-action-row">
                            <button type="button" class="btn btn-test" style="box-shadow:none;" id="btnTestCashfree" onclick="testCashfreeConnection()">
                                Test Cashfree Connection
                            </button>
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                        <div class="test-result-box" id="resTestCashfree"></div>
                    </div>

                    <!-- ── PANEL 4: PAYU ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'payu') ? 'active' : ''; ?>" id="gw-panel-payu">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['payu'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>PayU Hosted Checkout</strong>
                                <span class="panel-compact-meta">SHA-512 forward/reverse hash + WS verification</span>
                            </div>
                            <label class="gw-switch">
                                <input type="checkbox" class="gw-enable-chk" data-gw-enable="payu" name="payu_enabled" value="1" <?php
echo ($gwEnabled['payu'] === '1') ? 'checked' : ''; ?>>
                                <span class="gw-switch-track"></span>
                                <span>Enable Module</span>
                            </label>
                        </div>

                        <div class="compact-options-grid cols-3">
                            <div class="field-group">
                                <label class="form-label" for="payu_merchant_key">Merchant Key</label>
                                <input class="sa-input" type="text" id="payu_merchant_key" name="payu_merchant_key" value="<?php
echo htmlspecialchars($payuKeySetting); ?>" placeholder="PayU Merchant Key" style="font-family:monospace;">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payu_merchant_salt">Merchant Salt</label>
                                <div class="sa-pw-wrap">
                                    <input class="sa-input has-eye" type="password" id="payu_merchant_salt" name="payu_merchant_salt" value="<?php
echo htmlspecialchars($payuSaltSetting); ?>" placeholder="PayU Merchant Salt" autocomplete="new-password" style="font-family:monospace;">
                                    <button type="button" class="pw-eye-btn" onclick="toggleSecretField('payu_merchant_salt', this)" title="Show/Hide Salt">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payu_env">Environment</label>
                                <select class="sa-select" id="payu_env" name="payu_env">
                                    <option value="test" <?php
echo ($payuEnvSetting === 'test') ? 'selected' : ''; ?>>Test (test.payu.in)</option>
                                    <option value="production" <?php
echo ($payuEnvSetting === 'production') ? 'selected' : ''; ?>>Live (secure.payu.in)</option>
                                </select>
                            </div>
                        </div>

                        <div class="field-group" style="margin-bottom:0.85rem;">
                            <label class="form-label" for="payu_cb_input">Success / Failure URL</label>
                            <div class="endpoint-inline">
                                <input type="text" class="sa-input" readonly value="<?php
echo htmlspecialchars($payuCallbackUrl); ?>" id="payu_cb_input">
                                <button type="button" class="btn btn-secondary btn-sm" style="height:36px;box-shadow:none;" onclick="copyFieldValue('payu_cb_input', this)">Copy</button>
                            </div>
                        </div>

                        <div class="panel-action-row">
                            <button type="button" class="btn btn-test" style="box-shadow:none;" id="btnTestPayu" onclick="testPayuConnection()">
                                Test PayU Connection
                            </button>
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                        <div class="test-result-box" id="resTestPayu"></div>
                    </div>

                    <!-- ── PANEL 5: PAYPAL ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'paypal') ? 'active' : ''; ?>" id="gw-panel-paypal">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['paypal'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>PayPal REST Orders API v2</strong>
                                <span class="panel-compact-meta">OAuth 2.0 + Server Order Capture</span>
                            </div>
                            <label class="gw-switch">
                                <input type="checkbox" class="gw-enable-chk" data-gw-enable="paypal" name="paypal_enabled" value="1" <?php
echo ($gwEnabled['paypal'] === '1') ? 'checked' : ''; ?>>
                                <span class="gw-switch-track"></span>
                                <span>Enable Module</span>
                            </label>
                        </div>

                        <div class="compact-options-grid">
                            <div class="field-group">
                                <label class="form-label" for="paypal_client_id">PayPal Client ID</label>
                                <input class="sa-input" type="text" id="paypal_client_id" name="paypal_client_id" value="<?php
echo htmlspecialchars($paypalClientIdSetting); ?>" placeholder="REST App Client ID" style="font-family:monospace;">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="paypal_client_secret">PayPal Client Secret</label>
                                <div class="sa-pw-wrap">
                                    <input class="sa-input has-eye" type="password" id="paypal_client_secret" name="paypal_client_secret" value="<?php
echo htmlspecialchars($paypalClientSecretSetting); ?>" placeholder="PayPal Client Secret" autocomplete="new-password" style="font-family:monospace;">
                                    <button type="button" class="pw-eye-btn" onclick="toggleSecretField('paypal_client_secret', this)" title="Show/Hide Secret">
                                        <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="paypal_env">Environment</label>
                                <select class="sa-select" id="paypal_env" name="paypal_env">
                                    <option value="sandbox" <?php
echo ($paypalEnvSetting === 'sandbox') ? 'selected' : ''; ?>>Sandbox (api-m.sandbox.paypal.com)</option>
                                    <option value="live" <?php
echo ($paypalEnvSetting === 'live') ? 'selected' : ''; ?>>Live (api-m.paypal.com)</option>
                                </select>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="paypal_currency">Currency &amp; INR Rate (1 unit = &#8377;)</label>
                                <div class="split-pair">
                                    <select class="sa-select" id="paypal_currency" name="paypal_currency">
                                        <?php
foreach (['USD', 'EUR', 'GBP', 'INR', 'AUD', 'CAD', 'SGD'] as $ccy): ?>
                                            <option value="<?php
echo $ccy; ?>" <?php
echo ($paypalCurrencySetting === $ccy) ? 'selected' : ''; ?>><?php
echo $ccy; ?></option>
                                        <?php
endforeach; ?>
                                    </select>
                                    <input class="sa-input" type="number" step="0.01" min="1" id="paypal_inr_rate" name="paypal_inr_rate" value="<?php
echo htmlspecialchars($paypalInrRateSetting); ?>" title="1 unit of currency in INR">
                                </div>
                            </div>
                        </div>

                        <div class="field-group" style="margin-bottom:0.85rem;">
                            <label class="form-label" for="pp_cb_input">Return / Callback URL</label>
                            <div class="endpoint-inline">
                                <input type="text" class="sa-input" readonly value="<?php
echo htmlspecialchars($paypalReturnUrl); ?>" id="pp_cb_input">
                                <button type="button" class="btn btn-secondary btn-sm" style="height:36px;box-shadow:none;" onclick="copyFieldValue('pp_cb_input', this)">Copy</button>
                            </div>
                        </div>

                        <div class="panel-action-row">
                            <button type="button" class="btn btn-test" style="box-shadow:none;" id="btnTestPaypal" onclick="testPaypalConnection()">
                                Test PayPal Connection
                            </button>
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                        <div class="test-result-box" id="resTestPaypal"></div>
                    </div>

                    <!-- ── PANEL 6: MANUAL UPI ── -->
                    <div class="gw-panel <?php
echo ($activeGwTab === 'manual_upi') ? 'active' : ''; ?>" id="gw-panel-manual_upi">
                        <div class="panel-compact-bar <?php
echo ($gwEnabled['manual_upi'] === '1') ? 'enabled' : ''; ?>">
                            <div class="panel-compact-title">
                                <strong>Manual UPI Payment</strong>
                                <span class="panel-compact-meta">Timed QR popup + "I Paid" Admin Verification Queue</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:0.75rem;">
                                <a href="index.php?route=admin/manual-upi" class="btn btn-secondary btn-sm" style="box-shadow:none;">
                                    Verification Queue &rarr;
                                </a>
                                <label class="gw-switch">
                                    <input type="checkbox" class="gw-enable-chk" data-gw-enable="manual_upi" name="manual_upi_enabled" value="1" <?php
echo ($gwEnabled['manual_upi'] === '1') ? 'checked' : ''; ?>>
                                    <span class="gw-switch-track"></span>
                                    <span>Enable Module</span>
                                </label>
                            </div>
                        </div>

                        <div class="compact-options-grid">
                            <div class="field-group">
                                <label class="form-label" for="payment_upi_id">Merchant UPI ID</label>
                                <input class="sa-input" type="text" id="payment_upi_id" name="payment_upi_id" value="<?php
echo htmlspecialchars($paymentUpiIdSetting); ?>" placeholder="yourname@okicici">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payment_upi_name">Payee Display Name</label>
                                <input class="sa-input" type="text" id="payment_upi_name" name="payment_upi_name" value="<?php
echo htmlspecialchars($paymentUpiNameSetting); ?>" placeholder="Reviqx AI">
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payment_qr_code_file">Static UPI QR Image (Optional)</label>
                                <div class="sa-file-row">
                                    <input class="sa-file-input" type="file" id="payment_qr_code_file" name="payment_qr_code_file" accept="image/png,image/jpeg,image/webp">
                                    <?php
if (!empty($paymentQrCodeSetting)): ?>
                                        <img src="<?php
echo htmlspecialchars(rtrim($config['app_url'], '/') . '/' . ltrim($paymentQrCodeSetting, '/')); ?>" alt="QR" style="width:28px;height:28px;object-fit:contain;border:1px solid var(--gray-200);border-radius:4px;background:var(--rx-white);flex-shrink:0;">
                                    <?php
endif; ?>
                                </div>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="payment_instructions">Manual UPI Instructions</label>
                                <input class="sa-input" type="text" id="payment_instructions" name="payment_instructions" value="<?php
echo htmlspecialchars($paymentInstructionsSetting); ?>" placeholder="Complete UPI payment and click I Paid...">
                            </div>
                        </div>

                        <div class="panel-action-row" style="justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" style="box-shadow:none;">Save Settings</button>
                        </div>
                    </div>
                </div>
            </form>

        </main>
    </div>

    <script>
        var gwCatalogTitles = {
            razorpay: 'Razorpay',
            cashfree: 'Cashfree',
            manual_upi: 'Manual UPI Payment'
        };

        function switchGwTab(gwKey) {
            document.querySelectorAll('.gw-tab-btn').forEach(function(btn) {
                btn.classList.toggle('active', btn.getAttribute('data-gw-tab') === gwKey);
            });
            document.querySelectorAll('.gw-panel').forEach(function(panel) {
                panel.classList.toggle('active', panel.id === 'gw-panel-' + gwKey);
            });
            var hidTab = document.getElementById('active_gw_tab');
            if (hidTab) hidTab.value = gwKey;
        }

        function getSelectedMode() {
            var checked = document.querySelector('input[name="gateway_mode"]:checked');
            return checked ? checked.value : 'single';
        }

        function getSelectedPrimary() {
            var checked = document.querySelector('input[name="active_payment_gateway"]:checked');
            return checked ? checked.value : 'cashfree';
        }

        function getSelectedSecondary() {
            var checked = document.querySelector('input[name="secondary_payment_gateway"]:checked');
            return checked ? checked.value : 'razorpay';
        }

        function syncGatewayStateUI() {
            var mode = getSelectedMode();
            var primary = getSelectedPrimary();
            var secondary = getSelectedSecondary();

            if (secondary === primary) {
                var alt = document.querySelector('input[name="secondary_payment_gateway"]:not([value="' + primary + '"])');
                if (alt) {
                    alt.disabled = false;
                    alt.checked = true;
                    secondary = alt.value;
                }
            }

            document.querySelectorAll('.mode-opt').forEach(function(opt) {
                opt.classList.toggle('active', opt.getAttribute('data-mode-opt') === mode);
            });
            var secWrap = document.getElementById('secondaryGatewaySection');
            var singleBar = document.getElementById('singleSwitchBar');
            if (secWrap) secWrap.classList.toggle('hidden', mode !== 'dual');
            if (singleBar) singleBar.classList.toggle('hidden', mode === 'dual');

            document.querySelectorAll('.gw-select-card[data-gw-card]').forEach(function(card) {
                var key = card.getAttribute('data-gw-card');
                var isPri = (key === primary);
                card.classList.toggle('is-selected', isPri);
                var stText = card.querySelector('.gw-primary-state-text');
                if (stText) stText.textContent = isPri ? 'Primary Active' : 'Standby';
            });

            document.querySelectorAll('.gw-select-card[data-gw2-card]').forEach(function(card) {
                var key = card.getAttribute('data-gw2-card');
                var radio = card.querySelector('input[name="secondary_payment_gateway"]');
                var isConflict = (key === primary);
                var isSec = (!isConflict && key === secondary);
                card.classList.toggle('is-conflict', isConflict);
                card.classList.toggle('is-secondary-selected', isSec);
                if (radio) radio.disabled = isConflict;
                var stText = card.querySelector('.gw-secondary-state-text');
                if (stText) stText.textContent = isConflict ? 'Selected as 1st' : (isSec ? '2nd Active' : 'Select as 2nd');
            });

            if (mode === 'dual') {
                document.querySelectorAll('.gw-enable-chk').forEach(function(chk) {
                    var k = chk.getAttribute('data-gw-enable');
                    chk.checked = (k === primary || k === secondary);
                });
            } else {
                var priChk = document.querySelector('.gw-enable-chk[data-gw-enable="' + primary + '"]');
                if (priChk) priChk.checked = true;
            }

            document.querySelectorAll('.gw-tab-btn').forEach(function(btn) {
                var key = btn.getAttribute('data-gw-tab');
                var roleEl = btn.querySelector('[data-tab-role]');
                var dotEl = btn.querySelector('[data-tab-dot]');
                var chk = document.querySelector('.gw-enable-chk[data-gw-enable="' + key + '"]');
                var isEn = chk ? chk.checked : false;
                var panelBar = document.querySelector('#gw-panel-' + key + ' .panel-compact-bar');

                if (panelBar) panelBar.classList.toggle('enabled', isEn);
                if (dotEl) dotEl.classList.toggle('on', isEn || key === primary || (mode === 'dual' && key === secondary));

                if (roleEl) {
                    roleEl.classList.remove('show-1st', 'show-2nd');
                    if (key === primary) {
                        roleEl.classList.add('show-1st');
                        roleEl.textContent = '1st';
                    } else if (mode === 'dual' && key === secondary) {
                        roleEl.classList.add('show-2nd');
                        roleEl.textContent = '2nd';
                    } else {
                        roleEl.textContent = '';
                    }
                }
            });

            var pTitle = gwCatalogTitles[primary] || primary;
            var sTitle = gwCatalogTitles[secondary] || secondary;

            var hdr = document.getElementById('headerActiveSummary');
            if (hdr) {
                hdr.innerHTML = '<span class="active-dot"></span> ' +
                    (mode === 'dual' ? ('Dual Active: ' + pTitle + ' + ' + sTitle) : ('Primary: ' + pTitle));
            }
            var ovMode = document.getElementById('ovModeText');
            var ovPri  = document.getElementById('ovPrimaryText');
            var ovSec  = document.getElementById('ovSecondaryText');
            var ovSecB = document.getElementById('ovSecondaryBadge');
            if (ovMode) ovMode.textContent = (mode === 'dual') ? 'Dual (2 Active)' : 'Single Gateway';
            if (ovPri)  ovPri.textContent = pTitle;
            if (ovSec)  ovSec.textContent = (mode === 'dual') ? sTitle : 'Disabled';
            if (ovSecB) {
                ovSecB.textContent = (mode === 'dual') ? 'Co-Active' : 'Single Mode';
                ovSecB.classList.toggle('neutral', mode !== 'dual');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.gw-tab-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    switchGwTab(btn.getAttribute('data-gw-tab'));
                });
            });

            document.querySelectorAll('input[name="gateway_mode"]').forEach(function(radio) {
                radio.addEventListener('change', syncGatewayStateUI);
            });

            document.querySelectorAll('input[name="active_payment_gateway"]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    syncGatewayStateUI();
                    if (radio.checked) switchGwTab(radio.value);
                });
            });

            document.querySelectorAll('input[name="secondary_payment_gateway"]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    syncGatewayStateUI();
                    if (radio.checked) switchGwTab(radio.value);
                });
            });

            document.querySelectorAll('.gw-enable-chk').forEach(function(chk) {
                chk.addEventListener('change', syncGatewayStateUI);
            });
        });

        function toggleSecretField(inputId, btn) {
            var el = document.getElementById(inputId);
            if (!el || !btn) return;
            var openIcon = btn.querySelector('.eye-open');
            var closedIcon = btn.querySelector('.eye-closed');
            if (el.type === 'password') {
                el.type = 'text';
                if (openIcon) openIcon.style.display = 'none';
                if (closedIcon) closedIcon.style.display = 'inline';
            } else {
                el.type = 'password';
                if (openIcon) openIcon.style.display = 'inline';
                if (closedIcon) closedIcon.style.display = 'none';
            }
        }

        function copyFieldValue(inputId, btn) {
            var el = document.getElementById(inputId);
            if (!el) return;
            navigator.clipboard.writeText(el.value);
            btn.textContent = 'Copied!';
            setTimeout(function() { btn.textContent = 'Copy'; }, 1500);
        }

        function runDiagTest(btnId, resId, endpoint, formData, idleLabel) {
            var btn = document.getElementById(btnId);
            var box = document.getElementById(resId);
            if (!btn || !box) return;

            var csrfEl = document.querySelector('#gwConfigForm input[name="csrf_token"]');
            if (csrfEl && !formData.has('csrf_token')) {
                formData.append('csrf_token', csrfEl.value);
            }

            btn.disabled = true;
            btn.textContent = 'Testing connection...';
            box.style.display = 'none';

            fetch(endpoint, { method: 'POST', body: formData })
                .then(function(r) {
                    return r.text().then(function(txt) {
                        try { return JSON.parse(txt); }
                        catch (e) { return { success: false, message: 'Unexpected server response (HTTP ' + r.status + ').' }; }
                    });
                })
                .then(function(data) {
                    btn.disabled = false;
                    btn.textContent = idleLabel;
                    box.style.display = 'block';
                    if (data && data.success) {
                        box.style.background = '#ECFDF5';
                        box.style.border = '1px solid #A7F3D0';
                        box.style.color = '#065F46';
                        var timing = data.response_time_ms ? ('<br><small>Response Time: ' + data.response_time_ms + ' ms (HTTP ' + (data.http_code || 200) + ')</small>') : '';
                        box.innerHTML = '<strong>Connection Successful</strong><br>' + (data.message || '') + timing;
                    } else {
                        box.style.background = '#FEF2F2';
                        box.style.border = '1px solid #FECACA';
                        box.style.color = '#991B1B';
                        box.innerHTML = '<strong>Connection Failed</strong><br>' + ((data && data.message) ? data.message : 'Unable to connect.');
                    }
                })
                .catch(function(err) {
                    btn.disabled = false;
                    btn.textContent = idleLabel;
                    box.style.display = 'block';
                    box.style.background = '#FEF2F2';
                    box.style.border = '1px solid #FECACA';
                    box.style.color = '#991B1B';
                    box.innerHTML = '<strong>Error Testing Connection</strong><br>' + (err && err.message ? err.message : 'Network error.');
                });
        }

        function testWebpressConnection() {
            var fd = new FormData();
            fd.append('url', document.getElementById('payment_gateway_url').value);
            fd.append('token', document.getElementById('payment_gateway_token').value);
            runDiagTest('btnTestWebpress', 'resTestWebpress', 'index.php?route=api/payment/test-connection', fd, 'Test WebPress Pay Connection');
        }

        function testRazorpayConnection() {
            var fd = new FormData();
            fd.append('key_id', document.getElementById('razorpay_key_id').value);
            fd.append('key_secret', document.getElementById('razorpay_key_secret').value);
            runDiagTest('btnTestRazorpay', 'resTestRazorpay', 'index.php?route=api/razorpay/test-connection', fd, 'Test Razorpay Connection');
        }

        function testCashfreeConnection() {
            var fd = new FormData();
            fd.append('client_id', document.getElementById('cashfree_client_id').value);
            fd.append('client_secret', document.getElementById('cashfree_client_secret').value);
            fd.append('env', document.getElementById('cashfree_env').value);
            runDiagTest('btnTestCashfree', 'resTestCashfree', 'index.php?route=api/cashfree/test-connection', fd, 'Test Cashfree Connection');
        }

        function testPayuConnection() {
            var fd = new FormData();
            fd.append('key', document.getElementById('payu_merchant_key').value);
            fd.append('salt', document.getElementById('payu_merchant_salt').value);
            fd.append('env', document.getElementById('payu_env').value);
            runDiagTest('btnTestPayu', 'resTestPayu', 'index.php?route=api/payu/test-connection', fd, 'Test PayU Connection');
        }

        function testPaypalConnection() {
            var fd = new FormData();
            fd.append('client_id', document.getElementById('paypal_client_id').value);
            fd.append('client_secret', document.getElementById('paypal_client_secret').value);
            fd.append('env', document.getElementById('paypal_env').value);
            runDiagTest('btnTestPaypal', 'resTestPaypal', 'index.php?route=api/paypal/test-connection', fd, 'Test PayPal Connection');
        }
    </script>
</body>
</html>
