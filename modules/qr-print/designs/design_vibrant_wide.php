<?php
/**
 * design_diagonal_split_wide_v5.php
 * Diagonal Split — All class names renamed, right side stripped of
 * background/box-shadow/padding, QR code enlarged.
 */
?>
<div class="qr-design-container n4x8k2mq size-wide <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        /* ── Main Container ── */
        .n4x8k2mq {
            width: 480px; height: 220px;
            background: #F8FAFC; border-radius: 24px; color: #1E293B;
            display: flex; flex-direction: row; align-items: center; gap: 0;
            position: relative; overflow: hidden; box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08), 0 0 0 1px rgba(0,0,0,0.02);
            text-align: left; transition: all 0.3s ease;
            padding: 0 !important;
        }
        .n4x8k2mq.theme-modern { border: 1.5px solid #E2E8F0; }
        .n4x8k2mq.theme-minimal { border: 1.5px solid #F1F5F9; }
        .n4x8k2mq.theme-warm { border: 1.5px solid #FDE68A; }

        @media (max-width: 520px) {
            .n4x8k2mq { 
                width: 100%; max-width: 360px; height: auto; 
                flex-direction: column; align-items: stretch; 
            }
        }

        /* ── Background ── */
        .v6t2p9lz { position: absolute; inset: 0; pointer-events: none; opacity: 0.3; z-index: 0; background-image: radial-gradient(#CBD5E1 1.5px, transparent 1.5px); background-size: 18px 18px; }
        .j8h4d1sc { position: absolute; bottom: -30px; left: -30px; width: 150px; height: 150px; background: radial-gradient(circle, rgba(124, 58, 237, 0.05) 0%, transparent 70%); border-radius: 50%; pointer-events: none; z-index: 0; }

        /* ── Left: Purple Diagonal Base ── */
        .m1r7w5bx {
            position: relative; z-index: 5; width: 40%; height: 100%; flex-shrink: 0;
            background-color: #6D28D9;
            background-image: linear-gradient(135deg, #7C3AED, #6D28D9);
            padding: 10px 10px 10px 18px;
            display: flex; flex-direction: column; align-items: flex-start; justify-content: space-between; 
            clip-path: polygon(0 0, 100% 0, 80% 100%, 0 100%);
            border-radius: 24px 0 0 24px;
        }
        @media (max-width: 520px) {
            .m1r7w5bx { 
                width: 100%; height: auto; padding: 16px 18px 14px;
                clip-path: polygon(0 0, 100% 0, 100% 85%, 0 100%);
                border-radius: 24px 24px 0 0; align-items: center; text-align: center;
            }
        }

        /* ── Left Top: Logo & Name ── */
        .q9f3n6vt { display: flex; align-items: center; gap: 8px; width: 100%; flex-wrap: wrap; }
        .gcircle82 {
            background: #fff; border-radius: 50%; padding: 3px; width: 34px; height: 34px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: flex;
            align-items: center; justify-content: center; flex-shrink: 0;
        }
        .gcircle82 svg { width: 20px; height: 20px; display: block; }

        .h5k1m8jr { 
             font-weight: 700; font-size: calc(0.9rem * var(--font-scale)); 
            color: #FFFFFF; letter-spacing: -0.02em; max-width: 150px; 
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap; 
            text-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        @media (max-width: 520px) { .h5k1m8jr { text-align: center; max-width: 140px; } }

        /* ── Left: Content group (stars + title, tightly paired) ── */
        .e3n9c6qh { margin: 6px 0; display: flex; flex-direction: column; gap: 2px; }

        /* ── Left Stars ── */
        .b2w9t4lq { 
            color: #FCD34D; font-size: calc(0.75rem * var(--font-scale)); 
            letter-spacing: 0.05em; line-height: 1; text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* ── Left: Title ── */
        .f7y3r1nc {
            font-weight: 800; font-size: calc(0.95rem * var(--font-scale));
            color: #FFFFFF; letter-spacing: -0.02em; line-height: 1.15; margin: 0;
            text-shadow: 0 1px 3px rgba(0,0,0,0.12);
        }
        .f7y3r1nc .g { color: #FDE68A; font-weight: 900; }
        @media (max-width: 520px) { .f7y3r1nc { text-align: center; } }

        /* ── Left Bottom: Trust row, then CTA + AI line paired in one row ── */
        .k4m8p2vd { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; width: 100%; }
        @media (max-width: 520px) { .k4m8p2vd { align-items: center; width: 100%; gap: 8px; } }

        .u7d2m5vk { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        @media (max-width: 520px) { .u7d2m5vk { justify-content: center; width: 100%; } }

        /* ── CTA (Filled Purple) ── */
        .x1n6q9wf { 
            background: #fff; color: #6D28D9; font-weight: 800; 
            font-size: calc(0.55rem * var(--font-scale)); padding: 6px 16px; 
            border-radius: 30px; display: inline-flex; align-items: center; gap: 6px; 
            letter-spacing: 0.02em; text-transform: uppercase; 
            transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(255,255,255,0.2);
        }
        .x1n6q9wf:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(255,255,255,0.3); }
        @media (max-width: 520px) { .x1n6q9wf { width: 100%; justify-content: center; } }

        /* ── Trust Badges ── */
        .d8r4t2mk { display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-start; }
        .v3c7h1sq { 
            font-size: 0.4rem; font-weight: 600; color: #E2E8F0; 
            background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); padding: 2px 8px; 
            border-radius: 10px; white-space: nowrap; display: flex; align-items: center; gap: 4px; 
        }
        .v3c7h1sq .cki { color: #FCD34D; font-size: 0.35rem; }
        @media (max-width: 520px) { .d8r4t2mk { justify-content: center; } }

        /* ── AI-Powered line ── */
        .y6b2f9lp { 
            display: inline-flex; align-items: center; gap: 4px; 
            background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); color: #FFFFFF; 
            font-size: calc(0.45rem * var(--font-scale)); font-weight: 700; padding: 2px 8px; border-radius: 10px; 
        }
        .y6b2f9lp .spk { font-size: 0.5rem; }

        /* ── Right: Card (no background / no shadow / no padding) ── */
        .t9m3k7wx {
            flex: 1; display: flex; flex-direction: column; align-items: center;
            justify-content: center; width: 60%; z-index: 10;
            background: none; border-radius: 0;
            box-shadow: none;
            padding: 0; gap: 6px; margin: 0;
        }
        @media (max-width: 520px) {
            .t9m3k7wx { 
                width: 92%; flex-direction: column; align-items: center; 
                padding: 0; margin: -10px auto 0; border-radius: 0; gap: 6px;
            }
        }

        /* ── QR Code (no box / no background / no shadow, enlarged) ── */
        .r2h8n4vq { position: relative; flex-shrink: 0; width: fit-content; margin: 4px 0; }
        .w5j1t9mc { 
            background: transparent; padding: 0; border-radius: 0; 
            box-shadow: none; display: flex; align-items: center; justify-content: center; 
            transition: all 0.35s ease; position: relative; 
        }
        .w5j1t9mc:hover { transform: scale(1.02); }
        .w5j1t9mc img { width: var(--qr-size); height: var(--qr-size); object-fit: contain; border-radius: 4px; }
        .n4x8k2mq .w5j1t9mc img { width: 126px; height: 126px; }
        @media (max-width: 520px) { .n4x8k2mq .w5j1t9mc img { width: 100px; height: 100px; } }

        /* ── Google Badge ── */
        .p7k3d6nb { 
            position: absolute; bottom: -8px; right: -8px; z-index: 13; 
            width: 26px; height: 26px; border-radius: 50%; background: #fff; 
            box-shadow: 0 3px 8px rgba(0,0,0,0.12); display: flex; align-items: center; justify-content: center; 
            border: 1px solid #E5E7EB; transition: transform 0.3s ease; 
        }
        .w5j1t9mc:hover .p7k3d6nb { transform: scale(1.1); }
        .p7k3d6nb svg { width: 16px; height: 16px; }

        /* ── Timer ── */
        .c4v8m2ht { 
            display: flex; align-items: center; gap: 4px; 
            font-size: calc(0.5rem * var(--font-scale)); font-weight: 600; color: #64748B; 
        }
        .c4v8m2ht .tic { font-size: 0.6rem; }
        .c4v8m2ht .tgr { color: #7C3AED; font-weight: 700; }

        /* ── Float Stars ── */
        .q6n2b8wr { position: absolute; z-index: 12; color: #F59E0B; font-size: 0.5rem; animation: gk3l9m 3s ease-in-out infinite; pointer-events: none; }
        .q6n2b8wr.s1 { top: -4px; left: 15%; animation-delay: 0s; }
        .q6n2b8wr.s2 { top: 12%; right: -3px; animation-delay: 0.6s; font-size: 0.45rem; }
        .q6n2b8wr.s3 { bottom: 10%; right: 15%; animation-delay: 1.1s; font-size: 0.5rem; }
        .q6n2b8wr.s4 { bottom: -3px; left: 15%; animation-delay: 1.6s; font-size: 0.4rem; }
        @keyframes gk3l9m { 0%,100% { transform: translateY(0) scale(1); opacity: 0.5; } 50% { transform: translateY(-4px) scale(1.1); opacity: 1; } }

        /* ── Footer: Powered By ── */
        .j3h7v1mx {
            position: relative; z-index: 10; display: flex; flex-direction: column;
            align-items: center; gap: 2px; margin-top: 4px;
        }
        .n8k4q2ct { font-size: 0.4rem; font-weight: 700; color: #9CA3AF; text-transform: uppercase; letter-spacing: 0.06em; }
        .b6t2m9wl { display: flex; align-items: center; gap: 4px; }
        .h1v5k8nr { 
            width: 14px; height: 14px; border-radius: 4px; 
            background-color: #2D9248;
            background-image: linear-gradient(135deg, #34A853, #2D9248); 
            display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(52,168,83,0.2); 
        }
        .h1v5k8nr svg { width: 8px; height: 8px; }
        .m9r3w7ft { 
             font-weight: 800; font-size: 0.5rem; 
            color: #1F2937; letter-spacing: -0.01em; 
        }
        .m9r3w7ft .aig { 
            color: #34A853; font-weight: 900; 
        }

        /* ── Print Styles ── */
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body * { visibility: hidden !important; }
            #flyer-card, #flyer-card * { visibility: visible !important; }
            #flyer-card {
                position: fixed !important; top: 50% !important; left: 50% !important;
                transform: translate(-50%, -50%) !important; width: 160mm !important; height: 75mm !important;
                margin: 0 !important; border: 1px solid rgba(0,0,0,0.1) !important; border-radius: 24px !important;
                box-shadow: none !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;
            }
        }
    </style>

    <!-- Background -->
    <div class="v6t2p9lz"></div>
    <div class="j8h4d1sc"></div>

    <!-- Left: Purple Diagonal Base (Title → Trust → CTA → AI line) -->
    <div class="m1r7w5bx">

        <!-- Top: Logo & Name -->
        <div class="q9f3n6vt">
            <div class="gcircle82">
                <svg viewBox="0 0 18 18" width="20" height="20"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
            </div>
            <?php if ($showName): ?><span class="h5k1m8jr"><?php echo htmlspecialchars($bizName); ?></span><?php endif; ?>
        </div>

        <!-- Stars + Title (grouped) -->
        <div class="e3n9c6qh">
            <div class="b2w9t4lq">★ ★ ★ ★ ★</div>
            <div class="f7y3r1nc">Review Us on <span class="g">Google</span></div>
        </div>

        <!-- Bottom: Trust row, then CTA + AI line paired -->
        <div class="k4m8p2vd">
            <!-- Trust Badges -->
            <div class="d8r4t2mk"><span class="v3c7h1sq"><span class="cki">✓</span> Real Reviews</span><span class="v3c7h1sq"><span class="cki">✓</span> Quick & Easy</span><span class="v3c7h1sq"><span class="cki">✓</span> Secure</span></div>
            <!-- CTA Button + AI-Powered line, side by side -->
            <div class="u7d2m5vk">
                <div class="x1n6q9wf"><span>⭐</span> Scan & Review <span>›</span></div>
            </div>
        </div>

    </div>

    <!-- Right: Card (no background / box-shadow / padding), QR only → Timer → Footer -->
    <div class="t9m3k7wx">

        <!-- QR (no box / no background / no shadow, enlarged) -->
        <div class="r2h8n4vq">
            <div class="w5j1t9mc">
                <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR" id="view-qr">
                <div class="p7k3d6nb"><svg viewBox="0 0 18 18" width="12" height="12"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg></div>
            </div>
            <span class="q6n2b8wr s1">✦</span><span class="q6n2b8wr s2">✦</span><span class="q6n2b8wr s3">✦</span><span class="q6n2b8wr s4">✦</span>
        </div>

        <!-- Timer -->
        <div class="c4v8m2ht"><span class="tic">⚡</span> Takes less than <span class="tgr">30 seconds</span></div>

        <!-- Footer: Powered By -->
        <div class="j3h7v1mx">
            <span class="n8k4q2ct">Powered by</span>
            <div class="b6t2m9wl">
                <div class="h1v5k8nr"><svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
                <span class="m9r3w7ft">Reviqx <span class="aig">AI</span></span>
            </div>
        </div>

    </div>

</div>