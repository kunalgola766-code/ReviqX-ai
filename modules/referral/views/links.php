<?php
/**
 * links.php
 * Referral Links customization and sharing page.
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
    $user = $db->getReferralPartnerById($partnerId);
    $stats = $db->getReferralPartnerStats($partnerId);
} else {
    $userId = (int)$_SESSION['user']['id'];
    $user = $db->getUserById($userId);
    $stats = $db->getReferralStats($userId);
}

$appUrl = rtrim($config['app_url'], '/');
$errorMsg = '';
$successMsg = '';

// Handle referral code customization form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_code') {
    $newCode = strtoupper(trim($_POST['referral_code'] ?? ''));
    if ($isPartnerAuth) {
        $res = $db->updateReferralPartnerCode($partnerId, $newCode);
        if ($res['success']) {
            $successMsg = "Referral code updated successfully to: " . htmlspecialchars($res['code']);
            $_SESSION['referral_partner']['referral_code'] = $res['code'];
            $stats = $db->getReferralPartnerStats($partnerId);
        } else {
            $errorMsg = $res['error'] ?? 'Failed to update referral code.';
        }
    } else {
        $res = $db->updateUserReferralCode($userId, $newCode);
        if ($res['success']) {
            $successMsg = "Referral code updated successfully to: " . htmlspecialchars($res['code']);
            $stats = $db->getReferralStats($userId);
        } else {
            $errorMsg = $res['error'] ?? 'Failed to update referral code.';
        }
    }
}

$referralCode = $stats['referral_code'] ?? '';
$referralUrl = $appUrl . '/?ref=' . urlencode($referralCode);
$qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($referralUrl);

$shareMsg = "Supercharge your Google Reviews with Reviqx AI! Try it here: " . $referralUrl;
$waShareUrl = "https://api.whatsapp.com/send?text=" . urlencode($shareMsg);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Links &amp; Tools | Reviqx AI</title>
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

        .grid-layout {
            display: grid;
            grid-template-columns: 1.25fr 0.75fr;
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

        .input-group {
            margin-bottom: 1.15rem;
        }
        .input-label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 0.35rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .share-input-row {
            display: flex;
            gap: 0.5rem;
        }
        .text-input {
            flex: 1;
            padding: 0.65rem 0.85rem;
            border: 1.5px solid var(--gray-200);
            border-radius: 9px;
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--gray-800);
            background: var(--gray-50);
            outline: none;
            font-weight: 600;
        }
        .text-input:focus {
            border-color: var(--green-500);
            background: #fff;
        }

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

        .social-share-strip {
            display: flex;
            gap: 0.65rem;
            flex-wrap: wrap;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }
        .btn-social {
            padding: 0.5rem 0.85rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #fff;
            transition: transform 0.15s ease;
        }
        .btn-social:hover { transform: translateY(-1px); }
        .btn-wa { background: #25D366; }
        .btn-tw { background: #000000; }
        .btn-li { background: #0A66C2; }

        .qr-card-body {
            text-align: center;
            padding: 0.5rem 0;
        }
        .qr-frame {
            display: inline-block;
            padding: 0.85rem;
            background: #fff;
            border: 2px dashed var(--green-200);
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }
        .qr-frame img {
            display: block;
            width: 180px;
            height: 180px;
            border-radius: 8px;
        }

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
                    <i class="fa-solid fa-link"></i>
                </div>
                <div>
                    <h1 class="header-banner-title">Referral Links &amp; Marketing Tools</h1>
                    <p class="header-banner-subtitle">
                        Share your unique tracking link to earn 40% recurring commission on every subscription.
                    </p>
                </div>
            </div>
            <div>
                <a href="<?php echo htmlspecialchars($referralUrl); ?>" target="_blank" class="btn-action btn-primary" style="text-decoration:none;">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Test Link Live
                </a>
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

        <div class="grid-layout">

            <!-- Left: Link Details & Customization -->
            <div>
                <!-- Primary Share Link Card -->
                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-globe" style="color: var(--green-600);"></i>
                        Primary Partner Referral URL
                    </div>
                    <p class="card-desc">
                        Visitors clicking this link receive a 48-hour tracking cookie. Any business plan purchase will credit 40% directly to your partner balance.
                    </p>

                    <div class="input-group">
                        <label class="input-label" for="primaryRefLink">Your Tracking Link</label>
                        <div class="share-input-row">
                            <input type="text" id="primaryRefLink" readonly value="<?php echo htmlspecialchars($referralUrl); ?>" class="text-input">
                            <button type="button" class="btn-action btn-primary" onclick="copyTrackingLink()">
                                <i class="fa-solid fa-copy"></i> <span id="copyLinkBtnText">Copy</span>
                            </button>
                        </div>
                    </div>

                    <div class="social-share-strip">
                        <a href="<?php echo htmlspecialchars($waShareUrl); ?>" target="_blank" class="btn-social btn-wa">
                            <i class="fa-brands fa-whatsapp"></i> Share on WhatsApp
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($shareMsg); ?>" target="_blank" class="btn-social btn-tw">
                            <i class="fa-brands fa-x-twitter"></i> Share on X
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode($referralUrl); ?>" target="_blank" class="btn-social btn-li">
                            <i class="fa-brands fa-linkedin-in"></i> Share on LinkedIn
                        </a>
                    </div>
                </div>

                <!-- Customize Code Card -->
                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-pen-to-square" style="color: var(--green-600);"></i>
                        Customize Your Partner Code
                    </div>
                    <p class="card-desc">
                        Your referral code is unique to you. You can customize it to match your agency name or personal brand.
                    </p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_code">

                        <div class="input-group">
                            <label class="input-label" for="referral_code">Partner Referral Code</label>
                            <div class="share-input-row">
                                <input type="text" id="referral_code" name="referral_code" value="<?php echo htmlspecialchars($referralCode); ?>" required pattern="[a-zA-Z0-9_-]{3,30}" class="text-input" style="text-transform: uppercase;">
                                <button type="submit" class="btn-action btn-primary">
                                    <i class="fa-solid fa-floppy-disk"></i> Update Code
                                </button>
                            </div>
                            <small style="display:block;margin-top:0.35rem;font-size:0.72rem;color:var(--gray-500);">Use 3-30 letters or numbers. Alphanumeric format recommended (e.g., AGENCY48).</small>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right: QR Code & Attribution Details -->
            <div>
                <!-- QR Code Card -->
                <div class="content-card">
                    <div class="card-header-title">
                        <i class="fa-solid fa-qrcode" style="color: var(--green-600);"></i>
                        Partner QR Code
                    </div>
                    <p class="card-desc">
                        Print on business cards, brochures, or pitch decks.
                    </p>

                    <div class="qr-card-body">
                        <div class="qr-frame">
                            <img src="<?php echo htmlspecialchars($qrCodeUrl); ?>" alt="Referral QR Code">
                        </div>
                        <div>
                            <a href="<?php echo htmlspecialchars($qrCodeUrl); ?>" download="Reviqx_AI_Partner_QR.png" class="btn-action btn-primary" style="text-decoration:none;">
                                <i class="fa-solid fa-download"></i> Download QR PNG
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Program Commission Rules -->
                <div class="content-card" style="background: var(--green-50); border-color: var(--green-200);">
                    <div class="card-header-title" style="color: var(--green-800);">
                        <i class="fa-solid fa-shield-check"></i>
                        Attribution Rules
                    </div>
                    <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.8rem; color: var(--green-800); line-height: 1.6;">
                        <li><strong>40% Payout:</strong> Credited automatically on Starter and Individual plans.</li>
                        <li><strong>48-Hour Cookie:</strong> Clicks are tracked for 48 hours before purchase.</li>
                        <li><strong>Instant Updates:</strong> Track clicks and conversions live on your dashboard.</li>
                        <li><strong>Direct Withdrawals:</strong> Minimum ₹1000 payout via UPI or Bank transfer.</li>
                    </ul>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
function copyTrackingLink() {
    const input = document.getElementById('primaryRefLink');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value).then(() => {
        const btnText = document.getElementById('copyLinkBtnText');
        btnText.textContent = 'Copied!';
        setTimeout(() => { btnText.textContent = 'Copy'; }, 2000);
    });
}
</script>
</body>
</html>
