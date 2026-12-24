<?php
/**
 * funnel.php
 * Customer Review Funnel template - Mobile Optimized.
 */

global $db;
$placeId = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';

if (empty($placeId)) {
    http_response_code(400);
    exit('Invalid Funnel Access: Place ID is missing.');
}

$business = null;
$isExpired = false;

try {
    $business = $db->getBusinessByPlaceId($placeId);
    if (!$business) {
        http_response_code(404);
        echo '<div style="background:var(--rx-cloud-white,#F5FAFF); color:var(--rx-navy,#021024); padding:2rem; font-family:sans-serif; text-align:center; min-height:100vh; display:flex; align-items:center; justify-content:center; flex-direction:column;"><h2 style="font-size:1.5rem;margin-bottom:0.5rem;">Business Profile Not Found</h2><p style="color:var(--rx-text-secondary);">This review link is inactive or has been removed.</p></div>';
        exit;
    }

    // Check plan expiration
    if (isset($business['owner_id'])) {
        $owner = $db->getUserById($business['owner_id']);
        if (!$owner || !empty($business['archived_at']) || in_array($owner['status'] ?? '', ['suspended','pending'], true)) {
            http_response_code(403);
            exit('This store’s review link is unavailable.');
        }
        if ($owner) {
            require_once __DIR__ . '/../../modules/auth/auth.php';
            if (AuthController::requiresInitialPayment($owner)) $isExpired = true;
            if (!empty($owner['plan_expires_at'])) {
                $expiryTime = strtotime($owner['plan_expires_at']);
                if ($expiryTime < time()) {
                    $isExpired = true;
                    try {
                        $db->updateUserPlanDetails($owner['id'], $owner['payment_plan'], 'expired', $owner['plan_expires_at']);
                    } catch (Exception $dbEx) {
                        // ignore nested non-fatal update error
                    }
                }
            }
            if (($owner['plan_status'] ?? '') === 'expired' || ($owner['plan_status'] ?? '') === 'inactive') {
                $isExpired = true;
            }
        }
    }
} catch (Exception $e) {
    write_debug_log('Funnel DB Error', "Database access error: " . $e->getMessage());
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Service Unavailable | Reviqx AI</title>

        <style>
            body {
                margin: 0; padding: 0; font-family: var(--rx-font-body);
                background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-soft-blue) 100%);
                min-height: 100vh; display: flex; align-items: center; justify-content: center; color: var(--rx-navy);
            }
            .error-card {
                background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.4); border-radius: 20px;
                padding: 3rem 2rem; max-width: 480px; width: 90%; text-align: center;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            }
            .icon-wrapper {
                width: 72px; height: 72px; background: #fffbeb; color: #d97706;
                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;
            }
            h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 1rem; color: var(--rx-navy); }
            p { font-size: 0.95rem; color: var(--rx-deep-blue); line-height: 1.6; margin-bottom: 2rem; }
            .btn {
                display: inline-block; background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
                color: var(--rx-white); padding: 0.85rem 2rem; border-radius: 12px; text-decoration: none;
                font-weight: 700; box-shadow: 0 4px 14px rgba(52, 168, 83, 0.3); transition: all 0.2s;
            }
            .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(52, 168, 83, 0.4); }
        </style>
    <link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
    <body>
        <div class="error-card">
            <div class="icon-wrapper">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <h1>Service Temporarily Offline</h1>
            <p>We are experiencing a brief database connection update. Please refresh the page in a few moments to leave your review.</p>
            <a href="javascript:location.reload();" class="btn">Refresh Page</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

