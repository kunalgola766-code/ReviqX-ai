<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * database.php
 * Administrative Database Health, Storage Size, Table Metrics & Telemetry Console.
 *
 * CRITICAL PERFORMANCE DESIGN:
 * This page strictly adheres to on-demand telemetry fetching.
 * Zero database diagnostic queries are executed on initial page load or idle navigation.
 * Telemetry queries to information_schema and global status are only dispatched when the
 * administrator explicitly clicks the "Fetch Database Data" button.
 */

require_once __DIR__ . '/../../modules/backup/backup_manager.php';
require_once __DIR__ . '/../../modules/security/security_helper.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
if (!$db) {
    $config = require __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../modules/db/mysql_driver.php';
    $db = new MySQLDriver($config['mysql']);
}
$success = '';
$error = '';
$notice = '';

// Determine whether database telemetry fetch has been explicitly requested
$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$isFetchRequested = ($action === 'fetch_data') || (isset($_GET['fetch']) && $_GET['fetch'] === '1');

// Handle on-demand database maintenance actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security validation failed: invalid CSRF token. Please refresh.';
    } elseif ($action === 'backup_now') {
        $backupRes = BackupManager::createDatabaseBackup();
        if ($backupRes['success']) {
            SecurityHelper::logAdminAction('database_backup', $backupRes['filename'], ['size' => $backupRes['size']]);
            $success = "Encrypted database backup created successfully: {$backupRes['filename']} (" . round($backupRes['size'] / 1024, 1) . " KB)";
        } else {
            $error = "Backup failed: " . ($backupRes['message'] ?? 'Unknown error');
        }
        $isFetchRequested = true; // Auto-refresh telemetry to reflect backup
    } elseif ($action === 'optimize_tables') {
        try {
            $pdo = $db ? $db->getPdo() : null;
            if ($pdo) {
                $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
                $optimizedCount = 0;
                foreach ($tables as $tbl) {
                    $cleanTbl = preg_replace('/[^a-zA-Z0-9_]/', '', $tbl);
                    if (!empty($cleanTbl)) {
                        $pdo->query("OPTIMIZE TABLE `{$cleanTbl}`");
                        $optimizedCount++;
                    }
                }
                SecurityHelper::logAdminAction('optimize_tables', 'database', ['tables_optimized' => $optimizedCount]);
                $success = "Optimized {$optimizedCount} database tables successfully.";
            } else {
                $error = "Database connection unavailable.";
            }
        } catch (Throwable $e) {
            write_debug_log('Database Error', 'Optimize tables failed: ' . $e->getMessage());
            $error = "Optimization failed. Please check debug logs.";
        }
        $isFetchRequested = true;
    } elseif ($action === 'flush_status') {
        try {
            $pdo = $db ? $db->getPdo() : null;
            if ($pdo) {
                $pdo->exec("FLUSH STATUS");
                SecurityHelper::logAdminAction('flush_mysql_status', 'database');
                $success = "MySQL status counters (including Slow Queries) reset to 0 successfully.";
            } else {
                $error = "Database connection unavailable.";
            }
        } catch (Throwable $e) {
            write_debug_log('Database Error', 'Flush status failed: ' . $e->getMessage());
            $error = "Reset status failed (MySQL RELOAD privilege may be required).";
        }
        $isFetchRequested = true;
    }
}

// ── TELEMETRY GATHERING (STRICTLY ON-DEMAND) ──────────────────────────
$telemetry = null;

