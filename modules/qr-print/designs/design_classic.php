<?php
/**
 * design_classic.php
 * Premium Classic AI Google Business Review Flyer (A6 portrait format)
 * Faithfully styled to match the official reference design with vibrant Google & emerald accents.
 */

$theme = $theme ?? 'theme-modern';
$template = $template ?? 'normal';
$showName = isset($showName) ? (bool)$showName : true;
$bizName = $bizName ?? 'Business Name';
$qrCodePath = $qrCodePath ?? '';
$qrSize = $qrSize ?? 136;
$padding = $padding ?? 16;
$fontScale = $fontScale ?? 1.0;
?>
<div class="qr-design-container rfa-classic-flyer size-flyer <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        /* =========================================================
           ROOT FLYER CONTAINER (Standard A6: 310px x 438px)
        ========================================================= */
        .rfa-classic-flyer {
            width: 310px;
            height: 438px;
            max-height: 438px;
            background-color: #FFFFFF;
            border-radius: 20px;
            color: #0F172A;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            padding: 8px 12px 6px;
            font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            border: 1.5px solid rgba(22, 163, 74, 0.22);
            box-shadow: 0 16px 36px rgba(16, 185, 129, 0.12), 0 4px 12px rgba(15, 23, 42, 0.05);
            text-align: center;
        }

        @media (max-width: 420px) {
            .rfa-classic-flyer {
                width: 100%;
                max-width: 310px;
            }
        }

        /* =========================================================
           ORGANIC CORNER WAVES (Matches Reference Image, Canvas & Print Safe)
        ========================================================= */
        /* Corner wave containers — overflow:hidden must be on the DIV wrapper, not on SVG */
        .rfa-corner-wrap-tr {
            position: absolute;
            top: 0;
            right: 0;
            width: 125px;
            height: 110px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .rfa-corner-wrap-bl {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 120px;
            height: 105px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .rfa-corner-wrap-br {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 85px;
            height: 70px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .rfa-corner-wrap-tl {
            position: absolute;
            top: 0;
            left: 0;
            width: 70px;
            height: 60px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        /* SVG fills its wrapper div exactly */
        .rfa-corner-wrap-tr svg,
        .rfa-corner-wrap-bl svg,
        .rfa-corner-wrap-br svg,
        .rfa-corner-wrap-tl svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Ambient subtle central glow */
        .rfa-bg-glow {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.08) 0%, rgba(255, 255, 255, 0) 70%);
            pointer-events: none;
            z-index: 0;
        }

        /* =========================================================
           1. TOP GOOGLE BADGE WITH SIDE ACCENTS
        ========================================================= */
        .rfa-top-header {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 0;
            margin-bottom: 2px;
        }

        .rfa-header-line {
            height: 2px;
            width: 28px;
            background-color: #10B981;
            background-image: linear-gradient(90deg, rgba(34, 197, 94, 0.1), #10B981);
            border-radius: 2px;
        }

        .rfa-header-line.right {
            background-color: #10B981;
            background-image: linear-gradient(90deg, #10B981, rgba(34, 197, 94, 0.1));
        }

        .rfa-google-pill-badge {
            background: #FFFFFF;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.9);
        }

        .rfa-google-pill-badge svg {
            width: 18px;
            height: 18px;
            display: block;
        }

        /* =========================================================
           2. BUSINESS NAME & 5 GOLD STARS
        ========================================================= */
        .rfa-biz-title {
            position: relative;
            z-index: 2;
            font-size: calc(0.96rem * var(--font-scale));
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.02em;
            line-height: 1.15;
            margin: 0 0 2px 0;
            max-width: 90%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .rfa-star-row {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
            color: #F59E0B;
            font-size: calc(0.85rem * var(--font-scale));
            line-height: 1;
            margin-bottom: 3px;
            text-shadow: 0 1px 2px rgba(245, 158, 11, 0.25);
        }

        /* =========================================================
           3. MAIN HEADLINE ("Review Us on Google")
        ========================================================= */
        .rfa-main-headline {
            position: relative;
            z-index: 2;
            font-size: calc(1.22rem * var(--font-scale));
            font-weight: 900;
            color: #0F172A;
            letter-spacing: -0.03em;
            line-height: 1.12;
            margin: 0 0 4px 0;
        }

        .rfa-google-colored {
            font-weight: 900;
            display: inline-block;
        }

        .rfa-g-blue { color: #4285F4; }
        .rfa-g-red { color: #EA4335; }
        .rfa-g-yellow { color: #FBBC05; }
        .rfa-g-green { color: #34A853; }

        /* =========================================================
           4. QR HERO SECTION WITH FLOATING BADGES & TICKS
        ========================================================= */
        .rfa-qr-hero-wrap {
            position: relative;
            z-index: 3;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 2px 0 3px 0;
        }

        /* Radiant tick bursts around the QR frame */
        .rfa-tick {
            position: absolute;
            width: 2.5px;
            height: 8px;
            background-color: #22C55E;
            border-radius: 2px;
            opacity: 0.85;
            pointer-events: none;
            z-index: 1;
        }

        .rfa-tick.tl-1 { top: -4px; left: 64px; transform: rotate(-25deg); }
        .rfa-tick.tl-2 { top: 6px; left: 52px; transform: rotate(-65deg); }
        .rfa-tick.tr-1 { top: -4px; right: 64px; transform: rotate(25deg); }
        .rfa-tick.tr-2 { top: 6px; right: 52px; transform: rotate(65deg); }

        /* Floating side badge cards */
        .rfa-side-card {
            position: absolute;
            top: 48%;
            z-index: 5;
            background: #FFFFFF;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 10px;
            padding: 5px 6px;
            width: 52px;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08), 0 2px 4px rgba(16, 185, 129, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .rfa-side-card.left {
            left: 2px;
            transform: translateY(-50%) rotate(-4deg);
        }

        .rfa-side-card.right {
            right: 2px;
            transform: translateY(-50%) rotate(4deg);
        }

        .rfa-side-icon-circle {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            background-color: #059669;
            background-image: linear-gradient(135deg, #10B981, #059669);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.58rem;
            margin-bottom: 2px;
            box-shadow: 0 2px 4px rgba(16, 185, 129, 0.35);
        }

        .rfa-side-stars {
            color: #F59E0B;
            font-size: 0.40rem;
            letter-spacing: 0.03em;
            line-height: 1;
            margin-bottom: 2px;
        }

        .rfa-side-label {
            font-size: 0.48rem;
            font-weight: 800;
            color: #0F172A;
            line-height: 1;
            white-space: nowrap;
        }

        /* Master QR Code Container - Matches reference image rounded green frame with integrated bottom capsule */
        .rfa-qr-master-box {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            background-color: #059669;
            background-image: linear-gradient(180deg, #10B981 0%, #059669 40%, #047857 100%);
            border-radius: 22px;
            padding: 6px;
            box-shadow: 0 10px 22px rgba(16, 185, 129, 0.25), 0 3px 8px rgba(15, 23, 42, 0.08);
            z-index: 2;
        }

        .rfa-qr-img-wrap {
            position: relative;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            padding: 6px;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.04);
        }

        .rfa-qr-img-wrap img {
            width: 132px;
            height: 132px;
            object-fit: contain;
            display: block;
            border-radius: 8px;
        }

        /* Center Google G Logo Badge */
        .rfa-qr-center-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 25px;
            height: 25px;
            background-color: #FFFFFF;
            border-radius: 50%;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22), 0 0 0 2px #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
        }

        .rfa-qr-center-logo svg {
            width: 14px;
            height: 14px;
            display: block;
        }

        /* Bottom pill integrated into the QR frame */
        .rfa-qr-bottom-bar {
            width: 100%;
            padding: 4px 6px 2px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            color: #FFFFFF;
            box-sizing: border-box;
        }

        .rfa-qr-bar-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .rfa-qr-bar-icon svg {
            width: 11px;
            height: 11px;
            fill: none;
            stroke: #FFFFFF;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            display: block;
        }

        .rfa-qr-bar-text {
            font-size: 0.48rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            line-height: 1.1;
            text-align: center;
            color: #FFFFFF;
        }

        /* =========================================================
           5. TIMER ROW WITH FLANKING ACCENT TICKS
        ========================================================= */
        .rfa-timer-row {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 2px;
            margin-bottom: 3px;
            color: #0F172A;
            font-size: calc(0.62rem * var(--font-scale));
            font-weight: 700;
        }

        .rfa-timer-bolt {
            color: #10B981;
            font-size: 0.78rem;
            line-height: 1;
        }

        .rfa-timer-target {
            color: #065F46;
            font-weight: 800;
            text-decoration: underline;
            text-decoration-color: #34D399;
            text-underline-offset: 2px;
        }

        .rfa-timer-tick {
            width: 2px;
            height: 6px;
            background-color: #10B981;
            border-radius: 2px;
            display: inline-block;
        }

        .rfa-timer-tick.left { transform: rotate(-20deg); }
        .rfa-timer-tick.right { transform: rotate(20deg); }

        /* =========================================================
           6. THREE TRUST BADGES
        ========================================================= */
        .rfa-trust-row {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            width: 100%;
            margin-bottom: 4px;
        }

        .rfa-trust-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            background-color: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: #065F46;
            font-size: calc(0.50rem * var(--font-scale));
            font-weight: 800;
            padding: 2.5px 7px;
            border-radius: 9999px;
            letter-spacing: -0.01em;
            white-space: nowrap;
        }

        .rfa-trust-check {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background-color: #10B981;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.42rem;
            font-weight: 900;
        }

        /* =========================================================
           7. INSTRUCTIONAL ACTION BANNER (Export-Safe, Non-Clickable)
        ========================================================= */
        .rfa-action-banner {
            position: relative;
            z-index: 2;
            width: 88%;
            background-color: #048055;
            background-image: linear-gradient(135deg, #059669, #047857);
            color: #FFFFFF;
            border-radius: 9999px;
            padding: 7px 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: calc(0.66rem * var(--font-scale));
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            box-shadow: 0 6px 14px rgba(5, 150, 105, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.25);
            margin-bottom: 4px;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .rfa-action-banner svg {
            width: 13px;
            height: 13px;
            display: block;
            fill: #FFFFFF;
        }

        .rfa-action-arrow {
            font-size: 0.78rem;
            line-height: 1;
            margin-left: 1px;
        }

        /* =========================================================
           8. FOOTER BRANDING (Reviqx AI)
        ========================================================= */
        .rfa-footer {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5px;
            margin-top: 0;
            padding-bottom: 2px;
        }

        .rfa-powered-by {
            font-size: 0.40rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #94A3B8;
            margin: 0;
            line-height: 1;
        }

        .rfa-brand-logo-line {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 3.5px;
        }

        .rfa-brand-icon {
            width: 13px;
            height: 13px;
            border-radius: 3.5px;
            background-color: #10B981;
            background-image: linear-gradient(135deg, #10B981, #059669);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rfa-brand-icon svg {
            width: 7px;
            height: 7px;
            stroke: #FFFFFF;
        }

        .rfa-brand-name {
            font-size: 0.60rem;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.01em;
            line-height: 1;
        }

        .rfa-brand-name .ai-tag {
            color: #10B981;
            font-weight: 900;
        }

        .rfa-footer-sub {
            font-size: 0.42rem;
            color: #94A3B8;
            font-weight: 500;
            line-height: 1;
            margin: 0;
        }
    </style>

    <!-- Top-Right Organic Wave Shapes — wrapped in div so overflow:hidden works in html2canvas -->
    <div class="rfa-corner-wrap-tr">
        <svg viewBox="0 0 125 110" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M125 0H25C40 25 75 42 105 52C118 56 123 75 125 95V0Z" fill="#D1FAE5"/>
            <path d="M125 0H55C70 20 98 32 118 38C123 40 124 55 125 72V0Z" fill="#10B981"/>
            <path d="M125 0H85C98 14 112 24 122 28C124 30 125 40 125 48V0Z" fill="#047857"/>
        </svg>
    </div>

    <!-- Bottom-Left Organic Wave Shapes — wrapped in div so overflow:hidden works in html2canvas -->
    <div class="rfa-corner-wrap-bl">
        <svg viewBox="0 0 120 105" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 105V25C18 40 48 72 78 88C98 98 108 105 120 105H0Z" fill="#D1FAE5"/>
            <path d="M0 105V50C14 62 38 82 65 92C80 98 92 103 102 105H0Z" fill="#10B981"/>
            <path d="M0 105V75C10 84 25 94 45 98C58 102 68 104 78 105H0Z" fill="#047857"/>
        </svg>
    </div>

    <!-- Bottom-Right Subtle Wave Accent -->
    <div class="rfa-corner-wrap-br">
        <svg viewBox="0 0 85 70" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M85 70H32C48 56 68 52 85 40V70Z" fill="#10B981" fill-opacity="0.8"/>
            <path d="M85 70H55C68 62 76 58 85 50V70Z" fill="#047857"/>
        </svg>
    </div>

    <!-- Top-Left Subtle Wave Accent -->
    <div class="rfa-corner-wrap-tl">
        <svg viewBox="0 0 70 60" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0H45C32 18 20 34 10 52C5 56 0 58 0 60V0Z" fill="#D1FAE5" fill-opacity="0.85"/>
        </svg>
    </div>

    <!-- Ambient Subtle Glow -->
    <div class="rfa-bg-glow"></div>

    <!-- 1. Top Header: [G] Google Badge with horizontal green accent lines -->
    <div class="rfa-top-header">
        <span class="rfa-header-line"></span>
        <div class="rfa-google-pill-badge" title="Google Business Profile">
            <svg viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
                <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
            </svg>
        </div>
        <span class="rfa-header-line right"></span>
    </div>

    <!-- 2. Business Name & Stars -->
    <?php if ($showName): ?>
        <h2 class="rfa-biz-title" id="view-biz-name"><?php echo htmlspecialchars($bizName); ?></h2>
    <?php endif; ?>

    <div class="rfa-star-row" aria-label="5 star rating">
        <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
    </div>

    <!-- 3. Headline: Review Us on Google -->
    <h1 class="rfa-main-headline">
        Review Us on <span class="rfa-google-colored"><span class="rfa-g-blue">G</span><span class="rfa-g-red">o</span><span class="rfa-g-yellow">o</span><span class="rfa-g-blue">g</span><span class="rfa-g-green">l</span><span class="rfa-g-red">e</span></span>
    </h1>

    <!-- 4. QR Code Section with Floating Side Cards & Ticks -->
    <div class="rfa-qr-hero-wrap">
        <!-- Accent radiant ticks around the QR -->
        <span class="rfa-tick tl-1"></span>
        <span class="rfa-tick tl-2"></span>
        <span class="rfa-tick tr-1"></span>
        <span class="rfa-tick tr-2"></span>

        <!-- Floating Left Badge: Amazing! -->
        <div class="rfa-side-card left">
            <div class="rfa-side-icon-circle">★</div>
            <div class="rfa-side-stars">★★★★★</div>
            <div class="rfa-side-label">Amazing!</div>
        </div>

        <!-- Floating Right Badge: Best ever! -->
        <div class="rfa-side-card right">
            <div class="rfa-side-icon-circle">👍</div>
            <div class="rfa-side-stars">★★★★★</div>
            <div class="rfa-side-label">Best ever!</div>
        </div>

        <!-- Master QR Box with Vibrant Emerald Border -->
        <div class="rfa-qr-master-box">
            <div class="rfa-qr-img-wrap">
                <img id="view-qr" src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR Code">
                
                <!-- Center Google Badge -->
                <div class="rfa-qr-center-logo" title="Google Reviews">
                    <svg viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                        <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                        <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                        <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
                    </svg>
                </div>
            </div>

            <!-- Integrated Bottom Pill -->
            <div class="rfa-qr-bottom-bar">
                <span class="rfa-qr-bar-icon">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <rect x="5" y="2" width="14" height="20" rx="3" ry="3"/>
                        <line x1="12" y1="18" x2="12.01" y2="18"/>
                    </svg>
                </span>
                <span class="rfa-qr-bar-text">SCAN & REVIEW WITH AI</span>
            </div>
        </div>
    </div>

    <!-- 5. Takes less than 30 seconds -->
    <div class="rfa-timer-row">
        <span class="rfa-timer-bolt">⚡</span>
        <span class="rfa-timer-tick left"></span>
        <span>Takes less than <span class="rfa-timer-target">30 seconds</span></span>
        <span class="rfa-timer-tick right"></span>
    </div>

    <!-- 6. Trust Pills -->
    <div class="rfa-trust-row">
        <div class="rfa-trust-pill">
            <span class="rfa-trust-check">✓</span>
            <span>Real Reviews</span>
        </div>
        <div class="rfa-trust-pill">
            <span class="rfa-trust-check">✓</span>
            <span>Quick & Easy</span>
        </div>
        <div class="rfa-trust-pill">
            <span class="rfa-trust-check">✓</span>
            <span>Secure</span>
        </div>
    </div>

    <!-- 7. Action Instruction Banner (Non-clickable, flyer-appropriate) -->
    <div class="rfa-action-banner">
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <rect x="5" y="2" width="14" height="20" rx="3" ry="3" fill="none" stroke="#FFFFFF" stroke-width="2"/>
            <line x1="12" y1="18" x2="12.01" y2="18" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <span>SCAN WITH YOUR PHONE</span>
        <span class="rfa-action-arrow">→</span>
    </div>

    <!-- 8. Footer: Powered By ReviewFlow AI -->
    <div class="rfa-footer">
        <span class="rfa-powered-by">POWERED BY</span>
        <div class="rfa-brand-logo-line">
            <div class="rfa-brand-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
            </div>
            <span class="rfa-brand-name">Reviqx <span class="ai-tag">AI</span></span>
        </div>
        <span class="rfa-footer-sub">AI-Powered Google Review Growth System</span>
    </div>

</div>
