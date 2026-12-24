<?php
/**
 * api_monitor.php
 * Administrative API Usage Monitor Dashboard page.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$success = '';
$error = '';

require_once __DIR__ . '/../../modules/api_monitor/api_monitor.php';

// Handle action (e.g. clear logs, reset GMB counter)
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'clear_logs') {
        try {
            global $config;
            if ($config['db_provider'] === 'mysql') {
                $pdo = new PDO(
                    "mysql:host={$config['mysql']['host']};dbname={$config['mysql']['dbname']};charset={$config['mysql']['charset']}",
                    $config['mysql']['username'],
                    $config['mysql']['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $pdo->exec("TRUNCATE TABLE api_usage_logs");
                $pdo->exec("TRUNCATE TABLE api_usage_stats");
                $pdo->exec("TRUNCATE TABLE gmb_account_usage");
            }
            $success = "API usage logs and statistics cleared successfully!";
        } catch (Exception $e) {
            $error = "Error clearing logs: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'reset_gmb_hits') {
        try {
            APIMonitor::resetGmbMonthlyHits();
            $success = "Google Business Management API monthly hit counter reset to 0 successfully!";
        } catch (Exception $e) {
            $error = "Error resetting GMB counter: " . $e->getMessage();
        }
    }
}

// Fetch GMB monthly hit-limit statistics (300 hits/month with auto-reset on 1st of every month)
$gmbStats = APIMonitor::getGmbMonthlyStats();

// Current Tab determination
$currentTab = isset($_GET['tab']) && $_GET['tab'] === 'top-accounts' ? 'top-accounts' : 'overview';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

// Fetch Paginated Top GMB Accounts
$topAccountsData = APIMonitor::getTopGmbAccounts($page, $perPage, $searchQuery);
$topAccounts = $topAccountsData['accounts'];
$totalTopAccounts = $topAccountsData['total'];
$totalPages = $topAccountsData['total_pages'];
$currentPage = $topAccountsData['page'];

// Fetch stats and logs
try {
    $apiStats = $db->getApiUsageStats();
    $apiLogs = $db->getApiUsageLogs(50); // get last 50 entries
} catch (Exception $e) {
    $error = "Failed to retrieve API Monitor data: " . $e->getMessage();
}

// Compute aggregate metrics
$totalCalls = 0;
$totalSuccess = 0;
$totalFailed = 0;
foreach ($apiStats as $stat) {
    $totalCalls += $stat['request_count'];
    $totalSuccess += $stat['success_count'];
    $totalFailed += $stat['failed_count'];
}
$successRate = $totalCalls > 0 ? round(($totalSuccess / $totalCalls) * 100, 1) : 100.0;

// Timezone helper (Asia/Kolkata)
$tz = new DateTimeZone('Asia/Kolkata');
function formatApiTime($datetimeStr, DateTimeZone $tz) {
    try {
        $dt = new DateTime($datetimeStr, new DateTimeZone('UTC'));
        $dt->setTimezone($tz);
        return $dt->format('Y-m-d H:i:s') . ' IST';
    } catch (Exception $e) {
        return $datetimeStr;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Usage Monitor | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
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
            --amber-200: #FDE68A;
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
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
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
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

        /* ── Alerts ── */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            line-height: 1.5;
        }
        .alert-icon { flex-shrink: 0; margin-top: 1px; }
        .alert-content { flex: 1; }
        .alert-title { font-weight: 700; font-size: 0.875rem; margin-bottom: 0.15rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-success .alert-title { color: var(--green-700); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); }
        .alert-error .alert-title { color: var(--red-600); }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
        }

        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card h2 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        /* ── Status Grid ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--gray-100);
            color: var(--gray-700);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .stat-card.success .stat-icon { background: var(--green-50); color: var(--green-700); }
        .stat-card.danger .stat-icon { background: var(--red-50); color: var(--red-600); }
        .stat-card.info .stat-icon { background: var(--blue-50); color: var(--blue-500); }

        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--gray-900); line-height: 1.2; }
        .stat-label { font-size: 0.75rem; color: var(--gray-500); font-weight: 600; }

        /* ── Table Styling ── */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            background: var(--white);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.85rem;
        }

        .table th {
            background: var(--gray-50);
            padding: 0.85rem 1rem;
            color: var(--gray-700);
            font-weight: 700;
            border-bottom: 1px solid var(--gray-200);
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.05em;
        }

        .table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--gray-100);
            color: var(--gray-700);
            vertical-align: middle;
        }

        .table tr:last-child td { border-bottom: none; }

        /* ── Badges ── */
        .badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); }
        .badge-danger { background: var(--red-100); color: var(--red-600); }

        .error-text {
            font-family: 'Courier New', Courier, monospace;
            color: var(--red-700);
            background: var(--red-50);
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-size: 0.75rem;
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-block;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .btn-danger {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid var(--red-200);
        }
        .btn-danger:hover {
            background: var(--red-500);
            color: white;
            border-color: var(--red-500);
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }

        /* ── Tabs Header (SaaS Pill Bar) ── */
        .tabs-header {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.35rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            padding: 0.35rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            max-width: 100%;
        }

        .tab-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.56rem 1.05rem;
            color: var(--gray-500);
            font-weight: 600;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.16s ease;
            font-size: 0.84rem;
            white-space: nowrap;
        }

        .tab-link:hover {
            color: var(--green-700);
            background: var(--green-50);
        }
        .tab-link.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.24);
        }

        /* ── Pagination Styling ── */
        .pagination-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1.25rem;
            flex-wrap: wrap;
            gap: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }
        .pagination-info {
            font-size: 0.82rem;
            color: var(--gray-500);
            font-weight: 500;
        }
        .pagination-links {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .page-link-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 0.65rem;
            border-radius: 8px;
            background: var(--rx-white);
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .page-link-btn:hover:not(.disabled) {
            background: var(--gray-100);
            border-color: var(--gray-400);
            color: var(--gray-900);
        }
        .page-link-btn.active {
            background: var(--green-600);
            border-color: var(--green-600);
            color: var(--rx-white);
            font-weight: 700;
        }
        .page-link-btn.disabled {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
        }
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
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>API Usage Monitor</h1>
                        <p class="header-subtitle">Real-time usage tracking, successes, failures, and diagnostics for external endpoints.</p>
                    </div>
                </div>
            </div>

            <!-- ═══════ TABS HEADER ═══════ -->
            <div class="tabs-header animate-fade">
                <a href="index.php?route=admin/api-settings" class="tab-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    API Settings
                </a>
                <a href="index.php?route=admin/api-monitor" class="tab-link <?php echo $currentTab !== 'top-accounts' ? 'active' : ''; ?>">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    API Monitor
                </a>
                <a href="index.php?route=admin/api-monitor&tab=top-accounts" class="tab-link <?php echo $currentTab === 'top-accounts' ? 'active' : ''; ?>">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Top Google Business Accounts
                </a>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Success</p>
                        <p><?php echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Error</p>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($currentTab === 'top-accounts'): ?>
            <!-- ═══════ TOP GOOGLE BUSINESS API ACCOUNTS (PAGINATED - Requirement 7 & 8) ═══════ -->
            <div class="card animate-fade" style="border-left: 4px solid var(--blue-500); margin-bottom: 1.5rem;">
                <div class="card-header-flex" style="margin-bottom:0.75rem;">
                    <div>
                        <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <h2 style="font-size:1.15rem; font-weight:800; color:var(--gray-900); margin:0;">Accounts with Highest Google Business API Calls</h2>
                            <span class="badge" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue);">
                                <?php echo $totalTopAccounts; ?> Account<?php echo $totalTopAccounts === 1 ? '' : 's'; ?> Tracked
                            </span>
                            <span class="badge" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue);">
                                <?php echo $gmbStats['current_hits']; ?> / <?php echo $gmbStats['limit']; ?> Monthly Hits Used
                            </span>
                        </div>
                        <p style="font-size:0.8rem; color:var(--gray-500); margin-top:0.35rem;">
                            Displays the accounts that generate the highest volume of Google Business Management API calls. Automatic calls are disabled for Free Trial accounts to protect quota limits.
                        </p>
                    </div>
                    <div>
                        <a href="index.php?route=admin/api-monitor" class="btn" style="background:var(--gray-100); color:var(--gray-700); border:1px solid var(--gray-300); font-size:0.8rem;">
                            &larr; Overview Dashboard
                        </a>
                    </div>
                </div>

                <!-- Search / Filter Form -->
                <form method="GET" action="index.php" style="display:flex; gap:0.5rem; margin-top:1rem; margin-bottom:1.25rem; flex-wrap:wrap;">
                    <input type="hidden" name="route" value="admin/api-monitor">
                    <input type="hidden" name="tab" value="top-accounts">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search by email, business name, or owner..." style="flex:1; min-width:240px; padding:0.55rem 0.85rem; border:1px solid var(--gray-300); border-radius:var(--radius-sm); font-size:0.85rem;">
                    <button type="submit" class="btn" style="background:var(--green-600); color:var(--rx-white); font-weight:700;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        Filter Accounts
                    </button>
                    <?php if (!empty($searchQuery)): ?>
                        <a href="index.php?route=admin/api-monitor&tab=top-accounts" class="btn" style="background:var(--rx-white); border:1px solid var(--gray-300); color:var(--gray-600);">
                            Clear Filter
                        </a>
                    <?php endif; ?>
                </form>

                <!-- Accounts Table -->
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:65px; text-align:center;">Rank</th>
                                <th>Account Email</th>
                                <th>Business Name</th>
                                <th>Plan</th>
                                <th>Automatic Calls</th>
                                <th style="text-align:right;">GMB Calls</th>
                                <th style="text-align:right;">Success / Fail</th>
                                <th style="text-align:center;">Success Rate</th>
                                <th>Last Call Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topAccounts)): ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding:2.5rem; color:var(--gray-400);">
                                        No Google Business API account usage records found<?php echo !empty($searchQuery) ? ' matching your search query' : ''; ?>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topAccounts as $idx => $acc): ?>
                                    <?php 
                                        $rank = ($currentPage - 1) * $perPage + $idx + 1;
                                        $accCalls = (int)$acc['total_calls'];
                                        $accSuccess = (int)$acc['success_count'];
                                        $accFailed = (int)$acc['failed_count'];
                                        $accRate = $accCalls > 0 ? round(($accSuccess / $accCalls) * 100, 1) : 100.0;
                                        $accPlan = trim($acc['plan'] ?: 'Free Trial');
                                        $isFree = in_array(strtolower($accPlan), ['free trial', 'free plan', 'free']) || strpos(strtolower($accPlan), 'trial') !== false;
                                    ?>
                                    <tr>
                                        <td style="text-align:center;">
                                            <?php if ($rank === 1): ?>
                                                <span class="badge" style="background:#FEF3C7; color:#92400E; font-weight:800; font-size:0.78rem;">🥇 #1</span>
                                            <?php elseif ($rank === 2): ?>
                                                <span class="badge" style="background:var(--rx-border); color:var(--rx-deep-blue); font-weight:800; font-size:0.78rem;">🥈 #2</span>
                                            <?php elseif ($rank === 3): ?>
                                                <span class="badge" style="background:#FFEDD5; color:#9A3412; font-weight:800; font-size:0.78rem;">🥉 #3</span>
                                            <?php else: ?>
                                                <span style="font-weight:700; color:var(--gray-500); font-size:0.8rem;">#<?php echo $rank; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong style="color:var(--gray-900); font-size:0.85rem;"><?php echo htmlspecialchars($acc['account_identifier']); ?></strong>
                                            <?php if (!empty($acc['owner_name']) && $acc['owner_name'] !== $acc['account_identifier']): ?>
                                                <div style="font-size:0.72rem; color:var(--gray-400);"><?php echo htmlspecialchars($acc['owner_name']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="font-weight:600; color:var(--gray-800);">
                                                <?php echo htmlspecialchars($acc['business_name'] ?: 'Google Business'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($isFree): ?>
                                                <span class="badge" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue);">Free Trial</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:var(--rx-ice-blue); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue);"><?php echo htmlspecialchars($accPlan); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($isFree): ?>
                                                <span class="badge" style="background:#FEF2F2; color:#991B1B; border:1px solid #FECACA; font-size:0.68rem;" title="Automatic API calls are disabled for Free Trial accounts. Only manual user calls permitted.">
                                                    Disabled (Manual Only)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-success" style="font-size:0.68rem;" title="Automatic background review sync & replies active.">
                                                    Enabled
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right;">
                                            <span style="font-size:1.05rem; font-weight:800; color:var(--gray-900);">
                                                <?php echo number_format($accCalls); ?>
                                            </span>
                                        </td>
                                        <td style="text-align:right;">
                                            <span style="color:var(--green-700); font-weight:700;"><?php echo $accSuccess; ?></span>
                                            <span style="color:var(--gray-400); font-size:0.75rem;">/</span>
                                            <span style="color:<?php echo $accFailed > 0 ? 'var(--red-600)' : 'var(--gray-400)'; ?>; font-weight:600;"><?php echo $accFailed; ?></span>
                                        </td>
                                        <td style="text-align:center;">
                                            <span class="badge <?php echo $accRate >= 90 ? 'badge-success' : 'badge-danger'; ?>" style="font-size:0.75rem;">
                                                <?php echo $accRate; ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($acc['last_call_at'])): ?>
                                                <span style="font-size:0.75rem; color:var(--gray-600);"><?php echo htmlspecialchars(formatApiTime($acc['last_call_at'], $tz)); ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--gray-400); font-size:0.75rem;">Never</span>
                                            <?php endif; ?>
                                            <?php if (!empty($acc['last_error'])): ?>
                                                <div class="error-text" style="display:block; margin-top:2px;" title="<?php echo htmlspecialchars($acc['last_error']); ?>">
                                                    <?php echo htmlspecialchars($acc['last_error']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ═══════ PAGINATION CONTROLS (Requirement 8) ═══════ -->
                <?php if ($totalTopAccounts > 0): ?>
                    <?php 
                        $startEntry = ($currentPage - 1) * $perPage + 1;
                        $endEntry = min($totalTopAccounts, $currentPage * $perPage);
                        $searchParam = !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '';
                    ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            Showing <strong><?php echo $startEntry; ?></strong> to <strong><?php echo $endEntry; ?></strong> of <strong><?php echo $totalTopAccounts; ?></strong> accounts
                        </div>
                        <div class="pagination-links">
                            <?php if ($currentPage > 1): ?>
                                <a href="index.php?route=admin/api-monitor&tab=top-accounts&page=<?php echo ($currentPage - 1) . $searchParam; ?>" class="page-link-btn" title="Previous Page">&larr; Prev</a>
                            <?php else: ?>
                                <span class="page-link-btn disabled">&larr; Prev</span>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p == 1 || $p == $totalPages || abs($p - $currentPage) <= 2): ?>
                                    <a href="index.php?route=admin/api-monitor&tab=top-accounts&page=<?php echo $p . $searchParam; ?>" class="page-link-btn <?php echo $p == $currentPage ? 'active' : ''; ?>">
                                        <?php echo $p; ?>
                                    </a>
                                <?php elseif ($p == 2 || $p == $totalPages - 1): ?>
                                    <span style="color:var(--gray-400); padding:0 2px;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($currentPage < $totalPages): ?>
                                <a href="index.php?route=admin/api-monitor&tab=top-accounts&page=<?php echo ($currentPage + 1) . $searchParam; ?>" class="page-link-btn" title="Next Page">Next &rarr;</a>
                            <?php else: ?>
                                <span class="page-link-btn disabled">Next &rarr;</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- ═══════ OVERVIEW DASHBOARD TAB ═══════ -->
            <!-- ═══════ GOOGLE BUSINESS MANAGEMENT API HIT-LIMIT COUNTER (300 HITS/MONTH) ═══════ -->
            <div class="card animate-fade" style="border-left: 4px solid var(--blue-500); background: linear-gradient(180deg, var(--rx-white) 0%, var(--rx-cloud-white) 100%); margin-bottom: 1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
                    <div style="display:flex; align-items:center; gap:0.85rem;">
                        <div style="width:48px; height:48px; border-radius:12px; background:linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-deep-blue) 100%); display:flex; align-items:center; justify-content:center; box-shadow:0 4px 12px rgba(66,133,244,0.3); flex-shrink:0;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                        </div>
                        <div>
                            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                                <h2 style="font-size:1.05rem; font-weight:800; color:var(--gray-900); margin:0;">Google Business Management API Hit Limit</h2>
                                <span class="badge" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue);"><?php echo $gmbStats['limit']; ?> Hits / Month</span>
                                <?php if ($gmbStats['is_limit_reached']): ?>
                                    <span class="badge badge-danger">⚠️ Monthly Quota Reached</span>
                                <?php else: ?>
                                    <span class="badge badge-success">✓ Quota Protected</span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size:0.78rem; color:var(--gray-500); margin-top:0.2rem;">
                                Dedicated quota tracker strictly for the Google Business Management API (<?php echo $gmbStats['limit']; ?> hits/month limit). Automatically resets on the 1st day of every month.
                            </p>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                        <a href="index.php?route=admin/api-monitor&tab=top-accounts" class="btn" style="background:var(--rx-steel-blue); color:var(--rx-white); font-size:0.75rem; padding:0.35rem 0.75rem; font-weight:700; text-decoration:none;">
                            View Top Accounts Usage &rarr;
                        </a>
                        <span style="font-size:0.75rem; color:var(--gray-600); background:var(--gray-100); padding:0.35rem 0.65rem; border-radius:6px; font-weight:600;">
                            Period: <?php echo htmlspecialchars($gmbStats['month_label']); ?>
                        </span>
                        <form method="POST" action="index.php?route=admin/api-monitor" onsubmit="return confirm('Reset the Google Business Management API monthly hit counter to 0?');" style="display:inline;">
                            <input type="hidden" name="action" value="reset_gmb_hits">
                            <button type="submit" class="btn" style="padding:0.35rem 0.65rem; font-size:0.75rem; background:var(--rx-white); border:1px solid var(--gray-300); color:var(--gray-700);">
                                Reset Counter
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Progress Bar & Key Numbers -->
                <div style="background:var(--rx-white); border:1px solid var(--gray-200); border-radius:var(--radius-md); padding:1.25rem; margin-bottom:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                    <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:0.6rem; flex-wrap:wrap; gap:0.5rem;">
                        <div>
                            <span style="font-size:1.85rem; font-weight:800; color:<?php echo $gmbStats['is_limit_reached'] ? 'var(--red-600)' : 'var(--gray-900)'; ?>;">
                                <?php echo $gmbStats['current_hits']; ?>
                            </span>
                            <span style="font-size:0.95rem; font-weight:600; color:var(--gray-400);"> / <?php echo $gmbStats['limit']; ?> hits used</span>
                        </div>
                        <div style="text-align:right;">
                            <span style="font-size:0.9rem; font-weight:700; color:<?php echo $gmbStats['is_limit_reached'] ? 'var(--red-600)' : 'var(--green-700)'; ?>;">
                                <?php echo $gmbStats['remaining']; ?> hits remaining
                            </span>
                            <span style="font-size:0.75rem; color:var(--gray-400); margin-left:0.35rem;">(<?php echo $gmbStats['percent_used']; ?>% used)</span>
                        </div>
                    </div>

                    <!-- Meter bar -->
                    <div style="height:10px; border-radius:999px; background:var(--gray-200); overflow:hidden; position:relative;">
                        <?php 
                            $barColor = 'var(--green-500)';
                            if ($gmbStats['percent_used'] >= 90) {
                                $barColor = 'var(--red-500)';
                            } elseif ($gmbStats['percent_used'] >= 70) {
                                $barColor = 'var(--amber-400)';
                            }
                        ?>
                        <div style="width:<?php echo min(100, $gmbStats['percent_used']); ?>%; height:100%; background:<?php echo $barColor; ?>; border-radius:999px; transition:width 0.4s ease;"></div>
                    </div>
                </div>

                <!-- Details Grid -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.75rem;">
                    <div style="padding:0.65rem 0.85rem; background:var(--rx-white); border:1px solid var(--gray-200); border-radius:8px;">
                        <div style="font-size:0.7rem; color:var(--gray-500); font-weight:600; text-transform:uppercase;">Monthly Quota Cap</div>
                        <div style="font-size:0.95rem; font-weight:700; color:var(--gray-900); margin-top:0.15rem;"><?php echo $gmbStats['limit']; ?> Hits / Month</div>
                    </div>
                    <div style="padding:0.65rem 0.85rem; background:var(--rx-white); border:1px solid var(--gray-200); border-radius:8px;">
                        <div style="font-size:0.7rem; color:var(--gray-500); font-weight:600; text-transform:uppercase;">Auto-Reset Frequency</div>
                        <div style="font-size:0.95rem; font-weight:700; color:var(--blue-600); margin-top:0.15rem;">1st day of every month</div>
                    </div>
                    <div style="padding:0.65rem 0.85rem; background:var(--rx-white); border:1px solid var(--gray-200); border-radius:8px;">
                        <div style="font-size:0.7rem; color:var(--gray-500); font-weight:600; text-transform:uppercase;">Next Auto-Reset Date</div>
                        <div style="font-size:0.95rem; font-weight:700; color:var(--gray-900); margin-top:0.15rem;"><?php echo htmlspecialchars($gmbStats['next_reset_date']); ?></div>
                    </div>
                    <div style="padding:0.65rem 0.85rem; background:var(--rx-white); border:1px solid var(--gray-200); border-radius:8px;">
                        <div style="font-size:0.7rem; color:var(--gray-500); font-weight:600; text-transform:uppercase;">Repeated Call Prevention</div>
                        <div style="font-size:0.95rem; font-weight:700; color:var(--green-700); margin-top:0.15rem;">Persistent Account Cache Active</div>
                    </div>
                </div>
            </div>

            <!-- ═══════ TOP CONSUMERS PREVIEW WIDGET ═══════ -->
            <div class="card animate-fade" style="margin-bottom:1.5rem; border-left: 4px solid var(--blue-500);">
                <div class="card-header-flex">
                    <div>
                        <h2>Top Accounts by Google Business API Usage</h2>
                        <p style="font-size:0.75rem; color:var(--gray-400)">Accounts consuming the largest share of the <?php echo $gmbStats['limit']; ?> monthly GMB hits.</p>
                    </div>
                    <div>
                        <a href="index.php?route=admin/api-monitor&tab=top-accounts" class="btn" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); border:1px solid var(--rx-ice-blue); font-weight:700;">
                            View All Accounts (Paginated) &rarr;
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:50px; text-align:center;">Rank</th>
                                <th>Account</th>
                                <th>Business Name</th>
                                <th>Plan</th>
                                <th>Automatic Calls</th>
                                <th style="text-align:right;">GMB Calls</th>
                                <th style="text-align:right;">Success / Fail</th>
                                <th>Last Request</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $previewAccounts = array_slice($topAccounts, 0, 5); ?>
                            <?php if (empty($previewAccounts)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; padding:1.5rem; color:var(--gray-400);">No Google Business Profile account calls logged yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($previewAccounts as $pIdx => $pAcc): ?>
                                    <?php 
                                        $pPlan = trim($pAcc['plan'] ?: 'Free Trial');
                                        $pIsFree = in_array(strtolower($pPlan), ['free trial', 'free plan', 'free']) || strpos(strtolower($pPlan), 'trial') !== false;
                                    ?>
                                    <tr>
                                        <td style="text-align:center; font-weight:800; color:var(--gray-600);">#<?php echo $pIdx + 1; ?></td>
                                        <td><strong><?php echo htmlspecialchars($pAcc['account_identifier']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($pAcc['business_name'] ?: 'Google Business'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $pIsFree ? '' : 'badge-success'; ?>" style="<?php echo $pIsFree ? 'background:#EFF6FF; color:#1E40AF; border:1px solid #BFDBFE;' : ''; ?>">
                                                <?php echo htmlspecialchars($pPlan); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($pIsFree): ?>
                                                <span class="badge" style="background:#FEF2F2; color:#991B1B; font-size:0.68rem;">Disabled (Manual Only)</span>
                                            <?php else: ?>
                                                <span class="badge badge-success" style="font-size:0.68rem;">Enabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right; font-weight:800; color:var(--gray-900);"><?php echo $pAcc['total_calls']; ?></td>
                                        <td style="text-align:right;">
                                            <span style="color:var(--green-700); font-weight:600;"><?php echo $pAcc['success_count']; ?></span> / 
                                            <span style="color:<?php echo $pAcc['failed_count'] > 0 ? 'var(--red-600)' : 'var(--gray-400)'; ?>; font-weight:600;"><?php echo $pAcc['failed_count']; ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars(formatApiTime($pAcc['last_call_at'], $tz)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ═══════ AGGREGATE STATS CARDS ═══════ -->
            <div class="stats-grid animate-fade">
                <div class="stat-card info">
                    <div class="stat-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $totalCalls; ?></span>
                        <span class="stat-label">Total Requests</span>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $totalSuccess; ?></span>
                        <span class="stat-label">Success Count</span>
                    </div>
                </div>
                <div class="stat-card danger">
                    <div class="stat-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $totalFailed; ?></span>
                        <span class="stat-label">Failed Count</span>
                    </div>
                </div>
                <div class="stat-card info">
                    <div class="stat-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $successRate; ?>%</span>
                        <span class="stat-label">Success Rate</span>
                    </div>
                </div>
            </div>

            <!-- ═══════ API STATISTICS TABLE ═══════ -->
            <div class="card animate-fade">
                <div class="card-header-flex">
                    <div>
                        <h2>API Usage Statistics</h2>
                        <p style="font-size:0.75rem; color:var(--gray-400)">Performance aggregated metrics per provider.</p>
                    </div>
                    <form method="POST" action="index.php?route=admin/api-monitor" onsubmit="return confirm('Are you sure you want to clear all API usage statistics and history logs?');">
                        <input type="hidden" name="action" value="clear_logs">
                        <button type="submit" class="btn btn-danger">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:2px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            Clear Monitor Data
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>API Name</th>
                                <th>Request Count</th>
                                <th>Success Count</th>
                                <th>Failed Count</th>
                                <th>Last Request Time</th>
                                <th>Last Error Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($apiStats)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:2rem; color:var(--gray-400)">No API requests logged yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($apiStats as $stat): ?>
                                    <tr>
                                        <td style="font-weight:700; color:var(--gray-900);"><?php echo htmlspecialchars($stat['api_name']); ?></td>
                                        <td><?php echo $stat['request_count']; ?></td>
                                        <td style="color:var(--green-700); font-weight:600;"><?php echo $stat['success_count']; ?></td>
                                        <td style="color:var(--red-500); font-weight:600;"><?php echo $stat['failed_count']; ?></td>
                                        <td><?php echo htmlspecialchars(formatApiTime($stat['last_request_time'], $tz)); ?></td>
                                        <td>
                                            <?php if (!empty($stat['last_error'])): ?>
                                                <span class="error-text" title="<?php echo htmlspecialchars($stat['last_error']); ?>">
                                                    <?php echo htmlspecialchars($stat['last_error']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--gray-400)">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ═══════ RECENT HISTORICAL LOGS ═══════ -->
            <div class="card animate-fade">
                <h2>Recent API Request History</h2>
                <p style="font-size:0.75rem; color:var(--gray-400); margin-bottom:1rem">Detailed list of the last 50 transactions.</p>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>API Endpoint</th>
                                <th>Status</th>
                                <th>Error / Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($apiLogs)): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding:2rem; color:var(--gray-400)">No historical API transactions logged.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($apiLogs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(formatApiTime($log['requested_at'], $tz)); ?></td>
                                        <td style="font-weight:600;"><?php echo htmlspecialchars($log['api_name']); ?></td>
                                        <td>
                                            <?php if ($log['status'] === 'success'): ?>
                                                <span class="badge badge-success">✓ Success</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">✗ Failed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['error_message'])): ?>
                                                <span class="error-text" title="<?php echo htmlspecialchars($log['error_message']); ?>">
                                                    <?php echo htmlspecialchars($log['error_message']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--gray-400)">None</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; // End currentTab condition ?>

        </main>
    </div>
</body>
</html>