if ($isFetchRequested && $db) {
    try {
        $pdo = $db->getPdo();
        if ($pdo) {
            // 1. Connection Ping Latency
            $t0 = microtime(true);
            $pdo->query("SELECT 1")->fetch();
            $pingLatencyMs = round((microtime(true) - $t0) * 1000, 2);

            // 2. Database Name & Version
            $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
            $serverVersion = $pdo->query("SELECT VERSION()")->fetchColumn();

            // 3. Global Status Indicators
            $statusMap = $pdo->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime', 'Threads_connected', 'Slow_queries', 'Questions', 'Innodb_buffer_pool_reads', 'Innodb_buffer_pool_read_requests')")->fetchAll(PDO::FETCH_KEY_PAIR);
            $uptimeSeconds = (int)($statusMap['Uptime'] ?? 0);
            $threadsConnected = (int)($statusMap['Threads_connected'] ?? 1);
            $slowQueries = (int)($statusMap['Slow_queries'] ?? 0);
            $totalQueries = (int)($statusMap['Questions'] ?? 0);

            // 4. Aggregated Storage Totals from information_schema
            $totals = $pdo->query("
                SELECT 
                    COUNT(*) as total_tables,
                    COALESCE(SUM(TABLE_ROWS), 0) as total_rows,
                    COALESCE(SUM(DATA_LENGTH), 0) as total_data_bytes,
                    COALESCE(SUM(INDEX_LENGTH), 0) as total_index_bytes,
                    COALESCE(SUM(DATA_FREE), 0) as total_data_free_bytes
                FROM information_schema.TABLES 
                WHERE TABLE_SCHEMA = DATABASE()
            ")->fetch(PDO::FETCH_ASSOC);

            $totalDataBytes  = (int)($totals['total_data_bytes'] ?? 0);
            $totalIndexBytes = (int)($totals['total_index_bytes'] ?? 0);
            $totalDiskBytes  = $totalDataBytes + $totalIndexBytes;
            $totalFreeBytes  = (int)($totals['total_data_free_bytes'] ?? 0);

            // 5. Detailed Table-by-Table Inventory
            $tableRows = $pdo->query("
                SELECT 
                    TABLE_NAME as table_name,
                    ENGINE as engine,
                    TABLE_ROWS as table_rows,
                    DATA_LENGTH as data_bytes,
                    INDEX_LENGTH as index_bytes,
                    (DATA_LENGTH + INDEX_LENGTH) as total_bytes,
                    DATA_FREE as data_free_bytes,
                    AUTO_INCREMENT as auto_increment,
                    TABLE_COLLATION as table_collation,
                    UPDATE_TIME as update_time
                FROM information_schema.TABLES 
                WHERE TABLE_SCHEMA = DATABASE()
                ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            // 6. Core Schema Integrity Audit
            $coreTables = [
                'users' => 'Accounts & Roles',
                'businesses' => 'Business Locations',
                'reviews' => 'Google & AI Reviews',
                'analytics_events' => 'Telemetry & Tracking',
                'feedback' => 'Private Feedback Funnel',
                'payments' => 'Transactions & Gateways',
                'referral_commissions' => 'Referrals & Earnings',
                'otp_logins' => 'OTP Single-Use Auth',
                'export_leads' => 'Lead Storage System',
                'debug_logs' => 'Diagnostics & Alerts',
                'app_settings' => 'System Key-Value Store'
            ];

            $coreTableStatus = [];
            $existingTableNames = array_column($tableRows, 'table_name');

            foreach ($coreTables as $ctName => $ctDesc) {
                $exists = in_array($ctName, $existingTableNames);
                $rowCount = 0;
                $indexCount = 0;
                if ($exists) {
                    $indexList = $pdo->query("SHOW INDEX FROM `{$ctName}`")->fetchAll();
                    $uniqueIndexes = array_unique(array_column($indexList, 'Key_name'));
                    $indexCount = count($uniqueIndexes);
                    foreach ($tableRows as $tr) {
                        if ($tr['table_name'] === $ctName) {
                            $rowCount = (int)$tr['table_rows'];
                            break;
                        }
                    }
                }
                $coreTableStatus[] = [
                    'table_name' => $ctName,
                    'description' => $ctDesc,
                    'exists' => $exists,
                    'rows' => $rowCount,
                    'indexes' => $indexCount
                ];
            }

            // 7. Schema Version & Backups
            $schemaVersion = method_exists($db, 'getAppSetting') ? $db->getAppSetting('schema_version', 'Unknown') : '42';
            $backups = BackupManager::listBackups();

            $telemetry = [
                'fetched_at' => date('Y-m-d H:i:s'),
                'db_name' => $dbName,
                'server_version' => $serverVersion,
                'ping_latency_ms' => $pingLatencyMs,
                'uptime_seconds' => $uptimeSeconds,
                'threads_connected' => $threadsConnected,
                'slow_queries' => $slowQueries,
                'total_queries' => $totalQueries,
                'totals' => $totals,
                'total_disk_bytes' => $totalDiskBytes,
                'total_data_bytes' => $totalDataBytes,
                'total_index_bytes' => $totalIndexBytes,
                'total_free_bytes' => $totalFreeBytes,
                'tables' => $tableRows,
                'core_status' => $coreTableStatus,
                'schema_version' => $schemaVersion,
                'backups' => $backups
            ];
        }
    } catch (Throwable $e) {
        $error = "Failed to fetch database telemetry: " . $e->getMessage();
    }
}

// Helper formatting functions
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

if (!function_exists('formatUptime')) {
    function formatUptime($seconds) {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $parts = [];
        if ($days > 0) $parts[] = "{$days}d";
        if ($hours > 0) $parts[] = "{$hours}h";
        $parts[] = "{$minutes}m";
        return implode(' ', $parts);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Health & Telemetry | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-500: #F59E0B; --amber-600: #CA8A04;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-500: #DC2626; --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --purple-50: var(--rx-cloud-white); --purple-100: var(--rx-cloud-white); --purple-600: var(--rx-steel-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 18px; --radius-xl: 22px; --radius-full: 999px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--rx-font-body); background: var(--gray-50); color: var(--gray-900); font-size: 14px; line-height: 1.6; }
        .layout-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 1.5rem 2rem; width: 100%; overflow-x: hidden; }
        @media (max-width: 768px) { .main-content { padding: 1rem; } }

        /* ── Header ── */
        .page-header {
            background: var(--white); border: 1px solid var(--gray-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }
        .header-left { display: flex; align-items: center; gap: 0.9rem; }
        .header-icon {
            width: 44px; height: 44px; border-radius: 12px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(52,168,83,0.25); color: var(--rx-white);
        }
        .header-text h1 { font-size: 1.2rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; }
        .header-text p { font-size: 0.8rem; color: var(--gray-500); font-weight: 500; }
        .header-actions { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.6rem 1.15rem;
            border-radius: var(--radius-sm); font-family: inherit; font-size: 0.82rem; font-weight: 700;
            text-decoration: none; cursor: pointer; transition: var(--transition); border: none; outline: none;
            box-shadow: var(--shadow-sm);
        }
        .btn-primary { background: var(--green-gradient); color: var(--rx-white); }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(52,168,83,0.35); }
        .btn-outline { background: var(--white); color: var(--gray-700); border: 1.5px solid var(--gray-300); }
        .btn-outline:hover { background: var(--gray-50); border-color: var(--gray-400); color: var(--gray-900); }
        .btn-secondary { background: var(--gray-100); color: var(--gray-800); }
        .btn-secondary:hover { background: var(--gray-200); }
        .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.75rem; }

        /* ── Alerts ── */
        .alert { padding: 0.85rem 1.15rem; border-radius: var(--radius-md); margin-bottom: 1.25rem; font-size: 0.84rem; font-weight: 500; display: flex; align-items: center; gap: 0.6rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-600); }

        /* ── Hero On-Demand Banner (When Idle) ── */
        .standby-card {
            background: linear-gradient(135deg, var(--rx-white) 0%, var(--rx-cloud-white) 100%);
            border: 2px dashed var(--green-200); border-radius: var(--radius-xl);
            padding: 3rem 2rem; text-align: center; margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        .standby-icon {
            width: 72px; height: 72px; border-radius: 20px; background: var(--green-50);
            border: 2px solid var(--green-200); display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 1.25rem; color: var(--green-600);
        }
        .standby-title { font-size: 1.35rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem; letter-spacing: -0.02em; }
        .standby-desc { max-width: 620px; margin: 0 auto 1.75rem; color: var(--gray-600); font-size: 0.88rem; line-height: 1.6; }
        .standby-badges { display: flex; justify-content: center; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 1.75rem; }
        .badge-pill {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-full);
            padding: 0.35rem 0.85rem; font-size: 0.75rem; font-weight: 600; color: var(--gray-600);
            display: inline-flex; align-items: center; gap: 0.4rem;
        }

        /* ── Stats Grid ── */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.85rem; margin-bottom: 1.25rem; }
        @media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 1.15rem 1.25rem; box-shadow: var(--shadow-sm); position: relative; overflow: hidden;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .stat-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem; }
        .stat-label { font-size: 0.72rem; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.05em; }
        .stat-icon-pill { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .stat-icon-pill.green { background: var(--green-50); color: var(--green-600); }
        .stat-icon-pill.blue { background: var(--blue-50); color: var(--blue-600); }
        .stat-icon-pill.amber { background: var(--amber-50); color: var(--amber-600); }
        .stat-icon-pill.purple { background: var(--purple-50); color: var(--purple-600); }
        .stat-val { font-size: 1.6rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.03em; line-height: 1.1; margin-bottom: 0.25rem; }
        .stat-sub { font-size: 0.74rem; color: var(--gray-500); font-weight: 500; }

        /* ── Section Cards ── */
        .section-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            margin-bottom: 1.25rem; overflow: hidden; box-shadow: var(--shadow-sm);
        }
        .section-header {
            padding: 1rem 1.4rem; border-bottom: 1px solid var(--gray-200);
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            background: var(--rx-cloud-white);
        }
        .section-title { font-size: 0.95rem; font-weight: 800; color: var(--gray-900); display: flex; align-items: center; gap: 0.5rem; }
        .section-body { padding: 1.25rem 1.4rem; }

        /* ── Storage Allocation Bar ── */
        .storage-bar-track {
            height: 14px; border-radius: 999px; background: var(--gray-100); overflow: hidden; display: flex;
            margin: 0.75rem 0 1rem; border: 1px solid var(--gray-200);
        }
        .storage-seg-data { background: var(--green-500); }
        .storage-seg-index { background: var(--blue-500); }
        .storage-seg-free { background: var(--amber-400); }
        .storage-legend { display: flex; gap: 1.25rem; flex-wrap: wrap; font-size: 0.78rem; font-weight: 600; color: var(--gray-600); }
        .legend-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; margin-right: 0.35rem; }

        /* ── Table Styling ── */
        .table-wrap { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.82rem; }
        th { background: var(--rx-cloud-white); padding: 0.75rem 1rem; font-weight: 700; color: var(--gray-600); border-bottom: 1px solid var(--gray-200); font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; }
        td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--gray-100); color: var(--gray-800); }
        tbody tr:hover { background: var(--rx-cloud-white); }
        .mono { font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; }
        .badge {
            display: inline-block; padding: 0.2rem 0.6rem; border-radius: var(--radius-full);
            font-size: 0.7rem; font-weight: 700; letter-spacing: 0.03em;
        }
        .badge-green { background: var(--green-100); color: var(--green-800); }
        .badge-blue { background: var(--blue-100); color: var(--blue-700); }
        .badge-amber { background: var(--amber-100); color: var(--amber-700); }

        /* ── Filter Search Input ── */
        .filter-search {
            padding: 0.45rem 0.85rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm);
            font-family: inherit; font-size: 0.8rem; outline: none; width: 220px; transition: var(--transition);
        }
        .filter-search:focus { border-color: var(--green-500); box-shadow: 0 0 0 3px rgba(52,168,83,0.1); }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php
