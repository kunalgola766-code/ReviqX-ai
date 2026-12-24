<?php
/**
 * design_classic_wide.php
 * Classic Design — Wide Layout (480x220)
 */
?>
<div class="qr-design-container cw9x4m2p size-wide <?php echo htmlspecialchars($theme); ?>" 
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        /* ── Main Container ── */
        .cw9x4m2p {
            width: 480px; height: 220px;
            background: #FFFFFF; border-radius: 18px; color: #1F2937;
            display: flex; align-items: center; justify-content: space-between; gap: 20px;
            position: relative; overflow: hidden; box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06); padding: 18px 20px;
            transition: all 0.3s ease;
        }
        
        /* ── Themes ── */
        .cw9x4m2p.theme-modern { }
        .cw9x4m2p.theme-minimal { border: 4px solid #E5E7EB; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
        .cw9x4m2p.theme-warm { border: 4px solid #FBBC05; background: #FFFBEB; color: #78350F; }

        @media (max-width: 520px) {
            .cw9x4m2p { 
                width: 100%; max-width: 360px; height: auto; 
                flex-direction: column; gap: 12px; padding: 16px;
            }
        }

        /* ── Google Stripe ── */
        .cw-stripe {
            position: absolute; top: 0; left: 0; right: 0; height: 5px; z-index: 5;
            background-color: #34A853;
            background-image: linear-gradient(90deg, #4285F4 0%, #34A853 33%, #FBBC05 66%, #EA4335 100%);
        }

        /* ── Left Side ── */
        .cw-left {
            flex: 1.2; display: flex; flex-direction: column; align-items: flex-start;
            justify-content: space-between; height: 100%; text-align: left; z-index: 2;
        }
        @media (max-width: 520px) {
            .cw-left { flex: none; width: 100%; height: auto; gap: 8px; align-items: center; text-align: center; }
        }

        .cw-logo-row { display: flex; align-items: center; gap: 8px; }
        .cw-logo-icon { display: flex; align-items: center; justify-content: center; }
        .cw-logo-icon svg { width: 20px; height: 20px; }
        .cw-biz-name { 
            font-weight: 800; font-size: calc(0.95rem * var(--font-scale)); 
            color: #1F2937; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; 
        }
        .theme-warm .cw-biz-name { color: #78350F; }

        .cw-content { margin: 6px 0; display: flex; flex-direction: column; gap: 2px; }
        .cw-stars { color: #FBBC05; font-size: calc(1rem * var(--font-scale)); letter-spacing: 0.05em; }
        .cw-headline { 
            font-size: calc(1.15rem * var(--font-scale)); font-weight: 900; 
            line-height: 1.25; margin: 0; letter-spacing: -0.03em; color: #1F2937; 
        }
        .cw-headline .accent { color: #34A853; }
        .theme-warm .cw-headline .accent { color: #FBBC05; }

        .cw-timer { font-size: calc(0.58rem * var(--font-scale)); font-weight: 700; color: #9CA3AF; text-transform: uppercase; letter-spacing: 0.05em; }
        .theme-warm .cw-timer { color: #A16207; }

        /* ── Right Side ── */
        .cw-right {
            flex: 0.8; display: flex; flex-direction: column; align-items: center;
            justify-content: center; height: 100%; position: relative; z-index: 2;
        }
        @media (max-width: 520px) {
            .cw-right { flex: none; width: 100%; height: auto; }
        }

        /* ── QR Frame ── */
        .cw-qr-frame {
            position: relative; background: #fff; padding: 8px; border-radius: 14px;
            border: 1.5px solid #E5E7EB; box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }
        .cw-qr-frame img { width: var(--qr-size); height: var(--qr-size); display: block; object-fit: contain; }
        .cw9x4m2p .cw-qr-frame img { width: 125px; height: 125px; }
        @media (max-width: 520px) {
            .cw9x4m2p .cw-qr-frame img { width: 100px; height: 100px; }
        }

        /* ── Google Badge ── */
        .cw-google-badge {
            position: absolute; bottom: -8px; right: -8px;
            background: #fff; border-radius: 50%; padding: 3px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.12); display: flex; align-items: center; justify-content: center;
            border: 1px solid #E5E7EB; width: 26px; height: 26px;
        }
        .cw-google-badge svg { width: 16px; height: 16px; }

        /* ── CTA Button (Pill on the bottom right) ── */
        .cw-cta {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            background-color: #2D9248;
            background-image: linear-gradient(135deg, #34A853, #2D9248); color: #fff;
            font-weight: 800; font-size: calc(0.6rem * var(--font-scale)); 
            padding: 8px 18px; border-radius: 30px; text-transform: uppercase; letter-spacing: 0.05em;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.3); transition: all 0.2s ease; margin-top: 4px;
        }
        .cw-cta:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(52, 168, 83, 0.4); }
        .theme-warm .cw-cta { background: #FBBC05; color: #78350F; box-shadow: 0 4px 12px rgba(251, 188, 5, 0.4); }
        
        @media (max-width: 520px) {
            .cw-cta { width: 100%; justify-content: center; padding: 10px 16px; }
        }

        /* ── Powered By (Original Unchanged) ── */
        .cw-powered {
            position: absolute; bottom: 8px; right: 20px; z-index: 2;
            display: flex; flex-direction: column; align-items: flex-end; gap: 1px;
        }
        .cw-powered-label { font-size: 0.4rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #9CA3AF; }
        .cw-powered-brand { display: flex; align-items: center; gap: 4px; }
        .cw-powered-icon {
            width: 12px; height: 12px; border-radius: 4px;
            background-color: #2D9248;
            background-image: linear-gradient(135deg, #34A853, #2D9248);
            display: flex; align-items: center; justify-content: center;
        }
        .cw-powered-icon svg { width: 7px; height: 7px; stroke: #fff; }
        .cw-powered-name {
            font-size: 0.5rem; font-weight: 800; letter-spacing: -0.01em; color: #374151;
        }
        .cw-powered-name .brand-ai { color: #34A853; font-weight: 900; }
        .theme-warm .cw-powered-name { color: #78350F; }
        .cw-powered-sub { display: none; }

        @media (max-width: 520px) {
            .cw-powered { position: relative; bottom: auto; right: auto; width: 100%; align-items: center; margin-top: 6px; }
            .cw-powered-sub { display: block; font-size: 0.4rem; font-weight: 400; color: #9CA3AF; }
        }

        /* ── Print Styles ── */
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body * { visibility: hidden !important; }
            #flyer-card, #flyer-card * { visibility: visible !important; }
            #flyer-card {
                position: fixed !important; top: 50% !important; left: 50% !important;
                transform: translate(-50%, -50%) !important; width: 160mm !important; height: 75mm !important;
                margin: 0 !important; border: 1px solid rgba(0,0,0,0.1) !important; border-radius: 20px !important;
                box-shadow: none !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;
            }
        }
    </style>

    <!-- Google Stripe -->
    <div class="cw-stripe"></div>

    <!-- Left Side: Branding & CTA -->
    <div class="cw-left">
        <!-- Logo and Business Name -->
        <div class="cw-logo-row">
            <div class="cw-logo-icon">
                <svg viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
            </div>
            <?php if ($showName): ?>
                <span class="cw-biz-name"><?php echo htmlspecialchars($bizName); ?></span>
            <?php endif; ?>
        </div>

        <!-- Heading and Stars -->
        <div class="cw-content">
            <div class="cw-stars">★ ★ ★ ★ ★</div>
            <h3 class="cw-headline">Loved our service?<br>Leave a <span class="accent">Google Review</span></h3>
        </div>

        <!-- Timer + CTA Row -->
        <div style="display: flex; align-items: center; gap: 16px; width: 100%; flex-wrap: wrap;">
            <span class="cw-timer">Takes less than 30 seconds</span>
            <div class="cw-cta">
                <span style="font-size: 1.1em;">⭐</span> Review Us <span style="font-size: 1.2em;">›</span>
            </div>
        </div>
    </div>

    <!-- Right Side: QR Code Area -->
    <div class="cw-right">
        <div class="cw-qr-frame">
            <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="QR Code" id="view-qr">
            <div class="cw-google-badge">
                <svg viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
            </div>
        </div>
    </div>

    <!-- Powered By — Original Branding (Bottom Right) -->
    <div class="cw-powered">
        <span class="cw-powered-label">Powered by</span>
        <div class="cw-powered-brand">
            <div class="cw-powered-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span class="cw-powered-name">Reviqx <span class="brand-ai">AI</span></span>
        </div>
        <span class="cw-powered-sub">AI-Powered Google Review Growth System</span>
    </div>
</div>