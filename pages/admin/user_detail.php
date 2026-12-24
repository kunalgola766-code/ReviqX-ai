<?php
/**
 * user_detail.php
 * Administrative view for a single user's detailed information.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$planMonthlyName     = $db->getAppSetting('plan_monthly_name', 'Monthly Plan');
$planMonthlyPrice    = $db->getAppSetting('plan_monthly_price', '499');
$planYearlyName      = $db->getAppSetting('plan_yearly_name', 'Yearly Plan');
$planYearlyPrice     = $db->getAppSetting('plan_yearly_price', '1999');
$planProMonthlyName  = $db->getAppSetting('plan_pro_monthly_name', 'Pro Monthly Plan');
$planProMonthlyPrice = $db->getAppSetting('plan_pro_monthly_price', null);
$planProYearlyName   = $db->getAppSetting('plan_pro_yearly_name', 'Pro Yearly Plan');
$planProYearlyPrice  = $db->getAppSetting('plan_pro_yearly_price', null);

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = $db->getUserById($userId);

if (!$user) {
    echo "User not found.";
    exit;
}


$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_plan') {
    if (!Csrf::validateRequest()) {
        $error = "Security check failed: invalid CSRF token. Please refresh the page.";
    } elseif (($user['role'] ?? '') === 'admin') {
        $error = "System Administrator accounts are locked to Admin only and cannot be converted to another plan.";
    } else {
        $plan = trim($_POST['payment_plan'] ?? 'Unpaid');
        if (preg_match('/^(agency|multi[- ]?business)/i', $plan)) { http_response_code(400); exit('Invalid plan.'); }
        $status = trim($_POST['plan_status'] ?? 'active');
        $expiresAt = trim($_POST['plan_expires_at'] ?? '');
        
        if ($plan === 'Unpaid') {
            $status = 'inactive';
            $expiresAt = null;
        }
        if (empty($expiresAt)) {
            $expiresAt = null;
        } else {
            $expiresAt = date('Y-m-d H:i:s', strtotime($expiresAt));
        }
        
        if (in_array(strtolower($plan), ['free trial', 'free plan', 'trial', 'free'], true)) {
            if (!in_array(strtolower($user['payment_plan'] ?? ''), ['free trial', 'free plan', 'trial', 'free'], true)) {
                http_response_code(400);
                exit('New complimentary subscriptions are disabled.');
            }
            $plan = $user['payment_plan'];
            $expiresAt = $user['plan_expires_at'] ?? null;
            if (empty($expiresAt) || strtotime($expiresAt) <= time()) $status = 'expired';
        }

        try {
            $db->updateUserPlanDetails($userId, $plan, $status, $expiresAt);
            // Refresh status in database
            $db->updateUserStatus($userId, ($status === 'active' || $plan === 'Unpaid' ? 'active' : 'suspended'));
            $success = "User subscription and account status updated successfully.";
            // Refresh user info
            $user = $db->getUserById($userId);
        } catch (Exception $e) {
            $error = "Failed to update subscription details: " . $e->getMessage();
        }
    }
}

// Fetch connected business location if any
$business = $db->getBusinessByOwnerId($userId);
$metrics = null;
if ($business) {
    $metrics = $db->getMetricsByPlaceId($business['place_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile Details | Admin Console</title>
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
            --amber-700: #B45309;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --teal-400: var(--rx-deep-blue);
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

        /* ── Details Grid ── */
        .details-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 1.25rem;
        }

        @media (max-width: 900px) { .details-grid { grid-template-columns: 1fr; } }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.25rem;
        }

        .card h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card h4 {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 0.75rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-100);
        }

        /* ── Meta List ── */
        .meta-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .meta-item {
            font-size: 0.85rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 0.6rem;
            border-bottom: 1px solid var(--gray-100);
            gap: 0.75rem;
        }
        .meta-item:last-child { border-bottom: none; padding-bottom: 0; }

        .meta-label {
            color: var(--gray-400);
            font-weight: 500;
            flex-shrink: 0;
        }

        .meta-value {
            font-weight: 600;
            color: var(--gray-900);
            text-align: right;
            word-break: break-all;
        }

        .meta-value.mono {
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.78rem;
            color: var(--gray-500);
        }

        /* ── Badges ── */
        .badge {
            font-size: 0.65rem;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            display: inline-block;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); }
        .badge-danger  { background: var(--red-100); color: var(--red-600); }
        .badge-info    { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-teal    { background: rgba(20,184,166,0.1); color: var(--rx-deep-blue); border: 1px solid rgba(20,184,166,0.2); }

        /* ── Activity Item ── */
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-100);
            gap: 1rem;
        }
        .activity-item:last-child { border-bottom: none; }

        .activity-item .activity-title {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--gray-900);
        }

        .activity-item .activity-desc {
            color: var(--gray-400);
            font-size: 0.75rem;
            margin-top: 0.15rem;
        }

        .activity-item .activity-time {
            color: var(--gray-300);
            font-size: 0.75rem;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .activity-item code {
            background: var(--gray-100);
            padding: 0.1rem 0.35rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-family: 'SF Mono', 'Fira Code', monospace;
            color: var(--gray-500);
        }

        /* ── Stat Highlights ── */
        .stat-highlight {
            color: var(--green-500);
            font-weight: 700;
        }

        .stat-highlight-amber {
            color: var(--amber-600);
            font-weight: 700;
        }

        .muted-text {
            color: var(--gray-400);
            font-style: italic;
            font-size: 0.85rem;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.6rem 1.2rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        .btn-outline {
            background: var(--rx-white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        .btn-outline:hover {
            border-color: var(--green-500);
            color: var(--green-500);
        }

        .btn-danger-outline {
            background: var(--rx-white);
            color: var(--red-600);
            border: 1px solid var(--red-500);
        }
        .btn-danger-outline:hover {
            background: var(--red-50);
            border-color: var(--red-600);
            color: var(--red-600);
        }

        .btn-full { width: 100%; margin-top: 1rem; }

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
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                    <div class="header-banner-info">
                        <h1><?php echo htmlspecialchars($user['name']); ?></h1>
                        <p class="header-subtitle">User account details · <?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
                <a href="index.php?route=admin/users" class="btn btn-outline" style="font-size:0.82rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Back to Users
                </a>
            </div>

            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <!-- ═══════ SYSTEM ADMIN PROFILE (CLEAN - NO OPTIONS OR STATUS INFORMATION) ═══════ -->
                <div class="animate-fade d1" style="max-width: 680px; margin: 1rem 0;">
                    <div class="card" style="border: 1px solid var(--gray-200); border-radius: var(--radius-lg); padding: 2rem; background: var(--white); box-shadow: var(--shadow-sm);">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--gray-100);">
                            <div style="width: 56px; height: 56px; border-radius: 50%; background: linear-gradient(135deg, var(--rx-navy) 0%, var(--rx-navy) 100%); display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 800; color: var(--rx-white);">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h2 style="font-size: 1.2rem; font-weight: 800; color: var(--gray-900); margin: 0;"><?php echo htmlspecialchars($user['name']); ?></h2>
                                <p style="font-size: 0.85rem; color: var(--gray-500); margin: 2px 0 6px 0;"><?php echo htmlspecialchars($user['email']); ?></p>
                                <span class="badge" style="background: var(--rx-navy); color: var(--rx-white); padding: 0.25rem 0.75rem; font-size: 0.72rem; letter-spacing: 0.05em;">System Admin</span>
                            </div>
                        </div>
                        <ul class="meta-list">
                            <li class="meta-item">
                                <span class="meta-label">User ID</span>
                                <span class="meta-value">#<?php echo $user['id']; ?></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Full Name</span>
                                <span class="meta-value"><strong><?php echo htmlspecialchars($user['name']); ?></strong></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Email Address</span>
                                <span class="meta-value"><?php echo htmlspecialchars($user['email']); ?></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Role</span>
                                <span class="meta-value"><span class="badge" style="background: var(--rx-navy); color: var(--rx-white);">System Admin</span></span>
                            </li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                <div class="details-grid">

                    <!-- ═══════ LEFT COLUMN ═══════ -->
                    <div class="animate-fade d1">

                        <!-- Account Credentials -->
                        <div class="card">
                            <h3>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Account Credentials
                            </h3>
                            <ul class="meta-list">
                                <li class="meta-item">
                                    <span class="meta-label">User ID</span>
                                    <span class="meta-value">#<?php echo $user['id']; ?></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Full Name</span>
                                    <span class="meta-value"><strong><?php echo htmlspecialchars($user['name']); ?></strong></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Email Address</span>
                                    <span class="meta-value"><?php echo htmlspecialchars($user['email']); ?></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Phone Number</span>
                                    <span class="meta-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not Provided'); ?></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Role</span>
                                    <span class="meta-value"><span class="badge badge-info"><?php echo strtoupper($user['role']); ?></span></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Subscription</span>
                                    <span class="meta-value"><span class="badge badge-teal"><?php echo htmlspecialchars($user['payment_plan'] ?? 'Free Plan'); ?></span></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Google Linked</span>
                                    <span class="meta-value"><?php echo !empty($user['google_id']) ? 'Yes (' . htmlspecialchars($user['google_email']) . ')' : 'No'; ?></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Account Status</span>
                                    <span class="meta-value">
                                        <span class="badge <?php echo ($user['status'] === 'active') ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo strtoupper($user['status']); ?>
                                        </span>
                                    </span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Registered</span>
                                    <span class="meta-value"><?php echo date('M d, Y h:i A', strtotime($user['created_at'])); ?></span>
                                </li>
                            </ul>
                        </div>

                        <!-- Edit Subscription Plan -->
                        <div class="card">
                            <h3>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                Manage Plan &amp; Subscription
                            </h3>
                            
                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success" style="padding: 0.5rem 0.75rem; font-size: 0.8rem; margin-bottom: 1rem;"><?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger" style="padding: 0.5rem 0.75rem; font-size: 0.8rem; margin-bottom: 1rem;"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <form method="POST" style="display:flex; flex-direction:column; gap: 0.75rem;">
                                <?php echo Csrf::inputField(); ?>
                                <input type="hidden" name="action" value="update_plan">
                                
                                <div style="display:flex; flex-direction:column; gap: 0.25rem;">
                                    <label style="font-size:0.75rem; font-weight:600; color:var(--gray-500);">Select Plan</label>
                                    <select name="payment_plan" class="form-control" style="width:100%; padding:0.5rem; border-radius:var(--radius-sm); border:1px solid var(--gray-200); font-family:inherit; font-size:0.85rem;">
                                        <option value="Unpaid" <?= $user['payment_plan'] === 'Unpaid' ? 'selected' : '' ?>>Awaiting payment</option>
                                        <?php if (in_array($user['payment_plan'], ['Free Trial', 'Free Plan'], true)): ?>
                                            <option value="<?= htmlspecialchars($user['payment_plan']) ?>" selected>Legacy access</option>
                                        <?php endif; ?>
                                        <option value="Starter" <?php echo ($user['payment_plan'] === 'Starter') ? 'selected' : ''; ?>><?php echo htmlspecialchars($planMonthlyName); ?> (₹<?php echo htmlspecialchars($planMonthlyPrice); ?>/mo)</option>
                                        <option value="Individual" <?php echo ($user['payment_plan'] === 'Individual') ? 'selected' : ''; ?>><?php echo htmlspecialchars($planYearlyName); ?> (₹<?php echo htmlspecialchars($planYearlyPrice); ?>/yr)</option>
                                        <option value="Pro_Monthly" <?php echo ($user['payment_plan'] === 'Pro_Monthly') ? 'selected' : ''; ?>><?php echo htmlspecialchars($planProMonthlyName); ?> (₹<?php echo htmlspecialchars($planProMonthlyPrice); ?>/mo) - With AI Reply</option>
                                        <option value="Pro_Quarterly" <?= $user['payment_plan'] === 'Pro_Quarterly' ? 'selected' : '' ?>>Pro Quarterly (₹<?= htmlspecialchars((string)$db->getAppSetting('plan_pro_quarterly_price')) ?>/3 months) - With AI Reply</option>
                                        <option value="Pro_Yearly" <?php echo ($user['payment_plan'] === 'Pro_Yearly') ? 'selected' : ''; ?>><?php echo htmlspecialchars($planProYearlyName); ?> (₹<?php echo htmlspecialchars($planProYearlyPrice); ?>/yr) - With AI Reply</option>
                                    </select>
                                </div>

                                <div style="display:flex; flex-direction:column; gap: 0.25rem;">
                                    <label style="font-size:0.75rem; font-weight:600; color:var(--gray-500);">Plan Status</label>
                                    <select name="plan_status" class="form-control" style="width:100%; padding:0.5rem; border-radius:var(--radius-sm); border:1px solid var(--gray-200); font-family:inherit; font-size:0.85rem;">
                                        <option value="active" <?php echo ($user['plan_status'] === 'active' || empty($user['plan_status'])) ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($user['plan_status'] === 'inactive') ? 'selected' : ''; ?>>Inactive / Disabled</option>
                                        <option value="expired" <?php echo ($user['plan_status'] === 'expired') ? 'selected' : ''; ?>>Expired</option>
                                    </select>
                                </div>

                                <div style="display:flex; flex-direction:column; gap: 0.25rem;">
                                    <label style="font-size:0.75rem; font-weight:600; color:var(--gray-500);">Plan Expiry Date</label>
                                    <?php 
                                    $expiryVal = '';
                                    if (!empty($user['plan_expires_at'])) {
                                        $expiryVal = date('Y-m-d\TH:i', strtotime($user['plan_expires_at']));
                                    }
                                    ?>
                                    <input type="datetime-local" name="plan_expires_at" value="<?php echo $expiryVal; ?>" class="form-control" style="width:100%; padding:0.5rem; border-radius:var(--radius-sm); border:1px solid var(--gray-200); font-family:inherit; font-size:0.85rem;">
                                </div>

                                <button type="submit" class="btn btn-primary" style="margin-top:0.5rem; padding:0.6rem; font-size:0.85rem; font-weight:700;">Save Subscription Changes</button>
                            </form>
                        </div>

                        <!-- Activity Log -->
                        <div class="card">
                            <h3>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                Activity Log
                            </h3>
                            <div class="activity-item">
                                <div>
                                    <div class="activity-title">Login successful</div>
                                    <div class="activity-desc">Auth session started</div>
                                </div>
                                <span class="activity-time">Today</span>
                            </div>
                            <?php if ($business): ?>
                                <div class="activity-item">
                                    <div>
                                        <div class="activity-title">Business Onboarding Completed</div>
                                        <div class="activity-desc">Registered Place ID <code><?php echo htmlspecialchars(substr($business['place_id'], 0, 16)); ?>…</code></div>
                                    </div>
                                    <span class="activity-time"><?php echo date('M d, Y', strtotime($business['created_at'])); ?></span>
                                </div>
                                <div class="activity-item">
                                    <div>
                                        <div class="activity-title">QR Flyer Generated</div>
                                        <div class="activity-desc">Review PDF poster initialized</div>
                                    </div>
                                    <span class="activity-time"><?php echo date('M d, Y', strtotime($business['created_at'])); ?></span>
                                </div>
                            <?php else: ?>
                                <div class="activity-item">
                                    <div>
                                        <div class="activity-title" style="color: var(--gray-400); font-weight: 400;">No locations registered yet</div>
                                        <div class="activity-desc">Onboarding is pending</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ═══════ RIGHT COLUMN ═══════ -->
                    <div class="animate-fade d2">

                        <!-- Associated Location -->
                        <div class="card">
                            <h3>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                Associated Location
                            </h3>
                            <?php if (!$business): ?>
                                <p class="muted-text">This user has not onboarded or registered a business yet.</p>
                            <?php else: ?>
                                <ul class="meta-list">
                                    <li class="meta-item">
                                        <span class="meta-label">Business Name</span>
                                        <span class="meta-value"><strong><?php echo htmlspecialchars($business['business_name']); ?></strong></span>
                                    </li>
                                    <li class="meta-item">
                                        <span class="meta-label">Place ID</span>
                                        <span class="meta-value mono"><?php echo htmlspecialchars($business['place_id']); ?></span>
                                    </li>
                                    <li class="meta-item">
                                        <span class="meta-label">Industry</span>
                                        <span class="meta-value"><span class="badge badge-info"><?php echo htmlspecialchars($business['business_type']); ?></span></span>
                                    </li>
                                </ul>

                                <h4>Funnel Performance</h4>
                                <ul class="meta-list">
                                    <li class="meta-item">
                                        <span class="meta-label">Funnel Clicks</span>
                                        <span class="meta-value"><strong><?php echo number_format($metrics['clicks']); ?></strong></span>
                                    </li>
                                    <li class="meta-item">
                                        <span class="meta-label">Google Redirects</span>
                                        <span class="meta-value stat-highlight"><strong><?php echo number_format($metrics['redirects']); ?></strong></span>
                                    </li>
                                    <li class="meta-item">
                                        <span class="meta-label">Conversion Rate</span>
                                        <span class="meta-value stat-highlight" style="font-size:1rem;"><?php echo $metrics['conversion_rate']; ?>%</span>
                                    </li>
                                </ul>

                                <a href="index.php?route=admin/business-detail&place_id=<?php echo $business['place_id']; ?>" class="btn btn-primary btn-full">View Business Location Record</a>
                            <?php endif; ?>
                        </div>

                        <!-- Danger Zone -->
                        <?php if ($user['id'] !== (int)$_SESSION['user']['id']): ?>
                            <div class="card" style="border-color: rgba(220, 38, 38, 0.2); background: rgba(254, 242, 242, 0.3);">
                                <h3 style="color: var(--red-600);">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    Danger Zone
                                </h3>
                                <p style="font-size: 0.8rem; color: var(--gray-500); margin-bottom: 1rem; line-height: 1.4;">Permanently delete this user account, their connected businesses, feedback, and all associated metric data. This action is irreversible.</p>
                                <a href="index.php?route=admin/users&delete_id=<?php echo $user['id']; ?>" 
                                   class="btn btn-danger-outline" 
                                   style="width: 100%; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;"
                                   onclick="return confirm('Are you absolutely sure you want to permanently delete <?php echo htmlspecialchars(addslashes($user['name'])); ?>? This will delete all their business locations, review data, and analytics events. This action CANNOT be undone.');">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                    Delete User Account
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>