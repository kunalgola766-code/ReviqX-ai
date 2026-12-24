<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * analytics.php
 * Platform-wide administration metrics, growth charts, funnel conversion,
 * day-wise telemetry filters, and paginated customer and business performance reports.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$pdo = $db ? $db->getPdo() : null;

// ══════════════════════════════════════════════════════════════════════
// 1. DAY-WISE FILTER CONFIGURATION & DATE BOUNDS
// ══════════════════════════════════════════════════════════════════════
$daysFilter = $_GET['days'] ?? ($_GET['timeframe'] ?? '7');
// Normalize legacy timeframe parameters
if ($daysFilter === '7days') $daysFilter = '7';
if ($daysFilter === '14days') $daysFilter = '14';
if ($daysFilter === '30days' || $daysFilter === 'this_month') $daysFilter = '30';
if ($daysFilter === '90days') $daysFilter = '90';
if ($daysFilter === '6months') $daysFilter = '180';
if ($daysFilter === '12months') $daysFilter = '365';

$customFrom = trim($_GET['from'] ?? '');
$customTo = trim($_GET['to'] ?? '');

$now = time();
$todayDate = date('Y-m-d');
$startDate = null;
$endDate = null;
$prevStartDate = null;
$prevEndDate = null;
$filterLabel = 'Last 7 Days';
$dailyDaysCount = 7;
$isCustom = false;

if (!empty($customFrom) && !empty($customTo)) {
    if (strtotime($customFrom) > strtotime($customTo)) {
        list($customFrom, $customTo) = [$customTo, $customFrom];
    }
    $startDate = date('Y-m-d 00:00:00', strtotime($customFrom));
    $endDate = date('Y-m-d 23:59:59', strtotime($customTo));
    $dayDiff = max(1, (int)floor((strtotime(date('Y-m-d', strtotime($endDate))) - strtotime(date('Y-m-d', strtotime($startDate)))) / 86400) + 1);
    $dailyDaysCount = min(90, $dayDiff);
    $prevEndDate = date('Y-m-d 23:59:59', strtotime($startDate . ' -1 second'));
    $prevStartDate = date('Y-m-d 00:00:00', strtotime($startDate . " -{$dayDiff} days"));
    $filterLabel = date('d M Y', strtotime($customFrom)) . ' – ' . date('d M Y', strtotime($customTo));
    $daysFilter = 'custom';
    $isCustom = true;
} elseif ($daysFilter === 'today' || $daysFilter === '1') {
    $daysFilter = 'today';
    $startDate = date('Y-m-d 00:00:00');
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-1 day'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-1 day'));
    $filterLabel = 'Today (' . date('d M') . ')';
    $dailyDaysCount = 1;
} elseif ($daysFilter === 'yesterday') {
    $startDate = date('Y-m-d 00:00:00', strtotime('-1 day'));
    $endDate = date('Y-m-d 23:59:59', strtotime('-1 day'));
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-2 days'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-2 days'));
    $filterLabel = 'Yesterday (' . date('d M', strtotime('-1 day')) . ')';
    $dailyDaysCount = 1;
} elseif ($daysFilter === '14') {
    $startDate = date('Y-m-d 00:00:00', strtotime('-13 days'));
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-27 days'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-14 days'));
    $filterLabel = 'Last 14 Days';
    $dailyDaysCount = 14;
} elseif ($daysFilter === '30') {
    $startDate = date('Y-m-d 00:00:00', strtotime('-29 days'));
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-59 days'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-30 days'));
    $filterLabel = 'Last 30 Days';
    $dailyDaysCount = 30;
} elseif ($daysFilter === '90') {
    $startDate = date('Y-m-d 00:00:00', strtotime('-89 days'));
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-179 days'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-90 days'));
    $filterLabel = 'Last 90 Days';
    $dailyDaysCount = 90;
} elseif ($daysFilter === 'all') {
    $startDate = '1970-01-01 00:00:00';
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = null;
    $prevEndDate = null;
    $filterLabel = 'All Time';
    $dailyDaysCount = 30;
} else {
    // Default: Last 7 Days (inclusive of today)
    $daysFilter = '7';
    $startDate = date('Y-m-d 00:00:00', strtotime('-6 days'));
    $endDate = date('Y-m-d 23:59:59');
    $prevStartDate = date('Y-m-d 00:00:00', strtotime('-13 days'));
    $prevEndDate = date('Y-m-d 23:59:59', strtotime('-7 days'));
    $filterLabel = 'Last 7 Days';
    $dailyDaysCount = 7;
}

// ══════════════════════════════════════════════════════════════════════
// 2. FETCH PLATFORM USERS & COMPUTE ACCURATE SUBSCRIPTION METRICS
// ══════════════════════════════════════════════════════════════════════
$users = $db ? $db->getAllUsers() : [];
$businesses = $db ? $db->getAllBusinesses() : [];
$feedbacks = $db ? $db->getAllFeedback() : [];

$totalCustomers = 0;
$totalPaidUsers = 0;
$activePaidUsers = 0;
$activeUsers = 0;
$freeTrialCount = 0;
$expiredCount = 0;

$starterCount = 0;
$standardQuarterlyCount = 0;
$individualCount = 0;
$proMonthlyCount = 0;
$proQuarterlyCount = 0;
$proYearlyCount = 0;
$lifetimeCount = 0;

$periodNewCustomers = 0;
$prevPeriodNewCustomers = 0;
$startTimeTs = strtotime($startDate);
$endTimeTs = strtotime($endDate);
$prevStartTimeTs = $prevStartDate ? strtotime($prevStartDate) : 0;
$prevEndTimeTs = $prevEndDate ? strtotime($prevEndDate) : 0;

$userMap = [];
foreach ($users as $u) {
    if (($u['role'] ?? '') === 'admin') continue;
    $userMap[$u['id']] = $u;
    $totalCustomers++;

    $rawPlan = trim($u['payment_plan'] ?? 'Free Trial');
    $plan = strtolower($rawPlan);
    $status = strtolower(trim($u['status'] ?? 'active'));
    $planStatus = strtolower(trim($u['plan_status'] ?? 'active'));
    $expiresAt = !empty($u['plan_expires_at']) ? strtotime($u['plan_expires_at']) : null;

    $isPaidPlan = !in_array($plan, ['unpaid', 'free plan', 'free trial', 'free_trial', 'trial', 'free', '']);

    $isExpired = (in_array($planStatus, ['expired', 'inactive'], true)) 
        || ($status === 'inactive') 
        || ($status === 'suspended') 
        || ($status === 'deleted') 
        || ($expiresAt !== null && $expiresAt < $now);

    if ($isPaidPlan) {
        $totalPaidUsers++;
        if (!$isExpired) {
            $activePaidUsers++;
        }
    }

    if ($isExpired) {
        $expiredCount++;
    } else {
        $activeUsers++;
        // Categorize into customer tiers
        if (in_array($plan, ['starter', 'monthly plan', 'monthly starter', 'starter plan', 'standard monthly'])) {
            $starterCount++;
        } elseif (in_array($plan, ['standard_quarterly', 'quarterly', '3-month plan', 'standard 3-month', 'standard 3-month plan'])) {
            $standardQuarterlyCount++;
        } elseif (in_array($plan, ['individual', 'yearly plan', 'individual plan', 'standard yearly', 'standard yearly plan'])) {
            $individualCount++;
        } elseif (in_array($plan, ['pro_monthly', 'pro monthly', 'pro monthly plan'])) {
            $proMonthlyCount++;
        } elseif (in_array($plan, ['pro_quarterly', 'pro 3-month', 'pro 3-month plan', 'pro quarterly'])) {
            $proQuarterlyCount++;
        } elseif (in_array($plan, ['pro_yearly', 'pro yearly', 'pro yearly plan'])) {
            $proYearlyCount++;
        } elseif (in_array($plan, ['standard_lifetime', 'pro_lifetime', 'lifetime', 'lifetime plan'])) {
            $lifetimeCount++;
        } else {
            $freeTrialCount++;
        }
    }

    if (!empty($u['created_at'])) {
        $createdTime = strtotime($u['created_at']);
        if ($createdTime !== false) {
            if ($createdTime >= $startTimeTs && $createdTime <= $endTimeTs) {
                $periodNewCustomers++;
            }
            if ($prevStartDate && $createdTime >= $prevStartTimeTs && $createdTime <= $prevEndTimeTs) {
                $prevPeriodNewCustomers++;
            }
        }
    }
}

$totalBusinesses = count($businesses);
$activeBusinesses = 0;
foreach ($businesses as $b) {
    $ownerId = $b['owner_id'] ?? 0;
    $ownerUser = $userMap[$ownerId] ?? null;
    if ($ownerUser) {
        $status = strtolower(trim($ownerUser['status'] ?? 'active'));
        $planStatus = strtolower(trim($ownerUser['plan_status'] ?? 'active'));
        $expiresAt = !empty($ownerUser['plan_expires_at']) ? strtotime($ownerUser['plan_expires_at']) : null;
        $isExpired = (in_array($planStatus, ['expired', 'inactive'], true)) 
            || ($status === 'inactive') 
            || ($status === 'suspended') 
            || ($status === 'deleted') 
            || ($expiresAt !== null && $expiresAt < $now);
        if (!$isExpired) {
            $activeBusinesses++;
        }
    }
}

// ══════════════════════════════════════════════════════════════════════
// 3. TELEMETRY & CONVERSION AGGREGATES (FILTER-AWARE & LIFETIME)
// ══════════════════════════════════════════════════════════════════════
$periodQRScans = 0;
$periodVisits = 0;
$periodDrafts = 0;
$periodReviewsConverted = 0;
$periodRedirects = 0;
$periodFeedbackCount = 0;
$periodRevenue = 0.00;

$prevPeriodQRScans = 0;
$prevPeriodVisits = 0;
$prevPeriodReviewsConverted = 0;

$totalQRScans = 0;
$totalFunnelVisits = 0;
$totalReviewsGenerated = 0;
$totalReviewsCreated = 0;
$totalRedirects = 0;
$feedbacksCount = count($feedbacks);
$totalRevenue = 0.00;

$weeklyReviewsConverted = 0;
$prevWeeklyReviewsConverted = 0;
$weeklyVisits = 0;
$weeklyQRScans = 0;
$prevWeeklyVisits = 0;
$weeklyPaidConversions = 0;

$monthlyReviewsConverted = 0;
$prevMonthlyReviewsConverted = 0;
$monthlyVisits = 0;
$monthlyQRScans = 0;
$prevMonthlyVisits = 0;
$monthlyPaidConversions = 0;

