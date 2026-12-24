<?php
/**
 * exports.php
 * Admin Panel Advanced Export System to export combined user and business information.
 * Optimized with duplicate prevention, plain text phone formatting, custom filter parameters,
 * and exclusion of referral data, last login, onboarding, connected business date, and plan expiry date.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$pdo = $db->getPdo();

// The export option is strictly 100% READ-ONLY. No rows are deleted or edited in the database.
// All duplicate prevention is processed entirely in PHP memory on data extraction.

// 2. Retrieve filter parameters
$status       = $_GET['status'] ?? 'all';
$plan         = $_GET['plan'] ?? 'all';
$hasBusiness  = $_GET['has_business'] ?? 'all';
$gmb          = $_GET['gmb'] ?? 'all';
$regFrom      = $_GET['reg_from'] ?? '';
$regTo        = $_GET['reg_to'] ?? '';
$dedup        = $_GET['dedup'] ?? 'user_only';
$exportFormat = $_GET['export'] ?? '';

// 3. Build SQL query dynamically from export_leads datatable
$query = "
    SELECT 
        id,
        user_id,
        user_name,
        user_email,
        user_phone,
        account_status,
        registration_date,
        current_plan,
        business_id,
        business_name,
        business_website,
        business_address,
        business_phone,
        google_connected,
        is_deleted_account,
        deleted_at
    FROM export_leads
    WHERE 1=1
";
$params = [];

if ($status !== 'all') {
    if ($status === 'active') {
        $query .= " AND account_status = 'active' AND (is_deleted_account = 0 OR is_deleted_account IS NULL)";
    } elseif ($status === 'suspended') {
        $query .= " AND (account_status = 'suspended' OR account_status = 'inactive')";
    } elseif ($status === 'deleted') {
        $query .= " AND (account_status = 'deleted' OR is_deleted_account = 1)";
    }
}

if ($plan !== 'all') {
    if ($plan === 'Starter') {
        $query .= " AND (current_plan = 'Starter' OR current_plan = 'Monthly Plan')";
    } elseif ($plan === 'Individual') {
        $query .= " AND (current_plan = 'Individual' OR current_plan = 'Yearly Plan')";
    } else {
        $query .= " AND current_plan = :plan";
        $params['plan'] = $plan;
    }
}

if ($hasBusiness !== 'all') {
    if ($hasBusiness === 'yes') {
        $query .= " AND (business_name IS NOT NULL AND business_name != '')";
    } else {
        $query .= " AND (business_name IS NULL OR business_name = '')";
    }
}

if ($gmb !== 'all') {
    if ($gmb === 'connected') {
        $query .= " AND google_connected = 1";
    } else {
        $query .= " AND (google_connected = 0 OR google_connected IS NULL)";
    }
}

if (!empty($regFrom)) {
    $query .= " AND registration_date >= :reg_from";
    $params['reg_from'] = $regFrom . ' 00:00:00';
}
if (!empty($regTo)) {
    $query .= " AND registration_date <= :reg_to";
    $params['reg_to'] = $regTo . ' 23:59:59';
}

$query .= " ORDER BY registration_date DESC, id DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rawRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $rawRecords = [];
    $error = "Database query failed: " . $e->getMessage();
}

// 4. Duplicate Prevention Logic
$userHasBiz = [];
foreach ($rawRecords as $r) {
    $uid = $r['user_id'] ?: $r['user_email'];
    if (!empty(trim((string)$r['business_name']))) {
        $userHasBiz[$uid] = true;
    }
}

$records = [];
$seenKeys = [];

foreach ($rawRecords as $r) {
    $uid = $r['user_id'] ?: $r['user_email'];
    $bizName = trim((string)$r['business_name']);
    $hasBiz = !empty($bizName);

    // Discard redundant blank business records if the user has a real business in the dataset
    if (!$hasBiz && !empty($userHasBiz[$uid])) {
        continue;
    }

    if ($dedup === 'user_only') {
        // Strict 1 row per user account
        $key = (string)$uid;
    } else {
        // 1 row per unique user + business listing
        $key = $uid . '|' . strtolower($bizName);
    }

    if (isset($seenKeys[$key])) {
        continue;
    }
    $seenKeys[$key] = true;
    $records[] = $r;
}

// Quick metric counters for cards
$totalLeadsCount = count($records);
$activeAccountsCount = 0;
$withBizCount = 0;
$gmbCount = 0;
foreach ($records as $r) {
    if (($r['account_status'] ?? '') === 'active' && empty($r['is_deleted_account'])) {
        $activeAccountsCount++;
    }
    if (!empty(trim((string)$r['business_name']))) {
        $withBizCount++;
    }
    if (!empty($r['google_connected'])) {
        $gmbCount++;
    }
}

// Helpers for clean plain text export
if (!function_exists('cleanPlainText')) {
    function cleanPlainText($val) {
        if ($val === null || $val === '' || $val === 'N/A') return 'N/A';
        $t = trim((string)$val);
        return $t !== '' ? $t : 'N/A';
    }
}

if (!function_exists('formatCsvPhone')) {
    function formatCsvPhone($val) {
        $clean = cleanPlainText($val);
        if ($clean === 'N/A') return 'N/A';
        // ="..." formula string prevents Excel & Google Sheets from stripping leading zeroes,
        // converting to scientific notation, or throwing #NAME? formula errors
        return '="' . str_replace('"', '""', $clean) . '"';
    }
}

// 5. File Export Generation (CSV & Excel)
if (!empty($exportFormat) && in_array($exportFormat, ['csv', 'excel'])) {
    $filename = "Reviqx_AI_Export_" . date('Y-m-d_H-i-s');
    
    if ($exportFormat === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        // UTF-8 BOM for proper international character support in Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV headers with removed referral data, last login, onboarding, connected business date, and plan expiry date
        fputcsv($output, [
            'User Name',
            'User Email',
            'User Phone',
            'Business Name',
            'Business Website',
            'Business Address',
            'Business Phone',
            'Account Status',
            'Lead Type',
            'Current Plan',
            'Registration Date'
        ]);
        
        foreach ($records as $r) {
            fputcsv($output, [
                cleanPlainText($r['user_name']),
                cleanPlainText($r['user_email']),
                formatCsvPhone($r['user_phone']),
                cleanPlainText($r['business_name']),
                cleanPlainText($r['business_website']),
                cleanPlainText($r['business_address']),
                formatCsvPhone($r['business_phone']),
                ucfirst($r['account_status'] ?? 'Active'),
                !empty($r['is_deleted_account']) ? 'Deleted Account Lead' : 'Active Account',
                cleanPlainText($r['current_plan'] ?? 'Free Trial'),
                cleanPlainText($r['registration_date'])
            ]);
        }
        fclose($output);
        exit;
    } elseif ($exportFormat === 'excel') {
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"" . $filename . ".xls\"");
        header("Pragma: no-cache");
        header("Expires: 0");
        
        // Output as XLS-compatible HTML table with native plain text styling for phone numbers
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-type" content="text/html;charset=utf-8" /></head>';
        echo '<body>';
        echo '<table border="1">';
        echo '<tr style="background:#34A853; color:#fff; font-weight:bold;">';
        echo '<th>User Name</th><th>User Email</th><th>User Phone</th>';
        echo '<th>Business Name</th><th>Business Website</th><th>Business Address</th><th>Business Phone</th>';
        echo '<th>Account Status</th><th>Lead Type</th><th>Current Plan</th><th>Registration Date</th>';
        echo '</tr>';
        
        foreach ($records as $r) {
            $userPhone = cleanPlainText($r['user_phone']);
            $bizPhone  = cleanPlainText($r['business_phone']);
            echo '<tr>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['user_name'])) . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['user_email'])) . '</td>';
            echo '<td style="mso-number-format:\'@\';">' . htmlspecialchars($userPhone) . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['business_name'])) . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['business_website'])) . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['business_address'])) . '</td>';
            echo '<td style="mso-number-format:\'@\';">' . htmlspecialchars($bizPhone) . '</td>';
            echo '<td>' . htmlspecialchars(ucfirst($r['account_status'] ?? 'Active')) . '</td>';
            echo '<td>' . (!empty($r['is_deleted_account']) ? 'Deleted Account Lead' : 'Active Account') . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['current_plan'] ?? 'Free Trial')) . '</td>';
            echo '<td>' . htmlspecialchars(cleanPlainText($r['registration_date'])) . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        echo '</body>';
        echo '</html>';
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Data Export | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --white: var(--rx-white);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
        }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        /* Page Header Banner */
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
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-left { display: flex; align-items: center; gap: 1rem; }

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

        /* Stats Strip */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.15rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
        }
        .stat-card-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--green-50);
            color: var(--green-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .stat-card-val {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--gray-900);
            line-height: 1.1;
        }
        .stat-card-lbl {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-top: 0.15rem;
        }

        /* Filter Panel Card */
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
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .card h2 {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--gray-900);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-subtitle {
            font-size: 0.82rem;
            color: var(--gray-500);
            margin-top: 0.25rem;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .form-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--gray-700);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .form-control {
            padding: 0.6rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.12);
        }

        .date-presets {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
            padding: 0.75rem 1rem;
            background: var(--gray-50);
            border-radius: var(--radius-sm);
            border: 1px solid var(--gray-200);
        }
        .date-preset-btn {
            background: var(--white);
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
            padding: 0.28rem 0.65rem;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .date-preset-btn:hover {
            border-color: var(--green-500);
            color: var(--green-700);
            background: var(--green-50);
        }

        .button-group {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
            border-top: 1px solid var(--gray-100);
            padding-top: 1.25rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.65rem 1.25rem;
            font-size: 0.82rem;
            font-weight: 700;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            border: none;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(52,168,83,0.2);
        }

        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.35);
            transform: translateY(-1px);
        }

        .btn-excel {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(16,124,65,0.2);
        }
        .btn-excel:hover {
            box-shadow: 0 4px 14px rgba(16,124,65,0.35);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-200);
            color: var(--gray-900);
        }

        .btn-outline {
            background: var(--white);
            border: 1.5px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            border-color: var(--green-500);
            color: var(--green-700);
            background: var(--green-50);
        }

        /* Table Design */
        .table-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .table-wrapper { overflow-x: auto; margin-top: 1rem; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 0.8rem 0.95rem;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.82rem;
            vertical-align: middle;
        }

        th {
            font-weight: 700;
            color: var(--gray-500);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: var(--gray-50);
            border-top: 1px solid var(--gray-200);
            border-bottom: 1px solid var(--gray-200);
        }

        tbody tr:hover td { background: rgba(240, 253, 244, 0.4); }

        .badge {
            font-size: 0.65rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-weight: 800;
            display: inline-block;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-danger  { background: rgba(220, 38, 38, 0.1); color: rgb(220, 38, 38); border: 1px solid rgba(220, 38, 38, 0.2); }
        .badge-info    { background: var(--rx-cloud-white); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .badge-gray    { background: var(--gray-100); color: var(--gray-600); border: 1px solid var(--gray-200); }

        .phone-plain-text {
            font-family: var(--rx-font-body);
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--gray-700);
            background: var(--gray-50);
            padding: 0.15rem 0.45rem;
            border-radius: 4px;
            border: 1px solid var(--gray-200);
            display: inline-block;
            letter-spacing: 0.02em;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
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
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Advanced Data Export System</h1>
                        <p class="header-subtitle">Filter, preview, and extract clean customer accounts and business listings with zero duplicates.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--green-500);display:inline-block;box-shadow:0 0 0 2px rgba(52,168,83,0.2);"></span>
                    Ready to Export
                </div>
            </div>

            <!-- ═══════ METRIC STATS STRIP ═══════ -->
            <div class="stats-grid animate-fade">
                <div class="stat-card">
                    <div class="stat-card-icon"><i class="fa-solid fa-users"></i></div>
                    <div>
                        <div class="stat-card-val"><?php echo $totalLeadsCount; ?></div>
                        <div class="stat-card-lbl">Filtered Leads</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon" style="background:var(--rx-ice-blue); color:var(--rx-deep-blue);"><i class="fa-solid fa-circle-check"></i></div>
                    <div>
                        <div class="stat-card-val"><?php echo $activeAccountsCount; ?></div>
                        <div class="stat-card-lbl">Active Accounts</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue);"><i class="fa-solid fa-store"></i></div>
                    <div>
                        <div class="stat-card-val"><?php echo $withBizCount; ?></div>
                        <div class="stat-card-lbl">Business Profiles</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon" style="background:#FEF3C7; color:#D97706;"><i class="fa-brands fa-google"></i></div>
                    <div>
                        <div class="stat-card-val"><?php echo $gmbCount; ?></div>
                        <div class="stat-card-lbl">GMB Connected</div>
                    </div>
                </div>
            </div>

            <!-- ═══════ CONFIGURE EXPORT PARAMETERS ═══════ -->
            <div class="card animate-fade">
                <div class="card-header-flex">
                    <div>
                        <h2><i class="fa-solid fa-sliders" style="color:var(--green-500);"></i> Configure Export Parameters</h2>
                        <p class="card-subtitle">Set specific filter parameters below to extract precisely the targeted accounts you need.</p>
                    </div>
                    <div style="font-size:0.78rem; font-weight:700; color:var(--green-700); background:var(--green-50); border:1px solid var(--green-200); padding:0.35rem 0.75rem; border-radius:999px;">
                        <i class="fa-solid fa-shield-check"></i> Duplicate Prevention Active
                    </div>
                </div>
                
                <form method="GET" action="index.php" id="export-filter-form">
                    <input type="hidden" name="route" value="admin/exports">
                    
                    <div class="filter-grid">
                        <!-- User Account Status -->
                        <div class="form-group">
                            <label class="form-label" for="status"><i class="fa-solid fa-user-shield"></i> Account Status</label>
                            <select class="form-control" name="status" id="status">
                                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Accounts</option>
                                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active Accounts Only</option>
                                <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended / Inactive</option>
                                <option value="deleted" <?php echo $status === 'deleted' ? 'selected' : ''; ?>>Deleted Lead Accounts</option>
                            </select>
                        </div>

                        <!-- Subscription Plan Filter -->
                        <div class="form-group">
                            <label class="form-label" for="plan"><i class="fa-solid fa-tag"></i> Subscription Plan</label>
                            <select class="form-control" name="plan" id="plan">
                                <option value="all" <?php echo $plan === 'all' ? 'selected' : ''; ?>>All Plans</option>
                                <option value="Free Trial" <?php echo $plan === 'Free Trial' ? 'selected' : ''; ?>>Legacy access</option>
                                <option value="Starter" <?php echo $plan === 'Starter' ? 'selected' : ''; ?>>Starter (Monthly Plan)</option>
                                <option value="Individual" <?php echo $plan === 'Individual' ? 'selected' : ''; ?>>Individual (Yearly Plan)</option>
                                <option value="Pro_Monthly" <?php echo $plan === 'Pro_Monthly' ? 'selected' : ''; ?>>Pro Monthly Plan</option>
                                <option value="Pro_Quarterly" <?php echo $plan === 'Pro_Quarterly' ? 'selected' : ''; ?>>Pro Quarterly Plan</option>
                                <option value="Pro_Yearly" <?php echo $plan === 'Pro_Yearly' ? 'selected' : ''; ?>>Pro Yearly Plan</option>
                            </select>
                        </div>

                        <!-- Business Profile Status -->
                        <div class="form-group">
                            <label class="form-label" for="has_business"><i class="fa-solid fa-store"></i> Business Profile</label>
                            <select class="form-control" name="has_business" id="has_business">
                                <option value="all" <?php echo $hasBusiness === 'all' ? 'selected' : ''; ?>>All Profiles</option>
                                <option value="yes" <?php echo $hasBusiness === 'yes' ? 'selected' : ''; ?>>With Business Profile</option>
                                <option value="no" <?php echo $hasBusiness === 'no' ? 'selected' : ''; ?>>No Business Profile Yet</option>
                            </select>
                        </div>

                        <!-- GMB API Connection Status -->
                        <div class="form-group">
                            <label class="form-label" for="gmb"><i class="fa-brands fa-google"></i> Google GMB Connection</label>
                            <select class="form-control" name="gmb" id="gmb">
                                <option value="all" <?php echo $gmb === 'all' ? 'selected' : ''; ?>>All States</option>
                                <option value="connected" <?php echo $gmb === 'connected' ? 'selected' : ''; ?>>Google GMB Connected</option>
                                <option value="disconnected" <?php echo $gmb === 'disconnected' ? 'selected' : ''; ?>>Not Connected</option>
                            </select>
                        </div>

                        <!-- Deduplication Mode -->
                        <div class="form-group">
                            <label class="form-label" for="dedup"><i class="fa-solid fa-filter-circle-xmark"></i> Duplicate Prevention</label>
                            <select class="form-control" name="dedup" id="dedup">
                                <option value="user_only" <?php echo $dedup === 'user_only' ? 'selected' : ''; ?>>Strict (1 Row Per User Account)</option>
                                <option value="user_biz" <?php echo $dedup === 'user_biz' ? 'selected' : ''; ?>>1 Row Per Business Listing</option>
                            </select>
                        </div>

                        <!-- Registered From -->
                        <div class="form-group">
                            <label class="form-label" for="reg_from"><i class="fa-regular fa-calendar"></i> Registered From</label>
                            <input type="date" class="form-control" name="reg_from" id="reg_from" value="<?php echo htmlspecialchars($regFrom); ?>">
                        </div>

                        <!-- Registered To -->
                        <div class="form-group">
                            <label class="form-label" for="reg_to"><i class="fa-regular fa-calendar-check"></i> Registered To</label>
                            <input type="date" class="form-control" name="reg_to" id="reg_to" value="<?php echo htmlspecialchars($regTo); ?>">
                        </div>
                    </div>

                    <!-- Quick Date Presets -->
                    <div class="date-presets">
                        <span style="font-size:0.75rem; font-weight:700; color:var(--gray-600);"><i class="fa-solid fa-clock-rotate-left"></i> Date Presets:</span>
                        <button type="button" class="date-preset-btn" onclick="setDateRange('today')">Today</button>
                        <button type="button" class="date-preset-btn" onclick="setDateRange('7days')">Last 7 Days</button>
                        <button type="button" class="date-preset-btn" onclick="setDateRange('30days')">Last 30 Days</button>
                        <button type="button" class="date-preset-btn" onclick="setDateRange('this_month')">This Month</button>
                        <button type="button" class="date-preset-btn" onclick="setDateRange('clear')">All Time</button>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Apply Filters</button>
                        <a href="index.php?route=admin/exports" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i> Reset Filters</a>
                        <div style="margin-left:auto; display:flex; gap:0.65rem; flex-wrap:wrap;">
                            <button type="button" class="btn btn-primary" onclick="exportData('csv')">
                                <i class="fa-solid fa-file-csv"></i> Export CSV (<?php echo count($records); ?>)
                            </button>
                            <button type="button" class="btn btn-excel" onclick="exportData('excel')">
                                <i class="fa-solid fa-file-excel"></i> Export Excel (<?php echo count($records); ?>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ═══════ PREVIEW TABLE ═══════ -->
            <div class="table-card animate-fade">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                    <div>
                        <h3 style="font-size:1rem; font-weight:800; color:var(--gray-900); margin:0;">
                            Matching Records (<?php echo count($records); ?> found)
                        </h3>
                        <p style="font-size:0.76rem; color:var(--gray-500); margin:0.15rem 0 0;">
                            Phone numbers are formatted as plain text. Referral data, last login, onboarding, connected business date, and plan expiry date have been removed.
                        </p>
                    </div>
                    <span style="font-size:0.76rem; font-weight:700; color:var(--green-700); background:var(--green-50); border:1px solid var(--green-200); padding:0.25rem 0.65rem; border-radius:6px;">
                        Showing latest results
                    </span>
                </div>
                
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>User Profile</th>
                                <th>Business Information</th>
                                <th>Account Status</th>
                                <th>Lead Type</th>
                                <th>Current Plan</th>
                                <th>Registered Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($records)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:3rem; color:var(--gray-400);">
                                        <i class="fa-solid fa-inbox" style="font-size:2rem; margin-bottom:0.75rem; display:block; opacity:0.5;"></i>
                                        No records match the selected filter configuration.
                                    </td>
                                </tr>
                            <?php else: 
                                // Preview first 15 records for UI performance
                                $previewRecords = array_slice($records, 0, 15);
                                foreach ($previewRecords as $r):
                                    $userPhone = cleanPlainText($r['user_phone']);
                                    $bizPhone  = cleanPlainText($r['business_phone']);
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--gray-900); font-size:0.86rem;"><?php echo htmlspecialchars(cleanPlainText($r['user_name'])); ?></strong>
                                        <div style="font-size:0.76rem; color:var(--gray-500);"><?php echo htmlspecialchars(cleanPlainText($r['user_email'])); ?></div>
                                        <div style="margin-top:0.25rem;">
                                            <span class="phone-plain-text"><i class="fa-solid fa-phone" style="font-size:0.65rem; margin-right:3px; color:var(--green-600);"></i><?php echo htmlspecialchars($userPhone); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty(trim((string)$r['business_name']))): ?>
                                            <strong style="color:var(--gray-900);"><?php echo htmlspecialchars($r['business_name']); ?></strong>
                                            <?php if (!empty($r['business_website']) && $r['business_website'] !== 'N/A'): ?>
                                                <div style="font-size:0.73rem;"><a href="<?php echo htmlspecialchars($r['business_website']); ?>" target="_blank" style="color:var(--green-600); text-decoration:none;"><i class="fa-solid fa-link" style="font-size:0.65rem;"></i> <?php echo htmlspecialchars($r['business_website']); ?></a></div>
                                            <?php endif; ?>
                                            <?php if (!empty($r['business_address']) && $r['business_address'] !== 'N/A'): ?>
                                                <div style="font-size:0.73rem; color:var(--gray-500); line-height:1.3; margin-top:2px;"><i class="fa-solid fa-location-dot" style="font-size:0.65rem; color:var(--gray-400);"></i> <?php echo htmlspecialchars($r['business_address']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($bizPhone !== 'N/A'): ?>
                                                <div style="margin-top:0.2rem;"><span class="phone-plain-text" style="font-size:0.72rem;"><i class="fa-solid fa-phone-volume" style="font-size:0.62rem; margin-right:2px; color:var(--gray-500);"></i><?php echo htmlspecialchars($bizPhone); ?></span></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color:var(--gray-400); font-style:italic;">No business profile</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $st = strtolower($r['account_status'] ?? 'active');
                                            $badgeClass = ($st === 'active') ? 'badge-success' : (($st === 'deleted') ? 'badge-danger' : 'badge-gray');
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars(ucfirst($st)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['is_deleted_account'])): ?>
                                            <span class="badge badge-danger"><i class="fa-solid fa-trash-can" style="font-size:0.6rem;"></i> Deleted Lead</span>
                                        <?php else: ?>
                                            <span class="badge badge-success"><i class="fa-solid fa-circle-check" style="font-size:0.6rem;"></i> Active Account</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo htmlspecialchars(cleanPlainText($r['current_plan'] ?? 'Free Trial')); ?></span>
                                    </td>
                                    <td style="color:var(--gray-500); font-size:0.8rem; white-space:nowrap;">
                                        <?php echo !empty($r['registration_date']) ? date('M d, Y', strtotime($r['registration_date'])) : 'N/A'; ?>
                                        <div style="font-size:0.7rem; color:var(--gray-400);"><?php echo !empty($r['registration_date']) ? date('h:i A', strtotime($r['registration_date'])) : ''; ?></div>
                                    </td>
                                </tr>
                            <?php 
                                endforeach;
                                if (count($records) > 15):
                            ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; background:var(--gray-50); font-weight:600; color:var(--gray-500); font-size:0.82rem; padding:1rem;">
                                        <i class="fa-solid fa-ellipsis" style="margin-right:6px;"></i> Showing first 15 of <?php echo count($records); ?> records. Click <strong>Export CSV</strong> or <strong>Export Excel</strong> to download all records.
                                    </td>
                                </tr>
                            <?php 
                                endif;
                            endif; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function setDateRange(preset) {
            const fromInput = document.getElementById('reg_from');
            const toInput = document.getElementById('reg_to');
            const now = new Date();
            
            function formatDate(d) {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            if (preset === 'today') {
                const todayStr = formatDate(now);
                fromInput.value = todayStr;
                toInput.value = todayStr;
            } else if (preset === '7days') {
                const past = new Date();
                past.setDate(now.getDate() - 7);
                fromInput.value = formatDate(past);
                toInput.value = formatDate(now);
            } else if (preset === '30days') {
                const past = new Date();
                past.setDate(now.getDate() - 30);
                fromInput.value = formatDate(past);
                toInput.value = formatDate(now);
            } else if (preset === 'this_month') {
                const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                fromInput.value = formatDate(firstDay);
                toInput.value = formatDate(now);
            } else if (preset === 'clear') {
                fromInput.value = '';
                toInput.value = '';
            }
        }

        function exportData(format) {
            const form = document.getElementById('export-filter-form');
            
            // Build the URL with the export parameter
            const params = new URLSearchParams(new FormData(form));
            params.set('export', format);
            
            // Redirect user to download file
            window.location.href = 'index.php?' + params.toString();
        }
    </script>
</body>
</html>
