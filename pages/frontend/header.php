<?php
/**
 * header.php
 * Reusable SEO-optimized layout header for public frontend pages.
 */
global $config;
$currentRoute = isset($_GET['route']) ? trim($_GET['route'], '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seo_title ?? 'Reviqx AI | Google Review Management Platform'); ?></title>
    
    <!-- Standard SEO Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($seo_description ?? 'Grow your Google reviews with custom AI drafts, smart QR funnels, and reputation monitoring tools.'); ?>">
    <?php if (!empty($seo_keywords)): ?>
        <meta name="keywords" content="<?php echo htmlspecialchars($seo_keywords); ?>">
    <?php endif; ?>
    <meta name="robots" content="<?php echo htmlspecialchars($robots_meta ?? 'index, follow'); ?>">
    
    <!-- Canonical URL -->
    <?php
    $rawCanonical = isset($canonical_url) ? trim($canonical_url, '/') : $currentRoute;
    $computedCanonical = rtrim($config['app_url'], '/');
    if (!empty($rawCanonical)) {
        $computedCanonical .= '/' . $rawCanonical . '/';
    } else {
        $computedCanonical .= '/';
    }
    ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($computedCanonical); ?>">
    
    <!-- Favicon / Website Icon (Optimized 5.9 KiB Web Icon) -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/img/favicon.png">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/img/favicon.png">
    
    <!-- Open Graph (Facebook / LinkedIn) -->
    <meta property="og:site_name" content="Reviqx AI">
    <meta property="og:type" content="<?php echo htmlspecialchars($og_type ?? 'website'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seo_title ?? 'Reviqx AI'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seo_description ?? 'Grow your Google reviews with custom AI drafts, smart QR funnels, and reputation monitoring tools.'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($computedCanonical); ?>">
    <?php $resolvedOgImage = !empty($og_image) ? $og_image : ($config['app_url'] . '/uploads/img/icon.png'); ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($resolvedOgImage); ?>">
    <meta property="og:image:alt" content="Reviqx AI - Google Review QR Platform">
    
    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($seo_title ?? 'Reviqx AI'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($seo_description ?? 'Grow your Google reviews with custom AI drafts, smart QR funnels, and reputation monitoring tools.'); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($resolvedOgImage); ?>">

    <!-- Fonts & Performance Preconnects -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Preload Critical First-Party Font -->
    <link rel="preload" as="font" type="font/woff2" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/webfonts/fa-solid-900.woff2" crossorigin>

    <!-- Google Fonts Non-Blocking -->




    <!-- Font Awesome (Self-Hosted Local & Non-Blocking) -->
    <link rel="preload" as="style" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css"></noscript>

    <!-- App Design System Stylesheet (Non-Blocking for Zero Render Blocking) -->
    <link rel="preload" as="style" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/style.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/style.css"></noscript>
    
    <!-- Stylesheets -->
    <style>
        /* ── FONT DISPLAY SWAP OVERRIDES (SELF-HOSTED FIRST-PARTY FONTS) ── */
        @font-face {
            font-family: 'Font Awesome 6 Free';
            font-style: normal;
            font-weight: 900;
            font-display: swap;
            src: url('<?php echo htmlspecialchars($config['app_url']); ?>/assets/webfonts/fa-solid-900.woff2') format('woff2');
        }
        @font-face {
            font-family: 'Font Awesome 6 Brands';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url('<?php echo htmlspecialchars($config['app_url']); ?>/assets/webfonts/fa-brands-400.woff2') format('woff2');
        }
        @font-face {
            font-family: 'Font Awesome 6 Free';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url('<?php echo htmlspecialchars($config['app_url']); ?>/assets/webfonts/fa-regular-400.woff2') format('woff2');
        }

        /* ── GLOBAL FRONTEND STYLING ── */
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-300: var(--rx-soft-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-900: var(--rx-navy);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --green-gradient-soft: linear-gradient(135deg, rgba(52,168,83,0.12) 0%, rgba(45,146,72,0.06) 100%);
            --amber-400: #FBBC05;
            --amber-500: #F59E0B;
            --google-blue: var(--rx-steel-blue);
            --google-red: #EA4335;
            --google-yellow: #FBBC05;
            --google-green: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 60px rgba(52,168,83,0.15);
            --font-heading: var(--rx-font-body);
            --font-body: var(--rx-font-body);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 24px;
            --radius-full: 999px;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--rx-font-body);
            background-color: var(--white);
            color: var(--gray-900);
            margin: 0; padding: 0;
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ── AMBIENT GLOWS ── */
        .ambient-glow {
            position: fixed; pointer-events: none; z-index: 0; border-radius: 50%;
        }
        .glow-1 { top: -200px; right: -100px; width: 800px; height: 800px; background: radial-gradient(circle, rgba(52,168,83,0.04) 0%, transparent 65%); }
        .glow-2 { top: 1200px; left: -200px; width: 700px; height: 700px; background: radial-gradient(circle, rgba(59,130,246,0.03) 0%, transparent 70%); }
        .glow-3 { bottom: 300px; right: -150px; width: 750px; height: 750px; background: radial-gradient(circle, rgba(52,168,83,0.03) 0%, transparent 70%); }

        /* ── HEADER ── */
        .site-header {
            position: fixed; top: 0; left: 0; right: 0;
            height: 72px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--rx-ice-blue);
            z-index: 1000;
            transition: all 0.25s ease;
            font-family: var(--rx-font-body);
        }
        .site-header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            height: 66px;
        }

        .header-container {
            max-width: 1220px; margin: 0 auto; height: 100%;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 1.5rem;
        }

        .brand-link {
            display: flex; align-items: center; text-decoration: none;
            gap: 0.65rem;
            transition: opacity 0.2s ease, transform 0.2s ease; z-index: 1001;
        }
        .brand-link:hover { opacity: 0.9; transform: translateY(-1px); }
        .brand-link img { display: none !important; }

        .header-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.3);
        }

        .header-brand-titles {
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        .header-brand-text {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--rx-navy);
            letter-spacing: -0.02em;
            line-height: 1.1;
            margin: 0;
            font-family: var(--rx-font-body);
        }

        .header-brand-text span {
            color: var(--rx-deep-blue);
        }

        .header-brand-motto {
            font-size: 0.54rem;
            font-weight: 500;
            color: var(--rx-deep-blue);
            letter-spacing: 0.02em;
            line-height: 1.2;
            margin: 0;
            opacity: 0.95;
            font-family: var(--rx-font-body);
        }

        /* ── DESKTOP NAVIGATION ── */
        .nav-links {
            display: flex; list-style: none; gap: 1.75rem; margin: 0; padding: 0;
            align-items: center;
        }
        .nav-links a {
            color: var(--rx-deep-blue); text-decoration: none;
            font-size: 0.88rem; font-weight: 600;
            padding: 0.4rem 0.2rem;
            position: relative;
            transition: color 0.2s ease;
            font-family: var(--rx-font-body);
        }
        .nav-links a:hover,
        .nav-links a.active { color: var(--rx-deep-blue); }
        .nav-links a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--rx-deep-blue);
            border-radius: 2px;
        }

        /* ── HAMBURGER BUTTON (Agency / Auth style) ── */
        .hamburger {
            display: none;
            flex-direction: column; justify-content: center; align-items: center;
            width: 42px; height: 42px;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 10px;
            cursor: pointer;
            z-index: 1001; padding: 0; gap: 5px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .hamburger:hover {
            background: var(--rx-cloud-white);
            border-color: var(--rx-ice-blue);
        }
        .hamburger span {
            display: block; width: 20px; height: 2px;
            background: var(--rx-deep-blue); border-radius: 2px;
            transition: all 0.25s ease; transform-origin: center;
        }
        .hamburger.active {
            background: var(--rx-ice-blue);
            border-color: var(--rx-soft-blue);
        }
        .hamburger.active span { background: var(--rx-deep-blue); }
        .hamburger.active span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
        .hamburger.active span:nth-child(2) { opacity: 0; transform: scaleX(0); }
        .hamburger.active span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

        /* ── MOBILE MENU OVERLAY ── */
        .mobile-menu-overlay {
            position: fixed; inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 1098;
            opacity: 0; visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        .mobile-menu-overlay.active { opacity: 1; visibility: visible; }

        /* ── MOBILE MENU PANEL (Agency / Auth landing style) ── */
        .mobile-menu {
            position: fixed; top: 0; right: -360px;
            width: min(340px, 86vw); height: 100vh; height: 100dvh;
            background: var(--rx-white); z-index: 1099;
            padding: 1.5rem 1.25rem 2rem;
            display: flex; flex-direction: column;
            gap: 1.25rem;
            transition: right 0.35s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.35s ease;
            box-shadow: -10px 0 40px rgba(0, 0, 0, 0.12);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            visibility: hidden;
            pointer-events: none;
        }
        .mobile-menu.active {
            right: 0;
            visibility: visible;
            pointer-events: auto;
        }

        /* Drawer Header */
        .mobile-drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--rx-cloud-white);
        }
        .mobile-drawer-close {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            color: var(--rx-text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.15s ease;
        }
        .mobile-drawer-close:hover {
            background: #FEE2E2;
            border-color: #FECACA;
            color: #DC2626;
        }

        /* Drawer Promo Badge */
        .mobile-drawer-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            width: fit-content;
        }
        .mobile-drawer-badge span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--rx-deep-blue);
            box-shadow: 0 0 6px var(--rx-deep-blue);
        }

        .mobile-menu .mobile-nav-links {
            list-style: none; padding: 0; margin: 0;
            display: flex; flex-direction: column; gap: 0.35rem;
        }
        .mobile-menu .mobile-nav-links a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            color: var(--rx-deep-blue); text-decoration: none;
            font-size: 0.92rem; font-weight: 600;
            border-radius: 10px;
            transition: all 0.15s ease;
            font-family: var(--rx-font-body);
        }
        .mobile-menu .mobile-nav-links a i {
            font-size: 0.9rem;
            color: var(--rx-deep-blue);
            width: 18px;
            text-align: center;
            transition: color 0.15s ease;
        }
        .mobile-menu .mobile-nav-links a:hover,
        .mobile-menu .mobile-nav-links a.active {
            background: var(--rx-cloud-white); color: var(--rx-deep-blue);
        }
        .mobile-menu .mobile-nav-links a:hover i,
        .mobile-menu .mobile-nav-links a.active i {
            color: var(--rx-deep-blue);
        }

        .mobile-menu .mobile-divider {
            height: 1px; background: var(--rx-ice-blue); margin: 0.25rem 0;
        }

        .mobile-menu .mobile-cta {
            display: flex; flex-direction: column; gap: 0.65rem;
            margin-top: auto;
            padding-top: 0.5rem;
        }
        .mobile-menu .mobile-cta .btn {
            width: 100%; justify-content: center;
            padding: 0.8rem 1.25rem; font-size: 0.92rem;
            border-radius: 10px;
        }
        .mobile-drawer-footer-note {
            text-align: center;
            font-size: 0.7rem;
            color: var(--rx-deep-blue);
            margin-top: 0.2rem;
            font-weight: 500;
        }

        /* ── BUTTONS ── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 0.45rem; padding: 0.65rem 1.35rem; border-radius: 10px;
            font-size: 0.88rem; font-weight: 700; text-decoration: none;
            cursor: pointer; transition: all 0.2s ease; white-space: nowrap;
            font-family: var(--rx-font-body); border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            color: var(--rx-white);
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.28);
        }
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(52, 168, 83, 0.42);
            transform: translateY(-1px);
            color: var(--rx-white);
        }
        .btn-secondary {
            background: var(--rx-white); color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue); box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .btn-secondary:hover {
            border-color: var(--rx-deep-blue); color: var(--rx-deep-blue); background: var(--rx-cloud-white); transform: translateY(-1px);
        }
        .btn-lg { padding: 0.85rem 1.9rem; font-size: 0.98rem; border-radius: 12px; }

        /* ── SECTION HEADERS ── */
        .section-header { text-align: center; max-width: 650px; margin: 0 auto 3.5rem; }
        .section-badge {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: var(--green-100); border: 1px solid var(--green-200);
            color: var(--green-700); font-size: 0.7rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.08em;
            padding: 0.3rem 0.9rem; border-radius: var(--radius-full); margin-bottom: 1rem;
        }
        .section-header h2 {
            font-family: var(--font-heading); font-size: 2.3rem; font-weight: 800;
            letter-spacing: -0.03em; color: var(--gray-900); margin-bottom: 0.75rem; line-height: 1.2;
        }
        .section-header h2 span {
            background: var(--green-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .section-header p { color: var(--gray-500); font-size: 0.95rem; line-height: 1.6; }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .nav-links { display: none; }
            .header-ctas { display: none !important; }
            .hamburger { display: flex; }
            .section-header h2 { font-size: 1.8rem; }
            .header-container { padding: 0 1rem; }
        }
        @media (min-width: 901px) {
            .mobile-menu,
            .mobile-menu-overlay {
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
                right: -400px !important;
            }
        }
    </style>
    
    <!-- Schema Markup JSON-LD -->
    <?php if (isset($schema_json)): ?>
        <script type="application/ld+json">
            <?php echo $schema_json; ?>
        </script>
    <?php endif; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="ambient-glow glow-1"></div>
    <div class="ambient-glow glow-2"></div>
    <div class="ambient-glow glow-3"></div>

    <!-- ═══════ HEADER ═══════ -->
    <?php include __DIR__ . '/navbar.php'; ?>
    <main id="main-content">