if ($pdo) {
    try {
        // --- 1. Lifetime Platform Aggregates ---
        $totalQRScans = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click')")->fetchColumn();
        $totalFunnelVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click'")->fetchColumn();
        $totalReviewsGenerated = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'generate_review'")->fetchColumn();
        
        $selRevCount = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews")->fetchColumn();
        $evtRevCount = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review')")->fetchColumn();
        $totalReviewsCreated = max($selRevCount, $evtRevCount);
        $totalRedirects = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('redirect', 'redirect_google')")->fetchColumn();

        $revRow = $pdo->query("SELECT COALESCE(SUM(amount), 0) as tot FROM payments WHERE status = 'completed'")->fetch(PDO::FETCH_ASSOC);
        if ($revRow) $totalRevenue = (float)$revRow['tot'];

        // --- 2. Filter-Aware Day-Wise Period Aggregates ---
        $pParams = [$startDate, $endDate];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click') AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodQRScans = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodVisits = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'generate_review' AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodDrafts = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM selected_reviews WHERE created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $pSr = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $pAe = (int)$stmt->fetchColumn();
        $periodReviewsConverted = max($pSr, $pAe);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('redirect', 'redirect_google') AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodRedirects = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodFeedbackCount = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND created_at BETWEEN ? AND ?");
        $stmt->execute($pParams);
        $periodRevenue = (float)$stmt->fetchColumn();

        // --- 3. Prior Period Aggregates (For Trend Comparison) ---
        if ($prevStartDate && $prevEndDate) {
            $prevParams = [$prevStartDate, $prevEndDate];

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click') AND created_at BETWEEN ? AND ?");
            $stmt->execute($prevParams);
            $prevPeriodQRScans = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at BETWEEN ? AND ?");
            $stmt->execute($prevParams);
            $prevPeriodVisits = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM selected_reviews WHERE created_at BETWEEN ? AND ?");
            $stmt->execute($prevParams);
            $ppSr = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at BETWEEN ? AND ?");
            $stmt->execute($prevParams);
            $ppAe = (int)$stmt->fetchColumn();
            $prevPeriodReviewsConverted = max($ppSr, $ppAe);
        }

        // --- 4. Weekly Telemetry (Last 7 Days vs Prior 7 Days) ---
        $wRevSel = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews WHERE created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $wRevEvt = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $weeklyReviewsConverted = max($wRevSel, $wRevEvt);

        $pwRevSel = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews WHERE created_at >= (NOW() - INTERVAL 14 DAY) AND created_at < (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $pwRevEvt = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at >= (NOW() - INTERVAL 14 DAY) AND created_at < (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $prevWeeklyReviewsConverted = max($pwRevSel, $pwRevEvt);

        $weeklyVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $weeklyQRScans = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click') AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $prevWeeklyVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at >= (NOW() - INTERVAL 14 DAY) AND created_at < (NOW() - INTERVAL 7 DAY)")->fetchColumn();
        $weeklyPaidConversions = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM payments WHERE status = 'completed' AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();

        // --- 5. Monthly Telemetry (Last 30 Days vs Prior 30 Days) ---
        $mRevSel = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews WHERE created_at >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $mRevEvt = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $monthlyReviewsConverted = max($mRevSel, $mRevEvt);

        $pmRevSel = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews WHERE created_at >= (NOW() - INTERVAL 60 DAY) AND created_at < (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $pmRevEvt = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at >= (NOW() - INTERVAL 60 DAY) AND created_at < (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $prevMonthlyReviewsConverted = max($pmRevSel, $pmRevEvt);

        $monthlyVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $monthlyQRScans = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click') AND created_at >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $prevMonthlyVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at >= (NOW() - INTERVAL 60 DAY) AND created_at < (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $monthlyPaidConversions = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM payments WHERE status = 'completed' AND created_at >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
    } catch (Exception $e) {
        error_log("Analytics telemetry error: " . $e->getMessage());
    }
}

// ══════════════════════════════════════════════════════════════════════
// 4. ACCURATE CONVERSION RATE FORMULAS
// ══════════════════════════════════════════════════════════════════════
// Effective traffic baseline for the selected filter
$periodTraffic = max($periodVisits, $periodQRScans);
$periodConversionRate = ($periodTraffic > 0) ? min(100, round(($periodReviewsConverted / $periodTraffic) * 100, 1)) : 0;

// Overall platform lifetime conversion rate
$lifetimeTraffic = max($totalFunnelVisits, $totalQRScans);
$overallConversionRate = ($lifetimeTraffic > 0) ? min(100, round(($totalReviewsCreated / $lifetimeTraffic) * 100, 1)) : 0;

// Customer conversion rate (Paid Users / Total Customers)
$customerConversionRate = ($totalCustomers > 0) ? min(100, round(($totalPaidUsers / $totalCustomers) * 100, 1)) : 0;

// Weekly and Monthly conversion rates & velocity trends
$weeklyTrafficBaseline = max($weeklyVisits, $weeklyQRScans);
$monthlyTrafficBaseline = max($monthlyVisits, $monthlyQRScans);
$weeklyConversionRate = ($weeklyTrafficBaseline > 0) ? min(100, round(($weeklyReviewsConverted / $weeklyTrafficBaseline) * 100, 1)) : 0;
$monthlyConversionRate = ($monthlyTrafficBaseline > 0) ? min(100, round(($monthlyReviewsConverted / $monthlyTrafficBaseline) * 100, 1)) : 0;

$weeklyConversionGrowth = ($prevWeeklyReviewsConverted > 0) 
    ? round((($weeklyReviewsConverted - $prevWeeklyReviewsConverted) / $prevWeeklyReviewsConverted) * 100, 1) 
    : ($weeklyReviewsConverted > 0 ? 100 : 0);

$monthlyConversionGrowth = ($prevMonthlyReviewsConverted > 0) 
    ? round((($monthlyReviewsConverted - $prevMonthlyReviewsConverted) / $prevMonthlyReviewsConverted) * 100, 1) 
    : ($monthlyReviewsConverted > 0 ? 100 : 0);

// Filter period conversion growth
$periodConversionGrowth = ($prevPeriodReviewsConverted > 0)
    ? round((($periodReviewsConverted - $prevPeriodReviewsConverted) / $prevPeriodReviewsConverted) * 100, 1)
    : ($periodReviewsConverted > 0 ? 100 : 0);

// Estimated MRR based on active recurring subscriptions & live configured pricing (excludes one-time lifetime plans)
$cfgMonthlyPrice      = (float)($db ? $db->getAppSetting('plan_monthly_price', '499') : 499);
$cfgQuarterlyPrice    = (float)($db ? $db->getAppSetting('plan_quarterly_price', '1299') : 1299);
$cfgYearlyPrice       = (float)($db ? $db->getAppSetting('plan_yearly_price', '1999') : 1999);
$cfgProMonthlyPrice   = (float)($db ? $db->getAppSetting('plan_pro_monthly_price', null) : 0);
$cfgProQuarterlyPrice = (float)($db ? $db->getAppSetting('plan_pro_quarterly_price', null) : 0);
$cfgProYearlyPrice    = (float)($db ? $db->getAppSetting('plan_pro_yearly_price', null) : 0);

$estimatedMRR = round(
    ($starterCount * $cfgMonthlyPrice) +
    ($standardQuarterlyCount * ($cfgQuarterlyPrice / 3)) +
    ($individualCount * ($cfgYearlyPrice / 12)) +
    ($proMonthlyCount * $cfgProMonthlyPrice) +
    ($proQuarterlyCount * ($cfgProQuarterlyPrice / 3)) +
    ($proYearlyCount * ($cfgProYearlyPrice / 12))
);

// Rating & Sentiment Analysis
$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$totalFeedbackRatings = 0;
$positiveShieldCount = 0;
$negativeInterceptedCount = 0;

foreach ($feedbacks as $fb) {
    $r = (int)($fb['rating'] ?? 0);
    if (isset($ratingCounts[$r])) {
        $ratingCounts[$r]++;
        $totalFeedbackRatings++;
        if ($r >= 4) {
            $positiveShieldCount++;
        } else {
            $negativeInterceptedCount++;
        }
    }
}

// ══════════════════════════════════════════════════════════════════════
// 5. DAY-WISE DAILY TIMELINE CHART DATA
// ══════════════════════════════════════════════════════════════════════
$dailyTimelineLabels = [];
$dailyTimelineVisits = [];
$dailyTimelineScans = [];
$dailyTimelineReviews = [];

// Determine timeline point structure (day-wise or month-wise)
if ($daysFilter === 'all' || $dailyDaysCount > 45) {
    // Group by month
    $mCount = ($daysFilter === 'all') ? 12 : max(2, (int)ceil($dailyDaysCount / 30));
    $growthMonths = [];
    $userGrowth = [];
    $qrGrowth = [];
    $reviewGrowth = [];
    $evtReviewGrowth = [];
    $anchorTs = ($daysFilter === 'all') ? time() : strtotime($endDate);
    for ($i = $mCount - 1; $i >= 0; $i--) {
        $mKey = date('Y-m', strtotime("-$i months", $anchorTs));
        $mLabel = date('M Y', strtotime("-$i months", $anchorTs));
        $growthMonths[$mKey] = $mLabel;
        $userGrowth[$mKey] = 0;
        $qrGrowth[$mKey] = 0;
        $reviewGrowth[$mKey] = 0;
        $evtReviewGrowth[$mKey] = 0;
    }
    if ($pdo) {
        $whereRange = ($daysFilter === 'all') ? '' : " WHERE created_at BETWEEN ? AND ?";
        $rangeParams = ($daysFilter === 'all') ? [] : [$startDate, $endDate];

        $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as cnt FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click')" . ($whereRange ? " AND created_at BETWEEN ? AND ?" : "") . " GROUP BY DATE_FORMAT(created_at, '%Y-%m')");
        $stmt->execute($rangeParams);
        while ($row = $stmt->fetch()) {
            if (isset($qrGrowth[$row['m']])) $qrGrowth[$row['m']] = (int)$row['cnt'];
        }

        $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as cnt FROM selected_reviews" . $whereRange . " GROUP BY DATE_FORMAT(created_at, '%Y-%m')");
        $stmt->execute($rangeParams);
        while ($row = $stmt->fetch()) {
            if (isset($reviewGrowth[$row['m']])) $reviewGrowth[$row['m']] = (int)$row['cnt'];
        }

        $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as cnt FROM analytics_events WHERE event_type IN ('select_review', 'copy_review')" . ($whereRange ? " AND created_at BETWEEN ? AND ?" : "") . " GROUP BY DATE_FORMAT(created_at, '%Y-%m')");
        $stmt->execute($rangeParams);
        while ($row = $stmt->fetch()) {
            if (isset($evtReviewGrowth[$row['m']])) $evtReviewGrowth[$row['m']] = (int)$row['cnt'];
        }

        $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as cnt FROM analytics_events WHERE event_type = 'click'" . ($whereRange ? " AND created_at BETWEEN ? AND ?" : "") . " GROUP BY DATE_FORMAT(created_at, '%Y-%m')");
        $stmt->execute($rangeParams);
        while ($row = $stmt->fetch()) {
            if (isset($userGrowth[$row['m']])) $userGrowth[$row['m']] = (int)$row['cnt'];
        }

        foreach ($reviewGrowth as $mk => $srCnt) {
            $reviewGrowth[$mk] = max($srCnt, $evtReviewGrowth[$mk] ?? 0);
        }
    }
    $dailyTimelineLabels = array_values($growthMonths);
    $dailyTimelineScans = array_values($qrGrowth);
    $dailyTimelineVisits = array_values($userGrowth);
    $dailyTimelineReviews = array_values($reviewGrowth);
} else {
    // Generate day-wise breakdown
    $daysNum = max(1, $dailyDaysCount);
    $dailyMap = [];
    $endDayTs = strtotime(date('Y-m-d', strtotime($endDate)));
    for ($d = $daysNum - 1; $d >= 0; $d--) {
        $dateKey = date('Y-m-d', strtotime("-$d days", $endDayTs));
        $dateLabel = ($daysNum <= 1) ? date('d M', $endDayTs) : date('d M', strtotime($dateKey));
        $dailyMap[$dateKey] = [
            'label' => $dateLabel,
            'visits' => 0,
            'scans' => 0,
            'reviews_sr' => 0,
            'reviews_evt' => 0,
            'reviews' => 0
        ];
    }
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT DATE(created_at) as dt, event_type, COUNT(*) as cnt FROM analytics_events WHERE created_at BETWEEN ? AND ? GROUP BY DATE(created_at), event_type");
            $stmt->execute([$startDate, $endDate]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dt = $row['dt'];
                if (isset($dailyMap[$dt])) {
                    if ($row['event_type'] === 'click') {
                        $dailyMap[$dt]['visits'] += (int)$row['cnt'];
                    } elseif ($row['event_type'] === 'qr_scan' || $row['event_type'] === 'qr_click') {
                        $dailyMap[$dt]['scans'] += (int)$row['cnt'];
                    } elseif ($row['event_type'] === 'select_review' || $row['event_type'] === 'copy_review') {
                        $dailyMap[$dt]['reviews_evt'] += (int)$row['cnt'];
                    }
                }
            }

            $stmt = $pdo->prepare("SELECT DATE(created_at) as dt, COUNT(*) as cnt FROM selected_reviews WHERE created_at BETWEEN ? AND ? GROUP BY DATE(created_at)");
            $stmt->execute([$startDate, $endDate]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dt = $row['dt'];
                if (isset($dailyMap[$dt])) {
                    $dailyMap[$dt]['reviews_sr'] += (int)$row['cnt'];
                }
            }
        } catch (Exception $e) {}
    }
    foreach ($dailyMap as $dm) {
        $dailyTimelineLabels[] = $dm['label'];
        $dailyTimelineVisits[] = $dm['visits'];
        $dailyTimelineScans[] = $dm['scans'];
        $dailyTimelineReviews[] = max($dm['reviews_sr'], $dm['reviews_evt']);
    }
}

// ══════════════════════════════════════════════════════════════════════
// 6. 8-WEEK CONVERSIONS TREND BAR DATA
// ══════════════════════════════════════════════════════════════════════
$weeksData = [];
for ($w = 7; $w >= 0; $w--) {
    $startDays = ($w + 1) * 7;
    $endDays = $w * 7;
    $label = ($w === 0) ? 'This Week' : date('d M', strtotime("-{$startDays} days"));
    $weeksData[$w] = ['label' => $label, 'visits' => 0, 'reviews' => 0, 'rate' => 0];
}

if ($pdo) {
    try {
        for ($w = 7; $w >= 0; $w--) {
            $startDays = ($w + 1) * 7;
            $endDays = $w * 7;
            $stmtV = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click' AND created_at >= (NOW() - INTERVAL ? DAY) AND created_at < (NOW() - INTERVAL ? DAY)");
            $stmtV->execute([$startDays, $endDays]);
            $vCount = (int)$stmtV->fetchColumn();

            $stmtS = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click') AND created_at >= (NOW() - INTERVAL ? DAY) AND created_at < (NOW() - INTERVAL ? DAY)");
            $stmtS->execute([$startDays, $endDays]);
            $sCount = (int)$stmtS->fetchColumn();

            $stmtR = $pdo->prepare("SELECT COUNT(*) FROM selected_reviews WHERE created_at >= (NOW() - INTERVAL ? DAY) AND created_at < (NOW() - INTERVAL ? DAY)");
            $stmtR->execute([$startDays, $endDays]);
            $srCount = (int)$stmtR->fetchColumn();

            $stmtREvt = $pdo->prepare("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review') AND created_at >= (NOW() - INTERVAL ? DAY) AND created_at < (NOW() - INTERVAL ? DAY)");
            $stmtREvt->execute([$startDays, $endDays]);
            $evtCount = (int)$stmtREvt->fetchColumn();

            $rCount = max($srCount, $evtCount);
            $wBaseline = max($vCount, $sCount);

            $weeksData[$w]['visits'] = $vCount;
            $weeksData[$w]['reviews'] = $rCount;
            $weeksData[$w]['rate'] = ($wBaseline > 0) ? min(100, round(($rCount / $wBaseline) * 100, 1)) : 0;
        }
    } catch (Exception $e) {}
}

$weeklyChartLabels = [];
$weeklyChartVisits = [];
$weeklyChartReviews = [];
$weeklyChartRates = [];
for ($w = 7; $w >= 0; $w--) {
    $weeklyChartLabels[] = $weeksData[$w]['label'];
    $weeklyChartVisits[] = $weeksData[$w]['visits'];
    $weeklyChartReviews[] = $weeksData[$w]['reviews'];
    $weeklyChartRates[] = $weeksData[$w]['rate'];
}

// ══════════════════════════════════════════════════════════════════════
// 7. USER & BUSINESS PERFORMANCE DATASETS (FOR PAGINATED LISTS)
// ══════════════════════════════════════════════════════════════════════
$userStatsMap = [];
foreach ($users as $u) {
    if (($u['role'] ?? '') === 'admin') continue;
    $userStatsMap[$u['id']] = [
        'id'           => $u['id'],
        'name'         => $u['name'] ?? 'Unknown',
        'email'        => $u['email'] ?? '',
        'role'         => $u['role'] ?? 'business',
        'payment_plan' => $u['payment_plan'] ?? 'Free Trial',
        'status'       => $u['status'] ?? 'active',
        'created_at'   => $u['created_at'] ?? null,
        'biz_count'    => 0,
        'qr_scans'     => 0,
        'visits'       => 0,
        'drafts'       => 0,
        'reviews'      => 0
    ];
}

if ($pdo) {
    try {
        $bizStmt = $pdo->query("SELECT owner_id, COUNT(*) as cnt FROM businesses GROUP BY owner_id");
        while ($row = $bizStmt->fetch()) {
            $oid = $row['owner_id'];
            if (isset($userStatsMap[$oid])) {
                $userStatsMap[$oid]['biz_count'] = (int)$row['cnt'];
            }
        }

        $eventStmt = $pdo->query("SELECT b.owner_id, ae.event_type, COUNT(*) as cnt FROM analytics_events ae JOIN businesses b ON ae.place_id = b.place_id GROUP BY b.owner_id, ae.event_type");
        while ($row = $eventStmt->fetch()) {
            $oid  = $row['owner_id'];
            $type = $row['event_type'];
            $cnt  = (int)$row['cnt'];
            if (isset($userStatsMap[$oid])) {
                if ($type === 'qr_scan' || $type === 'qr_click') {
                    $userStatsMap[$oid]['qr_scans'] += $cnt;
                } elseif ($type === 'click') {
                    $userStatsMap[$oid]['visits'] += $cnt;
                } elseif ($type === 'generate_review') {
                    $userStatsMap[$oid]['drafts'] += $cnt;
                } elseif ($type === 'select_review' || $type === 'copy_review') {
                    $userStatsMap[$oid]['reviews'] += $cnt;
                }
            }
        }

        $revStmt = $pdo->query("SELECT b.owner_id, COUNT(*) as cnt FROM selected_reviews sr JOIN businesses b ON sr.place_id = b.place_id GROUP BY b.owner_id");
        while ($row = $revStmt->fetch()) {
            $oid = $row['owner_id'];
            if (isset($userStatsMap[$oid])) {
                $userStatsMap[$oid]['reviews'] = max($userStatsMap[$oid]['reviews'], (int)$row['cnt']);
            }
        }
    } catch (Exception $e) {}
}

$individualsReport = [];
foreach ($userStatsMap as $uid => $data) {
        $individualsReport[] = $data;
}

usort($individualsReport, function($x, $y) {
    return ($y['reviews'] <=> $x['reviews']) ?: ($y['qr_scans'] <=> $x['qr_scans']);
});

$businessReport = [];
if ($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT b.business_name, b.place_id, u.name as owner_name, u.email as owner_email,
                   (SELECT COUNT(*) FROM analytics_events WHERE place_id = b.place_id AND event_type IN ('qr_scan', 'qr_click')) as scans,
                   (SELECT COUNT(*) FROM analytics_events WHERE place_id = b.place_id AND event_type = 'click') as visits,
                   GREATEST(
                       (SELECT COUNT(*) FROM selected_reviews WHERE place_id = b.place_id),
                       (SELECT COUNT(*) FROM analytics_events WHERE place_id = b.place_id AND event_type IN ('select_review', 'copy_review'))
                   ) as reviews
            FROM businesses b
            LEFT JOIN users u ON b.owner_id = u.id
            ORDER BY reviews DESC, scans DESC
        ");
        $businessReport = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $businessReport = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Analytics &amp; Conversion Intelligence | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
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
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-400: #FBBC05;
            --amber-500: #F59E0B;
            --amber-600: #D97706;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --purple-50: var(--rx-cloud-white);
            --purple-100: var(--rx-cloud-white);
            --purple-500: var(--rx-steel-blue);
            --purple-600: var(--rx-steel-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: none;
            --shadow-md: none;
            --shadow-lg: none;
            --radius-sm: 8px;
            --radius-md: 10px;
            --radius-lg: 12px;
            --radius-xl: 20px;
            --radius-full: 999px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 1.35rem 1.75rem;
            width: 100%;
            overflow-x: hidden;
            background: var(--rx-cloud-white);
        }

        @media (max-width: 900px) { .main-content { padding: 1rem; } }

        /* ── Modern SaaS Header Banner (Website Green Theme) ── */
        .analytics-hero-banner {
            background: var(--green-50);
            border: 1px solid var(--rx-ice-blue);
            border-left: 3px solid var(--green-500);
            border-radius: var(--radius-lg);
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: none;
            position: relative;
            overflow: hidden;
        }

        .analytics-hero-banner::before {
            display: none;
        }

        .hero-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            position: relative;
            z-index: 1;
        }

        .hero-icon-wrap {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            color: var(--rx-white);
            box-shadow: none;
            flex-shrink: 0;
        }

        .hero-titles h1 {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
        }

        .live-tag {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            background: var(--rx-ice-blue);
            border: 1px solid var(--rx-soft-blue);
            color: var(--rx-deep-blue);
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .live-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--rx-deep-blue);
            box-shadow: none;
            animation: pulse-dot 1.8s infinite;
        }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }

        .hero-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            margin-top: 0.18rem;
            font-weight: 500;
        }

        /* ── Modern Day-Wise Filter Strip & Custom Range ── */
        .filter-control-card {
            background: var(--rx-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-md);
            padding: 0.65rem 1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            box-shadow: none;
        }

        .day-filter-group {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            background: var(--rx-cloud-white);
            padding: 0.22rem;
            border-radius: 9px;
            flex-wrap: wrap;
        }

        .day-pill-btn {
            padding: 0.34rem 0.75rem;
            border-radius: 7px;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--gray-600);
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border: none;
            cursor: pointer;
            background: transparent;
        }

        .day-pill-btn:hover {
            color: var(--gray-900);
            background: rgba(255, 255, 255, 0.85);
        }

        .day-pill-btn.active {
            background: var(--green-500);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: none;
        }

        .custom-range-form {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: transparent;
            border: none;
            padding: 0;
            margin: 0 !important;
        }

        .custom-range-input {
            height: 34px !important;
            border: 1px solid var(--rx-ice-blue) !important;
            border-radius: 8px !important;
            padding: 0 0.55rem !important;
            margin: 0 !important;
            font-size: 0.76rem !important;
            color: var(--gray-800) !important;
            background: var(--rx-white) !important;
            box-shadow: none !important;
            outline: none !important;
            font-family: inherit;
        }

        .custom-range-input:focus {
            border-color: var(--green-500) !important;
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12) !important;
        }

        .custom-range-btn {
            height: 34px;
            background: var(--green-500);
            color: var(--rx-white);
            border: none;
            border-radius: 8px;
            padding: 0 0.8rem;
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: var(--transition);
            box-shadow: none;
        }

        .custom-range-btn:hover {
            background: var(--green-600);
        }

        /* ── SECTION HEADINGS ── */
        .section-headline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 1.05rem 0 0.65rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .section-headline h2 {
            font-size: 0.98rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-headline p {
            font-size: 0.76rem;
            color: var(--gray-500);
        }

        /* ── 4 HIGHLIGHT CARDS ── */
        .conversion-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 1200px) { .conversion-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px)  { .conversion-grid { grid-template-columns: 1fr; } }

        .conv-card {
            background: var(--rx-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 1rem 1.15rem;
            position: relative;
            box-shadow: none;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .conv-card:hover {
            border-color: var(--rx-ice-blue);
            background: var(--rx-cloud-white);
        }

        .conv-card.featured-green {
            background: var(--rx-white);
            border-color: var(--rx-ice-blue);
            border-top: 3px solid var(--rx-steel-blue);
            box-shadow: none;
        }

        .conv-card.featured-teal {
            background: var(--rx-white);
            border-color: var(--rx-soft-blue);
            border-top: 3px solid var(--rx-deep-blue);
            box-shadow: none;
        }

        .conv-card.featured-blue {
            background: var(--rx-white);
            border-color: var(--rx-ice-blue);
            border-top: 3px solid var(--rx-steel-blue);
            box-shadow: none;
        }

        .conv-card.featured-amber {
            background: var(--rx-white);
            border-color: #FDE68A;
            border-top: 3px solid #F59E0B;
            box-shadow: none;
        }

        .conv-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.65rem;
        }

        .conv-badge {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.2rem 0.55rem;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .badge-green-subtle  { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .badge-teal-subtle   { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-soft-blue); }
        .badge-blue-subtle   { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .badge-amber-subtle  { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }

        .conv-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .conv-card h3 {
            font-size: 0.73rem;
            font-weight: 700;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .conv-value {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            line-height: 1.1;
            margin-bottom: 0.3rem;
            color: var(--gray-900);
        }

        .conv-value.text-green  { color: var(--rx-deep-blue); }
        .conv-value.text-teal   { color: var(--rx-deep-blue); }
        .conv-value.text-blue   { color: var(--rx-deep-blue); }
        .conv-value.text-amber  { color: #B45309; }

        .conv-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.55rem;
            margin-top: 0.45rem;
            border-top: 1px solid var(--rx-cloud-white);
            font-size: 0.72rem;
            color: var(--gray-500);
        }

        .trend-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.12rem 0.45rem;
            border-radius: var(--radius-full);
        }

        .trend-up   { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .trend-down { background: #FEE2E2; color: #DC2626; }
        .trend-flat { background: var(--rx-cloud-white); color: var(--rx-text-secondary); }

        /* ── 8-METRICS SECONDARY GRID ── */
        .metrics-grid-8 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 1100px) { .metrics-grid-8 { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px)  { .metrics-grid-8 { grid-template-columns: 1fr; } }

        .metric-tile {
            background: var(--rx-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 0.9rem 1.05rem;
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            box-shadow: none;
            transition: var(--transition);
        }

        .metric-tile:hover {
            border-color: var(--rx-ice-blue);
            background: var(--rx-cloud-white);
        }

        .tile-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .tile-body { flex: 1; min-width: 0; }
        .tile-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-500); margin-bottom: 0.15rem; }
        .tile-val { font-size: 1.42rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.03em; line-height: 1.1; }
        .tile-sub { font-size: 0.7rem; color: var(--gray-500); margin-top: 0.2rem; }

        /* ── REPUTATION SHIELD BANNER ── */
        .shield-banner-card {
            background: var(--green-gradient);
            border: 1px solid var(--rx-deep-blue);
            border-radius: var(--radius-lg);
            padding: 1.1rem 1.4rem;
            color: var(--rx-white);
            margin-bottom: 1rem;
            display: grid;
            grid-template-columns: 1.3fr 1fr 1fr;
            gap: 1rem;
            align-items: center;
            box-shadow: none;
            position: relative;
            overflow: hidden;
        }

        @media (max-width: 900px) { .shield-banner-card { grid-template-columns: 1fr; } }

        .shield-banner-info h3 {
            font-size: 1.05rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.25rem;
            color: var(--rx-white);
        }

        .shield-banner-info p {
            font-size: 0.79rem;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.45;
        }

        .shield-stat-box {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: var(--radius-md);
            padding: 0.85rem 1rem;
            text-align: center;
        }

        .shield-stat-val {
            font-size: 1.7rem;
            font-weight: 900;
            line-height: 1.1;
            color: var(--rx-white);
        }

        .shield-stat-lbl {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.88);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.05em;
            margin-top: 0.25rem;
        }

        /* ── SECTION CARD (FUNNEL & CHARTS) ── */
        .section-card {
            background: var(--rx-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 1.1rem 1.25rem;
            margin-bottom: 1rem;
            box-shadow: none;
        }

        .section-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.85rem;
            flex-wrap: wrap;
            gap: 0.65rem;
        }

        .section-card-header h3 {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* ── FUNNEL VISUAL PIPELINE ── */
        .funnel-steps-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.75rem;
            position: relative;
        }

        @media (max-width: 1100px) { .funnel-steps-row { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 640px)  { .funnel-steps-row { grid-template-columns: 1fr; } }

        .funnel-step-item {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-md);
            padding: 0.85rem 0.95rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            transition: var(--transition);
        }

        .funnel-step-item:hover {
            border-color: var(--rx-ice-blue);
            background: var(--rx-white);
            box-shadow: none;
        }

        .funnel-step-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .funnel-step-num {
            font-size: 0.65rem;
            font-weight: 800;
            color: var(--gray-400);
            letter-spacing: 0.05em;
        }

        .funnel-step-tag {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.45rem;
            border-radius: var(--radius-full);
            text-transform: uppercase;
        }

        .tag-blue    { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .tag-teal    { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .tag-green   { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .tag-emerald { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .tag-amber   { background: #FEF3C7; color: #B45309; }

        .funnel-step-val {
            font-size: 1.7rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.1;
            margin-bottom: 0.25rem;
        }

        .funnel-step-name {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 0.25rem;
        }

        .funnel-step-meta {
            font-size: 0.7rem;
            color: var(--gray-500);
            line-height: 1.35;
            margin-bottom: 0.75rem;
        }

        .funnel-step-bar-bg {
            height: 6px;
            background: var(--rx-ice-blue);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-bottom: 0.35rem;
        }

        .funnel-step-bar-fill {
            height: 100%;
            border-radius: var(--radius-full);
            transition: width 0.6s ease;
        }

        .funnel-step-rate {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--gray-600);
            text-align: right;
        }

        /* ── CHARTS ROW ── */
        .charts-row-2 {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 0.85rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 1000px) { .charts-row-2 { grid-template-columns: 1fr; } }

        .chart-canvas-wrap {
            position: relative;
            height: 250px;
            width: 100%;
        }

        /* ── TABLES & PAGINATION ── */
        .table-search-input {
            height: 34px !important;
            padding: 0 0.85rem !important;
            margin: 0 !important;
            border: 1px solid var(--rx-ice-blue) !important;
            border-radius: 8px !important;
            font-size: 0.78rem !important;
            width: 220px;
            outline: none !important;
            background: var(--rx-white) !important;
            box-shadow: none !important;
            transition: var(--transition);
        }

        .table-search-input:focus {
            border-color: var(--green-500) !important;
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12) !important;
        }

        .table-wrapper {
            overflow-x: auto;
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-md);
            background: var(--rx-white);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            text-align: left;
        }

        table thead th {
            background: var(--rx-cloud-white);
            color: var(--gray-600);
            font-weight: 700;
            font-size: 0.71rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.65rem 0.9rem;
            border-bottom: 1px solid var(--rx-ice-blue);
            white-space: nowrap;
        }

        table tbody td {
            padding: 0.65rem 0.9rem;
            border-bottom: 1px solid var(--rx-cloud-white);
            color: var(--gray-700);
            vertical-align: middle;
        }

        table tbody tr:last-child td { border-bottom: none; }

        table tbody tr:hover {
            background: var(--rx-cloud-white);
        }

        .cell-num {
            font-weight: 700;
            font-family: monospace;
            text-align: right;
            font-size: 0.84rem;
        }

        .badge-success { background: var(--rx-ice-blue); color: var(--rx-deep-blue); padding: 0.2rem 0.55rem; border-radius: var(--radius-full); font-size: 0.7rem; font-weight: 700; }
        .badge-danger  { background: #FEE2E2; color: #DC2626; padding: 0.2rem 0.55rem; border-radius: var(--radius-full); font-size: 0.7rem; font-weight: 700; }
        .badge-info    { background: var(--rx-cloud-white); color: var(--rx-deep-blue); padding: 0.2rem 0.55rem; border-radius: var(--radius-full); font-size: 0.7rem; font-weight: 700; }
        .count-pill    { font-size: 0.72rem; font-weight: 700; color: var(--gray-600); background: var(--rx-cloud-white); padding: 0.25rem 0.65rem; border-radius: var(--radius-full); }

        .avatar-sm {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .avatar-sm.teal   { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }
        .avatar-sm.amber  { background: #FFFBEB; color: #D97706; }

        /* ── Modern Pagination Toolbar ── */
        .pagination-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.7rem 1rem;
            border-top: 1px solid var(--rx-ice-blue);
            background: var(--rx-white);
            flex-wrap: wrap;
            gap: 0.65rem;
            font-size: 0.76rem;
            color: var(--gray-500);
        }

        .pagination-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-size-select {
            height: 28px !important;
            padding: 0 0.45rem !important;
            margin: 0 !important;
            border: 1px solid var(--rx-ice-blue) !important;
            border-radius: 6px !important;
            font-size: 0.74rem !important;
            color: var(--gray-700) !important;
            background: var(--rx-white) !important;
            box-shadow: none !important;
            outline: none !important;
            cursor: pointer;
        }

        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .page-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            height: 28px;
            padding: 0 0.45rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 7px;
            border: 1px solid var(--rx-ice-blue);
            background: var(--rx-white);
            color: var(--gray-700);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            user-select: none;
        }

        .page-btn:hover:not(.disabled):not(.active) {
            border-color: var(--green-500);
            color: var(--green-700);
            background: var(--green-50);
        }

        .page-btn.active {
            background: var(--green-500);
            border-color: var(--green-500);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: none;
        }

        .page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
            cursor: not-allowed;
            background: var(--rx-cloud-white);
        }

        .empty-state {
            padding: 2.5rem 1rem;
            text-align: center;
            color: var(--gray-400);
            font-size: 0.85rem;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php
include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- ═══════ 1. MODERN HERO BANNER WITH TELEMETRY INDICATOR ═══════ -->
        <div class="analytics-hero-banner animate-fade">
            <div class="hero-left">
                <div class="hero-icon-wrap">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div class="hero-titles">
                    <h1>
                        Platform Analytics &amp; Conversions
                        <span class="live-tag"><span class="live-dot"></span> Live Telemetry</span>
                    </h1>
                    <p class="hero-subtitle">Comprehensive customer performance, conversion pipelines, and platform growth metrics.</p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.6rem; z-index: 1;">
                <span style="font-size: 0.76rem; color: var(--gray-600); font-weight: 600;">Active Filter:</span>
                <span style="background: var(--rx-white); border: 1px solid var(--rx-ice-blue); color: var(--rx-deep-blue); font-weight: 700; font-size: 0.74rem; padding: 0.3rem 0.75rem; border-radius: var(--radius-full);">
                    <i class="fa-regular fa-calendar-check" style="margin-right: 4px;"></i> <?php
echo htmlspecialchars($filterLabel); ?>
                </span>
            </div>
        </div>

        <!-- ═══════ 2. DAY-WISE FILTER CONTROL TOOLBAR ═══════ -->
        <div class="filter-control-card animate-fade d1">
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span style="font-size: 0.78rem; font-weight: 700; color: var(--gray-700); text-transform: uppercase; letter-spacing: 0.04em;">
                    <i class="fa-solid fa-sliders" style="color: var(--green-600); margin-right: 4px;"></i> Day-Wise Filter:
                </span>
                <div class="day-filter-group">
                    <a href="index.php?route=admin/analytics&days=today" class="day-pill-btn <?php
echo $daysFilter === 'today' ? 'active' : ''; ?>">Today</a>
                    <a href="index.php?route=admin/analytics&days=yesterday" class="day-pill-btn <?php
echo $daysFilter === 'yesterday' ? 'active' : ''; ?>">Yesterday</a>
                    <a href="index.php?route=admin/analytics&days=7" class="day-pill-btn <?php
echo $daysFilter === '7' ? 'active' : ''; ?>">7 Days</a>
                    <a href="index.php?route=admin/analytics&days=14" class="day-pill-btn <?php
echo $daysFilter === '14' ? 'active' : ''; ?>">14 Days</a>
                    <a href="index.php?route=admin/analytics&days=30" class="day-pill-btn <?php
echo $daysFilter === '30' ? 'active' : ''; ?>">30 Days</a>
                    <a href="index.php?route=admin/analytics&days=90" class="day-pill-btn <?php
echo $daysFilter === '90' ? 'active' : ''; ?>">90 Days</a>
                    <a href="index.php?route=admin/analytics&days=all" class="day-pill-btn <?php
echo $daysFilter === 'all' ? 'active' : ''; ?>">All Time</a>
                </div>
            </div>

            <!-- Custom Date Range Form -->
            <form method="GET" action="index.php" class="custom-range-form">
                <input type="hidden" name="route" value="admin/analytics">
                <input type="hidden" name="days" value="custom">
                <span style="font-size: 0.72rem; font-weight: 700; color: var(--gray-500);"><i class="fa-regular fa-calendar"></i> Custom:</span>
                <input type="date" name="from" value="<?php
echo htmlspecialchars($customFrom); ?>" class="custom-range-input" required title="Start Date">
                <span style="color: var(--gray-400); font-size: 0.75rem;">to</span>
                <input type="date" name="to" value="<?php
echo htmlspecialchars($customTo); ?>" class="custom-range-input" required title="End Date">
                <button type="submit" class="custom-range-btn">
                    <span>Apply</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.68rem;"></i>
                </button>
            </form>
        </div>

        <!-- ═══════ 3. CONVERSION PERFORMANCE ENGINE (4 HIGHLIGHT CARDS) ═══════ -->
        <div class="section-headline animate-fade d1">
            <div>
                <h2><i class="fa-solid fa-arrow-trend-up" style="color:var(--green-600);"></i> Conversion Performance Engine</h2>
                <p>Real-time conversion efficiency from visitors arriving via QR stands to verified 5-star Google review completions.</p>
            </div>
        </div>

        <section class="conversion-grid animate-fade d1">

            <!-- Card 1: Funnel Conversion Rate -->
            <div class="conv-card featured-teal">
                <div>
                    <div class="conv-card-top">
                        <span class="conv-badge badge-teal-subtle"><i class="fa-solid fa-bullseye"></i> Funnel Conversion</span>
                        <div class="conv-icon" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue);"><i class="fa-solid fa-chart-pie"></i></div>
                    </div>
                    <h3><?php
echo ($daysFilter === 'all') ? 'Overall Conversion Rate' : 'Period Conversion Rate'; ?></h3>
                    <div class="conv-value text-teal"><?php
echo $periodConversionRate; ?>%</div>
                </div>
                <div class="conv-footer">
                    <span><?php
echo number_format($periodReviewsConverted); ?> reviews / <?php
echo number_format($periodTraffic); ?> traffic</span>
                    <span class="trend-pill <?php
echo ($periodConversionGrowth >= 0) ? 'trend-up' : 'trend-down'; ?>">
                        <i class="fa-solid <?php
echo ($periodConversionGrowth >= 0) ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                        <?php
echo abs($periodConversionGrowth); ?>% vs Prior
                    </span>
                </div>
            </div>

            <!-- Card 2: Weekly Conversions -->
            <div class="conv-card featured-green">
                <div>
                    <div class="conv-card-top">
                        <span class="conv-badge badge-green-subtle"><i class="fa-solid fa-calendar-week"></i> 7-Day Window</span>
                        <div class="conv-icon" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue);"><i class="fa-solid fa-bolt"></i></div>
                    </div>
                    <h3>Weekly Conversions</h3>
                    <div class="conv-value text-green"><?php
echo number_format($weeklyReviewsConverted); ?></div>
                </div>
                <div class="conv-footer">
                    <span><?php
echo $weeklyConversionRate; ?>% weekly rate (<?php
echo number_format($weeklyTrafficBaseline); ?> traffic)</span>
                    <span class="trend-pill <?php
echo ($weeklyConversionGrowth >= 0) ? 'trend-up' : 'trend-down'; ?>">
                        <i class="fa-solid <?php
echo ($weeklyConversionGrowth >= 0) ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                        <?php
echo abs($weeklyConversionGrowth); ?>% WoW
                    </span>
                </div>
            </div>

            <!-- Card 3: Monthly Conversions -->
            <div class="conv-card featured-blue">
                <div>
                    <div class="conv-card-top">
                        <span class="conv-badge badge-blue-subtle"><i class="fa-solid fa-calendar-days"></i> 30-Day Window</span>
                        <div class="conv-icon" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue);"><i class="fa-solid fa-arrow-trend-up"></i></div>
                    </div>
                    <h3>Monthly Conversions</h3>
                    <div class="conv-value text-blue"><?php
echo number_format($monthlyReviewsConverted); ?></div>
                </div>
                <div class="conv-footer">
                    <span><?php
echo $monthlyConversionRate; ?>% monthly rate (<?php
echo number_format($monthlyTrafficBaseline); ?> traffic)</span>
                    <span class="trend-pill <?php
echo ($monthlyConversionGrowth >= 0) ? 'trend-up' : 'trend-down'; ?>">
                        <i class="fa-solid <?php
echo ($monthlyConversionGrowth >= 0) ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                        <?php
echo abs($monthlyConversionGrowth); ?>% MoM
                    </span>
                </div>
            </div>

            <!-- Card 4: Paid Customer Conversion (Trial-to-Paid) -->
            <div class="conv-card featured-amber">
                <div>
                    <div class="conv-card-top">
                        <span class="conv-badge badge-amber-subtle"><i class="fa-solid fa-crown"></i> Customer Conversion</span>
                        <div class="conv-icon" style="background:#FFFBEB; color:#B45309;"><i class="fa-solid fa-user-check"></i></div>
                    </div>
                    <h3>Paid Customer Conversion</h3>
                    <div class="conv-value text-amber"><?php
echo $customerConversionRate; ?>%</div>
                </div>
                <div class="conv-footer">
                    <span><?php
echo number_format($totalPaidUsers); ?> of <?php
echo number_format($totalCustomers); ?> customers paid</span>
                    <span class="trend-pill trend-up"><i class="fa-solid fa-check-double"></i> <?php
echo number_format($activePaidUsers); ?> Active</span>
                </div>
            </div>

        </section>

        <!-- ═══════ 4. PLATFORM VOLUME & REPUTATION METRICS (8 TILES) ═══════ -->
        <div class="section-headline animate-fade d1">
            <div>
                <h2><i class="fa-solid fa-layer-group" style="color:var(--rx-deep-blue);"></i> Platform Volume &amp; Core Metrics</h2>
                <p>Audience scale, physical QR engagement, funnel visits, and subscription health.</p>
            </div>
        </div>

        <section class="metrics-grid-8 animate-fade d1">

            <!-- 1. Total Customers -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">Total Customers</p>
                    <p class="tile-val"><?php
echo number_format($totalCustomers); ?></p>
                    <p class="tile-sub"><?php
echo number_format($activeUsers); ?> active &middot; <?php
echo number_format($expiredCount); ?> expired</p>
                </div>
            </div>

            <!-- 2. Paid Customers -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">Paid Customers</p>
                    <p class="tile-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($totalPaidUsers); ?></p>
                    <p class="tile-sub"><?php
echo number_format($activePaidUsers); ?> currently active subscriptions</p>
                </div>
            </div>

            <!-- 3. New Customers (In Period) -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">New Customers</p>
                    <p class="tile-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($periodNewCustomers); ?></p>
                    <p class="tile-sub">Joined in <?php
echo htmlspecialchars($filterLabel); ?></p>
                </div>
            </div>

            <!-- 4. Business Locations -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: #FFFBEB; color: #D97706;">
                    <i class="fa-solid fa-store"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">Business Outlets</p>
                    <p class="tile-val"><?php
echo number_format($totalBusinesses); ?></p>
                    <p class="tile-sub"><?php
echo number_format($activeBusinesses); ?> active outlets</p>
                </div>
            </div>

            <!-- 5. Total QR Scans (In Period) -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: #FFF7ED; color: #EA580C;">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">QR Scans</p>
                    <p class="tile-val"><?php
echo number_format($periodQRScans); ?></p>
                    <p class="tile-sub"><?php
echo number_format($totalQRScans); ?> lifetime scans</p>
                </div>
            </div>

            <!-- 6. Funnel Visits (In Period) -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-arrow-pointer"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">Funnel Visits</p>
                    <p class="tile-val"><?php
echo number_format($periodVisits); ?></p>
                    <p class="tile-sub"><?php
echo number_format($totalFunnelVisits); ?> lifetime visits</p>
                </div>
            </div>

            <!-- 7. AI Drafts Generated -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">AI Drafts Generated</p>
                    <p class="tile-val"><?php
echo number_format($periodDrafts); ?></p>
                    <p class="tile-sub"><?php
echo number_format($totalReviewsGenerated); ?> lifetime drafts</p>
                </div>
            </div>

            <!-- 8. Revenue & MRR -->
            <div class="metric-tile">
                <div class="tile-icon" style="background: var(--rx-ice-blue); color: var(--rx-deep-blue);">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
                <div class="tile-body">
                    <p class="tile-label">Estimated MRR</p>
                    <p class="tile-val" style="color: var(--rx-deep-blue);">₹<?php
echo number_format($estimatedMRR); ?></p>
                    <p class="tile-sub">₹<?php
echo number_format($periodRevenue); ?> in period &middot; ₹<?php
echo number_format($totalRevenue); ?> total</p>
                </div>
            </div>

        </section>

        <!-- ═══════ 5. REPUTATION SHIELD REPORT ═══════ -->
        <div class="shield-banner-card animate-fade d2">
            <div class="shield-banner-info">
                <h3>
                    <i class="fa-solid fa-shield-halved"></i>
                    Reputation Shield Protection
                </h3>
                <p>Reviqx AI automatically guides happy 4-5★ ratings directly to Google Business profiles, while silently intercepting sub-4★ customer feedback privately to protect your clients' Google ranking and reputation.</p>
            </div>
            <div class="shield-stat-box">
                <div class="shield-stat-val"><?php
echo number_format(max($totalReviewsCreated, $totalRedirects)); ?></div>
                <div class="shield-stat-lbl">Positive Pushed to Google</div>
            </div>
            <div class="shield-stat-box">
                <div class="shield-stat-val"><?php
echo number_format($negativeInterceptedCount); ?></div>
                <div class="shield-stat-lbl">Negative Shielded Privately</div>
            </div>
        </div>

        <!-- ═══════ 6. 5-STAGE CONVERSION PIPELINE FUNNEL ═══════ -->
        <div class="section-card animate-fade d2">
            <div class="section-card-header">
                <div>
                    <h3>
                        <i class="fa-solid fa-filter" style="color:var(--rx-deep-blue);"></i>
                        Customer Journey &amp; Conversion Pipeline (Lifetime)
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--gray-500); margin-top: 2px;">Step-by-step conversion drop-off analysis from initial customer scan to Google Review completion.</p>
                </div>
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--rx-deep-blue); background: var(--rx-ice-blue); border: 1px solid var(--rx-ice-blue); padding: 0.35rem 0.85rem; border-radius: var(--radius-full);">
                    Total Platform Interactions: <strong><?php
echo number_format($totalFunnelVisits + $totalReviewsGenerated + $totalReviewsCreated + $totalRedirects + $feedbacksCount); ?></strong>
                </div>
            </div>

            <div class="funnel-steps-row">
                <!-- Step 1: Visits -->
                <div class="funnel-step-item">
                    <div class="funnel-step-header">
                        <span class="funnel-step-num">STAGE 01</span>
                        <span class="funnel-step-tag tag-blue">Traffic</span>
                    </div>
                    <div class="funnel-step-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($totalFunnelVisits); ?></div>
                    <div class="funnel-step-name">Landing Visits</div>
                    <div class="funnel-step-meta">Total customer arrivals via QR standees and direct links</div>
                    <div class="funnel-step-bar-bg"><div class="funnel-step-bar-fill" style="width: <?php
echo ($totalFunnelVisits > 0) ? '100' : '0'; ?>%; background: #3B82F6;"></div></div>
                    <div class="funnel-step-rate">100% baseline</div>
                </div>

                <!-- Step 2: AI Drafts -->
                <div class="funnel-step-item">
                    <div class="funnel-step-header">
                        <span class="funnel-step-num">STAGE 02</span>
                        <span class="funnel-step-tag tag-teal">Drafted</span>
                    </div>
                    <div class="funnel-step-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($totalReviewsGenerated); ?></div>
                    <div class="funnel-step-name">AI Review Drafts</div>
                    <div class="funnel-step-meta">Reviews drafted dynamically by the AI prompt wizard</div>
                    <?php
$draftRate = ($totalFunnelVisits > 0) ? min(100, round(($totalReviewsGenerated / $totalFunnelVisits) * 100, 1)) : 0; ?>
                    <div class="funnel-step-bar-bg"><div class="funnel-step-bar-fill" style="width: <?php
echo ($totalReviewsGenerated > 0) ? max(4, $draftRate) : 0; ?>%; background: #0D9488;"></div></div>
                    <div class="funnel-step-rate"><?php
echo $draftRate; ?>% of visits</div>
                </div>

                <!-- Step 3: Reviews Selected -->
                <div class="funnel-step-item">
                    <div class="funnel-step-header">
                        <span class="funnel-step-num">STAGE 03</span>
                        <span class="funnel-step-tag tag-green">Selected</span>
                    </div>
                    <div class="funnel-step-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($totalReviewsCreated); ?></div>
                    <div class="funnel-step-name">Reviews Converted</div>
                    <div class="funnel-step-meta">Reviews approved &amp; copied to customer clipboard</div>
                    <?php
$selectRate = ($totalReviewsGenerated > 0) ? min(100, round(($totalReviewsCreated / $totalReviewsGenerated) * 100, 1)) : 0; ?>
                    <div class="funnel-step-bar-bg"><div class="funnel-step-bar-fill" style="width: <?php
echo ($totalReviewsCreated > 0) ? max(4, $selectRate) : 0; ?>%; background: #16A34A;"></div></div>
                    <div class="funnel-step-rate"><?php
echo $selectRate; ?>% of AI drafts</div>
                </div>

                <!-- Step 4: Google Redirects -->
                <div class="funnel-step-item">
                    <div class="funnel-step-header">
                        <span class="funnel-step-num">STAGE 04</span>
                        <span class="funnel-step-tag tag-emerald">Published</span>
                    </div>
                    <div class="funnel-step-val" style="color: var(--rx-deep-blue);"><?php
echo number_format($totalRedirects); ?></div>
                    <div class="funnel-step-name">Google Redirects</div>
                    <div class="funnel-step-meta">Customers transferred straight to client's Google Review URL</div>
                    <?php
$redirRate = ($totalFunnelVisits > 0) ? min(100, round(($totalRedirects / $totalFunnelVisits) * 100, 1)) : 0; ?>
                    <div class="funnel-step-bar-bg"><div class="funnel-step-bar-fill" style="width: <?php
echo ($totalRedirects > 0) ? max(4, $redirRate) : 0; ?>%; background: #059669;"></div></div>
                    <div class="funnel-step-rate"><?php
echo $redirRate; ?>% of visits</div>
                </div>

                <!-- Step 5: Private Feedback -->
                <div class="funnel-step-item">
                    <div class="funnel-step-header">
                        <span class="funnel-step-num">STAGE 05</span>
                        <span class="funnel-step-tag tag-amber">Shielded</span>
                    </div>
                    <div class="funnel-step-val" style="color: #B45309;"><?php
echo number_format($feedbacksCount); ?></div>
                    <div class="funnel-step-name">Private Feedback</div>
                    <div class="funnel-step-meta">Unhappy 1-3★ experiences caught internally before Google</div>
                    <?php
$fbRate = ($totalFunnelVisits > 0) ? min(100, round(($feedbacksCount / $totalFunnelVisits) * 100, 1)) : 0; ?>
                    <div class="funnel-step-bar-bg"><div class="funnel-step-bar-fill" style="width: <?php
echo ($feedbacksCount > 0) ? max(4, $fbRate) : 0; ?>%; background: #F59E0B;"></div></div>
                    <div class="funnel-step-rate"><?php
echo $fbRate; ?>% of visits</div>
                </div>
            </div>
        </div>

        <!-- ═══════ 7. INTERACTIVE CHARTS ═══════ -->
        <div class="charts-row-2 animate-fade d2">

            <!-- Chart 1: Day-Wise Velocity Trend -->
            <div class="section-card">
                <div class="section-card-header">
                    <div>
                        <h3><i class="fa-solid fa-chart-area" style="color:var(--rx-deep-blue);"></i> Telemetry &amp; Conversion Velocity</h3>
                        <p style="font-size: 0.76rem; color: var(--gray-500); margin-top: 2px;">Daily trend of funnel visits, QR scans, and reviews converted for <strong><?php
echo htmlspecialchars($filterLabel); ?></strong>.</p>
                    </div>
                    <span style="font-size: 0.72rem; color: var(--gray-500); font-weight: 600;"><i class="fa-regular fa-calendar"></i> <?php
echo htmlspecialchars($filterLabel); ?></span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="growthChart"></canvas>
                </div>
            </div>

            <!-- Chart 2: 8-Week Conversions Trend Bar Chart -->
            <div class="section-card">
                <div class="section-card-header">
                    <div>
                        <h3><i class="fa-solid fa-chart-column" style="color:var(--rx-deep-blue);"></i> Weekly Conversions (8 Weeks)</h3>
                        <p style="font-size: 0.76rem; color: var(--gray-500); margin-top: 2px;">Weekly completed reviews converted and conversion rate velocity.</p>
                    </div>
                    <span style="font-size: 0.72rem; color: var(--rx-deep-blue); font-weight: 700; background: var(--rx-ice-blue); padding: 0.2rem 0.6rem; border-radius: 999px;">Weekly Telemetry</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="weeklyConversionChart"></canvas>
                </div>
            </div>

        </div>

        <div class="charts-row-2 animate-fade d2">

            <!-- Chart 3: Customer Subscription Distribution -->
            <div class="section-card">
                <div class="section-card-header">
                    <div>
                        <h3><i class="fa-solid fa-pie-chart" style="color:var(--rx-deep-blue);"></i> Customer Subscription Distribution</h3>
                        <p style="font-size: 0.76rem; color: var(--gray-500); margin-top: 2px;">Active customer accounts across all standard, pro, and trial tiers.</p>
                    </div>
                    <span style="font-size: 0.72rem; color: var(--gray-500); font-weight: 600;"><?php
echo number_format($totalCustomers); ?> Total</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="planChart"></canvas>
                </div>
            </div>

            <!-- Chart 4: Rating Breakdown & Sentiment Distribution -->
            <div class="section-card">
                <div class="section-card-header">
                    <div>
                        <h3><i class="fa-solid fa-star-half-stroke" style="color:#F59E0B;"></i> Feedback Rating Distribution</h3>
                        <p style="font-size: 0.76rem; color: var(--gray-500); margin-top: 2px;">Customer ratings: 5-star &amp; 4-star vs shielded sub-4 private feedback.</p>
                    </div>
                    <span style="font-size: 0.72rem; color: #B45309; font-weight: 700; background: #FEF3C7; padding: 0.2rem 0.6rem; border-radius: 999px;">Shield Telemetry</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="ratingChart"></canvas>
                </div>
            </div>

        </div>

        <!-- ═══════ 9. INDIVIDUAL CUSTOMERS PERFORMANCE TABLE (WITH PAGINATION) ═══════ -->
        <div class="section-card animate-fade d3">
            <div class="section-card-header">
                <div>
                    <h3>
                        <i class="fa-solid fa-users-gear" style="color:var(--rx-deep-blue);"></i>
                        Individual Business Customers Performance
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--gray-500); margin-top: 2px;">Single business accounts across 1 Month, 3 Months, Yearly, Pro, and Trial plans.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <input type="text" id="search-individuals" class="table-search-input" placeholder="Search customer accounts..." onkeyup="filterTableWithPagination('table-individuals', this.value, 'pag-individuals')">
                    <span class="count-pill"><?php