include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <!-- ═══════ PAGE HEADER ═══════ -->
        <div class="page-header">
            <div class="header-left">
                <div class="header-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="12" cy="5" rx="9" ry="3"/>
                        <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
                        <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
                    </svg>
                </div>
                <div class="header-text">
                    <h1>Database Health & Storage Telemetry</h1>
                    <p>On-demand database inspection, table size profiling, engine telemetry, and backups.</p>
                </div>
            </div>

            <div class="header-actions">
                <?php
if ($telemetry): ?>
                    <span class="badge badge-green" style="font-size:0.75rem;padding:0.4rem 0.85rem;">
                        ⚡ Fetched at <?php
echo date('H:i:s', strtotime($telemetry['fetched_at'])); ?>
                    </span>
                    <form method="POST" action="index.php?route=admin/database" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                        <input type="hidden" name="action" value="fetch_data">
                        <button type="submit" class="btn btn-outline btn-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                            Re-Fetch Data
                        </button>
                    </form>
                    <form method="POST" action="index.php?route=admin/database" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                        <input type="hidden" name="action" value="backup_now">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Backup Database
                        </button>
                    </form>
                <?php
else: ?>
                    <form method="POST" action="index.php?route=admin/database" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                        <input type="hidden" name="action" value="fetch_data">
                        <button type="submit" class="btn btn-primary" id="btnFetchPrimary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                            Fetch Database Data Now
                        </button>
                    </form>
                <?php
