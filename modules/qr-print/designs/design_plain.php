<?php
/**
 * design_plain.php
 * Plain QR Code Design — no branding, clean high-contrast layout.
 * Variable contract (unchanged): $size, $theme, $qrSize, $fontScale,
 * $bizName, $showName, $qrCodePath
 */
?>
<div class="qr-design-container plain-qr-card size-<?php echo htmlspecialchars($size); ?> <?php echo htmlspecialchars($theme ?? 'theme-modern'); ?>"
     id="flyer-card"
     style="--qr-size: <?php echo $qrSize ?? 210; ?>px; --font-scale: <?php echo $fontScale ?? 1.0; ?>;">

    <style>
        .plain-qr-card {
            --pq-ink: #111827;
            --pq-muted: #6B7280;
            --pq-border: #E5E7EB;
            --pq-accent: #10B981;
            --pq-bg: #FFFFFF;

            background: var(--pq-bg);
            border-radius: 20px;
            color: var(--pq-ink);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
            text-align: center;
            border: 1px solid var(--pq-border);
            box-shadow: 0 1px 2px rgba(17,24,39,0.04), 0 12px 32px rgba(17,24,39,0.06);
            transition: box-shadow 0.25s ease, transform 0.25s ease;
            padding: 28px 22px !important;
        }

        .plain-qr-card.theme-warm {
            --pq-bg: #FFFBEB;
            --pq-border: #FDE9A8;
            --pq-accent: #D97706;
        }

        .plain-qr-card.theme-minimal {
            --pq-bg: #FFFFFF;
            --pq-border: #D1D5DB;
            --pq-accent: #374151;
        }

        /* ── Sizes ── */
        .plain-qr-card.size-flyer {
            width: 310px;
            height: 438px;
            gap: 8px;
            padding: 20px 20px 18px !important;
        }

        .plain-qr-card.size-standard {
            width: 310px;
            height: 310px;
            gap: 8px;
            padding: 18px !important;
        }

        .plain-qr-card.size-small {
            width: 240px;
            height: 240px;
            gap: 6px;
            padding: 14px !important;
        }

        .plain-qr-card.size-wide {
            width: 480px;
            height: 220px;
            flex-direction: row;
            gap: 24px;
            padding: 18px 26px !important;
            text-align: left;
        }

        @media (max-width: 520px) {
            .plain-qr-card.size-wide {
                width: 100%;
                max-width: 360px;
                height: auto;
                flex-direction: column;
                text-align: center;
            }
            .plain-qr-card.size-flyer {
                width: 280px;
                height: 400px;
            }
        }

        /* ── Header ── */
        .plain-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            width: 100%;
        }
        .plain-qr-card.size-wide .plain-header {
            align-items: flex-start;
            flex: 1;
        }

        .plain-biz-name {
            font-size: calc(1.02rem * var(--font-scale));
            font-weight: 700;
            color: var(--pq-ink);
            letter-spacing: -0.01em;
            line-height: 1.2;
            max-width: 260px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .plain-stars {
            color: #F59E0B;
            font-size: calc(0.85rem * var(--font-scale));
            letter-spacing: 0.08em;
            margin: 1px 0;
            line-height: 1;
        }

        .plain-title {
            font-size: calc(1.25rem * var(--font-scale));
            font-weight: 800;
            color: var(--pq-ink);
            letter-spacing: -0.02em;
            line-height: 1.15;
            margin: 1px 0 0;
        }

        .plain-subtitle {
            font-size: calc(0.76rem * var(--font-scale));
            color: var(--pq-muted);
            font-weight: 500;
            margin-top: 1px;
        }

        /* ── QR Wrapper (Enlarged, Balanced, High-Contrast) ── */
        .plain-qr-wrap {
            position: relative;
            background: #FFFFFF;
            padding: 8px;
            border-radius: 14px;
            border: 1px solid var(--pq-border);
            box-shadow: 0 2px 8px rgba(17,24,39,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .plain-qr-wrap img {
            width: 200px;
            height: 200px;
            object-fit: contain;
            display: block;
            border-radius: 4px;
        }

        .plain-qr-card.size-small .plain-qr-wrap img {
            width: 135px;
            height: 135px;
        }

        .plain-qr-card.size-standard .plain-qr-wrap img {
            width: 160px;
            height: 160px;
        }

        .plain-qr-card.size-wide .plain-qr-wrap img {
            width: 165px;
            height: 165px;
        }

        /* ── Google badge ── */
        .plain-google-badge {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px 4px 8px;
            border-radius: 999px;
            border: 1px solid var(--pq-border);
            background: #FFFFFF;
            margin-top: 2px;
        }
        .plain-google-badge svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }
        .plain-google-badge span {
            font-size: calc(0.76rem * var(--font-scale));
            font-weight: 600;
            color: var(--pq-ink);
            letter-spacing: -0.01em;
        }

        /* ── Footer ── */
        .plain-cta {
            font-size: calc(0.7rem * var(--font-scale));
            font-weight: 600;
            color: var(--pq-muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .plain-cta-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--pq-accent);
            flex-shrink: 0;
        }
    </style>

    <!-- Header info -->
    <div class="plain-header">
        <?php if (!empty($bizName) && ($showName ?? true)): ?>
            <div class="plain-biz-name"><?php echo htmlspecialchars($bizName); ?></div>
        <?php endif; ?>
        <div class="plain-stars">★ ★ ★ ★ ★</div>
        <h2 class="plain-title">Scan to Review</h2>
        <div class="plain-subtitle">Point your camera at the QR code</div>

        <div class="plain-google-badge">
            <svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.9-2.26 5.36-4.78 7.02l7.73 6c4.51-4.16 7.09-10.28 7.09-17.49z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
            <span>Review us on Google</span>
        </div>
    </div>

    <!-- QR Code -->
    <div class="plain-qr-wrap">
        <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR Code" id="view-qr">
    </div>

    <!-- Scan prompt -->
    <div class="plain-cta">
        <span class="plain-cta-dot"></span>
        <span>Quick &amp; Direct Link</span>
    </div>
</div>