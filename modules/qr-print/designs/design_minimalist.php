<?php
/**
 * design_minimalist.php
 * Premium Minimalist AI Google Business Review Flyer (A6 portrait format)
 */

$theme = $theme ?? 'theme-modern';
$template = $template ?? 'normal';
$size = $size ?? 'flyer';
$showName = isset($showName) ? (bool)$showName : true;
$bizName = $bizName ?? 'Business Name';
$qrCodePath = $qrCodePath ?? '';
$qrSize = $qrSize ?? 125;
$padding = $padding ?? 14;
$fontScale = $fontScale ?? 1.0;
?>
<div class="qr-design-container x9k2m4p7 size-<?php echo htmlspecialchars($size); ?> <?php echo htmlspecialchars($theme); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize; ?>px; --flyer-padding: <?php echo $padding; ?>px; --font-scale: <?php echo $fontScale; ?>; padding: <?php echo $padding; ?>px;">

    <style>

        /* =========================================================
           CORE CARD
        ========================================================= */
        .x9k2m4p7 {
            background:
                radial-gradient(circle at 100% 0%, rgba(52,168,83,0.055), transparent 28%),
                radial-gradient(circle at 0% 100%, rgba(66,133,244,0.035), transparent 25%),
                #FFFFFF;
            border-radius: 18px;
            color: #1F2937;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;

            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;

            box-shadow:
                0 18px 45px rgba(15,23,42,0.10),
                0 4px 14px rgba(15,23,42,0.04),
                0 0 0 1px rgba(15,23,42,0.035);

            text-align: center;
            transition: all 0.3s ease;
            justify-content: flex-start;
        }

        .x9k2m4p7.theme-modern {
            border: 2px solid #E5E7EB;
        }

        .x9k2m4p7.theme-minimal {
            border: 2px solid #E5E7EB;
        }

        .x9k2m4p7.theme-warm {
            border: 2px solid #FDE68A;
        }


        /* =========================================================
           SIZE — KEEP EXACTLY AS ORIGINAL
        ========================================================= */
        .x9k2m4p7.size-flyer {
            width: 310px;
            min-height: 470px;
            height: auto;
            padding: 14px 16px 12px 16px !important;
        }

        .x9k2m4p7.size-small {
            width: 240px;
            height: 240px;
            padding: 5px 8px 0 8px !important;
            gap: 2px;
        }

        .x9k2m4p7.size-standard {
            width: 310px;
            height: 310px;
            padding: 8px 14px 0 14px !important;
            gap: 3px;
        }

        .x9k2m4p7.size-rectangle {
            width: 280px;
            height: 360px;
            padding: 8px 14px 0 14px !important;
            gap: 3px;
        }

        .x9k2m4p7.size-wide {
            width: 480px;
            height: 220px;
            flex-direction: row;
            gap: 1.25rem;
            padding: 10px 18px 0 18px !important;
        }

        @media (max-width: 520px) {

            .x9k2m4p7.size-wide {
                width: 100%;
                max-width: 360px;
                height: auto;
                flex-direction: column;
                padding: 8px 12px 0 12px !important;
            }

            .x9k2m4p7.size-flyer {
                width: 280px;
                height: 400px;
            }

            .x9k2m4p7.size-standard {
                width: 260px;
                height: 270px;
            }
        }

        @media (max-width: 380px) {

            .x9k2m4p7.size-flyer {
                width: 240px;
                height: 350px;
            }

            .x9k2m4p7.size-small {
                width: 200px;
                height: 200px;
            }
        }


        /* =========================================================
           BACKGROUND
        ========================================================= */
        .t3n8r1z6 {
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0.018;
            z-index: 0;

            background-image:
                radial-gradient(
                    circle,
                    #34A853 1.2px,
                    transparent 1.2px
                );

            background-size: 24px 24px;
        }

        .w5p2j9v4 {
            position: absolute;
            top: -45px;
            right: -45px;
            width: 145px;
            height: 145px;

            background:
                radial-gradient(
                    circle,
                    rgba(52,168,83,0.105) 0%,
                    rgba(52,168,83,0.035) 38%,
                    transparent 72%
                );

            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .q7m1k8s3 {
            position: absolute;
            bottom: -35px;
            left: -35px;
            width: 120px;
            height: 120px;

            background:
                radial-gradient(
                    circle,
                    rgba(66,133,244,0.065) 0%,
                    transparent 72%
                );

            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }


        /* =========================================================
           GOOGLE COLOR STRIPE
        ========================================================= */
        .r4d9g2h6 {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            z-index: 5;

            background-color: #34A853;
            background-image:
                linear-gradient(
                    90deg,
                    #4285F4 0%,
                    #34A853 33%,
                    #FBBC05 66%,
                    #EA4335 100%
                );
        }



        /* =========================================================
           SIDE REVIEW STICKER CARDS (Flanking Left & Right of QR)
        ========================================================= */
        .x9k2m4p7 .b8n3v6x1,
        .b8n3v6x1 {
            position: absolute !important;
            top: 50% !important;
            z-index: 5 !important;
            width: 52px !important;
            max-width: 52px !important;
            background: #FFFFFF !important;
            background-color: #FFFFFF !important;
            border: 1px solid rgba(226, 232, 240, 0.95) !important;
            border-radius: 10px !important;
            padding: 4px 5px !important;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(0, 0, 0, 0.04) !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 1px !important;
            text-align: center !important;
            pointer-events: none !important;
            box-sizing: border-box !important;
        }

        .x9k2m4p7 .b8n3v6x1.ftl {
            left: 2px !important;
            right: auto !important;
            transform: translateY(-50%) rotate(-3deg) !important;
        }

        .x9k2m4p7 .b8n3v6x1.ftr {
            right: 2px !important;
            left: auto !important;
            transform: translateY(-50%) rotate(3deg) !important;
        }

        .x9k2m4p7 .j2k5m8p1 {
            width: 17px !important;
            height: 17px !important;
            border-radius: 50% !important;
            font-size: 0.46rem !important;
            font-weight: 800 !important;
            color: #FFFFFF !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
            margin-bottom: 1px !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15) !important;
        }

        .x9k2m4p7 .n4r7t1w3 {
            color: #FBBC05 !important;
            font-size: 0.44rem !important;
            line-height: 1 !important;
            letter-spacing: 0.5px !important;
            white-space: nowrap !important;
        }

        .x9k2m4p7 .v6z9c3l5 {
            color: #374151 !important;
            font-size: 0.44rem !important;
            line-height: 1.15 !important;
            font-weight: 700 !important;
            white-space: nowrap !important;
            max-width: 48px !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        /* In small card sizes, hide side cards so QR code stays prominent */
        .x9k2m4p7.size-small .b8n3v6x1 {
            display: none !important;
        }


        /* =========================================================
           TOP BRANDING
        ========================================================= */
        .y8u2o5s7 {
            margin-top: 10px;
            position: relative;
            z-index: 10;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            width: 100%;

            margin-bottom: 5px;
        }

        .glogo-circle {
            background: #FFFFFF;

            border-radius: 50%;

            padding: 4px;

            box-shadow:
                0 4px 12px rgba(15,23,42,0.11),
                0 0 0 4px rgba(52,168,83,0.025);

            display: flex;
            align-items: center;
            justify-content: center;

            border: 1px solid #E5E7EB;

            width: 32px;
            height: 32px;

            margin-bottom: 3px;
        }

        .glogo-circle svg {
            width: 20px;
            height: 20px;
            display: block;
        }

        .x9k2m4p7.size-small .glogo-circle {
            width: 24px;
            height: 24px;
            padding: 3px;
        }

        .x9k2m4p7.size-small .glogo-circle svg {
            width: 14px;
            height: 14px;
        }

        .i3p6a9d2 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-weight: 700;

            font-size:
                calc(0.9rem * var(--font-scale));

            line-height: 1.2;

            color: #111827;

            letter-spacing: -0.015em;

            max-width: 200px;

            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;

            text-align: center;
        }

        .x9k2m4p7.size-small .i3p6a9d2 {
            font-size: 0.6rem;
            max-width: 120px;
        }
        .review-stars {
            color: #FBBC05;
            font-size: 1rem !important;
            line-height: 1;
            letter-spacing: 1px;
            margin-top: 3px;
            filter: drop-shadow(0 1px 2px rgba(251,188,5,0.15));
        }

        .x9k2m4p7.size-small .review-stars {
            font-size: 0.42rem;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }



        /* =========================================================
           CONTENT
        ========================================================= */
        .content-wrap {
            flex: 1;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            gap: 5px;

            width: 100%;

            z-index: 10;

            padding-bottom: 6px;
        }

        .x9k2m4p7.size-wide .content-wrap {
            flex: 1;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }


        /* =========================================================
           STARS
        ========================================================= */
        .u5g8j1m4 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            color: #FBBC05;

            font-size:
                calc(0.9rem * var(--font-scale));

            letter-spacing: 0.08em;

            line-height: 1;

            filter:
                drop-shadow(
                    0 1px 2px rgba(251,188,5,0.12)
                );
        }

        .x9k2m4p7.size-small .u5g8j1m4 {
            font-size: 0.6rem;
        }


        /* =========================================================
           HEADING
        ========================================================= */
        .c2f6h9l32 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-weight: 700;

            font-size:
                calc(1.2rem * var(--font-scale));

            color: #111827;

            letter-spacing: -0.035em;

            line-height: 1.12;

            margin: 0;
        }

        .c2f6h9l32 .g {
            color: #34A853;
            font-weight: 900;
        }

        .x9k2m4p7.size-small .c2f6h9l32 {
            font-size: 0.7rem;
        }


        .content-wrap {
            position: relative;
            z-index: 2;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1 1 auto;
            justify-content: space-evenly;
            padding: 0 4px;
        }

        /* =========================================================
           QR WRAPPER
        ========================================================= */
        .k1p5m9x3 {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            flex-shrink: 0;
            margin: 4px 0;
            z-index: 2;
        }


        /* =========================================================
           STYLISH QR BORDER - Google 4-Color Gradient Frame
        ========================================================= */
        .x9k2m4p7 .h7r2t6y8,
        .h7r2t6y8 {
            position: relative;
            background-color: #4285F4 !important;
            background-image: linear-gradient(90deg, #4285F4 0%, #34A853 33%, #FBBC05 66%, #EA4335 100%) !important;
            padding: 5px !important;
            border-radius: 18px !important;
            display: inline-flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 10px 24px rgba(66, 133, 244, 0.20), 0 3px 8px rgba(15, 23, 42, 0.08) !important;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
            z-index: 2;
        }

        .x9k2m4p7 .h7r2t6y8-inner,
        .h7r2t6y8-inner {
            position: relative;
            background: #FFFFFF !important;
            background-color: #FFFFFF !important;
            padding: 5px !important;
            border-radius: 13px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.04) !important;
        }

        .x9k2m4p7 .h7r2t6y8-bar,
        .h7r2t6y8-bar {
            width: 100% !important;
            padding: 4px 6px 2px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            color: #FFFFFF !important;
            box-sizing: border-box !important;
        }

        .x9k2m4p7 .h7r2t6y8-bar svg,
        .h7r2t6y8-bar svg {
            width: 10px !important;
            height: 10px !important;
            fill: none !important;
            stroke: #FFFFFF !important;
            stroke-width: 2 !important;
            stroke-linecap: round !important;
            stroke-linejoin: round !important;
            display: block !important;
            flex-shrink: 0 !important;
        }

        .x9k2m4p7 .h7r2t6y8-bar-text,
        .h7r2t6y8-bar-text {
            font-size: 0.45rem !important;
            font-weight: 800 !important;
            letter-spacing: 0.04em !important;
            text-transform: uppercase !important;
            line-height: 1.1 !important;
            text-align: center !important;
            color: #FFFFFF !important;
            white-space: nowrap !important;
        }

        .x9k2m4p7 .h7r2t6y8:hover {
            transform: scale(1.02);
            box-shadow: 0 12px 26px rgba(66, 133, 244, 0.26) !important;
        }

        .x9k2m4p7 .h7r2t6y8 img,
        .x9k2m4p7 .h7r2t6y8-inner img {
            position: relative;
            z-index: 2;
            width: var(--qr-size, 118px);
            height: var(--qr-size, 118px);
            min-width: 60px;
            min-height: 60px;
            object-fit: contain;
            border-radius: 7px;
            display: block;
        }

        /* Flyer QR */
        .x9k2m4p7.size-flyer .h7r2t6y8 img,
        .x9k2m4p7.size-flyer .h7r2t6y8-inner img {
            width: 118px;
            height: 118px;
        }

        /* Small */
        .x9k2m4p7.size-small .h7r2t6y8 {
            padding: 4px;
            border-radius: 10px;
            box-shadow: 0 6px 16px rgba(15,23,42,0.08);
        }

        .x9k2m4p7.size-small .h7r2t6y8 img,
        .x9k2m4p7.size-small .h7r2t6y8-inner img {
            width: 60px;
            height: 60px;
        }

        /* Standard */
        .x9k2m4p7.size-standard .h7r2t6y8 img,
        .x9k2m4p7.size-standard .h7r2t6y8-inner img {
            width: 105px;
            height: 105px;
        }

        /* Rectangle */
        .x9k2m4p7.size-rectangle .h7r2t6y8 img,
        .x9k2m4p7.size-rectangle .h7r2t6y8-inner img {
            width: 105px;
            height: 105px;
        }

        /* Wide */
        .x9k2m4p7.size-wide .h7r2t6y8 img,
        .x9k2m4p7.size-wide .h7r2t6y8-inner img {
            width: 100px;
            height: 100px;
        }

        /* =========================================================
           FLOATING QR STARS (Hidden in Minimalist for Clean QR Focus)
        ========================================================= */
        .x9k2m4p7 .d6v3b9n2,
        .d6v3b9n2 {
            display: none !important;
        }

        /* =========================================================
           GOOGLE BADGE ON QR
        ========================================================= */
        .x9k2m4p7 .m4z7x1c5,
        .m4z7x1c5 {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            bottom: auto !important;
            right: auto !important;
            transform: translate(-50%, -50%) !important;
            z-index: 10 !important;
            width: 26px !important;
            height: 26px !important;
            border-radius: 50% !important;
            background: #FFFFFF !important;
            background-color: #FFFFFF !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22), 0 0 0 2px #FFFFFF !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            border: none !important;
            transition: transform 0.3s ease;
        }

        .x9k2m4p7 .h7r2t6y8:hover .m4z7x1c5 {
            transform: translate(-50%, -50%) scale(1.1) !important;
        }

        .x9k2m4p7.size-small .m4z7x1c5 {
            width: 18px;
            height: 18px;
        }

        .x9k2m4p7.size-small .m4z7x1c5 svg {
            width: 8px;
            height: 8px;
        }


        /* =========================================================
           TIMER
        ========================================================= */
        .f2l8r5w9 {
            display: flex;
            align-items: center;

            gap: 5px;

            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-size:
                calc(0.58rem * var(--font-scale));

            font-weight: 600;

            letter-spacing: 0.01em;

            color: #6B7280;

            font-variant-numeric: tabular-nums;
        }

        .f2l8r5w9 .ticon {
            font-size: 0.7rem;
        }

        .x9k2m4p7 .f2l8r5w9 .tgrn,
        .f2l8r5w9 .tgrn {
            color: #34A853 !important;
            font-weight: 800;
        }

        .x9k2m4p7.size-small .f2l8r5w9 {
            font-size: 0.4rem;
            gap: 3px;
        }


        /* =========================================================
           TRUST TAGS
        ========================================================= */
        .p9s6j3h1 {
            display: flex;

            gap: 4px;

            flex-wrap: wrap;

            justify-content: center;
        }

        .l7w4q8e2 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-size: 0.48rem;

            font-weight: 600;

            letter-spacing: 0.01em;

            color: #6B7280;

            background: rgba(249,250,251,0.9);

            border: 1px solid #E5E7EB;

            padding: 3px 8px;

            border-radius: 14px;

            white-space: nowrap;

            display: flex;
            align-items: center;

            gap: 4px;
        }

        .l7w4q8e2 .ck {
            color: #34A853;

            font-size: 0.45rem;

            font-weight: 800;
        }

        .x9k2m4p7.size-small .p9s6j3h1 {
            display: none;
        }


        /* =========================================================
           CTA
        ========================================================= */
        .t5y1u8o3 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            width: 100%;

            justify-content: center;

            background-color: #2D9248;
            background-image:
                linear-gradient(
                    135deg,
                    #34A853 0%,
                    #2D9248 100%
                );

            color: #FFFFFF;

            font-weight: 700;

            font-size:
                calc(0.65rem * var(--font-scale));

            padding: 8px 22px;

            border-radius: 24px;

            box-shadow:
                0 5px 15px rgba(52,168,83,0.22),
                inset 0 1px 0 rgba(255,255,255,0.18);

            display: flex;
            align-items: center;

            gap: 6px;

            letter-spacing: 0.035em;

            text-transform: uppercase;

            transition: all 0.2s ease;

            margin-top: 4px;
        }

        .t5y1u8o3:hover {
            transform: translateY(-2px);

            box-shadow:
                0 8px 20px rgba(52,168,83,0.29),
                inset 0 1px 0 rgba(255,255,255,0.18);
        }

        .x9k2m4p7.size-small .t5y1u8o3 {
            font-size: 0.44rem;
            padding: 4px 12px;
            gap: 4px;
        }


        /* =========================================================
           FOOTER
        ========================================================= */
        .z8a4s1d6 {
            width: 100%;

            z-index: 10;

            flex-shrink: 0;

            padding: 0 14px 8px;

            background: transparent !important;

            display: flex;
            flex-direction: column;
            align-items: center;

            gap: 2px;

            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;
        }

        .g3f7h2j9 {
            width: 42px;
            height: 2px;

            background: #E5E7EB;

            border-radius: 2px;

            margin-bottom: 4px;
        }

        .v5b9n4m7 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-size: 0.45rem;

            font-weight: 600;

            color: #9CA3AF;

            text-transform: uppercase;

            letter-spacing: 0.09em;
        }

        .c8x3z6l1 {
            display: flex;
            align-items: center;

            gap: 5px;
        }

        .s2d7f0k5 {
            width: 16px;
            height: 16px;

            border-radius: 5px;

            background-color: #2D9248;
            background-image:
                linear-gradient(
                    135deg,
                    #34A853,
                    #2D9248
                );

            display: flex;
            align-items: center;
            justify-content: center;

            box-shadow:
                0 2px 5px rgba(52,168,83,0.18);
        }

        .s2d7f0k5 svg {
            width: 9px;
            height: 9px;
        }

        .r6m1p4w8 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-weight: 700;

            font-size: 0.6rem;

            color: #1F2937;

            letter-spacing: -0.015em;
        }

        .r6m1p4w8 .bai {
            color: #34A853;
            font-weight: 800;
        }

        .j9q2h5t7 {
            font-family:
                'Outfit',
                'IBM Plex Sans',
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            font-size: 0.42rem;

            font-weight: 500;

            color: #C4C8CF;

            letter-spacing: 0.03em;
        }

        .x9k2m4p7.size-small .z8a4s1d6 {
            padding: 5px 8px 4px;
        }

        .x9k2m4p7.size-small .v5b9n4m7 {
            font-size: 0.36rem;
        }

        .x9k2m4p7.size-small .r6m1p4w8 {
            font-size: 0.44rem;
        }

        .x9k2m4p7.size-small .s2d7f0k5 {
            width: 12px;
            height: 12px;
            border-radius: 4px;
        }

        .x9k2m4p7.size-small .s2d7f0k5 svg {
            width: 7px;
            height: 7px;
        }

        .x9k2m4p7.size-small .j9q2h5t7 {
            display: none;
        }

