<?php
/**
 * seo_analytics.php
 * AI-powered Business Analyzer – professional audit report view.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/analyzer/analyzer.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId  = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

// POST AJAX – run analysis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'run_analysis') {
    header('Content-Type: application/json');
    $currentUser = $db->getUserById($ownerId);
    $isExpired = ($currentUser['plan_status'] ?? '') === 'expired' || ($currentUser['status'] ?? '') === 'inactive';
    if ($isExpired) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'SEO Analyzer is disabled because your plan has expired. Please upgrade your subscription.']);
        exit;
    }
    try {
        $intake = [
            'target_keyword'     => trim($_POST['target_keyword']     ?? ''),
            'target_city'        => trim($_POST['target_city']        ?? ''),
            'budget_availability'=> trim($_POST['budget_availability'] ?? 'diy')
        ];
        $apiKey       = !empty($config['google']['places_api_key']) ? $config['google']['places_api_key'] : ($config['google']['maps_api_key'] ?? '');
        $forceRefresh = isset($_POST['force_refresh']) && $_POST['force_refresh'] === '1';
        $report = BusinessAnalyzer::runScan($ownerId, $db, $apiKey, $intake, $forceRefresh);
        echo json_encode(['success' => true, 'report' => $report]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

$currentUser = $db->getUserById($ownerId);
$isExpired   = ($currentUser['plan_status'] ?? '') === 'expired' || ($currentUser['status'] ?? '') === 'inactive';
$userName    = htmlspecialchars($_SESSION['user']['name']);
$userPlan    = $currentUser['payment_plan'] ?? 'Free Trial';
$isFreeTrial = in_array($userPlan, ['Free Trial', 'Free Plan', '']);
$planExpiresAt = $currentUser['plan_expires_at'] ?? null;
$daysLeft = null;
if (!empty($planExpiresAt)) {
    $secs = strtotime($planExpiresAt) - time();
    $daysLeft = max(0, (int)ceil($secs / 86400));
}

$analyzerData = null;
if (!empty($business['analyzer_data'])) {
    $analyzerData = json_decode($business['analyzer_data'], true);
}
$isEditMode = isset($_GET['edit']) && $_GET['edit'] == '1';

$checklistWhy = [
    'name_accuracy'         => 'Keyword-stuffed names violate GMB guidelines and risk profile suspension.',
    'category_specific'     => 'Generic categories reduce search relevance and lower match rates.',
    'secondary_categories'  => 'More specific categories expand your reach for related searches.',
    'description_present'   => 'Descriptions help Google understand your services and location context.',
    'website_status'        => 'A broken website link loses direct booking clicks and search trust.',
    'phone_present'         => 'Missing phone makes it impossible for customers to call directly.',
    'address_present'       => 'Incomplete address reduces geographic search indexing.',
    'hours_filled'          => 'Missing hours cause Google to show "Hours not available" warnings.',
    'photos_count'          => 'Listings with 10+ photos receive significantly more direction requests.',
    'logo_set'              => 'A missing logo makes your listing look incomplete and untrustworthy.',
    'cover_photo'           => 'Without a cover photo, Google picks a random user-submitted image.',
    'photos_recent'         => 'Stale photo libraries signal an inactive or potentially closed business.',
    'video_present'         => 'Video content boosts engagement and conversion on local listings.',
    'average_rating'        => 'Ratings below 4.0 push customers directly to your competitors.',
    'reviews_count'         => 'Low review volume reduces local pack authority and ranking priority.',
    'review_recency'        => 'No recent reviews signals inactivity and damages search rank over time.',
    'no_complaint_patterns' => 'Repeated negative keywords in reviews damage brand perception.',
    'owner_replies'         => 'Unanswered reviews signal poor customer service to prospective buyers.',
    'google_posts'          => 'Regular posts keep your listing active and highlight promotions.',
    'q_and_a'               => 'Unanswered public questions leave searchers uncertain.',
    'messaging_enabled'     => 'Disabled messaging sends buyers to competitors who respond instantly.',
    'nap_phone'             => 'Inconsistent phone numbers across web and GMB trigger trust penalties.',
    'nap_address'           => 'Mismatched addresses cause NAP inconsistency and lower trust signals.',
    'local_business_schema' => 'Missing LocalBusiness schema reduces rich snippet eligibility.',
    'business_operational'  => 'Closed or suspended listings lose all SEO authority immediately.',
    'no_duplicates'         => 'Duplicate listings split review volume and confuse search index.',
];

$manualSteps = [
    'owner_replies' => [
        'what_to_check' => 'Check if all positive & negative customer reviews have an official response.',
        'how_to_verify' => '1. Open Google Maps or your Google Business Profile app.<br>2. Click on the <strong>Reviews</strong> tab.<br>3. Check for reviews lacking a "Response from owner" note.<br>4. Reply politely to all customer reviews within 24–48 hours.'
    ],
    'google_posts' => [
        'what_to_check' => 'Verify if your business published a Google Post or Update in the last 7–14 days.',
        'how_to_verify' => '1. Log into your Google Business Profile manager.<br>2. Click <strong>Add Update / Posts</strong>.<br>3. Check the date of your last update.<br>4. Publish a new offer, photo update, or announcement weekly.'
    ],
    'q_and_a' => [
        'what_to_check' => 'Verify if searchers have asked unanswered public questions on your listing.',
        'how_to_verify' => '1. Search your business name on Google Maps.<br>2. Scroll down to <strong>Questions & Answers</strong>.<br>3. Check for unanswered or incorrectly answered questions.<br>4. Submit official owner answers to clarify business services.'
    ],
    'messaging_enabled' => [
        'what_to_check' => 'Verify if direct customer chat messaging is turned ON.',
        'how_to_verify' => '1. Open Google Business Profile app.<br>2. Navigate to <strong>Messages / Chat settings</strong>.<br>3. Ensure "Turn on chat" is enabled so customers can text you directly.'
    ],
    'no_duplicates' => [
        'what_to_check' => 'Verify if duplicate or legacy business listings exist for your address.',
        'how_to_verify' => '1. Search Google Maps for your phone number and address.<br>2. Look for old business names or duplicate location pins.<br>3. Click <strong>Suggest an edit</strong> &rarr; <strong>Close or remove</strong> &rarr; <strong>Duplicate</strong> if found.'
    ]
];

function chkPriority($item): string {
    if ($item['status'] === 'Failed' && ($item['max_points'] ?? 0) >= 4) return 'High';
    if (in_array($item['status'], ['Failed', 'Warning']))               return 'Medium';
    if ($item['status'] === 'Not Available')                             return 'Review';
    return 'OK';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI SEO Analyzer | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-700: #B45309;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-500: #DC2626; --red-600: #B91C1C; --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue); --blue-700: var(--rx-deep-blue);
            --blue-gradient: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-steel-blue) 100%);
            --purple-50: var(--rx-cloud-white); --purple-100: var(--rx-cloud-white); --purple-500: var(--rx-steel-blue);
            --orange-50: #FFF7ED; --orange-100: #FFEDD5; --orange-500: #F97316;
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-800: var(--rx-navy); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 8px 28px rgba(52,168,83,0.3); --shadow-xl: 0 12px 40px rgba(0,0,0,0.12);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 16px; --radius-xl: 20px; --radius-full: 999px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50); color: var(--gray-900); font-size: 14px; line-height: 1.6; -webkit-font-smoothing: antialiased;
        }
        .layout-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 1.5rem; width: 100%; overflow-x: hidden; }
        @media (max-width: 768px) { .main-content { padding: 0.75rem; } }

        .seo-intro-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 800px) {
            .seo-intro-grid {
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }
        }

        .page-header-banner {
            background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.25rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }
        .header-banner-left { display: flex; align-items: center; gap: 0.75rem; }
        .header-banner-icon {
            width: 42px; height: 42px; border-radius: 12px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(52,168,83,0.2);
        }
        .header-banner-icon svg { color: var(--rx-white); width: 18px; height: 18px; }
        .header-banner-info h1 { font-size: 1.15rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin: 0; }
        .header-banner-info .subtitle { font-size: 0.76rem; color: var(--green-700); font-weight: 500; }

        .trial-banner {
            background: linear-gradient(135deg,#FFFBEB 0%,#FEF3C7 100%); border: 1.5px solid #FDE68A; border-left: 4px solid #F59E0B;
            border-radius: 14px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;
            display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(251,191,36,.12);
        }
        .trial-banner-left { display: flex; align-items: center; gap: 0.65rem; }
        .trial-icon-box {
            width: 34px; height: 34px; border-radius: 8px; background: #FEF3C7; border: 1px solid #FDE68A;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #D97706;
        }
        .trial-text h4 { font-size: 0.82rem; font-weight: 700; color: #92400E; }
        .trial-text p { font-size: 0.74rem; color: #B45309; margin-top: 0.1rem; }
        .btn-upgrade {
            display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.45rem 0.9rem;
            background: var(--rx-deep-blue); color: var(--rx-white); border-radius: 999px; font-size: 0.76rem; font-weight: 700;
            text-decoration: none; white-space: nowrap; box-shadow: 0 3px 10px rgba(37,211,102,.3); transition: all 0.2s ease;
        }
        .btn-upgrade:hover { background: var(--rx-deep-blue); transform: translateY(-1px); }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            padding: 0.55rem 1.1rem; font-size: 0.82rem; font-weight: 600; border-radius: var(--radius-sm);
            cursor: pointer; text-decoration: none; text-align: center; transition: all 0.2s ease;
            border: none; font-family: inherit; white-space: nowrap;
        }
        .btn-primary { background: var(--green-gradient); color: var(--rx-white); box-shadow: 0 4px 12px rgba(52,168,83,0.2); }
        .btn-primary:hover { box-shadow: 0 6px 20px rgba(52,168,83,0.35); transform: translateY(-2px); }
        .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-outline { background: var(--rx-white); color: var(--gray-700); border: 1.5px solid var(--gray-200); }
        .btn-outline:hover { border-color: var(--green-500); color: var(--green-600); background: var(--green-50); transform: translateY(-1px); }
        .btn-xl { padding: 0.85rem 1.5rem; font-size: 0.95rem; font-weight: 700; border-radius: var(--radius-md); width: 100%; }

        .form-group { display: flex; flex-direction: column; gap: 0.3rem; }
        .form-label { font-size: 0.76rem; font-weight: 700; color: var(--gray-700); }
        .form-control {
            width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm);
            font-family: inherit; font-size: 0.88rem; color: var(--gray-900); background: var(--white); outline: none; transition: all 0.2s ease;
        }
        .form-control:focus { border-color: var(--green-500); box-shadow: 0 0 0 3px rgba(52,168,83,0.12); }
        select.form-control {
            cursor: pointer; appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 0.85rem center; padding-right: 2.25rem;
        }

        .content-wrapper { width: 100%; }
        .audit-section {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 1.25rem; margin-bottom: 1rem; box-shadow: var(--shadow-sm);
        }
        .audit-section-title {
            font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em;
            color: var(--gray-400); margin: 0 0 1rem;
        }

        .form-card {
            background: var(--white); border: 2px solid var(--green-200); border-radius: var(--radius-xl);
            padding: 1.75rem; margin-bottom: 1.25rem; box-shadow: var(--shadow-md); position: relative; overflow: hidden;
        }
        .form-card::before { content: ''; position: absolute; top: -20%; right: -10%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(52,168,83,0.05) 0%, transparent 70%); pointer-events: none; }
        .form-card-title { font-size: 1.2rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin-bottom: 0.35rem; position: relative; z-index: 1; }
        .form-card-subtitle { font-size: 0.84rem; color: var(--gray-500); margin-bottom: 1.5rem; position: relative; z-index: 1; line-height: 1.5; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; position: relative; z-index: 1; }
        .form-full { margin-bottom: 1rem; position: relative; z-index: 1; }
        .form-submit-area { position: relative; z-index: 1; margin-top: 0.25rem; }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } .form-card { padding: 1.25rem; } }

        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .info-cell { display: flex; flex-direction: column; gap: 0.25rem; }
        .info-cell-label { font-size: 0.64rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-400); }
        .info-cell-value { font-size: 0.84rem; font-weight: 600; color: var(--gray-900); line-height: 1.4; }
        .info-cell-value a { color: var(--blue-600); text-decoration: none; }
        .info-cell-value a:hover { text-decoration: underline; }

        .badge { display: inline-block; font-size: 0.62rem; font-weight: 800; padding: 0.2rem 0.55rem; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.03em; }
        .badge-green { background: var(--green-100); color: var(--green-700); }
        .badge-red { background: var(--red-100); color: var(--red-700); }
        .badge-amber { background: var(--amber-100); color: var(--amber-700); }
        .badge-blue { background: var(--blue-50); color: var(--blue-700); }

        .explainer-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.25rem; }
        .explainer-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 1.25rem; text-align: center; transition: all 0.25s ease; box-shadow: var(--shadow-sm);
        }
        .explainer-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: var(--green-200); }
        .explainer-icon {
            width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
            margin: 0 auto 0.75rem; font-size: 1.2rem;
        }
        .explainer-icon.green { background: var(--green-50); border: 1px solid var(--green-200); }
        .explainer-icon.blue { background: var(--blue-50); border: 1px solid var(--blue-100); }
        .explainer-icon.purple { background: var(--purple-50); border: 1px solid var(--purple-100); }
        .explainer-card h3 { font-size: 0.85rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.3rem; }
        .explainer-card p { font-size: 0.74rem; color: var(--gray-500); line-height: 1.5; }
        @media (max-width: 800px) { .explainer-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 500px) { .explainer-grid { grid-template-columns: 1fr; } }

        .important-note {
            background: var(--blue-50); border: 1px solid var(--blue-100); border-left: 4px solid var(--blue-500);
            border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.25rem;
            display: flex; gap: 0.75rem; align-items: flex-start;
        }
        .important-note-icon {
            width: 32px; height: 32px; border-radius: 8px; background: var(--blue-100);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--blue-600);
        }
        .important-note-content h4 { font-size: 0.84rem; font-weight: 700; color: var(--blue-700); margin-bottom: 0.2rem; }
        .important-note-content p { font-size: 0.76rem; color: var(--blue-600); line-height: 1.5; margin: 0; }

        .audit-dark-header {
            background: var(--green-gradient); border-radius: var(--radius-xl); padding: 1.25rem 1.5rem;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;
            margin-bottom: 1.25rem; color: var(--rx-white); box-shadow: 0 10px 30px rgba(52,168,83,0.3);
            position: relative; overflow: hidden;
        }
        .audit-dark-header::before { content: ''; position: absolute; top: -30%; right: -10%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(255,255,255,0.06) 0%, transparent 70%); pointer-events: none; }
        .audit-dark-header::after { content: ''; position: absolute; bottom: -20%; left: -5%; width: 150px; height: 150px; background: radial-gradient(circle, rgba(255,255,255,0.04) 0%, transparent 70%); pointer-events: none; }
        .audit-dark-left { display: flex; flex-direction: column; gap: 0.3rem; position: relative; z-index: 1; }
        .audit-dark-status-tag { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,0.7); }
        .audit-dark-title { font-size: 1.1rem; font-weight: 800; color: var(--rx-white); display: flex; align-items: center; gap: 0.5rem; letter-spacing: -0.02em; }
        .audit-status-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--rx-white); display: inline-block; box-shadow: 0 0 10px rgba(255,255,255,0.5); animation: dotPulse 2s ease-in-out infinite; }
        @keyframes dotPulse { 0%,100% { box-shadow: 0 0 6px rgba(255,255,255,0.3); } 50% { box-shadow: 0 0 14px rgba(255,255,255,0.7); } }
        .audit-dark-sub { font-size: 0.72rem; color: rgba(255,255,255,0.7); font-weight: 500; }
        .audit-dark-right { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; position: relative; z-index: 1; }
        .audit-dark-scans { font-size: 0.74rem; color: rgba(255,255,255,0.7); font-weight: 500; }
        .btn-dark-audit-action {
            background: var(--rx-white); color: var(--green-700); border: none; border-radius: var(--radius-full);
            padding: 0.5rem 1.1rem; font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; gap: 0.4rem;
            cursor: pointer; transition: all 0.2s ease; box-shadow: 0 3px 10px rgba(0,0,0,0.1); text-decoration: none; font-family: inherit;
        }
        .btn-dark-audit-action:hover { background: var(--green-50); transform: translateY(-1px); box-shadow: 0 5px 16px rgba(0,0,0,0.15); }

        .metrics-grid-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
        .metric-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 1rem; display: flex; flex-direction: column; gap: 0.3rem;
            box-shadow: var(--shadow-sm); transition: all 0.25s ease;
        }
        .metric-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: var(--green-200); }
        .metric-title { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-400); }
        .metric-num { font-size: 1.6rem; font-weight: 900; line-height: 1.1; letter-spacing: -0.03em; }
        .metric-num.text-dark { color: var(--gray-900); }
        .metric-num.text-green { background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .metric-num.text-orange { background: linear-gradient(135deg, #F59E0B, #D97706); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .metric-num.text-red { background: linear-gradient(135deg, #EF4444, #DC2626); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .metric-sub { font-size: 0.66rem; color: var(--gray-400); font-weight: 500; line-height: 1.3; }

        .category-scores-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media (max-width: 600px) { .category-scores-grid { grid-template-columns: 1fr; } }
        .cat-score-item { display: flex; flex-direction: column; gap: 0.3rem; }
        .cat-score-header { display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 700; color: var(--gray-800); }
        .cat-score-bar { width: 100%; height: 8px; background: var(--gray-100); border-radius: 999px; overflow: hidden; }
        .cat-score-fill { height: 100%; border-radius: 999px; transition: width 0.5s ease; }

        .tabbed-audit-section { margin-bottom: 1.5rem; }
        .audit-tabs-header { display: flex; gap: 1.5rem; border-bottom: 2px solid var(--gray-200); margin-bottom: 1rem; overflow-x: auto; }
        .audit-tab {
            font-size: 0.85rem; font-weight: 700; color: var(--gray-400); padding-bottom: 0.6rem;
            cursor: pointer; position: relative; transition: color 0.2s; white-space: nowrap; flex-shrink: 0;
        }
        .audit-tab.active { color: var(--green-600); }
        .audit-tab.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 3px; background: var(--green-500); border-radius: 3px 3px 0 0; }

        .accordion-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-md);
            margin-bottom: 0.6rem; overflow: hidden; box-shadow: var(--shadow-sm); transition: border-color 0.2s;
        }
        .accordion-card[open] { border-color: var(--green-500); box-shadow: var(--shadow-md); }
        .accordion-header {
            list-style: none; padding: 0.85rem 1rem; display: flex; align-items: center; justify-content: space-between;
            cursor: pointer; background: var(--white); user-select: none;
        }
        .accordion-header::-webkit-details-marker { display: none; }
        .accordion-title-wrap { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }
        .accordion-title { font-size: 0.82rem; font-weight: 700; color: var(--gray-900); }
        .badge-pages-red { background: var(--red-100); color: var(--red-700); font-size: 0.6rem; font-weight: 800; padding: 0.18rem 0.5rem; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.04em; }
        .badge-pages-warning { background: var(--amber-100); color: var(--amber-700); font-size: 0.6rem; font-weight: 800; padding: 0.18rem 0.5rem; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.04em; }
        .badge-pages-green { background: var(--green-100); color: var(--green-700); font-size: 0.6rem; font-weight: 800; padding: 0.18rem 0.5rem; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.04em; }
        .badge-pages-blue { background: var(--blue-100); color: var(--blue-700); font-size: 0.6rem; font-weight: 800; padding: 0.18rem 0.5rem; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.04em; }
        .accordion-arrow { font-size: 0.7rem; color: var(--gray-400); transition: transform 0.2s; }
        .accordion-card[open] .accordion-arrow { transform: rotate(180deg); }

        .accordion-body-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;
            padding: 1.25rem; background: var(--gray-50); border-top: 1px solid var(--gray-200);
            font-size: 0.76rem; line-height: 1.5;
        }
        @media (max-width: 800px) { .accordion-body-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 500px) { .accordion-body-grid { grid-template-columns: 1fr; } }
        .acc-col { display: flex; flex-direction: column; gap: 0.3rem; }
        .acc-label { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-400); }
        .acc-val { color: var(--gray-700); font-weight: 500; }
        .acc-val-badges { display: flex; flex-direction: column; gap: 0.4rem; align-items: flex-start; }
        .pill-severity-high { background: var(--red-100); color: var(--red-700); font-size: 0.62rem; font-weight: 800; padding: 0.2rem 0.55rem; border-radius: var(--radius-full); }
        .pill-severity-medium { background: var(--amber-100); color: var(--amber-700); font-size: 0.62rem; font-weight: 800; padding: 0.2rem 0.55rem; border-radius: var(--radius-full); }
        .pill-score { background: var(--blue-50); color: var(--blue-700); font-size: 0.62rem; font-weight: 800; padding: 0.2rem 0.55rem; border-radius: var(--radius-full); }

        .report-actions { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.5rem; }
        .report-actions-left { display: flex; gap: 0.6rem; flex-wrap: wrap; }

        .premium-cta {
            background: linear-gradient(135deg, rgba(52,168,83,0.04) 0%, rgba(59,130,246,0.04) 100%);
            border: 2px dashed var(--green-300); border-radius: var(--radius-xl); padding: 1.5rem;
            text-align: center; margin-bottom: 1.5rem; position: relative; overflow: hidden;
        }
        .premium-cta::before { content: ''; position: absolute; top: -30%; right: -10%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(52,168,83,0.04) 0%, transparent 70%); pointer-events: none; }
        .premium-cta-icon {
            width: 48px; height: 48px; border-radius: 50%; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem;
            box-shadow: 0 4px 16px rgba(52,168,83,0.25); position: relative; z-index: 1; font-size: 1.3rem;
        }
        .premium-cta h3 { font-size: 1.05rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin-bottom: 0.35rem; position: relative; z-index: 1; }
        .premium-cta p { font-size: 0.82rem; color: var(--gray-500); max-width: 500px; margin: 0 auto 1rem; line-height: 1.5; position: relative; z-index: 1; }
        .premium-cta .cta-actions { display: flex; gap: 0.6rem; justify-content: center; flex-wrap: wrap; position: relative; z-index: 1; }
        .btn-premium {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.6rem 1.2rem;
            font-size: 0.82rem; font-weight: 700; border-radius: var(--radius-full); cursor: pointer;
            text-decoration: none; transition: all 0.2s ease; border: none; font-family: inherit;
        }
        .btn-premium-primary { background: var(--green-gradient); color: var(--rx-white); box-shadow: 0 4px 14px rgba(52,168,83,0.3); }
        .btn-premium-primary:hover { box-shadow: 0 6px 20px rgba(52,168,83,0.45); transform: translateY(-2px); }
        .btn-premium-outline { background: var(--rx-white); color: var(--green-700); border: 2px solid var(--green-300); }
        .btn-premium-outline:hover { background: var(--green-50); border-color: var(--green-500); transform: translateY(-2px); }

        .json-section { margin-bottom: 1rem; }
        .json-section pre { margin: 0; font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.74rem; line-height: 1.5; overflow-x: auto; }

        .ai-section-card {
            background: var(--rx-white);
            border: 2px solid rgba(52, 168, 83, 0.3);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(52, 168, 83, 0.08);
            animation: aiGlowPulse 4s ease-in-out infinite;
            margin-bottom: 1.25rem;
        }
        @keyframes aiGlowPulse {
            0%, 100% { border-color: rgba(52, 168, 83, 0.35); box-shadow: 0 6px 22px rgba(52, 168, 83, 0.1); }
            50% { border-color: rgba(59, 130, 246, 0.5); box-shadow: 0 10px 30px rgba(59, 130, 246, 0.2); }
        }
        @keyframes floatIcon {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-4px) scale(1.08); }
        }
        .ai-title-wrap { display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .ai-title-wrap h3 { font-size: 1.1rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin: 0; }
        .ai-sparkle-badge {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-steel-blue) 100%);
            color: var(--rx-white); font-size: 0.63rem; font-weight: 800; padding: 0.22rem 0.65rem;
            border-radius: 999px; text-transform: uppercase; letter-spacing: 0.05em;
            display: inline-flex; align-items: center; gap: 0.3rem; box-shadow: 0 2px 8px rgba(52,168,83,0.25);
        }
        .ai-short-overview {
            background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 0.85rem 1.1rem; margin-bottom: 1rem;
            font-size: 0.88rem; color: var(--gray-800); line-height: 1.6; font-weight: 500;
        }
        .ai-toggles-grid { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem; }
        .ai-toggle-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-md);
            overflow: hidden; transition: all 0.2s ease;
        }
        .ai-toggle-card[open] { border-color: var(--green-500); box-shadow: var(--shadow-sm); }
        .ai-toggle-summary {
            padding: 0.75rem 1rem; font-size: 0.83rem; font-weight: 700; color: var(--gray-900);
            cursor: pointer; display: flex; justify-content: space-between; align-items: center;
            user-select: none; list-style: none; background: var(--rx-white);
        }
        .ai-toggle-summary::-webkit-details-marker { display: none; }
        .ai-toggle-content {
            padding: 0.85rem 1rem; background: var(--gray-50); border-top: 1px solid var(--gray-200);
            font-size: 0.82rem; color: var(--gray-700); line-height: 1.6;
        }
        .ai-toggle-content ul { margin: 0; padding-left: 1.1rem; }
        .ai-toggle-content li { margin-bottom: 0.35rem; }
        .ai-toggle-content li:last-child { margin-bottom: 0; }

        .ai-summary-bottom { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.85rem; border-top: 1px solid var(--gray-200); padding-top: 0.85rem; }
        @media (max-width: 700px) { .ai-summary-bottom { grid-template-columns: 1fr; } }
        .ai-summary-bottom-item span { font-size: 0.65rem; font-weight: 800; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.03em; display: block; margin-bottom: 0.2rem; }
        .ai-summary-bottom-item p { font-size: 0.78rem; color: var(--gray-800); font-weight: 500; line-height: 1.4; margin: 0; }

        .analyzing-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-xl);
            padding: 2rem; max-width: 420px; width: 90%; box-shadow: var(--shadow-xl); text-align: center;
        }
        .analyzing-spinner { width: 40px; height: 40px; border: 3px solid var(--gray-100); border-top: 3px solid var(--green-500); border-radius: 50%; margin: 0 auto 1rem; animation: spin 1s linear infinite; }
        .analyzing-title { font-size: 1.05rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.35rem; }
        .analyzing-status { font-size: 0.78rem; color: var(--green-600); font-weight: 700; margin-bottom: 1rem; min-height: 1rem; }
        .progress-bar-container { background: var(--gray-100); height: 5px; border-radius: 999px; overflow: hidden; margin-bottom: 1rem; }
        .progress-bar-fill { background: var(--green-gradient); height: 100%; width: 0%; transition: width 0.4s ease; border-radius: 999px; }
        .stage-list { text-align: left; font-size: 0.74rem; color: var(--gray-400); display: flex; flex-direction: column; gap: 0.35rem; font-weight: 600; }
        .stage-item { transition: all 0.3s ease; }
        .stage-item.active { color: var(--gray-900); font-weight: 800; }
        .stage-item.completed { color: var(--green-600); }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .animate-fade { animation: fadeUp 0.35s ease both; }

        /* ==========================================================
           Reviqx AI — SEO ANALYZER REPORT UI V6
           Does NOT override audit-dark-header.
           ========================================================== */

        html,
        body,
        .layout-container,
        .main-content,
        .content-wrapper{
            height:auto !important;
            min-height:0 !important;
        }

        body{
            color:var(--rx-deep-blue) !important;
            font-size:15px !important;
            line-height:1.62 !important;
            background:
                radial-gradient(circle at 96% 2%,rgba(52,168,83,.07),transparent 22rem),
                linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%) !important;
        }

        .main-content{
            padding:1.35rem 1.55rem 2rem !important;
            max-width:1540px;
            margin:0 auto;
        }

        /* General report spacing */
        .content-wrapper{
            width:100%;
        }

        .audit-section{
            padding:1.15rem !important;
            margin-bottom:.9rem !important;
            border-radius:16px !important;
            border-color:var(--rx-border) !important;
            box-shadow:0 5px 18px rgba(18,38,25,.035) !important;
        }

        .audit-section-title{
            margin:0 0 .7rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.68rem !important;
            font-weight:700 !important;
            letter-spacing:.055em !important;
        }

        .info-grid{
            gap:.9rem 1rem !important;
        }

        .info-cell{
            gap:.22rem !important;
        }

        .info-cell-label{
            color:var(--rx-text-secondary) !important;
            font-size:.67rem !important;
            font-weight:650 !important;
        }

        .info-cell-value{
            color:var(--rx-deep-blue) !important;
            font-size:.86rem !important;
            font-weight:550 !important;
            line-height:1.5 !important;
        }

        .badge{
            font-size:.64rem !important;
            font-weight:700 !important;
            padding:.23rem .5rem !important;
        }

        /* AI summary */
        .ai-section-card{
            padding:1.15rem !important;
            margin-bottom:.9rem !important;
            border-width:1px !important;
            border-color:var(--rx-ice-blue) !important;
            border-radius:16px !important;
            animation:none !important;
            box-shadow:0 7px 22px rgba(52,168,83,.055) !important;
        }

        .ai-title-wrap{
            margin-bottom:.8rem !important;
        }

        .ai-title-wrap h3{
            font-size:1rem !important;
            font-weight:700 !important;
        }

        .ai-short-overview{
            padding:.75rem .85rem !important;
            margin-bottom:.75rem !important;
            font-size:.8rem !important;
            line-height:1.62 !important;
        }

        .ai-toggle-summary{
            padding:.7rem .8rem !important;
            font-size:.77rem !important;
            font-weight:650 !important;
        }

        .ai-toggle-content{
            padding:.75rem .8rem !important;
            font-size:.76rem !important;
            line-height:1.65 !important;
        }

        .ai-summary-bottom{
            gap:.75rem !important;
            padding-top:.75rem !important;
        }

        .ai-summary-bottom-item span{
            font-size:.64rem !important;
        }

        .ai-summary-bottom-item p{
            font-size:.76rem !important;
            line-height:1.5 !important;
        }

        /* KPI cards */
        .metrics-grid-row{
            gap:.7rem !important;
            margin-bottom:.9rem !important;
        }

        .metric-card{
            min-height:0 !important;
            height:auto !important;
            padding:.9rem !important;
            border-radius:14px !important;
            border-color:var(--rx-border) !important;
            box-shadow:0 5px 16px rgba(18,38,25,.03) !important;
        }

        .metric-title{
            color:var(--rx-text-secondary) !important;
            font-size:.62rem !important;
            font-weight:700 !important;
        }

        .metric-num{
            margin:.12rem 0 !important;
            font-size:1.45rem !important;
            font-weight:750 !important;
        }

        .metric-sub{
            color:var(--rx-text-secondary) !important;
            font-size:.68rem !important;
            line-height:1.4 !important;
        }

        /* CATEGORY SCORES — NEW STRUCTURE */
        .category-breakdown-section{
            padding:1.1rem 1.15rem !important;
        }

        .category-breakdown-head{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:1rem;
            padding-bottom:.8rem;
            margin-bottom:.3rem;
            border-bottom:1px solid var(--rx-border);
        }

        .category-breakdown-head .audit-section-title{
            margin-bottom:.18rem !important;
        }

        .category-breakdown-head h3{
            margin:0;
            color:var(--rx-navy);
            font-size:.94rem;
            font-weight:700;
            letter-spacing:-.015em;
            line-height:1.35;
        }

        .category-breakdown-sub{
            margin:.2rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.72rem;
            line-height:1.5;
        }

        .category-overall-chip{
            display:flex;
            flex-direction:column;
            align-items:flex-end;
            min-width:95px;
        }

        .category-overall-chip span{
            color:var(--rx-text-secondary);
            font-size:.58rem;
            font-weight:650;
            text-transform:uppercase;
            letter-spacing:.05em;
        }

        .category-overall-chip strong{
            margin-top:.08rem;
            color:var(--rx-deep-blue);
            font-size:1.25rem;
            font-weight:750;
            line-height:1;
        }

        .category-score-list{
            display:flex;
            flex-direction:column;
        }

        .category-score-row{
            display:grid;
            grid-template-columns:minmax(0,1fr) auto;
            align-items:center;
            gap:1rem;
            padding:.78rem .1rem;
            border-bottom:1px solid var(--rx-border);
        }

        .category-score-row:last-child{
            border-bottom:0;
            padding-bottom:.2rem;
        }

        .category-score-main{
            display:grid;
            grid-template-columns:24px minmax(0,1fr);
            gap:.65rem;
            align-items:center;
        }

        .category-score-status{
            display:flex;
            align-items:center;
            justify-content:center;
            width:24px;
            height:24px;
        }

        .category-score-dot{
            width:10px;
            height:10px;
            border-radius:50%;
            background:var(--rx-steel-blue);
            box-shadow:0 0 0 5px rgba(148,163,184,.10);
        }

        .category-score-row.good .category-score-dot{
            background:var(--rx-deep-blue);
            box-shadow:0 0 0 5px rgba(52,168,83,.10);
        }

        .category-score-row.warning .category-score-dot{
            background:#F59E0B;
            box-shadow:0 0 0 5px rgba(245,158,11,.11);
        }

        .category-score-row.critical .category-score-dot{
            background:#DC2626;
            box-shadow:0 0 0 5px rgba(220,38,38,.09);
        }

        .category-score-title-row{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.65rem;
            margin-bottom:.38rem;
        }

        .category-score-title-row strong{
            color:var(--rx-deep-blue);
            font-size:.79rem;
            font-weight:650;
        }

        .category-score-state{
            color:var(--rx-text-secondary);
            font-size:.59rem;
            font-weight:650;
        }

        .category-score-row.good .category-score-state{color:var(--rx-deep-blue)}
        .category-score-row.warning .category-score-state{color:#B36B00}
        .category-score-row.critical .category-score-state{color:#B91C1C}

        .category-score-progress{
            width:100%;
            height:7px;
            overflow:hidden;
            border-radius:999px;
            background:var(--rx-cloud-white);
        }

        .category-score-progress span{
            display:block;
            height:100%;
            border-radius:999px;
            background:var(--rx-steel-blue);
        }

        .category-score-row.good .category-score-progress span{background:var(--rx-deep-blue)}
        .category-score-row.warning .category-score-progress span{background:#F59E0B}
        .category-score-row.critical .category-score-progress span{background:#DC2626}

        .category-score-result{
            min-width:92px;
            text-align:right;
        }

        .category-score-result strong{
            display:block;
            color:var(--rx-deep-blue);
            font-size:.92rem;
            font-weight:750;
            line-height:1.15;
        }

        .category-score-result span{
            display:block;
            margin-top:.08rem;
            color:var(--rx-text-secondary);
            font-size:.59rem;
            white-space:nowrap;
        }

        /* CHECKPOINT SECTION HEAD */
        .checkpoint-section{
            margin-bottom:1rem !important;
        }

        .checkpoint-section-head{
            display:flex;
            align-items:flex-end;
            justify-content:space-between;
            gap:1rem;
            padding:.2rem .1rem .75rem;
            margin-bottom:.1rem;
            border-bottom:1px solid var(--rx-border);
        }

        .checkpoint-section-kicker{
            display:block;
            margin-bottom:.12rem;
            color:var(--rx-deep-blue);
            font-size:.59rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:.055em;
        }

        .checkpoint-section-kicker.manual{
            color:var(--rx-deep-blue);
        }

        .checkpoint-section-head h3{
            margin:0;
            color:var(--rx-navy);
            font-size:.94rem;
            font-weight:700;
            letter-spacing:-.015em;
        }

        .checkpoint-section-head p{
            margin:.18rem 0 0;
            max-width:700px;
            color:var(--rx-text-secondary);
            font-size:.72rem;
            line-height:1.52;
        }

        .checkpoint-summary-pills{
            display:flex;
            align-items:center;
            gap:.35rem;
            flex-wrap:wrap;
            justify-content:flex-end;
        }

        .checkpoint-summary-pills span,
        .manual-count-pill{
            display:inline-flex;
            align-items:center;
            min-height:25px;
            padding:.27rem .5rem;
            border-radius:999px;
            font-size:.58rem;
            font-weight:700;
            white-space:nowrap;
        }

        .summary-good{background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue)}
        .summary-warning{background:#FFF8E8;color:#B36B00;border:1px solid #F7D88F}
        .summary-critical{background:#FEF2F2;color:#B91C1C;border:1px solid #FECACA}
        .manual-count-pill{background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue)}

        .manual-help-line{
            display:flex;
            align-items:flex-start;
            gap:.55rem;
            padding:.62rem 0 .7rem;
            color:var(--rx-text-secondary);
            border-bottom:1px solid var(--rx-border);
        }

        .manual-help-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:21px;
            height:21px;
            flex:0 0 21px;
            border-radius:50%;
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            font-size:.65rem;
            font-weight:800;
        }

        .manual-help-line p{
            margin:0;
            font-size:.7rem;
            line-height:1.5;
        }

        /* CHECKPOINTS — BACKGROUND ON EVERY ITEM */
        .checkpoint-card{
            position:relative !important;
            overflow:hidden !important;
            margin:.62rem 0 0 !important;
            border:1px solid var(--rx-border) !important;
            border-radius:13px !important;
            box-shadow:none !important;
            background:var(--rx-cloud-white) !important;
        }

        .checkpoint-card.checkpoint-passed{
            background:linear-gradient(90deg,var(--rx-cloud-white),var(--rx-white) 42%) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .checkpoint-card.checkpoint-warning{
            background:linear-gradient(90deg,#FFFBF0,var(--rx-white) 42%) !important;
            border-color:#F3DEAA !important;
        }

        .checkpoint-card.checkpoint-failed{
            background:linear-gradient(90deg,#FFF6F6,var(--rx-white) 42%) !important;
            border-color:#F3D4D4 !important;
        }

        .checkpoint-card.checkpoint-manual{
            background:linear-gradient(90deg,var(--rx-cloud-white),var(--rx-white) 42%) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .checkpoint-card[open]{
            box-shadow:0 7px 18px rgba(18,38,25,.045) !important;
        }

        .checkpoint-card .accordion-header{
            min-height:58px !important;
            padding:.78rem .9rem !important;
            background:transparent !important;
        }

        .checkpoint-card .accordion-title-wrap{
            gap:.5rem !important;
        }

        .checkpoint-card .accordion-title{
            color:var(--rx-deep-blue) !important;
            font-size:.8rem !important;
            font-weight:650 !important;
            line-height:1.4 !important;
        }

        .checkpoint-card .accordion-arrow{
            font-size:.68rem !important;
        }

        .checkpoint-card .badge-pages-red,
        .checkpoint-card .badge-pages-warning,
        .checkpoint-card .badge-pages-green,
        .checkpoint-card .badge-pages-blue{
            font-size:.57rem !important;
            font-weight:700 !important;
            padding:.23rem .45rem !important;
        }

        .checkpoint-card .accordion-body-grid{
            display:block !important;
            padding:.15rem .9rem .75rem !important;
            border-top:1px solid rgba(116,128,120,.13) !important;
            background:rgba(255,255,255,.58) !important;
        }

        .checkpoint-card .acc-col{
            display:grid !important;
            grid-template-columns:145px minmax(0,1fr) !important;
            gap:.75rem !important;
            align-items:start !important;
            padding:.62rem 0 !important;
            border-bottom:1px dashed var(--rx-border) !important;
        }

        .checkpoint-card .acc-col:last-child{
            border-bottom:0 !important;
        }

        .checkpoint-card .acc-label{
            margin:0 !important;
            color:var(--rx-text-secondary) !important;
            font-size:.59rem !important;
            font-weight:700 !important;
            letter-spacing:.04em !important;
        }

        .checkpoint-card .acc-val{
            color:var(--rx-deep-blue) !important;
            font-size:.73rem !important;
            font-weight:450 !important;
            line-height:1.62 !important;
        }

        .checkpoint-card .acc-val-badges{
            display:flex !important;
            flex-direction:row !important;
            gap:.4rem !important;
            flex-wrap:wrap !important;
        }

        .checkpoint-card .pill-severity-high,
        .checkpoint-card .pill-severity-medium,
        .checkpoint-card .pill-score{
            font-size:.57rem !important;
            font-weight:700 !important;
            padding:.24rem .46rem !important;
        }

        /* JSON / report actions */
        .json-section{
            margin-bottom:.7rem !important;
        }

        .report-actions{
            margin-bottom:1rem !important;
        }

        .btn{
            font-size:.75rem !important;
            font-weight:600 !important;
        }

        .premium-cta{
            margin-bottom:1rem !important;
            padding:1.1rem !important;
            border-width:1px !important;
            border-radius:16px !important;
        }

        .premium-cta h3{
            font-size:.96rem !important;
            font-weight:700 !important;
        }

        .premium-cta p{
            font-size:.75rem !important;
            line-height:1.55 !important;
        }

        /* Analyzer form typography */
        .form-card-title{
            font-size:1.28rem !important;
            font-weight:700 !important;
        }

        .form-card-subtitle{
            font-size:.82rem !important;
            line-height:1.58 !important;
        }

        .form-label{
            font-size:.78rem !important;
            font-weight:650 !important;
        }

        .form-control{
            font-size:.84rem !important;
        }

        /* Automatic height */
        .metric-card,
        .audit-section,
        .checkpoint-card,
        .accordion-body-grid,
        .ai-section-card,
        .premium-cta,
        .content-wrapper{
            min-height:0 !important;
            height:auto !important;
            max-height:none !important;
        }

        @media(max-width:900px){
            .checkpoint-section-head,
            .category-breakdown-head{
                align-items:flex-start;
                flex-direction:column;
            }

            .checkpoint-summary-pills{
                justify-content:flex-start;
            }

            .category-overall-chip{
                align-items:flex-start;
            }
        }

        @media(max-width:760px){
            body{
                font-size:14px !important;
            }

            .main-content{
                padding:.9rem .75rem 1.4rem !important;
            }

            .audit-section{
                padding:.9rem !important;
            }

            .category-score-row{
                grid-template-columns:1fr;
                gap:.4rem;
            }

            .category-score-result{
                padding-left:2.65rem;
                text-align:left;
            }

            .category-score-result strong,
            .category-score-result span{
                display:inline-block;
            }

            .category-score-result span{
                margin-left:.35rem;
            }

            .checkpoint-card .accordion-header{
                align-items:flex-start !important;
                gap:.55rem !important;
            }

            .checkpoint-card .acc-col{
                grid-template-columns:1fr !important;
                gap:.28rem !important;
            }
        }


        /* ==========================================================
           SEO ANALYZER V7 — CIRCULAR SCORES / PROFILE / AUDIT POLISH
           ========================================================== */

        body{
            font-size:15px !important;
            color:var(--rx-deep-blue) !important;
            line-height:1.62 !important;
        }

        .main-content{
            padding:1.45rem 1.65rem 2.1rem !important;
        }

        /* Overall readable typography */
        .audit-section-title{
            font-size:.72rem !important;
        }

        .info-cell-label{
            font-size:.7rem !important;
        }

        .info-cell-value{
            font-size:.9rem !important;
        }

        .metric-title{
            font-size:.65rem !important;
        }

        .metric-num{
            font-size:1.55rem !important;
        }

        .metric-sub{
            font-size:.71rem !important;
        }

        .ai-title-wrap h3{
            font-size:1.05rem !important;
        }

        .ai-short-overview{
            font-size:.84rem !important;
        }

        .ai-toggle-summary{
            font-size:.8rem !important;
        }

        .ai-toggle-content{
            font-size:.79rem !important;
        }

        .premium-cta h3{
            font-size:1rem !important;
        }

        .premium-cta p{
            font-size:.78rem !important;
        }

        /* BUSINESS PROFILE INFO — distinct background */
        .business-profile-section{
            position:relative !important;
            overflow:hidden !important;
            padding:1.2rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.08),transparent 30%),
                linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 68%) !important;
            box-shadow:0 7px 22px rgba(18,38,25,.04) !important;
        }

        .business-profile-section::before{
            content:"" !important;
            position:absolute !important;
            left:0 !important;
            top:0 !important;
            bottom:0 !important;
            width:3px !important;
            background:linear-gradient(180deg,var(--rx-deep-blue),var(--rx-deep-blue)) !important;
        }

        .business-profile-section .info-grid{
            margin-top:.25rem !important;
            gap:.9rem 1.1rem !important;
        }

        .business-profile-section .info-cell{
            position:relative !important;
            padding:.2rem 0 .2rem .7rem !important;
        }

        .business-profile-section .info-cell::before{
            content:"" !important;
            position:absolute !important;
            left:0 !important;
            top:.45rem !important;
            width:4px !important;
            height:4px !important;
            border-radius:50% !important;
            background:var(--rx-soft-blue) !important;
        }

        /* CATEGORY CIRCLES */
        .category-breakdown-section{
            padding:1.15rem !important;
        }

        .category-score-circles{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
            gap:.9rem;
            padding-top:.85rem;
        }

        .category-circle-item{
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            min-width:0;
            padding:.9rem .7rem;
            border-radius:14px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-border);
            text-align:center;
            transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease;
        }

        .category-circle-item:hover{
            transform:translateY(-3px);
            border-color:var(--rx-ice-blue);
            box-shadow:0 9px 22px rgba(18,38,25,.055);
        }

        .category-circle{
            --ring:var(--rx-steel-blue);
            position:relative;
            width:108px;
            height:108px;
            display:grid;
            place-items:center;
            border-radius:50%;
            background:
                conic-gradient(var(--ring) calc(var(--score) * 1%), var(--rx-border) 0);
        }

        .category-circle::before{
            content:"";
            position:absolute;
            inset:8px;
            border-radius:50%;
            background:var(--rx-white);
            box-shadow:inset 0 0 0 1px var(--rx-border);
        }

        .category-circle-item.good .category-circle{--ring:var(--rx-deep-blue)}
        .category-circle-item.warning .category-circle{--ring:#F59E0B}
        .category-circle-item.critical .category-circle{--ring:#DC2626}

        .category-circle-inner{
            position:relative;
            z-index:1;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
        }

        .category-circle-inner strong{
            color:var(--rx-navy);
            font-size:1.22rem;
            font-weight:750;
            line-height:1;
        }

        .category-circle-inner span{
            margin-top:.18rem;
            color:var(--rx-text-secondary);
            font-size:.56rem;
            font-weight:650;
            line-height:1.25;
        }

        .category-circle-item.good .category-circle-inner span{color:var(--rx-deep-blue)}
        .category-circle-item.warning .category-circle-inner span{color:#B36B00}
        .category-circle-item.critical .category-circle-inner span{color:#B91C1C}

        .category-circle-copy{
            margin-top:.6rem;
        }

        .category-circle-copy h4{
            margin:0;
            color:var(--rx-deep-blue);
            font-size:.75rem;
            font-weight:650;
            line-height:1.35;
        }

        .category-circle-copy p{
            margin:.15rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.61rem;
        }

        /* AUTOMATIC AUDIT */
        .automatic-audit-section{
            margin-top:.15rem !important;
        }

        .automatic-audit-head{
            align-items:center !important;
            padding:.85rem .9rem !important;
            margin-bottom:.65rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:14px !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.065),transparent 32%),
                var(--rx-white) !important;
            box-shadow:0 5px 18px rgba(18,38,25,.035) !important;
        }

        .automatic-audit-title{
            display:flex;
            align-items:flex-start;
            gap:.7rem;
            min-width:0;
        }

        .automatic-audit-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:38px;
            height:38px;
            flex:0 0 38px;
            border-radius:11px;
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            border:1px solid var(--rx-ice-blue);
        }

        .automatic-audit-icon svg{
            width:17px;
            height:17px;
        }

        .automatic-audit-head h3{
            font-size:.98rem !important;
        }

        .automatic-audit-head p{
            font-size:.75rem !important;
            line-height:1.55 !important;
        }

        .automatic-audit-summary{
            display:flex;
            align-items:stretch;
            gap:.4rem;
            flex:0 0 auto;
        }

        .audit-summary-stat{
            min-width:72px;
            padding:.45rem .5rem;
            border-radius:10px;
            text-align:center;
        }

        .audit-summary-stat strong{
            display:block;
            font-size:.86rem;
            font-weight:750;
            line-height:1.1;
        }

        .audit-summary-stat span{
            display:block;
            margin-top:.08rem;
            font-size:.56rem;
            font-weight:650;
        }

        .audit-summary-stat.good{
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
        }

        .audit-summary-stat.warning{
            background:#FFF8E8;
            border:1px solid #F7D88F;
            color:#B36B00;
        }

        .audit-summary-stat.critical{
            background:#FEF2F2;
            border:1px solid #FECACA;
            color:#B91C1C;
        }

        /* CHECKPOINTS — stronger visual hierarchy */
        .checkpoint-card{
            margin:.68rem 0 0 !important;
            border-radius:14px !important;
        }

        .checkpoint-card.checkpoint-passed{
            background:
                linear-gradient(90deg,rgba(52,168,83,.07),rgba(255,255,255,.92) 38%),
                var(--rx-white) !important;
        }

        .checkpoint-card.checkpoint-warning{
            background:
                linear-gradient(90deg,rgba(245,158,11,.09),rgba(255,255,255,.94) 38%),
                var(--rx-white) !important;
        }

        .checkpoint-card.checkpoint-failed{
            background:
                linear-gradient(90deg,rgba(220,38,38,.075),rgba(255,255,255,.94) 38%),
                var(--rx-white) !important;
        }

        .checkpoint-card.checkpoint-manual{
            background:
                linear-gradient(90deg,rgba(59,130,246,.075),rgba(255,255,255,.94) 38%),
                var(--rx-white) !important;
        }

        .checkpoint-card .accordion-header{
            min-height:62px !important;
            padding:.82rem .95rem !important;
        }

        .checkpoint-card .accordion-title{
            font-size:.84rem !important;
            font-weight:650 !important;
        }

        .checkpoint-card .badge-pages-red,
        .checkpoint-card .badge-pages-warning,
        .checkpoint-card .badge-pages-green,
        .checkpoint-card .badge-pages-blue{
            font-size:.6rem !important;
        }

        .checkpoint-card .accordion-body-grid{
            padding:.18rem .95rem .8rem !important;
        }

        .checkpoint-card .acc-col{
            grid-template-columns:150px minmax(0,1fr) !important;
            gap:.8rem !important;
            padding:.68rem 0 !important;
        }

        .checkpoint-card .acc-label{
            font-size:.62rem !important;
        }

        .checkpoint-card .acc-val{
            color:var(--rx-deep-blue) !important;
            font-size:.77rem !important;
            line-height:1.65 !important;
        }

        .checkpoint-card .pill-severity-high,
        .checkpoint-card .pill-severity-medium,
        .checkpoint-card .pill-score{
            font-size:.6rem !important;
        }

        /* Manual section */
        .manual-checkpoint-section .checkpoint-section-head{
            padding:.75rem .2rem !important;
        }

        .manual-help-line p{
            font-size:.73rem !important;
        }

        /* Forms / buttons */
        .form-card-subtitle{
            font-size:.86rem !important;
        }

        .form-label{
            font-size:.81rem !important;
        }

        .form-control{
            font-size:.88rem !important;
        }

        .btn{
            font-size:.78rem !important;
        }

        @media(max-width:1000px){
            .automatic-audit-head{
                align-items:flex-start !important;
                flex-direction:column !important;
            }

            .automatic-audit-summary{
                width:100%;
            }

            .audit-summary-stat{
                flex:1;
            }
        }

        @media(max-width:760px){
            body{
                font-size:14.5px !important;
            }

            .main-content{
                padding:.95rem .8rem 1.5rem !important;
            }

            .category-score-circles{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }

            .category-circle{
                width:96px;
                height:96px;
            }

            .checkpoint-card .acc-col{
                grid-template-columns:1fr !important;
                gap:.28rem !important;
            }
        }

        @media(max-width:460px){
            .category-score-circles{
                grid-template-columns:1fr;
            }
        }


        /* ==========================================================
           SEO ANALYZER V8 — MANUAL / CATEGORY / PROFILE / METRICS POLISH
           No PHP/JS logic changes.
           ========================================================== */

        body{
            font-size:15px !important;
            line-height:1.64 !important;
        }

        .main-content{
            padding:1.5rem 1.7rem 2.15rem !important;
        }

        /* MANUAL REVIEW — match Automatic Audit */
        .manual-audit-head{
            align-items:center !important;
            padding:.85rem .9rem !important;
            margin-bottom:.65rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:14px !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(59,130,246,.065),transparent 32%),
                var(--rx-white) !important;
            box-shadow:0 5px 18px rgba(18,38,25,.035) !important;
        }

        .automatic-audit-icon.manual{
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .manual-audit-summary{
            display:flex;
            align-items:stretch;
            flex:0 0 auto;
        }

        .manual-summary-stat{
            min-width:82px;
            padding:.48rem .58rem;
            border-radius:10px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
            text-align:center;
        }

        .manual-summary-stat strong{
            display:block;
            font-size:.92rem;
            font-weight:750;
            line-height:1.1;
        }

        .manual-summary-stat span{
            display:block;
            margin-top:.08rem;
            font-size:.58rem;
            font-weight:650;
        }

        .manual-help-line{
            margin-bottom:.1rem !important;
            padding:.68rem .1rem .75rem !important;
            border-bottom:1px solid var(--rx-border) !important;
        }

        .manual-help-line p{
            font-size:.77rem !important;
            line-height:1.58 !important;
        }

        .manual-help-line p strong{
            color:var(--rx-deep-blue) !important;
            font-weight:650 !important;
        }

        /* CATEGORY SCORE — more advanced / modern */
        .category-breakdown-section{
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.055),transparent 34%),
                var(--rx-white) !important;
        }

        .category-score-circles{
            grid-template-columns:repeat(auto-fit,minmax(180px,1fr)) !important;
            gap:1rem !important;
            padding-top:.95rem !important;
        }

        .category-circle-item{
            position:relative;
            overflow:hidden;
            min-height:260px;
            justify-content:flex-start !important;
            padding:.85rem .85rem .8rem !important;
            border-radius:16px !important;
            border:1px solid var(--rx-border) !important;
            background:
                linear-gradient(180deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%) !important;
            box-shadow:0 6px 18px rgba(18,38,25,.035) !important;
        }

        .category-circle-item::after{
            content:"";
            position:absolute;
            width:90px;
            height:90px;
            right:-45px;
            bottom:-45px;
            border-radius:50%;
            background:var(--cat-soft,var(--rx-cloud-white));
            opacity:.9;
        }

        .category-circle-item.good{--cat-soft:var(--rx-cloud-white)}
        .category-circle-item.warning{--cat-soft:#FFF5D9}
        .category-circle-item.critical{--cat-soft:#FDEBEB}

        .category-circle-topline{
            width:100%;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.5rem;
            margin-bottom:.7rem;
        }

        .category-circle-state,
        .category-circle-points{
            display:inline-flex;
            align-items:center;
            min-height:23px;
            padding:.23rem .45rem;
            border-radius:999px;
            font-size:.57rem;
            font-weight:700;
        }

        .category-circle-state{
            background:var(--rx-cloud-white);
            color:var(--rx-text-secondary);
            border:1px solid var(--rx-border);
        }

        .category-circle-item.good .category-circle-state{
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            border-color:var(--rx-ice-blue);
        }

        .category-circle-item.warning .category-circle-state{
            background:#FFF8E8;
            color:#B36B00;
            border-color:#F7D88F;
        }

        .category-circle-item.critical .category-circle-state{
            background:#FEF2F2;
            color:#B91C1C;
            border-color:#FECACA;
        }

        .category-circle-points{
            background:var(--rx-cloud-white);
            color:var(--rx-text-secondary);
            border:1px solid var(--rx-border);
        }

        .category-circle{
            width:116px !important;
            height:116px !important;
            margin-top:.1rem;
            box-shadow:0 8px 18px rgba(18,38,25,.045);
        }

        .category-circle::before{
            inset:9px !important;
        }

        .category-circle-inner strong{
            font-size:1.36rem !important;
        }

        .category-circle-inner span{
            margin-top:.14rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.58rem !important;
            font-weight:650 !important;
        }

        .category-circle-copy{
            margin-top:.72rem !important;
        }

        .category-circle-copy h4{
            font-size:.81rem !important;
            font-weight:650 !important;
        }

        .category-circle-copy p{
            min-height:2.4em;
            margin-top:.18rem !important;
            font-size:.65rem !important;
            line-height:1.45 !important;
        }

        .category-circle-footer{
            position:relative;
            z-index:1;
            width:100%;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.5rem;
            margin-top:auto;
            padding-top:.65rem;
            border-top:1px solid var(--rx-border);
        }

        .category-circle-footer span{
            color:var(--rx-text-secondary);
            font-size:.58rem;
            font-weight:650;
        }

        .category-circle-footer strong{
            color:var(--rx-deep-blue);
            font-size:.62rem;
            font-weight:700;
        }

        .category-circle-item.good .category-circle-footer strong{color:var(--rx-deep-blue)}
        .category-circle-item.warning .category-circle-footer strong{color:#B36B00}
        .category-circle-item.critical .category-circle-footer strong{color:#B91C1C}

        /* BUSINESS PROFILE — old layout, improved background/visuals only */
        .business-profile-section{
            position:relative !important;
            overflow:hidden !important;
            padding:1.2rem !important;
            background:
                radial-gradient(circle at 96% 12%,rgba(52,168,83,.075),transparent 24%),
                radial-gradient(circle at 4% 100%,rgba(59,130,246,.035),transparent 22%),
                linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 72%) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .business-profile-section::before{
            content:"" !important;
            position:absolute !important;
            top:0 !important;
            left:0 !important;
            width:100% !important;
            height:3px !important;
            background:linear-gradient(90deg,var(--rx-deep-blue),var(--rx-steel-blue),transparent 72%) !important;
        }

        .business-profile-section::after{
            content:"";
            position:absolute;
            right:-55px;
            top:-60px;
            width:150px;
            height:150px;
            border-radius:50%;
            border:24px solid rgba(52,168,83,.035);
            pointer-events:none;
        }

        .business-profile-section .info-grid{
            position:relative !important;
            z-index:1 !important;
            gap:1rem 1.2rem !important;
            margin-top:.2rem !important;
        }

        .business-profile-section .info-cell{
            padding:0 !important;
        }

        .business-profile-section .info-cell::before{
            display:none !important;
        }

        .business-profile-section .info-cell-label{
            font-size:.71rem !important;
        }

        .business-profile-section .info-cell-value{
            font-size:.91rem !important;
        }

        /* METRICS ROW — stronger hierarchy */
        .metrics-grid-row{
            gap:.8rem !important;
            margin-bottom:1rem !important;
        }

        .metric-card{
            position:relative !important;
            overflow:hidden !important;
            min-height:118px !important;
            padding:.9rem .95rem !important;
            border-radius:15px !important;
            border:1px solid var(--rx-border) !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.05),transparent 38%),
                var(--rx-white) !important;
            box-shadow:0 6px 20px rgba(18,38,25,.035) !important;
        }

        .metric-card::after{
            content:"";
            position:absolute;
            left:.9rem;
            right:.9rem;
            bottom:0;
            height:3px;
            border-radius:999px 999px 0 0;
            background:var(--rx-border);
        }

        .metric-card:nth-child(1)::after{background:linear-gradient(90deg,var(--rx-deep-blue),var(--rx-steel-blue))}
        .metric-card:nth-child(2)::after{background:linear-gradient(90deg,var(--rx-steel-blue),var(--rx-soft-blue))}
        .metric-card:nth-child(3)::after{background:linear-gradient(90deg,var(--rx-steel-blue),var(--rx-soft-blue))}
        .metric-card:nth-child(4)::after{background:linear-gradient(90deg,#F59E0B,#F7C45E)}

        .metric-title{
            color:var(--rx-text-secondary) !important;
            font-size:.66rem !important;
            letter-spacing:.04em !important;
        }

        .metric-num{
            margin:.2rem 0 .16rem !important;
            font-size:1.62rem !important;
            font-weight:750 !important;
            letter-spacing:-.035em !important;
        }

        .metric-sub{
            color:var(--rx-text-secondary) !important;
            font-size:.72rem !important;
            line-height:1.45 !important;
        }

        /* CHECKPOINT DETAILS — raise description/details text size */
        .checkpoint-card .accordion-title{
            font-size:.86rem !important;
        }

        .checkpoint-card .acc-label{
            font-size:.64rem !important;
        }

        .checkpoint-card .acc-val{
            font-size:.81rem !important;
            line-height:1.66 !important;
        }

        .checkpoint-card .acc-val p,
        .checkpoint-card .acc-val div,
        .checkpoint-card .acc-val span:not(.badge-pages-red):not(.badge-pages-warning):not(.badge-pages-green):not(.badge-pages-blue):not(.pill-severity-high):not(.pill-severity-medium):not(.pill-score){
            font-size:.81rem !important;
            line-height:1.66 !important;
        }

        .checkpoint-card .acc-val ul,
        .checkpoint-card .acc-val ol,
        .checkpoint-card .acc-val li{
            font-size:.8rem !important;
            line-height:1.65 !important;
        }

        .checkpoint-card .acc-val code,
        .checkpoint-card .acc-val pre{
            font-size:.74rem !important;
            line-height:1.55 !important;
        }

        /* Overall text bump */
        .audit-section-title{
            font-size:.73rem !important;
        }

        .checkpoint-section-head h3{
            font-size:1rem !important;
        }

        .checkpoint-section-head p{
            font-size:.77rem !important;
        }

        .ai-short-overview{
            font-size:.85rem !important;
        }

        .ai-toggle-content{
            font-size:.8rem !important;
        }

        .premium-cta p{
            font-size:.79rem !important;
        }

        @media(max-width:1000px){
            .manual-audit-head{
                align-items:flex-start !important;
                flex-direction:column !important;
            }

            .manual-audit-summary{
                width:100%;
            }

            .manual-summary-stat{
                width:100%;
            }
        }

        @media(max-width:760px){
            .category-score-circles{
                grid-template-columns:repeat(2,minmax(0,1fr)) !important;
            }

            .category-circle-item{
                min-height:245px;
            }

            .metrics-grid-row{
                grid-template-columns:repeat(2,minmax(0,1fr)) !important;
            }

            .checkpoint-card .acc-val,
            .checkpoint-card .acc-val p,
            .checkpoint-card .acc-val div,
            .checkpoint-card .acc-val li{
                font-size:.8rem !important;
            }
        }

        @media(max-width:480px){
            .category-score-circles{
                grid-template-columns:1fr !important;
            }

            .metrics-grid-row{
                grid-template-columns:1fr 1fr !important;
                gap:.6rem !important;
            }

            .metric-card{
                min-height:110px !important;
            }
        }


        /* ==========================================================
           SEO ANALYZER V9 — FINAL REQUESTED REFINEMENTS
           ========================================================== */
        .json-section,
        .json-section-hidden{
            display:none !important;
        }

        .category-score-circles{
            display:grid !important;
            grid-template-columns:repeat(3,minmax(0,1fr)) !important;
            gap:1rem !important;
        }

        .category-circle-item{
            min-height:300px !important;
            padding:.9rem !important;
        }

        .category-circle-copy p{
            min-height:4.4em !important;
            font-size:.69rem !important;
            line-height:1.5 !important;
        }

        .category-insights{
            width:100%;
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:.45rem;
            margin:.65rem;
        }

        .category-insights > div{
            padding:.5rem .55rem;
            border:1px solid var(--rx-border);
            border-radius:9px;
            background:var(--rx-cloud-white);
            text-align:left;
        }

        .category-insights span{
            display:block;
            color:var(--rx-text-secondary);
            font-size:.55rem;
            font-weight:650;
            text-transform:uppercase;
            letter-spacing:.04em;
        }

        .category-insights strong{
            display:block;
            margin-top:.08rem;
            color:var(--rx-deep-blue);
            font-size:.72rem;
            font-weight:700;
        }

        .category-overall-chip.highlighted{
            min-width:190px !important;
            padding:.75rem .85rem !important;
            border-radius:12px !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(255,255,255,.14),transparent 32%),
                linear-gradient(135deg,var(--rx-deep-blue),var(--rx-deep-blue)) !important;
            color:var(--rx-white) !important;
            box-shadow:0 8px 20px rgba(52,168,83,.18) !important;
        }

        .category-overall-chip.highlighted span{
            color:rgba(255,255,255,.72) !important;
        }

        .category-overall-chip.highlighted strong{
            color:var(--rx-white) !important;
            font-size:1.45rem !important;
        }

        .category-overall-chip.highlighted small{
            display:block;
            margin-top:.16rem;
            color:rgba(255,255,255,.72);
            font-size:.6rem;
            line-height:1.35;
        }

        /* Key Metrics below category breakdown */
        .metrics-grid-row{
            margin-top:.95rem !important;
            margin-bottom:1rem !important;
        }

        .metric-card{
            min-height:128px !important;
            padding:1rem !important;
        }

        .metric-card .metric-title{
            font-size:.69rem !important;
        }

        .metric-card .metric-num{
            font-size:1.75rem !important;
        }

        .metric-card .metric-sub{
            font-size:.75rem !important;
        }

        .metrics-grid-row .metric-card:first-child{
            background:
                radial-gradient(circle at 100% 0%,rgba(255,255,255,.14),transparent 34%),
                linear-gradient(135deg,var(--rx-deep-blue),var(--rx-deep-blue)) !important;
            border-color:transparent !important;
            box-shadow:0 10px 24px rgba(52,168,83,.18) !important;
        }

        .metrics-grid-row .metric-card:first-child .metric-title,
        .metrics-grid-row .metric-card:first-child .metric-sub{
            color:rgba(255,255,255,.76) !important;
        }

        .metrics-grid-row .metric-card:first-child .metric-num{
            color:var(--rx-white) !important;
            -webkit-text-fill-color:var(--rx-white) !important;
            background:none !important;
        }

        .metrics-grid-row .metric-card:first-child::after{
            background:rgba(255,255,255,.4) !important;
        }

        .pill-severity-medium{
            background:#FFF4D8 !important;
            color:#A86100 !important;
            border:1px solid #F2CF82 !important;
        }

        .pill-severity-medium::before{
            content:"";
            display:inline-block;
            width:6px;
            height:6px;
            margin-right:.28rem;
            border-radius:50%;
            background:#F59E0B;
            vertical-align:middle;
        }

        .premium-manual-head{
            position:relative !important;
            overflow:hidden !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(59,130,246,.08),transparent 30%),
                linear-gradient(135deg,var(--rx-cloud-white),var(--rx-white)) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .premium-manual-head::after{
            content:"";
            position:absolute;
            width:110px;
            height:110px;
            right:-55px;
            bottom:-65px;
            border-radius:50%;
            border:20px solid rgba(59,130,246,.035);
            pointer-events:none;
        }

        .manual-summary-stat.primary{
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .manual-summary-stat.secondary{
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
            border:1px solid var(--rx-cloud-white) !important;
        }

        @media(max-width:1100px){
            .category-score-circles{
                grid-template-columns:repeat(2,minmax(0,1fr)) !important;
            }
        }

        @media(max-width:700px){
            .category-score-circles{
                grid-template-columns:1fr !important;
            }

            .category-overall-chip.highlighted{
                width:100%;
                min-width:0 !important;
                align-items:flex-start !important;
            }

            .metrics-grid-row{
                grid-template-columns:repeat(2,minmax(0,1fr)) !important;
            }
        }


        /* ==========================================================
           SEO ANALYZER V10 — CATEGORY FOCUS + SORTED CHECKPOINTS + SAFE PRINT
           ========================================================== */

        .category-breakdown-section{
            position:relative !important;
            overflow:hidden !important;
            padding:1.2rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:18px !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.075),transparent 30%),
                radial-gradient(circle at 0% 100%,rgba(59,130,246,.025),transparent 24%),
                linear-gradient(180deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%) !important;
            box-shadow:0 10px 28px rgba(18,38,25,.05) !important;
        }

        .category-breakdown-section::before{
            content:"" !important;
            position:absolute !important;
            left:0 !important;
            right:0 !important;
            top:0 !important;
            height:3px !important;
            background:linear-gradient(90deg,var(--rx-deep-blue),var(--rx-steel-blue),transparent 76%) !important;
        }

        .category-breakdown-head{
            align-items:center !important;
            padding:.15rem .05rem .95rem !important;
            margin-bottom:.1rem !important;
        }

        .category-breakdown-head h3{
            font-size:1rem !important;
            font-weight:700 !important;
            letter-spacing:-.018em !important;
        }

        .category-breakdown-sub{
            max-width:780px !important;
            font-size:.76rem !important;
            line-height:1.56 !important;
        }

        .category-overall-chip.highlighted{
            min-width:210px !important;
            padding:.85rem .95rem !important;
            border-radius:14px !important;
            box-shadow:0 10px 24px rgba(52,168,83,.21) !important;
        }

        .category-overall-chip.highlighted span{
            font-size:.6rem !important;
            font-weight:700 !important;
        }

        .category-overall-chip.highlighted strong{
            margin-top:.1rem !important;
            font-size:1.55rem !important;
            letter-spacing:-.035em !important;
        }

        .category-overall-chip.highlighted small{
            font-size:.62rem !important;
            line-height:1.4 !important;
        }

        .category-score-circles{
            gap:.9rem !important;
        }

        .category-circle-item{
            position:relative !important;
            min-height:318px !important;
            padding:.85rem .85rem .8rem !important;
            border-radius:16px !important;
            border:1px solid var(--rx-border) !important;
            background:
                radial-gradient(circle at 100% 0%,var(--cat-glow,rgba(148,163,184,.055)),transparent 30%),
                linear-gradient(180deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%) !important;
            box-shadow:
                0 7px 20px rgba(18,38,25,.035),
                inset 0 1px 0 rgba(255,255,255,.85) !important;
        }

        .category-circle-item.good{--cat-glow:rgba(52,168,83,.08)}
        .category-circle-item.warning{--cat-glow:rgba(245,158,11,.09)}
        .category-circle-item.critical{--cat-glow:rgba(220,38,38,.075)}

        .category-circle-item:hover{
            transform:translateY(-4px) !important;
            box-shadow:0 14px 30px rgba(18,38,25,.075) !important;
        }

        .category-circle-topline{
            margin-bottom:.55rem !important;
        }

        .category-circle-state,
        .category-circle-points{
            min-height:24px !important;
            padding:.25rem .48rem !important;
            font-size:.59rem !important;
        }

        .category-circle{
            width:120px !important;
            height:120px !important;
            margin:.1rem auto 0 !important;
        }

        .category-circle::before{
            inset:9px !important;
        }

        .category-circle-inner strong{
            font-size:1.42rem !important;
        }

        .category-circle-inner span{
            font-size:.59rem !important;
        }

        .category-circle-copy{
            margin-top:.72rem !important;
        }

        .category-circle-copy h4{
            font-size:.83rem !important;
            line-height:1.35 !important;
        }

        .category-circle-copy p{
            min-height:4.6em !important;
            margin-top:.2rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.7rem !important;
            line-height:1.52 !important;
        }

        .category-insights{
            display:grid !important;
            grid-template-columns:1fr 1fr !important;
            gap:.5rem !important;
            width:100% !important;
            margin-top:.65rem !important;
        }

        .category-insight-item{
            display:grid !important;
            grid-template-columns:30px minmax(0,1fr) !important;
            align-items:center !important;
            gap:.48rem !important;
            padding:.55rem .58rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:10px !important;
            background:var(--rx-cloud-white) !important;
            text-align:left !important;
        }

        .category-insight-item.coverage{
            background:linear-gradient(135deg,var(--rx-cloud-white),var(--rx-white)) !important;
            border-color:var(--rx-ice-blue) !important;
        }

        .category-insight-item.gap{
            background:linear-gradient(135deg,#FFF9EC,var(--rx-white)) !important;
            border-color:#F2E1B8 !important;
        }

        .category-insight-icon{
            display:flex !important;
            align-items:center !important;
            justify-content:center !important;
            width:30px !important;
            height:30px !important;
            border-radius:9px !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
        }

        .category-insight-item.gap .category-insight-icon{
            background:#FFF3D8 !important;
            color:#D97706 !important;
        }

        .category-insight-icon svg{
            width:14px !important;
            height:14px !important;
        }

        .category-insight-item > div > span{
            display:block !important;
            color:var(--rx-text-secondary) !important;
            font-size:.55rem !important;
            font-weight:700 !important;
            text-transform:uppercase !important;
            letter-spacing:.04em !important;
        }

        .category-insight-item > div > strong{
            display:inline-block !important;
            margin-top:.04rem !important;
            color:var(--rx-deep-blue) !important;
            font-size:.78rem !important;
            font-weight:750 !important;
        }

        .category-insight-item > div > small{
            display:inline-block !important;
            margin-left:.2rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.52rem !important;
            font-weight:500 !important;
        }

        .category-circle-footer{
            padding-top:.62rem !important;
        }

        body.seo-print-mode{
            background:var(--rx-white) !important;
        }

        body.seo-print-mode .sidebar,
        body.seo-print-mode .mobile-admin-header,
        body.seo-print-mode .sidebar-overlay,
        body.seo-print-mode .ai-sticky-label,
        body.seo-print-mode .trial-banner,
        body.seo-print-mode .report-actions,
        body.seo-print-mode .json-section,
        body.seo-print-mode .json-section-hidden,
        body.seo-print-mode .premium-cta,
        body.seo-print-mode .btn-dark-audit-action,
        body.seo-print-mode button,
        body.seo-print-mode .btn{
            display:none !important;
        }

        body.seo-print-mode .layout-container,
        body.seo-print-mode .main-content,
        body.seo-print-mode .content-wrapper{
            display:block !important;
            width:100% !important;
            max-width:none !important;
            margin:0 !important;
            padding:0 !important;
            height:auto !important;
            min-height:0 !important;
        }

        body.seo-print-mode .audit-section,
        body.seo-print-mode .ai-section-card,
        body.seo-print-mode .tabbed-audit-section,
        body.seo-print-mode .checkpoint-card,
        body.seo-print-mode .category-circle-item,
        body.seo-print-mode .metric-card{
            break-inside:avoid !important;
            page-break-inside:avoid !important;
        }

        body.seo-print-mode .category-score-circles{
            grid-template-columns:repeat(3,1fr) !important;
        }

        body.seo-print-mode .metrics-grid-row{
            grid-template-columns:repeat(4,1fr) !important;
        }

        @media print{
            @page{
                size:A4;
                margin:12mm;
            }

            body{
                background:var(--rx-white) !important;
            }

            .sidebar,
            .mobile-admin-header,
            .sidebar-overlay,
            .ai-sticky-label,
            .trial-banner,
            .report-actions,
            .json-section,
            .json-section-hidden,
            .premium-cta,
            .btn-dark-audit-action,
            button,
            .btn{
                display:none !important;
            }

            .layout-container,
            .main-content,
            .content-wrapper{
                display:block !important;
                width:100% !important;
                max-width:none !important;
                margin:0 !important;
                padding:0 !important;
                height:auto !important;
                min-height:0 !important;
            }

            .audit-section,
            .ai-section-card,
            .tabbed-audit-section,
            .checkpoint-card,
            .category-circle-item,
            .metric-card{
                break-inside:avoid !important;
                page-break-inside:avoid !important;
            }

            .category-score-circles{
                grid-template-columns:repeat(3,1fr) !important;
            }

            .metrics-grid-row{
                grid-template-columns:repeat(4,1fr) !important;
            }
        }

        @media(max-width:700px){
            .category-insights{
                grid-template-columns:1fr !important;
            }
        }

    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">

        <div class="page-header-banner animate-fade">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                </div>
                <div class="header-banner-info">
                    <h1>AI SEO Analyzer</h1>
                    <p class="subtitle">Local GMB audit · NAP consistency · Rankings health check</p>
                </div>
            </div>
        </div>

        <?php if ($isFreeTrial): ?>
            <div class="trial-banner animate-fade">
                <div class="trial-banner-left">
                    <div class="trial-icon-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <div class="trial-text">
                        <h4>Premium feature — requires an active plan<?php if ($daysLeft !== null): ?> — <span style="color:<?php echo $daysLeft <= 5 ? '#DC2626' : '#B45309'; ?>;"><?php echo $daysLeft; ?> day<?php echo $daysLeft !== 1 ? 's' : ''; ?> left</span><?php endif; ?></h4>
                        <p>Upgrade to unlock full audit capabilities and PDF export.</p>
                    </div>
                </div>
                <a href="index.php?route=business/billing" class="btn-upgrade">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    Upgrade Plan
                </a>
            </div>
        <?php endif; ?>

        <?php if (!$analyzerData || $isEditMode): ?>
        <div class="content-wrapper animate-fade">
            <div class="seo-intro-grid">
                
                <!-- Left: Action-focused Intake Form -->
                <div class="form-card" style="border: 1px solid var(--gray-200); border-radius: var(--radius-xl); padding: 2rem; box-shadow: var(--shadow-md); margin-bottom: 0;">
                    <span style="font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--green-600); letter-spacing:0.08em; display:inline-block; margin-bottom:0.4rem; background:var(--green-50); padding:0.2rem 0.6rem; border-radius:var(--radius-full);">Instant Local Audit</span>
                    <h2 class="form-card-title" style="font-size: 1.4rem; margin-bottom:0.4rem; line-height: 1.2;">AI Search Visibility Scan</h2>
                    <p class="form-card-subtitle" style="font-size: 0.84rem; color: var(--gray-500); margin-bottom: 1.5rem;">Enter your primary target keyword and local area below. Our AI will perform a real-time audit of 20+ search checkpoints to verify your GBP health and discover SEO opportunities.</p>
                    
                    <form id="analyzer-intake-form">
                        <!-- Hidden default value for budget_availability to ensure backend logic continues working unmodified -->
                        <input type="hidden" name="budget_availability" value="diy">

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label class="form-label" for="target_keyword" style="font-size:0.78rem; font-weight:700; color:var(--gray-800); margin-bottom:0.25rem;">Target Keyword *</label>
                            <input class="form-control" type="text" id="target_keyword" name="target_keyword" placeholder="e.g. Best Pizza NYC, Coffee Shop Boston" value="<?php echo htmlspecialchars($analyzerData['intake']['target_keyword'] ?? ''); ?>" required style="padding:0.75rem 0.95rem; font-size:0.88rem;">
                            <span style="font-size:0.7rem; color:var(--gray-400);">What keyword do you want to rank for?</span>
                        </div>

                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label class="form-label" for="target_city" style="font-size:0.78rem; font-weight:700; color:var(--gray-800); margin-bottom:0.25rem;">Target City / Area</label>
                            <input class="form-control" type="text" id="target_city" name="target_city" placeholder="e.g. Brooklyn, Manhattan, Austin" value="<?php echo htmlspecialchars($analyzerData['intake']['target_city'] ?? ''); ?>" style="padding:0.75rem 0.95rem; font-size:0.88rem;">
                            <span style="font-size:0.7rem; color:var(--gray-400);">Which specific city or neighborhood should we analyze?</span>
                        </div>

                        <div class="form-submit-area">
                            <button type="submit" class="btn btn-primary btn-xl" id="btn-submit-analyzer" <?php echo $isExpired ? 'disabled style="padding:0.85rem; font-size:0.95rem; width:100%; justify-content:center; background:var(--gray-400); color:var(--gray-600); opacity: 0.65; cursor: not-allowed; font-weight:700; border-radius:var(--radius-md); border:none;"' : 'style="padding:0.85rem; font-size:0.95rem; width:100%; justify-content:center; background:var(--green-gradient); font-weight:700; border-radius:var(--radius-md); box-shadow:var(--shadow-lg);"'; ?>>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:0.35rem; display:inline-block; vertical-align:middle;"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                <?php echo $isExpired ? 'Plan Expired — Upgrade to Analyze' : 'Analyze My Business'; ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right: Benefits and Step Process Cards -->
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    
                    <!-- What the Analyzer Checks -->
                    <div style="background:var(--white); border:1px solid var(--gray-200); border-radius:var(--radius-xl); padding:1.25rem; box-shadow:var(--shadow-sm);">
                        <h4 style="font-size:0.88rem; font-weight:800; color:var(--gray-900); margin-bottom:0.75rem; text-transform:uppercase; letter-spacing:0.04em;">What We Check</h4>
                        
                        <div style="display:flex; flex-direction:column; gap:0.75rem;">
                            <div style="display:flex; gap:0.6rem; align-items:flex-start;">
                                <div style="width:20px; height:20px; border-radius:50%; background:var(--green-50); border:1px solid var(--green-200); display:flex; align-items:center; justify-content:center; color:var(--green-600); font-weight:800; font-size:0.7rem; flex-shrink:0; margin-top:2px;">✓</div>
                                <div>
                                    <h5 style="font-size:0.78rem; font-weight:700; color:var(--gray-900);">GBP Quality & Information</h5>
                                    <p style="font-size:0.72rem; color:var(--gray-500); line-height:1.4;">Checks business name guidelines compliance, operating hours, categories, and photos library density.</p>
                                </div>
                            </div>

                            <div style="display:flex; gap:0.6rem; align-items:flex-start;">
                                <div style="width:20px; height:20px; border-radius:50%; background:var(--green-50); border:1px solid var(--green-200); display:flex; align-items:center; justify-content:center; color:var(--green-600); font-weight:800; font-size:0.7rem; flex-shrink:0; margin-top:2px;">✓</div>
                                <div>
                                    <h5 style="font-size:0.78rem; font-weight:700; color:var(--gray-900);">Search Visibility & Listing Health</h5>
                                    <p style="font-size:0.72rem; color:var(--gray-500); line-height:1.4;">Audits local directory indexation, Google Maps prominence, and missing business setup identifiers.</p>
                                </div>
                            </div>

                            <div style="display:flex; gap:0.6rem; align-items:flex-start;">
                                <div style="width:20px; height:20px; border-radius:50%; background:var(--green-50); border:1px solid var(--green-200); display:flex; align-items:center; justify-content:center; color:var(--green-600); font-weight:800; font-size:0.7rem; flex-shrink:0; margin-top:2px;">✓</div>
                                <div>
                                    <h5 style="font-size:0.78rem; font-weight:700; color:var(--gray-900);">Reviews, Trust & Schema</h5>
                                    <p style="font-size:0.72rem; color:var(--gray-500); line-height:1.4;">Checks rating score benchmarks, review volume, owner response rates, and LocalBusiness schema markup.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- What Happens After Analysis -->
                    <div style="background:var(--blue-50); border:1px solid var(--blue-100); border-radius:var(--radius-xl); padding:1.25rem;">
                        <h4 style="font-size:0.8rem; font-weight:800; color:var(--blue-800); margin-bottom:0.6rem; text-transform:uppercase; letter-spacing:0.04em;">How It Works</h4>
                        
                        <ol style="margin:0; padding-left:1rem; font-size:0.74rem; color:var(--blue-700); line-height:1.6; font-weight:550; display:flex; flex-direction:column; gap:0.4rem;">
                            <li>Specify target keyword and city location.</li>
                            <li>AI fetches real-time maps metadata and compares schema records.</li>
                            <li>Generates a comprehensive SEO audit report and dynamic action checklist.</li>
                        </ol>
                    </div>

                </div>
            </div>
            
            <!-- Extra info banner at bottom -->
            <div class="important-note" style="margin-top:1.5rem; margin-bottom:0;">
                <div class="important-note-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
                <div class="important-note-content">
                    <h4>Understanding Your Audit Score</h4>
                    <p>This tool analyzes important and basic checkpoints about your business profile and presents them in a clear, professional way so you can easily see what's wrong and what you can improve. Actual ranking on Google Maps and Search depends on various factors including competition, review velocity, user engagement, and proximity to searchers.</p>
                </div>
            </div>
        </div>

        <?php else:
        $report   = $analyzerData['report'];
        $biz      = $report['business_info'];
        $scores   = $report['scores'];
        $aiSum    = $report['ai_summary'] ?? null;
        $autoChecklist = [];
        $passedCount = 0; $warnCount = 0; $failCount = 0;
        foreach ($report['checklist'] as $key => $item) {
            $autoChecklist[$key] = $item;
            match($item['status']) { 'Passed' => $passedCount++, 'Warning' => $warnCount++, 'Failed' => $failCount++, default => null };
        }
        $scanDate = !empty($report['timestamp']) ? date('M d, Y · H:i', strtotime($report['timestamp'])) : 'Unknown';
        $gmbUpdatedAt = !empty($business['gmb_data_updated_at']) ? date('M d, Y · H:i', strtotime($business['gmb_data_updated_at'])) : null;
        ?>

        <div class="content-wrapper animate-fade">

            <div class="audit-dark-header">
                <div class="audit-dark-left">
                    <div class="audit-dark-status-tag">GMB Audit & Local Diagnostics</div>
                    <div class="audit-dark-title"><span class="audit-status-dot"></span> <?php echo htmlspecialchars($biz['business_name']); ?> Profile Audit</div>
                    <div class="audit-dark-sub">Category: <?php echo htmlspecialchars($biz['category']); ?> · Completed: <?php echo $scanDate; ?><?php if ($gmbUpdatedAt): ?> · GMB Synced: <?php echo $gmbUpdatedAt; ?><?php endif; ?></div>
                </div>
                <div class="audit-dark-right">
                    <span class="audit-dark-scans">Status: <strong style="color:var(--rx-white);"><?php echo htmlspecialchars($biz['status'] ?? 'OPERATIONAL'); ?></strong></span>
                    <a href="index.php?route=business/seo-analytics&edit=1" class="btn-dark-audit-action">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                        Re-Audit
                    </a>
                </div>
            </div>

            <!-- Business Profile Info -->
            <div class="audit-section business-profile-section">
                <p class="audit-section-title">Business Profile Information</p>
                <div class="info-grid">
                    <div class="info-cell"><span class="info-cell-label">Business Name</span><span class="info-cell-value"><?php echo htmlspecialchars($biz['business_name']); ?></span></div>
                    <div class="info-cell"><span class="info-cell-label">Primary Category</span><span class="info-cell-value"><?php echo htmlspecialchars($biz['category']); ?></span></div>
                    <div class="info-cell"><span class="info-cell-label">GMB Status</span><span class="info-cell-value"><span class="badge <?php echo ($biz['status'] ?? '') === 'OPERATIONAL' ? 'badge-green' : 'badge-red'; ?>"><?php echo htmlspecialchars($biz['status'] ?? 'UNKNOWN'); ?></span></span></div>
                    <div class="info-cell"><span class="info-cell-label">Rating & Reviews</span><span class="info-cell-value"><?php echo $biz['rating']; ?> ★ <small style="color:var(--gray-500);font-weight:500;">(<?php echo $biz['reviews_count']; ?> reviews)</small></span></div>
                    <div class="info-cell"><span class="info-cell-label">Phone</span><span class="info-cell-value"><?php echo !empty($biz['phone']) ? htmlspecialchars($biz['phone']) : '<span style="color:var(--red-500);">Not connected</span>'; ?></span></div>
                    <div class="info-cell"><span class="info-cell-label">Website</span><span class="info-cell-value"><?php if (!empty($biz['website'])): ?><a href="<?php echo htmlspecialchars($biz['website']); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(preg_replace('~^https?://(www\.)?~i', '', $biz['website'])); ?></a><?php else: ?><span style="color:var(--red-500);">Not connected</span><?php endif; ?></span></div>
                    <div class="info-cell" style="grid-column:span 2;"><span class="info-cell-label">Address</span><span class="info-cell-value"><?php echo htmlspecialchars($biz['address']); ?></span></div>
                    <div class="info-cell"><span class="info-cell-label">Photos Count</span><span class="info-cell-value"><?php echo isset($biz['photos_count']) ? $biz['photos_count'].' photo(s)' : '0 photos'; ?></span></div>
                    <div class="info-cell"><span class="info-cell-label">Logo Status</span><span class="info-cell-value"><span class="badge <?php echo !empty($biz['has_logo']) ? 'badge-green' : 'badge-amber'; ?>"><?php echo !empty($biz['has_logo']) ? 'Available' : 'Not Set'; ?></span></span></div>
                    <div class="info-cell"><span class="info-cell-label">Opening Hours</span><span class="info-cell-value"><span class="badge <?php echo !empty($biz['opening_hours']['periods']) ? 'badge-green' : 'badge-red'; ?>"><?php echo !empty($biz['opening_hours']['periods']) ? 'Configured' : 'Missing'; ?></span></span></div>
                    <div class="info-cell"><span class="info-cell-label">Website HTTP</span><span class="info-cell-value"><?php $http = $report['website_status']['http_status'] ?? 0; ?><span class="badge <?php echo $http === 200 ? 'badge-green' : ($http > 0 ? 'badge-amber' : 'badge-red'); ?>">HTTP <?php echo $http ?: 'N/A'; ?></span></span></div>
                    <div class="info-cell" style="grid-column:span 3;"><span class="info-cell-label">Profile Description</span><span class="info-cell-value" style="font-size:0.78rem;font-weight:500;color:var(--gray-600);line-height:1.5;"><?php echo !empty($biz['editorial_summary']) ? htmlspecialchars($biz['editorial_summary']) : (!empty($biz['description']) ? htmlspecialchars($biz['description']) : '<span style="color:var(--gray-400);font-style:italic;">No description available on profile</span>'); ?></span></div>
                </div>
            </div>

            <!-- What Our AI Wants To Tell You -->
            <div class="audit-section ai-section-card">
                <div class="ai-title-wrap">
                    <span style="font-size:1.3rem; display:inline-block; animation: floatIcon 2.5s ease-in-out infinite;">🤖</span>
                    <h3>What Our AI Wants To Tell You</h3>
                    <span class="ai-sparkle-badge">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        AI Executive Summary
                    </span>
                </div>

                <?php if (!empty($aiSum) && is_array($aiSum)): ?>
                    <div class="ai-short-overview">
                        <strong style="color:var(--gray-900); font-weight:800; display:block; margin-bottom:0.2rem;">Quick Business Diagnosis:</strong>
                        <?php echo htmlspecialchars($aiSum['overview'] ?? ''); ?>
                    </div>

                    <div class="ai-toggles-grid">
                        <details class="ai-toggle-card">
                            <summary class="ai-toggle-summary">
                                <span style="display:flex; align-items:center; gap:0.4rem; color:var(--green-700);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                    Biggest Strengths (<?php echo count($aiSum['strengths'] ?? []); ?>)
                                </span>
                                <span class="accordion-arrow">▼</span>
                            </summary>
                            <div class="ai-toggle-content">
                                <ul><?php foreach (($aiSum['strengths'] ?? []) as $str): ?><li><?php echo htmlspecialchars($str); ?></li><?php endforeach; ?></ul>
                            </div>
                        </details>

                        <details class="ai-toggle-card">
                            <summary class="ai-toggle-summary">
                                <span style="display:flex; align-items:center; gap:0.4rem; color:var(--red-700);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                    Biggest Weaknesses & Risk Points (<?php echo count($aiSum['weaknesses'] ?? []); ?>)
                                </span>
                                <span class="accordion-arrow">▼</span>
                            </summary>
                            <div class="ai-toggle-content">
                                <ul><?php foreach (($aiSum['weaknesses'] ?? []) as $wk): ?><li><?php echo htmlspecialchars($wk); ?></li><?php endforeach; ?></ul>
                            </div>
                        </details>

                        <details class="ai-toggle-card">
                            <summary class="ai-toggle-summary">
                                <span style="display:flex; align-items:center; gap:0.4rem; color:var(--blue-700);">
                                    ⚡ Top Improvement Opportunities (<?php echo count($aiSum['opportunities'] ?? []); ?>)
                                </span>
                                <span class="accordion-arrow">▼</span>
                            </summary>
                            <div class="ai-toggle-content">
                                <ul><?php foreach (($aiSum['opportunities'] ?? []) as $opp): ?><li><?php echo htmlspecialchars($opp); ?></li><?php endforeach; ?></ul>
                            </div>
                        </details>

                        <details class="ai-toggle-card">
                            <summary class="ai-toggle-summary">
                                <span style="display:flex; align-items:center; gap:0.4rem; color:var(--amber-700);">
                                    🎯 Priority Action Plan (<?php echo count($aiSum['priority_actions'] ?? []); ?>)
                                </span>
                                <span class="accordion-arrow">▼</span>
                            </summary>
                            <div class="ai-toggle-content">
                                <ul><?php foreach (($aiSum['priority_actions'] ?? []) as $act): ?><li><?php echo htmlspecialchars($act); ?></li><?php endforeach; ?></ul>
                            </div>
                        </details>
                    </div>

                    <div class="ai-summary-bottom">
                        <div class="ai-summary-bottom-item"><span>SEO & Maps Visibility</span><p><?php echo htmlspecialchars($aiSum['seo_summary'] ?? 'N/A'); ?></p></div>
                        <div class="ai-summary-bottom-item"><span>Customer Trust Signals</span><p><?php echo htmlspecialchars($aiSum['trust_summary'] ?? 'N/A'); ?></p></div>
                        <div class="ai-summary-bottom-item"><span>Review Growth Strategy</span><p><?php echo htmlspecialchars($aiSum['review_recommendation'] ?? 'N/A'); ?></p></div>
                    </div>
                <?php else: ?>
                    <div style="background:var(--amber-50); border:1px solid var(--amber-200); border-radius:var(--radius-md); padding:0.85rem 1rem; color:var(--amber-700); font-size:0.82rem; font-weight:600;">
                        ℹ️ AI Business Summary is temporarily unavailable. Check back after re-auditing or verify your Gemini API settings in Admin.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Category Scores -->
            <div class="audit-section category-breakdown-section">
                <div class="category-breakdown-head">
                    <div>
                        <p class="audit-section-title">Category Scores Breakdown</p>
                        <h3>Local SEO Performance by Category</h3>
                        <p class="category-breakdown-sub">Six focused areas show how your local SEO is performing. Use these scores to identify strengths, weak spots, and the categories with the biggest opportunity to improve.</p>
                    </div>

                    <div class="category-overall-chip">
                        <span>Overall Health</span>
                        <strong><?php echo $scores['overall_health_score'] ?? 0; ?>%</strong>
                        <small>
                            <?php
                            $overallScore = (int)($scores['overall_health_score'] ?? 0);
                            echo $overallScore >= 80 ? 'Strong local SEO health' : ($overallScore >= 50 ? 'Improvement recommended' : 'Immediate attention recommended');
                            ?>
                        </small>
                    </div>
                </div>

                <div class="category-score-circles">
                    <?php foreach (($scores['categories'] ?? []) as $catScore):
                        $catPct = max(0, min(100, (int)($catScore['percentage'] ?? 0)));
                        $catTone = $catPct >= 80 ? 'good' : ($catPct >= 50 ? 'warning' : 'critical');
                        $catText = $catPct >= 80 ? 'Healthy' : ($catPct >= 50 ? 'Needs Improvement' : 'Needs Attention');
                        $earned = (int)($catScore['earned_points'] ?? 0);
                        $maxPts = (int)($catScore['max_points'] ?? 0);
                        $gapToMax = max(0, $maxPts - $earned);
                        $coverage = $maxPts > 0 ? round(($earned / $maxPts) * 100) : 0;
                    ?>
                        <div class="category-circle-item <?php echo $catTone; ?>">
                            <div class="category-circle-topline">
                                <span class="category-circle-state"><?php echo $catText; ?></span>
                                <span class="category-circle-points"><?php echo $earned; ?>/<?php echo $maxPts; ?> pts</span>
                            </div>

                            <div class="category-circle" style="--score:<?php echo $catPct; ?>;">
                                <div class="category-circle-inner">
                                    <strong><?php echo $catPct; ?>%</strong>
                                    <span>Score</span>
                                </div>
                            </div>

                            <div class="category-circle-copy">
                                <h4><?php echo htmlspecialchars($catScore['category']); ?></h4>
                                <p>
                                    <?php
                                    if ($catPct >= 80) {
                                        echo 'This area is performing well. Maintain the current setup and keep activity consistent.';
                                    } elseif ($catPct >= 50) {
                                        echo 'This area is usable but has clear opportunities to improve visibility and local relevance.';
                                    } else {
                                        echo 'This category is holding back your overall SEO health and should be prioritized.';
                                    }
                                    ?>
                                </p>
                            </div>

                            <div class="category-insights">
                                <div class="category-insight-item coverage">
                                    <span class="category-insight-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M4 19V9"/>
                                            <path d="M10 19V5"/>
                                            <path d="M16 19v-7"/>
                                            <path d="M22 19V3"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <span>Coverage</span>
                                        <strong><?php echo $coverage; ?>%</strong>
                                        <small>points earned</small>
                                    </div>
                                </div>

                                <div class="category-insight-item gap">
                                    <span class="category-insight-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="9"/>
                                            <path d="M12 8v4"/>
                                            <path d="M12 16h.01"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <span>Opportunity</span>
                                        <strong><?php echo $gapToMax; ?></strong>
                                        <small>points available</small>
                                    </div>
                                </div>
                            </div>

                            <div class="category-circle-footer">
                                <span>Priority</span>
                                <strong><?php echo $catPct >= 80 ? 'Maintain' : ($catPct >= 50 ? 'Improve' : 'High Priority'); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="metrics-grid-row">
                <div class="metric-card"><div class="metric-title">Overall Health</div><div class="metric-num text-orange"><?php echo $scores['overall_health_score'] ?? 0; ?>%</div><div class="metric-sub"><?php echo $scores['total_earned_points'] ?? 0; ?>/<?php echo $scores['total_max_points'] ?? 0; ?> pts</div></div>
                <div class="metric-card"><div class="metric-title">Passed</div><div class="metric-num text-green"><?php echo $passedCount; ?></div><div class="metric-sub">Verified checkpoints</div></div>
                <div class="metric-card"><div class="metric-title">Critical</div><div class="metric-num text-red"><?php echo $failCount; ?></div><div class="metric-sub">Needs immediate fix</div></div>
                <div class="metric-card"><div class="metric-title">Warnings</div><div class="metric-num text-orange"><?php echo $warnCount; ?></div><div class="metric-sub">Optimization points</div></div>
            </div>

            <!-- Automatic Checklist -->
            <div class="tabbed-audit-section checkpoint-section automatic-audit-section">
                <div class="checkpoint-section-head automatic-audit-head">
                    <div class="automatic-audit-title">
                        <span class="automatic-audit-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M4 7h16"/>
                                <path d="M4 12h16"/>
                                <path d="M4 17h16"/>
                                <circle cx="8" cy="7" r="2"/>
                                <circle cx="15" cy="12" r="2"/>
                                <circle cx="10" cy="17" r="2"/>
                            </svg>
                        </span>
                        <div>
                            <span class="checkpoint-section-kicker">Automatic Audit</span>
                            <h3>SEO Checkpoints</h3>
                            <p>Review the checks performed automatically on your business profile. Open a checkpoint to understand the result, why it matters, and the next action.</p>
                        </div>
                    </div>

                    <div class="automatic-audit-summary">
                        <div class="audit-summary-stat good">
                            <strong><?php echo $passedCount; ?></strong>
                            <span>Passed</span>
                        </div>
                        <div class="audit-summary-stat warning">
                            <strong><?php echo $warnCount; ?></strong>
                            <span>Warnings</span>
                        </div>
                        <div class="audit-summary-stat critical">
                            <strong><?php echo $failCount; ?></strong>
                            <span>Critical</span>
                        </div>
                    </div>
                </div>
                <?php
                $autoChecklistDisplay = $autoChecklist;
                uasort($autoChecklistDisplay, function ($a, $b) {
                    $order = [
                        'Passed'  => 1,
                        'Warning' => 2,
                        'Failed'  => 3,
                    ];
                    $aStatus = $a['status'] ?? 'Warning';
                    $bStatus = $b['status'] ?? 'Warning';
                    return ($order[$aStatus] ?? 2) <=> ($order[$bStatus] ?? 2);
                });
                ?>
                <?php foreach ($autoChecklistDisplay as $key => $item): $pri = chkPriority($item); $why = $checklistWhy[$key] ?? ''; ?>
                <details class="accordion-card checkpoint-card checkpoint-<?php echo strtolower(str_replace(' ', '-', $item['status'] ?? 'review')); ?>">
                    <summary class="accordion-header">
                        <div class="accordion-title-wrap">
                            <span class="accordion-title"><?php echo htmlspecialchars($item['label']); ?></span>
                            <?php if ($item['status'] === 'Failed'): ?><span class="badge-pages-red">Action Needed</span>
                            <?php elseif ($item['status'] === 'Warning'): ?><span class="badge-pages-warning">Warning</span>
                            <?php else: ?><span class="badge-pages-green">Passed</span><?php endif; ?>
                        </div>
                        <div style="display:flex;align-items:center;gap:0.75rem;"><span style="font-size:0.7rem;color:var(--gray-500);font-weight:700;"><?php echo $item['score']; ?>/<?php echo $item['max_points']; ?> pts</span><span class="accordion-arrow">▼</span></div>
                    </summary>
                    <div class="accordion-body-grid">
                        <div class="acc-col"><div class="acc-label">Current Status</div><div class="acc-val"><?php echo htmlspecialchars($item['result'] ?? ''); ?></div></div>
                        <div class="acc-col"><div class="acc-label">Why It Matters</div><div class="acc-val"><?php echo htmlspecialchars($why); ?></div></div>
                        <div class="acc-col"><div class="acc-label">Recommended Action</div><div class="acc-val"><?php echo htmlspecialchars($item['description'] ?? ''); ?></div></div>
                        <div class="acc-col"><div class="acc-label">Diagnostics</div><div class="acc-val-badges"><span class="<?php echo $pri === 'High' ? 'pill-severity-high' : 'pill-severity-medium'; ?>">Severity: <?php echo strtoupper($pri); ?></span><span class="pill-score">Score: <?php echo $item['score']; ?>/<?php echo $item['max_points']; ?> pts</span></div></div>
                    </div>
                </details>
                <?php endforeach; ?>
            </div>

            <!-- JSON Data (Collapsed) -->
            <div class="json-section json-section-hidden">
                <details class="accordion-card" style="margin:0;">
                    <summary class="accordion-header" style="padding:0.85rem 1rem;"><div class="accordion-title-wrap"><span class="accordion-title" style="font-size:0.88rem;font-weight:800;">📋 Business Information JSON</span></div><span class="accordion-arrow">▼</span></summary>
                    <div style="padding:1rem;background:var(--gray-900);border-radius:0 0 var(--radius-md) var(--radius-md);"><pre style="color:var(--rx-soft-blue);"><?php echo htmlspecialchars(json_encode($biz, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?></pre></div>
                </details>
            </div>
            <div class="json-section json-section-hidden">
                <details class="accordion-card" style="margin:0;">
                    <summary class="accordion-header" style="padding:0.85rem 1rem;"><div class="accordion-title-wrap"><span class="accordion-title" style="font-size:0.88rem;font-weight:800;">🔧 Developer JSON (Full Audit)</span></div><span class="accordion-arrow">▼</span></summary>
                    <div style="padding:1rem;background:var(--gray-900);border-radius:0 0 var(--radius-md) var(--radius-md);"><pre style="color:var(--rx-soft-blue);"><?php echo htmlspecialchars(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?></pre></div>
                </details>
            </div>

            <!-- Report Actions -->
            <div class="report-actions">
                <div class="report-actions-left">
                    <a href="index.php?route=business/seo-analytics&edit=1" class="btn btn-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                        Re-run Diagnosis
                    </a>
                    <button type="button" class="btn btn-outline" onclick="printSeoReport()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 12H4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Print Report
                    </button>
                </div>
                <a href="index.php?route=business/dashboard" class="btn btn-outline">Back to Dashboard</a>
            </div>

            <!-- Premium CTA -->
            <div class="premium-cta">
                <div class="premium-cta-icon">🚀</div>
                <h3>Want to Rank Higher on Google Maps & Search?</h3>
                <p>Use our premium services to boost your business SEO and climb above your competitors. Get advanced optimization tools, competitor analysis, and dedicated SEO support.</p>
                <div class="cta-actions">
                    <a href="index.php?route=business/services" class="btn-premium btn-premium-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        Explore Premium Services
                    </a>
                    <?php $waSeoNum = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : '')); ?>
                    <?php if (!empty($waSeoNum)): ?>
                    <a href="https://wa.me/<?php echo htmlspecialchars($waSeoNum); ?>?text=Hi!%20I'd%20like%20to%20know%20more%20about%20premium%20SEO%20services." target="_blank" class="btn-premium btn-premium-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 2c-5.514 0-9.969 4.456-9.969 9.971 0 1.761.462 3.414 1.267 4.86L2 22l5.314-1.24c1.382.753 2.95 1.184 4.717 1.184 5.515 0 9.969-4.455 9.969-9.971 0-5.515-4.454-9.973-9.969-9.973z"/></svg>
                        Chat on WhatsApp
                    </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php endif; ?>

    </main>
</div>

<div id="analyzing-overlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(255,255,255,0.96);display:none;align-items:center;justify-content:center;z-index:9999;backdrop-filter:blur(6px);">
    <div class="analyzing-card">
        <div class="analyzing-spinner"></div>
        <div class="analyzing-title">Analyzing Business Profile</div>
        <div class="analyzing-status" id="analyzing-status-text">Initializing…</div>
        <div class="progress-bar-container"><div class="progress-bar-fill" id="progress-bar-fill"></div></div>
        <div class="stage-list" id="stage-list">
            <div class="stage-item" id="stage-1">Connecting to Google Places APIs</div>
            <div class="stage-item" id="stage-2">Normalizing business data</div>
            <div class="stage-item" id="stage-3">Fetching & parsing website HTML</div>
            <div class="stage-item" id="stage-4">Checking NAP consistency</div>
            <div class="stage-item" id="stage-5">Scanning for duplicate listings</div>
            <div class="stage-item" id="stage-6">Compiling audit checklist report</div>
        </div>
    </div>
</div>

<script>
(function(){
    const form = document.getElementById('analyzer-intake-form');
    if (!form) return;
    const stages = [
        { id:'stage-1', pct:15, msg:'Connecting to Google Places APIs…' },
        { id:'stage-2', pct:35, msg:'Normalizing business data…' },
        { id:'stage-3', pct:55, msg:'Fetching & parsing website HTML…' },
        { id:'stage-4', pct:72, msg:'Checking NAP consistency…' },
        { id:'stage-5', pct:88, msg:'Scanning for duplicate listings…' },
        { id:'stage-6', pct:97, msg:'Compiling audit checklist report…' }
    ];
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const overlay = document.getElementById('analyzing-overlay');
        const progress = document.getElementById('progress-bar-fill');
        const statusTxt = document.getElementById('analyzing-status-text');
        overlay.style.display = 'flex';
        document.querySelectorAll('#stage-list .stage-item').forEach(el => el.classList.remove('active','completed'));
        let idx = 0;
        const timer = setInterval(function(){
            if (idx < stages.length) {
                const s = stages[idx];
                progress.style.width = s.pct + '%';
                statusTxt.textContent = s.msg;
                stages.forEach((st, i) => {
                    const el = document.getElementById(st.id);
                    if (!el) return;
                    el.classList.remove('active','completed');
                    if (i < idx) el.classList.add('completed');
                    if (i === idx) el.classList.add('active');
                });
                idx++;
            } else { clearInterval(timer); }
        }, 600);
        const fd = new FormData(form);
        fd.append('action', 'run_analysis');
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'index.php?route=business/seo-analytics', true);
        xhr.onload = function() {
            clearInterval(timer);
            if (xhr.status === 200) {
                progress.style.width = '100%';
                statusTxt.textContent = 'Audit complete! Loading report…';
                document.querySelectorAll('#stage-list .stage-item').forEach(el => el.classList.add('completed'));
                setTimeout(() => { window.location.href = 'index.php?route=business/seo-analytics'; }, 600);
            } else {
                overlay.style.display = 'none';
                try { alert('Analysis failed: ' + (JSON.parse(xhr.responseText).error || 'Server error.')); }
                catch(ex) { alert('Analysis failed. Check your Google API Key in Admin settings.'); }
            }
        };
        xhr.onerror = function() { clearInterval(timer); overlay.style.display = 'none'; alert('Connection error.'); };
        xhr.send(fd);
    });
})();
</script>




<script>
function printSeoReport() {
    try {
        document.body.classList.add('seo-print-mode');

        document.querySelectorAll('details').forEach(function(detail) {
            detail.dataset.wasOpen = detail.open ? '1' : '0';
            detail.open = true;
        });

        const cleanupSeoPrint = function() {
            document.body.classList.remove('seo-print-mode');
            document.querySelectorAll('details').forEach(function(detail) {
                if (detail.dataset.wasOpen === '0') detail.open = false;
                delete detail.dataset.wasOpen;
            });
            window.removeEventListener('afterprint', cleanupSeoPrint);
        };

        window.addEventListener('afterprint', cleanupSeoPrint);

        setTimeout(function() {
            window.print();
            setTimeout(function() {
                if (document.body.classList.contains('seo-print-mode')) cleanupSeoPrint();
            }, 1500);
        }, 120);
    } catch (e) {
        console.error('Print report error:', e);
        document.body.classList.remove('seo-print-mode');
        window.print();
    }
}
</script>

</body>
</html>