<?php
/**
 * billing.php
 * Premium Billing and Subscription Management console for Business Owners.
 * Standardized with the ReviewFlow AI design system (Google Green theme & IBM Plex Sans).
 * Fully responsive for all devices with high-clarity UI/UX.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $paymentSettings;
$userId = $_SESSION['user']['id'];
$user = $db->getUserById($userId);

if (!$user) {
    redirect('/?route=login');
}

$success = '';
$error = '';

if (isset($_SESSION['billing_success'])) {
    $success = $_SESSION['billing_success'];
    unset($_SESSION['billing_success']);
}
if (isset($_SESSION['billing_error'])) {
    $error = $_SESSION['billing_error'];
    unset($_SESSION['billing_error']);
}

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'select_plan') {
    $selectedPlan = trim($_POST['plan'] ?? '');
    if (PaymentController::proKey($selectedPlan)) {
        redirect('/?route=business/onboard&plan=' . urlencode($selectedPlan));
    } else { $error = "Invalid plan selected."; }
}

// Subscription calculations
$expiryDateStr = 'No expiration';
$daysRemaining = null;
$isExpired = false;
if (!empty($user['plan_expires_at'])) {
    $expiryTime = strtotime($user['plan_expires_at']);
    $expiryDateStr = date('M d, Y', $expiryTime);
    $timeDiff = $expiryTime - time();
    if ($timeDiff < 0) { $isExpired = true; $daysRemaining = 0; }
    else { $daysRemaining = (int)ceil($timeDiff / 86400); }
}
$currentPlan = $user['payment_plan'] ?? 'Free Trial';
$planStatus = $user['plan_status'] ?? 'active';
if ($isExpired) { $planStatus = 'expired'; }

$pendingUpgrade = $db ? $db->getUserPendingUpgradeRequest($userId) : null;
$pendingPlanName = $pendingUpgrade ? $pendingUpgrade['requested_plan'] : null;

$userPayments = [];
if ($db && method_exists($db, 'getUserPayments')) {
    try { $userPayments = $db->getUserPayments($userId, 15); } catch (Exception $e) {}
}


$waNumber = $db ? $db->getAppSetting('whatsapp_support_number', '') : '';
$waNumber = preg_replace('/[^0-9]/', '', $waNumber);
$isProCurrent = in_array($currentPlan, ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Pro_Lifetime']);
$isLifetimeCurrent = in_array($currentPlan, ['Standard_Lifetime', 'Pro_Lifetime', 'Lifetime']);
$paymentRequired = AuthController::requiresInitialPayment($user);
$isTrialUser = in_array($currentPlan, ['Free Trial', 'Free Plan', 'trial', '']);
if ($paymentRequired) {
    $planStatus = 'inactive';
    $expiryDateStr = '—';
    $daysRemaining = null;
}
$displayPlan = $paymentRequired ? 'Awaiting payment' : ($isTrialUser ? 'Complimentary access' : $currentPlan);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing &amp; Subscription | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --emerald-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);

            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-200: #FDE68A;
            --amber-400: #FBBC05;
            --amber-500: #F59E0B;
            --amber-600: #D97706;
            --amber-700: #B45309;
            --amber-800: #92400E;
            --amber-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);

            --purple-50: var(--rx-cloud-white);
            --purple-100: var(--rx-cloud-white);
            --purple-200: var(--rx-ice-blue);
            --purple-500: var(--rx-steel-blue);
            --purple-600: var(--rx-steel-blue);
            --purple-700: var(--rx-deep-blue);
            --purple-gradient: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-deep-blue) 100%);

            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;

            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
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

            --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.08);
            --shadow-lg: 0 10px 30px rgba(15, 23, 42, 0.1);

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --radius-full: 999px;

            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 13.5px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 1.35rem 1.85rem 3rem;
            width: 100%;
            max-width: 1360px;
            margin: 0 auto;
            overflow-x: hidden;
        }

        @media (max-width: 1024px) {
            .main-content { padding: 1.15rem 1.15rem 2.5rem; }
        }

        @media (max-width: 900px) {
            .main-content {
                margin-top: 56px !important;
                padding: 0.95rem 0.85rem 5rem !important;
            }
        }

        /* ── Page Header ── */
        .page-header {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .header-icon {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-md);
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.25);
            color: var(--rx-white);
            font-size: 1.05rem;
        }

        .header-text h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-text span {
            font-size: 0.8rem;
            color: var(--gray-500);
            font-weight: 500;
            display: block;
            margin-top: 0.1rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            border-radius: var(--radius-full);
            padding: 0.32rem 0.8rem;
            font-size: 0.74rem;
            font-weight: 700;
        }

        .status-pill .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
        }

        .status-active {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            color: var(--green-700);
        }

        .status-active .dot {
            background: var(--green-500);
            box-shadow: 0 0 0 2px rgba(52, 168, 83, 0.2);
            animation: pulseDot 2s infinite;
        }

        .status-expiring {
            background: var(--amber-50);
            border: 1px solid var(--amber-200);
            color: var(--amber-700);
        }

        .status-expiring .dot {
            background: var(--amber-500);
            box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
            animation: pulseDot 1.8s infinite;
        }

        .status-expired {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            color: var(--red-600);
        }

        .status-expired .dot {
            background: var(--red-500);
        }

        @keyframes pulseDot {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }

        /* ── Alerts ── */
        .alert {
            padding: 0.8rem 1.1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .alert-success {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            color: var(--green-800);
        }

        .alert-danger {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-left: 4px solid var(--red-500);
            color: var(--red-600);
        }

        /* ── Pending Upgrade Banner ── */
        .pending-banner {
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            border: 1px solid #FDE68A;
            border-left: 4px solid #F59E0B;
            border-radius: var(--radius-md);
            padding: 0.85rem 1.15rem;
            margin-bottom: 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.08);
        }

        .pending-left { display: flex; align-items: center; gap: 0.75rem; }

        .pending-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #D97706;
            font-size: 0.95rem;
        }

        .pending-text h4 { font-size: 0.86rem; font-weight: 800; color: #92400E; }
        .pending-text p { font-size: 0.76rem; color: #B45309; margin-top: 0.08rem; }
        .pending-actions { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }

        .btn-pending {
            padding: 0.45rem 0.85rem;
            background: var(--rx-white);
            color: #B45309;
            border: 1px solid #FDE68A;
            border-radius: var(--radius-sm);
            font-size: 0.76rem;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .btn-pending:hover { background: #FEF3C7; color: #92400E; }

        /* ── Expired Callout ── */
        .expired-callout {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-radius: var(--radius-md);
            padding: 0.75rem 1.1rem;
            margin-bottom: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            flex-wrap: wrap;
        }

        .expired-callout-text {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            color: var(--red-700);
            font-size: 0.8rem;
            font-weight: 600;
        }

        .btn-renew-now {
            padding: 0.4rem 0.85rem;
            background: var(--red-600);
            color: var(--rx-white);
            border-radius: var(--radius-sm);
            font-size: 0.74rem;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
        }

        .btn-renew-now:hover { background: var(--red-700); }

        /* ── COMPACT CURRENT PLAN SECTION (Reduced Height, Premium UI/UX) ── */
        .sub-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.75rem 1.15rem;
            margin-bottom: 1.15rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--green-500);
        }

        .sub-card.expired { border-left-color: var(--red-500); }
        .sub-card.trial { border-left-color: var(--amber-500); }
        .sub-card.pro { border-left-color: var(--rx-deep-blue); }

        .sub-left {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
            min-width: 200px;
        }

        .sub-badge-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .sub-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border-radius: var(--radius-full);
            padding: 0.16rem 0.55rem;
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .sub-badge.trial {
            background: var(--amber-50);
            color: #92400E;
            border: 1px solid var(--amber-200);
        }

        .sub-badge.paid {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }

        .sub-badge.pro {
            background: var(--green-100);
            color: var(--green-800);
            border: 1px solid var(--green-300);
        }

        .sub-badge.expired {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid var(--red-200);
        }

        .sub-meta-inline {
            font-size: 0.74rem;
            color: var(--gray-500);
        }

        .sub-meta-inline strong {
            color: var(--gray-700);
        }

        .sub-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            line-height: 1.2;
        }

        .sub-right-stats {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .sub-chip {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.38rem 0.75rem;
            display: flex;
            flex-direction: column;
            min-width: 90px;
        }

        .sub-chip-label {
            font-size: 0.62rem;
            font-weight: 700;
            color: var(--gray-400);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .sub-chip-val {
            font-size: 0.84rem;
            font-weight: 800;
            color: var(--gray-900);
            white-space: nowrap;
            margin-top: 0.08rem;
        }

        @media (max-width: 768px) {
            .sub-card {
                flex-direction: column;
                align-items: stretch;
                padding: 0.75rem 0.95rem;
                gap: 0.65rem;
            }
            .sub-right-stats {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 0.4rem;
                width: 100%;
            }
            .sub-chip {
                min-width: auto;
                padding: 0.32rem 0.45rem;
                text-align: center;
                align-items: center;
            }
            .sub-chip-val { font-size: 0.78rem; }
        }

        /* ── SECTION HEADING ── */
        .section-heading {
            text-align: center;
            margin-bottom: 1.15rem;
        }

        .section-pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
            padding: 0.28rem 0.85rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 0.65rem;
            box-shadow: 0 1px 3px rgba(22, 163, 74, 0.08);
        }

        .section-pill-badge i {
            color: var(--rx-deep-blue);
        }

        .section-heading h2 {
            font-size: 1.65rem;
            font-weight: 900;
            color: var(--gray-900);
            letter-spacing: -0.03em;
            line-height: 1.25;
        }

        .section-heading p {
            font-size: 0.88rem;
            color: var(--gray-500);
            margin-top: 0.35rem;
            max-width: 680px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.5;
        }

        /* ── IMPROVED TOGGLE BUTTON UI/UX (3-Tab Segmented Switcher on Mobile & Desktop) ── */
        .toggle-wrap {
            display: flex;
            justify-content: center;
            margin: 0.85rem auto 1.6rem;
            width: 100%;
            max-width: 820px;
            padding: 0 0.5rem;
            position: relative;
            z-index: 2;
            clear: both;
        }

        .toggle-segmented {
            background: var(--gray-100);
            border: 1.5px solid var(--gray-300);
            padding: 4px;
            border-radius: var(--radius-full);
            display: flex;
            width: 100%;
            gap: 4px;
            box-shadow: inset 0 1px 3px rgba(15, 23, 42, 0.06);
            position: relative;
        }

        .tab-btn {
            border: none;
            background: transparent;
            padding: 0.6rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--gray-600);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: var(--transition);
            font-family: inherit;
            flex: 1 1 0;
            min-width: 0;
            white-space: nowrap;
            min-height: 40px;
            -webkit-tap-highlight-color: transparent;
            position: relative;
            box-sizing: border-box;
        }

        .tab-btn-title {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }

        .tab-btn:hover:not(.active) {
            color: var(--gray-900);
            background: rgba(255, 255, 255, 0.55);
        }

        .tab-btn:active {
            transform: scale(0.99);
        }

        .tab-btn.active {
            background: var(--white);
            color: var(--gray-900);
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1), 0 1px 2px rgba(15, 23, 42, 0.06);
        }

        .tab-btn.active.pro-tab {
            background: var(--emerald-gradient);
            color: var(--rx-white);
            box-shadow: 0 3px 12px rgba(22, 163, 74, 0.3);
        }

        .tab-btn.active.multi-tab {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white);
            box-shadow: 0 3px 12px rgba(22, 163, 74, 0.3);
        }

        .tab-btn .badge-pill {
            font-size: 0.65rem;
            padding: 0.16rem 0.5rem;
            border-radius: var(--radius-full);
            font-weight: 800;
            background: rgba(0, 0, 0, 0.06);
            color: var(--gray-600);
            transition: var(--transition);
            flex-shrink: 0;
        }

        .tab-btn.active:not(.pro-tab):not(.multi-tab) .badge-pill {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }

        .tab-btn.active.pro-tab .badge-pill,
        .tab-btn.active.multi-tab .badge-pill {
            background: rgba(255, 255, 255, 0.25);
            color: var(--rx-white);
        }

        @media (max-width: 860px) {
            .toggle-wrap {
                margin: 0.65rem auto 1.35rem;
                padding: 0;
                max-width: 100%;
            }
            .toggle-segmented {
                flex-direction: column;
                border-radius: 16px;
                padding: 6px;
                gap: 6px;
            }
            .tab-btn {
                width: 100%;
                min-height: 44px;
                border-radius: 12px;
                padding: 0.65rem 0.85rem;
                justify-content: space-between;
            }
            .tab-btn-title {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
            }
        }

        /* ── Plans Grid (Widened & Premium Modern Layout) ── */
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.35rem;
            max-width: 1200px;
            margin: 0 auto 2.5rem;
            width: 100%;
            align-items: stretch;
        }

        .tab-hidden { display: none !important; }

        @keyframes gridFade {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .tab-active-grid {
            animation: gridFade 0.25s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }

        /* ── Plan Card (Equal Consistent Height Across All Plans) ── */
        .plan-card {
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            border-radius: 18px;
            padding: 1.6rem 1.45rem;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
            height: 100%;
            min-height: 520px;
            box-sizing: border-box;
        }

        .plan-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px -8px rgba(15, 23, 42, 0.12);
            border-color: var(--gray-300);
        }

        .plan-card.highlighted {
            border: 2px solid var(--green-500);
            box-shadow: 0 8px 24px rgba(52, 168, 83, 0.12);
        }

        .plan-card.pro-highlighted {
            border: 2px solid var(--rx-deep-blue);
            box-shadow: 0 10px 28px rgba(22, 163, 74, 0.15);
        }

        /* ── Free Trial Plan Theme ── */
        .plan-card.plan-trial {
            border: 1.5px solid var(--rx-soft-blue);
            background: radial-gradient(circle at 100% 0%, rgba(34, 197, 94, 0.05), transparent 35%), var(--white);
        }
        .plan-card.plan-trial:hover {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 12px 28px rgba(34, 197, 94, 0.14);
        }

        /* ── Highlighted Pro Plan Card (Consistent Height with Premium Accent) ── */
        .plan-card.plan-pro-card {
            border-width: 2.5px;
            height: 100%;
            min-height: 520px;
            padding: 1.6rem 1.45rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 14px 34px -4px rgba(22, 163, 74, 0.18), 0 4px 12px -2px rgba(15, 23, 42, 0.05);
        }

        .plan-card.plan-pro-card.plan-monthly {
            border-color: #EA580C;
            box-shadow: 0 14px 34px -4px rgba(234, 88, 12, 0.18), 0 4px 12px -2px rgba(15, 23, 42, 0.05);
        }

        .plan-card.plan-pro-card.plan-yearly {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 14px 34px -4px rgba(22, 163, 74, 0.2), 0 4px 12px -2px rgba(15, 23, 42, 0.05);
        }

        .plan-card.plan-pro-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 42px -6px rgba(22, 163, 74, 0.25);
        }

        .plan-card.plan-pro-card.plan-monthly:hover {
            box-shadow: 0 20px 42px -6px rgba(234, 88, 12, 0.25);
        }

        /* ── Orange Plan Theme for Monthly ── */
        .plan-card.plan-monthly {
            border: 1.5px solid #FDBA74;
            background: radial-gradient(circle at 100% 0%, rgba(249, 115, 22, 0.05), transparent 35%), var(--white);
        }
        .plan-card.plan-monthly:hover {
            border-color: #FB923C;
            box-shadow: 0 10px 26px rgba(234, 88, 12, 0.14);
        }
        .plan-card.plan-monthly.highlighted {
            border: 2px solid #EA580C;
            box-shadow: 0 10px 28px rgba(234, 88, 12, 0.2);
        }

        /* ── Green Plan Theme for Yearly & Other Plans ── */
        .plan-card.plan-yearly {
            border: 1.5px solid var(--rx-soft-blue);
            background: radial-gradient(circle at 100% 0%, rgba(34, 197, 94, 0.06), transparent 35%), var(--white);
        }
        .plan-card.plan-yearly:hover {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 10px 26px rgba(34, 197, 94, 0.14);
        }
        .plan-card.plan-yearly.highlighted,
        .plan-card.plan-yearly.pro-highlighted {
            border: 2px solid var(--rx-deep-blue);
            box-shadow: 0 10px 28px rgba(22, 163, 74, 0.2);
        }

        .plan-tag {
            position: absolute;
            top: -11px;
            left: 50%;
            transform: translateX(-50%);
            padding: 0.22rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.65rem;
            font-weight: 800;
            color: var(--rx-white);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .plan-tag.green { background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%); }
        .plan-tag.orange { background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); box-shadow: 0 3px 10px rgba(234, 88, 12, 0.28); }
        .plan-tag.amber { background: var(--amber-gradient); }
        .plan-tag.emerald { background: var(--emerald-gradient); }
        .plan-tag.purple { background: var(--purple-gradient); }

        .plan-header {
            margin-bottom: 0.65rem;
            min-height: 72px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        .plan-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            line-height: 1.25;
        }

        .plan-desc {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin-top: 0.2rem;
            line-height: 1.4;
        }

        /* ── Price Section (Discount clearly on the right on desktop) ── */
        .plan-price-wrap {
            padding: 0.65rem 0;
            border-top: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
            margin-bottom: 0.75rem;
            min-height: 76px;
            display: flex;
            align-items: center;
        }

        .plan-price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            width: 100%;
            min-height: 44px;
        }

        .plan-price {
            display: flex;
            align-items: baseline;
            gap: 0.2rem;
        }

        .plan-currency {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--gray-700);
        }

        .plan-amount {
            font-size: 1.95rem;
            font-weight: 900;
            color: var(--gray-900);
            line-height: 1;
            letter-spacing: -0.03em;
        }

        .plan-period {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--gray-500);
        }

        /* Right-side Discount / Savings Badge */
        .plan-savings-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            text-align: right;
            flex-shrink: 0;
        }

        .savings-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            background: var(--amber-50);
            color: #92400E;
            border: 1px solid var(--amber-200);
            padding: 0.2rem 0.55rem;
            border-radius: var(--radius-full);
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }

        .savings-tag.green {
            background: var(--green-50);
            color: var(--green-800);
            border-color: var(--green-200);
        }

        .savings-tag.orange {
            background: #FFF7ED;
            color: #C2410C;
            border-color: #FFEDD5;
        }

        .savings-tag.purple {
            background: var(--purple-50);
            color: var(--rx-deep-blue);
            border-color: var(--purple-200);
        }

        .savings-sub {
            font-size: 0.67rem;
            font-weight: 600;
            color: var(--gray-500);
            margin-top: 0.15rem;
            white-space: nowrap;
        }

        /* ── IMPROVED PLAN-KEY-CALLOUT (Professional & Clear Manual Mode Point) ── */
        .plan-key-callout {
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.4rem 0.65rem;
            border-radius: var(--radius-sm);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            line-height: 1.35;
        }

        .plan-key-callout.excluded {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        .plan-key-callout.excluded i {
            color: #DC2626;
            font-size: 0.8rem;
        }

        .plan-key-callout.included {
            background: var(--green-50);
            color: var(--green-800);
            border: 1px solid var(--green-200);
        }

        .plan-key-callout.multi {
            background: var(--purple-50);
            color: var(--purple-700);
            border: 1px solid var(--purple-200);
        }

        /* ── Structured Included & Excluded Plan Sections ── */
        .plan-feature-section {
            margin-bottom: 0.85rem;
        }

        .plan-feature-section.main-features {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .plan-feature-section.excluded-section {
            margin-top: auto;
            margin-bottom: 0.85rem;
        }

        .plan-cta-wrap {
            margin-top: auto;
            padding-top: 0.75rem;
        }

        .plan-section-label {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.45rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .plan-section-label.excluded-label {
            color: var(--gray-500);
        }

        .plan-features-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            margin: 0;
            padding: 0;
        }

        .plan-feature-row {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            font-size: 0.79rem;
            line-height: 1.4;
            color: var(--gray-700);
            padding: 0.38rem 0.45rem;
            border-radius: 6px;
            transition: all 0.15s ease;
            border: 1px solid transparent;
            min-height: 48px;
            box-sizing: border-box;
        }

        .plan-feature-row.feature-available:hover {
            background: var(--gray-50);
        }

        .plan-feature-row.feature-pro-flagship {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
        }

        .plan-feature-row.feature-pro-flagship .plan-feat-text strong {
            color: var(--rx-deep-blue);
        }

        .plan-feature-row.feature-unavailable {
            background: var(--rx-cloud-white);
            border: 1px dashed var(--rx-ice-blue);
            opacity: 0.72;
        }

        .plan-feature-row.feature-unavailable .plan-feat-text strong {
            color: var(--gray-500);
            font-weight: 600;
        }

        .plan-feature-row.feature-unavailable .plan-feat-text span {
            color: var(--gray-400);
        }

        .plan-feat-icon {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
            font-size: 0.65rem;
            font-weight: 900;
        }

        .plan-feat-icon.feat-yes {
            background: var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }

        .plan-feat-icon.feat-yes.feat-pro {
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            border: 1px solid var(--rx-deep-blue);
            box-shadow: 0 2px 6px rgba(22, 163, 74, 0.25);
        }

        .plan-feat-icon.feat-no {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        .plan-feat-icon.feat-purple {
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }

        .plan-feat-text {
            flex: 1;
        }

        .plan-feat-text strong {
            color: var(--gray-900);
            font-weight: 700;
            display: block;
            line-height: 1.3;
        }

        .plan-feat-text span {
            color: var(--gray-500);
            font-size: 0.72rem;
            display: block;
            margin-top: 0.08rem;
            line-height: 1.35;
        }

        /* ── Multi-Business Summary Box in Info Column ── */
        .multi-info-summary-box {
            background: var(--rx-cloud-white);
            border: 1.5px solid var(--rx-ice-blue);
            border-radius: var(--radius-sm);
            padding: 0.65rem 0.75rem;
            margin-bottom: 0.85rem;
        }

        .multi-summary-title {
            font-size: 0.74rem;
            font-weight: 800;
            color: var(--rx-deep-blue);
            margin-bottom: 0.45rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .multi-tier-pill-list {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .multi-tier-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.74rem;
            padding: 0.28rem 0.5rem;
            background: var(--rx-white);
            border-radius: 5px;
            border: 1px solid var(--rx-ice-blue);
        }

        .multi-tier-pill .tier-name {
            font-weight: 700;
            color: var(--rx-deep-blue);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .multi-tier-pill .tier-cost {
            font-weight: 800;
            color: var(--rx-deep-blue);
        }

        .multi-tier-pill .tier-cost small {
            font-weight: 600;
            color: var(--gray-500);
        }

        .btn-purple {
            background: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white) !important;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.25);
            border: 1px solid var(--rx-steel-blue);
        }

        .btn-purple:hover {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            box-shadow: 0 6px 16px rgba(124, 58, 237, 0.35);
            transform: translateY(-1px);
        }

        /* ── Bring Your Own API Key Callout Note ── */
        .byo-api-note {
            background: var(--rx-cloud-white);
            border: 1.5px dashed var(--rx-ice-blue);
            border-radius: var(--radius-sm);
            padding: 0.75rem 0.85rem;
            margin: 0.85rem 0.5rem 0.5rem;
            font-size: 0.75rem;
            line-height: 1.45;
            box-sizing: border-box;
        }

        .byo-api-note .byo-api-title {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--rx-deep-blue);
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .byo-api-note p {
            margin: 0;
            color: var(--rx-deep-blue);
            font-size: 0.73rem;
            line-height: 1.4;
        }

        .byo-api-note strong {
            color: var(--rx-deep-blue);
            font-weight: 700;
        }

        /* ── Modern Segmented Capsule Toggle Strip (plan-guide-strip - As Image) ── */
        .plan-guide-strip-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1.25rem auto 2.25rem;
            padding: 0 1rem;
            width: 100%;
        }

        .plan-guide-strip {
            display: inline-flex;
            align-items: center;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 9999px;
            padding: 5px 6px;
            position: relative;
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04);
            user-select: none;
            gap: 6px;
            max-width: 100%;
        }

        .plan-guide-card {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.58rem 1.45rem;
            border-radius: 9999px;
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--rx-deep-blue);
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 600;
            line-height: 1.25;
            text-decoration: none;
            white-space: nowrap;
            outline: none;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }

        .plan-guide-card:hover:not(.active-guide) {
            color: var(--rx-navy);
            background: rgba(255, 255, 255, 0.45);
        }

        .plan-guide-card:focus-visible {
            box-shadow: 0 0 0 2px var(--rx-deep-blue);
        }

        .plan-guide-card.active-guide {
            background: var(--rx-white);
            color: var(--rx-navy);
            font-weight: 700;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .tab-title-text {
            font-weight: 700;
            letter-spacing: -0.01em;
            color: inherit;
        }

        .plan-guide-card:not(.active-guide) .tab-title-text {
            font-weight: 600;
        }

        .tab-sub-text {
            font-weight: 400;
            font-size: 0.8rem;
            color: var(--rx-text-secondary);
            letter-spacing: 0;
            margin-left: 0.15rem;
        }

        .plan-guide-card.active-guide .tab-sub-text {
            color: var(--rx-text-secondary);
        }

        /* Mint Badge for Quarterly (-10%) */
        .tab-badge-mint {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.16rem 0.55rem;
            border-radius: 9999px;
            line-height: 1.2;
            letter-spacing: 0.01em;
            margin-left: 0.2rem;
            transition: transform 0.2s ease;
        }

        .plan-guide-card:hover .tab-badge-mint {
            transform: scale(1.05);
        }

        /* Solid Green Badge for Annual (Save 25%) */
        .tab-badge-solid {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.16rem 0.58rem;
            border-radius: 9999px;
            line-height: 1.2;
            letter-spacing: -0.01em;
            margin-left: 0.2rem;
            transition: transform 0.2s ease;
        }

        .plan-guide-card:hover .tab-badge-solid {
            transform: scale(1.05);
        }

        /* ── Responsive Plan Guide Strip ── */
        @media (max-width: 640px) {
            .plan-guide-strip-wrap {
                margin: 1.15rem auto 1.85rem;
                padding: 0 0.5rem;
            }
            .plan-guide-strip {
                width: 100%;
                max-width: 480px;
                display: flex;
                justify-content: space-between;
                padding: 4px;
                border-radius: 999px;
            }
            .plan-guide-card {
                flex: 1;
                justify-content: center;
                padding: 0.55rem 0.65rem;
                font-size: 0.86rem;
                gap: 0.35rem;
            }
            .tab-sub-text {
                font-size: 0.75rem;
            }
            .tab-badge-mint, .tab-badge-solid {
                font-size: 0.66rem;
                padding: 0.12rem 0.42rem;
            }
        }

        @media (max-width: 420px) {
            .plan-guide-card {
                padding: 0.5rem 0.45rem;
                font-size: 0.8rem;
                gap: 0.25rem;
            }
            .tab-sub-text {
                display: none; /* Hide (Standard) on very small phone screens to keep 1-row layout */
            }
            .tab-badge-mint, .tab-badge-solid {
                font-size: 0.62rem;
                padding: 0.1rem 0.36rem;
            }
        }

        /* ── Plan Difference Callout Banner (Compare at a glance) ── */
        .plan-diff-banner {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.65rem;
            border-radius: var(--radius-sm);
            font-size: 0.74rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            line-height: 1.35;
        }

        .plan-diff-banner.standard {
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FFEDD5;
        }

        .plan-diff-banner.pro {
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }

        .plan-diff-banner.multi {
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }

        /* ── View More Button for Multi-Business Plan ── */
        .btn-view-more-agency {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            width: 100%;
            margin-top: 0.5rem;
            padding: 0.52rem 0.75rem;
            border-radius: var(--radius-sm);
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1.5px solid var(--rx-ice-blue);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.76rem;
            transition: var(--transition);
        }

        .btn-view-more-agency:hover {
            background: var(--rx-ice-blue);
            border-color: var(--rx-soft-blue);
            color: var(--rx-deep-blue);
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(22, 163, 74, 0.12);
        }



        .plan-features {
            list-style: none;
            margin-bottom: 1.15rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .plan-feature {
            display: grid;
            grid-template-columns: 18px 1fr;
            gap: 0.5rem;
            align-items: start;
            padding: 0.3rem 0.35rem;
            border-radius: 5px;
            font-size: 0.8rem;
            color: var(--gray-700);
            line-height: 1.4;
        }

        .plan-feature:hover { background: var(--gray-50); }

        .plan-feature.feature-highlight {
            background: var(--green-50);
            border: 1px solid var(--green-200);
        }

        .plan-feature.feature-highlight span:last-child {
            color: var(--green-800);
            font-weight: 700;
        }

        .feat-check {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            flex-shrink: 0;
            margin-top: 1px;
            font-size: 0.62rem;
            font-weight: 900;
        }

        .feat-check.on { background: var(--green-100); color: var(--green-700); }
        .feat-check.bolt { background: var(--rx-deep-blue); color: var(--rx-white); }

        /* ── Action Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.65rem 1.15rem;
            font-size: 0.82rem;
            font-weight: 800;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: var(--transition);
            border: none;
            font-family: inherit;
            width: 100%;
            min-height: 42px;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.22);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 16px rgba(52, 168, 83, 0.35);
            transform: translateY(-1px);
        }

        .btn-amber {
            background: var(--amber-gradient);
            color: var(--rx-white);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.22);
        }

        .btn-amber:hover {
            box-shadow: 0 6px 16px rgba(245, 158, 11, 0.35);
            transform: translateY(-1px);
        }

        .btn-emerald {
            background: var(--emerald-gradient);
            color: var(--rx-white);
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.22);
        }

        .btn-emerald:hover {
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.35);
            transform: translateY(-1px);
        }

        .btn-orange {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: var(--rx-white) !important;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
            border: 1px solid #EA580C;
        }

        .btn-orange:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            box-shadow: 0 6px 16px rgba(234, 88, 12, 0.35);
            transform: translateY(-1px);
        }

        .btn-whatsapp {
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.22);
        }

        .btn-whatsapp:hover {
            background: var(--rx-deep-blue);
            transform: translateY(-1px);
        }

        .btn-current {
            background: var(--green-50);
            color: var(--green-700);
            border: 1.5px solid var(--green-300);
            cursor: default;
        }

        .plan-cta-note {
            font-size: 0.71rem;
            color: var(--gray-500);
            text-align: center;
            margin-bottom: 0.4rem;
            font-weight: 600;
        }

        .plan-cta-note.amber { color: #B45309; }
        .plan-cta-note.green { color: var(--green-700); }
        .plan-cta-note.purple { color: var(--rx-deep-blue); }

        /* ── TRUST & VALUE STRIP (Located Below Plans Grid) ── */
        .trust-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-bottom: 2rem;
        }

        .trust-item {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.75rem 0.95rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-xs);
            transition: var(--transition);
        }

        .trust-item:hover {
            box-shadow: var(--shadow-sm);
            border-color: var(--gray-300);
            transform: translateY(-1px);
        }

        .trust-icon {
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        .trust-icon.green {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }

        .trust-icon.blue {
            background: var(--blue-50);
            color: var(--blue-600);
            border: 1px solid var(--blue-100);
        }

        .trust-icon.amber {
            background: var(--amber-50);
            color: var(--amber-700);
            border: 1px solid var(--amber-200);
        }

        .trust-icon.purple {
            background: var(--purple-50);
            color: var(--purple-600);
            border: 1px solid var(--purple-100);
        }

        .trust-text strong {
            display: block;
            color: var(--gray-900);
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .trust-text small {
            display: block;
            color: var(--gray-500);
            font-size: 0.7rem;
            margin-top: 0.08rem;
        }

        /* ── Payment History ── */
        .history-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.85rem;
        }

        .history-header {
            padding: 1.1rem 1.35rem;
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .history-header h3 {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--gray-900);
        }

        .history-header p {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin-top: 0.1rem;
        }

        .history-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            text-align: left;
            min-width: 660px;
        }

        .history-table th {
            padding: 0.75rem 1.15rem;
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-500);
            background: var(--gray-50);
            border-bottom: 1px solid var(--gray-200);
            white-space: nowrap;
        }

        .history-table td {
            padding: 0.8rem 1.15rem;
            border-bottom: 1px solid var(--gray-100);
            color: var(--gray-600);
            white-space: nowrap;
        }

        .history-table tbody tr:hover td { background: var(--gray-50); }
        .history-table tbody tr:last-child td { border-bottom: none; }

        .tx-badge {
            font-size: 0.67rem;
            font-weight: 800;
            padding: 0.18rem 0.5rem;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .tx-completed {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }

        .tx-pending {
            background: var(--amber-50);
            color: var(--amber-700);
            border: 1px solid var(--amber-200);
        }

        .tx-failed {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid var(--red-200);
        }

        .empty-history {
            text-align: center;
            padding: 2.75rem 1.5rem;
            color: var(--gray-400);
        }

        .empty-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.75rem;
            font-size: 1.25rem;
            color: var(--gray-500);
        }

        .empty-history strong {
            display: block;
            font-weight: 800;
            font-size: 0.9rem;
            color: var(--gray-700);
            margin-bottom: 0.15rem;
        }

        .empty-history p { font-size: 0.76rem; color: var(--gray-500); }

        /* ── Support Card ── */
        .support-card {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-white) 60%, var(--rx-cloud-white) 100%);
            border: 1.5px solid var(--green-200);
            border-radius: var(--radius-md);
            padding: 1.15rem 1.35rem;
            margin-bottom: 1.85rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.15rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .support-left { display: flex; align-items: center; gap: 0.8rem; }

        .support-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.28);
        }

        .support-text h4 { font-size: 0.92rem; font-weight: 800; color: var(--gray-900); }
        .support-text p { font-size: 0.76rem; color: var(--gray-600); margin-top: 0.08rem; }

        .btn-support-wa {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            padding: 0.58rem 1.15rem;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            font-weight: 800;
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
            box-shadow: 0 3px 10px rgba(37, 211, 102, 0.25);
        }

        .btn-support-wa:hover {
            background: var(--rx-deep-blue);
            transform: translateY(-1px);
        }

        /* ── Responsive Adjustments ── */
        @media (max-width: 1024px) {
            .plans-grid {
                grid-template-columns: 1fr;
                max-width: 520px;
                margin-left: auto;
                margin-right: auto;
            }
            .plan-card.plan-pro-card {
                min-height: auto;
                padding-top: 1.6rem;
                padding-bottom: 1.6rem;
            }
            .trust-strip { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .trust-strip { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 640px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .header-actions { width: 100%; justify-content: space-between; }
            .pending-banner { flex-direction: column; align-items: flex-start; }
            .pending-actions { width: 100%; }
            .btn-pending { width: 100%; justify-content: center; }
            .plans-grid { grid-template-columns: 1fr; }
            .plan-card.agency-card { grid-column: auto; }
            .trust-strip { grid-template-columns: 1fr; }
            .support-card { flex-direction: column; align-items: flex-start; }
            .btn-support-wa { width: 100%; justify-content: center; }
        }

        /* Animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-in { animation: fadeUp 0.35s ease both; }
        .d1 { animation-delay: 0.05s; }
        .d2 { animation-delay: 0.1s; }
        .d3 { animation-delay: 0.15s; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- ═══════ PAGE HEADER ═══════ -->
        <div class="page-header animate-in">
            <div class="header-left">
                <div class="header-icon"><i class="fa-solid fa-credit-card"></i></div>
                <div class="header-text">
                    <h1>Billing &amp; Subscription</h1>
                    <span>Manage your active membership, renewals, invoice history &amp; AI feature tiers</span>
                </div>
            </div>
            <div class="header-actions">
                <?php if ($paymentRequired): ?>
                    <span class="status-pill status-expiring"><span class="dot"></span>Payment required</span>
                <?php elseif ($planStatus === 'active'): ?>
                    <?php if ($daysRemaining !== null && $daysRemaining <= 3): ?>
                        <span class="status-pill status-expiring"><span class="dot"></span>Expiring in <?php echo $daysRemaining; ?> <?php echo $daysRemaining === 1 ? 'Day' : 'Days'; ?></span>
                    <?php else: ?>
                        <span class="status-pill status-active"><span class="dot"></span>Active Subscription</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="status-pill status-expired"><span class="dot"></span>Subscription Expired</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══════ ALERTS ═══════ -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success animate-in">
                <i class="fa-solid fa-circle-check" style="font-size:1rem;"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger animate-in">
                <i class="fa-solid fa-circle-exclamation" style="font-size:1rem;"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- ═══════ EXPIRED CALLOUT (If Expired) ═══════ -->
        <?php if ($planStatus === 'expired'): ?>
            <div class="expired-callout animate-in">
                <div class="expired-callout-text">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size:1.1rem;"></i>
                    <span>Your subscription has expired. Review collection and dashboard automation are paused. Choose a plan below to reactivate instantly.</span>
                </div>
                <a href="#choose-plan" class="btn-renew-now">Reactivate Plan Below &darr;</a>
            </div>
        <?php endif; ?>

        <!-- ═══════ PENDING UPGRADE BANNER ═══════ -->
        <?php if (!empty($pendingPlanName)): ?>
            <div class="pending-banner animate-in">
                <div class="pending-left">
                    <div class="pending-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="pending-text">
                        <h4>Payment Verification in Progress</h4>
                        <p>You selected <strong><?php echo htmlspecialchars($pendingPlanName); ?></strong>. We are verifying your transaction UTR reference.</p>
                    </div>
                </div>
                <div class="pending-actions">
                    <?php if (PaymentController::proKey($pendingPlanName)): ?>
                    <a href="index.php?route=business/plan-payment&plan=<?php echo urlencode($pendingPlanName); ?>" class="btn-pending">
                        <i class="fa-solid fa-receipt"></i> View Payment Details
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($waNumber)): ?>
                    <a href="https://wa.me/<?php echo $waNumber; ?>?text=<?php echo urlencode("Hi! I submitted payment for the " . $pendingPlanName . " plan. Please verify my account."); ?>" target="_blank" class="btn-pending" style="color:var(--rx-deep-blue); border-color:var(--rx-ice-blue);">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp Support
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- ═══════ COMPACT CURRENT SUBSCRIPTION SECTION (Reduced Height & Sleek UI/UX) ═══════ -->
        <div class="sub-card animate-in d1 <?php echo $planStatus === 'expired' ? 'expired' : (in_array($currentPlan, ['Free Trial', 'Free Plan', '']) ? 'trial' : ($isProCurrent ? 'pro' : '')); ?>">
            <div class="sub-left">
                <div class="sub-badge-row">
                    <?php if ($paymentRequired): ?>
                        <span class="sub-badge trial">Choose a plan</span>
                    <?php elseif ($isTrialUser): ?>
                        <span class="sub-badge trial">Complimentary access</span>
                    <?php elseif ($planStatus === 'expired'): ?>
                        <span class="sub-badge expired"><i class="fa-solid fa-clock-rotate-left"></i> Expired Plan</span>
                    <?php elseif ($isProCurrent): ?>
                        <span class="sub-badge pro"><i class="fa-solid fa-robot"></i> Pro Plan Active</span>
                    <?php else: ?>
                        <span class="sub-badge paid"><i class="fa-solid fa-circle-check"></i> Active Plan</span>
                    <?php endif; ?>
                    <span class="sub-meta-inline">Account: <strong><?php echo htmlspecialchars($storeDisplayName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                </div>
                <div class="sub-title"><?php echo htmlspecialchars(($user['role'] ?? '') === 'admin' ? 'Admin' : $displayPlan); ?></div>
            </div>

            <div class="sub-right-stats">
                <div class="sub-chip">
                    <span class="sub-chip-label">Status</span>
                    <span class="sub-chip-val" style="color:<?php echo $planStatus === 'active' ? 'var(--green-700)' : 'var(--red-600)'; ?>;">
                        <?php echo $paymentRequired ? 'Payment required' : ($planStatus === 'active' ? '● Active' : '● Expired'); ?>
                    </span>
                </div>
                <div class="sub-chip">
                    <span class="sub-chip-label">Valid Until</span>
                    <span class="sub-chip-val"><?php echo $expiryDateStr; ?></span>
                </div>
                <div class="sub-chip">
                    <span class="sub-chip-label">Days Left</span>
                    <span class="sub-chip-val" style="color:<?php echo ($daysRemaining !== null && $daysRemaining <= 3) ? 'var(--red-600)' : 'var(--green-700)'; ?>;">
                        <?php echo $paymentRequired ? '—' : ($daysRemaining !== null ? ($daysRemaining . ' ' . ($daysRemaining === 1 ? 'Day' : 'Days')) : 'Unlimited'); ?>
                    </span>
                </div>
            </div>
        </div>

        <div id="choose-plan">
            <?php $billingView = true; include __DIR__ . '/../frontend/pro_selector.php'; ?>
        </div>
                <!-- ═══════ TRUST & VALUE STRIP (Located Below Plans Grid) ═══════ -->
        <div class="trust-strip animate-in d2">
            <div class="trust-item">
                <div class="trust-icon green"><i class="fa-solid fa-bolt"></i></div>
                <div class="trust-text">
                    <strong>Instant UPI Activation</strong>
                    <small>Scan QR &amp; enter UTR for quick activation</small>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon blue"><i class="fa-solid fa-shield-halved"></i></div>
                <div class="trust-text">
                    <strong>Permanent QR Codes</strong>
                    <small>Your flyers, links &amp; ratings never change</small>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon amber"><i class="fa-solid fa-arrow-up-right-dots"></i></div>
                <div class="trust-text">
                    <strong>Switch or Upgrade Anytime</strong>
                    <small>Seamless transitions without data loss</small>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon green"><i class="fa-brands fa-whatsapp"></i></div>
                <div class="trust-text">
                    <strong>Priority WhatsApp Support</strong>
                    <small>Direct assistance for billing &amp; GST invoices</small>
                </div>
            </div>
        </div>

        <!-- ═══════ PAYMENT & INVOICE HISTORY ═══════ -->
        <div class="history-card animate-in d3">
            <div class="history-header">
                <div>
                    <h3>Transaction &amp; Invoice History</h3>
                    <p>Your recent subscription orders, activations, and payment references.</p>
                </div>
            </div>
            <div class="history-table-wrap">
                <?php if (!empty($userPayments)): ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>UTR / Reference</th>
                                <th>Date &amp; Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userPayments as $pay): ?>
                                <tr>
                                    <td style="font-family:'SF Mono', Menlo, Consolas, monospace; font-weight:800; color:var(--gray-900);">#<?php echo htmlspecialchars($pay['order_id']); ?></td>
                                    <td style="font-weight:800; color:var(--gray-900);">₹<?php echo number_format((float)$pay['amount'], 2); ?></td>
                                    <td>
                                        <?php if ($pay['status'] === 'completed'): ?>
                                            <span class="tx-badge tx-completed"><i class="fa-solid fa-check"></i>Completed</span>
                                        <?php elseif ($pay['status'] === 'pending'): ?>
                                            <span class="tx-badge tx-pending"><i class="fa-solid fa-clock"></i>Pending</span>
                                        <?php else: ?>
                                            <span class="tx-badge tx-failed"><?php echo htmlspecialchars(ucfirst($pay['status'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family:'SF Mono', Menlo, Consolas, monospace; color:var(--gray-600);"><?php echo htmlspecialchars($pay['utr'] ?? '—'); ?></td>
                                    <td style="color:var(--gray-500);"><?php echo date('M d, Y · H:i', strtotime($pay['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-history">
                        <div class="empty-icon"><i class="fa-solid fa-receipt"></i></div>
                        <strong>No Payment Records Found</strong>
                        <p>When you complete a plan upgrade or renewal, your invoice details will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
        // Track Contact / WhatsApp Assistance Buttons
        var waButtons = document.querySelectorAll('a[href*="wa.me"]');
        waButtons.forEach(function(waBtn) {
            waBtn.addEventListener('click', function() {
                if (typeof fbq === 'function') {
                    fbq('track', 'Contact', {
                        content_name: 'WhatsApp Billing Support'
                    });
                }
            });
        });
    });
</script>
<?php $billingView = true; include __DIR__ . '/../frontend/subscription_notice.php'; ?>
</body>
</html>