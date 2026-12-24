<?php
/**
 * flyer_template.php
 * Reusable A6 Review Flyer Template.
 * 
 * Expected variables (or defaults):
 * - $bizName: string
 * - $logoPath: string|null
 * - $qrCodePath: string
 * - $theme: string ('theme-modern', 'theme-minimal', 'theme-warm')
 * - $template: string ('normal', 'discount')
 * - $offer: string
 * - $showName: bool
 * - $qrSize: int
 * - $padding: int
 * - $fontScale: float
 * - $initials: string
 */

$design = $design ?? $_GET['design'] ?? 'default';
$size = $size ?? $_GET['size'] ?? 'flyer';

// Embed the flyer styles inline to make the flyer template completely self-contained
// Guarded with a PHP constant to prevent duplicate style tags on loop views
if (!defined('FLYER_STYLES_LOADED')) {
    define('FLYER_STYLES_LOADED', true);
    ?>
    <style>
    /* flyer_styles.css - ReviewFlow AI Flyer Styling and Print Layout */

    .a6-flyer-canvas {
        width: 100%;
        max-width: 300px;
        aspect-ratio: 1 / 1.514;
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        text-align: center;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        box-sizing: border-box;
    }

    /* Faint Google Logo Background Watermark */
    .flyer-google-watermark {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 180px;
        height: 180px;
        opacity: 0.025;
        z-index: 0;
        pointer-events: none;
        color: #000;
    }

    /* All direct children stack above background */
    .a6-flyer-canvas>* {
        position: relative;
        z-index: 1;
        width: 100%;
    }

    /* ── THEME: MODERN ── */
    .a6-flyer-canvas.theme-modern {
        background: #f4faf6;
        border: 1.5px solid #c8e6d0;
        color: #111827;
        box-shadow: 0 20px 60px rgba(52, 168, 83, 0.15), 0 4px 16px rgba(0, 0, 0, 0.08);
    }

    .a6-flyer-canvas.theme-modern::before {
        content: '';
        position: absolute;
        bottom: -30px;
        left: -30px;
        width: 120px;
        height: 120px;
        background: radial-gradient(ellipse at 30% 70%, rgba(52, 168, 83, 0.1) 0%, transparent 70%);
        pointer-events: none;
        z-index: 0;
        border-radius: 50%;
    }

    .a6-flyer-canvas.theme-modern::after {
        content: '';
        position: absolute;
        top: -20px;
        right: -20px;
        width: 100px;
        height: 100px;
        background: radial-gradient(circle, rgba(52, 168, 83, 0.08) 0%, transparent 70%);
        pointer-events: none;
        z-index: 0;
    }

    /* ── THEME: MINIMAL ── */
    .a6-flyer-canvas.theme-minimal {
        background: #FFFFFF;
        color: #111827;
        border: 2px solid #34A853;
    }

    /* ── THEME: WARM ── */
    .a6-flyer-canvas.theme-warm {
        background: #FFFBEB;
        color: #78350F;
        border: 2px solid #FBBC05;
    }

    /* Floating review cards */
    .flyer-review-card-left,
    .flyer-review-card-right {
        position: absolute;
        z-index: 2;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12), 0 1px 4px rgba(0, 0, 0, 0.06);
        padding: 5px 7px;
        width: 74px;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        pointer-events: none;
    }

    .flyer-review-card-left {
        left: -6px;
        top: 68px;
        transform: rotate(-4deg);
    }

    .flyer-review-card-right {
        right: -6px;
        top: 100px;
        transform: rotate(4deg);
    }

    .review-card-google-row {
        display: flex;
        align-items: center;
        gap: 3px;
        margin-bottom: 2px;
    }

    .google-g {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 7px;
        font-weight: 900;
        background: #fff;
        border: 1px solid #e5e7eb;
        flex-shrink: 0;
        color: #4285F4;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .review-card-stars {
        color: #FBBC05;
        font-size: 6px;
        letter-spacing: 0.5px;
    }

    .review-card-text {
        font-size: 5.5px;
        color: #374151;
        font-weight: 600;
        line-height: 1.3;
        margin-top: 2px;
        text-align: left;
    }

    .review-card-badge {
        position: absolute;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 7px;
    }

    .flyer-review-card-left .review-card-badge {
        background: #34A853;
        color: #fff;
        top: -6px;
        right: -6px;
    }

    .flyer-review-card-right .review-card-badge {
        background: #34A853;
        color: #fff;
        bottom: -6px;
        right: -6px;
    }

    /* Dot grid */
    .flyer-dots {
        position: absolute;
        z-index: 2;
        right: 8px;
        top: 48%;
        display: grid;
        grid-template-columns: repeat(3, 4px);
        gap: 3px;
        pointer-events: none;
        opacity: 0.3;
    }

    .flyer-dot {
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: #34A853;
    }

    /* Leaf watermark SVG */
    .flyer-leaf-watermark {
        position: absolute;
        bottom: 60px;
        left: -10px;
        width: 60px;
        opacity: 0.07;
        z-index: 0;
        pointer-events: none;
    }

    /* Logo + biz name row */
    .flyer-logo-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.1rem;
        margin-bottom: 0.18rem;
        margin-top: 0;
    }

    .flyer-logo-img {
        max-height: 32px;
        max-width: 100px;
        object-fit: contain;
    }

    .flyer-logo-badge {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.65rem;
    }

    .theme-modern .flyer-logo-badge {
        background: var(--green-gradient);
        color: #fff;
        box-shadow: 0 2px 8px rgba(52, 168, 83, 0.3);
    }

    .theme-minimal .flyer-logo-badge {
        background: var(--green-gradient);
        color: #fff;
    }

    .theme-warm .flyer-logo-badge {
        background: #FBBC05;
        color: #78350F;
    }

    .biz-name-text {
        font-size: calc(0.54rem * var(--font-scale));
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .theme-modern .biz-name-text {
        color: #6B7280;
    }

    .theme-minimal .biz-name-text {
        color: #374151;
    }

    .theme-warm .biz-name-text {
        color: #78350F;
    }

    /* 5 Gold Stars */
    .stars-row {
        color: #FBBC05;
        font-size: calc(0.85rem * var(--font-scale));
        letter-spacing: 0.08em;
        margin-bottom: 0.1rem;
        filter: drop-shadow(0 2px 4px rgba(251, 188, 5, 0.45));
    }

    /* Headline */
    .flyer-headline {
        font-size: calc(1.05rem * var(--font-scale));
        font-weight: 900;
        line-height: 1.1;
        letter-spacing: -0.03em;
        margin-bottom: 0.08rem;
        position: relative;
        z-index: 3;
    }

    .theme-modern .flyer-headline {
        color: #111827;
    }

    .theme-modern .flyer-headline .accent {
        color: #34A853;
    }

    .theme-minimal .flyer-headline {
        color: #111827;
    }

    .theme-minimal .flyer-headline .accent {
        color: #34A853;
    }

    .theme-warm .flyer-headline {
        color: #78350F;
    }

    .theme-warm .flyer-headline .accent {
        color: #FBBC05;
    }

    /* Subtitle */
    .flyer-subtext {
        font-size: calc(0.5rem * var(--font-scale));
        font-weight: 500;
        margin-bottom: 0.18rem;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .theme-modern .flyer-subtext {
        color: #6B7280;
    }

    .theme-minimal .flyer-subtext {
        color: #6B7280;
    }

    .theme-warm .flyer-subtext {
        color: #B45309;
    }

    /* Divider with leaf */
    .flyer-divider {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        width: 100%;
        margin-bottom: 0.2rem;
    }

    .flyer-divider-line {
        flex: 1;
        height: 1px;
    }

    .theme-modern .flyer-divider-line {
        background: linear-gradient(to right, transparent, #BBF7D0, transparent);
    }

    .theme-minimal .flyer-divider-line {
        background: #E5E7EB;
    }

    .theme-warm .flyer-divider-line {
        background: rgba(251, 188, 5, 0.3);
    }

    .flyer-divider-icon {
        font-size: 0.65rem;
    }

    /* QR section */
    .flyer-qr-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.1rem;
        margin-bottom: 0.18rem;
    }

    .flyer-qr-frame {
        background: #fff;
        padding: 0.55rem;
        border-radius: 16px;
        display: inline-block;
        position: relative;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.06),
            0 0 0 1.5px rgba(52, 168, 83, 0.18);
    }

    .flyer-qr-frame img {
        width: var(--qr-size);
        height: var(--qr-size);
        display: block;
        border-radius: 6px;
    }

    /* Green L-bracket corner marks */
    .qr-corner {
        position: absolute;
        width: 12px;
        height: 12px;
    }

    .qr-corner-tl {
        top: -1px;
        left: -1px;
        border-top: 3px solid #34A853;
        border-left: 3px solid #34A853;
        border-radius: 4px 0 0 0;
    }

    .qr-corner-tr {
        top: -1px;
        right: -1px;
        border-top: 3px solid #34A853;
        border-right: 3px solid #34A853;
        border-radius: 0 4px 0 0;
    }

    .qr-corner-bl {
        bottom: -1px;
        left: -1px;
        border-bottom: 3px solid #34A853;
        border-left: 3px solid #34A853;
        border-radius: 0 0 0 4px;
    }

    .qr-corner-br {
        bottom: -1px;
        right: -1px;
        border-bottom: 3px solid #34A853;
        border-right: 3px solid #34A853;
        border-radius: 0 0 4px 0;
    }

    .theme-warm .qr-corner {
        border-color: #FBBC05 !important;
    }

    /* Google Logo Badge on QR */
    .google-logo-badge {
        position: absolute;
        bottom: -10px;
        right: -10px;
        width: 26px;
        height: 26px;
        background: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        border: 1.5px solid #E5E7EB;
        z-index: 3;
        font-size: 13px;
        font-weight: 900;
        overflow: hidden;
        flex-shrink: 0;
    }

    /* Timer row */
    .scan-timer-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.3rem;
    }

    .scan-timer-icon {
        font-size: 0.6rem;
    }

    .scan-sub-label {
        font-size: calc(0.5rem * var(--font-scale));
        font-weight: 500;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .theme-modern .scan-sub-label {
        color: #6B7280;
    }

    .theme-minimal .scan-sub-label {
        color: #9CA3AF;
    }

    .theme-warm .scan-sub-label {
        color: #A16207;
    }

    .scan-sub-label .highlight {
        color: #34A853;
        font-weight: 800;
    }

    .theme-warm .scan-sub-label .highlight {
        color: #FBBC05;
    }

    /* Timer divider lines */
    .timer-row-wrapper {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        width: 100%;
    }

    .timer-line {
        flex: 1;
        height: 1px;
        background: linear-gradient(to right, transparent, #D1FAE5, transparent);
    }

    .theme-warm .timer-line {
        background: linear-gradient(to right, transparent, rgba(251, 188, 5, 0.3), transparent);
    }

    .theme-minimal .timer-line {
        background: #E5E7EB;
    }

    /* Offer / discount card */
    .inner-card {
        width: 100%;
        border-radius: 8px;
        padding: 0.28rem 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.15rem;
    }

    .theme-modern .inner-card {
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
    }

    .theme-minimal .inner-card {
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
    }

    .theme-warm .inner-card {
        background: rgba(251, 188, 5, 0.1);
        border: 1px solid rgba(251, 188, 5, 0.25);
    }

    .offer-text {
        font-size: calc(0.58rem * var(--font-scale));
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.2rem;
    }

    .theme-modern .offer-text {
        color: #166534;
    }

    .theme-minimal .offer-text {
        color: #166534;
    }

    .theme-warm .offer-text {
        color: #78350F;
    }

    /* How It Works — 3-step row with icons */
    .how-works-container {
        width: 100%;
        margin-bottom: 0.2rem;
    }

    .how-works-steps {
        display: grid;
        grid-template-columns: 1fr 1px 1fr 1px 1fr;
        background: #fff;
        border-radius: 12px;
        border: 1px solid #E5E7EB;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        margin-bottom: 5px;
    }

    .theme-modern .how-works-steps {
        background: #fff;
        border-color: #E5E7EB;
    }

    .theme-minimal .how-works-steps {
        background: #fff;
        border-color: #E5E7EB;
    }

    .theme-warm .how-works-steps {
        background: #FFFBEB;
        border-color: rgba(251, 188, 5, 0.2);
    }

    /* vertical separator columns */
    .how-step-sep {
        background: #E5E7EB;
        align-self: stretch;
    }

    .theme-warm .how-step-sep {
        background: rgba(251, 188, 5, 0.25);
    }

    .how-step {
        padding: 0.32rem 0.06rem 0.28rem;
        font-size: calc(0.42rem * var(--font-scale));
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.1rem;
    }

    .theme-modern .how-step {
        color: #374151;
    }

    .theme-minimal .how-step {
        color: #374151;
    }

    .theme-warm .how-step {
        color: #78350F;
    }

    /* Step icon area */
    .how-step-icon-wrap {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.05rem;
    }

    .how-num {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: calc(0.44rem * var(--font-scale));
        font-weight: 800;
        flex-shrink: 0;
        position: absolute;
        top: -4px;
        left: -4px;
        z-index: 2;
    }

    .theme-modern .how-num {
        background: #34A853;
        color: #fff;
        box-shadow: 0 2px 6px rgba(52, 168, 83, 0.4);
    }

    .theme-minimal .how-num {
        background: #34A853;
        color: #fff;
    }

    .theme-warm .how-num {
        background: #FBBC05;
        color: #78350F;
    }

    .how-step-icon {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        margin-left: 4px;
    }

    .theme-modern .how-step-icon {
        background: #f0fdf4;
        border: 1px solid #d1fae5;
    }

    .theme-minimal .how-step-icon {
        background: #f0fdf4;
        border: 1px solid #d1fae5;
    }

    .theme-warm .how-step-icon {
        background: rgba(251, 188, 5, 0.08);
        border: 1px solid rgba(251, 188, 5, 0.18);
    }

    .how-step-label {
        font-size: calc(0.41rem * var(--font-scale));
        font-weight: 700;
        line-height: 1.2;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    /* CTA button — big green pill */
    .cta-badge {
        width: 100%;
        display: flex;
        align-items: center;
        border-radius: 50px;
        padding: 0.52rem 0.6rem;
        font-size: calc(0.62rem * var(--font-scale));
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        margin-bottom: 0.12rem;
        position: relative;
        overflow: hidden;
    }

    .theme-modern .cta-badge {
        background: linear-gradient(135deg, #2ea84b 0%, #1e8c38 60%, #166c2b 100%);
        color: #fff;
        box-shadow: 0 6px 20px rgba(52, 168, 83, 0.45), 0 1px 0 rgba(255, 255, 255, 0.12) inset;
    }

    .theme-minimal .cta-badge {
        background: linear-gradient(135deg, #34A853 0%, #2D9248 100%);
        color: #fff;
        box-shadow: 0 4px 12px rgba(52, 168, 83, 0.35);
    }

    .theme-warm .cta-badge {
        background: #FBBC05;
        color: #78350F;
    }

    /* Shine sweep on modern CTA */
    .theme-modern .cta-badge::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 50%;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.12) 0%, transparent 100%);
        border-radius: 50px 50px 0 0;
        pointer-events: none;
    }

    /* left icon circle */
    .cta-badge-icon {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        flex-shrink: 0;
        margin-right: 0.35rem;
        border: 1px solid rgba(255, 255, 255, 0.2);
        position: relative;
        z-index: 1;
    }

    .theme-warm .cta-badge-icon {
        background: rgba(120, 53, 15, 0.12);
        border: none;
    }

    /* text span grows to fill */
    .cta-badge>span:nth-child(2) {
        flex: 1;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    /* right arrow circle */
    .cta-badge-arrow {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        flex-shrink: 0;
        margin-left: 0.35rem;
        font-weight: 900;
        position: relative;
        z-index: 1;
    }

    .theme-warm .cta-badge-arrow {
        background: rgba(120, 53, 15, 0.12);
        color: #78350F;
        border: none;
    }

    /* Powered by */
    .powered-row {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.1rem;
    }

    .powered-label {
        font-size: calc(0.38rem * var(--font-scale));
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .theme-modern .powered-label {
        color: #9CA3AF;
    }

    .theme-minimal .powered-label {
        color: #9CA3AF;
    }

    .theme-warm .powered-label {
        color: #A16207;
    }

    .powered-brand {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .powered-brand-icon {
        width: 14px;
        height: 14px;
        border-radius: 4px;
        background: var(--green-gradient);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .powered-brand-name {
        font-size: calc(0.5rem * var(--font-scale));
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .theme-modern .powered-brand-name {
        color: #374151;
    }

    .theme-minimal .powered-brand-name {
        color: #374151;
    }

    .theme-warm .powered-brand-name {
        color: #78350F;
    }

    .powered-brand-name .brand-ai {
        color: #FBBC05;
        font-weight: 900;
    }

    .theme-warm .powered-brand-name .brand-ai {
        color: #FBBC05;
    }

    .powered-sub {
        font-size: calc(0.37rem * var(--font-scale));
        font-weight: 400;
        font-family: 'Inter', sans-serif;
    }

    .theme-modern .powered-sub {
        color: #9CA3AF;
    }

    .theme-minimal .powered-sub {
        color: #9CA3AF;
    }

    .theme-warm .powered-sub {
        color: #A16207;
    }

    /* Divider line above powered */
    .powered-divider {
        width: 60%;
        height: 1px;
        background: #E5E7EB;
        margin: 0 auto 0.1rem;
    }

    .theme-warm .powered-divider {
        background: rgba(251, 188, 5, 0.25);
    }


    /* ── Visual Layout Designs ── */

    /* Elegant Portrait */
    .a6-flyer-canvas.layout-elegant {
        border-radius: 12px;
        border: 4px double currentColor !important;
    }
    .a6-flyer-canvas.layout-elegant .flyer-review-card-left,
    .a6-flyer-canvas.layout-elegant .flyer-review-card-right,
    .a6-flyer-canvas.layout-elegant .flyer-dots,
    .a6-flyer-canvas.layout-elegant .flyer-leaf-watermark {
        display: none !important; /* Hide floating decorations for minimal elegant layout */
    }
    .a6-flyer-canvas.layout-elegant .flyer-logo-container {
        margin-top: 1rem;
    }
    .a6-flyer-canvas.layout-elegant .flyer-divider-line {
        background: currentColor !important;
        opacity: 0.3;
    }

    /* Corporate Classic */
    .a6-flyer-canvas.layout-classic {
        border-radius: 8px;
        border: 1px dashed currentColor !important;
    }
    .a6-flyer-canvas.layout-classic::before {
        content: '';
        position: absolute;
        inset: 6px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        pointer-events: none;
        border-radius: 6px;
    }
    .a6-flyer-canvas.layout-classic .flyer-review-card-left,
    .a6-flyer-canvas.layout-classic .flyer-review-card-right {
        display: none !important;
    }
    .a6-flyer-canvas.layout-classic .flyer-logo-container {
        margin-top: 0.5rem;
    }

    /* Dark Premium Layout */
    .a6-flyer-canvas.layout-dark {
        background: #111827 !important;
        color: #F9FAFB !important;
        border: 3px solid #FBBC05 !important;
    }
    .a6-flyer-canvas.layout-dark .biz-name-text,
    .a6-flyer-canvas.layout-dark .flyer-subtext,
    .a6-flyer-canvas.layout-dark .powered-brand-name,
    .a6-flyer-canvas.layout-dark .powered-sub,
    .a6-flyer-canvas.layout-dark .powered-label {
        color: #D1D5DB !important;
    }
    .a6-flyer-canvas.layout-dark .flyer-headline {
        color: #FFFFFF !important;
    }
    .a6-flyer-canvas.layout-dark .flyer-headline .accent {
        color: #FBBC05 !important;
    }
    .a6-flyer-canvas.layout-dark .flyer-review-card-left,
    .a6-flyer-canvas.layout-dark .flyer-review-card-right {
        background: #1F2937 !important;
        border: 1px solid #374151 !important;
    }
    .a6-flyer-canvas.layout-dark .review-card-text {
        color: #E5E7EB !important;
    }
    .a6-flyer-canvas.layout-dark .powered-divider {
        background: rgba(251, 188, 5, 0.3) !important;
    }


    /* ════════════════════════════════════════════
       ROBUST MEDIA PRINT STYLING
       ════════════════════════════════════════════ */
    @media print {

        /* Set page dimensions and margins */
        @page {
            size: auto;
            margin: 0;
        }

        /* Hide all page and framework chrome */
        body,
        html {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            height: 100% !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Hide everything on the page first */
        body * {
            visibility: hidden !important;
        }

        /* Mark active print containers and children as visible */
        #active-flyer-render-container,
        #active-flyer-render-container *,
        #live-preview-container,
        #live-preview-container *,
        #flyer-preview-page-container,
        #flyer-preview-page-container *,
        #flyer-card,
        #flyer-card *,
        .a6-flyer-canvas,
        .a6-flyer-canvas *,
        .qr-design-container,
        .qr-design-container *,
        .print-flyer-outer,
        .print-flyer-outer * {
            visibility: visible !important;
        }

        /* Override absolute layout container styles and center the card */
        #active-flyer-render-container #flyer-card,
        #active-flyer-render-container .a6-flyer-canvas,
        #active-flyer-render-container .qr-design-container,
        #live-preview-container .a6-flyer-canvas,
        #live-preview-container .qr-design-container,
        #flyer-preview-page-container #flyer-card,
        #flyer-preview-page-container .a6-flyer-canvas,
        #flyer-preview-page-container .qr-design-container {
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            margin: 0 !important;
            border: 1px solid rgba(0, 0, 0, 0.15) !important;
            border-radius: 16px !important;
            box-shadow: none !important;
            display: flex !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .a6-flyer-canvas:not(.size-wide),
        .qr-design-container:not(.size-wide):not(.plain-qr-wide) {
            width: 105mm !important;
            height: 148.5mm !important;
        }

        .size-wide,
        .plain-qr-wide,
        [style*="width: 480px"] {
            width: 180mm !important;
            height: 82.5mm !important;
        }

        /* Ensure colors are rendered by the printer */
        .a6-flyer-canvas.theme-modern {
            background-color: #f4faf6 !important;
        }

        .a6-flyer-canvas.theme-minimal {
            background-color: #ffffff !important;
        }

        .a6-flyer-canvas.theme-warm {
            background-color: #FFFBEB !important;
        }
    }
    </style>
    <?php
}

if ($design === 'default' || $design === 'classic') {
    $classicFile = __DIR__ . '/designs/design_classic.php';
    if (file_exists($classicFile)) {
        include $classicFile;
        return;
    }
}

if ($design !== 'default') {
    $designFile = __DIR__ . '/designs/design_' . $design . '.php';
    if (file_exists($designFile)) {
        include $designFile;
        return; // Stop rendering legacy layout
    }
}

$theme = $theme ?? 'theme-modern';
$template = $template ?? 'normal';
$layout = $layout ?? 'layout-modern';
$offer = $offer ?? 'Get 10% Discount on Next Visit!';
$showName = isset($showName) ? (bool)$showName : true;
$bizName = $bizName ?? 'Business Name';
$qrCodePath = $qrCodePath ?? '';
$qrSize = $qrSize ?? 120;
$padding = $padding ?? 15;
$fontScale = $fontScale ?? 1.0;

if (empty($initials)) {
    $words = explode(' ', $bizName);
    $initials = '';
    foreach ($words as $w) {
        if (!empty($w)) $initials .= strtoupper($w[0]);
    }
    $initials = substr($initials, 0, 2);
}
?>
<div class="a6-flyer-canvas <?php echo htmlspecialchars($theme); ?> <?php echo htmlspecialchars($layout); ?>" 
     id="flyer-card" 
     style="--qr-size: <?php echo $qrSize; ?>px; --flyer-padding: <?php echo $padding; ?>px; --font-scale: <?php echo $fontScale; ?>; padding: <?php echo $padding; ?>px;">

   

    <!-- Floating review card LEFT -->
    <div class="flyer-review-card-left">
        <div class="review-card-badge">❤</div>
        <div class="review-card-google-row">
            <div class="google-g">G</div>
            <div class="review-card-stars">★★★★★</div>
        </div>
        <div class="review-card-text">Amazing service<br>and friendly staff!</div>
    </div>

    <!-- Floating review card RIGHT -->
    <div class="flyer-review-card-right">
        <div class="review-card-badge" style="bottom:-6px; right:-6px; top:auto;">👍</div>
        <div class="review-card-google-row">
            <div class="google-g">G</div>
            <div class="review-card-stars">★★★★★</div>
        </div>
        <div class="review-card-text">Highly<br>Recommended!</div>
    </div>

    <!-- Dot grid -->
    <div class="flyer-dots">
        <div class="flyer-dot"></div><div class="flyer-dot"></div><div class="flyer-dot"></div>
        <div class="flyer-dot"></div><div class="flyer-dot"></div><div class="flyer-dot"></div>
        <div class="flyer-dot"></div><div class="flyer-dot"></div><div class="flyer-dot"></div>
    </div>

    <!-- Leaf watermark SVG -->
    <svg class="flyer-leaf-watermark" viewBox="0 0 100 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M50 10 C10 20, 5 60, 20 90 C30 110, 70 115, 80 90 C95 60, 90 20, 50 10Z" fill="#34A853"/>
        <path d="M50 10 L50 110" stroke="#2D9248" stroke-width="2" opacity="0.5"/>
    </svg>

    <!-- 1. Logo + Business name -->
    <div class="flyer-logo-container">
        <!-- Google Logo Badge representing old logo placeholder -->
        <div style="background: #fff; border-radius: 50%; padding: 4px; box-shadow: 0 3px 8px rgba(0,0,0,0.12); display: inline-flex; align-items: center; justify-content: center; border: 1px solid #E5E7EB; width: 32px; height: 32px; margin-bottom: 4px; z-index: 2;">
            <svg viewBox="0 0 18 18" width="20" height="20" xmlns="http://www.w3.org/2000/svg">
                <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
            </svg>
        </div>
        <span class="biz-name-text" id="view-biz-name" style="display: <?php echo $showName ? 'inline' : 'none'; ?>;"><?php echo htmlspecialchars($bizName); ?></span>
    </div>

    <!-- 2. Gold stars -->
    <div class="stars-row">★ ★ ★ ★ ★</div>

    <!-- 3. Headline -->
    <div class="flyer-headline">Loved Your <span class="accent">Experience?</span></div>

    <!-- 4. Subtitle -->
    <div class="flyer-subtext">We'd love to hear your feedback.</div>

    <!-- 5. Divider -->
    <div class="flyer-divider">
        <span class="flyer-divider-line"></span>
        <span class="flyer-divider-icon">🌿</span>
        <span class="flyer-divider-line"></span>
    </div>

    <!-- 6. QR Code -->
    <div class="flyer-qr-section">
        <div class="flyer-qr-frame">
            <div class="qr-corner qr-corner-tl"></div>
            <div class="qr-corner qr-corner-tr"></div>
            <div class="qr-corner qr-corner-bl"></div>
            <div class="qr-corner qr-corner-br"></div>
            <img id="view-qr" src="<?php echo htmlspecialchars($qrCodePath); ?>" alt="Review QR Code">
            <!-- Google Logo Badge -->
            <div class="google-logo-badge" title="Scan to review on Google">
                <svg viewBox="0 0 18 18" width="16" height="16" xmlns="http://www.w3.org/2000/svg">
                    <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                    <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/>
                    <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.175 0 7.55 0 9s.348 2.825.957 4.039l3.007-2.332z"/>
                    <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.163 6.656 3.58 9 3.58z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 7. Timer row with side lines -->
    <div class="timer-row-wrapper" style="margin-bottom: 0.18rem;">
        <span class="timer-line"></span>
        <div class="scan-timer-row">
            <span class="scan-timer-icon">⏱</span>
            <span class="scan-sub-label">Takes Less Than <span class="highlight">30 Seconds</span></span>
        </div>
        <span class="timer-line"></span>
    </div>

    <!-- 8. Offer card (discount template only) -->
    <div class="inner-card" id="view-offer-card" style="display: <?php echo $template === 'discount' ? 'flex' : 'none'; ?>;">
        <span class="offer-text">🎁 <span id="view-offer-text"><?php echo htmlspecialchars($offer); ?></span></span>
    </div>

    <!-- 9. How it works — 3 steps with icons -->
    <div class="how-works-container">
        <div class="how-works-steps">
            <div class="how-step">
                <div class="how-step-icon-wrap">
                    <span class="how-num">1</span>
                    <div class="how-step-icon">📱</div>
                </div>
                <span class="how-step-label">Scan QR Code</span>
            </div>
            <div class="how-step-sep"></div>
            <div class="how-step">
                <div class="how-step-icon-wrap">
                    <span class="how-num">2</span>
                    <div class="how-step-icon">😊</div>
                </div>
                <span class="how-step-label">Select Experience</span>
            </div>
            <div class="how-step-sep"></div>
            <div class="how-step">
                <div class="how-step-icon-wrap">
                    <span class="how-num">3</span>
                    <div class="how-step-icon">📝</div>
                </div>
                <span class="how-step-label">Post Your Review</span>
            </div>
        </div>
    </div>

    <!-- 10. CTA pill button -->
    <div class="cta-badge" style="position: relative;">
        <span class="cta-badge-icon">⭐</span>
        <span>LEAVE A QUICK REVIEW</span>
        <span class="cta-badge-arrow">›</span>
    </div>

    <!-- 11. Powered by -->
    <div class="powered-row">
        <div class="powered-divider"></div>
        <span class="powered-label">Powered by</span>
        <div class="powered-brand">
            <div class="powered-brand-icon">
                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span class="powered-brand-name">Reviqx <span class="brand-ai">AI</span></span>
        </div>
        <span class="powered-sub">AI-Powered Google Review Growth System</span>
    </div>

</div>
