<?php
/**
 * dashboard.php
 * Referral Partner Dashboard overview with stats, copy link, and earnings summary.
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
    $partnerInfo = $db->getReferralPartnerById($partnerId);
    if ($partnerInfo) {
        $_SESSION['referral_partner']['referral_code'] = $partnerInfo['referral_code'];
        $_SESSION['referral_partner']['name'] = $partnerInfo['name'];
    }
} else {
    $userId = (int)$_SESSION['user']['id'];
    $stats = $db->getReferralStats($userId);
}

$appUrl = rtrim($config['app_url'], '/');
$referralCode = $stats['referral_code'] ?? '';
$referralUrl = $appUrl . '/?ref=' . urlencode($referralCode);
$shareMsg = "Supercharge your Google Reviews with Reviqx AI! Try it here: " . $referralUrl;
$waShareUrl = "https://api.whatsapp.com/send?text=" . urlencode($shareMsg);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Dashboard | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --green-50: #F0FDF4; --green-100: #DCFCE7; --green-200: #BBF7D0;
            --green-500: #34A853; --green-600: #2D9248; --green-700: #15803D; --green-800: #166534;
            --green-gradient: linear-gradient(135deg, #34A853 0%, #2D9248 100%);
            --gray-50: #F9FAFB; --gray-100: #F3F4F6; --gray-200: #E5E7EB; --gray-300: #D1D5DB;
            --gray-400: #9CA3AF; --gray-500: #6B7280; --gray-600: #4B5563; --gray-700: #374151;
            --gray-800: #1F2937; --gray-900: #111827;
            --white: #FFFFFF;
            --radius-md: 14px; --radius-lg: 16px;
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

        /* Header Banner matching Business Panel */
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

        /* Quick Share Link Banner */
        .share-banner-card {
            background: #FFFFFF;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
        }
        .share-banner-info h3 { font-size: 0.92rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.2rem; }
        .share-banner-info p { font-size: 0.78rem; color: var(--gray-500); margin: 0; }
        .share-banner-input-wrap {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
            min-width: 280px;
            max-width: 580px;
        }
        .share-link-input {
            flex: 1;
            padding: 0.6rem 0.85rem;
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: 9px;
            font-size: 0.82rem;
            color: var(--gray-800);
            font-family: inherit;
            outline: none;
            font-weight: 600;
        }
        .btn-copy {
            padding: 0.6rem 1rem;
            background: var(--green-gradient);
            color: #fff;
            border: none;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-copy:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(52,168,83,0.3); }

        .btn-whatsapp {
            padding: 0.6rem 1rem;
            background: #25D366;
            color: #fff;
            border: none;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-whatsapp:hover { transform: translateY(-1px); background: #20BD5A; }

        /* Metric Cards Grid */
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
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.05);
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

        /* Tables & Content Cards */
        .content-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            margin-bottom: 1.5rem;
        }
        .card-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .card-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .card-action-link {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--green-700);
            text-decoration: none;
        }
        .card-action-link:hover { text-decoration: underline; }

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
            padding: 0.8rem 0.85rem;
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
        .badge-status.pending { background: #FEF9C3; color: #854D0E; }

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
        <!-- Page Header Banner -->
        <header class="page-header-banner">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <div>
                    <h1 class="header-banner-title">Referral Partner Console</h1>
                    <p class="header-banner-subtitle">
                        Partner: <strong><?php echo htmlspecialchars($partnerInfo['name'] ?? $userName); ?></strong> &bull;
                        Referral Code: <span style="font-weight: 800; color: var(--green-700);"><?php echo htmlspecialchars($referralCode); ?></span> &bull;
                        Commission: <span style="font-weight: 700; color: #15803D;">40% on all plans</span>
                    </p>
                </div>
            </div>
            <div>
                <a href="index.php?route=referral/withdraw" class="btn-copy" style="text-decoration:none;">
                    <i class="fa-solid fa-money-bill-transfer"></i> Request Withdrawal
                </a>
            </div>
        </header>

        <!-- Referral Link Share Banner -->
        <div class="share-banner-card">
            <div class="share-banner-info">
                <h3><i class="fa-solid fa-link" style="color: var(--green-600); margin-right: 6px;"></i> Your Custom Partner Referral Link</h3>
                <p>Share this link with businesses. You earn 40% on every subscription they purchase.</p>
            </div>
            <div class="share-banner-input-wrap">
                <input type="text" readonly id="refLinkInput" value="<?php echo htmlspecialchars($referralUrl); ?>" class="share-link-input">
                <button type="button" class="btn-copy" onclick="copyReferralLink()">
                    <i class="fa-solid fa-copy"></i> <span id="copyBtnText">Copy</span>
                </button>
                <a href="<?php echo htmlspecialchars($waShareUrl); ?>" target="_blank" class="btn-whatsapp">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp
                </a>
            </div>
        </div>

        <!-- 4 Stat Metric Cards -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total Link Clicks</span>
                    <div class="metric-icon-wrap" style="background:#EFF6FF;color:#2563EB;">
                        <i class="fa-solid fa-arrow-pointer"></i>
                    </div>
                </div>
                <div class="metric-value"><?php echo number_format($stats['total_clicks'] ?? 0); ?></div>
                <div class="metric-footer">Unique visitors tracked (48-hr cookie)</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Referred Businesses</span>
                    <div class="metric-icon-wrap" style="background:#F0FDF4;color:#16A34A;">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                </div>
                <div class="metric-value"><?php echo number_format($stats['total_referrals'] ?? 0); ?></div>
                <div class="metric-footer"><?php echo number_format($stats['paid_conversions'] ?? 0); ?> active paid subscriptions</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Total Earned (40%)</span>
                    <div class="metric-icon-wrap" style="background:#FEF9C3;color:#CA8A04;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:var(--green-600);">₹<?php echo number_format($stats['total_earned'] ?? 0, 2); ?></div>
                <div class="metric-footer">Lifetime commissions credited</div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <span class="metric-label">Available Balance</span>
                    <div class="metric-icon-wrap" style="background:#DCFCE7;color:#15803D;">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                </div>
                <div class="metric-value" style="color:#15803D;">₹<?php echo number_format($stats['available_balance'] ?? 0, 2); ?></div>
                <div class="metric-footer">Eligible for instant withdrawal</div>
            </div>
        </div>

        <!-- Recent Commissions Activity -->
        <div class="content-card">
            <div class="card-title-row">
                <div class="card-title">
                    <i class="fa-solid fa-receipt" style="color: var(--green-600);"></i>
                    Recent Commission Activity
                </div>
                <a href="index.php?route=referral/earnings" class="card-action-link">
                    View Complete Ledger &rarr;
                </a>
            </div>

            <?php
            $recentCommissions = [];
            if ($isPartnerAuth && $partnerId) {
                $recentCommissions = $db->getReferralPartnerCommissions($partnerId, 5);
            }
            ?>

            <?php if (!empty($recentCommissions)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Referred Business</th>
                                <th>Plan</th>
                                <th>Plan Price</th>
                                <th>Commission (40%)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCommissions as $comm): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($comm['created_at'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($comm['customer_name'] ?? 'Verified Customer'); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($comm['plan_name']); ?></td>
                                    <td>₹<?php echo number_format((float)$comm['plan_price'], 2); ?></td>
                                    <td style="font-weight: 800; color: #15803D;">+₹<?php echo number_format((float)$comm['commission_amount'], 2); ?></td>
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
                    <p>No commissions recorded yet. Share your partner link to start earning 40% payouts!</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
function copyReferralLink() {
    const input = document.getElementById('refLinkInput');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value).then(() => {
        const btnText = document.getElementById('copyBtnText');
        btnText.textContent = 'Copied!';
        setTimeout(() => { btnText.textContent = 'Copy'; }, 2000);
    });
}
</script>
</body>
</html>
