<?php
/**
 * dashboard.php
 * Administrative dashboard platform overview.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$planYearlyName = $db->getAppSetting('plan_yearly_name', 'Yearly Plan');

// Handle toggle user status from dashboard if requested
if (isset($_GET['toggle_user']) && isset($_GET['status'])) {
    $targetId = (int)$_GET['toggle_user'];
    $currentStatus = trim($_GET['status']);
    
    if ($targetId !== (int)$_SESSION['user']['id']) {
        $newStatus = ($currentStatus === 'active') ? 'suspended' : 'active';
        $db->updateUserStatus($targetId, $newStatus);
    }
    redirect('/?route=admin/dashboard');
}
// Fetch platform metrics
$stats = $db->getGlobalMetrics();
$users = $db->getAllUsers();
$businesses = $db->getAllBusinesses();
$feedbacks = $db->getAllFeedback();

// Top KPIs computations
$pdo = $db->getPdo();

$totalUsers = 0;
$activeUsers = 0;
$totalPaidUsers = 0;
$activePaidUsers = 0;
$newUsersThisMonth = 0;
$freeTrialAccounts = 0;
$starterAccounts = 0;
$individualAccounts = 0;
$expiredAccounts = 0;
$now = time();
$currentMonthStr = date('Y-m');

$userMap = [];
foreach ($users as $u) {
    if (($u['role'] ?? '') === 'admin') continue;
    $userMap[$u['id']] = $u;
    $totalUsers++;
    
    $plan = strtolower(trim($u['payment_plan'] ?? 'Free Trial'));
    $status = strtolower(trim($u['status'] ?? 'active'));
    $planStatus = strtolower(trim($u['plan_status'] ?? 'active'));
    $expiresAt = !empty($u['plan_expires_at']) ? strtotime($u['plan_expires_at']) : null;
    
    // Active Users: Count all active users across free trials and all plans (only non-expired access)
    $isExpired = (in_array($planStatus, ['expired', 'inactive'], true)) 
        || ($status === 'inactive') 
        || ($status === 'suspended') 
        || ($status === 'deleted') 
        || ($expiresAt !== null && $expiresAt < $now);
    
    // Determine if account is on a paid plan
    $isPaidPlan = !in_array($plan, ['unpaid', 'free plan', 'free trial', 'free_trial', 'trial', 'free', '']);
    if ($isPaidPlan) {
        $totalPaidUsers++;
    }

    if ($isExpired) {
        $expiredAccounts++;
    } else {
        $activeUsers++;
        if ($isPaidPlan) {
            $activePaidUsers++;
        }
        
        if (in_array($plan, ['starter', 'monthly plan', 'monthly starter', 'starter plan'])) {
            $starterAccounts++;
        } elseif (in_array($plan, ['individual', 'yearly plan', 'individual plan'])) {
            $individualAccounts++;
        } else {
            $freeTrialAccounts++;
        }
    }
    
    // New Users: Always show the number of users added during the current month
    if (!empty($u['created_at'])) {
        $createdAtTime = strtotime($u['created_at']);
        if ($createdAtTime !== false && date('Y-m', $createdAtTime) === $currentMonthStr) {
            $newUsersThisMonth++;
        }
    }
}

$totalBusinesses = count($businesses);
$activeBusinesses = 0;
foreach ($businesses as $b) {
    $ownerId = $b['owner_id'];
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

if ($pdo) {
    $totalQRScans = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('qr_scan', 'qr_click')")->fetchColumn();
    $totalFunnelVisits = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'click'")->fetchColumn();
    $totalReviewsGenerated = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'generate_review'")->fetchColumn();
    $selRevCount = (int)$pdo->query("SELECT COUNT(*) FROM selected_reviews")->fetchColumn();
    $evtRevCount = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('select_review', 'copy_review')")->fetchColumn();
    $totalReviewsCreated = max($selRevCount, $evtRevCount);
} else {
    $totalQRScans = $stats['total_clicks'] ?? 0;
    $totalFunnelVisits = $stats['total_clicks'] ?? 0;
    $totalReviewsGenerated = 0;
    $totalReviewsCreated = 0;
}

// User acquisition sources calculations
$discoveryCounts = [];
foreach ($businesses as $b) {
    $src = trim($b['discovery_source'] ?? 'Other');
    if (empty($src)) $src = 'Other';
    // Normalize casing for display
    $src = ucwords(strtolower($src));
    $discoveryCounts[$src] = ($discoveryCounts[$src] ?? 0) + 1;
}
arsort($discoveryCounts);
$totalDiscovery = array_sum($discoveryCounts);

// Slice data for recent dashboard views
$recentUsers = array_slice($users, 0, 5);
$recentBusinesses = array_slice($businesses, 0, 5);
$recentFeedbacks = array_slice($feedbacks, 0, 5);



$systemLogs = $db->getRecentDebugLogs(6);

// Financial & Earnings Platform Metrics
$totalRevenue = 0.0;
$monthlyRevenue = 0.0;
$pendingAmount = 0.0;
$completedTransactionsCount = 0;
$pendingTransactionsCount = 0;
$recentTransactions = [];

if ($pdo) {
    try {
        $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed'")->fetchColumn();
        $monthlyRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn();
        $pendingAmount = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'pending'")->fetchColumn();
        $completedTransactionsCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'completed'")->fetchColumn();
        $pendingTransactionsCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
        
        $stmt = $pdo->query("SELECT p.*, u.name as user_name, u.email as user_email FROM payments p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.id DESC LIMIT 8");
        $recentTransactions = $stmt->fetchAll();
    } catch (Exception $e) {
        // Fallback gracefully
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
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
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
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
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
            --radius-xl: 20px;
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
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-banner-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* ── Metrics Grid ── */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1100px) { .metrics-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px)  { .metrics-grid { grid-template-columns: 1fr; } }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-1px);
        }

        /* ── Metric Card ── */
        .metric-card {
            position: relative;
            overflow: hidden;
        }

        .metric-card .icon-box {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .metric-card .metric-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--gray-500);
            margin-bottom: 0.3rem;
        }

        .metric-card .metric-value {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            line-height: 1;
        }

        .metric-card .metric-sub {
            font-size: 0.72rem;
            color: var(--gray-400);
            margin-top: 0.35rem;
        }

        /* Gradient text */
        .metric-value.gradient-text {
            background: var(--green-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .metric-value.gradient-text-blue {
            background: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-steel-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .metric-value.gradient-text-amber {
            background: linear-gradient(135deg, #FBBC05 0%, #F59E0B 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .metric-value.gradient-text-purple {
            background: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-deep-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .metric-value.gradient-text-red {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            color: #dc2626;
        }

        .metric-card.accent-green {
            background: var(--green-gradient);
            border-color: transparent;
            box-shadow: 0 4px 16px rgba(52,168,83,0.2);
        }

        .metric-card.accent-green:hover { box-shadow: var(--shadow-lg); }
        .metric-card.accent-green .icon-box { background: rgba(255,255,255,0.2); }
        .metric-card.accent-green .metric-label { color: rgba(255,255,255,0.8); }
        .metric-card.accent-green .metric-value { color: var(--rx-white); -webkit-text-fill-color: var(--rx-white); background: none; }
        .metric-card.accent-green .metric-sub { color: rgba(255,255,255,0.65); }

        .decorative-circle {
            position: absolute;
            top: -20px;
            right: -20px;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }

        /* ── Dashboard Sections ── */
        .dashboard-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.25rem;
        }

        @media (max-width: 900px) { .dashboard-sections { grid-template-columns: 1fr; } }

        .dashboard-sections-3col {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.25rem;
        }

        @media (max-width: 1024px) { .dashboard-sections-3col { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 768px) { .dashboard-sections-3col { grid-template-columns: 1fr; } }

        /* ── Section Card ── */
        .section-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
        }

        .section-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .section-card-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        .section-card-header a {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--green-500);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            transition: gap 0.15s;
        }

        .section-card-header a:hover { gap: 0.4rem; }

        /* ── Table ── */
        .table-wrapper { overflow-x: auto; flex-grow: 1; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 0.7rem 0.9rem;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.82rem;
        }

        th {
            font-weight: 600;
            color: var(--gray-400);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding-top: 0;
        }

        tbody tr:last-child td { border-bottom: none; }
        tbody tr { transition: background 0.1s ease; }
        tbody tr:hover td { background: var(--gray-50); }

        /* ── Badges ── */
        .badge {
            font-size: 0.65rem;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            display: inline-block;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); }
        .badge-danger  { background: var(--red-100); color: var(--red-600); }
        .badge-info    { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-warning { background: var(--amber-100); color: var(--amber-600); }

        /* ── Avatar ── */
        .avatar-sm {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--rx-white);
            flex-shrink: 0;
        }

        .avatar-sm.amber {
            background: var(--amber-50);
            color: var(--amber-600);
            border-radius: 8px;
        }

        /* ── View Link ── */
        .view-link {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--gray-700);
            text-decoration: none;
            padding: 0.25rem 0.6rem;
            border: 1px solid var(--gray-200);
            border-radius: 6px;
            transition: border-color 0.15s, color 0.15s;
            white-space: nowrap;
        }
        .view-link:hover { border-color: var(--green-500); color: var(--green-500); }

        /* ── Feedback Table ── */
        .feedback-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
        }

        .feedback-card-header {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
        }

        .feedback-card-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
        }

        .feedback-badge {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--amber-600);
            background: var(--amber-100);
            padding: 0.15rem 0.55rem;
            border-radius: var(--radius-full);
        }

        .star-filled { fill: var(--amber-400); stroke: var(--amber-400); }
        .star-empty { fill: var(--gray-200); stroke: var(--gray-200); }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 2rem 1rem;
            color: var(--gray-400);
            font-size: 0.8rem;
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
        .animate-fade.d1 { animation-delay: 0.05s; }
        .animate-fade.d2 { animation-delay: 0.1s; }
        .animate-fade.d3 { animation-delay: 0.15s; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- ═══════ PAGE HEADER BANNER ═══════ -->
        <div class="page-header-banner animate-fade">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                </div>
                <div class="header-banner-info">
                    <h1>Platform Overview</h1>
                    <p class="header-subtitle">General statistics and platform operational metrics.</p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                <span style="width:7px;height:7px;border-radius:50%;background:var(--green-500);display:inline-block;box-shadow:0 0 0 2px rgba(52,168,83,0.2);"></span>
                Live Data
            </div>
        </div>

        <!-- ═══════ METRICS GRID (15 POINTS) ═══════ -->
        <section class="metrics-grid animate-fade d1" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">

            <!-- 1. Total Revenue -->
            <div class="card metric-card accent-green">
                <div class="icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <p class="metric-label">Total Revenue</p>
                <p class="metric-value">₹<?php echo number_format($totalRevenue, 2); ?></p>
                <p class="metric-sub">All-time verified payments</p>
                <div class="decorative-circle"></div>
            </div>

            <!-- 2. This Month Earnings -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--green-50);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </div>
                <p class="metric-label">This Month Earnings</p>
                <p class="metric-value gradient-text">₹<?php echo number_format($monthlyRevenue, 2); ?></p>
                <p class="metric-sub"><?php echo date('F Y'); ?> collections</p>
            </div>

            <!-- 3. Completed Transactions -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--blue-50);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <p class="metric-label">Completed Transactions</p>
                <p class="metric-value gradient-text-blue"><?php echo number_format($completedTransactionsCount); ?></p>
                <p class="metric-sub">Successful paid orders</p>
            </div>

            <!-- 4. Total Users -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--blue-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </div>
                <p class="metric-label">Total Users</p>
                <p class="metric-value gradient-text-blue"><?php echo number_format($totalUsers); ?></p>
                <p class="metric-sub">All platform users</p>
            </div>

            <!-- 5. Paid Users -->
            <div class="card metric-card accent-green">
                <div class="icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                </div>
                <p class="metric-label">Paid Users</p>
                <p class="metric-value"><?php echo number_format($totalPaidUsers); ?></p>
                <p class="metric-sub"><?php echo number_format($activePaidUsers); ?> Active Paid Users</p>
                <div class="decorative-circle"></div>
            </div>

            <!-- 6. New Users -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--green-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                </div>
                <p class="metric-label">New Users</p>
                <p class="metric-value gradient-text"><?php echo number_format($newUsersThisMonth); ?></p>
                <p class="metric-sub">Added in <?php echo date('F Y'); ?></p>
            </div>

            <!-- 7. Total Businesses -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--amber-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-400)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </div>
                <p class="metric-label">Total Businesses</p>
                <p class="metric-value gradient-text-amber"><?php echo number_format($totalBusinesses); ?></p>
                <p class="metric-sub">Locations added</p>
            </div>

            <!-- 8. Active Users -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--green-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <p class="metric-label">Active Users</p>
                <p class="metric-value gradient-text"><?php echo number_format($activeUsers); ?></p>
                <p class="metric-sub">Active accounts across all plans</p>
            </div>

          

            <!-- 10. Funnel Visits -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--blue-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/></svg>
                </div>
                <p class="metric-label">Funnel Visits</p>
                <p class="metric-value gradient-text-blue"><?php echo number_format($totalFunnelVisits); ?></p>
                <p class="metric-sub">Landing clicks traffic</p>
            </div>

            <!-- 11. Reviews Selected -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--green-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                </div>
                <p class="metric-label">Reviews Selected</p>
                <p class="metric-value gradient-text"><?php echo number_format($totalReviewsCreated); ?></p>
                <p class="metric-sub">Customer chosen 5★ reviews</p>
            </div>

            <!-- 12. Accounts without paid plans -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--amber-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-400)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <p class="metric-label">Accounts without paid plans</p>
                <p class="metric-value gradient-text-amber"><?php echo number_format($freeTrialAccounts); ?></p>
                <p class="metric-sub">Active trial subscription profiles</p>
            </div>

            <!-- 13. Starter Plans -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--rx-cloud-white);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </div>
                <p class="metric-label">Starter Plans</p>
                <p class="metric-value gradient-text-purple"><?php echo number_format($starterAccounts); ?></p>
                <p class="metric-sub">Active monthly subscribers</p>
            </div>

            <!-- 14. Individual Accounts -->
            <div class="card metric-card">
                <div class="icon-box" style="background: var(--blue-50);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <p class="metric-label">Individual Accounts</p>
                <p class="metric-value gradient-text-blue"><?php echo number_format($individualAccounts); ?></p>
                <p class="metric-sub">Single business accounts</p>
            </div>


            <!-- 16. Expired Accounts -->
            <div class="card metric-card" style="border: 1.5px solid #ef4444; background: var(--rx-white); box-shadow: 0 2px 10px rgba(239, 68, 68, 0.08);">
                <div class="icon-box" style="background: #fee2e2;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <p class="metric-label" style="color: #b91c1c; font-weight: 800;">Expired Accounts</p>
                <p class="metric-value gradient-text-red" style="font-size: 2.1rem;"><?php echo number_format($expiredAccounts); ?></p>
                <p class="metric-sub" style="color: #ef4444; font-weight: 600;">Exceeded subscription limits</p>
            </div>

        </section>

        <!-- ═══════ RECENT PAYMENT TRANSACTIONS & REVENUE HISTORY ═══════ -->
        <div class="section-card animate-fade d2" style="margin-bottom: 1.5rem;">
            <div class="section-card-header">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--gray-900);">Recent Payment Transactions &amp; Earnings</h3>
                    <p style="font-size: 0.78rem; color: var(--gray-500); margin-top: 2px;">Real-time automated transaction records from WebPress Pay gateway.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <a href="index.php?route=admin/payments" class="view-link" style="font-weight: 700; color: var(--green-700); border-color: var(--green-200); background: var(--green-50);">
                        Manage All Payments &rarr;
                    </a>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>User Email</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>UTR / Ref</th>
                            <th>Transaction Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--gray-300)" stroke-width="1.5" style="display:block;margin:0 auto 0.5rem;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                        No payment transactions recorded yet.
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $tx): ?>
                                <tr>
                                    <td>
                                        <strong style="font-weight: 600; color: var(--gray-900);"><?php echo htmlspecialchars((string)($tx['user_name'] ?? 'User #' . ($tx['user_id'] ?? 0))); ?></strong>
                                    </td>
                                    <td style="color: var(--gray-500); font-size: 0.78rem;">
                                        <?php echo htmlspecialchars((string)($tx['user_email'] ?? '—')); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info" style="font-weight: 700;">
                                            <?php echo htmlspecialchars((string)($tx['plan'] ?? $tx['plan_name'] ?? 'Subscription')); ?>
                                        </span>
                                    </td>
                                    <td style="font-weight: 800; color: var(--gray-900);">
                                        ₹<?php echo number_format((float)($tx['amount'] ?? 0), 2); ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $st = (string)($tx['status'] ?? 'pending');
                                        if ($st === 'completed'): ?>
                                            <span class="badge badge-success">Completed</span>
                                        <?php elseif ($st === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><?php echo htmlspecialchars(ucfirst($st)); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family:monospace; font-size: 0.76rem; color: var(--gray-500);">
                                        <?php echo htmlspecialchars((string)($tx['utr'] ?? '—')); ?>
                                    </td>
                                    <td style="font-size: 0.76rem; color: var(--gray-400);">
                                        <?php echo !empty($tx['created_at']) ? date('M d, Y H:i', strtotime($tx['created_at'])) : '—'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ═══════ RECENT BUSINESS & RECENT USER (ONE ROW, ONE TABLE) ═══════ -->
        <div class="section-card animate-fade d2" style="margin-bottom: 1.5rem;">
            <div class="section-card-header">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--gray-900);">Recent Signups &amp; Businesses</h3>
                    <p style="font-size: 0.78rem; color: var(--gray-500); margin-top: 2px;">Recent User registrations and Recent Business onboardings displayed in one row per entry.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <a href="index.php?route=admin/stores" class="view-link">View All Stores &rarr;</a>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr style="border-bottom: 2px solid var(--gray-200);">
                            <th colspan="3" style="background: var(--blue-50); color: var(--blue-700); font-weight: 800; border-right: 2px solid var(--gray-200); padding-left: 1rem;">RECENT USER</th>
                            <th colspan="3" style="background: var(--green-50); color: var(--green-700); font-weight: 800; padding-left: 1rem;">RECENT BUSINESS</th>
                        </tr>
                        <tr>
                            <th style="padding-left: 1rem;">User Name</th>
                            <th>User Email</th>
                            <th style="border-right: 2px solid var(--gray-200);">User Status</th>
                            <th style="padding-left: 1rem;">Business Name</th>
                            <th>Owner</th>
                            <th>Business Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $maxRecent = max(count($recentUsers), count($recentBusinesses));
                        if ($maxRecent === 0): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">No recent users or businesses found.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $userStatusMap = [];
                            foreach ($users as $u) {
                                $userStatusMap[$u['id']] = $u['status'] ?? 'active';
                            }
                            for ($i = 0; $i < $maxRecent; $i++): 
                                $u = $recentUsers[$i] ?? null;
                                $b = $recentBusinesses[$i] ?? null;
                                $ownerStatus = $b ? ($userStatusMap[$b['owner_id']] ?? 'active') : 'active';
                            ?>
                                <tr>
                                    <!-- Recent User Columns -->
                                    <td style="padding-left: 1rem;">
                                        <?php if ($u): ?>
                                            <a href="index.php?route=admin/user-detail&id=<?php echo $u['id']; ?>" style="display: flex; align-items: center; gap: 0.6rem; text-decoration: none; color: inherit;">
                                                <div class="avatar-sm"><?php echo strtoupper(substr($u['name'], 0, 1)); ?></div>
                                                <strong style="font-weight: 600; color: var(--gray-900);"><?php echo htmlspecialchars($u['name']); ?></strong>
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--gray-300);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--gray-500);">
                                        <?php echo $u ? htmlspecialchars($u['email']) : '<span style="color: var(--gray-300);">&mdash;</span>'; ?>
                                    </td>
                                    <td style="border-right: 2px solid var(--gray-200);">
                                        <?php if ($u): ?>
                                            <?php if (($u['role'] ?? '') === 'admin'): ?>
                                                <span class="badge" style="background: var(--rx-navy); color: var(--rx-white); font-size: 0.65rem; padding: 0.2rem 0.55rem;">System Admin</span>
                                            <?php else: ?>
                                                <span class="badge <?php echo ($u['status'] === 'active') ? 'badge-success' : 'badge-danger'; ?>"><?php echo htmlspecialchars($u['status']); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--gray-300);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Recent Business Columns -->
                                    <td style="padding-left: 1rem;">
                                        <?php if ($b): ?>
                                            <a href="index.php?route=admin/business-detail&place_id=<?php echo $b['place_id']; ?>" style="display: flex; align-items: center; gap: 0.6rem; text-decoration: none; color: inherit;">
                                                <div class="avatar-sm amber"><?php echo strtoupper(substr($b['business_name'], 0, 1)); ?></div>
                                                <strong style="font-weight: 600; color: var(--gray-900);"><?php echo htmlspecialchars($b['business_name']); ?></strong>
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--gray-300);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($b): ?>
                                            <div style="font-weight: 600; color: var(--gray-900); font-size: 0.8rem;"><?php echo htmlspecialchars($b['owner_name']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--gray-400);"><?php echo htmlspecialchars($b['owner_email']); ?></div>
                                        <?php else: ?>
                                            <span style="color: var(--gray-300);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($b): ?>
                                            <span class="badge <?php echo ($ownerStatus === 'active') ? 'badge-success' : 'badge-danger'; ?>"><?php echo htmlspecialchars($ownerStatus); ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--gray-300);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="dashboard-sections" style="grid-template-columns:1fr">

            <!-- Notifications & Alert Feed -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3>Recent System Logs</h3>
                    <a href="index.php?route=admin/api-monitor">Monitor <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>
                </div>
                <div style="padding: 0.25rem 0.5rem; display: flex; flex-direction: column; gap: 0.6rem; max-height: 250px; overflow-y: auto;">
                    <?php if (empty($systemLogs)): ?>
                        <div class="empty-state">No recent activity logs.</div>
                    <?php else: ?>
                        <?php foreach ($systemLogs as $log): 
                            $logColor = 'var(--gray-500)';
                            $logBg = 'var(--gray-100)';
                            $cat = strtolower($log['category']);
                            if (strpos($cat, 'error') !== false || strpos($cat, 'fail') !== false || strpos($cat, 'exception') !== false) {
                                $logColor = 'var(--red-500)';
                                $logBg = 'var(--red-50)';
                            } elseif (strpos($cat, 'action') !== false || strpos($cat, 'auth') !== false) {
                                $logColor = 'var(--blue-500)';
                                $logBg = 'var(--blue-50)';
                            } elseif (strpos($cat, 'payment') !== false || strpos($cat, 'success') !== false) {
                                $logColor = 'var(--green-700)';
                                $logBg = 'var(--green-50)';
                            }
                        ?>
                            <div style="background: <?php echo $logBg; ?>; border-left: 3px solid <?php echo $logColor; ?>; padding: 0.5rem; border-radius: 6px; font-size: 0.76rem; line-height: 1.4;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                    <span style="font-weight: 700; color: <?php echo $logColor; ?>; text-transform: uppercase; font-size: 0.65rem;"><?php echo htmlspecialchars($log['category']); ?></span>
                                    <span style="font-size: 0.65rem; color: var(--gray-400);"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></span>
                                </div>
                                <span style="color: var(--gray-700);"><?php echo htmlspecialchars($log['message']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══════ USER ACQUISITION SOURCES WIDGET ═══════ -->
        <div class="card animate-fade d3" style="margin-bottom: 1.5rem;">
            <div class="section-card-header" style="margin-bottom: 1.25rem;">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--gray-900); display: flex; align-items: center; gap: 0.5rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/></svg>
                    User Acquisition Sources
                </h3>
                <span class="badge badge-info" style="padding: 0.35rem 0.8rem; font-size: 0.72rem;">Traffic Stats</span>
            </div>
            
            <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2rem; align-items: center; flex-wrap: wrap;">
                <!-- Table Details -->
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Source</th>
                                <th>Count</th>
                                <th>Percentage</th>
                                <th style="width: 120px;">Distribution</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($discoveryCounts)): ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">No user source data available.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $colorsList = ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#34D399', '#6B7280'];
                                $idx = 0;
                                foreach ($discoveryCounts as $source => $count): 
                                    $pct = $totalDiscovery > 0 ? round(($count / $totalDiscovery) * 100, 1) : 0;
                                    $color = $colorsList[$idx % count($colorsList)];
                                    $idx++;
                                ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--gray-900);">
                                                <span style="width: 10px; height: 10px; border-radius: 50%; background-color: <?php echo $color; ?>; display: inline-block;"></span>
                                                <?php echo htmlspecialchars($source); ?>
                                            </div>
                                        </td>
                                        <td style="font-weight: 600; color: var(--gray-700);"><?php echo number_format($count); ?></td>
                                        <td style="font-weight: 700; color: var(--green-600);"><?php echo $pct; ?>%</td>
                                        <td>
                                            <div style="width: 100%; height: 6px; background-color: var(--gray-100); border-radius: var(--radius-full); overflow: hidden;">
                                                <div style="width: <?php echo $pct; ?>%; height: 100%; background-color: <?php echo $color; ?>; border-radius: var(--radius-full);"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Donut Chart Container -->
                <div style="display: flex; justify-content: center; align-items: center; height: 200px; position: relative;">
                    <canvas id="acquisitionDonutChart" style="max-height: 100%; max-width: 100%;"></canvas>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('acquisitionDonutChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($discoveryCounts)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($discoveryCounts)); ?>,
                    backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#34D399', '#6B7280'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                cutout: '70%'
            }
        });
    }
});
</script>
</body>
</html>
