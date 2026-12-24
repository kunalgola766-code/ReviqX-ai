<?php
/**
 * design_sunset_ticket.php
 * "Sunset Ticket" QR Review Standee — corner ribbon, banded header,
 * circular QR ring, ticket-perforation footer. 
 */
?>
<div class="qr-design-container d5r8n2k6 size-<?php echo htmlspecialchars($size); ?> <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --flyer-padding: <?php echo $padding; ?>px; --font-scale: <?php echo $fontScale; ?>;">

    <style>
        .d5r8n2k6 {
            background: #FFF8F0; border-radius: 20px; color: #2B2320;
            display: flex; flex-direction: column; align-items: stretch;
            position: relative; overflow: hidden; box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1px rgba(43,35,32,0.05);
            text-align: center;
        }
        .d5r8n2k6.theme-modern { box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1.5px #FFB800; }
        .d5r8n2k6.theme-minimal { box-shadow: 0 18px 46px rgba(43,35,32,0.12), 0 0 0 1.5px #E7DDD0; }
        .d5r8n2k6.theme-warm { box-shadow: 0 18px 46px rgba(43,35,32,0.16), 0 0 0 1.5px #FF6B4A; }

        /* ── Size (kept identical to prior variants) ── */
        .d5r8n2k6.size-flyer { width: 310px; height: 438px; }
        .d5r8n2k6.size-small { width: 240px; height: 240px; }
        .d5r8n2k6.size-standard { width: 310px; height: 310px; }
        .d5r8n2k6.size-rectangle { width: 280px; height: 360px; }
        .d5r8n2k6.size-wide { width: 480px; height: 220px; flex-direction: row; align-items: center; }

        @media (max-width: 520px) {
            .d5r8n2k6.size-wide { width: 100%; max-width: 360px; height: auto; flex-direction: column; }
            .d5r8n2k6.size-flyer { width: 280px; height: 400px; }
            .d5r8n2k6.size-standard { width: 260px; height: 270px; }
        }
        @media (max-width: 380px) {
            .d5r8n2k6.size-flyer { width: 240px; height: 350px; }
            .d5r8n2k6.size-small { width: 200px; height: 200px; }
        }

        /* ── Corner ribbon banner ── */
        .n8k2v5j1 { 
            position: absolute; top: 18px; left: -42px; width: 160px; padding: 4px 0; 
            background: #2B2320; color: #FFF8F0; font-size: 0.5rem; font-weight: 800; 
            letter-spacing: 0.12em; text-transform: uppercase; transform: rotate(-45deg); 
            z-index: 20; box-shadow: 0 3px 8px rgba(0,0,0,0.25); 
        }
        .d5r8n2k6.size-small .n8k2v5j1, .d5r8n2k6.size-wide .n8k2v5j1 { display: none; }

        /* ── Banded header (angled bottom edge via clip-path) ── */
        .w1t6h9c4 {
            position: relative; z-index: 5; width: 100%; flex-shrink: 0;
            background-color: #FF8C1A;
            background-image: linear-gradient(120deg, #FF6B4A 0%, #FFB800 100%);
            padding: 16px 18px 26px; clip-path: polygon(0 0, 100% 0, 100% 82%, 0 100%);
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .d5r8n2k6.size-small .w1t6h9c4 { padding: 10px 12px 18px; }
        .d5r8n2k6.size-wide .w1t6h9c4 { 
            width: 40%; height: 100%; 
            clip-path: polygon(0 0, 100% 0, 88% 100%, 0 100%); 
            flex-direction: column; padding: 16px 18px;
            border-radius: 20px 0 0 20px; /* Fixes square corner on wide layout */
        }
        @media (max-width: 520px) {
            .d5r8n2k6.size-wide .w1t6h9c4 { 
                width: 100%; height: auto; 
                clip-path: polygon(0 0, 100% 0, 100% 82%, 0 100%); 
                border-radius: 20px 20px 0 0; 
                flex-direction: row; padding: 16px 18px 26px;
            }
        }

        .glogo-circle { 
            background: #fff; border-radius: 50%; padding: 4px; width: 26px; height: 26px; 
            display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.15); flex-shrink: 0; 
        }
        .glogo-circle svg { width: 16px; height: 16px; display: block; }
        .d5r8n2k6.size-small .glogo-circle { width: 18px; height: 18px; padding: 2px; }
        .d5r8n2k6.size-small .glogo-circle svg { width: 11px; height: 11px; }

        .e3m7q1s9 { 
            font-weight: 800; font-size: calc(0.88rem * var(--font-scale)); 
            color: #FFF8F0; letter-spacing: -0.01em; max-width: 190px; 
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap; 
            text-shadow: 0 1px 3px rgba(0,0,0,0.15); 
        }
        .d5r8n2k6.size-small .e3m7q1s9 { font-size: 0.56rem; max-width: 110px; }

        /* ── Body panel ── */
        .k4x8r2p6 {
            flex: 1; display: flex; flex-direction: column; align-items: center;
            justify-content: center; gap: 6px; width: 100%; z-index: 10;
            padding: 4px 16px 6px;
        }
        .d5r8n2k6.size-wide .k4x8r2p6 { width: 60%; padding: 10px 16px; }

        /* ── Stars via SVG row ── */
        .b6f1w4l8 { display: flex; gap: 2px; }
        .b6f1w4l8 svg { width: 13px; height: 13px; }
        .d5r8n2k6.size-small .b6f1w4l8 svg { width: 9px; height: 9px; }

        /* ── Heading as underlined tag ── */
        .p2y7u5o3 { 
             font-weight: 800; font-size: calc(1.05rem * var(--font-scale)); 
            color: #2B2320; letter-spacing: -0.01em; text-transform: uppercase; margin: 0; 
            position: relative; padding-bottom: 4px; 
        }
        .p2y7u5o3::after { 
            content: ""; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); 
            width: 34px; height: 3px; background-color: #FF6B4A; background-image: linear-gradient(90deg, #FF6B4A, #FFB800); border-radius: 2px; 
        }
        .d5r8n2k6.size-small .p2y7u5o3 { font-size: 0.62rem; }

        /* ── QR — circular ring frame ── */
        .h9d3g7k1 { position: relative; flex-shrink: 0; margin: 6px 0; width: fit-content; }
        .r5t8y2i6 { 
            width: calc(var(--qr-size) + 22px); height: calc(var(--qr-size) + 22px); 
            border-radius: 50%; border: 2.5px dashed #0EA5A0; 
            display: flex; align-items: center; justify-content: center; padding: 6px; 
            box-shadow: 0 0 20px rgba(14, 165, 160, 0.1); /* Soft neon glow */
        }
        .a1s4d7f2 { 
            width: 100%; height: 100%; background: #fff; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 4px 14px rgba(43,35,32,0.12); overflow: hidden; 
        }
        .a1s4d7f2 img { width: var(--qr-size); height: var(--qr-size); object-fit: contain; }
        .d5r8n2k6.size-flyer .a1s4d7f2 img { width: 100px; height: 100px; }
        .d5r8n2k6.size-small .r5t8y2i6 { width: 62px; height: 62px; border-width: 1.5px; padding: 3px; }
        .d5r8n2k6.size-small .a1s4d7f2 img { width: 48px; height: 48px; }
        .d5r8n2k6.size-standard .a1s4d7f2 img { width: 88px; height: 88px; }
        .d5r8n2k6.size-rectangle .a1s4d7f2 img { width: 88px; height: 88px; }
        .d5r8n2k6.size-wide .a1s4d7f2 img { width: 80px; height: 80px; }

        /* Small "AI" chip pinned to the ring */
        .z6c9v3b1 { 
            position: absolute; top: -4px; right: -4px; z-index: 13; 
            background: #0EA5A0; color: #FFF8F0; font-size: 0.44rem; font-weight: 800; 
            padding: 3px 7px; border-radius: 10px; letter-spacing: 0.03em; 
            box-shadow: 0 2px 8px rgba(14,165,160,0.35); display: flex; align-items: center; gap: 3px; 
        }
        .d5r8n2k6.size-small .z6c9v3b1 { display: none; }

        /* Google G chip at ring bottom */
        .l3n6h9m2 { 
            position: absolute; bottom: -3px; left: -3px; z-index: 13; 
            width: 22px; height: 22px; border-radius: 50%; background: #fff; 
            box-shadow: 0 2px 8px rgba(43,35,32,0.2); display: flex; align-items: center; justify-content: center; 
            border: 1.5px solid #FFF8F0; 
        }
        .l3n6h9m2 svg { width: 12px; height: 12px; }
        .d5r8n2k6.size-small .l3n6h9m2 { width: 15px; height: 15px; }
        .d5r8n2k6.size-small .l3n6h9m2 svg { width: 8px; height: 8px; }

        /* ── Timer as underlined text row ── */
        .u8i2o5p9 { 
            font-size: calc(0.55rem * var(--font-scale)); font-weight: 700; color: #6B5D53; 
            text-decoration: underline; text-decoration-color: #FFB800; text-underline-offset: 3px; 
        }
        .u8i2o5p9 .tgrn { color: #FF6B4A; font-weight: 800; }
        .d5r8n2k6.size-small .u8i2o5p9 { font-size: 0.4rem; }

        /* ── Trust items — dot-separated inline list ── */
        .g2j5k8l1 { 
            display: flex; align-items: center; gap: 6px; font-size: 0.5rem; font-weight: 700; color: #6B5D53; 
            justify-content: center; /* Ensures perfect centering */
        }
        .g2j5k8l1 .dot { 
            width: 3px; height: 3px; border-radius: 50%; background: #C9BCAC; 
            margin-top: 1px; /* Aligns visually with text */
        }
        .d5r8n2k6.size-small .g2j5k8l1 { display: none; }

        /* ── CTA — outlined pill ── */
        .v7b1n4m8 { 
            border: 2px solid #2B2320; color: #2B2320; font-weight: 800; 
            font-size: calc(0.62rem * var(--font-scale)); padding: 7px 20px; 
            border-radius: 24px; display: inline-flex; align-items: center; gap: 6px; 
            letter-spacing: 0.03em; text-transform: uppercase; margin-top: 4px; 
            background: transparent; transition: all 0.2s ease; 
        }
        .v7b1n4m8:hover { background: #2B2320; color: #FFF8F0; transform: translateY(-1px); }
        .d5r8n2k6.size-small .v7b1n4m8 { font-size: 0.42rem; padding: 4px 12px; gap: 4px; }
        @media (max-width: 520px) { .v7b1n4m8 { width: 100%; justify-content: center; } }

        /* ── Footer with ticket-perforation divider ── */
        .q9w2e5r8 { 
            width: 100%; z-index: 10; flex-shrink: 0; padding: 4px 14px 10px; 
            display: flex; flex-direction: column; align-items: center; gap: 4px; 
        }
        .t1y4u7i0 { display: flex; gap: 4px; margin-bottom: 2px; }
        .t1y4u7i0 span { 
            width: 3px; height: 3px; border-radius: 50%; background: #E7DDD0; 
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.05); /* Looks like real paper punch holes */
        }
        
        /* Powered-by row: colors kept exactly as the original brand green */
        .o3p6a9s2 { display: flex; align-items: center; gap: 5px; }
        .k5l8j1h4 { 
            width: 16px; height: 16px; border-radius: 5px; 
            background-color: #2D9248;
            background-image: linear-gradient(135deg, #34A853, #2D9248); 
            display: flex; align-items: center; justify-content: center; 
            box-shadow: 0 1px 3px rgba(52,168,83,0.2); 
        }
        .k5l8j1h4 svg { width: 9px; height: 9px; }
        .n7m0b3v6 { 
             font-weight: 800; font-size: 0.6rem; 
            color: #2B2320; letter-spacing: -0.01em; 
        }
        .n7m0b3v6 .bai { 
            color: #34A853; font-weight: 900; 
        }
        .c4x7z0a3 { font-size: 0.44rem; font-weight: 600; color: #B4A896; letter-spacing: 0.04em; }
        .d5r8n2k6.size-small .q9w2e5r8 { padding: 3px 8px 5px; }
        .d5r8n2k6.size-small .n7m0b3v6 { font-size: 0.44rem; }
        .d5r8n2k6.size-small .c4x7z0a3 { display: none; }
    </style>

    <!-- Corner ribbon -->
    <div class="n8k2v5j1">Scan &amp; Review</div>

    <!-- Banded header -->
    <div class="w1t6h9c4">
        <div class="glogo-circle">
            <svg viewBox="0 0 18 18" width="16" height="16"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
        </div>
        <?php if ($showName): ?><span class="e3m7q1s9"><?php echo htmlspecialchars($bizName); ?></span><?php endif; ?>
    </div>

    <!-- Body -->
    <div class="k4x8r2p6">

        <!-- Stars -->
        <div class="b6f1w4l8">
            <?php for ($i = 0; $i < 5; $i++): ?>
            <svg viewBox="0 0 24 24" fill="#FFB800"><path d="M12 .587l3.668 7.431 8.204 1.193-5.936 5.787 1.401 8.168L12 19.771l-7.337 3.395 1.401-8.168L.128 9.211l8.204-1.193z"/></svg>
            <?php endfor; ?>
        </div>

        <!-- Heading -->
        <div class="p2y7u5o3">Rate Your Visit</div>

        <!-- QR ring -->
        <div class="h9d3g7k1">
            <div class="r5t8y2i6">
                <div class="a1s4d7f2">
                    <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR" id="view-qr">
                </div>
            </div>
            <div class="z6c9v3b1"><span>✨</span> AI</div>
            <div class="l3n6h9m2"><svg viewBox="0 0 18 18" width="12" height="12"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg></div>
        </div>

        <!-- Timer -->
        <div class="u8i2o5p9">Takes less than <span class="tgrn">30 seconds</span></div>

        <!-- Trust — dot separated -->
        <div class="g2j5k8l1"><span>Real Reviews</span><span class="dot"></span><span>Quick &amp; Easy</span><span class="dot"></span><span>Secure</span></div>

        <!-- CTA — outlined -->
        <div class="v7b1n4m8">Scan &amp; Review With AI ›</div>

    </div>

    <!-- Footer with perforation -->
    <div class="q9w2e5r8">
        <div class="t1y4u7i0"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        <div class="o3p6a9s2">
            <div class="k5l8j1h4"><svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
            <span class="n7m0b3v6">Reviqx <span class="bai">AI</span></span>
        </div>
        <span class="c4x7z0a3">AI-Powered Google Review Growth System</span>
    </div>
</div>