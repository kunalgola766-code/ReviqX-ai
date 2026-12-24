<?php
/**
 * earnings.php
 * Referral Earnings Ledger showing all 40% commission records.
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
    $commissions = $db->getReferralPartnerCommissions($partnerId, 200);
} else {
    $userId = (int)$_SESSION['user']['id'];
    $stats = $db->getReferralStats($userId);
    $commissions = $db->getReferralCommissions($userId, 200);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commissions &amp; Earnings | Reviqx AI</title>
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

        .btn-action {
            padding: 0.65rem 1rem;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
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

        .content-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            margin-bottom: 1.5rem;
        }
        .card-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .card-header-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .search-input {
            padding: 0.5rem 0.85rem;
            border: 1.5px solid var(--gray-200);
            border-radius: 8px;
            font-size: 0.8rem;
            font-family: inherit;
            color: var(--gray-800);
            outline: none;
            width: 240px;
        }
        .search-input:focus {
            border-color: var(--green-500);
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
        .badge-status.credited { background: #DCFCE7; color: #15803D; }
        .badge-status.paid { background: #EFF6FF; color: #2563EB; }
        .badge-status.cancelled { background: #FEF2F2; color: #DC2626; }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray-400);
        }
        .empty-state i { font-size: 2.4rem; margin-bottom: 0.75rem; color: var(--gray-300); }
        .empty-state p { font-size: 0.88rem; margin: 0; }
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
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <h1 class="header-banner-title">Commission Ledger &amp; Earnings</h1>
                    <p class="header-banner-subtitle">
                        Complete itemized history of all 40% commissions earned from your referrals.
                    </p>
                </div>
            </div>
            <div>
                <a href="index.php?route=referral/withdraw" class="btn-action btn-primary">
                    <i class="fa-solid fa-money-bill-transfer"></i> Request Withdrawal
                </a>
            </div>
        </header>

        <!-- Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total Commission (40%)</span>
                    <div class="metric-icon-wrap" style="background:#F0FDF4;color:#16A34A;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:var(--green-600);">₹<?php echo number_format($stats['total_earned'] ?? 0, 2); ?></div>
                <div class="metric-footer">All-time commissions earned</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total Paid Out</span>
                    <div class="metric-icon-wrap" style="background:#EFF6FF;color:#2563EB;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <div class="metric-value">₹<?php echo number_format($stats['total_paid'] ?? 0, 2); ?></div>
                <div class="metric-footer">Disbursed via UPI or Bank transfer</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Available Balance</span>
                    <div class="metric-icon-wrap" style="background:#DCFCE7;color:#15803D;">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:#15803D;">₹<?php echo number_format($stats['available_balance'] ?? 0, 2); ?></div>
                <div class="metric-footer">Ready to withdraw (₹1000 minimum)</div>
            </div>
        </div>

        <!-- Ledger Table Card -->
        <div class="content-card">
            <div class="card-header-bar">
                <div class="card-header-title">
                    <i class="fa-solid fa-list-check" style="color: var(--green-600);"></i>
                    Itemized Commission Records (<?php echo count($commissions); ?>)
                </div>
                <div>
                    <input type="text" id="commFilter" class="search-input" placeholder="Search commissions..." onkeyup="filterCommissions()">
                </div>
            </div>

            <?php if (!empty($commissions)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table" id="commTable">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Referred Customer</th>
                                <th>Order Ref</th>
                                <th>Plan</th>
                                <th>Plan Amount</th>
                                <th>Rate</th>
                                <th>Your Payout</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commissions as $comm): ?>
                                <tr>
                                    <td style="white-space:nowrap;"><?php echo date('M d, Y h:i A', strtotime($comm['created_at'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($comm['customer_name'] ?? 'Verified Customer'); ?></strong>
                                    </td>
                                    <td>
                                        <code style="font-size:0.75rem;background:#F1F5F9;padding:0.15rem 0.4rem;border-radius:4px;color:#475569;">
                                            <?php echo htmlspecialchars($comm['order_id'] ?? 'N/A'); ?>
                                        </code>
                                    </td>
                                    <td><?php echo htmlspecialchars($comm['plan_name']); ?></td>
                                    <td>₹<?php echo number_format((float)$comm['plan_price'], 2); ?></td>
                                    <td><span style="font-weight:700;color:var(--green-700);"><?php echo (float)($comm['commission_rate'] ?? 40); ?>%</span></td>
                                    <td style="font-weight: 800; color: #15803D; font-size: 0.92rem;">
                                        +₹<?php echo number_format((float)$comm['commission_amount'], 2); ?>
                                    </td>
                                    <td>
                                        <span class="badge-status <?php echo htmlspecialchars($comm['status']); ?>">
                                            <?php echo ucfirst($comm['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-receipt"></i>
                    <p>No commissions recorded yet. When a business subscribes using your referral link, your 40% payout will appear here instantly!</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
function filterCommissions() {
    const input = document.getElementById('commFilter');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('commTable');
    if (!table) return;
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        const text = tr[i].textContent || tr[i].innerText;
        tr[i].style.display = text.toLowerCase().indexOf(filter) > -1 ? '' : 'none';
    }
}
</script>
</body>
</html>
