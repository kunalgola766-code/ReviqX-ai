<?php
/**
 * design_diagonal_split.php
 * Premium A6 QR Review Standee — Dynamic Diagonal Cut, Unique Classes.
 */
?>
<div class="qr-design-container h9k2m5p8 size-<?php echo htmlspecialchars($size); ?> <?php echo htmlspecialchars($theme); ?>" 
     id="flyer-card" >
    <style>
        /* ── Main Container ── */
        .h9k2m5p8 {
            background: #F9F9FB; /* Very light cool gray */
            border-radius: 22px; color: #1E293B;
            display: flex; flex-direction: column; align-items: center;
            position: relative; overflow: hidden; box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-shadow: 0 15px 35px rgba(0,0,0,0.06), 0 0 0 1px rgba(255,255,255,0.8) inset;
            text-align: center; transition: all 0.3s ease;
            justify-content: flex-start;
            padding-bottom: 0 !important;
        }
        .h9k2m5p8.theme-modern { border: 1px solid #E2E8F0; }
        .h9k2m5p8.theme-minimal { border: 1px solid #F1F5F9; }
        .h9k2m5p8.theme-warm { border: 1px solid #FDE68A; }

        /* ── Size ── (Dimensions unchanged) */
        .h9k2m5p8.size-flyer { width: 310px; height: 438px; }
        .h9k2m5p8.size-small { width: 240px; height: 240px; }
        .h9k2m5p8.size-standard { width: 310px; height: 310px; }
        .h9k2m5p8.size-rectangle { width: 280px; height: 360px; }
        .h9k2m5p8.size-wide { width: 480px; height: 220px; flex-direction: row; align-items: stretch; padding: 0 !important; }

        @media (max-width: 520px) {
            .h9k2m5p8.size-wide { width: 100%; max-width: 360px; height: auto; flex-direction: column; }
            .h9k2m5p8.size-flyer { width: 280px; height: 400px; }
            .h9k2m5p8.size-standard { width: 260px; height: 270px; }
        }
        @media (max-width: 380px) {
            .h9k2m5p8.size-flyer { width: 240px; height: 350px; }
            .h9k2m5p8.size-small { width: 200px; height: 200px; }
        }

        /* ── Background ── */
        .u1r8v3n4 { position: absolute; inset: 0; pointer-events: none; opacity: 0.5; z-index: 0; background-image: radial-gradient(#CBD5E1 1.5px, transparent 1.5px); background-size: 20px 20px; }
        .q5x2b7m9 { position: absolute; bottom: -40px; right: -40px; width: 180px; height: 180px; background: radial-gradient(circle, rgba(124, 58, 237, 0.04) 0%, transparent 70%); border-radius: 50%; pointer-events: none; z-index: 0; }

        /* ── Diagonal Header Block ── */
        .s3j8d1f7 {
            width: 100%; z-index: 5; flex-shrink: 0;
            background-color: #6D28D9;
            background-image: linear-gradient(135deg, #7C3AED, #6D28D9); /* Deep Purple */
            padding: 10px 10px 20px;
            display: flex; flex-direction: column; align-items: center; gap: 2px;
            border-bottom-left-radius: 50px; border-bottom-right-radius: 10px;
            transform: skewX(-4deg) scale(1.01); /* Diagonal Cut */
            position: relative; top: -2px;
        }
        /* Inner wrapper to counter skew for children */
        .s3j8d1f7 > * { transform: skewX(4deg); }

        .h9k2m5p8.size-small .s3j8d1f7 { padding: 12px 12px 20px; border-bottom-left-radius: 30px; border-bottom-right-radius: 6px; }
        .h9k2m5p8.size-wide .s3j8d1f7 { width: 30%; border-radius: 0; border-bottom-left-radius: 50px; border-top-left-radius: 50px; height: 100%; justify-content: center; padding: 10px; transform: skewY(-4deg); top: 0; }
        .h9k2m5p8.size-wide .s3j8d1f7 > * { transform: skewY(4deg); }
        @media (max-width: 520px) { 
            .h9k2m5p8.size-wide .s3j8d1f7 { width: 100%; border-radius: 0; border-bottom-left-radius: 50px; border-bottom-right-radius: 10px; height: auto; padding: 20px 20px 32px; transform: skewX(-4deg); top: -2px; }
            .h9k2m5p8.size-wide .s3j8d1f7 > * { transform: skewX(4deg); }
        }

        .glogo-circle {
            background: #fff; border-radius: 50%; padding: 3px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: flex;
            align-items: center; justify-content: center;
            width: 36px; height: 36px; margin-bottom: 0px;
        }
        .glogo-circle svg { width: 20px; height: 20px; display: block; }
        .h9k2m5p8.size-small .glogo-circle { width: 24px; height: 24px; padding: 2px; }
        .h9k2m5p8.size-small .glogo-circle svg { width: 14px; height: 14px; }

        .a4b7c2v8 {  font-weight: 700; font-size: calc(0.95rem * var(--font-scale)); color: #FFFFFF; letter-spacing: -0.02em; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-align: center; margin-top: 2px; text-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .h9k2m5p8.size-small .a4b7c2v8 { font-size: 0.65rem; max-width: 120px; }

        .u5g8j1m4 { color: #FCD34D; font-size: calc(0.8rem * var(--font-scale)); letter-spacing: 0.05em; line-height: 1; margin-top: 2px; text-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .h9k2m5p8.size-small .u5g8j1m4 { font-size: 0.55rem; }

        /* ── Content Area (Resting on the diagonal) ── */
        .w2n7r4t9 {
            flex: 1; display: flex; flex-direction: column; align-items: center;
            justify-content: center; gap: 2px; width: 86%; z-index: 10;
            background: #FFFFFF; border-radius: 20px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.04);
            padding: 18px 14px; margin-top: -12px; position: relative;
        }
        .h9k2m5p8.size-small .w2n7r4t9 { width: 90%; padding: 10px 8px; border-radius: 14px; margin-top: -8px; gap: 4px; }
        .h9k2m5p8.size-wide .w2n7r4t9 { flex: 1; width: auto; height: 80%; margin: 12px 12px 12px 0; border-radius: 20px; padding: 8px 14px; }
        @media (max-width: 520px) { .h9k2m5p8.size-wide .w2n7r4t9 { width: 86%; height: auto; margin: -12px auto 12px; padding: 18px 14px; } }

        /* ── Heading inside Card ── */
        .c2f6h9l3 { font-weight: 800; font-size: calc(1.15rem * var(--font-scale)); color: #0F172A; letter-spacing: -0.02em; line-height: 1.15; margin: 0 0 4px 0; }
        .c2f6h9l3 .g { color: #7C3AED; font-weight: 900; }
        .h9k2m5p8.size-small .c2f6h9l3 { font-size: 0.7rem; margin-bottom: 2px; }

        /* ── AI Badge ── */
        .o4n8s2w6 { display: inline-flex; align-items: center; gap: 4px; background: #F5F3FF; border: 1px solid #DDD6FE; color: #6D28D9; font-size: calc(0.5rem * var(--font-scale)); font-weight: 700; padding: 3px 10px; border-radius: 12px; letter-spacing: 0.02em; }
        .o4n8s2w6 .spark { font-size: 0.6rem; }
        .h9k2m5p8.size-small .o4n8s2w6 { font-size: 0.36rem; padding: 1px 6px; gap: 2px; }

        /* ── QR ── */
        .h9k2m5p8 .k1p5m9x3 { position: relative; flex-shrink: 0; margin: 4px 0; }
        .h9k2m5p8 .h7r2t6y8 { background: #F8FAFC; padding: 6px; border-radius: 18px; box-shadow: 0 0 0 1px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: center; transition: all 0.35s ease; position: relative; }
        .h9k2m5p8 .h7r2t6y8:hover { transform: scale(1.02); }
        .h9k2m5p8 .h7r2t6y8 img { width: var(--qr-size); height: var(--qr-size); object-fit: contain; border-radius: 4px; }
        .h9k2m5p8.size-flyer .h7r2t6y8 img { width: 122px; height: 122px; }
        .h9k2m5p8.size-small .h7r2t6y8 { padding: 4px; border-radius: 12px; }
        .h9k2m5p8.size-small .h7r2t6y8 img { width: 58px; height: 58px; }
        .h9k2m5p8.size-standard .h7r2t6y8 img { width: 105px; height: 105px; }
        .h9k2m5p8.size-rectangle .h7r2t6y8 img { width: 105px; height: 105px; }
        .h9k2m5p8.size-wide .h7r2t6y8 img { width: 90px; height: 90px; }

        /* ── Float Stars ── */
        .h9k2m5p8 .d6v3b9n2 { position: absolute; z-index: 12; color: #F59E0B; font-size: 0.6rem; animation: j1k2l3 3s ease-in-out infinite; pointer-events: none; }
        .h9k2m5p8 .d6v3b9n2.s1 { top: -5px; left: 15%; animation-delay: 0s; }
        .h9k2m5p8 .d6v3b9n2.s2 { top: 12%; right: -3px; animation-delay: 0.6s; font-size: 0.5rem; }
        .h9k2m5p8 .d6v3b9n2.s3 { bottom: 10%; right: 15%; animation-delay: 1.1s; font-size: 0.55rem; }
        .h9k2m5p8 .d6v3b9n2.s4 { bottom: -3px; left: 15%; animation-delay: 1.6s; font-size: 0.45rem; }
        @keyframes j1k2l3 { 0%,100% { transform: translateY(0) scale(1); opacity: 0.5; } 50% { transform: translateY(-4px) scale(1.1); opacity: 1; } }
        .h9k2m5p8.size-small .d6v3b9n2 { display: none; }

        /* ── G Badge ── */
        .h9k2m5p8 .m4z7x1c5 { position: absolute; bottom: -7px; right: -7px; z-index: 13; width: 24px; height: 24px; border-radius: 50%; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: center; border: 1px solid #E2E8F0; transition: transform 0.3s ease; }
        .h9k2m5p8 .h7r2t6y8:hover .m4z7x1c5 { transform: scale(1.1); }
        .h9k2m5p8.size-small .m4z7x1c5 { width: 18px; height: 18px; bottom: -5px; right: -5px; }
        .h9k2m5p8.size-small .m4z7x1c5 svg { width: 7px; height: 7px; }

        /* ── Bottom Section ── */
        .d4f8j3n1 {
            width: 100%; z-index: 10;
            display: flex; flex-direction: column; align-items: center; gap: 8px;
            padding: 10px 16px 14px;
        }
        .h9k2m5p8.size-wide .d4f8j3n1 { padding: 0 16px 0 0; justify-content: center; height: 100%; gap: 10px; }
        @media (max-width: 520px) { .h9k2m5p8.size-wide .d4f8j3n1 { padding: 8px 16px 14px; height: auto; gap: 8px; } }

        /* ── Timer ── */
        .h9k2m5p8 .f2l8r5w9 { display: flex; align-items: center; gap: 6px; font-size: calc(0.55rem * var(--font-scale)); font-weight: 600; color: #64748B; }
        .h9k2m5p8 .f2l8r5w9 .ticon { font-size: 0.7rem; }
        .h9k2m5p8 .f2l8r5w9 .tgrn { color: #7C3AED; font-weight: 700; }
        .h9k2m5p8.size-small .f2l8r5w9 { font-size: 0.38rem; gap: 4px; }

        /* ── Trust ── */
        .h9k2m5p8 .p9s6j3h1 { display: flex; gap: 6px; flex-wrap: wrap; justify-content: center; }
        .h9k2m5p8 .l7w4q8e2 { font-size: 0.5rem; font-weight: 600; color: #475569; background: #FFFFFF; border: 1px solid #E2E8F0; padding: 4px 10px; border-radius: 12px; white-space: nowrap; display: flex; align-items: center; gap: 4px; }
        .h9k2m5p8 .l7w4q8e2 .ck { color: #10B981; font-size: 0.4rem; }
        .h9k2m5p8.size-small .p9s6j3h1 { display: none; }

        .h9k2m5p8 .t5y1u8o3:hover { background: #6D28D9; transform: translateY(-1px); }
        .h9k2m5p8.size-small .t5y1u8o3 { font-size: 0.42rem; padding: 6px 14px; gap: 5px; }
        @media (max-width: 520px) { .h9k2m5p8 .t5y1u8o3 { width: 100%; justify-content: center; } }

        /* ── Footer — Original Style Unchanged ── */
        .h9k2m5p8 .z8a4s1d61 {
            width: 100%; z-index: 10; flex-shrink: 0;
            padding: 8px 14px 10px;
            display: flex; flex-direction: column; align-items: center; gap: 2px;
            background: #FFFFFF;
            border-top: 1px solid #E2E8F0;
        }
        .h9k2m5p8.size-wide .z8a4s1d61 { padding: 8px 14px; border-top: none; border-left: 1px solid #E2E8F0; }
        @media (max-width: 520px) { .h9k2m5p8.size-wide .z8a4s1d61 { border-top: 1px solid #E2E8F0; border-left: none; } }

        .h9k2m5p8 .g3f7h2j9 { width: 38px; height: 2px; background: #E5E7EB; border-radius: 2px; margin-bottom: 4px; }
        .h9k2m5p8 .v5b9n4m7 { font-size: 0.48rem; font-weight: 700; color: #9CA3AF; text-transform: uppercase; letter-spacing: 0.06em; }
        .h9k2m5p8 .c8x3z6l1 { display: flex; align-items: center; gap: 5px; }
        .h9k2m5p8 .s2d7f0k5 { width: 16px; height: 16px; border-radius: 5px; background-color: #2D9248; background-image: linear-gradient(135deg, #34A853, #2D9248); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(52,168,83,0.2); }
        .h9k2m5p8 .s2d7f0k5 svg { width: 9px; height: 9px; }
        .h9k2m5p8 .r6m1p4w8 { font-weight: 800; font-size: 0.6rem; color: #1F2937; letter-spacing: -0.01em; }
        .h9k2m5p8 .r6m1p4w8 .bai { color: #34A853; font-weight: 900; }
        .h9k2m5p8 .j9q2h5t7 { font-size: 0.44rem; font-weight: 600; color: #C4C8CF; letter-spacing: 0.04em; }
        .h9k2m5p8.size-small .z8a4s1d61 { padding: 5px 8px 4px; }
        .h9k2m5p8.size-small .v5b9n4m7 { font-size: 0.36rem; }
        .h9k2m5p8.size-small .r6m1p4w8 { font-size: 0.44rem; }
        .h9k2m5p8.size-small .s2d7f0k5 { width: 12px; height: 12px; border-radius: 4px; }
        .h9k2m5p8.size-small .s2d7f0k5 svg { width: 7px; height: 7px; }
        .h9k2m5p8.size-small .j9q2h5t7 { display: none; }
    </style>

    <!-- Background -->
    <div class="u1r8v3n4"></div>
    <div class="q5x2b7m9"></div>

    <!-- Diagonal Header (Deep Purple) -->
    <div class="s3j8d1f7">
        <div class="glogo-circle">
            <svg viewBox="0 0 18 18" width="20" height="20"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
        </div>
        <?php if ($showName): ?><span class="a4b7c2v8"><?php echo htmlspecialchars($bizName); ?></span><?php endif; ?>
        <div class="u5g8j1m4">★ ★ ★ ★ ★</div>
    </div>

    <!-- Resting Content Card -->
    <div class="w2n7r4t9">
        <!-- Heading -->
        <div class="c2f6h9l3">Review Us on <span class="g">Google</span></div>

        <!-- AI Badge -->
        <div class="o4n8s2w6"><span class="spark">✨</span> AI-Powered Reviews</div>

        <!-- QR -->
        <div class="k1p5m9x3">
            <div class="h7r2t6y8">
                <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR" id="view-qr">
                <div class="m4z7x1c5"><svg viewBox="0 0 18 18" width="12" height="12"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/></svg></div>
            </div>
            <span class="d6v3b9n2 s1">✦</span><span class="d6v3b9n2 s2">✦</span><span class="d6v3b9n2 s3">✦</span><span class="d6v3b9n2 s4">✦</span>
        </div>
                <div class="f2l8r5w9"><span class="ticon">⚡</span> Takes less than <span class="tgrn">30 seconds</span></div>

    </div>

    <!-- Bottom CTAs -->
    <div class="d4f8j3n1">
        <!-- Timer -->

        <!-- Trust -->
        <div class="p9s6j3h1"><span class="l7w4q8e2"><span class="ck">✓</span> Real Reviews</span><span class="l7w4q8e2"><span class="ck">✓</span> Quick & Easy</span><span class="l7w4q8e2"><span class="ck">✓</span> Secure</span></div>

        <!-- CTA (Deep Purple) -->
    </div>

    <!-- Footer — Original Style Unchanged -->
    <div class="z8a4s1d61">
        <div class="g3f7h2j9"></div>
        <span class="v5b9n4m7">Powered by</span>
        <div class="c8x3z6l1">
            <div class="s2d7f0k5"><svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
            <span class="r6m1p4w8">Reviqx <span class="bai">AI</span></span>
        </div>
        <span class="j9q2h5t7">AI-Powered Google Review Growth System</span>
    </div>
</div>