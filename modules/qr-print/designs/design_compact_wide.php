<?php
/**
 * design_sunset_ticket_wide_v2.php
 * Sunset Ticket — Reversed Layout, All-New Classes.
 */
?>
<div class="qr-design-container t6p2m8x1 size-wide <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --flyer-padding: <?php echo $padding; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        /* ── Main Container ── */
        .t6p2m8x1 {
            width: 480px; height: 220px;
            background: #FFF8F0; border-radius: 20px; color: #2B2320;
            display: flex; flex-direction: row; align-items: center; gap: 0;
            position: relative; overflow: hidden; box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1px rgba(43,35,32,0.05);
            text-align: left;
        }
        .t6p2m8x1.theme-modern { box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1.5px #FFB800; }
        .t6p2m8x1.theme-minimal { box-shadow: 0 18px 46px rgba(43,35,32,0.12), 0 0 0 1.5px #E7DDD0; }
        .t6p2m8x1.theme-warm { box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1.5px #FF6B4A; }

        @media (max-width: 520px) {
            .t6p2m8x1 { 
                width: 100%; max-width: 360px; height: auto; 
                flex-direction: column; gap: 0; align-items: stretch; 
            }
        }

        /* ── Corner ribbon (Moved to bottom-right) ── */
        .r3j9k1v5 { 
            position: absolute; bottom: 16px; right: -48px; width: 160px; padding: 4px 0; 
            background: #2B2320; color: #FFF8F0; font-size: 0.5rem; font-weight: 800; 
            letter-spacing: 0.12em; text-transform: uppercase; transform: rotate(45deg); 
            z-index: 20; box-shadow: 0 3px 8px rgba(0,0,0,0.25); 
        }
        .t6p2m8x1.size-wide .r3j9k1v5 { display: none; }

        /* ── Left Side: QR + CTA ── */
        .s7d4f2g9 {
            position: relative; z-index: 5; width: 45%; height: 100%; flex-shrink: 0;
            background-color: #FF8C1A;
            background-image: linear-gradient(120deg, #FF6B4A 0%, #FFB800 100%);
            padding: 16px 18px; display: flex; flex-direction: column; 
            align-items: center; justify-content: center; gap: 6px;
            clip-path: polygon(0 0, 100% 0, 100% 100%, 12% 100%);
            border-radius: 20px 0 0 20px;
        }
        @media (max-width: 520px) {
            .s7d4f2g9 { 
                width: 100%; height: auto; padding: 16px 18px 22px;
                clip-path: polygon(0 0, 100% 0, 100% 82%, 0 100%);
                border-radius: 20px 20px 0 0; 
            }
        }

        /* ── Right Side: Branding + CTA ── */
        .h1e8b5c3 {
            flex: 1; display: flex; flex-direction: column; align-items: flex-start;
            justify-content: center; width: 55%; z-index: 10;
            padding: 10px 18px 10px 28px; gap: 8px;
        }
        @media (max-width: 520px) {
            .h1e8b5c3 { 
                width: 100%; flex-direction: column; align-items: center; 
                padding: 12px 16px 16px; gap: 6px; text-align: center;
            }
        }

        /* ── QR Ring ── */
        .q9x2c6v4 { position: relative; flex-shrink: 0; width: fit-content; }
        .w1r4t7y8 { 
            width: calc(var(--qr-size) + 22px); height: calc(var(--qr-size) + 22px); 
            border-radius: 50%; border: 2.5px dashed #FFF8F0; 
            display: flex; align-items: center; justify-content: center; padding: 6px; 
            box-shadow: 0 0 20px rgba(255, 248, 240, 0.3); 
        }
        .e3u5i9o2 { 
            width: 100%; height: 100%; background: #fff; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 4px 14px rgba(43,35,32,0.12); overflow: hidden; 
        }
        .e3u5i9o2 img { width: var(--qr-size); height: var(--qr-size); object-fit: contain; }
        .t6p2m8x1 .e3u5i9o2 img { width: 90px; height: 90px; }
        @media (max-width: 520px) {
            .t6p2m8x1 .e3u5i9o2 img { width: 80px; height: 80px; }
            .w1r4t7y8 { width: calc(80px + 22px); height: calc(80px + 22px); }
        }

        /* ── AI Chip (Moved to bottom-left of ring) ── */
        .a5n7b3m1 { 
            position: absolute; bottom: -4px; left: -4px; z-index: 13; 
            background: #FFF8F0; color: #2B2320; font-size: 0.44rem; font-weight: 800; 
            padding: 3px 7px; border-radius: 10px; letter-spacing: 0.03em; 
            box-shadow: 0 2px 8px rgba(255, 248, 240, 0.4); display: flex; align-items: center; gap: 3px; 
        }

        /* ── Google G Chip (Moved to top-right of ring) ── */
        .l2p8k6d4 { 
            position: absolute; top: -3px; right: -3px; z-index: 13; 
            width: 22px; height: 22px; border-radius: 50%; background: #fff; 
            box-shadow: 0 2px 8px rgba(43,35,32,0.2); display: flex; align-items: center; justify-content: center; 
            border: 1.5px solid #FF6B4A; 
        }
        .l2p8k6d4 svg { width: 12px; height: 12px; }

        /* ── CTA (Solid Pill) ── */
        .c1v8x3z9 { 
            background: #2B2320; color: #FFF8F0; font-weight: 800; 
            font-size: calc(0.6rem * var(--font-scale)); padding: 8px 20px; 
            border-radius: 30px; display: inline-flex; align-items: center; gap: 8px; 
            letter-spacing: 0.03em; text-transform: uppercase; 
            transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(43,35,32,0.2);
        }
        .c1v8x3z9:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(43,35,32,0.3); }
        @media (max-width: 520px) { .c1v8x3z9 { width: 100%; justify-content: center; } }

        /* ── Logo & Name (Right Side) ── */
        .glogo-circle { 
            background: #fff; border-radius: 50%; padding: 4px; width: 28px; height: 28px; 
            display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.12); flex-shrink: 0; 
        }
        .glogo-circle svg { width: 18px; height: 18px; display: block; }

        .b5n9m2x7 { 
           font-weight: 800; font-size: calc(0.95rem * var(--font-scale)); 
            color: #2B2320; letter-spacing: -0.01em; max-width: 180px; 
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap; 
        }

        /* ── Stars ── */
        .s4y7u1i8 { color: #FFB800; font-size: calc(0.8rem * var(--font-scale)); letter-spacing: 0.05em; }

        /* ── Heading ── */
        .h8j2k5p9 { 
             font-weight: 800; font-size: calc(1.1rem * var(--font-scale)); 
            color: #2B2320; letter-spacing: -0.01em; text-transform: uppercase; margin: 0; 
            position: relative; padding-bottom: 4px; 
        }
        .h8j2k5p9::after { 
            content: ""; position: absolute; bottom: 0; left: 0; 
            width: 34px; height: 3px; background-color: #FF6B4A; background-image: linear-gradient(90deg, #FF6B4A, #FFB800); border-radius: 2px; 
        }
        @media (max-width: 520px) {
            .h8j2k5p9::after { left: 50%; transform: translateX(-50%); }
        }

        /* ── Timer ── */
        .t2r8n4f6 { 
            font-size: calc(0.5rem * var(--font-scale)); font-weight: 700; color: #6B5D53; 
        }
        .t2r8n4f6 .tgrn { color: #FF6B4A; font-weight: 800; }

        /* ── Trust ── */
        .p5y2c8v1 { 
            display: flex; align-items: center; gap: 6px; font-size: 0.5rem; font-weight: 700; color: #6B5D53; 
        }
        .p5y2c8v1 .dot { width: 3px; height: 3px; border-radius: 50%; background: #C9BCAC; margin-top: 1px; }

        /* ── Vertical Ticket Perforation Divider ── */
        .v1d7f4k2 {
            position: absolute; top: 10px; bottom: 10px; left: 45%; z-index: 10;
            display: flex; flex-direction: column; justify-content: space-between; align-items: center;
            width: 10px; pointer-events: none;
        }
        .v1d7f4k2 span { 
            width: 4px; height: 4px; border-radius: 50%; background: #E7DDD0; 
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.05); 
        }
        @media (max-width: 520px) {
            .v1d7f4k2 { display: none; }
        }

        /* ── Powered By (Bottom Left) ── */
        .p9w4e2r8 { 
            position: absolute; bottom: 8px; left: 16px; z-index: 10; 
            display: flex; flex-direction: column; align-items: flex-start; gap: 1px;
        }
        .p9w4e2r8-label { font-size: 0.38rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #B4A896; }
        .p9w4e2r8-brand { display: flex; align-items: center; gap: 4px; }
        .p9w4e2r8-icon { 
            width: 12px; height: 12px; border-radius: 4px; 
            background-color: #2D9248;
            background-image: linear-gradient(135deg, #34A853, #2D9248); 
            display: flex; align-items: center; justify-content: center; 
        }
        .p9w4e2r8-icon svg { width: 7px; height: 7px; stroke: #fff; }
        .p9w4e2r8-name { font-size: 0.5rem; font-weight: 800; color: #2B2320; letter-spacing: -0.01em; }
        .p9w4e2r8-name .bai { 
            color: #34A853; font-weight: 900; 
        }
        @media (max-width: 520px) {
            .p9w4e2r8 { position: relative; bottom: auto; left: auto; width: 100%; align-items: center; padding-bottom: 8px; }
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

    <!-- Corner ribbon (Bottom Right) -->
    <div class="r3j9k1v5">Scan &amp; Review</div>

    <!-- Left Side: QR + CTA -->
    <div class="s7d4f2g9">
        
        <!-- QR Ring -->
        <div class="q9x2c6v4">
            <div class="w1r4t7y8">
                <div class="e3u5i9o2">
                    <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR" id="view-qr">
                </div>
            </div>
            <!-- AI Chip (Bottom-Left) -->
            <div class="a5n7b3m1"><span>✨</span> AI</div>
            <!-- Google G Chip (Top-Right) -->
            <div class="l2p8k6d4"><svg viewBox="0 0 18 18" width="12" height="12"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg></div>
        </div>

        <!-- CTA Button (Solid) -->
        <div class="c1v8x3z9"><span>⭐</span> Scan &amp; Review <span>›</span></div>

    </div>

    <!-- Vertical Ticket Perforation Divider -->
    <div class="v1d7f4k2">
        <span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span>
    </div>

    <!-- Right Side: Branding + CTA -->
    <div class="h1e8b5c3">
        
        <!-- Logo & Name -->
        <div style="display: flex; align-items: center; gap: 8px; width: 100%; flex-wrap: wrap;">
            <div class="glogo-circle">
                <svg viewBox="0 0 18 18" width="18" height="18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
            </div>
            <?php if ($showName): ?><span class="b5n9m2x7"><?php echo htmlspecialchars($bizName); ?></span><?php endif; ?>
        </div>

        <!-- Stars -->
        <div class="s4y7u1i8">★ ★ ★ ★ ★</div>

        <!-- Heading -->
        <div class="h8j2k5p9">Rate Your Visit</div>

        <!-- Timer -->
        <div class="t2r8n4f6">Takes less than <span class="tgrn">30 seconds</span></div>

        <!-- Trust Row -->
        <div class="p5y2c8v1"><span>Real Reviews</span><span class="dot"></span><span>Quick &amp; Easy</span><span class="dot"></span><span>Secure</span></div>

    </div>

    <!-- Powered By (Bottom Left, under the QR side) -->
    <div class="p9w4e2r8">
        <span class="p9w4e2r8-label">Powered by</span>
        <div class="p9w4e2r8-brand">
            <div class="p9w4e2r8-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span class="p9w4e2r8-name">Reviqx <span class="bai">AI</span></span>
        </div>
    </div>

</div>