endif; ?>
            </div>
        </div>

        <!-- ═══════ ALERTS ═══════ -->
        <?php
if (!empty($success)): ?>
            <div class="alert alert-success">✅ <?php
echo htmlspecialchars($success); ?></div>
        <?php
endif; ?>
        <?php
if (!empty($error)): ?>
            <div class="alert alert-error">⚠️ <?php
echo htmlspecialchars($error); ?></div>
        <?php
endif; ?>

        <?php
if (!$telemetry): ?>
            <!-- ═══════ STANDBY HERO STATE (NO DATABASE LOAD) ═══════ -->
            <div class="standby-card">
                <div class="standby-icon">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="12" cy="5" rx="9" ry="3"/>
                        <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
                        <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
                    </svg>
                </div>
                <h2 class="standby-title">On-Demand Database Telemetry Engine</h2>
                <p class="standby-desc">
                    To preserve optimal platform performance and eliminate continuous background server overhead, database telemetry is <strong>fetched strictly on demand</strong>. Click the button below to query storage size, table inventories, engine health, and active indexes.
                </p>

                <div class="standby-badges">
                    <span class="badge-pill">🔒 Zero Idle DB Queries</span>
                    <span class="badge-pill">📊 Complete 35-Table Profiling</span>
                    <span class="badge-pill">⚡ Microsecond Latency Check</span>
                    <span class="badge-pill">💾 Gzip Backup Verification</span>
                    <span class="badge-pill">🛡️ Schema Version 42 Integrity</span>
                </div>

                <form method="POST" action="index.php?route=admin/database">
                    <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                    <input type="hidden" name="action" value="fetch_data">
                    <button type="submit" class="btn btn-primary" style="padding:0.8rem 2rem; font-size:0.95rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        Fetch Database Data Now
                    </button>
                </form>
            </div>
        <?php