.b8n3v6xds1 {
    position: absolute;
    z-index: 15;

    width: auto;
    max-width: 74px;
    min-width: 58px;

    background: rgba(255,255,255,0.96);

    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);

    border: 1px solid rgba(15,23,42,0.065);

    border-radius: 10px;

    padding: 5px 6px;

    box-shadow:
        0 7px 18px rgba(15,23,42,0.085),
        0 2px 5px rgba(15,23,42,0.035);

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    gap: 1px;

    text-align: center;

    font-family:
        'Outfit',
        'IBM Plex Sans',
        -apple-system,
        BlinkMacSystemFont,
        'Segoe UI',
        sans-serif;

    pointer-events: none;
}

.b8n3v6xds1.ftl {
    top: 52%;
    left: 5px;
    transform: translateY(-50%) rotate(-3deg);
}

.x9k2m4p7.size-small .b8n3v6xds1 {
    display: none;
}

@media (max-width: 380px) {
    .x9k2m4p7 .b8n3v6xds1 {
        display: none;
    }
}


    </style>


    <!-- =========================================================
         BACKGROUND
    ========================================================= -->
    <div class="t3n8r1z6"></div>
    <div class="w5p2j9v4"></div>
    <div class="q7m1k8s3"></div>


    <!-- =========================================================
         GOOGLE COLOR STRIPE
    ========================================================= -->
    <div class="r4d9g2h6"></div>





    <!-- =========================================================
         TOP GOOGLE BRANDING
    ========================================================= -->
    <div class="y8u2o5s7">

        <div class="glogo-circle">

            <svg viewBox="0 0 18 18" width="20" height="20">

                <path
                    fill="#4285F4"
                    d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"
                />

                <path
                    fill="#34A853"
                    d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"
                />

                <path
                    fill="#FBBC05"
                    d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55.957 13.039l3.007-2.332z"
                />

                <path
                    fill="#EA4335"
                    d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"
                />

            </svg>

        </div>

        <?php if ($showName): ?>

            <span class="i3p6a9d2">
                <?php echo htmlspecialchars($bizName); ?>
            </span>

        <?php endif; ?>

        <div class="review-stars" aria-label="5 star rating">★★★★★</div>

    </div>


    <!-- =========================================================
         MAIN CONTENT
    ========================================================= -->
    <div class="content-wrap">


        <!-- Heading -->
        <div class="c2f6h9l32" style="margin: 2px 0 4px 0;">
            Review Us on <span class="g">Google</span>
        </div>

        <!-- =====================================================
             QR HERO WITH FLANKING LEFT & RIGHT STICKERS
        ===================================================== -->
        <div class="k1p5m9x3" style="position: relative; display: flex; align-items: center; justify-content: center; width: 100%; flex-shrink: 0; margin: 3px 0 4px 0; z-index: 2;">

            <!-- Left Sticker Card (beside QR on the left, NOT on top) -->
            <div class="b8n3v6x1 ftl">
                <div class="j2k5m8p1" style="background: #4285F4;">★</div>
                <div class="n4r7t1w3">★★★★★</div>
                <div class="v6z9c3l5">Amazing!</div>
            </div>

            <!-- Central QR Frame with Google 4-Color Gradient Border -->
            <div class="h7r2t6y8" style="position: relative; background-color: #4285F4; background-image: linear-gradient(90deg, #4285F4 0%, #34A853 33%, #FBBC05 66%, #EA4335 100%); padding: 5px; border-radius: 18px; display: inline-flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 10px 24px rgba(66, 133, 244, 0.20), 0 3px 8px rgba(15, 23, 42, 0.08); z-index: 2;">
                <div class="h7r2t6y8-inner" style="position: relative; background: #FFFFFF; background-color: #FFFFFF; padding: 5px; border-radius: 13px; display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.04);">
                    <img
                        src="<?php echo htmlspecialchars($qrCodePath); ?>"
                        alt="Review QR"
                        id="view-qr"
                        style="width: 118px; height: 118px; object-fit: contain; display: block; border-radius: 7px; position: relative; z-index: 2;"
                    >

                    <!-- Center Google Badge -->
                    <div class="m4z7x1c5" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 24px; height: 24px; background: #FFFFFF; background-color: #FFFFFF; border-radius: 50%; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22), 0 0 0 2px #FFFFFF; display: flex; align-items: center; justify-content: center; z-index: 3;">
                        <svg viewBox="0 0 18 18" width="12" height="12">
                            <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                            <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                            <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                            <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
                        </svg>
                    </div>
                </div>

                <!-- Integrated Bottom Scan Bar -->
                <div class="h7r2t6y8-bar" style="width: 100%; padding: 4px 6px 2px; display: flex; align-items: center; justify-content: center; gap: 4px; color: #FFFFFF; box-sizing: border-box;">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="width: 10px; height: 10px; fill: none; stroke: #FFFFFF; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; display: block; flex-shrink: 0;">
                        <rect x="5" y="2" width="14" height="20" rx="3" ry="3"/>
                        <line x1="12" y1="18" x2="12.01" y2="18"/>
                    </svg>
                    <span class="h7r2t6y8-bar-text" style="font-size: 0.45rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; line-height: 1.1; text-align: center; color: #FFFFFF; white-space: nowrap;">SCAN &amp; REVIEW WITH AI</span>
                </div>
            </div>

            <!-- Right Sticker Card (beside QR on the right, NOT on top) -->
            <div class="b8n3v6x1 ftr">
                <div class="j2k5m8p1" style="background: #34A853;">👍</div>
                <div class="n4r7t1w3">★★★★★</div>
                <div class="v6z9c3l5">Best ever!</div>
            </div>

        </div>


        <!-- Timer -->
        <div class="f2l8r5w9">

            <span class="ticon">⚡</span>

            Takes less than

            <span class="tgrn">
                30 seconds
            </span>

        </div>


        <!-- Trust -->
        <div class="p9s6j3h1">

            <span class="l7w4q8e2">
                <span class="ck">✓</span>
                Real Reviews
            </span>

            <span class="l7w4q8e2">
                <span class="ck">✓</span>
                Quick & Easy
            </span>

            <span class="l7w4q8e2">
                <span class="ck">✓</span>
                Secure
            </span>

        </div>


        <!-- Instructional Action Banner (Non-clickable, print/flyer-appropriate) -->
        <div class="t5y1u8o3" style="cursor: default; pointer-events: none;">
            <svg viewBox="0 0 24 24" width="13" height="13" xmlns="http://www.w3.org/2000/svg" style="display: inline-block; vertical-align: middle;">
                <rect x="5" y="2" width="14" height="20" rx="3" ry="3" fill="none" stroke="#FFFFFF" stroke-width="2"/>
                <line x1="12" y1="18" x2="12.01" y2="18" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span>Scan with Your Phone</span>
            <span style="font-size: 0.75rem;">→</span>
        </div>

    </div>


    <!-- =========================================================
         FOOTER
    ========================================================= -->
    <div class="z8a4s1d6">

        <div class="g3f7h2j9"></div>

        <span class="v5b9n4m7">
            Powered by
        </span>

        <div class="c8x3z6l1">

            <div class="s2d7f0k5">

                <svg
                    width="8"
                    height="8"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="#fff"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >

                    <polygon
                        points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"
                    />

                </svg>

            </div>

            <span class="r6m1p4w8">

                Reviqx AI
                <span class="bai">AI</span>

            </span>

        </div>

        <span class="j9q2h5t7">
            AI-Powered Google Review Growth System
        </span>

    </div>

</div>