echo count($individualsReport); ?> Customers</span>
                </div>
            </div>

            <div class="table-wrapper">
                <table id="table-individuals">
                    <thead>
                        <tr>
                            <th>Customer Account</th>
                            <th>Active Plan</th>
                            <th style="text-align:right;">Locations</th>
                            <th style="text-align:right;">QR Scans</th>
                            <th style="text-align:right;">Visits</th>
                            <th style="text-align:right;">AI Drafts</th>
                            <th style="text-align:right;">Reviews Converted</th>
                            <th style="text-align:right;">Conv. Rate</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if (empty($individualsReport)): ?>
                            <tr class="empty-row">
                                <td colspan="9">
                                    <div class="empty-state">No individual business customers registered yet.</div>
                                </td>
                            </tr>
                        <?php
else: ?>
                            <?php
foreach ($individualsReport as $ind): ?>
                                <?php
$indTraffic = max($ind['visits'], $ind['qr_scans']); $indConvRate = ($indTraffic > 0) ? min(100, round(($ind['reviews'] / $indTraffic) * 100, 1)) : 0; ?>
                                <tr onclick="window.location.href='index.php?route=admin/user-detail&id=<?php
echo $ind['id']; ?>'" style="cursor: pointer;">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                                            <div class="avatar-sm"><?php
echo strtoupper(substr($ind['name'], 0, 1)); ?></div>
                                            <div>
                                                <strong style="font-weight: 700; color: var(--gray-900);"><?php
