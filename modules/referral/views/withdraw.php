<?php
/**
 * withdraw.php
 * Referral Payout & Withdrawal page with UPI, Bank details and ₹1,000 minimum limit.
 * Standardized with the Business Owner Console design system.
 */

require_once __DIR__ . '/../../../modules/auth/auth.php';

$isPartnerAuth = isset($_SESSION['referral_partner']);
if (!$isPartnerAuth) {
    if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
        // Allow admin preview
    } else {
        redirect('/?route=referral/login');
    }
}

global $db, $config;
if ($isPartnerAuth) {
    $partnerId = (int)$_SESSION['referral_partner']['id'];
    $stats = $db->getReferralPartnerStats($partnerId);
    $payoutDetails = $db->getReferralPartnerPayoutDetails($partnerId) ?: [];
    $withdrawals = $db->getReferralPartnerWithdrawals($partnerId);
} else {
    $userId = (int)$_SESSION['user']['id'];
    $stats = $db->getReferralStats($userId);
    $payoutDetails = $db->getReferralPayoutDetails($userId) ?: [];
    $withdrawals = $db->getUserReferralWithdrawals($userId);
}

$successMsg = '';
$errorMsg = '';

// Handle Payout Details Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_details') {
    $fullName = trim($_POST['full_name'] ?? '');
    $upiId = trim($_POST['upi_id'] ?? '');
    $bankName = trim($_POST['bank_name'] ?? '');
    $accountNum = trim($_POST['account_number'] ?? '');
    $ifscCode = strtoupper(trim($_POST['ifsc_code'] ?? ''));

    if (empty($fullName)) {
        $errorMsg = "Please enter your full name as per bank records.";
    } elseif (empty($upiId) && empty($accountNum)) {
        $errorMsg = "Please provide either a UPI ID or Bank Account Number.";
    } else {
        if ($isPartnerAuth) {
            $saved = $db->saveReferralPartnerPayoutDetails($partnerId, [
                'full_name' => $fullName,
                'upi_id' => $upiId,
                'bank_name' => $bankName,
                'account_number' => $accountNum,
                'ifsc_code' => $ifscCode
            ]);
            if ($saved) {
                $successMsg = "Payout details saved successfully!";
                $payoutDetails = $db->getReferralPartnerPayoutDetails($partnerId) ?: [];
            } else {
                $errorMsg = "Failed to save payout details. Please try again.";
            }
        } else {
            $saved = $db->saveReferralPayoutDetails($userId, [
                'full_name' => $fullName,
                'upi_id' => $upiId,
                'bank_name' => $bankName,
                'account_number' => $accountNum,
                'ifsc_code' => $ifscCode
            ]);
            if ($saved) {
                $successMsg = "Payout details saved successfully!";
                $payoutDetails = $db->getReferralPayoutDetails($userId) ?: [];
            } else {
                $errorMsg = "Failed to save payout details. Please try again.";
            }
        }
    }
}

// Handle Withdrawal Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_withdrawal') {
    $amount = (float)($_POST['amount'] ?? 0);
    $method = trim($_POST['payout_method'] ?? 'UPI');

    if (empty($payoutDetails['full_name'])) {
        $errorMsg = "Please complete and save your payout details before requesting a withdrawal.";
    } elseif ($method === 'UPI' && empty($payoutDetails['upi_id'])) {
        $errorMsg = "Please save your UPI ID before requesting a UPI withdrawal.";
    } elseif ($method === 'Bank Transfer' && (empty($payoutDetails['account_number']) || empty($payoutDetails['ifsc_code']))) {
        $errorMsg = "Please save your Bank Account Number and IFSC Code before requesting Bank Transfer.";
    } else {
        $details = [
            'name' => $payoutDetails['full_name'] ?? '',
            'method' => $method,
            'upi_id' => $payoutDetails['upi_id'] ?? '',
            'bank_name' => $payoutDetails['bank_name'] ?? '',
            'account_number' => $payoutDetails['account_number'] ?? '',
            'ifsc_code' => $payoutDetails['ifsc_code'] ?? ''
        ];
        if ($isPartnerAuth) {
            $res = $db->requestReferralPartnerWithdrawal($partnerId, $amount, $method, $details);
            if ($res['success']) {
                $successMsg = "Withdrawal request for ₹" . number_format($amount, 2) . " submitted successfully! Our team will process it within 24-48 business hours.";
                $stats = $db->getReferralPartnerStats($partnerId);
                $withdrawals = $db->getReferralPartnerWithdrawals($partnerId);
            } else {
                $errorMsg = $res['error'] ?? "Failed to request withdrawal.";
            }
        } else {
            $res = $db->requestReferralWithdrawal($userId, $amount, $method, $details);
            if ($res['success']) {
                $successMsg = "Withdrawal request for ₹" . number_format($amount, 2) . " submitted successfully! Our team will process it within 24-48 business hours.";
                $stats = $db->getReferralStats($userId);
                $withdrawals = $db->getUserReferralWithdrawals($userId);
            } else {
                $errorMsg = $res['error'] ?? "Failed to request withdrawal.";
            }
        }
    }
}

