<?php
/**
 * debug_center.php
 * Admin Debug Center displaying debug logs, exceptions, and API transactions.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;

$success = '';
$error = '';

// ── Self-healing migration: ensure is_fixed column exists in debug_logs ──
try {
    $pdo_check = $db->getPdo();
    if ($pdo_check) {
        $col = $pdo_check->query("SHOW COLUMNS FROM `debug_logs` LIKE 'is_fixed'")->fetch();
        if (!$col) {
            $pdo_check->exec("ALTER TABLE `debug_logs` ADD COLUMN `is_fixed` TINYINT(1) DEFAULT 0");
        }
    }
} catch (Exception $e) {
    // Non-fatal: log but continue; errors will surface in the main query
    error_log("debug_center.php: Failed to ensure is_fixed column: " . $e->getMessage());
}

// Handle clearing all logs (DB table + root log files)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear') {
    if (class_exists('Csrf') && !Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh and try again.';
    } else {
        try {
            $db->clearDebugLogs();
            foreach ([__DIR__ . '/../../debug.log', __DIR__ . '/../../error.log'] as $logFilePath) {
                if (file_exists($logFilePath) && is_writable($logFilePath)) {
                    @file_put_contents($logFilePath, '');
                }
            }
            $success = 'All debug logs cleared successfully!';
        } catch (Exception $e) {
            $error = 'Failed to clear debug logs: ' . $e->getMessage();
        }
    }
}

// Handle marking as fixed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_fixed') {
    if (class_exists('Csrf') && !Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh and try again.';
    } else {
        $logId = isset($_POST['log_id']) ? (int)$_POST['log_id'] : 0;
        if ($logId > 0) {
            try {
                $pdo = $db->getPdo();
                if ($pdo) {
                    $stmt = $pdo->prepare("UPDATE debug_logs SET is_fixed = 1 WHERE id = :id");
                    $stmt->execute(['id' => $logId]);
                    $success = 'Error marked as Fixed successfully!';
                } else {
                    $error = 'Database connection failed.';
                }
            } catch (Exception $e) {
                $error = 'Failed to mark error as fixed: ' . $e->getMessage();
            }
        }
    }
}

// Timezone helper
$tz = new DateTimeZone('Asia/Kolkata');

function formatKolkataTime($datetimeStr, DateTimeZone $tz) {
    try {
        $dt = new DateTime($datetimeStr, new DateTimeZone('UTC'));
        $dt->setTimezone($tz);
        return $dt->format('H:i:s') . '|' . $dt->format('d M');
    } catch (Exception $e) {
        return $datetimeStr . '|';
    }
}

// Category filter tabs
// 'errors' = default, shows only unresolved real errors
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : 'errors';

// Category map for DB queries (case-sensitive as stored in DB)
$categoriesMap = [
    'api'        => ['API', 'Places', 'Details', 'Autocomplete'],
    'oauth'      => ['OAuth', 'Google OAuth'],
    'ai'         => ['AI', 'Gemini', 'OpenAI', 'Claude',
                     'AI_CALL_SUCCESS', 'AI_CALL_ALERT', 'AI_CALL_INFO',
                     'AI_REQUEST_RAW', 'AI_RESPONSE_RAW', 'AI_ANALYZER_ERROR'],
    'sync'       => ['Sync', 'Reviews', 'Sync Reviews', 'Review Sync'],
    'database'   => ['Database', 'MySQL', 'Firebase', 'Query'],
    'exceptions' => ['Exception', 'Error', 'Warning', 'Notice',
                     'User Error', 'User Warning', 'User Notice'],
    'system'     => ['System'],
];

// Helper: is a log row a real error/failure?
function isErrorLog($log) {
    $cat = strtolower($log['category'] ?? '');
    $msg = strtolower($log['message'] ?? '');
    
    // Ignore notices and informational diagnostics
    if (
        strpos($cat, 'notice') !== false ||
        strpos($cat, 'info') !== false ||
        strpos($cat, 'success') !== false ||
        in_array($cat, ['oauth', 'places', 'details', 'autocomplete', 'database', 'system']) ||
        (strpos($msg, 'google business') !== false && (strpos($msg, '429') !== false || strpos($msg, '403') !== false || strpos($msg, 'notice') !== false)) ||
        strpos($msg, 'active error cooldown') !== false
    ) {
        return false;
    }
    
    return (
        $cat === 'ai_call_alert' ||
        in_array($cat, ['error', 'user error', 'exception', 'critical', 'fatal error', 'ai api error', 'ai_analyzer_error', 'sync error', 'db error']) ||
        (strpos($cat, 'error') !== false && strpos($cat, 'notice') === false) ||
        strpos($cat, 'exception') !== false
    );
}

try {
    $pdo = $db->getPdo();

    if ($selectedCategory === 'errors') {
        // Show only unresolved real errors: AI_CALL_ALERT + real system errors, not fixed
        if ($pdo) {
            $stmt = $pdo->prepare(
                "SELECT * FROM debug_logs
                 WHERE (is_fixed IS NULL OR is_fixed = 0)
                   AND (
                       category IN ('Error', 'User Error', 'Exception', 'Critical', 'Fatal Error', 'AI_CALL_ALERT', 'AI API Error', 'AI_ANALYZER_ERROR', 'Sync Error', 'DB Error')
                       OR (category LIKE '%Error%' AND category NOT LIKE '%Notice%')
                       OR (category LIKE '%Exception%')
                   )
                   AND (category NOT IN ('Google API Notice', 'AI_CALL_INFO', 'AI_CALL_SUCCESS', 'OAuth', 'Places', 'Notice', 'User Notice'))
                   AND (message NOT LIKE '%Google Business%429%')
                   AND (message NOT LIKE '%Google Business%403%')
                   AND (message NOT LIKE '%active error cooldown%')
                 ORDER BY created_at DESC LIMIT 100"
            );
            $stmt->execute();
            $logs = $stmt->fetchAll();
        } else {
            $logs = [];
        }
    } elseif ($selectedCategory === 'all' || empty($selectedCategory)) {
        $logs = $db->getRecentDebugLogs(150);
    } else {
        $catsToQuery = isset($categoriesMap[$selectedCategory]) ? $categoriesMap[$selectedCategory] : [$selectedCategory];
        $logs = $db->getDebugLogsByCategories($catsToQuery, 150);
    }
} catch (Exception $e) {
    $error = 'Error fetching logs: ' . $e->getMessage();
    $logs = [];
}

// Build error highlight list (unresolved only, from current log set)
$errorLogs = [];
foreach ($logs as $log) {
    $isFixed = isset($log['is_fixed']) ? (int)$log['is_fixed'] : 0;
    if ($isFixed === 0 && isErrorLog($log)) {
        $errorLogs[] = $log;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Center | Admin Console</title>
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
            --blue-400: var(--rx-steel-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --teal-400: var(--rx-deep-blue);
            --purple-400: var(--rx-soft-blue);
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

        /* ── Filter Pills ── */
        .filter-bar {
            display: flex;
            gap: 0.4rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .filter-pill {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.4rem 1rem;
            border-radius: var(--radius-full);
            text-decoration: none;
            transition: all 0.2s ease;
            background: var(--white);
            border: 1px solid var(--gray-200);
            color: var(--gray-500);
        }

        .filter-pill:hover {
            background: var(--gray-50);
            color: var(--gray-700);
            border-color: var(--gray-300);
        }

        .filter-pill.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            border-color: transparent;
            box-shadow: 0 2px 8px rgba(52,168,83,0.25);
        }

        /* ── Log Card ── */
        .log-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .log-card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .log-card-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
        }

        .log-card-header span {
            font-size: 0.75rem;
            color: var(--gray-400);
        }

        /* ── Table ── */
        .table-wrapper { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 0.7rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.84rem;
        }

        th {
            font-weight: 600;
            color: var(--gray-400);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: transparent;
        }

        /* ── Category Badges ── */
        .category-badge {
            display: inline-block;
            padding: 0.18rem 0.5rem;
            border-radius: var(--radius-full);
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .cat-api       { background: var(--blue-50); color: var(--blue-600); border: 1px solid var(--blue-100); }
        .cat-oauth     { background: var(--amber-50); color: var(--amber-600); border: 1px solid var(--amber-100); }
        .cat-ai        { background: rgba(20,184,166,0.08); color: var(--rx-deep-blue); border: 1px solid rgba(20,184,166,0.2); }
        .cat-sync      { background: var(--green-50); color: var(--green-700); border: 1px solid var(--green-200); }
        .cat-exception { background: var(--red-50); color: var(--red-600); border: 1px solid var(--red-200); }
        .cat-db        { background: rgba(139,92,246,0.08); color: var(--rx-deep-blue); border: 1px solid rgba(139,92,246,0.2); }
        .cat-default   { background: var(--gray-50); color: var(--gray-500); border: 1px solid var(--gray-200); }

        /* ── Log Row ── */
        .log-row-header {
            cursor: pointer;
            transition: background 0.1s ease;
        }
        .log-row-header:hover td {
            background: var(--gray-50);
        }

        .log-time {
            color: var(--gray-400);
            font-size: 0.8rem;
            white-space: nowrap;
        }

        .log-time .log-date {
            font-size: 0.7rem;
            color: var(--gray-300);
        }

        .log-message {
            color: var(--gray-900);
            word-break: break-word;
            font-weight: 500;
        }

        .log-payload-icon {
            font-size: 1rem;
            color: var(--green-500);
            cursor: pointer;
        }

        .log-no-payload {
            color: var(--gray-300);
            font-size: 1rem;
        }

        /* ── Log Details Row ── */
        .log-details-row {
            display: none;
            background: var(--gray-50);
        }

        .log-details-content {
            padding: 1rem 1.5rem;
            border-left: 3px solid var(--green-500);
            margin: 0.5rem 1rem;
            overflow-x: auto;
            background: var(--white);
            border-radius: var(--radius-sm);
        }

        .log-details-content pre {
            font-family: 'SF Mono', 'Fira Code', 'Courier New', monospace;
            font-size: 0.8rem;
            color: var(--gray-700);
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
            line-height: 1.5;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--gray-400);
        }
        .empty-state-icon {
            display: block;
            margin: 0 auto 0.75rem;
            color: var(--gray-200);
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.5rem 1.1rem;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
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
            background: var(--red-100);
            border-color: var(--red-500);
        }

        /* ── Status Badges ── */
        .status-fixed {
            display: inline-flex; align-items: center; gap: 0.3rem;
            font-size: 0.62rem; font-weight: 700; letter-spacing: 0.04em;
            text-transform: uppercase; white-space: nowrap;
            background: var(--rx-ice-blue); color: var(--rx-deep-blue);
            border: 1px solid var(--rx-soft-blue);
            padding: 0.2rem 0.55rem; border-radius: var(--radius-full);
        }
        .status-unresolved {
            display: inline-flex; align-items: center; gap: 0.3rem;
            font-size: 0.62rem; font-weight: 700; letter-spacing: 0.04em;
            text-transform: uppercase; white-space: nowrap;
            background: #FEE2E2; color: #B91C1C;
            border: 1px solid #FCA5A5;
            padding: 0.2rem 0.55rem; border-radius: var(--radius-full);
        }
        .btn-fix {
            display: inline-flex; align-items: center; gap: 0.25rem;
            font-size: 0.68rem; font-weight: 700;
            padding: 0.2rem 0.55rem; border-radius: var(--radius-full);
            background: var(--rx-cloud-white); color: var(--rx-deep-blue);
            border: 1px solid var(--rx-soft-blue);
            cursor: pointer; font-family: inherit;
            transition: all 0.15s ease;
        }
        .btn-fix:hover { background: var(--rx-ice-blue); border-color: var(--rx-deep-blue); }

        /* ── Details Panel ── */
        .details-grid {
            display: grid;
            grid-template-columns: 130px 1fr;
            gap: 0 0;
            font-size: 0.82rem;
        }
        .details-label {
            padding: 0.35rem 0.6rem 0.35rem 0;
            color: var(--gray-500);
            font-weight: 700;
            border-bottom: 1px solid var(--gray-100);
            white-space: nowrap;
        }
        .details-value {
            padding: 0.35rem 0 0.35rem 0;
            color: var(--gray-900);
            border-bottom: 1px solid var(--gray-100);
            word-break: break-word;
        }
        .details-value.error-val { color: var(--red-600); font-weight: 600; }
        .details-value.success-val { color: var(--green-700); font-weight: 600; }
        .details-grid .details-label:last-of-type,
        .details-grid .details-value:last-of-type { border-bottom: none; }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
        .animate-fade.d1 { animation-delay: 0.05s; }
        .animate-fade.d2 { animation-delay: 0.1s; }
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
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Debug Center</h1>
                        <p class="header-subtitle">Monitor real-time logs, API interactions, OAuth events, and runtime exceptions.</p>
                    </div>
                </div>
                <form method="POST" action="index.php?route=admin/debug-center<?php echo !empty($selectedCategory) ? '&category=' . urlencode($selectedCategory) : ''; ?>" onsubmit="return confirm('Clear all debug logs permanently?');">
                    <?php if (class_exists('Csrf')) echo Csrf::renderToken(); ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-danger">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Clear All Logs
                    </button>
                </form>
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

            <!-- ═══════ CRITICAL/RECENT SYSTEM ERRORS HIGHLIGHT ═══════ -->
            <?php if (!empty($errorLogs)): ?>
                <div class="card animate-fade" style="margin-bottom: 1.5rem; border: 1.5px solid var(--red-200); border-left: 4px solid var(--red-500); background: #FEF2F2; padding: 1.25rem 1.5rem; border-radius: var(--radius-lg); box-shadow: 0 4px 12px rgba(220,38,38,0.06);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h3 style="color: var(--red-700); font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            Active &amp; Recent System Errors Highlight (<?php echo count($errorLogs); ?> logs)
                        </h3>
                        <span style="font-size: 0.72rem; font-weight: 700; color: var(--red-600); background: var(--red-100); padding: 0.2rem 0.6rem; border-radius: var(--radius-full); text-transform: uppercase;">Attention Required</span>
                    </div>
                    <div class="table-wrapper" style="margin-top: 0; background: var(--white); border-radius: 8px; border: 1px solid var(--red-100); max-height: 220px; overflow-y: auto;">
                        <table style="margin: 0; width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #FFF5F5;">
                                    <th style="width: 130px; color: var(--red-700); background: #FFF5F5; font-size: 0.68rem; font-weight: 700; padding: 0.5rem 0.75rem;">Time</th>
                                    <th style="width: 140px; color: var(--red-700); background: #FFF5F5; font-size: 0.68rem; font-weight: 700; padding: 0.5rem 0.75rem;">Category</th>
                                    <th style="color: var(--red-700); background: #FFF5F5; font-size: 0.68rem; font-weight: 700; padding: 0.5rem 0.75rem;">Error Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($errorLogs, 0, 10) as $errLog):
                                    $errTimeParts = formatKolkataTime($errLog['created_at'], $tz);
                                    [$errTime, $errDate] = explode('|', $errTimeParts, 2);
                                ?>
                                    <tr>
                                        <td style="color: var(--gray-700); font-size: 0.78rem; font-weight: 550; padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--gray-100); white-space: nowrap;">
                                            <?php echo htmlspecialchars($errDate . ', ' . $errTime); ?> <span style="font-size:0.68rem;color:var(--gray-400);">IST</span>
                                        </td>
                                        <td style="padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--gray-100);">
                                            <span style="background: #FEE2E2; color: #DC2626; border: 1px solid #FCA5A5; font-size: 0.65rem; padding: 0.15rem 0.45rem; font-weight: 700; text-transform: uppercase; border-radius: 999px; white-space: nowrap;"><?php echo htmlspecialchars($errLog['category']); ?></span>
                                        </td>
                                        <td style="color: #991B1B; font-weight: 600; font-size: 0.8rem; white-space: normal; word-break: break-word; padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--gray-100);">
                                            <?php echo htmlspecialchars($errLog['message']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ═══════ FILTER PILLS ═══════ -->
            <div class="filter-bar animate-fade d1">
                <a href="index.php?route=admin/debug-center&category=errors" class="filter-pill <?php echo ($selectedCategory === 'errors') ? 'active' : ''; ?>" style="<?php echo ($selectedCategory !== 'errors') ? 'border-color:#FECACA;color:#DC2626;' : ''; ?>">
                    <?php if (!empty($errorLogs) && $selectedCategory !== 'errors'): ?><span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#EF4444;margin-right:3px;vertical-align:middle;"></span><?php endif; ?>
                    Errors
                </a>
                <a href="index.php?route=admin/debug-center&category=all" class="filter-pill <?php echo ($selectedCategory === 'all') ? 'active' : ''; ?>">All Logs</a>
                <a href="index.php?route=admin/debug-center&category=ai" class="filter-pill <?php echo ($selectedCategory === 'ai') ? 'active' : ''; ?>">AI Calls</a>
                <a href="index.php?route=admin/debug-center&category=api" class="filter-pill <?php echo ($selectedCategory === 'api') ? 'active' : ''; ?>">API Calls</a>
                <a href="index.php?route=admin/debug-center&category=oauth" class="filter-pill <?php echo ($selectedCategory === 'oauth') ? 'active' : ''; ?>">OAuth Events</a>
                <a href="index.php?route=admin/debug-center&category=sync" class="filter-pill <?php echo ($selectedCategory === 'sync') ? 'active' : ''; ?>">Review Sync</a>
                <a href="index.php?route=admin/debug-center&category=database" class="filter-pill <?php echo ($selectedCategory === 'database') ? 'active' : ''; ?>">Database</a>
                <a href="index.php?route=admin/debug-center&category=exceptions" class="filter-pill <?php echo ($selectedCategory === 'exceptions') ? 'active' : ''; ?>">Exceptions</a>
            </div>

            <!-- ═══════ LOG TABLE ═══════ -->
            <div class="log-card animate-fade d2">
                <div class="log-card-header">
                    <h3>
                        <?php
                        $tabLabels = [
                            'errors'     => 'Active Errors &amp; Failures',
                            'all'        => 'All Debug Logs',
                            'ai'         => 'AI API Calls',
                            'api'        => 'API Calls',
                            'oauth'      => 'OAuth Events',
                            'sync'       => 'Review Sync Logs',
                            'database'   => 'Database Logs',
                            'exceptions' => 'Exceptions &amp; Errors',
                        ];
                        echo $tabLabels[$selectedCategory] ?? 'Debug Logs';
                        ?>
                    </h3>
                    <div style="display:flex; align-items:center; gap:0.85rem; flex-wrap:wrap;">
                        <span>Showing up to 150 entries · Timestamps in IST (Asia/Kolkata) · Click row to expand details</span>
                        <?php if (!empty($logs)): ?>
                        <form method="POST" action="index.php?route=admin/debug-center<?php echo !empty($selectedCategory) ? '&category=' . urlencode($selectedCategory) : ''; ?>" onsubmit="return confirm('Clear all debug logs permanently?');" style="margin:0;">
                            <?php if (class_exists('Csrf')) echo Csrf::renderToken(); ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-danger" style="padding: 0.32rem 0.75rem; font-size: 0.75rem;">
                                Clear All Logs
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 95px;">Time (IST)</th>
                                <th style="width: 130px;">Category</th>
                                <th>Message</th>
                                <th style="width: 130px; text-align: center;">Status</th>
                                <th style="width: 50px; text-align: center;">Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <svg class="empty-state-icon" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                            <?php if ($selectedCategory === 'errors'): ?>
                                                <p style="color: var(--green-700); font-weight: 700;">✓ No active errors — system is healthy!</p>
                                            <?php else: ?>
                                                <p>No debug logs found for the selected filter.</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log):
                                    $cat    = strtolower($log['category'] ?? '');
                                    $logIsError = isErrorLog($log);
                                    $isFixed = isset($log['is_fixed']) ? (int)$log['is_fixed'] : 0;

                                    // Category badge class
                                    $badgeClass = 'cat-default';
                                    if (in_array($cat, ['api', 'places', 'details', 'autocomplete'])) $badgeClass = 'cat-api';
                                    elseif (in_array($cat, ['oauth', 'google oauth'])) $badgeClass = 'cat-oauth';
                                    elseif (in_array($cat, ['ai', 'gemini', 'openai', 'claude',
                                                             'ai_call_success', 'ai_call_alert', 'ai_call_info',
                                                             'ai_request_raw', 'ai_response_raw', 'ai_analyzer_error'])) $badgeClass = 'cat-ai';
                                    elseif (in_array($cat, ['sync', 'reviews', 'sync reviews', 'review sync'])) $badgeClass = 'cat-sync';
                                    elseif (in_array($cat, ['database', 'mysql', 'firebase', 'query'])) $badgeClass = 'cat-db';
                                    elseif (strpos($cat, 'error') !== false || strpos($cat, 'exception') !== false) $badgeClass = 'cat-exception';
                                    elseif ($cat === 'system') $badgeClass = 'cat-default';

                                    if ($cat === 'ai_call_alert') $badgeClass = 'cat-exception';

                                    // Kolkata timestamp
                                    $timeParts = formatKolkataTime($log['created_at'], $tz);
                                    [$tTime, $tDate] = explode('|', $timeParts, 2);

                                    $hasDetails = !empty($log['details']);
                                    $rowId = 'log-details-' . $log['id'];

                                    // Human-readable category label
                                    $catLabels = [
                                        'ai_call_alert'   => 'AI Alert',
                                        'ai_call_success' => 'AI Success',
                                        'ai_call_info'    => 'AI Info',
                                        'ai_request_raw'  => 'AI Request',
                                        'ai_response_raw' => 'AI Response',
                                        'ai_analyzer_error' => 'AI Analyzer Error',
                                    ];
                                    $catDisplay = $catLabels[$cat] ?? $log['category'];
                                ?>
                                    <tr class="log-row-header" <?php if ($hasDetails): ?>onclick="toggleDetails('<?php echo $rowId; ?>')" title="Click to expand details"<?php endif; ?>>
                                        <td class="log-time">
                                            <?php echo htmlspecialchars($tTime); ?><br>
                                            <span class="log-date"><?php echo htmlspecialchars($tDate); ?></span>
                                        </td>
                                        <td>
                                            <span class="category-badge <?php echo $badgeClass; ?>">
                                                <?php echo htmlspecialchars($catDisplay); ?>
                                            </span>
                                        </td>
                                        <td class="log-message"><?php echo htmlspecialchars($log['message']); ?></td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?php if ($logIsError): ?>
                                                <?php if ($isFixed === 1): ?>
                                                    <span class="status-fixed">
                                                        <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                        Fixed
                                                    </span>
                                                <?php else: ?>
                                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.3rem;">
                                                        <span class="status-unresolved">
                                                            <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                                            Unresolved
                                                        </span>
                                                        <form method="POST" action="index.php?route=admin/debug-center<?php echo !empty($selectedCategory) ? '&category=' . urlencode($selectedCategory) : ''; ?>" onclick="event.stopPropagation();">
                                                            <?php if (class_exists('Csrf')) echo Csrf::renderToken(); ?>
                                                            <input type="hidden" name="action" value="mark_fixed">
                                                            <input type="hidden" name="log_id" value="<?php echo (int)$log['id']; ?>">
                                                            <button type="submit" class="btn-fix">
                                                                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                                                Mark Fixed
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color: var(--gray-300); font-size: 0.9rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?php if ($hasDetails): ?>
                                                <span class="log-payload-icon" title="Has details">📄</span>
                                            <?php else: ?>
                                                <span class="log-no-payload">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if ($hasDetails): ?>
                                        <tr class="log-details-row" id="<?php echo $rowId; ?>">
                                            <td colspan="5">
                                                <div class="log-details-content">
                                                    <?php
                                                    $d = json_decode($log['details'], true);
                                                    $isAiLog = is_array($d) && isset($d['provider']);
                                                    $isSuccessStatus = ($d['status'] ?? '') === 'successful';
                                                    $isFailStatus = in_array($d['status'] ?? '', ['failed', 'empty_response']);
                                                    ?>

                                                    <?php if ($isAiLog): ?>
                                                        <!-- AI API Call Structured Details -->
                                                        <div style="margin-bottom: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--gray-100);">
                                                            <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-400);">AI API Transaction Details</span>
                                                        </div>
                                                        <div class="details-grid">
                                                            <span class="details-label">Provider</span>
                                                            <span class="details-value"><?php echo htmlspecialchars($d['provider'] ?? '—'); ?></span>

                                                            <span class="details-label">Model</span>
                                                            <span class="details-value" style="font-family: monospace; font-size: 0.8rem;"><?php echo htmlspecialchars($d['model'] ?? '—'); ?></span>

                                                            <span class="details-label">Process</span>
                                                            <span class="details-value"><?php echo htmlspecialchars($d['process'] ?? '—'); ?></span>

                                                            <span class="details-label">Result Status</span>
                                                            <span class="details-value <?php echo $isSuccessStatus ? 'success-val' : ($isFailStatus ? 'error-val' : ''); ?>">
                                                                <?php
                                                                $statusMap = [
                                                                    'successful'     => '✓ Successful',
                                                                    'failed'         => '✗ Failed',
                                                                    'empty_response' => '✗ Empty Response from API',
                                                                    'skipped'        => '⚠ Skipped (No valid API key)',
                                                                    'sent'           => '↑ Request sent',
                                                                ];
                                                                echo htmlspecialchars($statusMap[$d['status'] ?? ''] ?? ucfirst($d['status'] ?? '—'));
                                                                ?>
                                                            </span>

                                                            <?php
                                                            $errMsg = $d['error_message'] ?? '';
                                                            $showErrMsg = $errMsg && $errMsg !== '—' && !$isSuccessStatus;
                                                            ?>
                                                            <?php if ($showErrMsg): ?>
                                                                <span class="details-label">Error Message</span>
                                                                <span class="details-value error-val"><?php echo htmlspecialchars($errMsg); ?></span>
                                                            <?php endif; ?>

                                                            <span class="details-label">Date &amp; Time</span>
                                                            <span class="details-value"><?php echo htmlspecialchars($tDate . ', ' . $tTime . ' IST'); ?></span>
                                                        </div>
                                                        <?php if ($isSuccessStatus): ?>
                                                            <div style="margin-top: 0.6rem; padding: 0.4rem 0.7rem; background: var(--rx-cloud-white); border: 1px solid var(--rx-soft-blue); border-radius: 8px; color: var(--rx-deep-blue); font-size: 0.78rem; font-weight: 600;">
                                                                ✓ Content generated successfully — no errors.
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <!-- Generic/raw details -->
                                                        <?php if (is_array($d)): ?>
                                                            <div class="details-grid">
                                                                <?php foreach ($d as $k => $v): ?>
                                                                    <?php
                                                                    // Skip sensitive-looking keys
                                                                    $kl = strtolower($k);
                                                                    if (strpos($kl, 'key') !== false || strpos($kl, 'secret') !== false || strpos($kl, 'token') !== false || strpos($kl, 'password') !== false) continue;
                                                                    $displayVal = is_array($v) || is_object($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $v;
                                                                    // Truncate very long values
                                                                    if (strlen($displayVal) > 500) $displayVal = substr($displayVal, 0, 500) . '…';
                                                                    ?>
                                                                    <span class="details-label"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $k))); ?></span>
                                                                    <span class="details-value" style="<?php echo (strpos($kl, 'error') !== false || strpos($kl, 'fail') !== false) ? 'color:var(--red-600);font-weight:600;' : ''; ?>"><?php echo htmlspecialchars($displayVal); ?></span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <pre style="margin: 0; font-family: 'SF Mono','Fira Code',monospace; font-size: 0.78rem; white-space: pre-wrap; word-break: break-word; color: var(--gray-700);"><?php echo htmlspecialchars($log['details']); ?></pre>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleDetails(rowId) {
            const row = document.getElementById(rowId);
            if (row) {
                row.style.display = row.style.display === 'table-row' ? 'none' : 'table-row';
            }
        }
    </script>
</body>
</html>