echo htmlspecialchars($ind['name']); ?></strong>
                                                <div style="font-size: 0.72rem; color: var(--gray-400);"><?php
echo htmlspecialchars($ind['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info"><?php
echo htmlspecialchars($ind['payment_plan']); ?></span></td>
                                    <td class="cell-num" style="color: var(--gray-700);"><?php
echo number_format($ind['biz_count']); ?></td>
                                    <td class="cell-num" style="color: #D97706;"><?php
echo number_format($ind['qr_scans']); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo number_format($ind['visits']); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo number_format($ind['drafts']); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo number_format($ind['reviews']); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo $indConvRate; ?>%</td>
                                    <td>
                                        <span class="badge <?php
echo ($ind['status'] === 'active') ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php
echo htmlspecialchars(ucfirst($ind['status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php
endforeach; ?>
                        <?php
endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar for Individuals -->
            <div class="pagination-container" id="pag-individuals">
                <div class="pagination-left">
                    <span id="info-individuals">Showing entries</span>
                    <label style="display: inline-flex; align-items: center; gap: 4px;">
                        <span>Show:</span>
                        <select class="page-size-select" onchange="changePageSize('table-individuals', this.value, 'pag-individuals')">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </label>
                </div>
                <div class="pagination-controls" id="btns-individuals"></div>
            </div>
        </div>

        <!-- ═══════ 10. TOP PERFORMING LOCATIONS TABLE (WITH PAGINATION) ═══════ -->
        <div class="section-card animate-fade d3" style="margin-bottom: 1rem;">
            <div class="section-card-header">
                <div>
                    <h3>
                        <i class="fa-solid fa-trophy" style="color:#F59E0B;"></i>
                        Top Performing Business Locations
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--gray-500); margin-top: 2px;">Locations ranked by customer review conversions and customer scan traffic.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <input type="text" id="search-businesses" class="table-search-input" placeholder="Search locations..." onkeyup="filterTableWithPagination('table-businesses', this.value, 'pag-businesses')">
                    <span class="count-pill"><?php
echo count($businessReport); ?> Locations</span>
                </div>
            </div>

            <div class="table-wrapper">
                <table id="table-businesses">
                    <thead>
                        <tr>
                            <th>Business / Outlet Name</th>
                            <th>Account Owner</th>
                            <th style="text-align:right;">QR Scans</th>
                            <th style="text-align:right;">Visits</th>
                            <th style="text-align:right;">Reviews Converted</th>
                            <th style="text-align:right;">Location Conv. Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if (empty($businessReport)): ?>
                            <tr class="empty-row">
                                <td colspan="6">
                                    <div class="empty-state">No location data recorded yet.</div>
                                </td>
                            </tr>
                        <?php
else: ?>
                            <?php
foreach ($businessReport as $biz): ?>
                                <?php
$bizTraffic = max((int)($biz['visits'] ?? 0), (int)($biz['scans'] ?? 0)); $bizConvRate = ($bizTraffic > 0) ? min(100, round(($biz['reviews'] / $bizTraffic) * 100, 1)) : 0; ?>
                                <tr onclick="window.location.href='index.php?route=admin/business-detail&place_id=<?php
echo $biz['place_id']; ?>'" style="cursor: pointer;">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                                            <div class="avatar-sm amber"><?php
echo strtoupper(substr($biz['business_name'] ?? 'B', 0, 1)); ?></div>
                                            <div>
                                                <strong style="font-weight: 700; color: var(--gray-900);"><?php
echo htmlspecialchars($biz['business_name'] ?? 'Unknown'); ?></strong>
                                                <div style="font-size: 0.72rem; color: var(--gray-400); font-family: monospace;"><?php
echo htmlspecialchars($biz['place_id'] ?? ''); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--gray-900);"><?php
echo htmlspecialchars($biz['owner_name'] ?? 'N/A'); ?></div>
                                        <div style="font-size: 0.72rem; color: var(--gray-400);"><?php
echo htmlspecialchars($biz['owner_email'] ?? ''); ?></div>
                                    </td>
                                    <td class="cell-num" style="color: #D97706;"><?php
echo number_format($biz['scans'] ?? 0); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo number_format($biz['visits'] ?? 0); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo number_format($biz['reviews'] ?? 0); ?></td>
                                    <td class="cell-num" style="color: var(--rx-deep-blue);"><?php
echo $bizConvRate; ?>%</td>
                                </tr>
                            <?php
endforeach; ?>
                        <?php
endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar for Businesses -->
            <div class="pagination-container" id="pag-businesses">
                <div class="pagination-left">
                    <span id="info-businesses">Showing entries</span>
                    <label style="display: inline-flex; align-items: center; gap: 4px;">
                        <span>Show:</span>
                        <select class="page-size-select" onchange="changePageSize('table-businesses', this.value, 'pag-businesses')">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </label>
                </div>
                <div class="pagination-controls" id="btns-businesses"></div>
            </div>
        </div>

    </main>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    boxWidth: 10,
                    boxHeight: 3,
                    usePointStyle: true,
                    font: { family: 'IBM Plex Sans', size: 11, weight: '600' },
                    padding: 14
                }
            },
            tooltip: {
                backgroundColor: '#0F172A',
                titleFont: { family: 'IBM Plex Sans', size: 12, weight: '700' },
                bodyFont: { family: 'IBM Plex Sans', size: 11 },
                padding: 10,
                cornerRadius: 8
            }
        },
        scales: {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: { font: { family: 'IBM Plex Sans', size: 11 }, color: '#94A3B8' }
            },
            y: {
                grid: { color: '#F1F5F9' },
                border: { display: false },
                beginAtZero: true,
                ticks: { precision: 0, font: { family: 'IBM Plex Sans', size: 11 }, color: '#94A3B8' }
            }
        }
    };

    // 1. Day-Wise Velocity Trend Chart
    const growthCtx = document.getElementById('growthChart');
    if (growthCtx) {
        new Chart(growthCtx, {
            type: 'line',
            data: {
                labels: <?php
echo json_encode($dailyTimelineLabels); ?>,
                datasets: [
                    {
                        label: 'Funnel Visits',
                        data: <?php
echo json_encode($dailyTimelineVisits); ?>,
                        borderColor: '#3B82F6',
                        backgroundColor: 'rgba(59, 130, 246, 0.08)',
                        borderWidth: 2.4,
                        fill: true,
                        tension: 0.35
                    },
                    {
                        label: 'QR Scans',
                        data: <?php
echo json_encode($dailyTimelineScans); ?>,
                        borderColor: '#F59E0B',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.35
                    },
                    {
                        label: 'Reviews Converted',
                        data: <?php
echo json_encode($dailyTimelineReviews); ?>,
                        borderColor: '#16A34A',
                        backgroundColor: 'rgba(22, 163, 74, 0.08)',
                        borderWidth: 2.4,
                        fill: true,
                        tension: 0.35
                    }
                ]
            },
            options: chartDefaults
        });
    }

    // 2. Weekly Conversions (8 Weeks Velocity Bar/Line)
    const weeklyCtx = document.getElementById('weeklyConversionChart');
    if (weeklyCtx) {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: <?php
echo json_encode($weeklyChartLabels); ?>,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Reviews Converted',
                        data: <?php
echo json_encode($weeklyChartReviews); ?>,
                        backgroundColor: '#16A34A',
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        type: 'line',
                        label: 'Conversion Rate %',
                        data: <?php
echo json_encode($weeklyChartRates); ?>,
                        borderColor: '#0D9488',
                        backgroundColor: '#0D9488',
                        borderWidth: 2.4,
                        pointRadius: 4,
                        tension: 0.3,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: chartDefaults.plugins,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'IBM Plex Sans', size: 10 }, color: '#94A3B8' }
                    },
                    y: {
                        grid: { color: '#F1F5F9' },
                        beginAtZero: true,
                        ticks: { precision: 0, font: { family: 'IBM Plex Sans', size: 10 }, color: '#94A3B8' }
                    },
                    y1: {
                        position: 'right',
                        grid: { display: false },
                        beginAtZero: true,
                        ticks: {
                            callback: function(v) { return v + '%'; },
                            font: { family: 'IBM Plex Sans', size: 10 },
                            color: '#0D9488'
                        }
                    }
                }
            }
        });
    }

    // 3. Customer Subscription & Tier Distribution Chart
    const planCtx = document.getElementById('planChart');
    if (planCtx) {
        new Chart(planCtx, {
            type: 'doughnut',
            data: {
                labels: [
                    'No paid plan',
                    'Starter Monthly',
                    '3-Month Plans',
                    'Yearly Plans',
                    'Pro Autopilot',
                    'Expired / Inactive'
                ],
                datasets: [{
                    data: [
                        <?php
echo $freeTrialCount; ?>,
                        <?php
echo $starterCount; ?>,
                        <?php
echo $standardQuarterlyCount + $proQuarterlyCount; ?>,
                        <?php
echo $individualCount; ?>,
                        <?php
echo $proMonthlyCount + $proYearlyCount; ?>,
                        <?php
echo $expiredCount; ?>
                    ],
                    backgroundColor: [
                        '#F59E0B',
                        '#3B82F6',
                        '#10B981',
                        '#16A34A',
                        '#0D9488',
                        '#EF4444'
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            boxWidth: 12,
                            font: { family: 'IBM Plex Sans', size: 11, weight: '600' },
                            padding: 10
                        }
                    }
                },
                cutout: '66%'
            }
        });
    }

    // 4. Rating & Sentiment Distribution Chart
    const ratingCtx = document.getElementById('ratingChart');
    if (ratingCtx) {
        new Chart(ratingCtx, {
            type: 'bar',
            data: {
                labels: ['5 Stars', '4 Stars', '3 Stars', '2 Stars', '1 Star'],
                datasets: [{
                    label: 'Feedback / Reviews Count',
                    data: [
                        <?php
echo (int)($ratingCounts[5] ?? 0); ?>,
                        <?php
echo (int)($ratingCounts[4] ?? 0); ?>,
                        <?php
echo (int)($ratingCounts[3] ?? 0); ?>,
                        <?php
echo (int)($ratingCounts[2] ?? 0); ?>,
                        <?php
echo (int)($ratingCounts[1] ?? 0); ?>
                    ],
                    backgroundColor: [
                        '#16A34A',
                        '#22C55E',
                        '#F59E0B',
                        '#F97316',
                        '#EF4444'
                    ],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: chartDefaults.plugins.tooltip
                },
                scales: {
                    x: {
                        grid: { color: '#F1F5F9' },
                        beginAtZero: true,
                        ticks: { precision: 0, font: { family: 'IBM Plex Sans', size: 10 }, color: '#94A3B8' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { family: 'IBM Plex Sans', size: 11, weight: '700' }, color: '#475569' }
                    }
                }
            }
        });
    }

    // ══════════════════════════════════════════════════════════════════════
    // 5. CLIENT-SIDE PAGINATION INITIALIZATION
    // ══════════════════════════════════════════════════════════════════════
    initPagination('table-individuals', 'pag-individuals');
    initPagination('table-businesses', 'pag-businesses');
});

