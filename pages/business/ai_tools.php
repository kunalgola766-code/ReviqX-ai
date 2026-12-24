<?php
/**
 * ai_tools.php
 * AI Powered Tools Dashboard Grid for Business Owners.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

// Force onboarding if profile doesn't exist
if (!$business) {
    redirect('/?route=business/onboard');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Powered Google My Business Tools | Reviqx AI</title>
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
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-50: #FFFBEB;
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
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
            margin-bottom: 2rem;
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

        /* ── Grid Layout ── */
        .tools-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        /* ── Tool Card ── */
        .tool-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            text-decoration: none;
            color: inherit;
        }

        .tool-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: transparent;
            transition: background-color 0.3s ease;
        }

        /* Hover effects for active cards */
        .tool-card.active:hover {
            transform: translateY(-5px);
            border-color: var(--green-200);
            box-shadow: 0 12px 25px rgba(52, 168, 83, 0.08);
        }
        .tool-card.active:hover::before {
            background: var(--green-gradient);
        }

        .tool-card.live:hover {
            transform: translateY(-5px);
            border-color: var(--blue-200);
            box-shadow: 0 12px 25px rgba(59, 130, 246, 0.08);
        }
        .tool-card.live:hover::before {
            background: linear-gradient(135deg, var(--blue-500) 0%, var(--blue-600) 100%);
        }

        /* Disabled Card Style for Coming Soon */
        .tool-card.disabled {
            opacity: 0.75;
            background: var(--rx-cloud-white);
            cursor: not-allowed;
        }
        .tool-card.disabled .tool-icon {
            background: var(--gray-100);
            color: var(--gray-400);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.25rem;
        }

        .tool-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        /* Different Icon Colors */
        .tool-card.active .tool-icon {
            background: var(--green-50);
            color: var(--green-600);
            border: 1px solid var(--green-100);
        }
        .tool-card.live .tool-icon {
            background: var(--blue-50);
            color: var(--blue-600);
            border: 1px solid var(--blue-100);
        }

        /* Badges */
        .badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.25rem 0.6rem;
            border-radius: 30px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .badge.badge-active {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }
        .badge.badge-live {
            background: var(--blue-50);
            color: var(--blue-600);
            border: 1px solid var(--blue-100);
        }
        .badge.badge-soon {
            background: var(--gray-100);
            color: var(--gray-500);
            border: 1px solid var(--gray-200);
        }

        .card-body h3 {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .card-body p {
            font-size: 0.82rem;
            color: var(--gray-500);
            line-height: 1.5;
            margin-bottom: 1.5rem;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--green-600);
            border-top: 1px solid var(--gray-100);
            padding-top: 1rem;
            margin-top: auto;
        }
        .tool-card.live .card-footer {
            color: var(--blue-600);
        }
        .tool-card.disabled .card-footer {
            color: var(--gray-400);
            border-top-color: var(--gray-200);
        }

        .footer-link-text {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            transition: gap 0.2s ease;
        }
        .tool-card.active:hover .footer-link-text {
            gap: 0.4rem;
        }
        .tool-card.live:hover .footer-link-text {
            gap: 0.4rem;
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) both; }
        .d-1 { animation-delay: 0.05s; }
        .d-2 { animation-delay: 0.1s; }
        .d-3 { animation-delay: 0.15s; }
        .d-4 { animation-delay: 0.2s; }
        .d-5 { animation-delay: 0.25s; }
        .d-6 { animation-delay: 0.3s; }
        .d-7 { animation-delay: 0.35s; }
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
                        <!-- Sparkles Icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m0-12.728l.707.707m11.314 11.314l.707.707M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>AI Powered Google My Business Tools</h1>
                        <p class="header-subtitle">Maximize your local reputation and reach using our optimized AI modules.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--green-500);display:inline-block;box-shadow:0 0 0 2px rgba(52,168,83,0.2);"></span>
                    AI Suite Active
                </div>
            </div>

            <!-- ═══════ TOOLS GRID ═══════ -->
            <div class="tools-grid">

                <!-- 1. Magic Review QR -->
                <a href="index.php?route=business/qr" class="tool-card active animate-fade d-1">
                    <div class="card-header">
                        <div class="tool-icon">
                            <!-- QR SVG -->
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><line x1="7" y1="17" x2="7" y2="17.01"/><line x1="17" y1="17" x2="17" y2="17.01"/><line x1="17" y1="7" x2="17" y2="7.01"/></svg>
                        </div>
                        <span class="badge badge-active">Active</span>
                    </div>
                    <div class="card-body">
                        <h3>Magic Review QR</h3>
                        <p>Generate optimized high-conversion QR code flyers to display at your checkout counters or tables to solicit direct 5-star customer reviews instantly.</p>
                    </div>
                    <div class="card-footer">
                        <span class="footer-link-text">
                            Open Tool 
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </span>
                    </div>
                </a>

                <!-- 2. AI SEO Analyzer -->
                <a href="index.php?route=business/seo-analytics" class="tool-card active animate-fade d-2">
                    <div class="card-header">
                        <div class="tool-icon">
                            <!-- Analytics SVG -->
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                        <span class="badge badge-active">Active</span>
                    </div>
                    <div class="card-body">
                        <h3>AI SEO Analyzer</h3>
                        <p>Audit and optimize your local Google Business Profile SEO. Analyze listing health, visibility, NAP consistency, and get actionable improvement recommendations.</p>
                    </div>
                    <div class="card-footer">
                        <span class="footer-link-text">
                            Open Tool 
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </span>
                    </div>
                </a>




                <!-- 5. Competitor Analysis -->
                <div class="tool-card disabled animate-fade d-5">
                    <div class="card-header">
                        <div class="tool-icon">
                            <!-- Shield Alert SVG -->
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </div>
                        <span class="badge badge-soon">Coming Soon</span>
                    </div>
                    <div class="card-body">
                        <h3>Competitor Analysis</h3>
                        <p>Track your local competitors' reviews growth velocity, rating dynamics, and core sentiment patterns to benchmark and adjust your service positioning.</p>
                    </div>
                    <div class="card-footer">
                        <span>Locked</span>
                    </div>
                </div>

                <!-- 6. Keyword Tracker -->
                <div class="tool-card disabled animate-fade d-6">
                    <div class="card-header">
                        <div class="tool-icon">
                            <!-- Search SVG -->
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </div>
                        <span class="badge badge-soon">Coming Soon</span>
                    </div>
                    <div class="card-body">
                        <h3>Keyword Tracker</h3>
                        <p>Analyze the primary search keywords and customer sentiment keywords appearing in your positive reviews to optimize your services and description.</p>
                    </div>
                    <div class="card-footer">
                        <span>Locked</span>
                    </div>
                </div>

                <!-- 7. AI Content Generator -->
                <div class="tool-card disabled animate-fade d-7">
                    <div class="card-header">
                        <div class="tool-icon">
                            <!-- Pen tool SVG -->
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </div>
                        <span class="badge badge-soon">Coming Soon</span>
                    </div>
                    <div class="card-body">
                        <h3>AI Content Generator</h3>
                        <p>Craft optimized promotional social media content, business announcements, and emails based on positive feedback milestones achieved on your profile.</p>
                    </div>
                    <div class="card-footer">
                        <span>Locked</span>
                    </div>
                </div>

            </div>
        </main>
    </div>
</body>
</html>
