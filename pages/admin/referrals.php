<?php
/**
 * referrals.php
 * Admin Panel Referrals Console — Improved UI/UX matching platform design tokens and architecture.
 * Dedicated Referral Partners, 40% Commissions, and Payout Approvals.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db, $config;

$successMsg = '';
$errorMsg = '';

// Handle Withdrawal Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_withdrawal') {
    $withdrawalId = (int)($_POST['withdrawal_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $notes = trim($_POST['admin_notes'] ?? '');
    $isPartner = !empty($_POST['is_partner_withdrawal']);

    if ($withdrawalId && in_array($status, ['approved', 'completed', 'rejected'])) {
        $res = $db->updateWithdrawalStatus($withdrawalId, $status, $notes, $isPartner);
        if ($res) {
            SecurityHelper::logAdminAction('update_withdrawal_status', "Withdrawal #{$withdrawalId}", ['status' => $status, 'is_partner' => $isPartner]);
            $successMsg = "Withdrawal request #{$withdrawalId} successfully marked as " . strtoupper($status) . ".";
        } else {
            $errorMsg = "Failed to update withdrawal status. Please try again.";
        }
    }
}

$data = $db->getAllReferralsForAdmin();
$partners = $data['partners'] ?? [];
$commissions = $data['commissions'] ?? [];
$withdrawals = $data['withdrawals'] ?? [];
$metrics = $data['metrics'] ?? [];

$currentTab = $_GET['tab'] ?? 'partners';

// Count pending withdrawals
$pendingWithdrawalsCount = 0;
foreach ($withdrawals as $w) {
    if (($w['status'] ?? '') === 'pending') {
        $pendingWithdrawalsCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals Management | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-500: #F59E0B; --amber-600: #CA8A04; --amber-700: #B45309;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-200: #FECACA; --red-500: #DC2626; --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --teal-50: var(--rx-cloud-white); --teal-100: var(--rx-ice-blue); --teal-500: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 18px; --radius-xl: 22px; --radius-full: 999px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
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
        .main-content { flex: 1; padding: 1.5rem 2rem; width: 100%; overflow-x: hidden; }

        @media (max-width: 1024px) { .main-content { padding: 1.25rem 1.5rem; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; } }

        /* ── Page Header ── */
        .page-header {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.1rem 1.4rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .header-left { display: flex; align-items: center; gap: 0.85rem; }
        .header-icon {
            width: 42px; height: 42px; border-radius: 12px;
            background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; box-shadow: 0 4px 10px rgba(52,168,83,0.2);
            color: var(--rx-white); font-size: 1.1rem;
        }
        .header-text h1 { font-size: 1.18rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin: 0; }
        .header-text span { font-size: 0.78rem; color: var(--gray-500); font-weight: 500; }

        .btn-top-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
            padding: 0.55rem 1.1rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
        }
        .btn-top-action:hover {
            background: var(--green-100);
            border-color: var(--green-500);
        }

        /* ── Stats Row ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-bottom: 1.25rem;
        }
        @media (max-width: 900px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 500px) { .stats-row { grid-template-columns: 1fr; } }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.1rem 1.25rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 0.9rem;
            transition: var(--transition);
        }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }

        .stat-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.15rem; flex-shrink: 0;
        }
        .stat-icon.green { background: var(--green-50); color: var(--green-700); border: 1px solid var(--green-200); }
        .stat-icon.blue { background: var(--blue-50); color: var(--blue-600); border: 1px solid var(--blue-100); }
        .stat-icon.amber { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .stat-icon.teal { background: var(--teal-50); color: var(--teal-500); border: 1px solid var(--teal-100); }

        .stat-info { display: flex; flex-direction: column; }
        .stat-label { font-size: 0.72rem; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.04em; }
        .stat-val { font-size: 1.4rem; font-weight: 900; color: var(--gray-900); line-height: 1.2; }
        .stat-sub { font-size: 0.72rem; color: var(--gray-400); }

        /* ── Tabs Navigation ── */
        .tabs-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.4rem;
            margin-bottom: 1.25rem;
            box-shadow: var(--shadow-sm);
            overflow-x: auto;
        }

        .tab-link {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.6rem 1.15rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--gray-600);
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
        }
        .tab-link:hover { color: var(--green-700); background: var(--green-50); }
        .tab-link.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.25);
        }

        .tab-badge {
            background: rgba(0, 0, 0, 0.08);
            color: inherit;
            padding: 0.15rem 0.5rem;
            border-radius: var(--radius-full);
            font-size: 0.72rem;
            font-weight: 800;
        }
        .tab-link.active .tab-badge {
            background: rgba(255, 255, 255, 0.25);
            color: var(--rx-white);
        }
        .tab-badge.pending {
            background: var(--amber-500);
            color: var(--rx-white);
        }

        /* ── Filter / Search Bar ── */
        .filter-bar {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.85rem 1.2rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 250px;
            max-width: 450px;
        }
        .search-box i {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            font-size: 0.85rem;
        }
        .search-input {
            width: 100%;
            padding: 0.55rem 0.9rem 0.55rem 2.4rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--gray-900);
            background: var(--gray-50);
            transition: var(--transition);
        }
        .search-input:focus {
            outline: none;
            border-color: var(--green-500);
            background: var(--rx-white);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12);
        }

        /* ── Tables Card ── */
        .table-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table-wrap {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
            text-align: left;
        }

        th {
            background: var(--rx-cloud-white);
            color: var(--gray-600);
            font-weight: 700;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--gray-200);
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        td {
            padding: 0.9rem 1rem;
            border-bottom: 1px solid var(--gray-200);
            color: var(--gray-700);
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: var(--rx-cloud-white); }

        /* Partner Avatar */
        .partner-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .partner-av {
            width: 36px; height: 36px; border-radius: 10px;
            background: var(--green-gradient);
            color: var(--rx-white); font-weight: 800; font-size: 0.82rem;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .partner-meta { display: flex; flex-direction: column; }
        .partner-name { font-weight: 800; color: var(--gray-900); font-size: 0.88rem; }
        .partner-email { font-size: 0.74rem; color: var(--gray-500); }
        .partner-phone { font-size: 0.72rem; color: var(--gray-400); }

        /* Code Chip */
        .code-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--rx-cloud-white);
            border: 1px solid var(--gray-300);
            color: var(--gray-900);
            padding: 0.25rem 0.55rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
        }
        .code-chip:hover {
            background: var(--green-50);
            border-color: var(--green-500);
            color: var(--green-700);
        }

        /* Status Badges */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: var(--radius-full);
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .badge-active { background: var(--green-50); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-credited { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .badge-paid { background: var(--green-50); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-pending { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .badge-completed { background: var(--green-50); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-rejected { background: var(--red-50); color: var(--red-600); border: 1px solid var(--red-200); }

        /* Action Buttons */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: var(--transition);
        }
        .btn-approve {
            background: var(--green-50);
            color: var(--green-700);
            border-color: var(--green-200);
        }
        .btn-approve:hover {
            background: var(--green-500);
            color: var(--rx-white);
            border-color: var(--green-500);
        }
        .btn-reject {
            background: var(--red-50);
            color: var(--red-600);
            border-color: var(--red-200);
        }
        .btn-reject:hover {
            background: var(--red-500);
            color: var(--rx-white);
            border-color: var(--red-500);
        }

        .alert-toast {
            padding: 0.85rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.86rem;
            font-weight: 600;
        }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); }
        .alert-danger { background: var(--red-50); border: 1px solid var(--red-200); color: var(--red-600); }

        .empty-state {
            padding: 3.5rem 2rem;
            text-align: center;
            color: var(--gray-500);
        }
        .empty-state i {
            font-size: 2.2rem;
            color: var(--gray-300);
            margin-bottom: 0.75rem;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div class="header-text">
                        <h1>Referral Partners & Commissions</h1>
                        <span>Dedicated Partner System, 40% Commission Records & Payout Approvals</span>
                    </div>
                </div>
                <div style="display:flex;gap:0.75rem;align-items:center;">
                    <a href="<?php echo htmlspecialchars($config['app_url']); ?>/referral/signup/" target="_blank" class="btn-top-action" style="background:var(--rx-deep-blue);color:var(--rx-white);border-color:var(--rx-deep-blue);">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>New Partner Signup</span>
                    </a>
                </div>
            </div>

            <!-- Toast Messages -->
            <?php if (!empty($successMsg)): ?>
                <div class="alert-toast alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($successMsg); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($errorMsg)): ?>
                <div class="alert-toast alert-danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($errorMsg); ?></span>
                </div>
            <?php endif; ?>

            <!-- Metrics / Stats Row -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-label">Total Partners</span>
                        <span class="stat-val"><?php echo number_format($metrics['total_partners'] ?? 0); ?></span>
                        <span class="stat-sub">Active affiliate accounts</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-label">Referred Customers</span>
                        <span class="stat-val"><?php echo number_format($metrics['total_referred_customers'] ?? 0); ?></span>
                        <span class="stat-sub"><?php echo number_format($metrics['total_onboarded_businesses'] ?? 0); ?> onboarded businesses</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon teal">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-label">Commissions Paid</span>
                        <span class="stat-val">₹<?php echo number_format($metrics['total_commission_paid'] ?? 0, 2); ?></span>
                        <span class="stat-sub">40% cash disbursed</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon amber">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-label">Pending Payouts</span>
                        <span class="stat-val"><?php echo $pendingWithdrawalsCount; ?> Requests</span>
                        <span class="stat-sub">₹<?php echo number_format($metrics['total_commission_pending'] ?? 0, 2); ?> waiting approval</span>
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="tabs-nav">
                <a href="index.php?route=admin/referrals&tab=partners" class="tab-link <?php echo ($currentTab === 'partners') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Referral Partners</span>
                    <span class="tab-badge"><?php echo count($partners); ?></span>
                </a>

                <a href="index.php?route=admin/referrals&tab=commissions" class="tab-link <?php echo ($currentTab === 'commissions') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Commissions Ledger</span>
                    <span class="tab-badge"><?php echo count($commissions); ?></span>
                </a>

                <a href="index.php?route=admin/referrals&tab=withdrawals" class="tab-link <?php echo ($currentTab === 'withdrawals') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    <span>Withdrawal Requests</span>
                    <?php if ($pendingWithdrawalsCount > 0): ?>
                        <span class="tab-badge pending"><?php echo $pendingWithdrawalsCount; ?> pending</span>
                    <?php else: ?>
                        <span class="tab-badge"><?php echo count($withdrawals); ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Search / Filter Bar -->
            <div class="filter-bar">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="referralSearchInput" class="search-input" placeholder="Search by name, email, code, or details..." onkeyup="filterTableRows()">
                </div>
                <div style="font-size:0.8rem;color:var(--gray-500);font-weight:600;">
                    Tip: Click any code chip to copy referral link
                </div>
            </div>

            <!-- Tab 1: Partners Directory -->
            <?php if ($currentTab === 'partners'): ?>
                <div class="table-card">
                    <div class="table-wrap">
                        <table id="referralsTable">
                            <thead>
                                <tr>
                                    <th>Partner Name & Contact</th>
                                    <th>Referral Code</th>
                                    <th>Referred Users</th>
                                    <th>Businesses</th>
                                    <th>Total Commission</th>
                                    <th>Payout Destination</th>
                                    <th>Joined Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($partners)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <i class="fa-solid fa-handshake"></i>
                                                <div style="font-weight:700;color:var(--gray-700);">No Referral Partners registered yet</div>
                                                <div style="font-size:0.8rem;margin-top:0.25rem;">New partners will appear here automatically when they sign up.</div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($partners as $p): ?>
                                        <?php
                                        $initials = strtoupper(substr($p['name'] ?? 'P', 0, 2));
                                        $appUrl = rtrim($config['app_url'], '/');
                                        $refUrl = $appUrl . '/?ref=' . urlencode($p['referral_code']);
                                        ?>
                                        <tr class="searchable-row">
                                            <td>
                                                <div class="partner-cell">
                                                    <div class="partner-av"><?php echo htmlspecialchars($initials); ?></div>
                                                    <div class="partner-meta">
                                                        <span class="partner-name"><?php echo htmlspecialchars($p['name']); ?></span>
                                                        <span class="partner-email"><?php echo htmlspecialchars($p['email']); ?></span>
                                                        <?php if (!empty($p['phone'])): ?>
                                                            <span class="partner-phone"><i class="fa-solid fa-phone" style="font-size:0.65rem;"></i> <?php echo htmlspecialchars($p['phone']); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="code-chip" onclick="copyLink('<?php echo htmlspecialchars($refUrl); ?>', '<?php echo htmlspecialchars($p['referral_code']); ?>')" title="Click to copy link">
                                                    <i class="fa-solid fa-copy"></i>
                                                    <span><?php echo htmlspecialchars($p['referral_code']); ?></span>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-weight:800;color:var(--gray-900);"><?php echo (int)($p['referred_users_count'] ?? 0); ?></span>
                                                <span style="font-size:0.75rem;color:var(--gray-500);"> users</span>
                                            </td>
                                            <td>
                                                <span style="font-weight:800;color:var(--gray-900);"><?php echo (int)($p['onboarded_businesses_count'] ?? 0); ?></span>
                                                <span style="font-size:0.75rem;color:var(--gray-500);"> biz</span>
                                            </td>
                                            <td>
                                                <span style="font-weight:900;color:var(--green-700);font-size:0.95rem;">
                                                    ₹<?php echo number_format((float)($p['total_commission_earned'] ?? 0), 2); ?>
                                                </span>
                                            </td>
                                            <td style="font-size:0.78rem;">
                                                <?php if (!empty($p['upi_id'])): ?>
                                                    <div><strong>UPI:</strong> <code><?php echo htmlspecialchars($p['upi_id']); ?></code></div>
                                                <?php endif; ?>
                                                <?php if (!empty($p['account_number'])): ?>
                                                    <div><strong>A/C:</strong> <?php echo htmlspecialchars($p['account_number']); ?> (<?php echo htmlspecialchars($p['ifsc_code'] ?? ''); ?>)</div>
                                                <?php endif; ?>
                                                <?php if (empty($p['upi_id']) && empty($p['account_number'])): ?>
                                                    <span style="color:var(--gray-400);font-style:italic;">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size:0.78rem;color:var(--gray-500);">
                                                <?php echo !empty($p['created_at']) ? date('M d, Y', strtotime($p['created_at'])) : '—'; ?>
                                            </td>
                                            <td>
                                                <span class="badge-status badge-active">Active</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- Tab 2: Commissions Ledger -->
            <?php elseif ($currentTab === 'commissions'): ?>
                <div class="table-card">
                    <div class="table-wrap">
                        <table id="referralsTable">
                            <thead>
                                <tr>
                                    <th>Referral Partner</th>
                                    <th>Buyer User</th>
                                    <th>Purchased Plan</th>
                                    <th>Plan Price</th>
                                    <th>40% Commission</th>
                                    <th>Status</th>
                                    <th>Order Reference</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($commissions)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <i class="fa-solid fa-receipt"></i>
                                                <div style="font-weight:700;color:var(--gray-700);">No Referral Commissions recorded yet</div>
                                                <div style="font-size:0.8rem;margin-top:0.25rem;">Commissions will be logged when a referred business purchases any subscription.</div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($commissions as $c): ?>
                                        <tr class="searchable-row">
                                            <td>
                                                <div style="font-weight:800;color:var(--gray-900);"><?php echo htmlspecialchars($c['referrer_name'] ?? 'Partner'); ?></div>
                                                <div style="font-size:0.75rem;color:var(--gray-500);"><?php echo htmlspecialchars($c['referrer_email'] ?? ''); ?></div>
                                                <?php if (!empty($c['referral_code'])): ?>
                                                    <span style="font-size:0.7rem;color:var(--green-700);font-weight:700;">Code: <?php echo htmlspecialchars($c['referral_code']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="font-weight:700;color:var(--gray-900);"><?php echo htmlspecialchars($c['buyer_name'] ?? 'Customer'); ?></div>
                                                <div style="font-size:0.75rem;color:var(--gray-500);"><?php echo htmlspecialchars($c['buyer_email'] ?? ''); ?></div>
                                            </td>
                                            <td>
                                                <span style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($c['plan_name']); ?></span>
                                            </td>
                                            <td>
                                                ₹<?php echo number_format((float)$c['plan_price'], 2); ?>
                                            </td>
                                            <td>
                                                <span style="font-weight:900;color:var(--green-700);font-size:0.95rem;">
                                                    ₹<?php echo number_format((float)$c['commission_amount'], 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge-status <?php echo ($c['status'] === 'paid') ? 'badge-paid' : 'badge-credited'; ?>">
                                                    <?php echo ucfirst($c['status']); ?>
                                                </span>
                                            </td>
                                            <td style="font-family:monospace;font-size:0.75rem;">
                                                <?php echo htmlspecialchars($c['order_id'] ?? '—'); ?>
                                            </td>
                                            <td style="font-size:0.78rem;color:var(--gray-500);">
                                                <?php echo !empty($c['created_at']) ? date('M d, Y g:i A', strtotime($c['created_at'])) : '—'; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- Tab 3: Withdrawal Requests -->
            <?php elseif ($currentTab === 'withdrawals'): ?>
                <div class="table-card">
                    <div class="table-wrap">
                        <table id="referralsTable">
                            <thead>
                                <tr>
                                    <th>Partner Name</th>
                                    <th>Amount</th>
                                    <th>Payout Method</th>
                                    <th>Account / UPI Details</th>
                                    <th>Status</th>
                                    <th>Requested Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($withdrawals)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <i class="fa-solid fa-money-bill-transfer"></i>
                                                <div style="font-weight:700;color:var(--gray-700);">No withdrawal requests submitted yet</div>
                                                <div style="font-size:0.8rem;margin-top:0.25rem;">Withdrawals requested by partners will appear here for one-click approval.</div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($withdrawals as $w): ?>
                                        <?php
                                        $isPartnerWithdrawal = !empty($w['is_partner_withdrawal']);
                                        ?>
                                        <tr class="searchable-row">
                                            <td>
                                                <div style="font-weight:800;color:var(--gray-900);"><?php echo htmlspecialchars($w['user_name'] ?? 'Partner'); ?></div>
                                                <div style="font-size:0.75rem;color:var(--gray-500);"><?php echo htmlspecialchars($w['user_email'] ?? ''); ?></div>
                                                <?php if (!empty($w['referral_code'])): ?>
                                                    <span style="font-size:0.72rem;color:var(--green-700);font-weight:700;">Code: <?php echo htmlspecialchars($w['referral_code']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span style="font-size:1.05rem;font-weight:900;color:var(--gray-900);">
                                                    ₹<?php echo number_format((float)$w['amount'], 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-weight:700;"><?php echo htmlspecialchars($w['payout_method']); ?></span>
                                            </td>
                                            <td style="font-size:0.8rem;">
                                                <?php 
                                                $details = json_decode($w['payout_details'] ?? '', true);
                                                if (is_array($details)) {
                                                    if (!empty($details['upi_id'])) echo "<div><strong>UPI:</strong> <code>" . htmlspecialchars($details['upi_id']) . "</code></div>";
                                                    if (!empty($details['account_number'])) {
                                                        echo "<div><strong>A/C:</strong> " . htmlspecialchars($details['account_number']) . "</div>";
                                                        echo "<div><strong>IFSC:</strong> " . htmlspecialchars($details['ifsc_code'] ?? '') . " (" . htmlspecialchars($details['bank_name'] ?? '') . ")</div>";
                                                    }
                                                } else {
                                                    echo htmlspecialchars($w['payout_details'] ?? '—');
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge-status <?php echo ($w['status'] === 'completed') ? 'badge-completed' : (($w['status'] === 'rejected') ? 'badge-rejected' : 'badge-pending'); ?>">
                                                    <?php echo ucfirst($w['status']); ?>
                                                </span>
                                            </td>
                                            <td style="font-size:0.78rem;color:var(--gray-500);">
                                                <?php echo !empty($w['requested_at']) ? date('M d, Y g:i A', strtotime($w['requested_at'])) : '—'; ?>
                                            </td>
                                            <td>
                                                <?php if ($w['status'] === 'pending'): ?>
                                                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                                                        <form method="POST" action="index.php?route=admin/referrals&tab=withdrawals" style="display:inline;">
                                                            <input type="hidden" name="action" value="update_withdrawal">
                                                            <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>">
                                                            <input type="hidden" name="is_partner_withdrawal" value="<?php echo $isPartnerWithdrawal ? '1' : '0'; ?>">
                                                            <input type="hidden" name="status" value="completed">
                                                            <input type="hidden" name="admin_notes" value="Processed via UPI / Bank transfer">
                                                            <button type="submit" class="btn-action btn-approve" onclick="return confirm('Confirm payout of ₹<?php echo number_format($w['amount'], 2); ?> completed?');">
                                                                <i class="fa-solid fa-check"></i> Mark Paid
                                                            </button>
                                                        </form>

                                                        <form method="POST" action="index.php?route=admin/referrals&tab=withdrawals" style="display:inline;">
                                                            <input type="hidden" name="action" value="update_withdrawal">
                                                            <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>">
                                                            <input type="hidden" name="is_partner_withdrawal" value="<?php echo $isPartnerWithdrawal ? '1' : '0'; ?>">
                                                            <input type="hidden" name="status" value="rejected">
                                                            <input type="hidden" name="admin_notes" value="Declined by administrator">
                                                            <button type="submit" class="btn-action btn-reject" onclick="return confirm('Reject this withdrawal request?');">
                                                                <i class="fa-solid fa-xmark"></i> Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="font-size:0.76rem;color:var(--gray-500);font-weight:600;">
                                                        <i class="fa-solid fa-circle-check" style="color:var(--green-500);"></i> Completed
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Client-side Search and Copy Script -->
    <script>
    function filterTableRows() {
        var input = document.getElementById("referralSearchInput");
        var filter = input.value.toLowerCase();
        var rows = document.querySelectorAll(".searchable-row");

        rows.forEach(function(row) {
            var text = row.textContent || row.innerText;
            if (text.toLowerCase().indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    function copyLink(link, code) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(link).then(function() {
                alert("Referral link copied for code: " + code);
            });
        } else {
            prompt("Copy referral link:", link);
        }
    }
    </script>
</body>
</html>
