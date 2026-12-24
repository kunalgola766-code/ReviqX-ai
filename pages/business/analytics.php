<?php
/**
 * analytics.php
 * Business Analytics & Trends Dashboard.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$placeId = $business['place_id'];
$currentUser = $db->getUserById($ownerId);
$userPlan = $currentUser['payment_plan'] ?? 'Free Trial';
$isFreeTrial = in_array($userPlan, ['Free Trial', 'Free Plan', '']);
$planExpiresAt = $currentUser['plan_expires_at'] ?? null;
$daysLeft = null;

if (!empty($planExpiresAt)) {
    $secs = strtotime($planExpiresAt) - time();
    $daysLeft = max(0, (int)ceil($secs / 86400));
}

$period = isset($_GET['period']) ? $_GET['period'] : '7';
if (!in_array($period, ['7', '30', '90', 'all'])) {
    $period = '7';
}

$pdo = $db->getPdo();
$metrics = [
    'sessions' => 0,
    'clicks' => 0,
    'redirects' => 0,
    'generations' => 0,
    'selections' => 0,
    'copies' => 0,
    'feedbacks' => 0,
    'qr_scans' => 0,
    'conversion_rate' => 0.0
];

$dateCondition = '';
$daysFilterValue = 7;

if ($period === '30') $daysFilterValue = 30;
if ($period === '90') $daysFilterValue = 90;
if ($period === 'all') $daysFilterValue = 365;

if ($period !== 'all') {
    $dateCondition = " AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
}

if ($pdo) {
    $sql = "SELECT event_type, COUNT(*) as count
            FROM analytics_events
            WHERE place_id = :place_id {$dateCondition}
            GROUP BY event_type";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':place_id', $placeId);

    if ($period !== 'all') {
        $stmt->bindValue(':days', $daysFilterValue - 1, PDO::PARAM_INT);
    }

    $stmt->execute();

    foreach ($stmt->fetchAll() as $row) {
        switch ($row['event_type']) {
            case 'visit_session':
                $metrics['sessions'] = (int)$row['count'];
                break;
            case 'click':
                $metrics['clicks'] = (int)$row['count'];
                break;
            case 'redirect':
            case 'redirect_google':
                $metrics['redirects'] += (int)$row['count'];
                break;
            case 'generate_review':
                $metrics['generations'] += (int)$row['count'];
                break;
            case 'select_review':
                $metrics['selections'] += (int)$row['count'];
                break;
            case 'copy_review':
                $metrics['copies'] += (int)$row['count'];
                break;
            case 'submit_feedback':
                $metrics['feedbacks'] += (int)$row['count'];
                break;
            case 'qr_scan':
            case 'qr_click':
                $metrics['qr_scans'] += (int)$row['count'];
                break;
        }
    }

    $trafficDenominator = $metrics['clicks'];
    if ($trafficDenominator > 0) {
        $metrics['conversion_rate'] = min(100, round(($metrics['redirects'] / $trafficDenominator) * 100, 1));
    }

    $selectedReviewsSql = "SELECT * FROM selected_reviews WHERE place_id = :place_id";
    if ($period !== 'all') {
        $selectedReviewsSql .= " AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
    }
    $selectedReviewsSql .= " ORDER BY created_at DESC LIMIT 100";
    $selStmt = $pdo->prepare($selectedReviewsSql);
    $selStmt->bindValue(':place_id', $placeId);
    if ($period !== 'all') {
        $selStmt->bindValue(':days', $daysFilterValue - 1, PDO::PARAM_INT);
    }
    $selStmt->execute();
    $selectedReviews = $selStmt->fetchAll();

    $reviewsSql = "SELECT * FROM reviews WHERE place_id = :place_id";
    if ($period !== 'all') {
        $reviewsSql .= " AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
    }
    $reviewsSql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($reviewsSql);
    $stmt->bindValue(':place_id', $placeId);
    if ($period !== 'all') {
        $stmt->bindValue(':days', $daysFilterValue - 1, PDO::PARAM_INT);
    }
    $stmt->execute();
    $reviews = $stmt->fetchAll();
} else {
    $metrics = $db->getMetricsByPlaceId($placeId);
    $reviews = $db->getReviewsByPlaceId($placeId);
    $selectedReviews = $db->getSelectedReviewsByPlaceId($placeId);
}

$feedbacks = $db->getFeedbackByPlaceId($placeId);
$dailyAnalytics = $db->getDailyFunnelAnalytics($placeId, $daysFilterValue);

$monthlyReviews = 0;
$selectionSessions = null;
if ($pdo) {
    $monthly = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE place_id = ? AND created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')");
    $monthly->execute([$placeId]);
    $monthlyReviews = (int)$monthly->fetchColumn();
    $sessions = $pdo->prepare("SELECT COUNT(DISTINCT NULLIF(session_token, '')) FROM selected_reviews WHERE place_id = :place_id {$dateCondition}");
    $sessions->bindValue(':place_id', $placeId);
    if ($period !== 'all') $sessions->bindValue(':days', $daysFilterValue - 1, PDO::PARAM_INT);
    $sessions->execute();
    $selectionSessions = (int)$sessions->fetchColumn();
} else {
    foreach ($reviews as $review) {
        if (substr($review['created_at'] ?? '', 0, 7) === date('Y-m')) $monthlyReviews++;
    }
}

$totalTraffic = $metrics['clicks'];
$totalClicks = $metrics['clicks'];
$totalGenerations = $metrics['generations'];
$totalClickedReviews = $metrics['selections'];
$totalCopiedReviews = $metrics['copies'];
$totalSubmissionAttempts = $metrics['redirects'];

$funnelStep1 = max(0, (int)$totalTraffic);
$funnelStep2 = max(0, (int)$metrics['generations']);
$funnelStep3 = max(0, (int)$totalCopiedReviews);
$funnelStep4 = max(0, (int)$metrics['redirects']);

$genRate = $funnelStep1 > 0 ? min(100, round(($funnelStep2 / $funnelStep1) * 100, 1)) : 0;
$selectionRate = $funnelStep2 > 0 ? min(100, round(($funnelStep3 / $funnelStep2) * 100, 1)) : 0;
$redirectRate = $funnelStep3 > 0 ? min(100, round(($funnelStep4 / $funnelStep3) * 100, 1)) : 0;

$periodLabel = $period === 'all' ? 'All Time' : "Last {$period} Days";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Analytics | Reviqx AI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    <style>
        :root{
            --green-50:var(--rx-cloud-white);
            --green-100:var(--rx-ice-blue);
            --green-200:var(--rx-ice-blue);
            --green-300:var(--rx-soft-blue);
            --green-500:var(--rx-deep-blue);
            --green-600:var(--rx-deep-blue);
            --green-700:var(--rx-deep-blue);
            --green-800:var(--rx-deep-blue);
            --green-gradient:linear-gradient(135deg,var(--rx-deep-blue) 0%,var(--rx-deep-blue) 100%);

            --blue-50:var(--rx-cloud-white);
            --blue-100:var(--rx-ice-blue);
            --blue-500:var(--rx-steel-blue);
            --blue-600:var(--rx-steel-blue);

            --purple-50:var(--rx-cloud-white);
            --purple-100:var(--rx-cloud-white);
            --purple-500:var(--rx-steel-blue);
            --purple-600:var(--rx-steel-blue);

            --teal-50:var(--rx-cloud-white);
            --teal-100:var(--rx-ice-blue);
            --teal-500:var(--rx-deep-blue);
            --teal-600:var(--rx-deep-blue);

            --amber-50:#FFFBEB;
            --amber-100:#FEF3C7;
            --amber-200:#FDE68A;
            --amber-500:#F59E0B;
            --amber-700:#B45309;

            --red-50:#FEF2F2;
            --red-200:#FECACA;
            --red-500:#DC2626;

            --gray-50:var(--rx-cloud-white);
            --gray-100:var(--rx-cloud-white);
            --gray-200:var(--rx-ice-blue);
            --gray-300:var(--rx-ice-blue);
            --gray-400:var(--rx-steel-blue);
            --gray-500:var(--rx-text-secondary);
            --gray-600:var(--rx-deep-blue);
            --gray-700:var(--rx-deep-blue);
            --gray-800:var(--rx-navy);
            --gray-900:var(--rx-navy);
            --white:var(--rx-white);

            --shadow-sm:0 5px 18px rgba(15,23,42,.045);
            --shadow-md:0 12px 34px rgba(15,23,42,.08);
            --shadow-lg:0 24px 60px rgba(15,23,42,.12);

            --radius-sm:10px;
            --radius-md:14px;
            --radius-lg:18px;
            --radius-xl:22px;
            --radius-full:999px;
        }

        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }

        body{
            font-family:var(--rx-font-body);
            background:
                radial-gradient(circle at 96% 2%,rgba(52,168,83,.08),transparent 22rem),
                radial-gradient(circle at 10% 35%,rgba(59,130,246,.04),transparent 24rem),
                linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%);
            color:var(--gray-900);
            font-size:14px;
            line-height:1.6;
            -webkit-font-smoothing:antialiased;
        }

        .layout-container{
            display:flex;
            min-height:100vh;
        }

        .main-content{
            position:relative;
            flex:1;
            width:100%;
            min-width:0;
            max-width:1540px;
            margin:0 auto;
            padding:1.5rem 1.8rem 2.5rem;
            overflow-x:hidden;
        }

        .main-content::before{
            content:"";
            position:absolute;
            inset:0;
            z-index:-1;
            pointer-events:none;
            background-image:radial-gradient(rgba(15,23,42,.035) 1px,transparent 1px);
            background-size:24px 24px;
            -webkit-mask-image:linear-gradient(to bottom,rgba(0,0,0,.4),transparent 46%);
            mask-image:linear-gradient(to bottom,rgba(0,0,0,.4),transparent 46%);
        }

        /* HEADER */
        .analytics-hero{
            position:relative;
            overflow:hidden;
            display:grid;
            grid-template-columns:minmax(0,1fr) auto;
            align-items:center;
            gap:1.25rem;
            margin-bottom:1rem;
            padding:1.35rem 1.45rem;
            border:1px solid var(--rx-ice-blue);
            border-radius:20px;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.10),transparent 32%),
                linear-gradient(135deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%);
            box-shadow:0 12px 32px rgba(18,38,25,.06);
        }

        .analytics-hero::before{
            content:"";
            position:absolute;
            left:0;
            top:0;
            bottom:0;
            width:4px;
            background:var(--green-gradient);
        }

        .analytics-hero-left{
            display:flex;
            align-items:center;
            gap:.9rem;
            min-width:0;
        }

        .analytics-hero-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:50px;
            height:50px;
            flex:0 0 50px;
            border-radius:15px;
            background:var(--green-gradient);
            color:var(--rx-white);
            box-shadow:0 8px 20px rgba(52,168,83,.22);
        }

        .analytics-hero-icon svg{
            width:21px;
            height:21px;
        }

        .analytics-eyebrow{
            display:flex;
            align-items:center;
            gap:.35rem;
            margin-bottom:.2rem;
            color:var(--green-700);
            font-size:.58rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:.07em;
        }

        .analytics-eyebrow::before{
            content:"";
            width:6px;
            height:6px;
            border-radius:50%;
            background:var(--green-500);
        }

        .analytics-hero h1{
            margin:0;
            color:var(--rx-navy);
            font-size:1.3rem;
            line-height:1.2;
            letter-spacing:-.03em;
        }

        .analytics-hero p{
            margin-top:.2rem;
            color:var(--rx-text-secondary);
            font-size:.7rem;
        }

        .analytics-hero-right{
            display:flex;
            align-items:center;
            gap:.6rem;
        }

        .live-data{
            display:flex;
            align-items:center;
            gap:.45rem;
            padding:.47rem .68rem;
            border:1px solid var(--rx-ice-blue);
            border-radius:10px;
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            font-size:.63rem;
            font-weight:800;
        }

        .live-data-dot{
            width:7px;
            height:7px;
            border-radius:50%;
            background:var(--green-500);
            box-shadow:0 0 0 4px rgba(52,168,83,.08);
        }

        .period-chip{
            padding:.47rem .65rem;
            border:1px solid var(--gray-200);
            border-radius:10px;
            background:var(--rx-white);
            color:var(--gray-600);
            font-size:.61rem;
            font-weight:700;
            box-shadow:var(--shadow-sm);
        }

        /* TRIAL */
        .trial-banner{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            flex-wrap:wrap;
            margin-bottom:1rem;
            padding:.82rem 1rem;
            border:1px solid var(--amber-200);
            border-radius:13px;
            background:linear-gradient(135deg,#FFFBEB,#FFF8E7);
            box-shadow:0 5px 16px rgba(245,158,11,.05);
        }

        .trial-left{
            display:flex;
            align-items:center;
            gap:.65rem;
        }

        .trial-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:32px;
            height:32px;
            flex:0 0 32px;
            border-radius:9px;
            background:#FEF3C7;
            color:#D97706;
            border:1px solid #FDE68A;
        }

        .trial-text h4{
            color:#92400E;
            font-size:.76rem;
            font-weight:800;
        }

        .trial-text p{
            margin-top:.05rem;
            color:#B45309;
            font-size:.64rem;
        }

        .btn-upgrade{
            display:inline-flex;
            align-items:center;
            gap:.35rem;
            padding:.5rem .8rem;
            border-radius:9px;
            background:var(--rx-deep-blue);
            color:var(--rx-white);
            text-decoration:none;
            font-size:.66rem;
            font-weight:800;
            box-shadow:0 6px 14px rgba(37,211,102,.18);
        }

        /* FILTER */
        .analytics-toolbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            margin-bottom:1rem;
            padding:.7rem .75rem;
            border:1px solid var(--gray-200);
            border-radius:14px;
            background:rgba(255,255,255,.92);
            box-shadow:var(--shadow-sm);
        }

        .filter-tabs{
            display:flex;
            gap:.2rem;
            padding:.2rem;
            border-radius:10px;
            background:var(--rx-cloud-white);
        }

        .filter-tab{
            padding:.43rem .72rem;
            border-radius:8px;
            color:var(--rx-text-secondary);
            text-decoration:none;
            font-size:.65rem;
            font-weight:700;
            transition:.18s ease;
        }

        .filter-tab:hover{
            color:var(--rx-deep-blue);
            background:rgba(255,255,255,.65);
        }

        .filter-tab.active{
            background:var(--rx-white);
            color:var(--green-700);
            box-shadow:0 3px 10px rgba(15,23,42,.07);
        }

        .toolbar-summary{
            display:flex;
            align-items:center;
            gap:.45rem;
            color:var(--rx-text-secondary);
            font-size:.61rem;
            font-weight:600;
        }

        .toolbar-summary strong{
            padding:.28rem .5rem;
            border-radius:7px;
            background:var(--green-50);
            color:var(--green-700);
            font-size:.6rem;
        }

        /* KPI */
        .analytics-kpis{
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:.85rem;
            margin-bottom:1rem;
        }

        .analytics-kpi{
            position:relative;
            overflow:hidden;
            min-height:138px;
            padding:1rem;
            border:1px solid var(--gray-200);
            border-radius:17px;
            background:var(--rx-white);
            box-shadow:var(--shadow-sm);
            transition:.2s ease;
        }

        .analytics-kpi:hover{
            transform:translateY(-4px);
            border-color:var(--rx-ice-blue);
            box-shadow:var(--shadow-md);
        }

        .analytics-kpi::after{
            content:"";
            position:absolute;
            left:0;
            right:0;
            bottom:0;
            height:3px;
            background:var(--rx-border);
        }

        .analytics-kpi.blue::after{background:linear-gradient(90deg,var(--rx-steel-blue),var(--rx-steel-blue))}
        .analytics-kpi.green::after{background:linear-gradient(90deg,var(--rx-deep-blue),var(--rx-steel-blue))}
        .analytics-kpi.teal::after{background:linear-gradient(90deg,var(--rx-deep-blue),var(--rx-deep-blue))}

        .analytics-kpi.featured{
            border-color:transparent;
            background:
                radial-gradient(circle at 100% 0%,rgba(255,255,255,.15),transparent 38%),
                var(--green-gradient);
            box-shadow:0 12px 28px rgba(52,168,83,.18);
        }

        .analytics-kpi.featured::after{
            background:rgba(255,255,255,.4);
        }

        .kpi-top{
            display:flex;
            align-items:center;
            gap:.55rem;
            margin-bottom:.75rem;
        }

        .kpi-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:34px;
            height:34px;
            flex:0 0 34px;
            border-radius:10px;
            background:var(--rx-cloud-white);
            color:var(--rx-text-secondary);
            border:1px solid var(--rx-border);
        }

        .blue .kpi-icon{background:var(--blue-50);color:var(--blue-500);border-color:var(--blue-100)}
        .green .kpi-icon{background:var(--green-50);color:var(--green-500);border-color:var(--green-100)}
        .teal .kpi-icon{background:var(--teal-50);color:var(--teal-600);border-color:var(--teal-100)}
        .featured .kpi-icon{background:rgba(255,255,255,.14);color:var(--rx-white);border-color:rgba(255,255,255,.15)}

        .kpi-icon svg{
            width:17px;
            height:17px;
        }

        .kpi-label{
            color:var(--rx-text-secondary);
            font-size:.61rem;
            font-weight:800;
            letter-spacing:.04em;
            text-transform:uppercase;
        }

        .featured .kpi-label{
            color:rgba(255,255,255,.78);
        }

        .kpi-value{
            margin-bottom:.4rem;
            color:var(--rx-navy);
            font-size:1.78rem;
            line-height:1;
            font-weight:800;
            letter-spacing:-.045em;
        }

        .featured .kpi-value{
            color:var(--rx-white);
        }

        .kpi-sub{
            color:var(--rx-text-secondary);
            font-size:.61rem;
        }

        .featured .kpi-sub{
            color:rgba(255,255,255,.68);
        }

        /* FUNNEL */
        .analytics-panel{
            margin-bottom:1rem;
            padding:1.15rem;
            border:1px solid var(--gray-200);
            border-radius:18px;
            background:var(--rx-white);
            box-shadow:var(--shadow-sm);
        }

        .panel-head{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:1rem;
            margin-bottom:.9rem;
        }

        .panel-kicker{
            margin-bottom:.2rem;
            color:var(--green-700);
            font-size:.57rem;
            font-weight:800;
            letter-spacing:.07em;
            text-transform:uppercase;
        }

        .panel-head h2,
        .panel-head h3{
            color:var(--rx-navy);
            font-size:.9rem;
            font-weight:800;
            letter-spacing:-.02em;
        }

        .panel-head p{
            margin-top:.18rem;
            color:var(--rx-text-secondary);
            font-size:.65rem;
            line-height:1.5;
        }

        .funnel-grid{
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:.7rem;
        }

        .funnel-stage{
            position:relative;
            overflow:hidden;
            min-height:145px;
            padding:.9rem;
            border:1px solid var(--gray-200);
            border-radius:14px;
            background:var(--rx-cloud-white);
        }

        .funnel-stage::after{
            content:"";
            position:absolute;
            right:-35px;
            bottom:-40px;
            width:95px;
            height:95px;
            border-radius:50%;
            background:var(--stage-soft);
            opacity:.8;
        }

        .stage-green{--stage:var(--rx-deep-blue);--stage-soft:var(--rx-cloud-white)}
        .stage-blue{--stage:var(--rx-steel-blue);--stage-soft:var(--rx-cloud-white)}
        .stage-emerald{--stage:var(--rx-deep-blue);--stage-soft:var(--rx-ice-blue)}
        .stage-teal{--stage:var(--rx-deep-blue);--stage-soft:var(--rx-cloud-white)}

        .stage-top{
            position:relative;
            z-index:1;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.5rem;
            margin-bottom:.8rem;
        }

        .stage-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:34px;
            height:34px;
            border-radius:10px;
            background:var(--rx-white);
            color:var(--stage);
            border:1px solid var(--gray-200);
            box-shadow:0 4px 12px rgba(15,23,42,.04);
        }

        .stage-icon svg{
            width:16px;
            height:16px;
        }

        .stage-step{
            color:var(--rx-soft-blue);
            font-size:.54rem;
            font-weight:800;
            letter-spacing:.05em;
        }

        .stage-title{
            position:relative;
            z-index:1;
            margin-bottom:.18rem;
            color:var(--rx-deep-blue);
            font-size:.64rem;
            font-weight:700;
        }

        .stage-value{
            position:relative;
            z-index:1;
            color:var(--stage);
            font-size:1.5rem;
            line-height:1;
            font-weight:800;
            letter-spacing:-.04em;
        }

        .stage-rate{
            position:relative;
            z-index:1;
            margin-top:.42rem;
            color:var(--rx-text-secondary);
            font-size:.57rem;
        }

        .stage-rate strong{
            color:var(--rx-deep-blue);
        }

        /* LOWER FULL WIDTH SECTIONS */
        .analytics-lower{
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            width: 100%;
        }

        .chart-card,
        .reviews-card{
            width: 100%;
            min-width: 0;
            padding: 1.35rem 1.45rem;
            border: 1px solid var(--gray-200);
            border-radius: 18px;
            background: var(--rx-white);
            box-shadow: var(--shadow-sm);
        }

        .chart-container{
            width: 100%;
            height: 340px;
            position: relative;
        }

        .reviews-card{
            display: flex;
            flex-direction: column;
        }

        .review-table-wrap{
            overflow: auto;
            max-height: 480px;
            border: 1px solid var(--gray-100);
            border-radius: 12px;
        }

        .review-table{
            width:100%;
            border-collapse:collapse;
            font-size:.7rem;
        }

        .review-table th{
            position:sticky;
            top:0;
            z-index:1;
            padding:.65rem .75rem;
            background:var(--rx-cloud-white);
            border-bottom:1px solid var(--gray-200);
            color:var(--rx-text-secondary);
            text-align:left;
            font-size:.58rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:.05em;
        }

        .review-table td{
            padding:.72rem .75rem;
            border-bottom:1px solid var(--gray-100);
            color:var(--rx-text-secondary);
            line-height:1.45;
        }

        .review-table tbody tr:last-child td{
            border-bottom:0;
        }

        .review-table tbody tr:hover td{
            background:var(--rx-cloud-white);
        }

        .review-date{
            white-space:nowrap;
            color:var(--rx-text-secondary) !important;
            font-size:.61rem;
        }

        .review-copy{
            color:var(--rx-deep-blue) !important;
            font-style:normal !important;
            line-height: 1.5;
        }

        /* ── DISCLAIMER / INFO NOTICE ── */
        .analytics-notice-box{
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            padding: 0.95rem 1.15rem;
            margin-bottom: 1.25rem;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-left: 4px solid var(--rx-deep-blue);
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(22,163,74,0.04);
        }
        .notice-icon{
            font-size: 1.2rem;
            line-height: 1;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .notice-content h4{
            margin: 0 0 0.2rem;
            color: var(--rx-deep-blue);
            font-size: 0.78rem;
            font-weight: 800;
        }
        .notice-content p{
            margin: 0;
            color: var(--rx-deep-blue);
            font-size: 0.71rem;
            line-height: 1.5;
        }

        /* ── BADGES ── */
        .badge-attempt{
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.55rem;
            border-radius: 6px;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
            font-size: 0.62rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-copied{
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.55rem;
            border-radius: 6px;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
            font-size: 0.62rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-lang{
            display: inline-flex;
            align-items: center;
            padding: 0.18rem 0.45rem;
            border-radius: 5px;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            font-size: 0.61rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .star-rating-pill{
            color: #EAB308;
            font-size: 0.72rem;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        .btn-view-text{
            background: none;
            border: none;
            color: var(--rx-deep-blue);
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: underline;
            padding: 0;
            margin-left: 0.35rem;
            display: inline-block;
        }
        .btn-view-text:hover{
            color: var(--rx-deep-blue);
        }

        /* ── MODAL STYLES ── */
        .custom-modal{
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-backdrop{
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
        }
        .modal-card{
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 540px;
            background: var(--rx-white);
            border-radius: 18px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.2);
            border: 1px solid var(--rx-ice-blue);
            overflow: hidden;
            animation: fadeUp 0.25s ease;
        }
        .modal-header{
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.15rem 1.35rem;
            background: var(--rx-cloud-white);
            border-bottom: 1px solid var(--rx-ice-blue);
        }
        .modal-title-area h3{
            margin: 0.25rem 0 0.15rem;
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--rx-navy);
        }
        .modal-close-btn{
            background: none;
            border: none;
            font-size: 1.4rem;
            line-height: 1;
            color: var(--rx-text-secondary);
            cursor: pointer;
            padding: 0.2rem;
            border-radius: 6px;
        }
        .modal-close-btn:hover{
            color: var(--rx-navy);
            background: var(--rx-ice-blue);
        }
        .modal-body{
            padding: 1.25rem 1.35rem;
        }
        .modal-text-box{
            padding: 1rem 1.15rem;
            background: var(--rx-cloud-white);
            border: 1.5px solid var(--rx-ice-blue);
            border-radius: 12px;
            font-size: 0.84rem;
            line-height: 1.6;
            color: var(--rx-navy);
            max-height: 240px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .modal-footer{
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            padding: 0.95rem 1.35rem;
            background: var(--rx-cloud-white);
            border-top: 1px solid var(--rx-ice-blue);
        }
        .btn-copy-modal{
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.52rem 1.1rem;
            border-radius: 8px;
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            border: none;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.22);
            transition: all 0.18s ease;
        }
        .btn-copy-modal:hover{
            background: var(--rx-deep-blue);
            transform: translateY(-1px);
        }
        .btn-close-modal{
            padding: 0.52rem 1rem;
            border-radius: 8px;
            background: var(--rx-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-close-modal:hover{
            background: var(--rx-cloud-white);
        }

        .empty-review{
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            min-height:260px;
            padding:2rem;
            border:1px dashed var(--gray-200);
            border-radius:12px;
            background:var(--rx-cloud-white);
            color:var(--rx-text-secondary);
            text-align:center;
            font-size:.68rem;
        }

        .empty-review-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:42px;
            height:42px;
            margin-bottom:.65rem;
            border-radius:12px;
            background:var(--green-50);
            color:var(--green-500);
        }

        .empty-review-icon svg{
            width:19px;
            height:19px;
        }

        @keyframes fadeUp{
            from{opacity:0;transform:translateY(8px)}
            to{opacity:1;transform:translateY(0)}
        }

        .animate-in{
            animation:fadeUp .35s ease both;
        }

        .d1{animation-delay:.04s}
        .d2{animation-delay:.08s}
        .d3{animation-delay:.12s}

        @media(max-width:1180px){
            .analytics-kpis{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }

            .analytics-lower{
                grid-template-columns:1fr;
            }
        }

        @media(max-width:950px){
            .funnel-grid{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:800px){
            .main-content{
                padding:1.1rem;
            }

            .analytics-hero{
                grid-template-columns:1fr;
            }

            .analytics-hero-right{
                justify-content:flex-start;
            }

            .analytics-toolbar{
                align-items:flex-start;
                flex-direction:column;
            }

            .filter-tabs{
                width:100%;
                overflow-x:auto;
            }
        }

        @media(max-width:768px){
            .analytics-hero-right{
                display:none !important;
            }
        }

        @media(max-width:600px){
            .main-content{
                padding:.8rem .7rem 1.6rem;
            }

            .analytics-hero{
                padding:1rem;
                border-radius:16px;
            }

            .analytics-hero-left{
                align-items:flex-start;
            }

            .analytics-hero-icon{
                width:42px;
                height:42px;
                flex-basis:42px;
                border-radius:12px;
            }

            .analytics-hero h1{
                font-size:1.05rem;
            }

            .analytics-hero p{
                font-size:.64rem;
            }

            .analytics-hero-right{
                display:none !important;
            }

            .live-data,
            .period-chip{
                justify-content:center;
            }

            .analytics-kpis{
                grid-template-columns:1fr 1fr;
                gap:.65rem;
            }

            .analytics-kpi{
                min-height:125px;
                padding:.85rem;
            }

            .kpi-value{
                font-size:1.45rem;
            }

            .funnel-grid{
                grid-template-columns:1fr;
            }

            .chart-card,
            .reviews-card,
            .analytics-panel{
                padding:1rem;
                border-radius:15px;
            }

            .chart-container{
                height:240px;
            }

            .trial-banner{
                align-items:flex-start;
                flex-direction:column;
            }
        }

        @media(max-width:420px){
            .analytics-hero-right{
                grid-template-columns:1fr;
            }

            .analytics-kpis{
                grid-template-columns:1fr;
            }

            .analytics-kpi{
                min-height:auto;
            }

            .filter-tabs{
                display:grid;
                grid-template-columns:repeat(2,1fr);
                overflow:visible;
            }

            .filter-tab{
                text-align:center;
            }
        }

        @media(prefers-reduced-motion:reduce){
            *{
                animation:none !important;
                transition:none !important;
            }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>

<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- HEADER -->
        <section class="analytics-hero animate-in">
            <div class="analytics-hero-left">
                <div class="analytics-hero-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19V9"/>
                        <path d="M10 19V5"/>
                        <path d="M16 19v-7"/>
                        <path d="M22 19V3"/>
                    </svg>
                </div>

                <div>
                    <h1>Business Analytics</h1>
                    <p>Track customer activity, review funnel performance and conversion trends.</p>
                </div>
            </div>

            <div class="analytics-hero-right">
                <div class="live-data">
                    <span class="live-data-dot"></span>
                    Live Data
                </div>
                <div class="period-chip"><?php echo htmlspecialchars($periodLabel); ?></div>
            </div>
        </section>

        <!-- TRIAL -->
        <?php if ($isFreeTrial): ?>
            <div class="trial-banner animate-in d1">
                <div class="trial-left">
                    <div class="trial-icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>

                    <div class="trial-text">
                        <h4>
                            Complimentary access
                            <?php
                            echo $daysLeft !== null
                                ? " — <span style='color:" . ($daysLeft <= 5 ? '#DC2626' : '#B45309') . ";'>{$daysLeft} day" . ($daysLeft !== 1 ? 's' : '') . " remaining</span>"
                                : '';
                            ?>
                        </h4>
                        <p>Upgrade to unlock advanced analytics and reports.</p>
                    </div>
                </div>

                <?php $waUpgradeNum = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : '')); ?>
                <a href="<?php echo !empty($waUpgradeNum) ? 'https://wa.me/' . htmlspecialchars($waUpgradeNum) . '?text=Hi!%20I\'d%20like%20to%20upgrade%20my%20Reviqx%20AI%20plan.' : 'index.php?route=business/billing'; ?>" <?php echo !empty($waUpgradeNum) ? 'target="_blank"' : ''; ?> class="btn-upgrade">
                    Upgrade Plan
                </a>
            </div>
        <?php endif; ?>

        <!-- PERIOD FILTER -->
        <div class="analytics-toolbar animate-in d1">
            <div class="filter-tabs">
                <a href="index.php?route=business/analytics&period=7" class="filter-tab <?php echo $period === '7' ? 'active' : ''; ?>">7 Days</a>
                <a href="index.php?route=business/analytics&period=30" class="filter-tab <?php echo $period === '30' ? 'active' : ''; ?>">30 Days</a>
                <a href="index.php?route=business/analytics&period=90" class="filter-tab <?php echo $period === '90' ? 'active' : ''; ?>">90 Days</a>
                <a href="index.php?route=business/analytics&period=all" class="filter-tab <?php echo $period === 'all' ? 'active' : ''; ?>">All Time</a>
            </div>

            <div class="toolbar-summary">
                Showing data for
                <strong><?php echo htmlspecialchars($periodLabel); ?></strong>
            </div>
        </div>

        <!-- ═══════ KPI CARDS ═══════ -->
        <section class="analytics-kpis animate-in d2">
            <article class="analytics-kpi blue">
                <div class="kpi-top">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19V9M10 19V5M16 19v-7M22 19V3"/>
                        </svg>
                    </div>
                    <div class="kpi-label">Visitor sessions</div>
                </div>
                <div class="kpi-value"><?php echo number_format($metrics['sessions'] ?? 0); ?></div>
                <div class="kpi-sub"><?php echo number_format($totalClicks); ?> page clicks &middot; <?php echo number_format($metrics['qr_scans']); ?> QR scans</div>
            </article>

            <article class="analytics-kpi teal">
                <div class="kpi-top">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m12 3 1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                            <path d="M5 17h5M5 20h9"/>
                        </svg>
                    </div>
                    <div class="kpi-label">Review Generations</div>
                </div>
                <div class="kpi-value"><?php echo number_format($totalGenerations); ?></div>
                <div class="kpi-sub">Requests for AI review drafts</div>
            </article>

            <article class="analytics-kpi green">
                <div class="kpi-top">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="kpi-label">Reviews Copied</div>
                </div>
                <div class="kpi-value"><?php echo number_format($totalCopiedReviews); ?></div>
                <div class="kpi-sub"><?php echo number_format($totalClickedReviews); ?> clicked • <?php echo number_format($totalCopiedReviews); ?> copied</div>
            </article>

            <article class="analytics-kpi featured">
                <div class="kpi-top">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                    </div>
                    <div class="kpi-label">Submission Attempts</div>
                </div>
                <div class="kpi-value"><?php echo number_format($totalSubmissionAttempts); ?></div>
                <div class="kpi-sub"><?php echo $metrics['conversion_rate']; ?>% redirect rate to Google composer</div>
            </article>
        </section>

        <section class="owner-stats" aria-label="Review activity">
            <div class="owner-stat">Reviews recorded<strong><?= number_format(count($reviews)) ?></strong><small><?= htmlspecialchars($periodLabel) ?></small></div>
            <div class="owner-stat">Monthly reviews<strong><?= number_format($monthlyReviews) ?></strong><small>Recorded this calendar month</small></div>
            <div class="owner-stat">Sessions with a selection<strong><?= $selectionSessions === null ? '&mdash;' : number_format($selectionSessions) ?></strong><small>Distinct tracked sessions</small></div>
            <div class="owner-stat">Private feedback<strong><?= number_format($metrics['feedbacks'] ?? 0) ?></strong><small>Feedback submissions</small></div>
        </section>

        <!-- ═══════ FUNNEL JOURNEY PIPELINE ═══════ -->
        <section class="analytics-panel animate-in d2">
            <div class="panel-head">
                <div>
                    <div class="panel-kicker">Customer Journey</div>
                    <h2>Review Funnel Pipeline</h2>
                    <p>Track customer progression from funnel entry to Google review composer redirect.</p>
                </div>
            </div>

            <div class="funnel-grid">
                <article class="funnel-stage stage-green">
                    <div class="stage-top">
                        <div class="stage-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="7"/>
                                <rect x="14" y="3" width="7" height="7"/>
                                <rect x="3" y="14" width="7" height="7"/>
                                <path d="M14 14h3v3h4v4h-7z"/>
                            </svg>
                        </div>
                        <span class="stage-step">STEP 01</span>
                    </div>
                    <div class="stage-title">Funnel Visits</div>
                    <div class="stage-value"><?php echo number_format($funnelStep1); ?></div>
                    <div class="stage-rate">Page loads including repeat visits</div>
                </article>

                <article class="funnel-stage stage-blue">
                    <div class="stage-top">
                        <div class="stage-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m12 3 1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                                <path d="M5 17h5M5 20h9"/>
                            </svg>
                        </div>
                        <span class="stage-step">STEP 02</span>
                    </div>
                    <div class="stage-title">AI Reviews Generated</div>
                    <div class="stage-value"><?php echo number_format($funnelStep2); ?></div>
                    <div class="stage-rate"><strong><?php echo $genRate; ?>%</strong> of visits generated AI options</div>
                </article>

                <article class="funnel-stage stage-emerald">
                    <div class="stage-top">
                        <div class="stage-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="5" y="4" width="14" height="16" rx="2"/>
                                <path d="M9 9h6M9 13h6"/>
                            </svg>
                        </div>
                        <span class="stage-step">STEP 03</span>
                    </div>
                    <div class="stage-title">Drafts Reviews Copied</div>
                    <div class="stage-value"><?php echo number_format($funnelStep3); ?></div>
                    <div class="stage-rate"><strong><?php echo $selectionRate; ?>%</strong> of generated drafts chosen</div>
                </article>

                <article class="funnel-stage stage-teal">
                    <div class="stage-top">
                        <div class="stage-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                <polyline points="15 3 21 3 21 9"/>
                                <line x1="10" y1="14" x2="21" y2="3"/>
                            </svg>
                        </div>
                        <span class="stage-step">STEP 04</span>
                    </div>
                    <div class="stage-title">Google Submission Attempts</div>
                    <div class="stage-value"><?php echo number_format($funnelStep4); ?></div>
                    <div class="stage-rate"><strong><?php echo $redirectRate; ?>%</strong> continued to Google Review composer</div>
                </article>
            </div>
        </section>

        <!-- ═══════ CHART + TRACKED REVIEWS ═══════ -->
        <div class="analytics-lower animate-in d3">
            <section class="chart-card">
                <div class="panel-head">
                    <div>
                        <div class="panel-kicker">Trend Analysis</div>
                        <h3>Funnel Activity Trends</h3>
                        <p>Daily visits, generated drafts, draft copies, and Google submission attempts.</p>
                    </div>
                </div>

                <div class="chart-container">
                    <canvas id="funnelTrendsChart"></canvas>
                </div>
            </section>

            <section class="reviews-card">
                <div class="panel-head">
                    <div>
                        <div class="panel-kicker">Review Tracking Log</div>
                        <h3>Tracked Review Actions</h3>
                        <p>Exact review drafts copied by reviewers and redirected to Google.</p>
                    </div>
                </div>

                <?php if (empty($selectedReviews)): ?>
                    <div class="empty-review">
                        <div class="empty-review-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/>
                            </svg>
                        </div>
                        <strong style="color:var(--rx-text-secondary);font-size:.75rem;margin-bottom:.15rem;">No tracked review actions yet</strong>
                        <span>When customers click or copy AI review drafts, the exact text and tracking data will appear here.</span>
                    </div>
                <?php else: ?>
                    <div class="review-table-wrap">
                        <table class="review-table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Status / Action</th>
                                    <th>Language</th>
                                    <th>Review Draft Text</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($selectedReviews, 0, 30) as $sel): 
                                    $actionLabel = ($sel['action_type'] ?? '') === 'copied_and_redirected' ? '⚡ Google Redirect' : '📋 Copied Draft';
                                    $actionBadgeClass = ($sel['action_type'] ?? '') === 'copied_and_redirected' ? 'badge-attempt' : 'badge-copied';
                                    $langLabel = !empty($sel['language']) ? $sel['language'] : 'English';
                                    $fullText = $sel['review_text'];
                                    $jsonPayload = htmlspecialchars(json_encode([
                                        'date' => date('M d, Y • h:i A', strtotime($sel['created_at'])),
                                        'action' => $actionLabel,
                                        'lang' => $langLabel,
                                        'rating' => $sel['rating'] ?? 5,
                                        'text' => $fullText
                                    ]), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td class="review-date">
                                            <?php echo date('M d, h:i A', strtotime($sel['created_at'])); ?>
                                        </td>
                                        <td>
                                            <span class="<?php echo $actionBadgeClass; ?>">
                                                <?php echo htmlspecialchars($actionLabel); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-lang"><?php echo htmlspecialchars($langLabel); ?></span>
                                        </td>
                                        <td class="review-copy">
                                            <span><?php echo htmlspecialchars(substr($fullText, 0, 180)); ?><?php echo strlen($fullText) > 180 ? '...' : ''; ?></span>
                                            <button type="button" class="btn-view-text" data-payload="<?php echo $jsonPayload; ?>" onclick="openReviewModal(this)">
                                                View Full Draft
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

    </main>
</div>

<!-- ═══════ FULL REVIEW DRAFT TEXT MODAL ═══════ -->
<div id="review-text-modal" class="custom-modal" style="display:none;">
    <div class="modal-backdrop" onclick="closeReviewModal()"></div>
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title-area">
                <span class="badge-attempt" id="modal-action-badge">⚡ Google Redirect</span>
                <h3 id="modal-title">Tracked Review Draft</h3>
                <small id="modal-meta" style="color:var(--rx-text-secondary); font-size:0.7rem; display:block; margin-top:0.2rem;"></small>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeReviewModal()">&times;</button>
        </div>
        <div class="modal-body">
            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--rx-deep-blue); margin-bottom:0.45rem;">Exact Generated Review Text Copied by Reviewer:</label>
            <div class="modal-text-box" id="modal-review-content"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-copy-modal" onclick="copyModalReviewText()">📋 Copy Text</button>
            <button type="button" class="btn-close-modal" onclick="closeReviewModal()">Close</button>
        </div>
    </div>
</div>

<script>
let currentModalText = '';

function openReviewModal(btn) {
    try {
        const data = JSON.parse(btn.getAttribute('data-payload'));
        currentModalText = data.text;
        
        document.getElementById('modal-action-badge').textContent = data.action;
        document.getElementById('modal-action-badge').className = data.action.includes('Redirect') ? 'badge-attempt' : 'badge-copied';
        document.getElementById('modal-meta').textContent = `${data.date} • Language: ${data.lang} • Rating: ${'★'.repeat(data.rating || 5)}`;
        document.getElementById('modal-review-content').textContent = data.text;
        document.getElementById('review-text-modal').style.display = 'flex';
    } catch(e) {
        console.error('Error opening review modal:', e);
    }
}

function closeReviewModal() {
    document.getElementById('review-text-modal').style.display = 'none';
}

function copyModalReviewText() {
    if (!currentModalText) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(currentModalText).then(() => {
            const btn = document.querySelector('.btn-copy-modal');
            const orig = btn.textContent;
            btn.textContent = '✓ Copied!';
            setTimeout(() => btn.textContent = orig, 1500);
        });
    }
}

document.addEventListener("DOMContentLoaded", function () {
    const d = <?php echo json_encode(array_values($dailyAnalytics)); ?>;
    const labels = d.map(x => x.label);
    const clicks = d.map(x => x.click || 0);
    const generations = d.map(x => x.generate_review || 0);
    const selections = d.map(x => (x.select_review || 0) + (x.copy_review || 0));
    const redirects = d.map(x => x.redirect || 0);

    const chartEl = document.getElementById('funnelTrendsChart');

    if (chartEl) {
        new Chart(chartEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Visits',
                        data: clicks,
                        borderColor: '#3B82F6',
                        backgroundColor: 'rgba(59,130,246,0.035)',
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#3B82F6',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: true
                    },
                    {
                        label: 'Generated Drafts',
                        data: generations,
                        borderColor: '#0D9488',
                        backgroundColor: 'rgba(13,148,136,0.035)',
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#0D9488',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: true
                    },
                    {
                        label: 'Drafts Copied',
                        data: selections,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16,185,129,0.03)',
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#10B981',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: true
                    },
                    {
                        label: 'Submission Attempts (Redirects)',
                        data: redirects,
                        borderColor: '#F59E0B',
                        backgroundColor: 'rgba(245,158,11,0.03)',
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#F59E0B',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            font: {
                                family: "'IBM Plex Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif",
                                size: 10,
                                weight: '600'
                            },
                            color: '#64748B',
                            usePointStyle: true,
                            pointStyleWidth: 8,
                            padding: 14
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleColor: '#FFFFFF',
                        bodyColor: '#E2E8F0',
                        padding: 10,
                        cornerRadius: 8,
                        titleFont: {
                            family: "'IBM Plex Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif",
                            size: 11,
                            weight: '700'
                        },
                        bodyFont: {
                            family: "'IBM Plex Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif",
                            size: 10
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#94A3B8',
                            font: {
                                family: "'IBM Plex Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif",
                                size: 9
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#F1F5F9'
                        },
                        ticks: {
                            precision: 0,
                            color: '#94A3B8',
                            font: {
                                family: "'IBM Plex Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif",
                                size: 9
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
</body>
</html>