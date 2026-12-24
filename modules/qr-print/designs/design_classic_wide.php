<?php
/**
 * design_classic_wide.php
 * Premium Classic AI Google Business Review Flyer — Wide Layout (480x220)
 * Faithfully matches the official reference design with vibrant Google & emerald styling,
 * horizontal dual-pane architecture, floating badges, and high-visibility QR presentation.
 */

$theme = $theme ?? 'theme-modern';
$template = $template ?? 'normal';
$showName = isset($showName) ? (bool)$showName : true;
$bizName = $bizName ?? 'Business Name';
$qrCodePath = $qrCodePath ?? '';
$qrSize = $qrSize ?? 120;
$padding = $padding ?? 14;
$fontScale = $fontScale ?? 1.0;
?>
<div class="qr-design-container rfa-classic-wide size-wide <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        /* =========================================================
           WIDE CONTAINER (480px x 220px)
        ========================================================= */
        .rfa-classic-wide {
            width: 480px;
            height: 220px;
            min-height: 220px;
            background-color: #FFFFFF;
            border-radius: 20px;
            color: #0F172A;
            display: flex;
            align-items: stretch;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            border: 1.5px solid rgba(22, 163, 74, 0.22);
            box-shadow: 0 14px 34px rgba(16, 185, 129, 0.12), 0 3px 10px rgba(15, 23, 42, 0.05);
        }

        @media (max-width: 520px) {
            .rfa-classic-wide {
                width: 100%;
                max-width: 360px;
                height: auto;
                flex-direction: column;
            }
        }

        /* Top-Right & Bottom-Left Decorative Waves (Export & Print Safe Vector Curves) */
        .rfa-wide-tr-corner {
            position: absolute;
            top: 0;
            right: 0;
            width: 130px;
            height: 100px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .rfa-wide-bl-corner {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 110px;
            height: 85px;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        /* Ambient Glow */
        .rfa-wide-glow {
            position: absolute;
            top: 50%;
            right: 130px;
            transform: translateY(-50%);
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.09) 0%, rgba(255, 255, 255, 0) 70%);
            pointer-events: none;
            z-index: 0;
        }

        /* ── Left Content Column ── */
        .rfa-wide-left {
            flex: 1 1 58%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 12px 14px 10px 16px;
            position: relative;
            z-index: 2;
            min-width: 0;
        }

        .rfa-wide-header-row {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .rfa-wide-google-badge {
            background: #FFFFFF;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.9);
            flex-shrink: 0;
        }

        .rfa-wide-google-badge svg {
            width: 15px;
            height: 15px;
            display: block;
        }

        .rfa-wide-biz-title {
            font-size: calc(0.88rem * var(--font-scale));
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }

        .rfa-wide-stars {
            color: #F59E0B;
            font-size: 0.76rem;
            letter-spacing: 0.06em;
            line-height: 1;
            margin: 3px 0 2px;
            text-shadow: 0 1px 2px rgba(245, 158, 11, 0.25);
        }

        .rfa-wide-headline {
            font-size: calc(1.18rem * var(--font-scale));
            font-weight: 900;
            color: #0F172A;
            letter-spacing: -0.03em;
            line-height: 1.15;
            margin: 0 0 4px;
        }

        .rfa-wide-g-blue { color: #4285F4; }
        .rfa-wide-g-red { color: #EA4335; }
        .rfa-wide-g-yellow { color: #FBBC05; }
        .rfa-wide-g-green { color: #34A853; }

        .rfa-wide-trust-row {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
            margin-bottom: 4px;
        }

        .rfa-wide-trust-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            background-color: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: #065F46;
            font-size: 0.50rem;
            font-weight: 800;
            padding: 2.5px 7px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .rfa-wide-trust-pill .ck {
            color: #10B981;
            font-size: 0.50rem;
            font-weight: 900;
        }

        .rfa-wide-action-banner {
            background-color: #048055;
            background-image: linear-gradient(135deg, #059669, #047857);
            color: #FFFFFF;
            border-radius: 9999px;
            padding: 5px 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.56rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
            width: fit-content;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .rfa-wide-action-banner svg {
            width: 12px;
            height: 12px;
            fill: #FFFFFF;
        }

        .rfa-wide-footer {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.45rem;
            color: #94A3B8;
            font-weight: 600;
            margin-top: 2px;
        }

        .rfa-wide-footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 0.54rem;
            font-weight: 800;
            color: #0F172A;
        }

        .rfa-wide-footer-brand .ai-tag {
            color: #10B981;
            font-weight: 900;
        }

        /* ── Divider ── */
        .rfa-wide-divider {
            width: 1px;
            background-color: rgba(16, 185, 129, 0.25);
            background-image: linear-gradient(180deg, transparent, rgba(16, 185, 129, 0.25), transparent);
            position: relative;
            z-index: 2;
            flex-shrink: 0;
            margin: 12px 0;
        }

        /* ── Right QR Column ── */
        .rfa-wide-right {
            flex: 0 0 40%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 10px 14px;
            position: relative;
            z-index: 2;
            min-width: 0;
        }

        /* Master QR Box with Integrated Bottom Capsule */
        .rfa-wide-qr-box {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            background-color: #059669;
            background-image: linear-gradient(180deg, #10B981 0%, #059669 40%, #047857 100%);
            border-radius: 18px;
            padding: 5px;
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.28), 0 3px 8px rgba(15, 23, 42, 0.08);
        }

        .rfa-wide-qr-wrap {
            position: relative;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            padding: 5px;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.04);
        }

        .rfa-wide-qr-wrap img {
            width: 115px;
            height: 115px;
            object-fit: contain;
            display: block;
            border-radius: 6px;
        }

        .rfa-wide-qr-center-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 23px;
            height: 23px;
            background-color: #FFFFFF;
            border-radius: 50%;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22), 0 0 0 1.5px #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
        }

        .rfa-wide-qr-center-logo svg {
            width: 13px;
            height: 13px;
            display: block;
        }

        .rfa-wide-qr-bar {
            width: 100%;
            padding: 3.5px 6px 1.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            color: #FFFFFF;
            box-sizing: border-box;
        }

        .rfa-wide-qr-bar svg {
            width: 10px;
            height: 10px;
            fill: none;
            stroke: #FFFFFF;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            display: block;
        }

        .rfa-wide-qr-bar-text {
            font-size: 0.45rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            line-height: 1;
            color: #FFFFFF;
        }

        .rfa-wide-timer-badge {
            margin-top: 5px;
            font-size: 0.54rem;
            font-weight: 700;
            color: #065F46;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .rfa-wide-timer-badge span.bolt {
            color: #10B981;
        }
    </style>

    <!-- Top-Right Organic Wave Shapes (Matches Reference Image) -->
    <svg class="rfa-wide-tr-corner" viewBox="0 0 125 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M125 0H25C40 25 75 42 105 52C118 56 123 75 125 95V0Z" fill="#D1FAE5"/>
        <path d="M125 0H55C70 20 98 32 118 38C123 40 124 55 125 72V0Z" fill="#10B981"/>
        <path d="M125 0H85C98 14 112 24 122 28C124 30 125 40 125 48V0Z" fill="#047857"/>
    </svg>

    <!-- Bottom-Left Organic Wave Shapes (Matches Reference Image) -->
    <svg class="rfa-wide-bl-corner" viewBox="0 0 110 85" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 85V20C15 32 40 58 68 70C85 78 95 85 110 85H0Z" fill="#D1FAE5"/>
        <path d="M0 85V40C12 50 32 66 56 74C68 78 80 83 90 85H0Z" fill="#10B981"/>
        <path d="M0 85V60C8 68 20 76 38 79C48 82 58 84 68 85H0Z" fill="#047857"/>
    </svg>

    <!-- Ambient Glow -->
    <div class="rfa-wide-glow"></div>

    <!-- Left Content Column -->
    <div class="rfa-wide-left">
        <div>
            <!-- Header: Google badge + Business Name -->
            <div class="rfa-wide-header-row">
                <div class="rfa-wide-google-badge">
                    <svg viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                        <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                        <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                        <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
                    </svg>
                </div>
                <?php if ($showName): ?>
                    <span class="rfa-wide-biz-title"><?php echo htmlspecialchars($bizName); ?></span>
                <?php endif; ?>
            </div>

            <!-- Stars Row -->
            <div class="rfa-wide-stars">★ ★ ★ ★ ★</div>

            <!-- Main Headline -->
            <h2 class="rfa-wide-headline">
                Review Us on <span class="rfa-wide-g-blue">G</span><span class="rfa-wide-g-red">o</span><span class="rfa-wide-g-yellow">o</span><span class="rfa-wide-g-blue">g</span><span class="rfa-wide-g-green">l</span><span class="rfa-wide-g-red">e</span>
            </h2>

            <!-- Trust Pills -->
            <div class="rfa-wide-trust-row">
                <span class="rfa-wide-trust-pill"><span class="ck">✓</span> Real Reviews</span>
                <span class="rfa-wide-trust-pill"><span class="ck">✓</span> Quick & Easy</span>
                <span class="rfa-wide-trust-pill"><span class="ck">✓</span> Secure</span>
            </div>
        </div>

        <div>
            <!-- Action Banner -->
            <div class="rfa-wide-action-banner">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <rect x="5" y="2" width="14" height="20" rx="3" ry="3" fill="none" stroke="#FFFFFF" stroke-width="2"/>
                    <line x1="12" y1="18" x2="12.01" y2="18" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span>SCAN WITH YOUR PHONE</span>
            </div>

            <!-- Footer Branding -->
            <div class="rfa-wide-footer">
                <span>Powered by</span>
                <span class="rfa-wide-footer-brand">Reviqx <span class="ai-tag">AI</span></span>
            </div>
        </div>
    </div>

    <!-- Divider -->
    <div class="rfa-wide-divider"></div>

    <!-- Right QR Column -->
    <div class="rfa-wide-right">
        <div class="rfa-wide-qr-box">
            <div class="rfa-wide-qr-wrap">
                <img id="view-qr" src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR Code">
                
                <!-- Center Google Badge -->
                <div class="rfa-wide-qr-center-logo" title="Google Reviews">
                    <svg viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                        <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                        <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                        <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
                    </svg>
                </div>
            </div>

            <!-- Integrated Bottom Scan Bar -->
            <div class="rfa-wide-qr-bar">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <rect x="5" y="2" width="14" height="20" rx="3" ry="3"/>
                    <line x1="12" y1="18" x2="12.01" y2="18"/>
                </svg>
                <span class="rfa-wide-qr-bar-text">SCAN & REVIEW WITH AI</span>
            </div>
        </div>

        <div class="rfa-wide-timer-badge">
            <span class="bolt">⚡</span>
            <span>Takes less than <strong>30 seconds</strong></span>
        </div>
    </div>

</div>