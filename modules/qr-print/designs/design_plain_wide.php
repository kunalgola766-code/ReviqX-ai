<?php
/**
 * design_plain_wide.php
 * Plain QR Code Design — Wide Layout without branding (480x220).
 */
?>
<div class="qr-design-container plain-qr-wide size-wide <?php echo htmlspecialchars($theme ?? 'theme-modern'); ?>" 
     id="flyer-card" 
     style="--qr-size: <?php echo $qrSize ?? 160; ?>px; --font-scale: <?php echo $fontScale ?? 1.0; ?>;">

    <style>
        .plain-qr-wide {
            --pq-ink: #111827;
            --pq-muted: #6B7280;
            --pq-border: #E5E7EB;
            --pq-accent: #10B981;
            --pq-bg: #FFFFFF;

            width: 480px;
            height: 220px;
            background: var(--pq-bg);
            border-radius: 20px;
            color: var(--pq-ink);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            border: 1px solid var(--pq-border);
            box-shadow: 0 1px 2px rgba(17,24,39,0.04), 0 12px 32px rgba(17,24,39,0.06);
            padding: 18px 24px !important;
            transition: all 0.3s ease;
        }

        .plain-qr-wide.theme-warm {
            --pq-bg: #FFFBEB;
            --pq-border: #FDE9A8;
            --pq-accent: #D97706;
        }

        .plain-qr-wide.theme-minimal {
            --pq-bg: #FFFFFF;
            --pq-border: #D1D5DB;
            --pq-accent: #374151;
        }

        @media (max-width: 520px) {
            .plain-qr-wide {
                width: 100%;
                max-width: 360px;
                height: auto;
                flex-direction: column;
                gap: 14px;
                padding: 16px !important;
                text-align: center;
            }
        }

        /* Left Content */
        .plain-wide-left {
            flex: 1.15;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: 4px;
            text-align: left;
        }

        @media (max-width: 520px) {
            .plain-wide-left {
                align-items: center;
                text-align: center;
            }
        }

        .plain-wide-biz-name {
            font-size: calc(1.02rem * var(--font-scale));
            font-weight: 700;
            color: var(--pq-ink);
            letter-spacing: -0.01em;
            max-width: 220px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .plain-wide-stars {
            color: #F59E0B;
            font-size: calc(0.85rem * var(--font-scale));
            letter-spacing: 0.08em;
            line-height: 1;
        }

        .plain-wide-title {
            font-size: calc(1.2rem * var(--font-scale));
            font-weight: 800;
            color: var(--pq-ink);
            letter-spacing: -0.02em;
            line-height: 1.15;
            margin: 1px 0 0;
        }

        .plain-wide-sub {
            font-size: calc(0.74rem * var(--font-scale));
            color: var(--pq-muted);
            font-weight: 500;
        }

        .plain-wide-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px 3px 6px;
            border-radius: 999px;
            border: 1px solid var(--pq-border);
            background: #FFFFFF;
            margin-top: 3px;
        }
        .plain-wide-badge svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }
        .plain-wide-badge span {
            font-size: calc(0.72rem * var(--font-scale));
            font-weight: 600;
            color: var(--pq-ink);
        }

        /* Right QR */
        .plain-wide-right {
            flex: 0.85;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .plain-wide-qr-wrap {
            background: #FFFFFF;
            padding: 7px;
            border-radius: 14px;
            border: 1px solid var(--pq-border);
            box-shadow: 0 2px 8px rgba(17,24,39,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .plain-wide-qr-wrap img {
            width: 160px;
            height: 160px;
            object-fit: contain;
            display: block;
            border-radius: 4px;
        }

        @media (max-width: 520px) {
            .plain-wide-qr-wrap img {
                width: 120px;
                height: 120px;
            }
        }
    </style>

    <div class="plain-wide-left">
        <?php if (!empty($bizName) && ($showName ?? true)): ?>
            <div class="plain-wide-biz-name"><?php echo htmlspecialchars($bizName); ?></div>
        <?php endif; ?>
        <div class="plain-wide-stars">★ ★ ★ ★ ★</div>
        <h2 class="plain-wide-title">Scan to Review</h2>
        <div class="plain-wide-sub">Point your camera to review directly</div>
        <div class="plain-wide-badge">
            <svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.9-2.26 5.36-4.78 7.02l7.73 6c4.51-4.16 7.09-10.28 7.09-17.49z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
            <span>Review us on Google</span>
        </div>
    </div>

    <div class="plain-wide-right">
        <div class="plain-wide-qr-wrap">
            <img src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR Code" id="view-qr">
        </div>
    </div>
</div>
