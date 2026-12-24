<?php
/**
 * onboard.php
 * 3-Step Business Onboarding Wizard.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/ai/languages.php';

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
global $db, $config;
$guestCheckout = empty($_SESSION['user']) && $_SERVER['REQUEST_METHOD'] === 'GET'
    && PaymentController::proKey($_GET['plan'] ?? '') !== null;

if ($guestCheckout) {
    redirect('/register/?plan=' . rawurlencode(PaymentController::proKey($_GET['plan'])));
    $selectedPlan = PaymentController::proKey($_GET['plan']);
    $checkoutPlan = PaymentController::getPlanDetails($db, $selectedPlan);
    if ($checkoutPlan['price'] === null) redirect('/pricing/');
    $checkoutMode = true;
    $confirmExisting = false;
    $existing = null;
    $error = '';
    $step = 1;
    $savedBusiness = null;
    $_SESSION['pro_selection'] = ['key' => $selectedPlan];
} else {
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

$ownerId = $_SESSION['user']['id'];
global $db, $config;

// Validate that the user actually exists in the database to prevent stale session FK constraint failures
$userExists = $db->getUserById($ownerId);
if (!$userExists) {
    unset($_SESSION['user']);
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    redirect('/?route=login');
}

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
$selectedPlan = PaymentController::proKey($_GET['plan'] ?? $_POST['plan'] ?? ($_SESSION['pro_selection']['key'] ?? ''));
$checkoutPlan = $selectedPlan ? PaymentController::getPlanDetails($db, $selectedPlan) : null;
$checkoutMode = $checkoutPlan !== null && $checkoutPlan['price'] !== null;
$requiresPayment = AuthController::requiresInitialPayment($userExists);
if (($selectedPlan && !$checkoutMode) || ($requiresPayment && !$checkoutMode)) {
    unset($_SESSION['pro_selection']);
    if ($selectedPlan) $_SESSION['billing_error'] = 'This billing period is currently unavailable.';
    redirect('/?route=business/billing');
}
$existing = $db->getBusinessByOwnerId($ownerId);
$isOnboarded = !empty($userExists['onboarding_completed']) || !empty($_SESSION['user']['onboarding_completed']) || !empty($existing);
$confirmExisting = $checkoutMode && !empty($existing);
if (!$checkoutMode && $isOnboarded && !isset($_GET['force'])) {
    redirect('/?route=business/dashboard');
}
if ($checkoutMode) {
    $_SESSION['pro_selection'] = ['key' => $selectedPlan];
}
$error = '';
$step = 1;
$savedBusiness = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validateRequest()) {
    $error = 'Your session expired. Refresh the page and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $confirmExisting) {
    unset($_SESSION['pro_selection']);
    redirect('/?route=business/plan-payment&plan=' . urlencode($selectedPlan));
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = isset($_POST['business_name']) ? trim($_POST['business_name']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $placeId = isset($_POST['place_id']) ? trim($_POST['place_id']) : '';
    $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : 0.0;
    $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : 0.0;
    $businessType = isset($_POST['business_type']) ? trim($_POST['business_type']) : '';
    $customCategory = isset($_POST['custom_category']) ? trim($_POST['custom_category']) : '';
    $monthlyCustomers = isset($_POST['monthly_customers']) ? trim($_POST['monthly_customers']) : '';
    $discoverySource = isset($_POST['discovery_source']) ? trim($_POST['discovery_source']) : '';
    
    $claimedBusiness = $placeId !== '' ? $db->getBusinessByPlaceId($placeId) : null;
    if ($claimedBusiness && (string)$claimedBusiness['owner_id'] !== (string)$ownerId) {
        $error = 'This business is already connected to another account.';
    } elseif (empty($businessName) || !preg_match('/^[A-Za-z0-9_-]+$/D', $placeId) || empty($businessType)) {
        $error = 'Missing mandatory business information fields.';
        $step = 2;
    } else {
        $funnelUrl = $config['app_url'] . '/index.php?route=review/' . $placeId;
        
        $uploadDir = __DIR__ . '/../../uploads/qrs/';
        if (!file_exists($uploadDir)) { mkdir($uploadDir, 0777, true); }
        
        $qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($funnelUrl);
        $qrCodePath = 'uploads/qrs/' . $placeId . '.png';
        $qrLocalPath = __DIR__ . '/../../' . $qrCodePath;
        
        $qrImage = @file_get_contents($qrApiUrl);
        if ($qrImage) { file_put_contents($qrLocalPath, $qrImage); }
        else { $qrCodePath = $qrApiUrl; }
        
        try {
            if (!$db->saveBusiness($ownerId, $businessName, $address, $placeId, $latitude, $longitude, $businessType, $monthlyCustomers, $discoverySource, $funnelUrl, $qrCodePath)) {
                throw new RuntimeException('Could not save business details.');
            }
            
            $productsInput = isset($_POST['products']) ? trim($_POST['products']) : '';
            $staffInput = isset($_POST['staff']) ? trim($_POST['staff']) : '';
            $language = isset($_POST['language']) ? trim($_POST['language']) : 'English';
            if (!AILanguages::isValid($language)) {
                $language = 'English';
            }
            $length = isset($_POST['length']) ? (int)$_POST['length'] : 200;
            
            $products = array_slice(array_filter(array_map('trim', explode(',', $productsInput))), 0, 5);
            $staff = array_slice(array_filter(array_map('trim', explode(',', $staffInput))), 0, 5);
            
            $aiReviewInfo = [
                'products' => $products,
                'staff' => $staff,
                'language' => $language,
                'allow_customer_lang' => false,
                'customer_languages' => array_unique([$language, 'Hindi']),
                'length' => $length,
                'use_emojis' => true
            ];

            $customCatVal = ($businessType === 'Other') ? $customCategory : null;
            $updateFields = [
                'custom_category' => $customCatVal,
                'website' => isset($_POST['website']) ? trim($_POST['website']) : null,
                'phone' => isset($_POST['phone']) ? trim($_POST['phone']) : null,
                'google_location_name' => isset($_POST['google_location_name']) ? trim($_POST['google_location_name']) : null,
                'custom_review_link' => isset($_POST['custom_review_link']) ? trim($_POST['custom_review_link']) : null,
                'ai_review_info' => json_encode($aiReviewInfo, JSON_UNESCAPED_UNICODE)
            ];

            if (isset($_SESSION['google_oauth_tokens'])) {
                $tokens = $_SESSION['google_oauth_tokens'];
                $updateFields['google_connected'] = 1;
                $updateFields['google_access_token'] = $tokens['access_token'];
                $updateFields['google_token_expires'] = $tokens['token_expires'];
                if (!empty($tokens['refresh_token'])) { $updateFields['google_refresh_token'] = $tokens['refresh_token']; }
                unset($_SESSION['google_oauth_tokens']);
            }

            $db->updateBusiness($placeId, $updateFields);

            // ── Single-source GMB data fetch ──────────────────────────────
            // Fetch full Google Place Details once during onboarding and store in gmb_data.
            // All other modules will read from this stored record instead of calling Google.
            $gmbApiKey = !empty($config['google']['places_api_key']) ? $config['google']['places_api_key'] : ($config['google']['maps_api_key'] ?? '');
            if (!empty($gmbApiKey) && !in_array($gmbApiKey, ['YOUR_MAPS_API_KEY', 'YOUR_PLACES_API_KEY', 'YOUR_GOOGLE_API_KEY'])) {
                try {
                    require_once __DIR__ . '/../../modules/business/business_profile.php';
                    $gmbData = BusinessProfile::fetchFromGoogle($placeId, $gmbApiKey);
                    $db->saveGmbData($placeId, $gmbData);

                    // Backfill phone/website into main columns if they were not provided in the form
                    $backfill = [];
                    if (empty($updateFields['phone']) && !empty($gmbData['phone']))   { $backfill['phone']   = $gmbData['phone']; }
                    if (empty($updateFields['website']) && !empty($gmbData['website'])){ $backfill['website'] = $gmbData['website']; }
                    if (!empty($backfill)) { $db->updateBusiness($placeId, $backfill); }
                } catch (Exception $gmbEx) {
                    // Non-fatal — business was saved successfully, GMB enrichment will happen on next refresh
                    error_log('[Onboarding] GMB data fetch failed for ' . $placeId . ': ' . $gmbEx->getMessage());
                }
            }
            // ── End single-source GMB fetch ───────────────────────────────

            $step = 3;
            $db->updateUserOnboardingStatus($ownerId, 1);
            $_SESSION['user']['onboarding_completed'] = 1;
            $savedBusiness = $db->getBusinessByPlaceId($placeId);
        } catch (Exception $e) {
            $error = 'Failed to register business profile: ' . $e->getMessage();
            $step = 2;
        }
        if ($step === 3 && $checkoutMode) {
            unset($_SESSION['pro_selection']);
            redirect('/?route=business/plan-payment&plan=' . urlencode($selectedPlan));
        }
    }
}



}
function parseAddress($address) {
    if (empty($address)) {
        return ['full' => '', 'city' => '', 'state' => '', 'pin_code' => ''];
    }
    
    $pin_code = '';
    if (preg_match('/\b\d{5,6}\b/', $address, $matches)) {
        $pin_code = $matches[0];
    }
    
    $parts = array_map('trim', explode(',', $address));
    $count = count($parts);
    
    $city = '';
    $state = '';
    
    if ($count >= 4) {
        $city = $parts[$count - 3];
        $state = $parts[$count - 2];
    } elseif ($count === 3) {
        $city = $parts[0];
        $state = $parts[1];
    } elseif ($count === 2) {
        $city = $parts[0];
        $state = $parts[1];
    } else {
        $city = $address;
    }
    
    return [
        'full' => $address,
        'city' => $city,
        'state' => $state,
        'pin_code' => $pin_code
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Onboarding | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="modules/qr-print/flyer_styles.css">
    <script src="modules/qr-print/qr_print.js"></script>
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 12px 40px rgba(52,168,83,0.1);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --radius-full: 999px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 40% at 50% 0%, rgba(52, 168, 83, 0.05) 0%, transparent 60%),
                radial-gradient(ellipse 40% 30% at 80% 90%, rgba(52, 168, 83, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .onboard-wrapper {
            width: 100%;
            max-width: 650px;
            position: relative;
            z-index: 1;
        }

        /* ── Brand Header ── */
        .onboard-brand {
            text-align: center;
            margin-bottom: 1rem;
        }

        .onboard-brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
        }

        .onboard-brand-icon svg { width: 20px; height: 20px; }

        .onboard-brand h1 {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            margin-bottom: 0.1rem;
        }

        .onboard-brand .brand-sub {
            font-size: 0.75rem;
            color: var(--gray-400);
            font-weight: 500;
        }

        /* ── Step Indicators (Premium Redesign) ── */
        .step-indicators {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
            padding: 0.65rem 1rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-sm);
            gap: 0;
        }

        .step-indicator {
            display: flex;
            align-items: center;
            flex: 1;
            min-width: 0;
            position: relative;
        }

        .step-indicator-inner {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-shrink: 0;
        }

        /* Track line between indicators */
        .step-track {
            flex: 1;
            height: 3px;
            background: var(--gray-200);
            border-radius: 2px;
            margin: 0 0.6rem;
            min-width: 16px;
            position: relative;
            overflow: hidden;
        }
        .step-track-fill {
            height: 100%;
            width: 0%;
            background: var(--green-gradient);
            border-radius: 2px;
            transition: width 0.4s ease;
        }
        .step-indicator.completed .step-track-fill { width: 100%; }
        .step-indicator.active .step-track-fill { width: 50%; }

        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.75rem;
            flex-shrink: 0;
            background: var(--gray-100);
            color: var(--gray-400);
            border: 2px solid var(--gray-200);
            transition: all 0.3s ease;
        }

        .step-indicator.active .step-number {
            background: var(--green-gradient);
            color: var(--rx-white);
            border-color: transparent;
            box-shadow: 0 3px 10px rgba(52,168,83,0.35);
            transform: scale(1.08);
        }

        .step-indicator.completed .step-number {
            background: var(--green-500);
            color: var(--rx-white);
            border-color: var(--green-500);
        }

        .step-label-wrap {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
            min-width: 0;
        }
        .step-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--gray-400);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            letter-spacing: 0.01em;
        }
        .step-num-label {
            font-size: 0.6rem;
            font-weight: 500;
            color: var(--gray-300);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .step-indicator.active .step-label { color: var(--gray-900); }
        .step-indicator.active .step-num-label { color: var(--green-600); }
        .step-indicator.completed .step-label { color: var(--green-700); }
        .step-indicator.completed .step-num-label { color: var(--green-500); }

        /* ── Main Card ── */
        .onboard-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
        }

        .step-content { display: none; }
        .step-content.active { display: block; }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .step-content.active { animation: fadeSlideIn 0.3s ease-out; }

        /* ── Alerts ── */
        .alert {
            padding: 0.85rem 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.82rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            line-height: 1.5;
        }
        .alert-error {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-left: 4px solid var(--red-500);
            color: var(--red-700);
        }

        /* ── Section Title ── */
        .step-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            margin-bottom: 0.2rem;
        }
        .step-subtitle {
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-bottom: 0.75rem;
            line-height: 1.5;
        }

        /* ── Form Elements ── */
        .form-group {
            margin-bottom: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--gray-700);
        }
        .form-control {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }
        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.85rem center;
            padding-right: 2.25rem;
        }

        /* ── Tag-style input CSS ── */
        .tags-input-container {
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.35rem 0.5rem;
            background: var(--white);
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            align-items: center;
            min-height: 40px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .tags-input-container:focus-within {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }
        .tags-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }
        .tag-chip {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
            border-radius: 6px;
            padding: 0.2rem 0.5rem;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: all 0.15s ease;
        }
        .tag-chip:hover {
            background: var(--rx-cloud-white);
            border-color: var(--green-300);
        }
        .tag-chip .remove-tag {
            cursor: pointer;
            font-weight: 800;
            color: var(--green-500);
            transition: color 0.15s;
            display: inline-block;
            line-height: 1;
            font-size: 0.85rem;
        }
        .tag-chip .remove-tag:hover {
            color: var(--red-500);
        }
        .tag-input-field {
            border: none !important;
            box-shadow: none !important;
            padding: 0.2rem 0.4rem !important;
            flex: 1;
            min-width: 120px;
            background: transparent !important;
            height: auto !important;
            font-size: 0.82rem;
            outline: none !important;
            color: var(--gray-700);
        }
        .tag-limit-warning {
            font-size: 0.72rem;
            color: var(--amber-600);
            margin-top: 0.2rem;
            display: none;
            font-weight: 550;
        }
        .two-col-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }
        @media (max-width: 600px) {
            .two-col-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
        }

        /* ── Searchable Combobox Component ── */
        .combobox-container {
            position: relative;
            width: 100%;
        }
        .combobox-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0.55rem 0.8rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            background: var(--white);
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--gray-700);
            cursor: pointer;
            transition: var(--transition);
            text-align: left;
            user-select: none;
            font-family: inherit;
        }
        .combobox-trigger:hover { border-color: var(--gray-300); }
        .combobox-trigger:focus, .combobox-container.open .combobox-trigger {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }
        .combobox-dropdown {
            position: absolute;
            top: calc(100% + 4px);
            left: 0; right: 0;
            z-index: 100;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
            padding: 0.5rem;
            display: none;
        }
        .combobox-container.open .combobox-dropdown { display: block; }
        .combobox-search-wrap {
            position: relative;
            margin-bottom: 0.4rem;
        }
        .combobox-search-input {
            width: 100%;
            padding: 0.45rem 0.65rem 0.45rem 1.85rem;
            border: 1px solid var(--gray-200);
            border-radius: 6px;
            font-size: 0.78rem;
            outline: none;
            background: var(--gray-50);
            color: var(--gray-900);
            font-family: inherit;
        }
        .combobox-search-input:focus { border-color: var(--green-500); background: var(--white); }
        .combobox-search-icon {
            position: absolute;
            left: 0.55rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            pointer-events: none;
            width: 13px;
            height: 13px;
        }
        .combobox-options-list {
            max-height: 220px;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
        }
        .combobox-group-title {
            font-size: 0.62rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-400);
            padding: 0.4rem 0.5rem 0.2rem;
            background: var(--gray-50);
            border-radius: 4px;
            margin: 0.25rem 0 0.15rem;
        }
        .combobox-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.45rem 0.6rem;
            border-radius: 6px;
            font-size: 0.8rem;
            color: var(--gray-700);
            cursor: pointer;
            transition: background 0.12s;
        }
        .combobox-option:hover { background: var(--green-50); color: var(--green-700); }
        .combobox-option.selected {
            background: var(--green-100);
            color: var(--green-800);
            font-weight: 700;
        }
        .combobox-option-native {
            font-size: 0.72rem;
            color: var(--gray-400);
            margin-left: 0.4rem;
        }
        .combobox-empty {
            padding: 0.8rem;
            text-align: center;
            font-size: 0.75rem;
            color: var(--gray-400);
            display: none;
        }

        @keyframes searchSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .search-spinner {
            width: 16px;
            height: 16px;
            border: 2px solid var(--gray-200);
            border-top: 2px solid var(--green-500);
            border-radius: 50%;
            animation: searchSpin 0.8s linear infinite;
            flex-shrink: 0;
        }

        /* ── Autocomplete ── */
        .autocomplete-container { position: relative; }
        .autocomplete-suggestions {
            position: absolute; top: 100%; left: 0; right: 0;
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm); box-shadow: var(--shadow-md);
            z-index: 10; max-height: 230px; overflow-y: auto; display: none;
        }
        .suggestion-item {
            padding: 0.65rem 0.9rem; cursor: pointer;
            border-bottom: 1px solid var(--gray-100); transition: background 0.1s;
        }
        .suggestion-item:last-child { border-bottom: none; }
        .suggestion-item:hover { background: var(--green-50); }
        .suggestion-title { font-weight: 600; font-size: 0.82rem; color: var(--gray-900); }
        .suggestion-subtitle { font-size: 0.72rem; color: var(--gray-400); margin-top: 0.08rem; }
        @media (max-width: 600px) {
            .autocomplete-suggestions { max-height: 320px; }
            .suggestion-title { font-size: 0.8rem; }
            .suggestion-subtitle { font-size: 0.7rem; }
            .suggestion-item { padding: 0.75rem 0.85rem; }
        }

        /* ── Selection Preview ── */
        .selection-preview {
            background: var(--green-50); border: 1px solid var(--green-200);
            border-radius: var(--radius-sm); padding: 1rem 1.2rem; margin-top: 1rem; display: none;
        }
        .selection-preview h4 {
            font-weight: 700; font-size: 0.9rem; color: var(--gray-900);
            display: flex; align-items: center; justify-content: space-between;
        }
        .selection-preview .preview-address { font-size: 0.8rem; color: var(--gray-500); margin-top: 0.15rem; }
        .selection-preview .preview-pill {
            display: inline-block; font-size: 0.7rem; padding: 0.15rem 0.55rem;
            border-radius: var(--radius-full); background: var(--white); color: var(--gray-500);
            border: 1px solid var(--gray-200); margin-top: 0.35rem; font-weight: 500;
        }

        /* ── Discovered Card ── */
        .discovered-card {
            background: var(--white); border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500); border-radius: var(--radius-sm);
            padding: 1rem 1.2rem; margin-bottom: 0.75rem;
        }
        .discovered-card h5 { font-weight: 700; font-size: 0.9rem; color: var(--gray-900); margin-bottom: 0.15rem; }
        .discovered-card p { font-size: 0.78rem; color: var(--gray-500); line-height: 1.4; }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            padding: 0.65rem 1.3rem; font-size: 0.85rem; font-weight: 600;
            border-radius: var(--radius-sm); cursor: pointer; text-decoration: none;
            text-align: center; transition: all 0.2s ease; border: none;
            font-family: inherit; white-space: nowrap;
        }
        .btn-primary { background: var(--green-gradient); color: var(--rx-white); box-shadow: 0 2px 8px rgba(52,168,83,0.2); }
        .btn-primary:hover { box-shadow: 0 4px 16px rgba(52,168,83,0.35); transform: translateY(-1px); }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-outline { background: var(--rx-white); color: var(--gray-700); border: 1px solid var(--gray-200); }
        .btn-outline:hover { border-color: var(--green-500); color: var(--green-500); background: var(--green-50); }
        .btn-sm { padding: 0.4rem 0.85rem; font-size: 0.78rem; }
        .btn-full { width: 100%; justify-content: center; }

        /* ── Step 3 Success ── */
        .success-title {
            font-size: 1.15rem; font-weight: 800; text-align: center;
            color: var(--green-500); letter-spacing: -0.02em; margin-bottom: 0.2rem;
        }

        .flyer-preview-wrapper {
            display: flex; flex-direction: column; align-items: center;
            gap: 1.25rem; width: 100%;
        }

        .qr-frame {
            background: var(--rx-white); padding: 1rem;
            border-radius: var(--radius-md);
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid var(--gray-200);
        }
        .qr-frame img { display: block; max-width: 170px; height: auto; }

        .copy-group {
            display: flex; gap: 0.5rem; width: 100%;
        }
        .copy-group input { flex: 1; font-size: 0.8rem; padding: 0.55rem 0.75rem; }

        .btn-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; width: 100%;
        }

        .divider {
            height: 1px; background: var(--gray-100); margin: 0.5rem 0; width: 100%;
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }

        /* ── Responsive ── */
        @media (max-width: 600px) {
            body { padding: 0.75rem; align-items: flex-start; }
            .onboard-wrapper { max-width: 100%; margin-top: 0.5rem; }
            .onboard-brand { margin-bottom: 0.75rem; }
            .onboard-card { padding: 1rem; border-radius: var(--radius-lg); }
            .btn-row { grid-template-columns: 1fr; }
            .copy-group { flex-direction: column; }
            .step-indicators { padding: 0.55rem 0.65rem; gap: 0; }
            .step-label { font-size: 0.65rem; }
            .step-num-label { display: none; }
            .step-number { width: 26px; height: 26px; font-size: 0.68rem; }
            .step-track { margin: 0 0.35rem; min-width: 10px; }
        }

        @media (max-width: 360px) {
            .a6-flyer-canvas { transform: scale(0.92); transform-origin: top center; margin-bottom: -20px; }
        }
        .setup-card:hover {
            border-color: var(--green-300) !important;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        @media (max-width: 600px) {
            .setup-mode-cards {
                grid-template-columns: 1fr !important;
            }
        }
        .checkout-mode { max-width: 1080px; }
        body:has(.checkout-mode) { background: linear-gradient(150deg, var(--rx-cloud-white), var(--rx-white) 72%); align-items: flex-start; }
        body:has(.checkout-mode)::before { background: none; }
        .checkout-mode .onboard-card { --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-gradient: linear-gradient(135deg,var(--rx-steel-blue),var(--rx-deep-blue)); }
        .checkout-mode .onboard-brand { text-align: left; margin-bottom: 24px; }
        .checkout-mode .onboard-brand h1 { font-size: clamp(25px, 3vw, 36px); letter-spacing: -.035em; }
        .checkout-mode .onboard-brand-icon { display: none; }
        .business-checkout-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, 340px); gap: 22px; align-items: start; }
        .business-checkout-grid .onboard-card { border: 1px solid var(--rx-ice-blue); border-radius: 22px; box-shadow: 0 8px 35px #1b24580a; }
        .business-checkout-grid .onboard-card, .order-summary { min-width: 0; }
        .order-summary { background: white; padding: 24px; border: 1px solid var(--rx-ice-blue); border-radius: 22px; box-shadow: 0 8px 35px #1b245808; }
        .order-summary h2 { margin: 0 0 16px; font-size: 20px; color: var(--rx-navy); }
        .order-summary dl { margin: 0; }
        .order-summary dl > div { display: flex; justify-content: space-between; gap: 14px; align-items: baseline; padding: 10px 0; font-size: 14px; }
        .order-summary dt { color: var(--rx-text-secondary); }
        .order-summary dd { margin: 0; color: var(--rx-navy); font-weight: 600; text-align: right; overflow-wrap: anywhere; }
        .order-summary .total { border-top: 1px solid var(--rx-ice-blue); margin-top: 8px; padding-top: 16px; font-weight: 700; }
        .order-summary .total dd { font-size: 23px; letter-spacing: -.03em; }
        .order-summary .checkout-proceed { display: flex; justify-content: center; align-items: center; margin-top: 18px; min-height: 46px; width: 100%; text-align: center; background: var(--rx-deep-blue); color: var(--rx-white); border: 0; border-radius: 12px; font: inherit; font-weight: 600; cursor: pointer; }
        .order-summary .checkout-proceed:disabled { cursor: default; opacity: .5; }
        .guest-checkout-login { display: inline-block; margin-top: 16px; color: var(--rx-deep-blue); font-weight: 700; }
 .order-summary .change-plan { display: block; margin-top: 12px; text-align: center; color: var(--rx-deep-blue); font-size: 13px; }
        .saved-store-details { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
        .saved-store-details dt { color: var(--rx-text-secondary); font-size: 12px; }
        .saved-store-details dd { margin: 3px 0 0; overflow-wrap: anywhere; font-size: 14px; color: var(--rx-navy); font-weight: 600; }
        @media(max-width: 890px) {
            .checkout-mode { max-width: 680px; }
            .business-checkout-grid { grid-template-columns: minmax(0,1fr); gap: 16px; }
        }
        @media(max-width: 480px) { .saved-store-details { grid-template-columns: minmax(0,1fr); } .order-summary { padding: 18px; } }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="onboard-wrapper <?= $checkoutMode ? 'checkout-mode' : '' ?>">

        <!-- ═══════ BRAND HEADER ═══════ -->
        <div class="onboard-brand animate-fade">
            <div class="onboard-brand-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
            </div>
            <h1><?= $guestCheckout ? 'QR Checkout' : ($checkoutMode ? 'Business Information' : 'Set Up Your Business') ?></h1>
            <p class="brand-sub"><?= $guestCheckout ? 'Review your plan to continue.' : ($checkoutMode ? 'Confirm your business details to continue to payment.' : 'Set up your store') ?></p>
        </div>

        <!-- ═══════ STEP INDICATORS ═══════ -->
        <?php if (!$confirmExisting && !$guestCheckout): ?>
        <div class="step-indicators animate-fade" id="step-indicators-container">
            <!-- Step 1 -->
            <div class="step-indicator <?php echo ($step === 1) ? 'active' : (($step > 1) ? 'completed' : ''); ?>" id="ind-step-1">
                <div class="step-indicator-inner">
                    <div class="step-number"><?php echo ($step > 1) ? '✓' : '1'; ?></div>
                    <div class="step-label-wrap">
                        <span class="step-num-label">Step 1</span>
                        <span class="step-label">Find Business</span>
                    </div>
                </div>
                <div class="step-track"><div class="step-track-fill"></div></div>
            </div>
            <!-- Step 2 -->
            <div class="step-indicator <?php echo ($step === 2) ? 'active' : (($step > 2) ? 'completed' : ''); ?>" id="ind-step-2">
                <div class="step-indicator-inner">
                    <div class="step-number"><?php echo ($step > 2) ? '✓' : '2'; ?></div>
                    <div class="step-label-wrap">
                        <span class="step-num-label">Step 2</span>
                        <span class="step-label">Profile Info</span>
                    </div>
                </div>
                <div class="step-track"><div class="step-track-fill"></div></div>
            </div>
            <!-- Step 3 -->
            <div class="step-indicator <?php echo ($step === 3) ? 'active' : ''; ?>" id="ind-step-3">
                <div class="step-indicator-inner">
                    <div class="step-number"><?php echo ($step === 3) ? '✓' : '3'; ?></div>
                    <div class="step-label-wrap">
                        <span class="step-num-label">Step 3</span>
                        <span class="step-label"><?= $checkoutMode ? 'Payment' : 'Get QR Code' ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
        <?php if ($checkoutMode): ?><div class="business-checkout-grid"><?php endif; ?>
        <div class="onboard-card animate-fade">
            <?php if ($guestCheckout): ?>
            <div class="guest-checkout-details">
                <h2 class="step-title">Business information</h2>
                <p class="step-subtitle">Create an account or log in to enter your business details and continue to payment.</p>
                <a class="guest-checkout-login" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/login/?plan=<?= rawurlencode($selectedPlan) ?>">Already have an account? Log in</a>
            </div>
            <?php else: ?>
            <form method="POST" action="" id="business-information-form">
                <?php echo Csrf::inputField(); ?>
                <?php if ($checkoutMode): ?>
                    <input type="hidden" name="plan" value="<?= htmlspecialchars($selectedPlan) ?>">
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <!-- ═══════ STEP 1 ═══════ -->
                <?php if ($confirmExisting): ?>
                    <h2 class="step-title">Business details</h2>
                    <dl class="saved-store-details">
                        <?php
                        $savedAI = json_decode($existing['ai_review_info'] ?? '', true) ?: [];
                        $savedFields = [
                            'Business name' => $existing['business_name'] ?? '',
                            'Address' => $existing['address'] ?? '',
                            'Business type' => $existing['business_type'] ?? '',
                            'Industry category' => $existing['custom_category'] ?? '',
                            'Phone number' => $existing['phone'] ?? '',
                            'Website' => $existing['website'] ?? '',
                            'Google review link' => $existing['custom_review_link'] ?? '',
                            'Monthly customers' => $existing['monthly_customers'] ?? '',
                            'Discovery source' => $existing['discovery_source'] ?? '',
                            'Products & specialties' => implode(', ', (array)($savedAI['products'] ?? [])),
                            'Staff names' => implode(', ', (array)($savedAI['staff'] ?? [])),
                            'Review language' => $savedAI['language'] ?? 'English',
                            'Review length' => $savedAI['length'] ?? 200
                        ];
                        foreach ($savedFields as $label => $value): ?>
                            <div><dt><?= htmlspecialchars($label) ?></dt><dd><?= htmlspecialchars((string)($value ?: '—')) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                <?php else: ?>
                <div class="step-content <?php echo ($step === 1) ? 'active' : ''; ?>" id="step-1-view">
                    <h3 class="step-title">Step 1: Find Your Business</h3>
                    <p class="step-subtitle">Search for your Google Business Profile to automatically pull in your details for a faster setup.</p>

                    <!-- Instructional Banner -->
                    <div style="background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-ice-blue) 100%); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); border-radius: var(--radius-md); padding: 0.85rem 1rem; margin-bottom: 1.1rem; display: flex; gap: 0.75rem; align-items: flex-start;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--green-500); display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </div>
                        <div>
                            <p style="font-size: 0.82rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.3rem;">How to find your business:</p>
                            <ol style="font-size: 0.78rem; color: var(--gray-600); line-height: 1.65; padding-left: 1.1rem; margin: 0;">
                                <li>Type your <strong>business name</strong> in the search box below.</li>
                                <li>Select the correct result from the <strong>dropdown list</strong>.</li>
                                <li>Confirm the details in the <strong>preview card</strong> that appears.</li>
                                <li>Click <strong>Next Step</strong> to continue.</li>
                            </ol>
                            <p style="font-size: 0.73rem; color: var(--green-700); margin-top: 0.4rem; font-weight: 500;">💡 Can't find your business? <button type="button" onclick="switchSetupMode('manual')" style="background:none; border:none; padding:0; text-decoration:underline; font-weight:700; color:var(--green-700); cursor:pointer; font-size:inherit;">Use Manual Setup mode</button> to enter details yourself.</p>
                        </div>
                    </div>

                    <!-- Option Selection Cards -->
                    <div class="setup-mode-cards" style="display: none !important; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.75rem;">
                        <!-- Google Business QR Card (Default Selected) -->
                        <div class="setup-card" id="card-mode-auto" onclick="switchSetupMode('auto')" style="border: 2px solid var(--green-500); background: var(--green-50); border-radius: var(--radius-md); padding: 1.25rem; cursor: pointer; transition: all 0.2s ease; position: relative;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div class="setup-card-icon" style="width: 36px; height: 36px; border-radius: 8px; background: var(--green-500); display: flex; align-items: center; justify-content: center; color: var(--rx-white);">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                    </div>
                                    <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--gray-900);">Automatic Setup</h4>
                                </div>
                                <div class="setup-card-check" style="width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--green-500); background: var(--green-500); display: flex; align-items: center; justify-content: center; color: var(--rx-white); font-size: 0.7rem; font-weight: 800;">✓</div>
                            </div>
                            <p style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.5; font-weight: 500;">Fastest way! Connect your Google Business Profile instantly and we will import your details seamlessly.</p>
                        </div>

                        <!-- Manual Setup Card -->
                        <div class="setup-card" id="card-mode-manual" onclick="switchSetupMode('manual')" style="border: 2px solid var(--gray-200); background: var(--white); border-radius: var(--radius-md); padding: 1.25rem; cursor: pointer; transition: all 0.2s ease; position: relative;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div class="setup-card-icon" style="width: 36px; height: 36px; border-radius: 8px; background: var(--gray-100); display: flex; align-items: center; justify-content: center; color: var(--gray-500);">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4z"/></svg>
                                    </div>
                                    <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--gray-900);">Manual Setup</h4>
                                </div>
                                <div class="setup-card-check" style="width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--gray-300); background: transparent; display: flex; align-items: center; justify-content: center; color: transparent; font-size: 0.7rem; font-weight: 800;">✓</div>
                            </div>
                            <p style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.5; font-weight: 500;">Create your review funnel by filling in your information manually. Use this if you don't have a Google Business profile.</p>
                        </div>
                    </div>

                    <input type="hidden" name="setup_mode" id="setup-mode-input" value="auto">

                    <!-- Automatic Setup Container -->
                    <div id="auto-setup-fields" style="display: block;">
                        <?php if (isset($_SESSION['discovered_businesses']) && is_array($_SESSION['discovered_businesses']) && !empty($_SESSION['discovered_businesses'])): ?>
                            <div style="margin-bottom: 1.25rem;">
                                <h4 style="font-weight: 700; font-size: 0.88rem; color: var(--gray-900); margin-bottom: 0.75rem;">🔍 Discovered Locations</h4>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                                <?php foreach ($_SESSION['discovered_businesses'] as $index => $disc): 
                                    $parsedAddr = parseAddress($disc['address']);
                                ?>
                                    <div class="discovered-card" style="background: var(--white); border: 1px solid var(--gray-200); border-left: 4px solid var(--green-500); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; box-shadow: var(--shadow-sm); transition: all 0.2s ease;">
                                        <div>
                                            <h5 style="font-weight: 800; font-size: 0.95rem; color: var(--gray-900); margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                                <?php echo htmlspecialchars($disc['business_name']); ?>
                                            </h5>
                                            <div style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.4; display: flex; flex-direction: column; gap: 0.2rem; margin-top: 0.35rem;">
                                                <span><strong style="color: var(--gray-400);">Address:</strong> <?php echo htmlspecialchars($parsedAddr['full']); ?></span>
                                                <div style="display: flex; gap: 0.75rem; margin-top: 0.15rem; flex-wrap: wrap; align-items: center;">
                                                    <?php if (!empty($parsedAddr['city'])): ?>
                                                        <span><strong style="color: var(--gray-400);">City:</strong> <span style="background: var(--gray-100); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--gray-700);"><?php echo htmlspecialchars($parsedAddr['city']); ?></span></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($parsedAddr['state'])): ?>
                                                        <span><strong style="color: var(--gray-400);">State:</strong> <span style="background: var(--green-50); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--green-700);"><?php echo htmlspecialchars($parsedAddr['state']); ?></span></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($parsedAddr['pin_code'])): ?>
                                                        <span><strong style="color: var(--gray-400);">Pin Code:</strong> <span style="background: rgba(59,130,246,0.1); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--blue-700);"><?php echo htmlspecialchars($parsedAddr['pin_code']); ?></span></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-primary btn-sm" style="align-self: flex-start; margin-top: 0.25rem;" onclick="connectDiscovered(<?php echo $index; ?>)">Connect This Business</button>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            </div>
                        <?php elseif (isset($_SESSION['discovered_business'])): $disc = $_SESSION['discovered_business']; 
                            $parsedAddr = parseAddress($disc['address']);
                        ?>
                            <div class="discovered-card" style="background: var(--white); border: 1px solid var(--gray-200); border-left: 4px solid var(--green-500); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem; box-shadow: var(--shadow-sm); margin-bottom: 1.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <h5 style="font-weight: 800; font-size: 0.95rem; color: var(--gray-900); margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.35rem;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            <?php echo htmlspecialchars($disc['business_name']); ?>
                                        </h5>
                                        <div style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.4; display: flex; flex-direction: column; gap: 0.2rem; margin-top: 0.35rem;">
                                            <span><strong style="color: var(--gray-400);">Address:</strong> <?php echo htmlspecialchars($parsedAddr['full']); ?></span>
                                            <div style="display: flex; gap: 0.75rem; margin-top: 0.15rem; flex-wrap: wrap; align-items: center;">
                                                <?php if (!empty($parsedAddr['city'])): ?>
                                                    <span><strong style="color: var(--gray-400);">City:</strong> <span style="background: var(--gray-100); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--gray-700);"><?php echo htmlspecialchars($parsedAddr['city']); ?></span></span>
                                                <?php endif; ?>
                                                <?php if (!empty($parsedAddr['state'])): ?>
                                                    <span><strong style="color: var(--gray-400);">State:</strong> <span style="background: var(--green-50); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--green-700);"><?php echo htmlspecialchars($parsedAddr['state']); ?></span></span>
                                                <?php endif; ?>
                                                <?php if (!empty($parsedAddr['pin_code'])): ?>
                                                    <span><strong style="color: var(--gray-400);">Pin Code:</strong> <span style="background: rgba(59,130,246,0.1); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--blue-700);"><?php echo htmlspecialchars($parsedAddr['pin_code']); ?></span></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span style="background: var(--green-100); color: var(--green-700); font-size: 0.62rem; padding: 0.15rem 0.55rem; border-radius: var(--radius-full); font-weight: 700;">Recommended</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm" style="align-self: flex-start;" onclick="connectDiscovered(0)">Connect This Business</button>
                            </div>
                        <?php endif; ?>

                        <div class="form-group autocomplete-container">
                            <label class="form-label">Search Business Name or Address</label>
                            <input class="form-control" type="text" id="search-input" placeholder="Type your business name..." autocomplete="off">
                            <div class="autocomplete-suggestions" id="suggestions-box"></div>
                        </div>

                        <div class="selection-preview" id="business-preview">
                            <h4 style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                <span>
                                    <span id="preview-name">Selected Business</span>
                                    <span style="font-size: 0.78rem; color: var(--amber-600); margin-left: 0.5rem;" id="preview-rating"></span>
                                </span>
                                <button type="button" class="btn btn-outline btn-sm" id="btn-deselect-business" onclick="deselectBusiness()" style="padding: 0.25rem 0.6rem; font-size: 0.7rem; color: var(--red-600); border-color: rgba(220,38,38,0.2); background: rgba(220,38,38,0.05); border-radius: 6px; cursor: pointer; transition: all 0.2s;">
                                    ✕ Remove
                                </button>
                            </h4>
                            <p class="preview-address" id="preview-address" style="margin-top: 0.35rem;"></p>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.5rem; align-items: center;">
                                <span class="preview-pill" id="preview-placeid"></span>
                                <span class="preview-pill" id="preview-pincode" style="display: none; background: rgba(59,130,246,0.1); color: var(--blue-700); border-color: rgba(59,130,246,0.2);"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Setup Container -->
                    <div id="manual-setup-fields" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--gray-200);">
                            <span style="font-weight: 700; font-size: 0.95rem; color: var(--gray-900);">Manual Business Setup</span>
                            <button type="button" onclick="switchSetupMode('auto')" style="background: none; border: none; padding: 0; color: var(--green-600); font-weight: 600; font-size: 0.8rem; cursor: pointer; text-decoration: underline;">← Back to Google Search</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Business Name *</label>
                            <input class="form-control manual-field" type="text" id="manual-name" placeholder="E.g. Joe's Cafe" oninput="validateManualFields()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Address / Location *</label>
                            <input class="form-control manual-field" type="text" id="manual-address" placeholder="E.g. 123 Main St, New York" oninput="validateManualFields()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Custom Review Link *</label>
                            <input class="form-control manual-field" type="url" id="manual-review-link" placeholder="E.g. https://search.google.com/local/writereview?placeid=..." oninput="validateManualFields()">
                            <p class="form-hint">Paste your Google Review Link, Facebook Review Link, or any other custom link where customers should leave reviews.</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Website (Optional)</label>
                            <input class="form-control manual-field" type="url" id="manual-website" placeholder="E.g. https://joescafe.com" oninput="validateManualFields()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number (Optional)</label>
                            <input class="form-control manual-field" type="text" id="manual-phone" placeholder="E.g. +1 555-0199" oninput="validateManualFields()">
                        </div>
                    </div>

                    <input type="hidden" name="business_name" id="hidden-name">
                    <input type="hidden" name="address" id="hidden-address">
                    <input type="hidden" name="place_id" id="hidden-placeid">
                    <input type="hidden" name="latitude" id="hidden-lat">
                    <input type="hidden" name="longitude" id="hidden-lng">
                    <input type="hidden" name="phone" id="hidden-phone">
                    <input type="hidden" name="website" id="hidden-website">
                    <input type="hidden" name="google_location_name" id="hidden-locationname">
                    <input type="hidden" name="custom_review_link" id="hidden-custom-review-link">

                    <div style="text-align: right; margin-top: 1.25rem;">
                        <button type="button" class="btn btn-primary" id="btn-goto-2" disabled>Next Step →</button>
                    </div>
                </div>

                <!-- ═══════ STEP 2 ═══════ -->
                <div class="step-content <?php echo ($step === 2) ? 'active' : ''; ?>" id="step-2-view">
                    <h3 class="step-title">Step 2: Tell Us More</h3>
                    <p class="step-subtitle" style="margin-bottom: 0.5rem;">Select your industry and estimate your customer volume so we can personalize your dashboard experience.</p>
                    <p style="font-size: 0.76rem; color: var(--green-800); line-height: 1.45; margin-bottom: 1.15rem; background: var(--green-50); border: 1px solid var(--green-200); padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); font-weight: 500;">
                        💡 This information is used by our AI to generate more personalized customer review options matching your business. You can update or change these details at any time from the <strong>Review Settings</strong> page.
                    </p>

                    <div class="form-group">
                        <label class="form-label" for="business_type">Business Type / Industry</label>
                        <select class="form-control" id="business_type" name="business_type" required>
                            <option value="">Select industry type...</option>
                            <option value="Restaurant & Cafe">Restaurant & Cafe</option>
                            <option value="Dental & Medical Clinic">Dental & Medical Clinic</option>
                            <option value="Gym & Fitness Center">Gym & Fitness Center</option>
                            <option value="Real Estate & Property">Real Estate & Property</option>
                            <option value="Legal & Professional Services">Legal & Professional Services</option>
                            <option value="Retail Shop & E-Commerce">Retail Shop & E-Commerce</option>
                            <option value="Hotel & Hospitality">Hotel & Hospitality</option>
                            <option value="Beauty Salon & Spa">Beauty Salon & Spa</option>
                            <option value="Construction & Contracting">Construction & Contracting</option>
                            <option value="Auto Repair & Car Dealer">Auto Repair & Car Dealer</option>
                            <option value="Education & Tutoring">Education & Tutoring</option>
                            <option value="Other">Other (Specify)</option>
                        </select>
                    </div>

                    <div class="form-group" id="custom-category-group" style="display: none;">
                        <label class="form-label" for="custom_category">Specify Your Industry</label>
                        <input class="form-control" type="text" id="custom_category" name="custom_category" placeholder="E.g. Pet Grooming Shop">
                    </div>

                    <div class="two-col-grid">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="monthly_customers">Estimated Monthly Customers</label>
                            <select class="form-control" id="monthly_customers" name="monthly_customers" required>
                                <option value="1-50">1 – 50 customers</option>
                                <option value="50-200">50 – 200 customers</option>
                                <option value="200-500">200 – 500 customers</option>
                                <option value="500+">500+ customers</option>
                            </select>
                        </div>
    
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="discovery_source">How did you hear about us?</label>
                            <select class="form-control" id="discovery_source" name="discovery_source" required>
                                <option value="Google Search">Google Search</option>
                                <option value="Social Media">Social Media</option>
                                <option value="Word of Mouth">Word of Mouth / Referral</option>
                                <option value="Advertisement">Advertisement</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="display: flex; justify-content: space-between; width: 100%;">
                            <span>Top Products or Services (Max 5)</span>
                            <span style="font-weight: normal; font-size: 0.72rem; color: var(--gray-400);" id="products-count">0/5</span>
                        </label>
                        <div class="tags-input-container" id="products-tags-container">
                            <div class="tags-list" id="products-tags-list"></div>
                            <input type="text" class="tag-input-field" id="products-input" placeholder="Type item and press Enter or comma...">
                        </div>
                        <span class="tag-limit-warning" id="products-warning">⚠️ Maximum of 5 products or services reached.</span>
                        <input type="hidden" name="products" id="products-hidden" value="">
                        <span style="font-size: 0.73rem; color: var(--gray-400); margin-top: 0.15rem; line-height: 1.3; display: block;">Enter your top 5 products or services (separated by comma or enter).</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" style="display: flex; justify-content: space-between; width: 100%;">
                            <span>Staff Names (Max 5)</span>
                            <span style="font-weight: normal; font-size: 0.72rem; color: var(--gray-400);" id="staff-count">0/5</span>
                        </label>
                        <div class="tags-input-container" id="staff-tags-container">
                            <div class="tags-list" id="staff-tags-list"></div>
                            <input type="text" class="tag-input-field" id="staff-input" placeholder="Type name and press Enter or comma...">
                        </div>
                        <span class="tag-limit-warning" id="staff-warning">⚠️ Maximum of 5 staff names reached.</span>
                        <input type="hidden" name="staff" id="staff-hidden" value="">
                        <span style="font-size: 0.73rem; color: var(--gray-400); margin-top: 0.15rem; line-height: 1.3; display: block;">Add name of staff members so the AI can feature them in generated reviews.</span>
                    </div>

                    <div class="two-col-grid">
                        <div class="form-group">
                            <label class="form-label" for="language">Review Language</label>
                            
                            <!-- Searchable Combobox for Onboarding -->
                            <div class="combobox-container" id="onboard-lang-combobox">
                                <input type="hidden" name="language" id="onboard-language-input" value="English">
                                <button type="button" class="combobox-trigger" id="onboard-lang-trigger" aria-haspopup="listbox" aria-expanded="false">
                                    <span id="onboard-lang-label">English</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--gray-400);">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                                <div class="combobox-dropdown" id="onboard-lang-dropdown">
                                    <div class="combobox-search-wrap">
                                        <svg class="combobox-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                        </svg>
                                        <input type="text" class="combobox-search-input" id="onboard-lang-search" placeholder="Search language (Hindi, Marathi, English...)" autocomplete="off">
                                    </div>
                                    <div class="combobox-options-list" id="onboard-lang-options" role="listbox">
                                        <?php 
                                        $onboardLangsGrouped = AILanguages::getGrouped();
                                        foreach ($onboardLangsGrouped as $gName => $langs): ?>
                                            <div class="combobox-group-title"><?php echo htmlspecialchars($gName); ?></div>
                                            <?php foreach ($langs as $key => $meta): 
                                                $isDef = ($key === 'English');
                                            ?>
                                                <div class="combobox-option <?php echo $isDef ? 'selected' : ''; ?>" 
                                                     role="option" 
                                                     data-value="<?php echo htmlspecialchars($key); ?>"
                                                     data-search="<?php echo strtolower(htmlspecialchars($key . ' ' . $meta['name'] . ' ' . $meta['native'] . ' ' . ($meta['script'] ?? ''))); ?>"
                                                     aria-selected="<?php echo $isDef ? 'true' : 'false'; ?>">
                                                    <span><?php echo htmlspecialchars($meta['name']); ?></span>
                                                    <span class="combobox-option-native"><?php echo htmlspecialchars($meta['native']); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="combobox-empty" id="onboard-lang-empty">No matching languages found.</div>
                                </div>
                            </div>
                            <span style="font-size: 0.72rem; color: var(--gray-400); margin-top: 0.15rem; line-height: 1.3; display: block;">Supports all 22 Eighth Schedule Indian languages + Hinglish + Global.</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="length">Review Length (Chars)</label>
                            <input class="form-control" type="number" id="length" name="length" min="50" max="600" required value="200">
                            <span style="font-size: 0.72rem; color: var(--gray-400); margin-top: 0.15rem; line-height: 1.3; display: block;">Target review length (recommended: 200–350).</span>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 1.25rem;">
                        <button type="button" class="btn btn-outline" id="btn-backto-1">← Back</button>
                        <button type="submit" class="btn btn-primary"><?= $checkoutMode ? 'Proceed to Payment' : 'Generate My Funnel' ?> &rarr;</button>
                    </div>
                </div>

                <!-- ═══════ STEP 3 ═══════ -->
                <div class="step-content <?php echo ($step === 3) ? 'active' : ''; ?>" id="step-3-view">
                    <h3 class="success-title" style="text-align:center;font-size:1.25rem;font-weight:800;color:var(--gray-900);margin-bottom:0.4rem;display:flex;align-items:center;justify-content:center;gap:0.4rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Your QR Code Is Ready
                    </h3>
                    <p class="step-subtitle" style="text-align:center;margin-bottom:1.25rem;font-size:0.8rem;color:var(--gray-400);">Your review funnel has been successfully configured! Access your QR code flyer and our AI-powered features below.</p>

                    <!-- Section 1: Magic Review QR -->
                    <div style="background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:1.15rem;margin-bottom:1rem;box-shadow:var(--shadow-sm);">
                        <h4 style="font-size:0.9rem;font-weight:700;color:var(--gray-900);margin-bottom:0.25rem;display:flex;align-items:center;gap:0.4rem;">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:var(--green-100);color:var(--green-700);font-size:0.75rem;font-weight:800;">✓</span>
                            Magic Review QR
                        </h4>
                        <p style="font-size:0.76rem;color:var(--gray-500);margin-bottom:0.75rem;line-height:1.4;">QR code review funnel is active. Display it on tables, receipts, or counters to instantly gather 5-star Google reviews from customers.</p>
                        
                        <?php if ($savedBusiness): 
                            $words = explode(' ', $savedBusiness['business_name']);
                            $sInitials = '';
                            foreach ($words as $w) { if (!empty($w)) $sInitials .= strtoupper($w[0]); }
                            $sInitials = substr($sInitials, 0, 2);
                        ?>
                            <!-- Button to toggle preview -->
                            <button type="button" class="btn btn-outline btn-sm" id="btn-toggle-preview" onclick="toggleFlyerPreview()" style="font-size:0.75rem; padding:0.45rem; width: 100%; margin-bottom: 0.5rem; justify-content: center; gap: 0.35rem; display: flex; align-items: center;">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <span>Show Flyer Preview</span>
                            </button>

                            <div id="flyer-preview-collapse" style="display:none; margin-bottom:0.75rem; background: var(--gray-50); border: 1px solid var(--gray-100); border-radius: var(--radius-sm); padding: 0.75rem;">
                                <!-- Flyer Preview -->
                                <?php
                                $bizName = $savedBusiness['business_name'];
                                $logoPath = $savedBusiness['logo_path'];
                                $qrCodePath = $savedBusiness['qr_code_path'];
                                $theme = 'theme-modern';
                                $template = 'normal';
                                $offer = 'Get 10% Discount on Next Visit!';
                                $showName = true;
                                $qrSize = 120;
                                $padding = 15;
                                $fontScale = 1.0;
                                $initials = $sInitials;
                                include __DIR__ . '/../../modules/qr-print/flyer_template.php';
                                ?>
                            </div>
                            
                            <!-- Funnel Link & Actions -->
                            <div style="display:flex;flex-direction:column;gap:0.5rem;width:100%;">
                                <div class="copy-group">
                                    <input class="form-control" type="text" readonly value="<?php echo htmlspecialchars($savedBusiness['funnel_link']); ?>" id="funnelUrlInput">
                                    <button type="button" class="btn btn-outline btn-sm" onclick="copyFunnelUrl()">Copy</button>
                                </div>
                                <div style="display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:0.4rem;width:100%;">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="printFlyer()" style="font-size:0.75rem;padding:0.45rem;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 12H4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                        View QR Flyer
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="downloadFlyerImage('<?php echo str_replace(' ', '_', $savedBusiness['business_name']); ?>_Review_Flyer')" style="font-size:0.75rem;padding:0.45rem;">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        Image
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="downloadFlyerPdf('<?php echo str_replace(' ', '_', $savedBusiness['business_name']); ?>_Review_Flyer')" style="font-size:0.75rem;padding:0.45rem;">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                        PDF
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Go To Dashboard (full-width, prominent) -->
                    <div style="margin-top: 0.5rem;">
                        <a href="index.php?route=business/dashboard" class="btn btn-primary btn-full" style="padding: 0.8rem 1rem; font-size: 0.9rem; font-weight: 700; border-radius: var(--radius-md); box-shadow: 0 4px 16px rgba(52,168,83,0.25); letter-spacing: 0.01em; justify-content: center; display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Go to Dashboard
                        </a>
                        <p style="text-align: center; font-size: 0.73rem; color: var(--gray-400); margin-top: 0.55rem; line-height: 1.4;">Your QR code and all features are ready in the dashboard.</p>
                    </div>
                </div>

                <?php endif; ?>
            </form><?php endif; ?>
        </div>
        <?php if ($checkoutMode): ?>
            <?php $displayPrice = number_format((float)$checkoutPlan['price'], 2); ?>
            <aside class="order-summary" aria-labelledby="summary-title">
                <h2 id="summary-title">Order summary</h2>
                <dl>
                    <div><dt>Selected plan</dt><dd>Pro Plan</dd></div>
                    <div><dt>Billing duration</dt><dd><?= htmlspecialchars(PaymentController::PRO_TERMS[$selectedPlan]['label']) ?> (<?= htmlspecialchars($checkoutPlan['period_label']) ?>)</dd></div>
                    <div><dt>Subscription price</dt><dd>&#8377;<?= $displayPrice ?></dd></div>
                    <div><dt>Additional charges</dt><dd>&#8377;0.00</dd></div>
                    <div class="total"><dt>Total payable</dt><dd>&#8377;<?= $displayPrice ?></dd></div>
                </dl>
                <?php if ($guestCheckout): ?>
                <a class="checkout-proceed" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/register/?plan=<?= rawurlencode($selectedPlan) ?>">Create account to continue</a>
                <?php else: ?>
                <button class="checkout-proceed" id="checkout-proceed" type="submit" form="business-information-form" <?= (!$confirmExisting && $step !== 2) ? 'disabled' : '' ?>>Proceed to Payment</button>
                <?php endif; ?>
                <a class="change-plan" href="<?= $guestCheckout ? htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') . '/pricing/' : 'index.php?route=business/billing' ?>">Change plan</a>
            </aside>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!$confirmExisting && !$guestCheckout): ?>
    <script>
        const searchInput = document.getElementById('search-input');
        const suggestionsBox = document.getElementById('suggestions-box');
        const previewPanel = document.getElementById('business-preview');
        const btnGoto2 = document.getElementById('btn-goto-2');
        let typingTimer;

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(typingTimer);
                const query = this.value.trim();
                if (query.length < 2) { suggestionsBox.style.display = 'none'; return; }
                
                if (query.length >= 4) {
                    suggestionsBox.innerHTML = `
                        <div style="padding: 0.85rem 1rem; color: var(--gray-500); font-size: 0.82rem; display: flex; align-items: center; gap: 0.5rem;">
                            <div class="search-spinner"></div>
                            <span>Searching for business information...</span>
                        </div>
                    `;
                    suggestionsBox.style.display = 'block';
                }

                typingTimer = setTimeout(() => {
                    fetch(`index.php?route=api/places/autocomplete&q=${encodeURIComponent(query)}`)
                        .then(res => res.json()).then(data => {
                            suggestionsBox.innerHTML = '';
                            if (data.length === 0) { suggestionsBox.style.display = 'none'; return; }
                            data.forEach(item => {
                                const div = document.createElement('div');
                                div.className = 'suggestion-item';
                                div.style.padding = '0.85rem 1rem';
                                div.style.borderBottom = '1px solid var(--gray-100)';
                                div.style.cursor = 'pointer';
                                div.style.transition = 'background 0.2s';
                                
                                const secondaryText = item.secondary_text || '';
                                const parts = secondaryText.split(',').map(p => p.trim());
                                const count = parts.length;
                                let city = '';
                                let state = '';
                                if (count >= 3) {
                                    city = parts[count - 3];
                                    state = parts[count - 2];
                                } else if (count === 2) {
                                    city = parts[0];
                                    state = parts[1];
                                } else {
                                    city = secondaryText;
                                }

                                const pinCode = item.pin_code || (secondaryText.match(/\b\d{5,6}\b/) ? secondaryText.match(/\b\d{5,6}\b/)[0] : (item.description && item.description.match(/\b\d{5,6}\b/) ? item.description.match(/\b\d{5,6}\b/)[0] : ''));

                                div.innerHTML = `
                                    <div class="suggestion-title" style="font-weight: 700; font-size: 0.9rem; color: var(--gray-900); margin-bottom: 0.25rem; display: flex; align-items: center; justify-content: space-between; gap: 0.35rem; flex-wrap: wrap;">
                                        <span style="display: flex; align-items: center; gap: 0.35rem;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.5" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            ${item.main_text}
                                        </span>
                                        ${pinCode ? `<span class="pin-badge" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue); font-size: 0.72rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid var(--rx-ice-blue); display: inline-flex; align-items: center; gap: 0.25rem;">📍 PIN: ${pinCode}</span>` : ''}
                                    </div>
                                    <div class="suggestion-details" style="font-size: 0.76rem; color: var(--gray-500); line-height: 1.4; display: flex; flex-direction: column; gap: 0.15rem; padding-left: 1.1rem;">
                                        <span class="detail-address" style="color: var(--gray-600);"><strong style="color: var(--gray-400);">Address:</strong> ${secondaryText || item.description}</span>
                                        ${city || state || pinCode ? `
                                        <span class="detail-location" style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 0.15rem; align-items: center;">
                                            ${city ? `<span><strong style="color: var(--gray-400);">City:</strong> <span style="background: var(--gray-100); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--gray-700); font-size: 0.7rem;">${city}</span></span>` : ''}
                                            ${state ? `<span><strong style="color: var(--gray-400);">State:</strong> <span style="background: var(--green-50); padding: 0.1rem 0.4rem; border-radius: 4px; font-weight: 600; color: var(--green-700); font-size: 0.7rem;">${state}</span></span>` : ''}
                                            ${pinCode ? `<span><strong style="color: var(--gray-400);">PIN Code:</strong> <span style="background: var(--rx-cloud-white); padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 700; color: var(--rx-deep-blue); font-size: 0.72rem; border: 1px solid var(--rx-ice-blue);">${pinCode}</span></span>` : ''}
                                        </span>
                                        ` : ''}
                                    </div>
                                `;
                                div.addEventListener('click', () => selectPlace(item.place_id));
                                div.addEventListener('mouseenter', () => div.style.background = 'var(--green-50)');
                                div.addEventListener('mouseleave', () => div.style.background = '');
                                suggestionsBox.appendChild(div);
                            });
                            suggestionsBox.style.display = 'block';
                        });
                }, 300);
            });
            document.addEventListener('click', function(e) { if (e.target !== searchInput && e.target !== suggestionsBox) suggestionsBox.style.display = 'none'; });
        }

        const discoveredBusinesses = <?php echo json_encode(isset($_SESSION['discovered_businesses']) ? $_SESSION['discovered_businesses'] : (isset($_SESSION['discovered_business']) ? [$_SESSION['discovered_business']] : [])); ?>;

        function selectPlace(placeId, googleLocationName = '') {
            if (suggestionsBox) suggestionsBox.style.display = 'none';
            if (searchInput) searchInput.value = '';
            fetch(`index.php?route=api/places/details&place_id=${placeId}`).then(res => res.json()).then(data => {
                if (data.success) {
                    document.getElementById('hidden-name').value = data.name;
                    document.getElementById('hidden-address').value = data.address;
                    document.getElementById('hidden-placeid').value = data.place_id;
                    document.getElementById('hidden-lat').value = data.latitude;
                    document.getElementById('hidden-lng').value = data.longitude;
                    document.getElementById('hidden-phone').value = data.phone || '';
                    document.getElementById('hidden-website').value = data.website || '';
                    document.getElementById('hidden-locationname').value = googleLocationName || '';
                    document.getElementById('preview-name').innerText = data.name;
                    document.getElementById('preview-address').innerText = data.address;
                    document.getElementById('preview-rating').innerText = data.rating ? `★ ${data.rating}` : '';
                    document.getElementById('preview-placeid').innerText = `Place ID: ${data.place_id}`;
                    
                    let pinCode = data.postal_code || '';
                    if (!pinCode && data.address) {
                        const pinMatch = data.address.match(/\b\d{5,6}\b/);
                        if (pinMatch) {
                            pinCode = pinMatch[0];
                        }
                    }
                    const pinEl = document.getElementById('preview-pincode');
                    if (pinEl) {
                        if (pinCode) {
                            pinEl.innerText = `Pin Code: ${pinCode}`;
                            pinEl.style.display = 'inline-block';
                        } else {
                            pinEl.innerText = '';
                            pinEl.style.display = 'none';
                        }
                    }
                    previewPanel.style.display = 'block'; btnGoto2.disabled = false;
                    if (data.category) {
                        const s = document.getElementById('business_type'); let f = false;
                        for (let i = 0; i < s.options.length; i++) { if (s.options[i].value === data.category) { s.selectedIndex = i; f = true; break; } }
                        if (!f) { s.value = 'Other'; document.getElementById('custom-category-group').style.display = 'flex'; document.getElementById('custom_category').value = data.category; }
                    }
                }
            });
        }

        function switchSetupMode(mode) {
            document.getElementById('setup-mode-input').value = mode;
            const cardManual = document.getElementById('card-mode-manual');
            const cardAuto = document.getElementById('card-mode-auto');
            const autoFields = document.getElementById('auto-setup-fields');
            const manualFields = document.getElementById('manual-setup-fields');
            const btnGoto2 = document.getElementById('btn-goto-2');

            if (mode === 'auto') {
                cardAuto.style.borderColor = 'var(--green-500)';
                cardAuto.style.backgroundColor = 'var(--green-50)';
                cardAuto.querySelector('.setup-card-icon').style.backgroundColor = 'var(--green-500)';
                cardAuto.querySelector('.setup-card-icon').style.color = '#fff';
                cardAuto.querySelector('.setup-card-check').style.borderColor = 'var(--green-500)';
                cardAuto.querySelector('.setup-card-check').style.backgroundColor = 'var(--green-500)';
                cardAuto.querySelector('.setup-card-check').style.color = '#fff';

                cardManual.style.borderColor = 'var(--gray-200)';
                cardManual.style.backgroundColor = 'var(--white)';
                cardManual.querySelector('.setup-card-icon').style.backgroundColor = 'var(--gray-100)';
                cardManual.querySelector('.setup-card-icon').style.color = 'var(--gray-500)';
                cardManual.querySelector('.setup-card-check').style.borderColor = 'var(--gray-300)';
                cardManual.querySelector('.setup-card-check').style.backgroundColor = 'transparent';
                cardManual.querySelector('.setup-card-check').style.color = 'transparent';

                autoFields.style.display = 'block';
                manualFields.style.display = 'none';
                
                const hasPlace = document.getElementById('hidden-placeid').value !== '';
                btnGoto2.disabled = !hasPlace;
            } else {
                cardManual.style.borderColor = 'var(--green-500)';
                cardManual.style.backgroundColor = 'var(--green-50)';
                cardManual.querySelector('.setup-card-icon').style.backgroundColor = 'var(--green-500)';
                cardManual.querySelector('.setup-card-icon').style.color = '#fff';
                cardManual.querySelector('.setup-card-check').style.borderColor = 'var(--green-500)';
                cardManual.querySelector('.setup-card-check').style.backgroundColor = 'var(--green-500)';
                cardManual.querySelector('.setup-card-check').style.color = '#fff';

                cardAuto.style.borderColor = 'var(--gray-200)';
                cardAuto.style.backgroundColor = 'var(--white)';
                cardAuto.querySelector('.setup-card-icon').style.backgroundColor = 'var(--gray-100)';
                cardAuto.querySelector('.setup-card-icon').style.color = 'var(--gray-500)';
                cardAuto.querySelector('.setup-card-check').style.borderColor = 'var(--gray-300)';
                cardAuto.querySelector('.setup-card-check').style.backgroundColor = 'transparent';
                cardAuto.querySelector('.setup-card-check').style.color = 'transparent';

                autoFields.style.display = 'none';
                manualFields.style.display = 'block';
                validateManualFields();
            }
        }

        function validateManualFields() {
            const name = document.getElementById('manual-name').value.trim();
            const address = document.getElementById('manual-address').value.trim();
            const reviewLink = document.getElementById('manual-review-link').value.trim();
            const btnGoto2 = document.getElementById('btn-goto-2');

            const isValid = name !== '' && address !== '' && reviewLink !== '';
            btnGoto2.disabled = !isValid;

            if (isValid) {
                document.getElementById('hidden-name').value = name;
                document.getElementById('hidden-address').value = address;
                document.getElementById('hidden-phone').value = document.getElementById('manual-phone').value.trim();
                document.getElementById('hidden-website').value = document.getElementById('manual-website').value.trim();
                document.getElementById('hidden-custom-review-link').value = reviewLink;

                let placeId = document.getElementById('hidden-placeid').value;
                if (!placeId || !placeId.startsWith('manual_')) {
                    const timestamp = Math.floor(Date.now() / 1000);
                    const ownerId = <?php echo json_encode($ownerId); ?>;
                    document.getElementById('hidden-placeid').value = `manual_${timestamp}_${ownerId}`;
                }
            }
        }

        function deselectBusiness() {
            document.getElementById('hidden-name').value = '';
            document.getElementById('hidden-address').value = '';
            document.getElementById('hidden-placeid').value = '';
            document.getElementById('hidden-lat').value = '';
            document.getElementById('hidden-lng').value = '';
            document.getElementById('hidden-phone').value = '';
            document.getElementById('hidden-website').value = '';
            document.getElementById('hidden-locationname').value = '';
            document.getElementById('hidden-custom-review-link').value = '';
            
            document.getElementById('preview-name').innerText = 'Selected Business';
            document.getElementById('preview-address').innerText = '';
            document.getElementById('preview-rating').innerText = '';
            document.getElementById('preview-placeid').innerText = '';
            
            const pinEl = document.getElementById('preview-pincode');
            if (pinEl) {
                pinEl.innerText = '';
                pinEl.style.display = 'none';
            }
            
            previewPanel.style.display = 'none';
            btnGoto2.disabled = true;
        }

        document.getElementById('btn-goto-2')?.addEventListener('click', () => {
            document.getElementById('step-1-view').classList.remove('active');
            document.getElementById('step-2-view').classList.add('active');
            const proceed = document.getElementById('checkout-proceed');
            if (proceed) proceed.disabled = false;
            
            // Update step indicators visually
            const ind1 = document.getElementById('ind-step-1');
            const ind2 = document.getElementById('ind-step-2');
            if (ind1 && ind2) {
                ind1.classList.remove('active');
                ind1.classList.add('completed');
                const num1 = ind1.querySelector('.step-number');
                if (num1) num1.textContent = '✓';

                ind2.classList.remove('completed');
                ind2.classList.add('active');
                const num2 = ind2.querySelector('.step-number');
                if (num2) num2.textContent = '2';
            }
        });
        document.getElementById('btn-backto-1')?.addEventListener('click', () => {
            document.getElementById('step-2-view').classList.remove('active');
            document.getElementById('step-1-view').classList.add('active');
            const proceed = document.getElementById('checkout-proceed');
            if (proceed) proceed.disabled = true;

            // Update step indicators back visually
            const ind1 = document.getElementById('ind-step-1');
            const ind2 = document.getElementById('ind-step-2');
            if (ind1 && ind2) {
                ind1.classList.remove('completed');
                ind1.classList.add('active');
                const num1 = ind1.querySelector('.step-number');
                if (num1) num1.textContent = '1';

                ind2.classList.remove('active');
                ind2.classList.remove('completed');
                const num2 = ind2.querySelector('.step-number');
                if (num2) num2.textContent = '2';
            }
        });

        function copyFunnelUrl() { const i = document.getElementById("funnelUrlInput"); i.select(); navigator.clipboard.writeText(i.value); }

        function connectDiscovered(index) {
            const disc = discoveredBusinesses[index];
            if (!disc) return;
            if (!disc.place_id) { alert('No Place ID. Search manually.'); return; }
            selectPlace(disc.place_id, disc.google_location_name);
            setTimeout(() => btnGoto2?.click(), 500);
        }

        const typeSelect = document.getElementById('business_type'), customCatGroup = document.getElementById('custom-category-group'), customCatInput = document.getElementById('custom_category');
        if (typeSelect && customCatGroup) {
            typeSelect.addEventListener('change', function() {
                if (this.value === 'Other') { customCatGroup.style.display = 'flex'; customCatInput.required = true; }
                else { customCatGroup.style.display = 'none'; customCatInput.required = false; customCatInput.value = ''; }
            });
        }

        // Tag-style inputs initializer
        function initTagsInput(inputId, listId, hiddenId, countId, warningId, maxCount = 5) {
            const input = document.getElementById(inputId);
            const list = document.getElementById(listId);
            const hidden = document.getElementById(hiddenId);
            const countSpan = document.getElementById(countId);
            const warning = document.getElementById(warningId);
            if (!input || !list || !hidden) return;
            
            let tags = [];
            if (hidden.value.trim() !== '') {
                tags = hidden.value.split(',').map(t => t.trim()).filter(t => t !== '');
            }
            
            function render() {
                list.innerHTML = '';
                tags.forEach((tag, idx) => {
                    const chip = document.createElement('div');
                    chip.className = 'tag-chip';
                    chip.innerHTML = `
                        <span>${escapeHtml(tag)}</span>
                        <span class="remove-tag" data-index="${idx}">&times;</span>
                    `;
                    list.appendChild(chip);
                });
                
                hidden.value = tags.join(',');
                if (countSpan) countSpan.textContent = `${tags.length}/${maxCount}`;
                
                if (tags.length >= maxCount) {
                    input.placeholder = '';
                    input.style.display = 'none';
                    if (warning) warning.style.display = 'block';
                } else {
                    input.placeholder = 'Type item and press Enter or comma...';
                    input.style.display = 'inline-block';
                    if (warning) warning.style.display = 'none';
                }
            }
            
            function escapeHtml(str) {
                return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
            }
            
            function addTag(val) {
                if (!val) return;
                const items = val.split(',');
                let addedAny = false;
                items.forEach(rawItem => {
                    const item = rawItem.trim();
                    if (item === '') return;
                    if (tags.length >= maxCount) return;
                    const isDuplicate = tags.some(t => t.toLowerCase() === item.toLowerCase());
                    if (!isDuplicate) {
                        tags.push(item);
                        addedAny = true;
                    }
                });
                if (addedAny || items.length > 1) {
                    input.value = '';
                    render();
                }
            }
            
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addTag(this.value);
                } else if (e.key === 'Backspace' && this.value === '' && tags.length > 0) {
                    tags.pop();
                    render();
                }
            });
            
            input.addEventListener('input', function(e) {
                if (this.value.includes(',')) {
                    addTag(this.value);
                }
            });

            input.addEventListener('blur', function() {
                if (this.value.trim() !== '') {
                    addTag(this.value);
                }
            });
            
            list.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-tag')) {
                    const idx = parseInt(e.target.getAttribute('data-index'));
                    tags.splice(idx, 1);
                    render();
                }
            });
            
            // Allow container focus to focus input
            const container = input.parentElement;
            container.addEventListener('click', function(e) {
                if (e.target === container || e.target === list) {
                    input.focus();
                }
            });
            
            render();
        }

        function toggleFlyerPreview() {
            const previewDiv = document.getElementById('flyer-preview-collapse');
            const btn = document.getElementById('btn-toggle-preview');
            if (previewDiv) {
                if (previewDiv.style.display === 'none') {
                    previewDiv.style.display = 'block';
                    btn.querySelector('span').textContent = 'Hide Flyer Preview';
                } else {
                    previewDiv.style.display = 'none';
                    btn.querySelector('span').textContent = 'Show Flyer Preview';
                }
            }
        }

        // Initialize setup mode as Auto by default on load
        document.addEventListener('DOMContentLoaded', () => {
            switchSetupMode('auto');
            initTagsInput('products-input', 'products-tags-list', 'products-hidden', 'products-count', 'products-warning', 5);
            initTagsInput('staff-input', 'staff-tags-list', 'staff-hidden', 'staff-count', 'staff-warning', 5);

            // Initialize Searchable Language Combobox on Onboarding
            (function initOnboardCombobox() {
                const container = document.getElementById('onboard-lang-combobox');
                const trigger = document.getElementById('onboard-lang-trigger');
                const label = document.getElementById('onboard-lang-label');
                const hiddenInput = document.getElementById('onboard-language-input');
                const searchInput = document.getElementById('onboard-lang-search');
                const options = document.querySelectorAll('#onboard-lang-options .combobox-option');
                const emptyNotice = document.getElementById('onboard-lang-empty');

                if (!container || !trigger) return;

                function toggleDropdown(open) {
                    const isOpen = open !== undefined ? open : !container.classList.contains('open');
                    container.classList.toggle('open', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    if (isOpen) {
                        searchInput.value = '';
                        filterOptions('');
                        setTimeout(() => searchInput.focus(), 50);
                    }
                }

                trigger.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleDropdown();
                });

                document.addEventListener('click', function(e) {
                    if (!container.contains(e.target)) {
                        toggleDropdown(false);
                    }
                });

                function filterOptions(query) {
                    const q = query.trim().toLowerCase();
                    let visibleCount = 0;

                    document.querySelectorAll('#onboard-lang-options .combobox-group-title').forEach(title => {
                        title.style.display = 'none';
                    });

                    options.forEach(opt => {
                        const searchData = opt.getAttribute('data-search') || '';
                        const match = !q || searchData.includes(q);
                        opt.style.display = match ? 'flex' : 'none';
                        if (match) {
                            visibleCount++;
                            let prev = opt.previousElementSibling;
                            while (prev) {
                                if (prev.classList.contains('combobox-group-title')) {
                                    prev.style.display = 'block';
                                    break;
                                }
                                prev = prev.previousElementSibling;
                            }
                        }
                    });

                    if (emptyNotice) {
                        emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
                    }
                }

                searchInput.addEventListener('input', function() {
                    filterOptions(this.value);
                });

                options.forEach(opt => {
                    opt.addEventListener('click', function() {
                        const val = this.getAttribute('data-value');
                        const text = this.querySelector('span:first-child').textContent.trim();
                        const nativeText = this.querySelector('.combobox-option-native').textContent.trim();
                        
                        hiddenInput.value = val;
                        label.textContent = text === nativeText ? text : `${text} (${nativeText})`;

                        options.forEach(o => o.classList.remove('selected'));
                        this.classList.add('selected');

                        toggleDropdown(false);
                    });
                });
            })();
        });
    </script>
    <?php endif; ?>
</body>
</html>
