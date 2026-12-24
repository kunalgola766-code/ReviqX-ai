<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * business_detail.php
 * Administrative view for a single business location's detailed records.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;

$placeId = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';
$business = $db->getBusinessByPlaceId($placeId);

if (!$business) {
    echo "Business location record not found.";
    exit;
}

// Fetch owner profile
$owner = $db->getUserById($business['owner_id']);

// Fetch analytics & review data
$metrics = $db->getMetricsByPlaceId($placeId);
$reviews = $db->getReviewsByPlaceId($placeId);

// Calculate reviews stats
$reviewCount = count($reviews);
$totalRating = 0;
foreach ($reviews as $rev) {
    $totalRating += (int)$rev['rating'];
}
$avgRating = $reviewCount > 0 ? round($totalRating / $reviewCount, 1) : 0.0;

// Parse auto reply rules
$autoReplyRules = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Details | Admin Console</title>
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
            --amber-700: #B45309;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-400: var(--rx-steel-blue);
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
            grid-template-columns: 1.15fr 0.85fr;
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
            font-size: 0.82rem;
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

        .meta-value a {
            color: var(--green-500);
            text-decoration: none;
            font-weight: 600;
        }
        .meta-value a:hover { text-decoration: underline; }

        .meta-value.muted {
            color: var(--gray-400);
            font-weight: 400;
            font-style: italic;
        }

        /* ── Badges ── */
        .badge {
            font-size: 0.68rem;
            padding: 0.2rem 0.6rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            display: inline-block;
            letter-spacing: 0.04em;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); }
        .badge-info    { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-warning { background: var(--amber-100); color: var(--amber-700); }
        .badge-danger  { background: var(--red-100); color: var(--red-600); }
        .badge-teal    { background: rgba(20,184,166,0.1); color: var(--rx-deep-blue); border: 1px solid rgba(20,184,166,0.2); }

        /* ── Rules Preview ── */
        .rules-preview {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 1rem;
            font-size: 0.82rem;
            margin-top: 0.75rem;
            line-height: 1.6;
        }

        .rules-preview strong {
            color: var(--green-700);
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.8rem;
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

        .btn-outline {
            background: var(--rx-white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        .btn-outline:hover {
            border-color: var(--green-500);
            color: var(--green-500);
        }

        .btn-full { width: 100%; margin-top: 1rem; }

        /* ── Stat Highlight ── */
        .stat-highlight {
            color: var(--green-500);
            font-weight: 700;
        }

        .stat-highlight-amber {
            color: var(--amber-600);
            font-weight: 700;
        }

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
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1><?php
echo htmlspecialchars($business['business_name']); ?></h1>
                    </div>
                </div>
                <a href="index.php?route=admin/businesses" class="btn btn-outline" style="font-size:0.82rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Back to Businesses
                </a>
            </div>

            <div class="details-grid">

                <!-- ═══════ LEFT COLUMN ═══════ -->
                <div class="animate-fade d1">

                    <section class="card">
                        <h3>Store review QR code</h3>
                        <?php
$reviewUrl = trim($business['funnel_link'] ?? '');
                        if (preg_match('~^https?://~i', $reviewUrl) && filter_var($reviewUrl, FILTER_VALIDATE_URL)):
                            $qrImage = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=H&data=' . urlencode($reviewUrl);
                        ?>
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:20px">
                                <img src="<?= htmlspecialchars($qrImage) ?>" width="160" height="160" alt="Store review QR code" style="max-width:100%;height:auto">
                                <div style="flex:1 1 180px;min-width:0">
                                    <strong>QR destination</strong><br>
                                    <a href="<?= htmlspecialchars($reviewUrl) ?>" target="_blank" rel="noopener noreferrer" style="overflow-wrap:anywhere;text-decoration:underline"><?= htmlspecialchars($reviewUrl) ?></a>
                                </div>
                            </div>
                            <?php
if (isset($_GET["qr_details"])): ?>
                            <link rel="stylesheet" href="modules/qr-print/flyer_styles.css">
                            <script src="modules/qr-print/qr_print.js?v=4"></script>
                            <div id="qr-designs">
                                
                                <?php
$bizName = $business['business_name'];
                                $logoPath = $business['logo_path'] ?? null;
                                $qrCodePath = $qrImage;
                                $theme = 'theme-modern';
                                $template = 'normal';
                                $showName = true;
                                $size = 'flyer';
                                $qrSize = 120;
                                $padding = 15;
                                $fontScale = 1.0;
                                $initials = strtoupper(substr($bizName, 0, 1));
                                foreach (['default', 'minimalist', 'vibrant_gradient', 'compact_clean', 'plain'] as $design):
                                ?>
                                    <div class="qr-design">
                                    <h4 style="margin:20px 0"><?= ucwords(str_replace('_', ' ', $design)) ?></h4>
                                    <div style="overflow:auto">
                                        <?php
include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                                    </div>
                                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                                        <button type="button" class="btn btn-outline" onclick="downloadFlyerImage('review-<?= $design ?>', 4, this.closest('.qr-design').querySelector('.a6-flyer-canvas'))">Save Image</button>
                                        <button type="button" class="btn btn-outline" onclick="downloadFlyerPdf('review-<?= $design ?>', 'a6', this.closest('.qr-design').querySelector('.a6-flyer-canvas'))">Save PDF</button>
                                    </div>
                                    </div>
                                <?php
endforeach; ?>
                            </div>
                            <?php
else: ?>
                                <a class="btn btn-outline" style="margin-top:20px" target="_blank" rel="noopener" href="index.php?route=admin/business-detail&amp;place_id=<?= rawurlencode($placeId) ?>&amp;qr_details=1#qr-designs">See QR details</a>
                            <?php
endif; ?>
                        <?php
else: ?>
                            <p>No valid review link is available for this store.</p>
                        <?php
endif; ?>
                    </section>

                    <!-- Store details -->
                    <div class="card">
                        <h3>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Store details
                        </h3>
                        <ul class="meta-list">
                            <li class="meta-item">
                                <span class="meta-label">Location Name</span>
                                <span class="meta-value"><strong><?php
echo htmlspecialchars($business['business_name']); ?></strong></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Address</span>
                                <span class="meta-value" style="max-width: 280px;"><?php
echo htmlspecialchars($business['address']); ?></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Phone</span>
                                <span class="meta-value">
                                    <?php
if (!empty($business['phone'])): ?>
                                        <?php
echo htmlspecialchars($business['phone']); ?>
                                    <?php
else: ?>
                                        <span class="muted">Not configured</span>
                                    <?php
endif; ?>
                                </span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Registered</span>
                                <span class="meta-value"><?php
echo date('M d, Y', strtotime($business['created_at'])); ?></span>
                            </li>
                        </ul>
                    </div>

                </div>

                <!-- ═══════ RIGHT COLUMN ═══════ -->
                <div class="animate-fade d2">

                    <!-- Owner -->
                    <div class="card">
                        <h3>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            Location Owner
                        </h3>
                        <?php
if (!$owner): ?>
                            <p style="color: var(--gray-400); font-size: 0.85rem; font-style: italic;">Orphaned location — owner account deleted.</p>
                        <?php
else: ?>
                            <ul class="meta-list">
                                <li class="meta-item">
                                    <span class="meta-label">Name</span>
                                    <span class="meta-value"><strong><?php
echo htmlspecialchars($owner['name']); ?></strong></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Email</span>
                                    <span class="meta-value"><?php
echo htmlspecialchars($owner['email']); ?></span>
                                </li>
                                <li class="meta-item">
                                    <span class="meta-label">Billing Tier</span>
                                    <span class="meta-value">
                                        <span class="badge badge-teal"><?php
echo htmlspecialchars($owner['payment_plan'] ?? 'Free Plan'); ?></span>
                                    </span>
                                </li>
                            </ul>
                            <a href="index.php?route=admin/user-detail&id=<?php
echo $owner['id']; ?>" class="btn btn-outline btn-full">View Owner Profile</a>
                        <?php
endif; ?>
                    </div>

                    <!-- Statistics -->
                    <div class="card">
                        <h3>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            Activity Statistics
                        </h3>
                        <ul class="meta-list">
                            <li class="meta-item">
                                <span class="meta-label">Funnel Clicks</span>
                                <span class="meta-value"><strong><?php
echo number_format($metrics['clicks']); ?></strong> visits</span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Google Redirects</span>
                                <span class="meta-value stat-highlight"><strong><?php
echo number_format($metrics['redirects']); ?></strong> forwards</span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Conversion Rate</span>
                                <span class="meta-value stat-highlight" style="font-size:1rem;"><?php
echo $metrics['conversion_rate']; ?>%</span>
                            </li>
                        </ul>

                        <h4>Google Reviews Feed</h4>
                        <ul class="meta-list">
                            <li class="meta-item">
                                <span class="meta-label">Avg Rating</span>
                                <span class="meta-value stat-highlight-amber" style="font-size:1rem;">★ <?php
echo $avgRating; ?></span>
                            </li>
                            <li class="meta-item">
                                <span class="meta-label">Total Reviews</span>
                                <span class="meta-value"><strong><?php
echo $reviewCount; ?></strong> reviews</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