$availableBalance = (float)($stats['available_balance'] ?? 0);
$canWithdraw = ($availableBalance >= 1000.0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawals &amp; Payouts | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --green-50: #F0FDF4; --green-100: #DCFCE7; --green-200: #BBF7D0;
            --green-500: #34A853; --green-600: #2D9248; --green-700: #15803D;
            --green-gradient: linear-gradient(135deg, #34A853 0%, #2D9248 100%);
            --gray-50: #F9FAFB; --gray-100: #F3F4F6; --gray-200: #E5E7EB; --gray-300: #D1D5DB;
            --gray-400: #9CA3AF; --gray-500: #6B7280; --gray-600: #4B5563; --gray-700: #374151;
            --gray-900: #111827;
            --white: #FFFFFF;
            --radius-md: 14px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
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

        .page-header-banner {
            background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }
        .header-banner-left { display: flex; align-items: center; gap: 0.75rem; }
        .header-banner-icon {
            width: 44px; height: 44px; border-radius: 12px; background: var(--white);
            border: 1px solid var(--green-200); display: flex; align-items: center; justify-content: center;
            color: var(--green-600); font-size: 1.2rem; flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(52,168,83,0.12);
        }
        .header-banner-title { font-size: 1.25rem; font-weight: 800; color: var(--gray-900); line-height: 1.2; margin: 0; }
        .header-banner-subtitle { font-size: 0.8rem; color: var(--gray-500); margin: 0.15rem 0 0; }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.15rem;
            margin-bottom: 1.75rem;
        }
        .metric-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.35rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            transition: transform 0.15s ease;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            border-color: var(--green-200);
        }
        .metric-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.65rem;
        }
        .metric-label {
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .metric-icon-wrap {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .metric-value {
            font-size: 1.85rem !important;
            font-weight: 800 !important;
            color: var(--gray-900);
            line-height: 1.15 !important;
            margin-bottom: 0.3rem !important;
            letter-spacing: -0.03em !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            background-clip: unset !important;
            -webkit-text-fill-color: currentColor !important;
            display: block !important;
        }
        .metric-footer {
            font-size: 0.72rem;
            color: var(--gray-500);
            font-weight: 500;
        }

        .grid-layout {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 900px) {
            .grid-layout { grid-template-columns: 1fr; }
        }

        .content-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            margin-bottom: 1.5rem;
        }
        .card-header-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .card-desc {
            font-size: 0.82rem;
            color: var(--gray-500);
            margin-bottom: 1.25rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; gap: 0; }
        }

        .input-group {
            margin-bottom: 1rem;
        }
        .input-label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 0.35rem;
        }
        .text-input, .select-input {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1.5px solid var(--gray-200);
            border-radius: 9px;
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--gray-900);
            background: #fff;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .text-input:focus, .select-input:focus {
            border-color: var(--green-500);
        }

        .btn-action {
            padding: 0.7rem 1.15rem;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: all 0.15s ease;
        }
        .btn-primary {
            background: var(--green-gradient);
            color: #fff;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }
        .btn-primary:hover {
            box-shadow: 0 6px 16px rgba(52,168,83,0.32);
            transform: translateY(-1px);
        }
        .btn-primary:disabled {
            background: #9CA3AF;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }
        .data-table th {
            text-align: left;
            padding: 0.65rem 0.85rem;
            background: var(--gray-50);
            color: var(--gray-600);
            font-weight: 700;
            border-bottom: 1.5px solid var(--gray-200);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .data-table td {
            padding: 0.85rem 0.85rem;
            border-bottom: 1px solid var(--gray-100);
            color: var(--gray-800);
        }
        .data-table tr:hover td {
            background: #F8FCF9;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
        }
        .badge-status.approved, .badge-status.completed { background: #DCFCE7; color: #15803D; }
        .badge-status.pending { background: #FEF9C3; color: #854D0E; }
        .badge-status.rejected { background: #FEF2F2; color: #DC2626; }

        .alert-box {
            padding: 0.75rem 1rem;
            border-radius: 9px;
            font-size: 0.82rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .alert-box.success { background: #DCFCE7; border: 1px solid #BBF7D0; color: #15803D; }
        .alert-box.error { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; }

        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--gray-400);
        }
        .empty-state i { font-size: 2.2rem; margin-bottom: 0.65rem; color: var(--gray-300); }
        .empty-state p { font-size: 0.85rem; margin: 0; }
    </style>
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <!-- Header Banner -->
        <header class="page-header-banner">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </div>
                <div>
                    <h1 class="header-banner-title">Withdrawals &amp; Payouts</h1>
                    <p class="header-banner-subtitle">
                        Manage your settlement accounts (UPI &amp; Bank) and submit withdrawal requests.
                    </p>
                </div>
            </div>
            <div>
                <span class="badge-status <?php echo $canWithdraw ? 'approved' : 'pending'; ?>" style="font-size:0.78rem;padding:0.4rem 0.85rem;">
                    <?php echo $canWithdraw ? '✓ Ready for Withdrawal' : 'Min ₹1,000 threshold'; ?>
                </span>
            </div>
        </header>

        <?php if (!empty($successMsg)): ?>
            <div class="alert-box success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?php echo htmlspecialchars($successMsg); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert-box error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($errorMsg); ?></span>
            </div>
        <?php endif; ?>

        <!-- 3 Metrics -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Available Balance</span>
                    <div class="metric-icon-wrap" style="background:#DCFCE7;color:#15803D;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:#15803D;">₹<?php echo number_format($availableBalance, 2); ?></div>
                <div class="metric-footer">Minimum withdrawal limit: ₹1,000.00</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total Withdrawn</span>
                    <div class="metric-icon-wrap" style="background:#EFF6FF;color:#2563EB;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <div class="metric-value">₹<?php echo number_format($stats['total_paid'] ?? 0, 2); ?></div>
                <div class="metric-footer">Successfully settled to your account</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total 40% Commission</span>
                    <div class="metric-icon-wrap" style="background:#FEF9C3;color:#CA8A04;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:var(--green-600);">₹<?php echo number_format($stats['total_earned'] ?? 0, 2); ?></div>
                <div class="metric-footer">Lifetime revenue from referrals</div>
            </div>
        </div>

        <div class="grid-layout">

            <!-- Left: Request Withdrawal & Payout Details -->
            <div>
                <!-- Request Withdrawal Form -->
                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-hand-holding-dollar" style="color: var(--green-600);"></i>
                        Submit Withdrawal Request
                    </div>
                    <p class="card-desc">
                        Payouts are verified and transferred directly to your saved UPI or Bank Account within 24-48 hours.
                    </p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="request_withdrawal">

                        <div class="form-row">
                            <div class="input-group">
                                <label class="input-label" for="amount">Withdrawal Amount (₹)</label>
                                <input type="number" id="amount" name="amount" min="1000" max="<?php echo max(1000, $availableBalance); ?>" step="0.01" value="<?php echo max(1000, $availableBalance); ?>" required class="text-input" <?php echo !$canWithdraw ? 'disabled' : ''; ?>>
                            </div>

                            <div class="input-group">
                                <label class="input-label" for="payout_method">Payout Method</label>
                                <select id="payout_method" name="payout_method" class="select-input" <?php echo !$canWithdraw ? 'disabled' : ''; ?>>
                                    <option value="UPI" <?php echo !empty($payoutDetails['upi_id']) ? 'selected' : ''; ?>>UPI Transfer (Google Pay / PhonePe / Paytm)</option>
                                    <option value="Bank Transfer" <?php echo empty($payoutDetails['upi_id']) && !empty($payoutDetails['account_number']) ? 'selected' : ''; ?>>Direct Bank Transfer (NEFT / IMPS)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn-action btn-primary" style="width:100%;" <?php echo !$canWithdraw ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Submit Withdrawal Request</span>
                        </button>

                        <?php if (!$canWithdraw): ?>
                            <small style="display:block;margin-top:0.45rem;color:#DC2626;font-size:0.75rem;text-align:center;">
                                Minimum ₹1,000 balance required to request a payout.
                            </small>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Saved Payout Details Form -->
                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-building-columns" style="color: var(--green-600);"></i>
                        Settlement Account Details
                    </div>
                    <p class="card-desc">
                        Provide your verified beneficiary information. Ensure names match your bank passbook/UPI record.
                    </p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_details">

                        <div class="input-group">
                            <label class="input-label" for="full_name">Beneficiary Full Name *</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($payoutDetails['full_name'] ?? ''); ?>" required placeholder="e.g. Rahul Sharma" class="text-input">
                        </div>

                        <div class="input-group">
                            <label class="input-label" for="upi_id">UPI ID (VPA)</label>
                            <input type="text" id="upi_id" name="upi_id" value="<?php echo htmlspecialchars($payoutDetails['upi_id'] ?? ''); ?>" placeholder="e.g. rahul@okaxis, 9876543210@paytm" class="text-input">
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label class="input-label" for="bank_name">Bank Name</label>
                                <input type="text" id="bank_name" name="bank_name" value="<?php echo htmlspecialchars($payoutDetails['bank_name'] ?? ''); ?>" placeholder="e.g. HDFC Bank, SBI" class="text-input">
                            </div>

                            <div class="input-group">
                                <label class="input-label" for="account_number">Bank Account Number</label>
                                <input type="text" id="account_number" name="account_number" value="<?php echo htmlspecialchars($payoutDetails['account_number'] ?? ''); ?>" placeholder="e.g. 50100234567890" class="text-input">
                            </div>
                        </div>

                        <div class="input-group">
                            <label class="input-label" for="ifsc_code">IFSC Code</label>
                            <input type="text" id="ifsc_code" name="ifsc_code" value="<?php echo htmlspecialchars($payoutDetails['ifsc_code'] ?? ''); ?>" placeholder="e.g. HDFC0001234" class="text-input" style="text-transform:uppercase;">
                        </div>

                        <button type="submit" class="btn-action btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Save Settlement Details
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right: Payout Rules & Instructions -->
            <div>
                <div class="content-card" style="background: var(--green-50); border-color: var(--green-200);">
                    <div class="card-header-title" style="color: var(--green-800);">
                        <i class="fa-solid fa-shield-halved"></i>
                        Payout Policies
                    </div>
                    <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.8rem; color: var(--green-800); line-height: 1.65;">
                        <li><strong>Minimum Payout:</strong> ₹1,000.00 accumulated in available balance.</li>
                        <li><strong>Processing Turnaround:</strong> Payouts are reviewed and dispatched within 24 to 48 business hours.</li>
                        <li><strong>Supported Modes:</strong> UPI (Instant) and NEFT/IMPS Bank Transfer.</li>
                        <li><strong>Zero Fees:</strong> 100% of your requested commission is disbursed with zero transaction deductions.</li>
                    </ul>
                </div>

                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-headset" style="color: var(--green-600);"></i>
                        Partner Support
                    </div>
                    <p style="font-size:0.82rem;color:var(--gray-600);line-height:1.5;margin-bottom:0.75rem;">
                        Have questions about your commission calculations or settlement status? Reach out to our partner affiliate desk.
                    </p>
                    <?php global $config; $refSupportHost = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com'; ?>
                    <a href="mailto:support@<?php echo htmlspecialchars($refSupportHost); ?>" class="btn-action" style="background:#F3F4F6;color:var(--gray-800);text-decoration:none;border:1px solid #D1D5DB;width:100%;">
                        <i class="fa-solid fa-envelope"></i> Contact Affiliate Support
                    </a>
                </div>
            </div>

        </div>

        <!-- Withdrawal History Table -->
        <div class="content-card">
            <div class="card-header-title" style="margin-bottom: 1rem;">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--green-600);"></i>
                Withdrawal History (<?php echo count($withdrawals); ?>)
            </div>

            <?php if (!empty($withdrawals)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Requested Date</th>
                                <th>Amount</th>
                                <th>Payout Mode</th>
                                <th>Status</th>
                                <th>Processed Date</th>
                                <th>Admin Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($withdrawals as $w): ?>
                                <tr>
                                    <td><strong>#WTH-<?php echo (int)$w['id']; ?></strong></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($w['requested_at'])); ?></td>
                                    <td style="font-weight: 800; color: #15803D;">₹<?php echo number_format((float)$w['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($w['payout_method']); ?></td>
                                    <td>
                                        <span class="badge-status <?php echo htmlspecialchars($w['status']); ?>">
                                            <?php echo ucfirst($w['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo !empty($w['processed_at']) ? date('M d, Y', strtotime($w['processed_at'])) : '<span style="color:var(--gray-400);">&mdash;</span>'; ?></td>
                                    <td><?php echo !empty($w['admin_notes']) ? htmlspecialchars($w['admin_notes']) : '<span style="color:var(--gray-400);">&mdash;</span>'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    <p>No withdrawal requests submitted yet. When your balance reaches ₹1,000, submit your payout request here!</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>
</body>
</html>