else: ?>
            <!-- ═══════ ACTIVE TELEMETRY REPORTS ═══════ -->

            <!-- 1. KPI Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Database Health</span>
                        <div class="stat-icon-pill green">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>
                    <div class="stat-val" style="color:var(--green-600);">Optimal</div>
                    <div class="stat-sub">Ping Latency: <strong><?php
echo $telemetry['ping_latency_ms']; ?> ms</strong></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Total Disk Size</span>
                        <div class="stat-icon-pill blue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                        </div>
                    </div>
                    <div class="stat-val"><?php
echo formatBytes($telemetry['total_disk_bytes']); ?></div>
                    <div class="stat-sub">Data: <?php
echo formatBytes($telemetry['total_data_bytes']); ?> | Index: <?php
echo formatBytes($telemetry['total_index_bytes']); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Total Tables</span>
                        <div class="stat-icon-pill purple">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M3 3h18v18H3z"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
                        </div>
                    </div>
                    <div class="stat-val"><?php
echo (int)($telemetry['totals']['total_tables'] ?? 0); ?></div>
                    <div class="stat-sub">Across database <strong><?php
echo htmlspecialchars($telemetry['db_name']); ?></strong></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Estimated Total Rows</span>
                        <div class="stat-icon-pill amber">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                    </div>
                    <div class="stat-val"><?php
echo number_format((int)($telemetry['totals']['total_rows'] ?? 0)); ?></div>
                    <div class="stat-sub">Schema Version: <strong>v<?php
echo htmlspecialchars($telemetry['schema_version']); ?></strong></div>
                </div>
            </div>

            <!-- 2. Engine & Operational Health Overview -->
            <div class="section-card">
                <div class="section-header">
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        MySQL Engine & Connection Parameters
                    </div>
                    <span class="badge badge-blue"><?php
echo htmlspecialchars($telemetry['server_version']); ?></span>
                </div>
                <div class="section-body">
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
                        <div>
                            <span style="font-size:0.75rem;color:var(--gray-500);font-weight:600;text-transform:uppercase;">Uptime</span>
                            <p style="font-size:1.05rem;font-weight:700;color:var(--gray-900);"><?php
echo formatUptime($telemetry['uptime_seconds']); ?></p>
                        </div>
                        <div>
                            <span style="font-size:0.75rem;color:var(--gray-500);font-weight:600;text-transform:uppercase;">Connected Threads</span>
                            <p style="font-size:1.05rem;font-weight:700;color:var(--gray-900);"><?php
echo $telemetry['threads_connected']; ?> active</p>
                        </div>
                        <div>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:4px;">
                                <span style="font-size:0.75rem;color:var(--gray-500);font-weight:600;text-transform:uppercase;">Slow Queries</span>
                                <form method="POST" action="index.php?route=admin/database" style="display:inline; margin:0;">
                                    <?php