// State store for tables pagination
const tableState = {};

function initPagination(tableId, pagId, pageSize = 10) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));

    tableState[tableId] = {
        tableId: tableId,
        pagId: pagId,
        allRows: rows,
        filteredRows: rows,
        pageSize: pageSize,
        currentPage: 1
    };

    renderTablePagination(tableId);
}

function renderTablePagination(tableId) {
    const state = tableState[tableId];
    if (!state) return;

    const totalRows = state.filteredRows.length;
    const totalPages = Math.max(1, Math.ceil(totalRows / state.pageSize));
    if (state.currentPage > totalPages) state.currentPage = totalPages;

    const startIdx = (state.currentPage - 1) * state.pageSize;
    const endIdx = startIdx + state.pageSize;

    // First hide all rows
    state.allRows.forEach(row => { row.style.display = 'none'; });

    // Show only the page slice of filtered rows
    state.filteredRows.forEach((row, idx) => {
        if (idx >= startIdx && idx < endIdx) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });

    // Update entries info text
    const infoId = state.pagId.replace('pag-', 'info-');
    const infoEl = document.getElementById(infoId);
    if (infoEl) {
        if (totalRows === 0) {
            infoEl.textContent = 'Showing 0 to 0 of 0 entries';
        } else {
            const displayStart = startIdx + 1;
            const displayEnd = Math.min(totalRows, endIdx);
            infoEl.textContent = `Showing ${displayStart} to ${displayEnd} of ${totalRows} entries`;
        }
    }

    // Render page controls
    const btnsId = state.pagId.replace('pag-', 'btns-');
    const btnsEl = document.getElementById(btnsId);
    if (!btnsEl) return;

    btnsEl.innerHTML = '';

    // Prev Button
    const prevBtn = document.createElement('button');
    prevBtn.className = 'page-btn' + (state.currentPage === 1 ? ' disabled' : '');
    prevBtn.innerHTML = '&laquo; Prev';
    prevBtn.onclick = () => { if (state.currentPage > 1) { state.currentPage--; renderTablePagination(tableId); } };
    btnsEl.appendChild(prevBtn);

    // Numbered buttons with ellipsis
    const maxVisiblePages = 5;
    let startP = Math.max(1, state.currentPage - 2);
    let endP = Math.min(totalPages, startP + maxVisiblePages - 1);
    if (endP - startP < maxVisiblePages - 1) {
        startP = Math.max(1, endP - maxVisiblePages + 1);
    }

    if (startP > 1) {
        const p1 = document.createElement('button');
        p1.className = 'page-btn';
        p1.textContent = '1';
        p1.onclick = () => { state.currentPage = 1; renderTablePagination(tableId); };
        btnsEl.appendChild(p1);
        if (startP > 2) {
            const ell = document.createElement('span');
            ell.style.padding = '0 4px';
            ell.style.color = '#94A3B8';
            ell.textContent = '...';
            btnsEl.appendChild(ell);
        }
    }

    for (let p = startP; p <= endP; p++) {
        const btn = document.createElement('button');
        btn.className = 'page-btn' + (p === state.currentPage ? ' active' : '');
        btn.textContent = p;
        btn.onclick = () => { state.currentPage = p; renderTablePagination(tableId); };
        btnsEl.appendChild(btn);
    }

    if (endP < totalPages) {
        if (endP < totalPages - 1) {
            const ell = document.createElement('span');
            ell.style.padding = '0 4px';
            ell.style.color = '#94A3B8';
            ell.textContent = '...';
            btnsEl.appendChild(ell);
        }
        const pEnd = document.createElement('button');
        pEnd.className = 'page-btn';
        pEnd.textContent = totalPages;
        pEnd.onclick = () => { state.currentPage = totalPages; renderTablePagination(tableId); };
        btnsEl.appendChild(pEnd);
    }

    // Next Button
    const nextBtn = document.createElement('button');
    nextBtn.className = 'page-btn' + (state.currentPage === totalPages ? ' disabled' : '');
    nextBtn.innerHTML = 'Next &raquo;';
    nextBtn.onclick = () => { if (state.currentPage < totalPages) { state.currentPage++; renderTablePagination(tableId); } };
    btnsEl.appendChild(nextBtn);
}

function changePageSize(tableId, newSize, pagId) {
    if (tableState[tableId]) {
        tableState[tableId].pageSize = parseInt(newSize, 10) || 10;
        tableState[tableId].currentPage = 1;
        renderTablePagination(tableId);
    }
}

function filterTableWithPagination(tableId, query, pagId) {
    const state = tableState[tableId];
    if (!state) return;

    const q = query.toLowerCase().trim();
    if (q === '') {
        state.filteredRows = state.allRows;
    } else {
        state.filteredRows = state.allRows.filter(row => {
            return row.textContent.toLowerCase().indexOf(q) > -1;
        });
    }

    state.currentPage = 1;
    renderTablePagination(tableId);
}
</script>
</body>
</html>