if ($isExpired) {
    $redirectUrl = !empty($business['review_link']) ? $business['review_link'] : (!empty($business['custom_review_link']) ? $business['custom_review_link'] : "https://search.google.com/local/writereview?placeid=" . urlencode($placeId));
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="refresh" content="3;url=<?php echo htmlspecialchars($redirectUrl); ?>">
        <title>Plan Expired | Redirecting...</title>

        <style>
            body {
                margin: 0;
                padding: 0;
                font-family: var(--rx-font-body);
                background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-soft-blue) 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--rx-navy);
            }
            .expired-card {
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.6);
                border-radius: 20px;
                padding: 2.5rem 2rem;
                max-width: 480px;
                width: 90%;
                text-align: center;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            }
            .icon-wrapper {
                width: 64px;
                height: 64px;
                background: #fef3c7;
                color: #d97706;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 1.25rem;
            }
            h1 {
                font-size: 1.4rem;
                font-weight: 800;
                margin-bottom: 0.75rem;
                color: var(--rx-navy);
            }
            p {
                font-size: 0.95rem;
                color: var(--rx-deep-blue);
                line-height: 1.6;
                margin-bottom: 1.5rem;
            }
            .redirect-notice {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                font-size: 0.95rem;
                font-weight: 600;
                color: var(--rx-deep-blue);
                background: var(--rx-cloud-white);
                padding: 0.6rem 1.2rem;
                border-radius: 999px;
                border: 1px solid var(--rx-ice-blue);
                margin-bottom: 1.5rem;
            }
            .btn {
                display: inline-block;
                background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
                color: var(--rx-white);
                padding: 0.75rem 1.75rem;
                border-radius: 12px;
                text-decoration: none;
                font-weight: 700;
                font-size: 0.9rem;
                box-shadow: 0 4px 14px rgba(52, 168, 83, 0.3);
                transition: transform 0.2s, box-shadow 0.2s;
            }
            .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(52, 168, 83, 0.4);
            }
            .spinner-ring {
                width: 14px;
                height: 14px;
                border: 2px solid var(--rx-ice-blue);
                border-top-color: var(--rx-deep-blue);
                border-radius: 50%;
                display: inline-block;
                animation: spin 1s linear infinite;
            }
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
        </style>
    <link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
    <body>
        <div class="expired-card">
            <div class="icon-wrapper">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h1>Plan Expired</h1>
            <div class="redirect-notice">
                <span class="spinner-ring"></span>
                <span>Redirecting you to Google Reviews in <span id="redirect-timer">3</span> seconds...</span>
            </div>
            <div>
                <a href="<?php echo htmlspecialchars($redirectUrl); ?>" class="btn" id="direct-link">Click here if not redirected automatically</a>
            </div>
        </div>

        <script>
            var countdown = 3;
            var timerElem = document.getElementById('redirect-timer');
            var targetUrl = <?php echo json_encode($redirectUrl); ?>;

            var countdownInterval = setInterval(function() {
                countdown--;
                if (timerElem && countdown >= 0) {
                    timerElem.textContent = countdown;
                }
                if (countdown <= 0) {
                    clearInterval(countdownInterval);
                    window.location.href = targetUrl;
                }
            }, 1000);

            setTimeout(function() {
                window.location.href = targetUrl;
            }, 3000);
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Log initial landing Page Click Metric
try {
    $db->incrementMetric($placeId, 'click');
} catch (Exception $metricEx) {
    write_debug_log('Funnel Metric Error', "Failed to increment click metric: " . $metricEx->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['funnel_form_load_time'] = time();
// Count one visit per store in the current session, without storing a visitor identifier.
if (empty($_SESSION['store_visits'][$placeId])) {
    try {
        if ($db->incrementMetric($placeId, 'visit_session')) {
            $_SESSION['store_visits'][$placeId] = true;
        }
    } catch (Exception $e) {
        write_debug_log('Funnel Metric Error', 'Could not record visit session.');
    }
}


$enableNegativeManagement = !empty($business['enable_negative_review_management']);
$redirectUrl = !empty($business['review_link']) ? $business['review_link'] : (!empty($business['custom_review_link']) ? $business['custom_review_link'] : "https://search.google.com/local/writereview?placeid=" . urlencode($placeId));

require_once __DIR__ . '/../../modules/ai/languages.php';
require_once __DIR__ . '/../../modules/business/social_platforms.php';
$activeSocialLinks = SocialPlatforms::getActiveLinks($business['social_links'] ?? '');

// Load business services, products, staff names, and language preferences
$aiReviewInfo = [
    'services' => [],
    'products' => [],
    'staff' => [],
    'language' => 'English',
    'allow_customer_lang' => false,
    'customer_languages' => []
];
if (!empty($business['ai_review_info'])) {
    $decodedAi = json_decode($business['ai_review_info'], true);
    if (is_array($decodedAi)) {
        $aiReviewInfo = array_merge($aiReviewInfo, $decodedAi);
    }
}
$servicesList = array_values(array_unique(array_filter(array_map('trim', (array)($aiReviewInfo['services'] ?? [])))));
$productsList = array_values(array_unique(array_filter(array_map('trim', (array)($aiReviewInfo['products'] ?? [])))));
$keywordsList = array_values(array_unique(array_filter(array_map('trim', (array)($aiReviewInfo['keywords'] ?? [])))));
$staffList    = array_values(array_unique(array_filter(array_map('trim', (array)($aiReviewInfo['staff'] ?? [])))));

// Quick highlight chips (configurable / hideable from Review Settings)
$showHighlightChips = array_key_exists('show_highlight_chips', $aiReviewInfo) ? !empty($aiReviewInfo['show_highlight_chips']) : true;
$highlightChipsList = array_key_exists('highlight_chips', $aiReviewInfo)
    ? array_values(array_unique(array_filter(array_map('trim', (array)$aiReviewInfo['highlight_chips']))))
    : ['Great Service', 'Friendly Staff', 'Top Quality', 'Quick Response', 'Great Value', 'Highly Recommended'];

// Randomly rotate selection points placement on each load to reduce similar generated reviews
if (!empty($highlightChipsList) && count($highlightChipsList) > 1) {
    shuffle($highlightChipsList);
}
if (!empty($keywordsList) && count($keywordsList) > 1) {
    shuffle($keywordsList);
}
if (!empty($staffList) && count($staffList) > 1) {
    shuffle($staffList);
}
if (!empty($servicesList) && count($servicesList) > 1) {
    shuffle($servicesList);
}
if (!empty($productsList) && count($productsList) > 1) {
    shuffle($productsList);
}

$allowCustomerLang = !empty($aiReviewInfo['allow_customer_lang']);
$defaultReviewLang = (!empty($aiReviewInfo['language']) && AILanguages::isValid($aiReviewInfo['language'])) ? $aiReviewInfo['language'] : 'English';

$funnelDisplayLangs = [];
if ($allowCustomerLang && !empty($aiReviewInfo['customer_languages'])) {
    foreach ((array)$aiReviewInfo['customer_languages'] as $cLang) {
        $trimmedLang = trim($cLang);
        if (AILanguages::isValid($trimmedLang) && !in_array($trimmedLang, $funnelDisplayLangs)) {
            $funnelDisplayLangs[] = $trimmedLang;
        }
    }
    if (!empty($funnelDisplayLangs)) {
        if (!in_array($defaultReviewLang, $funnelDisplayLangs)) {
            array_unshift($funnelDisplayLangs, $defaultReviewLang);
        } else {
            $funnelDisplayLangs = array_values(array_unique(array_merge([$defaultReviewLang], $funnelDisplayLangs)));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#34A853">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Review <?php echo htmlspecialchars($business['business_name']); ?></title>
    <meta name="description" content="Share your verified customer review and feedback for <?php echo htmlspecialchars($business['business_name']); ?> on Google.">
    <meta name="robots" content="noindex, follow">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url']); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/style.css">
    <style>
        :root {
            --font-display: 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-body: var(--rx-font-body);
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-400: #FBBC05;
            --red-500: #DC2626;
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
            --shadow-lg: 0 8px 28px rgba(52,168,83,0.3);
            --shadow-xl: 0 20px 60px rgba(0,0,0,0.12);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 24px;
            --radius-full: 999px;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }

        *, *::before, *::after {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background: var(--gray-50);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 0;
            margin: 0;
            color: var(--gray-900);
            font-family: var(--font-body);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            position: relative;
            overscroll-behavior: none;
        }

        /* ── Subtle ambient background ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 70% 40% at 50% -5%, rgba(52, 168, 83, 0.06) 0%, transparent 60%),
                radial-gradient(ellipse 40% 30% at 80% 90%, rgba(52, 168, 83, 0.04) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        /* ── Container ── */
        .funnel-container {
            width: 100%;
            max-width: 480px;
            padding: 0.4rem 0.5rem calc(0.6rem + var(--safe-bottom));
            position: relative;
            z-index: 1;
        }

        /* ── Top bar ── */
        .funnel-topbar {
            display: none;
            align-items: center;
            justify-content: center;
            padding: 0.35rem 0 0.3rem;
            margin-bottom: 0.1rem;
        }

        .funnel-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .funnel-brand-icon {
            width: 26px;
            height: 26px;
            background: var(--green-gradient);
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(52,168,83,0.2);
        }

        .funnel-brand-text {
            font-family: var(--font-display);
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--gray-400);
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .funnel-brand-text .brand-ai {
            color: var(--amber-400);
            font-weight: 700;
        }

        /* ── Card ── */
        .funnel-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(17,24,39,0.12), 0 4px 14px rgba(17,24,39,0.06);
        }

        /* ── Business header inside card ── */
        .funnel-header {
            background: var(--green-gradient);
            padding: 1.15rem 1.25rem 1.25rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .funnel-header::before {
            content: '';
            position: absolute;
            top: -40px;
            right: -40px;
            width: 140px;
            height: 140px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
            pointer-events: none;
        }

        .funnel-header::after {
            content: '';
            position: absolute;
            bottom: -30px;
            left: -25px;
            width: 100px;
            height: 100px;
            background: rgba(0,0,0,0.06);
            border-radius: 50%;
            pointer-events: none;
        }

        .business-logo-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            border: 2.5px solid rgba(255,255,255,0.35);
            color: var(--rx-white);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.4rem;
            position: relative;
            z-index: 1;
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .funnel-biz-name {
            margin: 0 0 0.15rem;
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--rx-white);
            letter-spacing: -0.01em;
            position: relative;
            z-index: 1;
            text-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }

        .funnel-biz-address {
            color: rgba(255,255,255,0.75);
            font-size: 0.68rem;
            font-weight: 500;
            margin: 0;
            position: relative;
            z-index: 1;
            line-height: 1.35;
            padding: 0 0.5rem;
        }

        /* ── Stars decoration ── */
        .funnel-stars {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
            margin-top: 0.4rem;
            position: relative;
            z-index: 1;
        }

        .funnel-stars svg {
            width: 13px;
            height: 13px;
            fill: rgba(255,255,255,0.9);
            filter: drop-shadow(0 1px 2px rgba(0,0,0,0.15));
        }

        /* ── Card body ── */
        .funnel-body {
            padding: 1rem ;
        }

        /* ── Step system ── */
        .funnel-step { display: none; }
        .funnel-step.active { display: block; }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .funnel-step.active { animation: fadeSlideUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

        /* ── Step heading ── */
        .step-title {
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0 0 0.25rem;
            letter-spacing: -0.01em;
            line-height: 1.3;
        }

        .step-subtitle {
            color: var(--gray-500);
            font-family: var(--font-body);
            font-size: 0.8rem;
            font-weight: 400;
            margin: 0 0 0.6rem;
            line-height: 1.45;
        }

        /* ── Chips ── */
        .chips-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.7rem;
        }

        .keyword-chip {
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-full);
            padding: 0.4rem 0.75rem;
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--gray-700);
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: var(--font-display);
            user-select: none;
            -webkit-user-select: none;
            touch-action: manipulation;
            -webkit-touch-callout: none;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
        }

        .keyword-chip:active { 
            transform: scale(0.95); 
            transition: transform 0.1s ease;
        }

        .keyword-chip.selected:active {
            transform: scale(0.95);
        }

        /* ── Custom Item Tag Chips (Services, Products, Staff) ── */
        .tag-category-block {
            text-align: center;
            margin-top: 1rem;
        }

        .tag-category-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin: 0 0 0.5rem;
        }

        .tag-category-title::before,
        .tag-category-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--green-200);
        }

        .tag-category-title .section-divider-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .custom-item-chip {
            font-family: var(--font-display) !important;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.4rem 0.75rem;
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--gray-700);
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: 999px;
            cursor: pointer;
            user-select: none;
            font-family: var(--font-body);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            -webkit-tap-highlight-color: transparent;
        }

        .custom-item-chip:hover {
            background: var(--gray-100);
            border-color: var(--gray-300);
            transform: translateY(-1px);
        }

        .custom-item-chip:active {
            transform: scale(0.96);
        }

        /* ── Selected state: communicated by background color only ── */
        .keyword-chip.selected {
            background: var(--green-gradient);
            color: var(--rx-white);
            border-color: transparent;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.32);
        }

        .custom-item-chip.selected {
            background: var(--green-gradient);
            color: var(--rx-white);
            border-color: transparent;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.32);
        }

        /* ── Form fields ── */
        .form-group {
            text-align: left;
            margin-bottom: 0.5rem;
        }

        .form-label {
            display: block;
            font-family: var(--font-display);
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--gray-500);
            margin-bottom: 0.3rem;
        }

        .form-control {
            width: 100%;
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.5rem 0.7rem;
            font-size: 0.8rem;
            font-weight: 400;
            font-family: var(--font-body);
            color: var(--gray-900);
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            -webkit-appearance: none;
            appearance: none;
        }

        .form-control::placeholder { color: var(--gray-300); }

        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.1);
        }

        textarea.form-control {
            height: 56px;
            resize: none;
            line-height: 1.45;
        }

        /* ── Primary CTA button ── */
        .btn-primary {
            width: 100%;
            margin-top: 0.55rem;
            padding: 0.65rem 1.25rem;
            background: var(--green-gradient);
            border: none;
            border-radius: var(--radius-md);
            color: var(--rx-white);
            font-family: var(--font-display);
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 16px rgba(52, 168, 83, 0.35);
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .btn-primary:active {
            transform: scale(0.97);
            box-shadow: 0 2px 8px rgba(52, 168, 83, 0.25);
            transition: transform 0.1s ease;
        }

        /* ── Outline + Secondary buttons ── */
        .btn-outline {
            flex: 1;
            padding: 0.65rem 0.9rem;
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            color: var(--gray-700);
            font-family: var(--font-display);
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            touch-action: manipulation;
            white-space: nowrap;
        }

        .btn-outline:active {
            background: var(--gray-50);
            transform: scale(0.97);
            transition: transform 0.1s ease;
        }

        .btn-secondary {
            flex: 1.2;
            padding: 0.65rem 0.9rem;
            background: var(--green-50);
            border: 1.5px solid var(--green-200);
            border-radius: var(--radius-sm);
            color: var(--green-700);
            font-family: var(--font-display);
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            touch-action: manipulation;
            white-space: nowrap;
        }

        .btn-secondary:active {
            background: var(--green-100);
            transform: scale(0.97);
            transition: transform 0.1s ease;
        }

        /* ── Review suggestion cards ── */
        .review-suggestion-card {
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 0.6rem 0.75rem 0.55rem;
            margin-bottom: 0.45rem;
            text-align: left;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            touch-action: manipulation;
        }

        .review-suggestion-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: var(--green-gradient);
            opacity: 0;
            transition: opacity 0.2s ease;
            border-radius: 3px 0 0 3px;
        }

        .review-suggestion-card:active {
            border-color: var(--green-200);
            background: var(--green-50);
            transform: scale(0.98);
            box-shadow: var(--shadow-md);
            transition: transform 0.1s ease;
        }

        .review-suggestion-card:active::before {
            opacity: 1;
        }

        .review-suggestion-card.copied {
            background: var(--green-50);
            border-color: var(--green-200);
            animation: copiedPulse 0.5s ease;
        }

        .review-suggestion-card.copied::before {
            opacity: 1;
        }

        @keyframes copiedPulse {
            0% { transform: scale(1); }
            50% { transform: scale(0.97); }
            100% { transform: scale(1); }
        }

        .review-card-text {
            font-family: var(--font-body);
            font-size: 0.8rem;
            font-weight: 400;
            margin-bottom: 0.4rem;
            line-height: 1.5;
            color: var(--gray-700);
        }

        .review-card-cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .review-card-badge {
            font-family: var(--font-display);
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--green-700);
            background: var(--green-100);
            border: 1px solid var(--green-200);
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .review-card-arrow {
            font-family: var(--font-display);
            font-size: 0.7rem;
            color: var(--green-500);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.2rem;
        }

        /* ── Loader ── */
        .loader-wrapper {
            text-align: center;
            padding: 1rem 0.85rem;
        }

        .ai-pulse-indicator {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(52, 168, 83, 0.1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.85rem;
            position: relative;
        }

        .pulse-ring {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid rgba(52, 168, 83, 0.4);
            animation: aiPulse 1.8s infinite ease-in-out;
        }

        @keyframes aiPulse {
            0% { transform: scale(0.9); opacity: 1; }
            50% { transform: scale(1.15); opacity: 0.5; }
            100% { transform: scale(1.3); opacity: 0; }
        }

        @keyframes fillProgress {
            0% { width: 0%; }
            15% { width: 25%; }
            40% { width: 60%; }
            75% { width: 85%; }
            100% { width: 100%; }
        }

        .ai-loading-text {
            font-family: var(--font-body);
            font-size: 0.8rem;
            color: var(--gray-500);
            text-align: center;
            font-weight: 500;
        }

        /* ── Step 2 header ── */
        .step2-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 0.6rem;
            gap: 0.75rem;
        }

        .step2-header-text { flex: 1; }

        /* ── Button row ── */
        .btn-row {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.6rem;
        }

        /* ── Divider ── */
        .section-divider {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0.6rem 0 0.55rem;
        }

        .section-divider::before,
        .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--green-200);
        }

        .section-divider-label {
            font-family: var(--font-display);
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--gray-400);
            white-space: nowrap;
        }

        /* ── Toast notification ── */
        .toast {
            position: fixed;
            bottom: calc(1.5rem + var(--safe-bottom));
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: var(--gray-900);
            color: var(--rx-white);
            padding: 0.65rem 1.1rem;
            border-radius: var(--radius-full);
            font-family: var(--font-body);
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 100;
            pointer-events: none;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            white-space: nowrap;
        }

        .toast.show {
            transform: translateX(-50%) translateY(0);
        }

        .toast.success {
            background: var(--green-600);
        }

        /* ── Social Media Icons Section (Bottom of Review Flow) ── */
        .funnel-social-section {
            width: 100%;
            background: radial-gradient(circle at 50% 0%, rgba(255, 255, 255, 0.16), transparent 75%),
                        linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 60%, var(--rx-navy) 100%);
            padding: 0.45rem 0.6rem;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .funnel-social-section::before {
            content: "";
            position: absolute;
            top: -20px;
            right: -20px;
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            pointer-events: none;
        }

        .funnel-social-icons-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            flex-wrap: wrap;
            width: 100%;
            margin: 0;
            padding: 0;
        }

        .funnel-social-icon-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--rx-white);
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-sizing: border-box;
            flex-shrink: 0;
            margin: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .funnel-social-icon-btn:hover,
        .funnel-social-icon-btn:focus {
            background: var(--rx-white);
            color: var(--rx-navy);
            border-color: var(--rx-white);
            transform: translateY(-2px) scale(1.08);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .funnel-social-icon-btn:active {
            transform: translateY(0) scale(0.96);
        }

        .funnel-social-icon-btn svg {
            width: 15px;
            height: 15px;
            fill: currentColor;
            display: block;
            transition: transform 0.2s ease;
        }

        .funnel-social-icon-btn:hover svg {
            transform: scale(1.05);
        }

        /* ── Footer note ── */
        .funnel-footer-note {
            text-align: center;
            margin-top: 0.5rem;
            font-family: var(--font-body);
            font-size: 0.64rem;
            color: var(--rx-text-secondary);
            font-weight: 500;
            padding-bottom: var(--safe-bottom);
        }

        .funnel-footer-note a {
            font-family: var(--font-display);
            color: var(--green-600);
            text-decoration: none;
            font-weight: 700;
        }

        /* ── Responsive ── */
        @media (max-width: 380px) {
            .funnel-body { padding: 0.7rem 0.8rem 0.75rem; }
            .funnel-header { padding: 0.95rem 1.05rem 1.1rem; }
            .funnel-biz-name { font-size: 0.95rem; }
            .funnel-biz-address { font-size: 0.65rem; }
            .keyword-chip, .custom-item-chip { font-size: 0.66rem; padding: 0.35rem 0.65rem; }
            .step-title { font-size: 1.02rem; }
            .step-subtitle { font-size: 0.72rem; }
            .business-logo-avatar { width: 40px; height: 40px; font-size: 1.15rem; }
        }

        @media (min-height: 750px) {
            body { align-items: center; }
        }

        @media (min-width: 600px) {
            body { align-items: center; padding: 1.25rem 1rem; }
            .funnel-container { padding: 0 1rem 1.25rem; }
        }

        @media (min-width: 768px) {
            .funnel-header { padding: 1.4rem 1.6rem 1.5rem; }
            .funnel-body { padding: 1.1rem 1.35rem 1.1rem; }
            .funnel-biz-name { font-size: 1.2rem; }
            .keyword-chip, .custom-item-chip { font-size: 0.76rem; padding: 0.45rem 0.85rem; }
        }
        /* Star Rating selector styles */
        .rating-stars-container {
            display: flex;
            justify-content: center;
            gap: 0.6rem;
            margin: 1.25rem 0;
        }
        .star-item {
            width: 38px;
            height: 38px;
            cursor: pointer;
            transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            user-select: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .star-item .star-svg {
            width: 100%;
            height: 100%;
            fill: var(--rx-border);
            stroke: var(--rx-border);
            stroke-width: 1.5px;
            transition: fill 0.25s, stroke 0.25s, filter 0.25s;
        }
        .star-item.active .star-svg {
            fill: #FFB800;
            stroke: #E0A000;
            filter: drop-shadow(0 4px 10px rgba(251, 188, 5, 0.45));
        }
        .star-item:active {
            transform: scale(0.85);
        }
        .star-item.active {
            transform: scale(1.18);
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="funnel-container">

        <!-- Brand top bar -->
        <div class="funnel-topbar">
            <div class="funnel-brand">
                <div class="funnel-brand-icon">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                </div>
                <span class="funnel-brand-text">Reviqx <span class="brand-ai">AI</span></span>
            </div>
        </div>

        <div class="funnel-card">

            <!-- Business header -->
            <div class="funnel-header">
                <h2 class="funnel-biz-name"><?php echo htmlspecialchars($business['business_name']); ?></h2>
                <p class="funnel-biz-address"><?php echo htmlspecialchars($business['address']); ?></p>
                <div class="funnel-stars">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Card body -->
            <div class="funnel-body">

                <!-- STEP 0: Star Rating -->
                <div class="funnel-step <?php echo $enableNegativeManagement ? 'active' : ''; ?>" id="step-rating" style="<?php echo $enableNegativeManagement ? 'display: block;' : 'display: none;'; ?>">
                    <h3 class="step-title">How would you rate your experience?</h3>
                    <p class="step-subtitle">Tap a star to choose your rating.</p>
                    
                    <div class="rating-stars-container">
                        <span class="star-item" data-rating="1" onclick="selectFunnelRating(1)">
                            <svg viewBox="0 0 24 24" class="star-svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <span class="star-item" data-rating="2" onclick="selectFunnelRating(2)">
                            <svg viewBox="0 0 24 24" class="star-svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <span class="star-item" data-rating="3" onclick="selectFunnelRating(3)">
                            <svg viewBox="0 0 24 24" class="star-svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <span class="star-item" data-rating="4" onclick="selectFunnelRating(4)">
                            <svg viewBox="0 0 24 24" class="star-svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                        <span class="star-item" data-rating="5" onclick="selectFunnelRating(5)">
                            <svg viewBox="0 0 24 24" class="star-svg"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </span>
                    </div>

                    <div style="display: none;">
                        <button type="button" class="btn-primary" id="btn-rating-continue" disabled style="opacity: 0.5; width: 100%; justify-content: center;" onclick="confirmFunnelRating()">Continue</button>
                    </div>
                </div>

                <!-- STEP 0.5: Low Rating Private Feedback Form -->
                <div class="funnel-step" id="step-low-rating-feedback" style="display: none;">
                    <h3 class="step-title">We value your feedback</h3>
                    <p class="step-subtitle">Please let us know how we can improve our service.</p>

                    <div class="form-group" style="margin-top: 0.5rem;">
                        <label class="form-label" for="low-rating-name">Your Name <span style="color:#EA4335;">*</span></label>
                        <input type="text" class="form-control" id="low-rating-name" placeholder="Enter your name" required style="width: 100%; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.5rem 0.7rem; font-family: var(--font-body); font-size: 0.8rem; font-weight: 400; outline: none; transition: border-color 0.2s;" oninput="validateLowFeedback()">
                    </div>

                    <div class="form-group" style="margin-top: 0.5rem;">
                        <label class="form-label" for="low-rating-contact">Contact Number <span style="opacity:.5;font-weight:500;text-transform:none;letter-spacing:0">(Optional)</span></label>
                        <input type="tel" class="form-control" id="low-rating-contact" placeholder="Enter your phone number" style="width: 100%; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.5rem 0.7rem; font-family: var(--font-body); font-size: 0.8rem; font-weight: 400; outline: none; transition: border-color 0.2s;">
                    </div>

                    <div class="form-group" style="margin-top: 0.5rem;">
                        <label class="form-label" for="low-rating-comment">Please describe your experience <span style="color:#EA4335;">*</span></label>
                        <textarea class="form-control" id="low-rating-comment" placeholder="Your feedback and suggestions..." style="height: 80px; width: 100%; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.5rem 0.7rem; font-family: var(--font-body); font-size: 0.8rem; font-weight: 400; outline: none; transition: border-color 0.2s;" oninput="validateLowFeedback()"></textarea>
                    </div>

                    <?php
                    require_once __DIR__ . '/../../modules/security/honeypot.php';
                    echo Honeypot::renderCaptcha('funnel_form', 'Human Check');
                    ?>

                    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.85rem;">
                        <button type="button" class="btn-primary" id="btn-submit-low-feedback" disabled style="opacity: 0.5; width: 100%; justify-content: center; margin-top: 0;" onclick="submitLowRatingFeedback()">Submit Feedback</button>
                    </div>
                </div>

                <!-- STEP 0.75: Low Rating Private Feedback Success -->
                <div class="funnel-step" id="step-low-rating-success" style="display: none;">
                    <div style="text-align: center; padding: 0.75rem 0;">
                        <div style="width:48px; height:48px; background:var(--green-50); color:var(--green-600); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 0.75rem; border:1px solid var(--green-100); font-size: 1.35rem; font-weight: 700;">✓</div>
                        <h3 class="step-title">Thank you for your feedback!</h3>
                        <p class="step-subtitle">Your comments have been shared privately with our management team to help us improve.</p>
                    </div>
                </div>

                <!-- STEP 1: Preferences -->
                <div class="funnel-step <?php echo !$enableNegativeManagement ? 'active' : ''; ?>" id="step-preferences" style="<?php echo !$enableNegativeManagement ? 'display: block;' : 'display: none;'; ?>">
                    <h3 class="step-title">What did you like about your experience?</h3>
                    <p class="step-subtitle">Tap the highlights that match — we'll write a great review for you.</p>

                    <?php if ($showHighlightChips && !empty($highlightChipsList)): ?>
                    <div class="chips-container" id="highlights-container">
                        <?php foreach ($highlightChipsList as $hc): ?>
                            <span class="keyword-chip" data-val="<?php echo htmlspecialchars($hc); ?>"><?php echo htmlspecialchars($hc); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Business Keywords Tags (Displayed ONLY if saved by business owner) -->
                    <?php if (!empty($keywordsList)): ?>
                        <div class="tag-category-block">
                            <div class="tag-category-title">
                                <span class="section-divider-label">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                                    Keywords
                                </span>
                            </div>
                            <div class="chips-container" id="keywords-container">
                                <?php foreach ($keywordsList as $kw): ?>
                                    <span class="custom-item-chip keyword-item-chip" data-type="keyword" data-val="<?php echo htmlspecialchars($kw); ?>">
                                        <?php echo htmlspecialchars($kw); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Business Services Tags (Displayed ONLY if saved by business owner) -->
                    <?php if (!empty($servicesList)): ?>
                        <div class="tag-category-block">
                            <div class="tag-category-title">
                                <span class="section-divider-label">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                    Services
                                </span>
                            </div>
                            <div class="chips-container" id="services-container">
                                <?php foreach ($servicesList as $srv): ?>
                                    <span class="custom-item-chip service-chip" data-type="service" data-val="<?php echo htmlspecialchars($srv); ?>">
                                        💼 <?php echo htmlspecialchars($srv); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Business Products Tags (Displayed ONLY if saved by business owner) -->
                    <?php if (!empty($productsList)): ?>
                        <div class="tag-category-block">
                            <div class="tag-category-title">
                                <span class="section-divider-label">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                    Products Purchased
                                </span>
                            </div>
                            <div class="chips-container" id="products-container">
                                <?php foreach ($productsList as $prod): ?>
                                    <span class="custom-item-chip product-chip" data-type="product" data-val="<?php echo htmlspecialchars($prod); ?>">
                                        <?php echo htmlspecialchars($prod); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Business Staff Tags (Displayed ONLY if saved by business owner) -->
                    <?php if (!empty($staffList)): ?>
                        <div class="tag-category-block">
                            <div class="tag-category-title">
                                <span class="section-divider-label">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    Staff Who Assisted You
                                </span>
                            </div>
                            <div class="chips-container" id="staff-container">
                                <?php foreach ($staffList as $stf): ?>
                                    <span class="custom-item-chip staff-chip" data-type="staff" data-val="<?php echo htmlspecialchars($stf); ?>">
                                        👤 <?php echo htmlspecialchars($stf); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Choose Review Language Tags (Placed just above Tell us more section) -->
                    <?php if ($allowCustomerLang && !empty($funnelDisplayLangs)): ?>
                        <div class="tag-category-block" id="language-category-block">
                            <div class="tag-category-title">
                                <span class="section-divider-label">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                    Review Language
                                </span>
                            </div>
                            <div class="chips-container" id="language-container">
                                <?php foreach ($funnelDisplayLangs as $lKey): 
                                    $lMeta = AILanguages::get($lKey);
                                    $dName = $lMeta ? $lMeta['name'] : $lKey;
                                    $nName = $lMeta ? $lMeta['native'] : '';
                                    $isDef = ($lKey === $defaultReviewLang);
                                ?>
                                    <span class="custom-item-chip lang-chip <?php echo $isDef ? 'selected' : ''; ?>" data-type="language" data-val="<?php echo htmlspecialchars($lKey); ?>">
                                        🌐 <?php echo htmlspecialchars($dName); ?><?php if ($nName && $nName !== $dName): ?> (<?php echo htmlspecialchars($nName); ?>)<?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="section-divider"><span class="section-divider-label">Tell us more</span></div>

                    <div class="form-group">
                        <label class="form-label" for="experience-highlight">Tell us about your experience <span style="opacity:.5;font-weight:500;text-transform:none;letter-spacing:0">(Optional)</span></label>
                        <textarea class="form-control" id="experience-highlight" placeholder="What stood out? (e.g., prompt service, polite staff, great quality, smooth process)..." maxlength="500" style="height: 56px;"></textarea>
                    </div>

                    <button type="button" class="btn-primary" onclick="generateAIReviews()">✨ Generate Review Drafts</button>
                </div>

                <!-- STEP 2: AI Selection -->
                <div class="funnel-step" id="step-ai-selection">
                    <div class="step2-header">
                        <div class="step2-header-text">
                            <h3 class="step-title">Select Your Review</h3>
                            <p class="step-subtitle" style="margin-bottom:0;">Choose your favorite review draft below to copy and post to Google.</p>
                        </div>
                    </div>

                    <div id="ai-loading" style="display: none;">
                        <div class="loader-wrapper">
                            <!-- Animated Pulse Indicator -->
                            <div class="ai-pulse-indicator">
                                <div class="pulse-ring"></div>
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#34A853" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="position: relative; z-index: 2; display: block; margin: auto;"><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                            </div>
                            <h4 style="font-family: var(--font-display); font-size: 1rem; font-weight: 700; color: var(--gray-900); margin: 0 0 0.35rem; letter-spacing: -0.01em;">AI Is Writing For You</h4>
                            <p class="ai-loading-text" style="margin-bottom: 0.85rem;">Crafting review drafts based on your selection...</p>
                            
                            <!-- Animated Progress Bar -->
                            <div style="width: 100%; max-width: 220px; height: 6px; background: var(--gray-100); border-radius: var(--radius-full); margin: 0 auto; overflow: hidden; position: relative; border: 1px solid var(--gray-200);">
                                <div style="height: 100%; background: var(--green-gradient); width: 0%; border-radius: var(--radius-full); animation: fillProgress 3.5s cubic-bezier(0.4, 0, 0.2, 1) forwards;"></div>
                            </div>
                        </div>
                    </div>

                    <div id="ai-reviews-list"></div>

                    <div class="btn-row">
                        <button type="button" class="btn-outline" onclick="goToPreferences()" style="width: 100%;">← Back</button>
                    </div>
                </div>

            </div>

            <!-- ═══════ OPTIONAL SOCIAL MEDIA LINKS AT BOTTOM OF REVIEW FLOW ═══════ -->
            <?php if (!empty($activeSocialLinks)): ?>
            <div class="funnel-social-section" aria-label="Official Social Media Profiles">
                <div class="funnel-social-icons-wrap">
                    <?php foreach ($activeSocialLinks as $sKey => $sItem): ?>
                        <a href="<?php echo htmlspecialchars($sItem['url']); ?>" target="_blank" rel="noopener noreferrer" class="funnel-social-icon-btn" title="<?php echo htmlspecialchars($sItem['name']); ?>" aria-label="<?php echo htmlspecialchars($sItem['name']); ?>">
                            <?php echo $sItem['svg']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <p class="funnel-footer-note">Powered by <a href="#">Reviqx <span style="color:#FBBC05;font-weight:900;">AI</span></a> · AI-Powered Google Review Growth System</p>
    </div>

    <!-- Toast notification -->
    <div class="toast" id="toast"></div>

    <script>
        const placeId = '<?php echo addslashes($placeId); ?>';
        let selectedKeywords = [];
        let selectedServices = [];
        let selectedProducts = [];
        let selectedStaff = [];
        let generatedReviews = [];
        let currentRating = 0;

        let ratingTimeout = null;

        function selectFunnelRating(rating) {
            currentRating = rating;
            
            // Highlight selected stars
            document.querySelectorAll('.star-item').forEach(star => {
                const r = parseInt(star.getAttribute('data-rating'));
                if (r <= rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });

            // Enable and style continue button
            const continueBtn = document.getElementById('btn-rating-continue');
            if (continueBtn) {
                continueBtn.removeAttribute('disabled');
                continueBtn.style.opacity = '1';
            }
            
            if (navigator.vibrate) {
                navigator.vibrate(15);
            }

            // Automatic next-step routing after 350ms
            if (ratingTimeout) clearTimeout(ratingTimeout);
            ratingTimeout = setTimeout(() => {
                confirmFunnelRating();
            }, 350);
        }

        function confirmFunnelRating() {
            if (currentRating === 0) return;

            // Transition based on rating
            document.querySelectorAll('.funnel-step').forEach(el => {
                el.classList.remove('active');
                el.style.display = 'none';
            });

            if (currentRating >= 4) {
                // Show preferences step (4-5 stars)
                const stepPref = document.getElementById('step-preferences');
                stepPref.classList.add('active');
                stepPref.style.display = 'block';
                if (typeof rotateSelectionChips === 'function') {
                    rotateSelectionChips();
                }
            } else {
                // Show feedback form step (1-3 stars)
                const stepFeed = document.getElementById('step-low-rating-feedback');
                stepFeed.classList.add('active');
                stepFeed.style.display = 'block';
            }
            
            document.querySelector('.funnel-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function validateLowFeedback() {
            const name = document.getElementById('low-rating-name').value.trim();
            const comment = document.getElementById('low-rating-comment').value.trim();
            const captchaEl = document.getElementById('rf_captcha_funnel_form');
            const captchaVal = captchaEl ? captchaEl.value.trim() : '1';
            const submitBtn = document.getElementById('btn-submit-low-feedback');
            if (name.length > 0 && comment.length > 0 && captchaVal.length > 0) {
                submitBtn.removeAttribute('disabled');
                submitBtn.style.opacity = '1';
            } else {
                submitBtn.setAttribute('disabled', 'true');
                submitBtn.style.opacity = '0.5';
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            const capInput = document.getElementById('rf_captcha_funnel_form');
            if (capInput) capInput.addEventListener('input', validateLowFeedback);
        });

        function submitLowRatingFeedback() {
            const name = document.getElementById('low-rating-name').value.trim();
            const comment = document.getElementById('low-rating-comment').value.trim();
            const contact = document.getElementById('low-rating-contact').value.trim();
            const captchaEl = document.getElementById('rf_captcha_funnel_form');
            const captchaVal = captchaEl ? captchaEl.value.trim() : '';
            if (!name || !comment || !captchaVal) return;

            const submitBtn = document.getElementById('btn-submit-low-feedback');
            submitBtn.innerText = 'Submitting...';
            submitBtn.disabled = true;

            const body = new FormData();
            body.append('place_id', placeId);
            body.append('rating', currentRating);
            body.append('name', name);
            body.append('message', comment);
            body.append('contact', contact);
            body.append('middle_name_field', ''); // honeypot
            body.append('rf_captcha_answer', captchaVal);

            fetch('index.php?route=api/customer/feedback', {
                method: 'POST',
                body: body
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Feedback submitted privately. Thank you!', 'success');
                    
                    // Show success step
                    document.querySelectorAll('.funnel-step').forEach(el => {
                        el.classList.remove('active');
                        el.style.display = 'none';
                    });
                    const stepSuccess = document.getElementById('step-low-rating-success');
                    stepSuccess.classList.add('active');
                    stepSuccess.style.display = 'block';
                } else {
                    showToast(data.message || 'Submission failed. Please try again.');
                    submitBtn.innerText = 'Submit Feedback';
                    submitBtn.disabled = false;
                }
            })
            .catch(() => {
                showToast('A network error occurred. Please try again.');
                submitBtn.innerText = 'Submit Feedback';
                submitBtn.disabled = false;
            });
        }

        // Chip selection with haptic feedback
        document.querySelectorAll('.keyword-chip').forEach(chip => {
            chip.addEventListener('click', function(e) {
                e.preventDefault();
                const val = this.getAttribute('data-val');
                if (selectedKeywords.includes(val)) {
                    selectedKeywords = selectedKeywords.filter(k => k !== val);
                    this.classList.remove('selected');
                } else {
                    selectedKeywords.push(val);
                    this.classList.add('selected');
                    // Subtle haptic feedback if available
                    if (navigator.vibrate) {
                        navigator.vibrate(10);
                    }
                }
            });
        });

        // Item tag chip selection (Keywords, Products, Staff, Language)
        let selectedCustomerLang = <?php echo json_encode($defaultReviewLang); ?>;
        document.querySelectorAll('.custom-item-chip').forEach(chip => {
            chip.addEventListener('click', function(e) {
                e.preventDefault();
                const type = this.getAttribute('data-type');
                const val = this.getAttribute('data-val');
                
                if (type === 'keyword') {
                    if (selectedKeywords.includes(val)) {
                        selectedKeywords = selectedKeywords.filter(k => k !== val);
                        this.classList.remove('selected');
                    } else {
                        selectedKeywords.push(val);
                        this.classList.add('selected');
                    }
                } else if (type === 'service') {
                    if (selectedServices.includes(val)) {
                        selectedServices = selectedServices.filter(s => s !== val);
                        this.classList.remove('selected');
                    } else {
                        selectedServices.push(val);
                        this.classList.add('selected');
                    }
                } else if (type === 'product') {
                    if (selectedProducts.includes(val)) {
                        selectedProducts = selectedProducts.filter(p => p !== val);
                        this.classList.remove('selected');
                    } else {
                        selectedProducts.push(val);
                        this.classList.add('selected');
                    }
                } else if (type === 'staff') {
                    if (selectedStaff.includes(val)) {
                        selectedStaff = selectedStaff.filter(st => st !== val);
                        this.classList.remove('selected');
                    } else {
                        selectedStaff.push(val);
                        this.classList.add('selected');
                    }
                } else if (type === 'language') {
                    document.querySelectorAll('.custom-item-chip[data-type="language"]').forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedCustomerLang = val;
                }
                
                if (navigator.vibrate) {
                    navigator.vibrate(10);
                }
            });
        });

        // Randomly rotate the placement of all experience selection points
        function rotateSelectionChips() {
            ['highlights-container', 'keywords-container', 'staff-container', 'services-container', 'products-container'].forEach(containerId => {
                const container = document.getElementById(containerId);
                if (!container || container.children.length <= 1) return;
                const items = Array.from(container.children);
                for (let i = items.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    container.appendChild(items[j]);
                }
            });
        }

        // Initialize rotation on page ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', rotateSelectionChips);
        } else {
            rotateSelectionChips();
        }

        function goToPreferences() {
            document.querySelectorAll('.funnel-step').forEach(el => {
                el.classList.remove('active');
                el.style.display = 'none';
            });
            const stepPref = document.getElementById('step-preferences');
            stepPref.classList.add('active');
            stepPref.style.display = 'block';
            rotateSelectionChips();
            // Scroll to top of card
            document.querySelector('.funnel-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        let isGenerating = false;

        function generateAIReviews(isRegen = false) {
            if (isGenerating) return;
            isGenerating = true;

            const genBtn = document.querySelector('#step-preferences .btn-primary');
            const regenBtn = document.querySelector('#step-ai-selection .btn-secondary');
            if (genBtn) genBtn.disabled = true;
            if (regenBtn) regenBtn.disabled = true;

            // Switch to step 2
            document.getElementById('step-preferences').classList.remove('active');
            document.getElementById('step-preferences').style.display = 'none';
            
            const stepSelection = document.getElementById('step-ai-selection');
            stepSelection.classList.add('active');
            stepSelection.style.display = 'block';
            
            document.getElementById('ai-loading').style.display = 'block';
            document.getElementById('ai-reviews-list').innerHTML = '';
            
            // Scroll to step 2
            stepSelection.scrollIntoView({ behavior: 'smooth', block: 'start' });

            const keywordsToSend = [...selectedKeywords];
            const customFeedback = document.getElementById('experience-highlight')?.value.trim() || '';

            const params = new URLSearchParams({
                place_id: placeId,
                rating: 5,
                keywords: keywordsToSend.join(','),
                sel_services: selectedServices.join(','),
                sel_products: selectedProducts.join(','),
                sel_staff: selectedStaff.join(','),
                feedback: customFeedback,
                language: selectedCustomerLang
            });
            if (isRegen) {
                params.append('regenerate', '1');
            }

            fetch(`index.php?route=api/ai/generate-review&${params.toString()}`)
                .then(res => {
                    if (!res.ok) {
                        return res.json().catch(() => ({})).then(errData => {
                            throw new Error(errData?.error || 'Please connect to support, there is a problem on the platform.');
                        });
                    }
                    return res.json();
                })
                .then(data => {
                    document.getElementById('ai-loading').style.display = 'none';
                    if (data?.success && Array.isArray(data.reviews) && data.reviews.length > 0) { 
                        generatedReviews = data.reviews; 
                        renderReviewSuggestions();
                    } else { 
                        const errMsg = data?.error || 'Please connect to support, there is a problem on the platform.';
                        renderReviewError(errMsg);
                    }
                })
                .catch(err => { 
                    document.getElementById('ai-loading').style.display = 'none'; 
                    const errMsg = (err && err.message) ? err.message : 'Please connect to support, there is a problem on the platform.';
                    renderReviewError(errMsg);
                })
                .finally(() => {
                    isGenerating = false;
                    if (genBtn) genBtn.disabled = false;
                    if (regenBtn) regenBtn.disabled = false;
                });
        }

        function renderReviewError(msg) {
            const c = document.getElementById('ai-reviews-list');
            c.innerHTML = `
                <div class="ai-error-state" style="background:#FEF2F2; border:1.5px solid #FEE2E2; border-radius:var(--radius-md); padding:1.5rem 1.25rem; text-align:center; margin-bottom:1rem;">
                    <div style="font-size:2rem; line-height:1; margin-bottom:0.5rem;">⚠️</div>
                    <h4 style="font-family:var(--font-display); font-size:1rem; font-weight:800; color:#991B1B; margin:0 0 0.4rem; letter-spacing:-0.01em;">Service Temporarily Unavailable</h4>
                    <p style="font-size:0.84rem; color:#B91C1C; margin:0 0 1.25rem; line-height:1.5; font-weight:500;">${escapeHTML(msg)}</p>
                    <a href="<?php echo htmlspecialchars($redirectUrl); ?>" class="btn-primary" style="text-decoration:none; display:inline-flex; width:100%; justify-content:center; margin-bottom:0.6rem; padding:0.75rem 1rem; border-radius:var(--radius-sm); font-size:0.88rem; font-weight:700;">
                        Write Your Own Review on Google →
                    </a>
                    <button type="button" class="btn-outline" onclick="goToPreferences()" style="width:100%; justify-content:center; padding:0.65rem 1rem; border-radius:var(--radius-sm); font-size:0.84rem; font-weight:600;">
                        ← Try Again
                    </button>
                </div>`;
            showToast(msg, 'error');
        }

        function renderReviewSuggestions() {
            const c = document.getElementById('ai-reviews-list'); 
            c.innerHTML = '';
            
            generatedReviews.forEach((r, i) => {
                const cleanReview = String(r || '').replace(/^(Option|Draft|Review)\s*\d*\s*[:\-–]?\s*/i, '').trim();
                const card = document.createElement('div');
                card.className = 'review-suggestion-card';
                card.setAttribute('role', 'button');
                card.setAttribute('aria-label', `Select review draft ${i + 1}`);
                card.innerHTML = `
                    <p class="review-card-text">"${escapeHTML(cleanReview)}"</p>
                    <div class="review-card-cta">
                        <span class="review-card-arrow">Tap to copy & post →</span>
                    </div>`;
                card.addEventListener('click', (e) => {
                    e.preventDefault();
                    copyAndRedirect(cleanReview, card);
                });
                c.appendChild(card);
            });
        }

        function escapeHTML(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        const funnelSessionToken = 'fn_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        let isRedirecting = false;

        function copyAndRedirect(text, cardElement) {
            if (isRedirecting) return; // Prevent duplicate click inflation
            isRedirecting = true;

            // Mark card as copied with visual feedback
            if (cardElement) {
                cardElement.classList.add('copied');
            }

            // Show toast
            showToast('Review copied! Opening Google Review page...', 'success');

            // Send exact review text and tracking metadata to database
            const selectBody = new FormData();
            selectBody.append('place_id', placeId);
            selectBody.append('review_text', text);
            selectBody.append('rating', 5);
            selectBody.append('action_type', 'copied_and_redirected');
            selectBody.append('language', typeof selectedCustomerLang !== 'undefined' ? selectedCustomerLang : 'English');
            selectBody.append('session_token', funnelSessionToken);

            fetch('index.php?route=api/analytics/select-review', {
                method: 'POST',
                body: selectBody
            }).catch(() => {});

            // Copy to clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    if (navigator.vibrate) {
                        navigator.vibrate([10, 50, 10]);
                    }
                    setTimeout(triggerRedirect, 800);
                }).catch(() => {
                    fallbackCopy(text);
                });
            } else {
                fallbackCopy(text);
            }
        }

        function fallbackCopy(text) {
            const t = document.createElement('textarea'); 
            t.value = text; 
            t.style.position = 'fixed';
            t.style.left = '-9999px';
            t.style.top = '-9999px';
            document.body.appendChild(t); 
            t.select(); 
            try {
                document.execCommand('copy');
            } catch(e) {}
            document.body.removeChild(t);
            setTimeout(triggerRedirect, 800);
        }

        // Prevent double-tap zoom on buttons
        document.addEventListener('dblclick', function(e) {
            if (e.target.closest('button, .keyword-chip, .review-suggestion-card, .custom-item-chip')) {
                e.preventDefault();
            }
        }, { passive: false });

        function triggerRedirect() {
            fetch(`index.php?route=api/analytics/track&place_id=${placeId}&event=redirect`, {method:'POST'})
                .catch(() => {})
                .finally(() => { 
                    window.location.href = <?php echo json_encode($redirectUrl); ?>; 
                });
        }

        function showToast(message, type = '') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type + ' show';
            
            clearTimeout(toast._timeout);
            toast._timeout = setTimeout(() => {
                toast.classList.remove('show');
            }, 2000);
        }
    </script>
</body>
</html>