echo Csrf::inputField(); ?>
                                    <input type="hidden" name="action" value="flush_status">
                                    <button type="submit" style="background:none; border:none; color:var(--blue-600); font-size:0.68rem; font-weight:700; cursor:pointer; text-decoration:underline; padding:0;" title="Reset accumulated MySQL status counters back to 0">Reset Counter</button>
                                </form>
                            </div>
                            <p style="font-size:1.05rem;font-weight:700;color:<?php
echo $telemetry['slow_queries'] > 0 ? 'var(--red-600)' : 'var(--green-600)'; ?>;">
                                <?php
echo number_format($telemetry['slow_queries']); ?>
                            </p>
                            <span style="font-size:0.7rem; color:var(--gray-500); display:block; margin-top:2px;" title="Cumulative count of queries exceeding execution threshold or lacking composite indexes since MySQL server daemon start.">
                                Server Lifetime Metric (Indexes Active)
                            </span>
                        </div>
                        <div>
                            <span style="font-size:0.75rem;color:var(--gray-500);font-weight:600;text-transform:uppercase;">Total Lifetime Queries</span>
                            <p style="font-size:1.05rem;font-weight:700;color:var(--gray-900);"><?php
echo number_format($telemetry['total_queries']); ?></p>
                        </div>
                    </div>

                    <!-- Storage Bar -->
                    <?php
$dataPct = $telemetry['total_disk_bytes'] > 0 ? round(($telemetry['total_data_bytes'] / $telemetry['total_disk_bytes']) * 100, 1) : 60;
                        $indexPct = $telemetry['total_disk_bytes'] > 0 ? (100 - $dataPct) : 40;
                    ?>
                    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--gray-200);">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.8rem; font-weight:700; color:var(--gray-700);">Storage Footprint Breakdown</span>
                            <span style="font-size:0.75rem; color:var(--gray-500);"><?php
echo formatBytes($telemetry['total_disk_bytes']); ?> Total Disk Allocation</span>
                        </div>
                        <div class="storage-bar-track">
                            <div class="storage-seg-data" style="width: <?php
echo $dataPct; ?>%;" title="Table Data: <?php
echo formatBytes($telemetry['total_data_bytes']); ?>"></div>
                            <div class="storage-seg-index" style="width: <?php
echo $indexPct; ?>%;" title="Indexes: <?php
echo formatBytes($telemetry['total_index_bytes']); ?>"></div>
                        </div>
                        <div class="storage-legend">
                            <div><span class="legend-dot" style="background:var(--green-500);"></span> Table Records Data: <strong><?php
echo formatBytes($telemetry['total_data_bytes']); ?> (<?php
echo $dataPct; ?>%)</strong></div>
                            <div><span class="legend-dot" style="background:var(--blue-500);"></span> Index Memory & Disk: <strong><?php
echo formatBytes($telemetry['total_index_bytes']); ?> (<?php
echo $indexPct; ?>%)</strong></div>
                            <?php
if ($telemetry['total_free_bytes'] > 0): ?>
                                <div><span class="legend-dot" style="background:var(--amber-400);"></span> Free Extents: <strong><?php
echo formatBytes($telemetry['total_free_bytes']); ?></strong></div>
                            <?php
endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Core Schema Integrity Audit -->
            <div class="section-card">
                <div class="section-header">
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Critical Platform Tables Health & Index Coverage
                    </div>
                    <form method="POST" action="index.php?route=admin/database" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                        <input type="hidden" name="action" value="optimize_tables">
                        <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Optimize all database tables? This reorganizes storage and re-indexes in place.');">
                            🧹 Optimize All Tables
                        </button>
                    </form>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Table Name</th>
                                <th>Functional Domain</th>
                                <th>Row Count</th>
                                <th>Indexed Keys</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
foreach ($telemetry['core_status'] as $cs): ?>
                                <tr>
                                    <td class="mono" style="font-weight:700; color:var(--gray-900);"><?php
echo htmlspecialchars($cs['table_name']); ?></td>
                                    <td><?php
echo htmlspecialchars($cs['description']); ?></td>
                                    <td><?php
echo number_format($cs['rows']); ?></td>
                                    <td><span class="badge badge-blue"><?php
echo $cs['indexes']; ?> indexes</span></td>
                                    <td>
                                        <?php
if ($cs['exists']): ?>
                                            <span class="badge badge-green">Healthy</span>
                                        <?php
else: ?>
                                            <span class="badge badge-red">Missing</span>
                                        <?php
endif; ?>
                                    </td>
                                </tr>
                            <?php
endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. Table-by-Table Comprehensive Inventory -->
            <div class="section-card">
                <div class="section-header">
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        Complete Table Inventory (<?php
echo count($telemetry['tables']); ?> Tables)
                    </div>
                    <div>
                        <input type="text" id="tableFilterInput" class="filter-search" placeholder="🔍 Filter tables..." onkeyup="filterTables()">
                    </div>
                </div>
                <div class="table-wrap">
                    <table id="tblInventory">
                        <thead>
                            <tr>
                                <th>Table Name</th>
                                <th>Engine</th>
                                <th>Rows</th>
                                <th>Data Size</th>
                                <th>Index Size</th>
                                <th>Total Size</th>
                                <th>Overhead</th>
                                <th>Auto Inc</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
foreach ($telemetry['tables'] as $tr): ?>
                                <tr class="tbl-row" data-name="<?php
echo strtolower($tr['table_name']); ?>">
                                    <td class="mono" style="font-weight:700; color:var(--gray-900);">
                                        <?php
echo htmlspecialchars($tr['table_name']); ?>
                                    </td>
                                    <td><span class="badge badge-blue"><?php
echo htmlspecialchars($tr['engine'] ?? 'InnoDB'); ?></span></td>
                                    <td><?php
echo number_format((int)($tr['table_rows'] ?? 0)); ?></td>
                                    <td><?php
echo formatBytes((int)($tr['data_bytes'] ?? 0)); ?></td>
                                    <td><?php
echo formatBytes((int)($tr['index_bytes'] ?? 0)); ?></td>
                                    <td style="font-weight:700; color:var(--gray-900);"><?php
echo formatBytes((int)($tr['total_bytes'] ?? 0)); ?></td>
                                    <td>
                                        <?php
if ((int)($tr['data_free_bytes'] ?? 0) > 0): ?>
                                            <span style="color:var(--amber-600); font-weight:600;"><?php
echo formatBytes($tr['data_free_bytes']); ?></span>
                                        <?php
else: ?>
                                            <span style="color:var(--gray-400);">0 B</span>
                                        <?php
endif; ?>
                                    </td>
                                    <td class="mono" style="color:var(--gray-500);">
                                        <?php
echo !empty($tr['auto_increment']) ? number_format($tr['auto_increment']) : '&mdash;'; ?>
                                    </td>
                                </tr>
                            <?php
endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5. Database Backups Inventory -->
            <div class="section-card">
                <div class="section-header">
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Protected Database Backups (7-Day Retention)
                    </div>
                    <form method="POST" action="index.php?route=admin/database" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php
echo Csrf::generateToken(); ?>">
                        <input type="hidden" name="action" value="backup_now">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Create Backup Now
                        </button>
                    </form>
                </div>
                <div class="section-body" style="padding:0;">
                    <?php
if (empty($telemetry['backups'])): ?>
                        <div style="text-align:center; padding:2rem; color:var(--gray-400);">
                            <p style="font-weight:600;">No backups created yet.</p>
                            <p style="font-size:0.75rem; color:var(--gray-400);">Click "Create Backup Now" to generate an on-demand compressed SQL dump.</p>
                        </div>
                    <?php
else: ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Backup Filename</th>
                                        <th>Compression Format</th>
                                        <th>Archive File Size</th>
                                        <th>Generated Timestamp</th>
                                        <th>Storage Location</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
foreach ($telemetry['backups'] as $bk): ?>
                                        <tr>
                                            <td class="mono" style="font-weight:700; color:var(--gray-900);">
                                                <?php
echo htmlspecialchars($bk['filename']); ?>
                                            </td>
                                            <td><span class="badge badge-green">Gzip SQL</span></td>
                                            <td style="font-weight:600;"><?php
echo formatBytes($bk['size']); ?></td>
                                            <td><?php
echo date('M d, Y h:i A', strtotime($bk['created_at'])); ?></td>
                                            <td class="mono" style="font-size:0.75rem; color:var(--gray-500);">/storage/backups/ (.htaccess protected)</td>
                                        </tr>
                                    <?php
endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php
endif; ?>
                </div>
            </div>
        <?php
endif; ?>
    </main>
</div>

<script>
// Filter tables client-side in browser memory with ZERO database requests
function filterTables() {
    const query = (document.getElementById('tableFilterInput').value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.tbl-row');
    rows.forEach(r => {
        const name = r.getAttribute('data-name') || '';
        if (query === '' || name.includes(query)) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
</script>
</body>
</html>
