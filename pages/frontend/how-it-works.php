<?php
/**
 * how-it-works.php
 * Public page describing the review loop process.
 */
$seo_title = "How Reviqx AI Works | Google Magic Review QR 3-Step Process";
$seo_description = "We generate review QR codes for Google My Business. Learn how Reviqx AI helps your customers write and post 5-star Google reviews in 3 simple steps.";
$seo_keywords = "Reviqx AI, Google Magic Review QR, Google My Business Review QR, Google Business Review QR, AI-Powered Review QR, how Reviqx AI works, google review funnel";
$canonical_url = "/how-it-works/";

// Schema Markup - Breadcrumbs
$schema_json = json_encode([
    "@context" => "https://schema.org",
    "@type" => "BreadcrumbList",
    "itemListElement" => [
        [
            "@type" => "ListItem",
            "position" => 1,
            "name" => "Home",
            "item" => $config['app_url'] . "/"
        ],
        [
            "@type" => "ListItem",
            "position" => 2,
            "name" => "How It Works",
            "item" => $config['app_url'] . "/how-it-works/"
        ]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

include __DIR__ . '/header.php';
?>

<style>
    html, body {
        overflow-x: hidden !important;
        max-width: 100%;
        background-color: var(--rx-cloud-white);
    }
    section {
        max-width: 100%;
        overflow-x: hidden;
        box-sizing: border-box;
    }

    /* ── HERO SECTION ── */
    .works-hero {
        padding: 8.5rem 1.5rem 4rem;
        text-align: center;
        max-width: 900px;
        margin: 0 auto;
        position: relative;
    }
    .hero-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: var(--rx-cloud-white);
        border: 1px solid var(--rx-ice-blue);
        color: var(--rx-deep-blue);
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 0.4rem 1.1rem;
        border-radius: 999px;
        margin-bottom: 1.5rem;
    }
    .hero-badge-pill span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--rx-deep-blue);
        box-shadow: 0 0 8px var(--rx-deep-blue);
        display: inline-block;
    }
    .works-hero h1 {
        font-family: var(--font-heading);
        font-size: 3.4rem;
        font-weight: 900;
        line-height: 1.15;
        letter-spacing: -0.035em;
        color: var(--gray-900);
        margin-bottom: 1.25rem;
    }
    .works-hero h1 span {
        background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-steel-blue) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .works-hero p {
        font-size: 1.15rem;
        color: var(--rx-deep-blue);
        line-height: 1.7;
        max-width: 720px;
        margin: 0 auto 2.5rem;
    }

    /* Stats Quick Row */
    .hero-metrics-bar {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        max-width: 760px;
        margin: 0 auto;
        background: var(--rx-white);
        border: 1px solid var(--rx-ice-blue);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.04);
    }
    .metric-item {
        text-align: center;
        border-right: 1px solid var(--rx-ice-blue);
        padding: 0 1rem;
    }
    .metric-item:last-child {
        border-right: none;
    }
    .metric-value {
        font-size: 2rem;
        font-weight: 900;
        color: var(--rx-navy);
        line-height: 1.1;
        margin-bottom: 0.25rem;
    }
    .metric-value span {
        color: var(--rx-deep-blue);
    }
    .metric-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--rx-text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    /* ── 3-STEP VISUAL ROADMAP ── */
    .roadmap-section {
        padding: 4.5rem 1.5rem 5rem;
        max-width: 1100px;
        margin: 0 auto;
    }
    .section-intro {
        text-align: center;
        max-width: 650px;
        margin: 0 auto 3.5rem;
    }
    .section-intro h2 {
        font-size: 2.25rem;
        font-weight: 800;
        color: var(--rx-navy);
        letter-spacing: -0.025em;
        margin-bottom: 0.75rem;
    }
    .section-intro p {
        font-size: 1rem;
        color: var(--rx-text-secondary);
        line-height: 1.6;
    }

    .steps-container {
        display: flex;
        flex-direction: column;
        gap: 2.5rem;
    }
    .step-card {
        background: var(--rx-white);
        border: 1px solid var(--rx-ice-blue);
        border-radius: 20px;
        padding: 2.5rem;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3rem;
        align-items: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        transition: all 0.3s ease;
    }
    .step-card:hover {
        border-color: var(--rx-ice-blue);
        box-shadow: 0 16px 35px rgba(52, 168, 83, 0.08);
        transform: translateY(-2px);
    }
    .step-card.reverse {
        grid-template-columns: 1fr 1fr;
    }
    .step-card.reverse .step-info {
        order: 2;
    }
    .step-card.reverse .step-preview {
        order: 1;
    }

    .step-number-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.76rem;
        font-weight: 800;
        color: var(--rx-deep-blue);
        background: var(--rx-ice-blue);
        padding: 0.3rem 0.8rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .step-info h3 {
        font-size: 1.85rem;
        font-weight: 800;
        color: var(--rx-navy);
        letter-spacing: -0.02em;
        margin-bottom: 1rem;
        line-height: 1.25;
    }
    .step-info p {
        font-size: 1rem;
        color: var(--rx-deep-blue);
        line-height: 1.65;
        margin-bottom: 1.5rem;
    }
    .step-bullets {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    .step-bullets li {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        font-size: 0.92rem;
        color: var(--rx-deep-blue);
        font-weight: 500;
    }
    .step-bullets li i {
        color: var(--rx-deep-blue);
        margin-top: 3px;
        flex-shrink: 0;
    }

    /* Mockup Container */
    .step-preview {
        background: var(--rx-cloud-white);
        border: 1px solid var(--rx-ice-blue);
        border-radius: 16px;
        padding: 1.75rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
        position: relative;
    }
    .phone-mockup {
        background: var(--rx-white);
        border: 1px solid var(--rx-ice-blue);
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.06);
        padding: 1.5rem;
    }
    .mockup-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--rx-cloud-white);
        margin-bottom: 1rem;
    }
    .mockup-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--rx-deep-blue);
        color: var(--rx-white);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.85rem;
    }
    .mockup-biz-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--rx-navy);
        line-height: 1.2;
    }
    .mockup-biz-sub {
        font-size: 0.72rem;
        color: var(--rx-text-secondary);
    }
    .mockup-stars {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin: 1.2rem 0;
    }
    .mockup-star {
        font-size: 1.8rem;
        color: var(--rx-ice-blue);
        cursor: default;
    }
    .mockup-star.active {
        color: #F59E0B;
    }
    .mockup-draft-chip {
        background: var(--rx-cloud-white);
        border: 1px solid var(--rx-ice-blue);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        font-size: 0.82rem;
        color: var(--rx-deep-blue);
        line-height: 1.5;
        margin-bottom: 0.75rem;
        position: relative;
    }
    .mockup-btn {
        background: var(--rx-deep-blue);
        color: var(--rx-white);
        font-weight: 700;
        font-size: 0.88rem;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        box-shadow: 0 4px 12px rgba(52, 168, 83, 0.25);
    }
    .mockup-shield-box {
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-radius: 10px;
        padding: 1rem;
        font-size: 0.82rem;
        color: #92400E;
    }

    /* ── COMPARISON SECTION (Old Way vs ReviewFlow) ── */
    .compare-section {
        padding: 4rem 1.5rem 5rem;
        max-width: 1050px;
        margin: 0 auto;
    }
    .compare-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-top: 2rem;
    }
    .compare-card {
        border-radius: 18px;
        padding: 2.25rem;
        position: relative;
    }
    .compare-bad {
        background: #FFF5F5;
        border: 1px solid #FED7D7;
    }
    .compare-bad h4 {
        color: #C53030;
        font-size: 1.3rem;
        font-weight: 800;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .compare-good {
        background: var(--rx-cloud-white);
        border: 2px solid var(--rx-soft-blue);
        box-shadow: 0 12px 30px rgba(52, 168, 83, 0.08);
    }
    .compare-good h4 {
        color: var(--rx-deep-blue);
        font-size: 1.3rem;
        font-weight: 800;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .compare-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .compare-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        font-size: 0.92rem;
        line-height: 1.5;
    }
    .compare-bad .compare-list li {
        color: #742A2A;
    }
    .compare-good .compare-list li {
        color: var(--rx-deep-blue);
    }
    .compare-list li i {
        margin-top: 3px;
        font-size: 1rem;
        flex-shrink: 0;
    }

    /* ── CTA SECTION ── */
    .works-cta {
        padding: 5.5rem 1.5rem;
        background: linear-gradient(135deg, var(--rx-navy) 0%, var(--rx-navy) 100%);
        color: var(--rx-white);
        text-align: center;
        border-radius: 24px;
        max-width: 1100px;
        margin: 0 auto 5rem;
        position: relative;
        overflow: hidden;
    }
    .works-cta::before {
        content: '';
        position: absolute;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(52, 168, 83, 0.25) 0%, transparent 70%);
        top: -150px;
        right: -100px;
        pointer-events: none;
    }
    .works-cta-container {
        max-width: 680px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
    .works-cta-container h2 {
        font-size: 2.5rem;
        font-weight: 900;
        margin-bottom: 1rem;
        letter-spacing: -0.03em;
        line-height: 1.2;
    }
    .works-cta-container p {
        color: var(--rx-border);
        font-size: 1.1rem;
        line-height: 1.65;
        margin-bottom: 2rem;
    }
    .cta-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    /* ── RESPONSIVE ── */
    @media (max-width: 900px) {
        .works-hero h1 { font-size: 2.5rem; }
        .step-card, .step-card.reverse {
            grid-template-columns: 1fr;
            gap: 2rem;
            padding: 2rem;
        }
        .step-card.reverse .step-info { order: 1; }
        .step-card.reverse .step-preview { order: 2; }
        .compare-grid { grid-template-columns: 1fr; }
        .hero-metrics-bar { grid-template-columns: 1fr; gap: 1rem; }
        .metric-item { border-right: none; border-bottom: 1px solid var(--rx-ice-blue); padding-bottom: 0.75rem; }
        .metric-item:last-child { border-bottom: none; }
    }
    @media (max-width: 640px) {
        .works-hero { padding: 6.5rem 1rem 2.5rem; }
        .works-hero h1 { font-size: 2rem; }
        .step-info h3 { font-size: 1.45rem; }
        .works-cta { padding: 3.5rem 1.25rem; margin: 0 1rem 3rem; }
        .works-cta-container h2 { font-size: 1.8rem; }
    }
</style>

<!-- ═══════ HERO SECTION ═══════ -->
<section class="works-hero">
    <div class="hero-badge-pill">
        <span></span> The Google Magic Review QR Experience
    </div>
    <h1>How <span>Reviqx AI</span> Turns Customers into 5-Star Reviews</h1>
    <p>We generate review QR codes for Google My Business. See how our <strong>Google Magic Review QR</strong> helps your customers write and post authentic 5-star Google reviews in 3 easy steps.</p>

    <!-- Quick Metrics Bar -->
    <div class="hero-metrics-bar">
        <div class="metric-item">
            <div class="metric-value">10 <span>Sec</span></div>
            <div class="metric-label">Scan to Publish</div>
        </div>
        <div class="metric-item">
            <div class="metric-value">3.4<span>x</span></div>
            <div class="metric-label">Review Conversion Rate</div>
        </div>
        <div class="metric-item">
            <div class="metric-value">100<span>%</span></div>
            <div class="metric-label">Zero App Required</div>
        </div>
    </div>
</section>

<!-- ═══════ HOW IT WORKS (INTERACTIVE WALKTHROUGH SECTION) ═══════ -->
<style>
/* ── REVIEWFLOW WALKTHROUGH SECTION STYLING ── */
.rf-walkthrough-section {
    background: linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-white) 60%, var(--rx-cloud-white) 100%);
    border-top: 1px solid var(--rx-ice-blue);
    border-bottom: 1px solid var(--rx-ice-blue);
    padding: 4.5rem 1.5rem;
    position: relative;
    overflow: hidden;
    font-family: var(--rx-font-body);
    color: var(--rx-navy);
}

.rf-walkthrough-section * {
    box-sizing: border-box;
}

.rf-walkthrough-container {
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 2;
}

/* ── SECTION HEADER (MATCHED TO WEBSITE) ── */
.rf-walkthrough-section .section-header {
    text-align: center;
    max-width: 700px;
    margin: 0 auto 3rem;
}

.rf-walkthrough-section .section-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: var(--rx-cloud-white);
    border: 1px solid var(--rx-ice-blue);
    color: var(--rx-deep-blue);
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    padding: 0.35rem 0.95rem;
    border-radius: 999px;
    margin-bottom: 0.85rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}

.rf-walkthrough-section .section-badge-dot {
    width: 6px;
    height: 6px;
    background: var(--rx-deep-blue);
    border-radius: 50%;
    animation: rf-pulse-dot 2s ease-in-out infinite;
}

@keyframes rf-pulse-dot {
    0%, 100% { opacity: 0.5; transform: scale(0.85); }
    50% { opacity: 1; transform: scale(1.25); }
}

.rf-walkthrough-section .section-header h2 {
    font-size: 2.25rem;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: var(--rx-navy);
    margin-bottom: 0.65rem;
    line-height: 1.2;
}

.rf-walkthrough-section .section-header h2 span {
    background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.rf-walkthrough-section .section-header p {
    color: var(--rx-deep-blue);
    font-size: 0.96rem;
    line-height: 1.6;
    max-width: 640px;
    margin: 0 auto;
}

/* ── TWO-COLUMN INTERACTIVE SHOWCASE GRID ── */
.rf-showcase-grid {
    display: grid;
    grid-template-columns: 1.45fr 0.85fr;
    gap: 2.5rem;
    align-items: center;
}

/* ── LEFT COLUMN: STEP LIST & CONTROLS ── */
.rf-steps-column {
    display: flex;
    flex-direction: column;
    width: 100%;
}

/* 2-Column Grid of 8 Steps (Reduced height, wider footprint) */
.rf-steps-list {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.65rem;
    list-style: none;
    padding: 0;
    margin: 0;
}

.rf-step-card {
    background: var(--rx-white);
    border: 1.5px solid var(--rx-ice-blue);
    border-radius: 12px;
    padding: 0.75rem 0.85rem;
    cursor: pointer;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    min-height: 64px;
}

.rf-step-card:hover {
    border-color: var(--rx-ice-blue);
    background: var(--rx-cloud-white);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.rf-step-card.active {
    background: var(--rx-cloud-white);
    border-color: var(--rx-deep-blue);
    box-shadow: 0 4px 16px rgba(52, 168, 83, 0.14);
    transform: translateY(-2px);
}

/* Active Step Timer Progress Bar Indicator */
.rf-step-card .rf-step-progress-bar {
    position: absolute;
    left: 0;
    bottom: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
    width: 0%;
    transition: width 0.05s linear;
}

.rf-step-badge {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    font-weight: 800;
    font-size: 0.78rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid var(--rx-ice-blue);
    transition: all 0.22s ease;
}

.rf-step-card.active .rf-step-badge {
    background: var(--rx-deep-blue);
    color: var(--rx-white);
    border-color: var(--rx-deep-blue);
    box-shadow: 0 2px 8px rgba(52, 168, 83, 0.35);
}

.rf-step-content {
    flex: 1;
    min-width: 0;
}

.rf-step-title {
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--rx-navy);
    line-height: 1.25;
    margin-bottom: 0.2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.rf-step-card.active .rf-step-title {
    color: var(--rx-deep-blue);
}

.rf-step-desc {
    font-size: 0.72rem;
    color: var(--rx-text-secondary);
    line-height: 1.35;
    margin: 0;
}

.rf-step-card.active .rf-step-desc {
    color: var(--rx-deep-blue);
}

/* ── CONTROLS ROW (NAVIGATION & LANGUAGE SWITCHER) ── */
.rf-controls-panel {
    margin-top: 1rem;
    padding-top: 0.85rem;
    border-top: 1.5px solid var(--rx-ice-blue);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.85rem;
}

.rf-nav-group {
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.rf-ctrl-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 1px solid var(--rx-ice-blue);
    background: var(--rx-white);
    color: var(--rx-deep-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.82rem;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.rf-ctrl-btn:hover {
    background: var(--rx-cloud-white);
    border-color: var(--rx-ice-blue);
    color: var(--rx-navy);
    transform: translateY(-1px);
}

.rf-ctrl-btn.rf-play-pause-btn {
    background: var(--rx-navy);
    color: var(--rx-white);
    border-color: var(--rx-navy);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
}

.rf-ctrl-btn.rf-play-pause-btn:hover {
    background: var(--rx-navy);
}

.rf-step-counter-pill {
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rx-text-secondary);
    background: var(--rx-cloud-white);
    padding: 0.3rem 0.7rem;
    border-radius: 999px;
    border: 1px solid var(--rx-ice-blue);
}

/* ── LANGUAGE SWITCHER PILL (MATCHING WEBSITE TABS) ── */
.rf-lang-switcher-pill {
    display: inline-flex;
    align-items: center;
    background: var(--rx-cloud-white);
    border: 1px solid var(--rx-ice-blue);
    border-radius: 999px;
    padding: 0.22rem;
    gap: 0.2rem;
}

.rf-lang-btn {
    border: none;
    background: transparent;
    padding: 0.35rem 0.9rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rx-text-secondary);
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.rf-lang-btn:hover {
    color: var(--rx-navy);
}

.rf-lang-btn.active {
    background: var(--rx-white);
    color: var(--rx-navy);
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

/* ── RIGHT COLUMN: HIGH-FIDELITY SMARTPHONE MOCKUP ── */
.rf-device-column {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
}

.rf-device-label-badge {
    margin-bottom: 0.75rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: var(--rx-navy);
    color: var(--rx-white);
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 0.26rem 0.8rem;
    border-radius: 999px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
}

.rf-device-label-badge i {
    color: var(--rx-deep-blue);
}

/* Modern Smartphone Frame */
.rf-smartphone-frame {
    width: 310px;
    height: 565px;
    background: var(--rx-navy);
    border-radius: 42px;
    padding: 9px;
    box-shadow: 0 25px 65px -15px rgba(15, 23, 42, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.1) inset;
    position: relative;
    user-select: none;
}

/* Dynamic Island Notch */
.rf-dynamic-island {
    position: absolute;
    top: 11px;
    left: 50%;
    transform: translateX(-50%);
    width: 90px;
    height: 18px;
    background: var(--rx-navy);
    border-radius: 0 0 12px 12px;
    z-index: 50;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding-right: 12px;
}

.rf-camera-lens {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--rx-navy);
    border: 1.5px solid var(--rx-deep-blue);
}

/* Screen Wrapper */
.rf-smartphone-screen {
    width: 100%;
    height: 100%;
    background: var(--rx-white);
    border-radius: 34px;
    overflow: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
}

/* Status Bar */
.rf-screen-status-bar {
    height: 34px;
    padding: 6px 16px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--rx-navy);
    z-index: 40;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
}

.rf-status-icons {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.68rem;
    color: var(--rx-deep-blue);
}

/* Screen Content Area */
.rf-screen-content-area {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    position: relative;
    padding-bottom: 18px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}

.rf-screen-content-area::-webkit-scrollbar {
    display: none;
}

/* Home Indicator Bar */
.rf-home-indicator {
    position: absolute;
    bottom: 5px;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 4px;
    background: var(--rx-ice-blue);
    border-radius: 999px;
    z-index: 45;
}

/* ── SEGMENTED PROGRESS BARS (UNDER PHONE) ── */
.rf-segmented-progress {
    display: flex;
    gap: 4px;
    width: 310px;
    margin-top: 0.85rem;
}

.rf-progress-segment {
    flex: 1;
    height: 4px;
    background: var(--rx-ice-blue);
    border-radius: 999px;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    transition: background 0.2s ease;
}

.rf-progress-segment:hover {
    background: var(--rx-ice-blue);
}

.rf-progress-segment-fill {
    height: 100%;
    background: var(--rx-deep-blue);
    width: 0%;
    border-radius: 999px;
}

/* ── MICRO ANIMATIONS & VISUAL EFFECTS ── */
@keyframes rf-fade-up {
    0% { opacity: 0; transform: translateY(8px); }
    100% { opacity: 1; transform: translateY(0); }
}

.rf-anim-fade-up {
    animation: rf-fade-up 0.35s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
}

@keyframes rf-scan-laser {
    0% { top: 12%; }
    50% { top: 88%; }
    100% { top: 12%; }
}

.rf-scan-laser-line {
    position: absolute;
    left: 8%;
    right: 8%;
    height: 2.5px;
    background: var(--rx-deep-blue);
    box-shadow: 0 0 12px 3px rgba(52, 168, 83, 0.8);
    border-radius: 2px;
    animation: rf-scan-laser 2.2s ease-in-out infinite;
}

/* Typewriter blinking caret */
@keyframes rf-blink-caret {
    0%, 100% { opacity: 1; }
    50% { opacity: 0; }
}

.rf-typing-caret::after {
    content: '▍';
    color: var(--rx-deep-blue);
    margin-left: 2px;
    font-weight: 900;
    animation: rf-blink-caret 0.75s steps(1) infinite;
}

/* AI Shimmer progress bar */
@keyframes rf-shimmer-sweep {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.rf-shimmer-bar {
    position: relative;
    overflow: hidden;
    background: var(--rx-ice-blue);
    height: 3px;
    border-radius: 999px;
}

.rf-shimmer-bar::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(52, 168, 83, 0.6), transparent);
    animation: rf-shimmer-sweep 1.4s infinite;
}

/* ── RESPONSIVE DESIGN ── */
@media (max-width: 992px) {
    .rf-showcase-grid {
        grid-template-columns: 1fr;
        gap: 2.5rem;
    }
    .rf-device-column {
        order: -1;
    }
    .rf-walkthrough-section .section-header h2 {
        font-size: 1.95rem;
    }
}

@media (max-width: 640px) {
    .rf-walkthrough-section {
        padding: 3.5rem 1rem;
    }
    .rf-walkthrough-section .section-header h2 {
        font-size: 1.65rem;
    }
    .rf-steps-list {
        grid-template-columns: 1fr;
    }
    .rf-smartphone-frame {
        width: 290px;
        height: 540px;
    }
    .rf-segmented-progress {
        width: 290px;
    }
    .rf-controls-panel {
        flex-direction: column;
        align-items: stretch;
    }
    .rf-nav-group {
        justify-content: center;
    }
    .rf-lang-switcher-pill {
        justify-content: center;
    }
}
</style>

<!-- ═══════ WALKTHROUGH SECTION HTML ═══════ -->
<section class="rf-walkthrough-section" id="how-it-works">
    <div class="rf-walkthrough-container">

        <!-- Section Header Matching Platform Standards -->
        <div class="section-header">
            <span class="section-badge">
                <span class="section-badge-dot"></span>
                <span id="rfBadgeText">The 4-Step Review Funnel</span>
            </span>
            <h2 id="rfMainTitle">
                From QR Scan to <span>5-Star Google Review</span> in 10 Seconds
            </h2>
            <p id="rfMainSub">
                Customers don't need any app or login. Reviqx AI eliminates writer's block, crafts personalized 5-star drafts, and autopilots review replies.
            </p>
        </div>

        <!-- Two-Column Interactive Grid -->
        <div class="rf-showcase-grid">

            <!-- Left: Interactive Step List & Controls (Wider, Reduced Height) -->
            <div class="rf-steps-column">
                <ol class="rf-steps-list" id="rfStepList"></ol>

                <!-- Navigation Controls & Language Switcher -->
                <div class="rf-controls-panel">
                    <div class="rf-nav-group">
                        <button type="button" class="rf-ctrl-btn" id="rfPrevBtn" aria-label="Previous Step">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <button type="button" class="rf-ctrl-btn rf-play-pause-btn" id="rfPlayPauseBtn" aria-label="Pause Auto Rotation">
                            <i class="fa-solid fa-pause" id="rfPauseIcon"></i>
                            <i class="fa-solid fa-play" id="rfPlayIcon" style="display:none; margin-left: 2px;"></i>
                        </button>
                        <button type="button" class="rf-ctrl-btn" id="rfNextBtn" aria-label="Next Step">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                        <span class="rf-step-counter-pill" id="rfStepCounter">Step 1 of 8</span>
                    </div>

                    <!-- Language Switcher Pill (Matching Website Tabs) -->
                    <div class="rf-lang-switcher-pill">
                        <button type="button" class="rf-lang-btn active" id="rfLangEn">
                            <i class="fa-solid fa-globe"></i> English
                        </button>
                        <button type="button" class="rf-lang-btn" id="rfLangHi">
                            Hinglish
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: High-Fidelity Smartphone Mockup -->
            <div class="rf-device-column">
                <div class="rf-device-label-badge" id="rfDeviceBadge">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                    <span id="rfDeviceLabel">Customer's Smartphone</span>
                </div>

                <div class="rf-smartphone-frame">
                    <!-- Dynamic Island Notch -->
                    <div class="rf-dynamic-island">
                        <div class="rf-camera-lens"></div>
                    </div>

                    <!-- Inner Smartphone Screen -->
                    <div class="rf-smartphone-screen">
                        <!-- Status Bar -->
                        <div class="rf-screen-status-bar">
                            <span>9:41</span>
                            <div class="rf-status-icons">
                                <i class="fa-solid fa-signal"></i>
                                <i class="fa-solid fa-wifi"></i>
                                <i class="fa-solid fa-battery-full"></i>
                            </div>
                        </div>

                        <!-- Dynamic Screen Content -->
                        <div class="rf-screen-content-area" id="rfScreenArea"></div>

                        <!-- Home Bar Indicator -->
                        <div class="rf-home-indicator"></div>
                    </div>
                </div>

                <!-- 8-Step Segmented Progress Bar -->
                <div class="rf-segmented-progress" id="rfProgressBarContainer"></div>
            </div>

        </div>

    </div>
</section>

<!-- ═══════ INTERACTIVE WALKTHROUGH LOGIC (VANILLA JS) ═══════ -->
<script>
(function() {
    var TOTAL_STEPS = 8;
    var STEP_DURATION = 4800; // ms per step
    var TICK_MS = 50;

    var currentStep = 1;
    var elapsed = 0;
    var isPaused = false;
    var currentLang = 'en';
    var activeTimers = [];

    /* ---------- DICTIONARY (MATCHED TO REVIEWFLOW AI FUNNEL) ---------- */
    var DICTIONARY = {
        en: {
            badge: "The 4-Step Review Funnel",
            title: "From QR Scan to <span>5-Star Google Review</span> in 10 Seconds",
            sub: "Customers don't need any app or login. Reviqx AI eliminates writer's block, crafts personalized 5-star drafts, and autopilots review replies.",
            steps: [
                {
                    title: "1. Scan Standee or Tap NFC",
                    desc: "On tables or counter. Customer points camera or taps NFC — zero app download or signup."
                },
                {
                    title: "2. Rates 5 Stars With 1 Tap",
                    desc: "4–5★ ratings flow directly to Google Maps; sub-4★ feedback is shielded privately."
                },
                {
                    title: "3. Chooses Highlights, Staff & Items",
                    desc: "Taps highlights, server name (e.g. Priya), and favorite item (e.g. Cold Brew). No typing."
                },
                {
                    title: "4. AI Crafts 3 Tailored Drafts",
                    desc: "Reviqx AI generates 3 authentic, natural review drafts packed with business SEO keywords."
                },
                {
                    title: "5. 1-Tap Copy & Post to Google",
                    desc: "Customer taps review. It copies automatically and instantly opens Google Maps review box."
                },
                {
                    title: "6. Real-Time Dashboard Sync",
                    desc: "Console logs the scan, conversion rate, customer feedback, and the verified 5-star review."
                },
                {
                    title: "7. AI Autopilot Reply on Google",
                    desc: "24/7 AI Autopilot generates a personalized, professional reply and publishes it directly."
                },
                {
                    title: "8. Top 3 Local Rank & Sales Growth",
                    desc: "Consistent 5-star reviews elevate your business to Top 3 Google Local Pack for calls & visits."
                }
            ],
            labels: [
                "Customer's Smartphone",
                "Customer's Smartphone",
                "Customer's Smartphone",
                "Customer's Smartphone",
                "Customer's Smartphone",
                "Owner Console Telemetry",
                "24/7 AI Autopilot Reply",
                "Google Maps 3-Pack Growth"
            ]
        },
        hi: {
            badge: "Complete Review Funnel",
            title: "QR Scan Se <span>5-Star Google Review</span> Tak Bas 10 Seconds Mein",
            sub: "Customer ko koi app ya login nahi chahiye. Reviqx AI writing block hatata hai, customized drafts banata hai aur reply autopilot karta hai.",
            steps: [
                {
                    title: "1. Standee Scan Ya NFC Tap",
                    desc: "Table ya counter standee par bas phone tap ya scan karte hi review funnel browser mein khulta hai."
                },
                {
                    title: "2. 5 Star Par 1-Tap Rating",
                    desc: "Instant rating. 4-5★ Google par jaate hain aur sub-4★ feedback privately route hota hai."
                },
                {
                    title: "3. Highlights, Staff & Items",
                    desc: "Highlights, server ka naam (jaise Priya) aur items (jaise Cold Brew) bas tap karein. No typing."
                },
                {
                    title: "4. AI 3 Ready Review Drafts",
                    desc: "Reviqx AI unke points aur SEO keywords se 3 authentic aur unique review options ready karta hai."
                },
                {
                    title: "5. 1-Tap Copy & Google Post",
                    desc: "Favorite review tap karte hi clipboard par copy ho jata hai aur Google review popup khul jata hai."
                },
                {
                    title: "6. Console Par Real-Time Sync",
                    desc: "Aapke dashboard mein scan, conversion aur naya verified 5-star review real-time dikhta hai."
                },
                {
                    title: "7. AI Turant Polite Reply Karta Hai",
                    desc: "Personalized reply AI auto-generate karke seedhe aapke Google profile par post kar deta hai."
                },
                {
                    title: "8. Google Par Top Ranking & Sales",
                    desc: "Regular 5-star reviews aapke business ko Google Local Pack ke Top 3 mein rank karate hain."
                }
            ],
            labels: [
                "Customer Ka Phone",
                "Customer Ka Phone",
                "Customer Ka Phone",
                "Customer Ka Phone",
                "Customer Ka Phone",
                "Owner Console Telemetry",
                "AI Autopilot Reply",
                "Google Maps Top Ranking"
            ]
        }
    };

    /* ---------- DOM REFERENCES ---------- */
    var stepListEl = document.getElementById('rfStepList');
    var screenAreaEl = document.getElementById('rfScreenArea');
    var progressContainerEl = document.getElementById('rfProgressBarContainer');
    var badgeTextEl = document.getElementById('rfBadgeText');
    var mainTitleEl = document.getElementById('rfMainTitle');
    var mainSubEl = document.getElementById('rfMainSub');
    var deviceBadgeEl = document.getElementById('rfDeviceBadge');
    var deviceLabelEl = document.getElementById('rfDeviceLabel');
    var stepCounterEl = document.getElementById('rfStepCounter');
    var prevBtn = document.getElementById('rfPrevBtn');
    var nextBtn = document.getElementById('rfNextBtn');
    var playPauseBtn = document.getElementById('rfPlayPauseBtn');
    var pauseIcon = document.getElementById('rfPauseIcon');
    var playIcon = document.getElementById('rfPlayIcon');
    var langEnBtn = document.getElementById('rfLangEn');
    var langHiBtn = document.getElementById('rfLangHi');

    function clearTimers() {
        for (var i = 0; i < activeTimers.length; i++) {
            clearTimeout(activeTimers[i]);
        }
        activeTimers = [];
    }

    function addTimer(fn, ms) {
        var id = setTimeout(fn, ms);
        activeTimers.push(id);
        return id;
    }

    /* ---------- SMOOTH TYPEWRITER FUNCTION ---------- */
    function typeWriter(elementId, text, speed, onComplete) {
        var el = document.getElementById(elementId);
        if (!el) return;
        el.textContent = '';
        var i = 0;
        function type() {
            if (i < text.length) {
                el.textContent = text.substring(0, i + 1);
                i++;
                addTimer(type, speed);
            } else {
                if (onComplete) onComplete();
            }
        }
        type();
    }

    /* ---------- RENDER STEP LIST (2-COLUMN GRID) ---------- */
    function renderStepList() {
        if (!stepListEl) return;
        var data = DICTIONARY[currentLang].steps;
        var html = '';

        for (var i = 0; i < TOTAL_STEPS; i++) {
            var stepNum = i + 1;
            var isActive = (stepNum === currentStep);
            html += '<li class="rf-step-card ' + (isActive ? 'active' : '') + '" data-step="' + stepNum + '">';
            html += '  <div class="rf-step-progress-bar" id="rfStepBar_' + stepNum + '"></div>';
            html += '  <div class="rf-step-badge">' + stepNum + '</div>';
            html += '  <div class="rf-step-content">';
            html += '    <div class="rf-step-title">' + data[i].title + '</div>';
            html += '    <p class="rf-step-desc">' + data[i].desc + '</p>';
            html += '  </div>';
            html += '</li>';
        }
        stepListEl.innerHTML = html;

        var cards = stepListEl.querySelectorAll('.rf-step-card');
        cards.forEach(function(card) {
            card.addEventListener('click', function() {
                var s = parseInt(this.getAttribute('data-step'), 10);
                if (!isNaN(s)) {
                    goToStep(s);
                }
            });
        });
    }

    /* ---------- RENDER SEGMENTED PROGRESS BARS ---------- */
    function renderProgressSegments() {
        if (!progressContainerEl) return;
        var html = '';
        for (var i = 1; i <= TOTAL_STEPS; i++) {
            html += '<div class="rf-progress-segment" data-step="' + i + '">';
            html += '  <div class="rf-progress-segment-fill" id="rfSegmentFill_' + i + '"></div>';
            html += '</div>';
        }
        progressContainerEl.innerHTML = html;

        progressContainerEl.querySelectorAll('.rf-progress-segment').forEach(function(seg) {
            seg.addEventListener('click', function() {
                var s = parseInt(this.getAttribute('data-step'), 10);
                if (!isNaN(s)) goToStep(s);
            });
        });
    }

    /* ---------- UPDATE PROGRESS DISPLAY ---------- */
    function updateProgressBars() {
        var pct = Math.min(100, Math.max(0, (elapsed / STEP_DURATION) * 100));

        for (var i = 1; i <= TOTAL_STEPS; i++) {
            var bar = document.getElementById('rfStepBar_' + i);
            if (bar) {
                if (i < currentStep) bar.style.width = '100%';
                else if (i === currentStep) bar.style.width = pct + '%';
                else bar.style.width = '0%';
            }

            var seg = document.getElementById('rfSegmentFill_' + i);
            if (seg) {
                if (i < currentStep) seg.style.width = '100%';
                else if (i === currentStep) seg.style.width = pct + '%';
                else seg.style.width = '0%';
            }
        }
    }

    /* ---------- RENDER SCREEN CONTENT PER STEP ---------- */
    function renderScreen() {
        if (!screenAreaEl) return;
        clearTimers();

        var labels = DICTIONARY[currentLang].labels;
        if (deviceLabelEl && labels[currentStep - 1]) {
            deviceLabelEl.textContent = labels[currentStep - 1];
        }
        if (stepCounterEl) {
            stepCounterEl.textContent = 'Step ' + currentStep + ' of ' + TOTAL_STEPS;
        }

        var isHi = (currentLang === 'hi');

        switch(currentStep) {
            case 1:
                renderStep1_Scan(isHi);
                break;
            case 2:
                renderStep2_Rating(isHi);
                break;
            case 3:
                renderStep3_Chips(isHi);
                break;
            case 4:
                renderStep4_AIDrafts(isHi);
                break;
            case 5:
                renderStep5_PostGoogle(isHi);
                break;
            case 6:
                renderStep6_Dashboard(isHi);
                break;
            case 7:
                renderStep7_AutopilotReply(isHi);
                break;
            case 8:
                renderStep8_GooglePack(isHi);
                break;
        }
    }

    /* ── STEP 1: SCAN QR STANDEE OR TAP NFC ── */
    function renderStep1_Scan(isHi) {
        var html = '<div class="rf-anim-fade-up" style="padding: 1.15rem 0.95rem; text-align: center;">';
        
        // Camera Viewfinder Box
        html += '<div style="background: linear-gradient(180deg, var(--rx-navy) 0%, var(--rx-navy) 100%); border-radius: 18px; padding: 1.25rem 0.85rem; position: relative; overflow: hidden; border: 1.5px solid var(--rx-deep-blue); box-shadow: 0 10px 25px rgba(0,0,0,0.2);">';
        
        // Laser Scan Line
        html += '  <div class="rf-scan-laser-line"></div>';

        // Viewfinder Corners
        html += '  <div style="position: absolute; top: 10px; left: 10px; width: 16px; height: 16px; border-top: 3px solid var(--rx-deep-blue); border-left: 3px solid var(--rx-deep-blue); border-radius: 4px 0 0 0;"></div>';
        html += '  <div style="position: absolute; top: 10px; right: 10px; width: 16px; height: 16px; border-top: 3px solid var(--rx-deep-blue); border-right: 3px solid var(--rx-deep-blue); border-radius: 0 4px 0 0;"></div>';
        html += '  <div style="position: absolute; bottom: 10px; left: 10px; width: 16px; height: 16px; border-bottom: 3px solid var(--rx-deep-blue); border-left: 3px solid var(--rx-deep-blue); border-radius: 0 0 0 4px;"></div>';
        html += '  <div style="position: absolute; bottom: 10px; right: 10px; width: 16px; height: 16px; border-bottom: 3px solid var(--rx-deep-blue); border-right: 3px solid var(--rx-deep-blue); border-radius: 0 0 4px 0;"></div>';

        // Standee Card inside Viewfinder
        html += '  <div style="background: var(--rx-white); border-radius: 14px; padding: 1rem 0.75rem; max-width: 190px; margin: 0 auto; box-shadow: 0 6px 20px rgba(0,0,0,0.15); border: 2px solid var(--rx-ice-blue);">';
        html += '    <div style="display: inline-flex; align-items: center; gap: 0.3rem; background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); color: var(--rx-deep-blue); font-size: 0.62rem; font-weight: 800; padding: 0.18rem 0.55rem; border-radius: 999px; margin-bottom: 0.4rem;">';
        html += '      <i class="fa-solid fa-tower-broadcast"></i> NFC Touch + QR';
        html += '    </div>';
        html += '    <div style="font-size: 0.84rem; font-weight: 800; color: var(--rx-navy); line-height: 1.2;">Review Us on Google</div>';
        html += '    <div style="font-size: 0.65rem; color: var(--rx-text-secondary); margin-top: 2px;">Cafe Bella &amp; Bakery</div>';
        
        // QR Code Graphic
        html += '    <div style="width: 90px; height: 90px; margin: 0.65rem auto 0.45rem; background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 10px; display: flex; align-items: center; justify-content: center; position: relative;">';
        html += '      <i class="fa-solid fa-qrcode" style="font-size: 4rem; color: var(--rx-navy);"></i>';
        html += '      <div style="position: absolute; width: 20px; height: 20px; background: var(--rx-white); border-radius: 5px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.15);">';
        html += '        <i class="fa-brands fa-google" style="color: var(--rx-deep-blue); font-size: 0.8rem;"></i>';
        html += '      </div>';
        html += '    </div>';
        html += '    <div style="font-size: 0.64rem; font-weight: 700; color: var(--rx-deep-blue);"><i class="fa-solid fa-hand-pointer"></i> ' + (isHi ? 'Tap phone ya scan karein' : 'Tap phone or scan QR') + '</div>';
        html += '  </div>';

        html += '</div>';

        // Drop-down Browser Banner Notification
        html += '<div id="rfScanToast" style="opacity: 0; transform: translateY(-12px); transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1); margin-top: 0.85rem; background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 12px; padding: 0.65rem 0.85rem; display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; box-shadow: 0 8px 24px rgba(0,0,0,0.08); text-align: left;">';
        html += '  <div style="display: flex; align-items: center; gap: 0.55rem;">';
        html += '    <div style="width: 28px; height: 28px; border-radius: 7px; background: var(--rx-cloud-white); color: var(--rx-deep-blue); display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0;"><i class="fa-solid fa-compass"></i></div>';
        html += '    <div>';
        html += '      <div style="font-size: 0.75rem; font-weight: 800; color: var(--rx-navy);">reviqxai.com/cafe-bella</div>';
        html += '      <div style="font-size: 0.65rem; color: var(--rx-text-secondary);">' + (isHi ? 'Funnel kholne ke liye tap karein' : 'Tap to open review funnel') + '</div>';
        html += '    </div>';
        html += '  </div>';
        html += '  <span style="background: var(--rx-deep-blue); color: var(--rx-white); font-size: 0.68rem; font-weight: 800; padding: 0.3rem 0.65rem; border-radius: 6px;">Open</span>';
        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        addTimer(function() {
            var toast = document.getElementById('rfScanToast');
            if (toast) {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';
            }
        }, 500);
    }

    /* ── STEP 2: INSTANT 5-STAR RATING & REPUTATION SHIELD ── */
    function renderStep2_Rating(isHi) {
        var html = '<div class="rf-anim-fade-up" style="padding: 1.15rem 0.95rem; text-align: center;">';

        // Verified Business Header
        html += '<div style="display: flex; align-items: center; justify-content: center; gap: 0.55rem; margin-bottom: 1.15rem;">';
        html += '  <div style="width: 36px; height: 36px; border-radius: 9px; background: var(--rx-deep-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1rem; box-shadow: 0 3px 10px rgba(21,128,61,0.25);"><i class="fa-solid fa-mug-hot"></i></div>';
        html += '  <div style="text-align: left;">';
        html += '    <div style="font-size: 0.88rem; font-weight: 800; color: var(--rx-navy); display: flex; align-items: center; gap: 0.3rem;">Cafe Bella &amp; Bakery <i class="fa-solid fa-circle-check" style="color: var(--rx-deep-blue); font-size: 0.75rem;"></i></div>';
        html += '    <div style="font-size: 0.68rem; color: var(--rx-text-secondary);">Google Verified • MG Road, BLR</div>';
        html += '  </div>';
        html += '</div>';

        // Rating Prompt Card
        html += '<div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 1.25rem 0.85rem; box-shadow: 0 6px 20px rgba(0,0,0,0.04); margin-bottom: 0.85rem;">';
        html += '  <div style="font-size: 0.98rem; font-weight: 800; color: var(--rx-navy); margin-bottom: 0.25rem;">' + (isHi ? 'Aaj aapka anubhav kaisa raha?' : 'How would you rate your visit?') + '</div>';
        html += '  <div style="font-size: 0.72rem; color: var(--rx-text-secondary); margin-bottom: 1rem;">' + (isHi ? 'Star par tap karke rate karein' : 'Tap a star to rate your experience') + '</div>';

        // 5 Interactive Stars
        html += '  <div style="display: flex; justify-content: center; gap: 0.4rem; margin-bottom: 1rem;">';
        for (var i = 1; i <= 5; i++) {
            html += '    <i class="fa-solid fa-star rf-star-item" id="rfStar_' + i + '" style="font-size: 1.85rem; color: var(--rx-ice-blue); transition: all 0.25s ease;"></i>';
        }
        html += '  </div>';

        html += '  <div id="rfRatingFeedback" style="font-size: 0.82rem; font-weight: 800; color: var(--rx-deep-blue); opacity: 0; transition: opacity 0.3s ease;">';
        html += '    ⭐⭐⭐⭐⭐ ' + (isHi ? 'Excellent Experience!' : 'Excellent Experience!');
        html += '  </div>';
        html += '</div>';

        // Reputation Shield Pill
        html += '<div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 12px; padding: 0.65rem 0.8rem; display: flex; align-items: center; gap: 0.55rem; text-align: left;">';
        html += '  <div style="width: 26px; height: 26px; border-radius: 50%; background: var(--rx-deep-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-size: 0.7rem; flex-shrink: 0;"><i class="fa-solid fa-shield-halved"></i></div>';
        html += '  <div>';
        html += '    <div style="font-size: 0.72rem; font-weight: 800; color: var(--rx-deep-blue);">' + (isHi ? 'Reputation Shield Active' : 'Protected by Reputation Shield') + '</div>';
        html += '    <div style="font-size: 0.64rem; color: var(--rx-deep-blue);">' + (isHi ? '4-5★ seedhe Google par jaate hain, sub-4★ privately route hote hain.' : '4–5★ flow to Google Maps; sub-4★ routed privately.') + '</div>';
        html += '  </div>';
        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        for (var s = 1; s <= 5; s++) {
            (function(idx) {
                addTimer(function() {
                    var el = document.getElementById('rfStar_' + idx);
                    if (el) {
                        el.style.color = '#FBBC05';
                        el.style.transform = 'scale(1.15)';
                        el.style.filter = 'drop-shadow(0 2px 6px rgba(251, 188, 5, 0.45))';
                        setTimeout(function() { if (el) el.style.transform = 'scale(1.05)'; }, 180);
                    }
                    if (idx === 5) {
                        var fb = document.getElementById('rfRatingFeedback');
                        if (fb) fb.style.opacity = '1';
                    }
                }, 180 + idx * 140);
            })(s);
        }
    }

    /* ── STEP 3: HIGHLIGHTS + STAFF NAMES + KEYWORDS ── */
    function renderStep3_Chips(isHi) {
        var highlights = isHi 
            ? ['✨ Friendly Staff', '⚡ Quick Service', '🍃 Cozy Ambience', '⭐ Top Quality']
            : ['✨ Friendly Staff', '⚡ Quick Service', '🍃 Cozy Ambience', '⭐ Top Quality'];

        var staffNames = isHi
            ? ['👤 Priya (Host)', '👤 Rahul (Barista)', '👤 Chef Marco']
            : ['👤 Priya (Host)', '👤 Rahul (Barista)', '👤 Chef Marco'];

        var keywords = isHi
            ? ['☕ Hazelnut Cold Brew', '🥐 Butter Croissant', '🍕 Wood-Fired Pizza']
            : ['☕ Hazelnut Cold Brew', '🥐 Butter Croissant', '🍕 Wood-Fired Pizza'];

        var html = '<div class="rf-anim-fade-up" style="padding: 0.95rem 0.85rem; text-align: left;">';

        html += '<div style="text-align: center; margin-bottom: 0.85rem;">';
        html += '  <div style="font-size: 0.92rem; font-weight: 800; color: var(--rx-navy); margin-bottom: 0.15rem;">' + (isHi ? 'Aapko kya sabse accha laga?' : 'What made your visit great?') + '</div>';
        html += '  <div style="font-size: 0.68rem; color: var(--rx-text-secondary);">' + (isHi ? 'Highlights, staff aur items chunein' : 'Select highlights, staff & items for AI draft') + '</div>';
        html += '</div>';

        // 1. Highlights Section
        html += '<div style="margin-bottom: 0.65rem;">';
        html += '  <div style="font-size: 0.64rem; font-weight: 800; color: var(--rx-deep-blue); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;"><i class="fa-solid fa-sparkles" style="color: var(--rx-deep-blue);"></i> Experience Highlights</div>';
        html += '  <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">';
        for (var h = 0; h < highlights.length; h++) {
            html += '<div class="rf-chip-item" id="rfHighChip_' + h + '" style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 999px; padding: 0.32rem 0.65rem; font-size: 0.68rem; font-weight: 600; color: var(--rx-deep-blue); transition: all 0.22s ease;">' + highlights[h] + '</div>';
        }
        html += '  </div>';
        html += '</div>';

        // 2. Staff Names Section
        html += '<div style="margin-bottom: 0.65rem;">';
        html += '  <div style="font-size: 0.64rem; font-weight: 800; color: var(--rx-deep-blue); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;"><i class="fa-solid fa-user-check" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? 'Kinhone Serve Kiya? (Staff)' : 'Who Served You? (Staff)') + '</div>';
        html += '  <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">';
        for (var s = 0; s < staffNames.length; s++) {
            html += '<div class="rf-chip-item" id="rfStaffChip_' + s + '" style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 999px; padding: 0.32rem 0.65rem; font-size: 0.68rem; font-weight: 600; color: var(--rx-deep-blue); transition: all 0.22s ease;">' + staffNames[s] + '</div>';
        }
        html += '  </div>';
        html += '</div>';

        // 3. Keywords & Dishes Section
        html += '<div style="margin-bottom: 0.85rem;">';
        html += '  <div style="font-size: 0.64rem; font-weight: 800; color: var(--rx-deep-blue); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;"><i class="fa-solid fa-tag" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? 'Keywords & Dishes' : 'Items & SEO Keywords') + '</div>';
        html += '  <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">';
        for (var k = 0; k < keywords.length; k++) {
            html += '<div class="rf-chip-item" id="rfKeyChip_' + k + '" style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 999px; padding: 0.32rem 0.65rem; font-size: 0.68rem; font-weight: 600; color: var(--rx-deep-blue); transition: all 0.22s ease;">' + keywords[k] + '</div>';
        }
        html += '  </div>';
        html += '</div>';

        // Generate Drafts Action Button
        html += '<div id="rfGenDraftsBtn" style="background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%); color: var(--rx-white); font-size: 0.78rem; font-weight: 800; text-align: center; padding: 0.75rem 1rem; border-radius: 12px; box-shadow: 0 4px 14px rgba(52, 168, 83, 0.3); display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.2s ease;">';
        html += '  <i class="fa-solid fa-wand-magic-sparkles"></i> ' + (isHi ? '✨ AI Review Drafts Ready Karein' : '✨ Generate Review Drafts');
        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        addTimer(function() {
            var c1 = document.getElementById('rfHighChip_0');
            if (c1) {
                c1.style.background = '#F0FDF4';
                c1.style.borderColor = '#16A34A';
                c1.style.color = '#15803D';
                c1.style.fontWeight = '700';
            }
        }, 250);

        addTimer(function() {
            var c2 = document.getElementById('rfStaffChip_0');
            if (c2) {
                c2.style.background = '#F0FDF4';
                c2.style.borderColor = '#16A34A';
                c2.style.color = '#15803D';
                c2.style.fontWeight = '700';
            }
        }, 500);

        addTimer(function() {
            var c3 = document.getElementById('rfKeyChip_0');
            if (c3) {
                c3.style.background = '#F0FDF4';
                c3.style.borderColor = '#16A34A';
                c3.style.color = '#15803D';
                c3.style.fontWeight = '700';
            }
        }, 750);

        addTimer(function() {
            var btn = document.getElementById('rfGenDraftsBtn');
            if (btn) {
                btn.style.transform = 'scale(1.03)';
                setTimeout(function() { if (btn) btn.style.transform = 'scale(1)'; }, 250);
            }
        }, 1100);
    }

    /* ── STEP 4: AI REVIEW DRAFTS (LIVE WRITTEN / TYPING ANIMATION) ── */
    function renderStep4_AIDrafts(isHi) {
        var fullDraft1 = isHi
            ? "Cafe Bella mein shandaar anubhav tha! Priya ne humein bohot friendly service di aur Hazelnut Cold Brew ekdum lajawab tha. Highly recommended! ⭐⭐⭐⭐⭐"
            : "Had a wonderful experience at Cafe Bella! Priya took great care of us with super friendly service, and the Hazelnut Cold Brew was top quality. Highly recommended! ⭐⭐⭐⭐⭐";

        var draft2 = isHi
            ? "Cozy ambience aur delicious food! Priya aur poori team ka nature bohot polite tha. 5 stars all the way!"
            : "Visited Cafe Bella today and loved it! Cozy ambience, delicious food, and Priya was super polite. 5 stars all the way!";

        var draft3 = isHi
            ? "Rahul aur staff ki taraf se top-notch service! Quick turnaround aur great value for money."
            : "Top-notch service from Rahul and great value for money! Quick turnaround and very clean place.";

        var html = '<div class="rf-anim-fade-up" style="padding: 0.85rem 0.8rem;">';

        // AI Synthesizing Header with Shimmer
        html += '<div style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 12px; padding: 0.55rem 0.75rem; margin-bottom: 0.65rem; text-align: left;">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">';
        html += '    <span style="font-size: 0.74rem; font-weight: 800; color: var(--rx-navy); display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-wand-magic-sparkles" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? 'AI Review Engine' : 'AI Review Engine') + '</span>';
        html += '    <span id="rfAIEngineBadge" style="background: #FEF3C7; color: #B45309; font-size: 0.62rem; font-weight: 800; padding: 0.12rem 0.45rem; border-radius: 999px;"><i class="fa-solid fa-spinner fa-spin"></i> ' + (isHi ? 'Drafting...' : 'Synthesizing...') + '</span>';
        html += '  </div>';
        html += '  <div style="font-size: 0.64rem; color: var(--rx-text-secondary); margin-bottom: 0.3rem;">' + (isHi ? 'Selected: Friendly Staff + Priya + Cold Brew' : 'Inputs: Friendly Staff + Priya + Hazelnut Cold Brew') + '</div>';
        html += '  <div class="rf-shimmer-bar"></div>';
        html += '</div>';

        // Draft 1 (Live Written Animation)
        html += '<div id="rfDraftCard_0" style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-deep-blue); border-radius: 12px; padding: 0.65rem 0.75rem; margin-bottom: 0.55rem; box-shadow: 0 3px 12px rgba(52,168,83,0.12); cursor: pointer; transition: all 0.25s ease;">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">';
        html += '    <span style="font-size: 0.65rem; font-weight: 800; color: var(--rx-deep-blue); text-transform: uppercase;">Option 1 (Recommended)</span>';
        html += '    <span id="rfDraftBadge_0" style="background: var(--rx-deep-blue); color: var(--rx-white); font-size: 0.6rem; font-weight: 800; padding: 0.1rem 0.45rem; border-radius: 999px;">AI WRITING</span>';
        html += '  </div>';
        html += '  <p id="rfDraftText_0" class="rf-typing-caret" style="font-size: 0.71rem; color: var(--rx-navy); line-height: 1.4; margin: 0 0 0.45rem; min-height: 38px;"></p>';
        html += '  <div id="rfDraftAction_0" style="font-size: 0.68rem; font-weight: 800; color: var(--rx-deep-blue); display: flex; align-items: center; justify-content: flex-end; gap: 0.25rem; opacity: 0; transition: opacity 0.3s ease;">';
        html += '    ' + (isHi ? 'Tap to copy &amp; post →' : 'Tap to copy &amp; post →');
        html += '  </div>';
        html += '</div>';

        // Drafts 2 & 3 (Reveal after typing)
        html += '<div id="rfOtherDrafts" style="opacity: 0; transform: translateY(6px); transition: all 0.4s ease;">';
        
        html += '  <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 11px; padding: 0.55rem 0.75rem; margin-bottom: 0.45rem; text-align: left;">';
        html += '    <div style="display: flex; justify-content: space-between; font-size: 0.62rem; font-weight: 800; color: var(--rx-text-secondary); margin-bottom: 0.15rem;"><span>Option 2</span><span>' + (isHi ? 'Alternative' : 'Alternative') + '</span></div>';
        html += '    <p style="font-size: 0.68rem; color: var(--rx-deep-blue); line-height: 1.35; margin: 0;">' + draft2 + '</p>';
        html += '  </div>';

        html += '  <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 11px; padding: 0.55rem 0.75rem; text-align: left;">';
        html += '    <div style="display: flex; justify-content: space-between; font-size: 0.62rem; font-weight: 800; color: var(--rx-text-secondary); margin-bottom: 0.15rem;"><span>Option 3</span><span>' + (isHi ? 'Short Draft' : 'Short Draft') + '</span></div>';
        html += '    <p style="font-size: 0.68rem; color: var(--rx-deep-blue); line-height: 1.35; margin: 0;">' + draft3 + '</p>';
        html += '  </div>';

        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        // Start typewriter on Draft 1
        addTimer(function() {
            typeWriter('rfDraftText_0', fullDraft1, 14, function() {
                var textEl = document.getElementById('rfDraftText_0');
                if (textEl) textEl.classList.remove('rf-typing-caret');

                var badge = document.getElementById('rfAIEngineBadge');
                if (badge) {
                    badge.style.background = '#DCFCE7';
                    badge.style.color = '#15803D';
                    badge.innerHTML = '<i class="fa-solid fa-check"></i> ' + (isHi ? 'Ready in 0.8s' : 'Ready in 0.8s');
                }

                var dBadge = document.getElementById('rfDraftBadge_0');
                if (dBadge) dBadge.textContent = 'RECOMMENDED';

                var act = document.getElementById('rfDraftAction_0');
                if (act) act.style.opacity = '1';

                var other = document.getElementById('rfOtherDrafts');
                if (other) {
                    other.style.opacity = '1';
                    other.style.transform = 'translateY(0)';
                }
            });
        }, 350);
    }

    /* ── STEP 5: REVIEW POSTING PROCESS (STEP-BY-STEP SIMULATION) ── */
    function renderStep5_PostGoogle(isHi) {
        var reviewText = isHi
            ? "Had a wonderful experience at Cafe Bella! Priya took great care of us with super friendly service, and the Hazelnut Cold Brew was top quality. Highly recommended! ⭐⭐⭐⭐⭐"
            : "Had a wonderful experience at Cafe Bella! Priya took great care of us with super friendly service, and the Hazelnut Cold Brew was top quality. Highly recommended! ⭐⭐⭐⭐⭐";

        var html = '<div class="rf-anim-fade-up" style="padding: 0.85rem 0.8rem; position: relative;">';

        // Step Stage Notification Banner
        html += '<div id="rfPostProcessBanner" style="background: var(--rx-deep-blue); color: var(--rx-white); font-size: 0.72rem; font-weight: 700; padding: 0.45rem 0.75rem; border-radius: 9px; display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; margin-bottom: 0.65rem; box-shadow: 0 4px 12px rgba(20,83,45,0.25); transition: all 0.3s ease;">';
        html += '  <span id="rfBannerText" style="display: flex; align-items: center; gap: 0.4rem;"><i class="fa-solid fa-hand-pointer" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? '1. Tap to Copy Review...' : '1. Tapping Copy &amp; Post...') + '</span>';
        html += '  <span id="rfBannerStep" style="background: rgba(255,255,255,0.2); font-size: 0.62rem; padding: 0.1rem 0.45rem; border-radius: 999px;">Step 1/3</span>';
        html += '</div>';

        // Dynamic Posting View Area
        html += '<div id="rfPostingDynamicView"></div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        var dynView = document.getElementById('rfPostingDynamicView');
        if (!dynView) return;

        // Stage 1: Card with simulated Tap Hand
        var stage1Html = '<div style="background: var(--rx-cloud-white); border: 2px solid var(--rx-deep-blue); border-radius: 14px; padding: 0.85rem 0.85rem; box-shadow: 0 4px 16px rgba(52,168,83,0.15); text-align: left; position: relative;">';
        stage1Html += '  <div style="font-size: 0.65rem; font-weight: 800; color: var(--rx-deep-blue); margin-bottom: 0.25rem;">SELECTED 5-STAR REVIEW DRAFT</div>';
        stage1Html += '  <p style="font-size: 0.72rem; color: var(--rx-navy); line-height: 1.4; margin: 0 0 0.65rem;">' + reviewText + '</p>';
        stage1Html += '  <div id="rfCopyBtnSim" style="background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%); color: var(--rx-white); font-size: 0.76rem; font-weight: 800; padding: 0.65rem 0.95rem; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 0.4rem; box-shadow: 0 3px 10px rgba(52,168,83,0.3); transition: transform 0.15s ease;">';
        stage1Html += '    <i class="fa-solid fa-copy"></i> ' + (isHi ? 'Copy &amp; Post to Google Maps →' : 'Copy &amp; Post to Google Maps →');
        stage1Html += '  </div>';
        stage1Html += '  <div id="rfTapFinger" style="position: absolute; bottom: 8px; right: 28px; font-size: 1.6rem; color: var(--rx-navy); filter: drop-shadow(0 2px 5px rgba(0,0,0,0.3)); transform: translateY(0); transition: all 0.3s ease;"><i class="fa-solid fa-hand-pointer"></i></div>';
        stage1Html += '</div>';
        dynView.innerHTML = stage1Html;

        // Trigger Tap Click
        addTimer(function() {
            var finger = document.getElementById('rfTapFinger');
            var btn = document.getElementById('rfCopyBtnSim');
            if (finger) finger.style.transform = 'scale(0.85) translateY(4px)';
            if (btn) btn.style.transform = 'scale(0.96)';

            var bText = document.getElementById('rfBannerText');
            var bStep = document.getElementById('rfBannerStep');
            if (bText) bText.innerHTML = '<i class="fa-solid fa-clipboard-check" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? '2. Copied! Opening Google Maps...' : '2. Copied! Launching Google Maps...');
            if (bStep) bStep.textContent = 'Step 2/3';
        }, 700);

        // Stage 2: Transition to Google Maps In-App Review Dialog
        addTimer(function() {
            var stage2Html = '<div class="rf-anim-fade-up" style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 0.95rem 0.85rem; box-shadow: 0 10px 30px rgba(0,0,0,0.12); text-align: left;">';
            
            // Google Maps Header
            stage2Html += '  <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--rx-cloud-white); padding-bottom: 0.45rem; margin-bottom: 0.65rem;">';
            stage2Html += '    <div style="display: flex; align-items: center; gap: 0.4rem;">';
            stage2Html += '      <i class="fa-brands fa-google" style="color: var(--rx-deep-blue); font-size: 1.05rem;"></i>';
            stage2Html += '      <span style="font-size: 0.76rem; font-weight: 800; color: var(--rx-navy);">Cafe Bella &amp; Bakery</span>';
            stage2Html += '    </div>';
            stage2Html += '    <span style="font-size: 0.62rem; color: var(--rx-text-secondary);">Google Maps</span>';
            stage2Html += '  </div>';

            // User Avatar
            stage2Html += '  <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.55rem;">';
            stage2Html += '    <div style="width: 24px; height: 24px; border-radius: 50%; background: var(--rx-steel-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-size: 0.68rem; font-weight: 800;">A</div>';
            stage2Html += '    <div>';
            stage2Html += '      <div style="font-size: 0.72rem; font-weight: 700; color: var(--rx-navy);">Ananya S.</div>';
            stage2Html += '      <div style="font-size: 0.6rem; color: var(--rx-text-secondary);">Posting publicly on Google</div>';
            stage2Html += '    </div>';
            stage2Html += '  </div>';

            // 5 Gold Stars
            stage2Html += '  <div style="display: flex; gap: 0.25rem; margin-bottom: 0.55rem;">';
            for (var k = 0; k < 5; k++) {
                stage2Html += '<i class="fa-solid fa-star" style="color: #FBBC05; font-size: 1.15rem;"></i>';
            }
            stage2Html += '  </div>';

            // Pasted review textarea
            stage2Html += '  <div id="rfPastedBox" style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-deep-blue); border-radius: 9px; padding: 0.55rem 0.7rem; font-size: 0.68rem; color: var(--rx-navy); line-height: 1.4; margin-bottom: 0.65rem; box-shadow: 0 0 0 2px rgba(52,168,83,0.2);">';
            stage2Html += reviewText;
            stage2Html += '  </div>';

            // Google Post Button
            stage2Html += '  <div id="rfGoogleActionBtn" style="background: var(--rx-deep-blue); color: var(--rx-white); font-size: 0.74rem; font-weight: 800; text-align: center; padding: 0.6rem 0.95rem; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.35rem; box-shadow: 0 3px 10px rgba(26,115,232,0.3); transition: all 0.2s ease;">';
            stage2Html += '    <i class="fa-solid fa-paper-plane"></i> ' + (isHi ? 'Post Publicly' : 'Post to Google Maps');
            stage2Html += '  </div>';

            stage2Html += '</div>';

            dynView.innerHTML = stage2Html;

            var bText2 = document.getElementById('rfBannerText');
            var bStep2 = document.getElementById('rfBannerStep');
            if (bText2) bText2.innerHTML = '<i class="fa-solid fa-paper-plane" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? '3. 1-Click Post Par Click Karein...' : '3. Submitting to Google Maps...');
            if (bStep2) bStep2.textContent = 'Step 3/3';
        }, 1400);

        // Stage 3: Click Post Button -> Spinner
        addTimer(function() {
            var gBtn = document.getElementById('rfGoogleActionBtn');
            if (gBtn) {
                gBtn.style.background = '#1557B0';
                gBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Publishing...';
            }
        }, 2500);

        // Stage 4: Verified Confirmation Banner
        addTimer(function() {
            var gBtn = document.getElementById('rfGoogleActionBtn');
            if (gBtn) {
                gBtn.style.background = '#16A34A';
                gBtn.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + (isHi ? 'Review Posted!' : 'Review Published!');
            }

            var bText3 = document.getElementById('rfBannerText');
            var bStep3 = document.getElementById('rfBannerStep');
            var pBanner = document.getElementById('rfPostProcessBanner');
            if (pBanner) pBanner.style.background = '#15803D';
            if (bText3) bText3.innerHTML = '<i class="fa-solid fa-circle-check" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? 'Google Maps Par Live Ho Gaya!' : 'Live on Google Maps Profile!');
            if (bStep3) bStep3.textContent = 'DONE ✓';
        }, 3400);
    }

    /* ── STEP 6: REAL-TIME DASHBOARD TELEMETRY & FEED SYNC ── */
    function renderStep6_Dashboard(isHi) {
        var html = '<div class="rf-anim-fade-up" style="padding: 0.85rem 0.8rem;">';

        // Console Header
        html += '<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--rx-ice-blue); padding-bottom: 0.45rem; margin-bottom: 0.65rem;">';
        html += '  <div style="display: flex; align-items: center; gap: 0.35rem;">';
        html += '    <div style="width: 22px; height: 22px; border-radius: 6px; background: var(--rx-deep-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-size: 0.7rem;"><i class="fa-solid fa-chart-pie"></i></div>';
        html += '    <span style="font-size: 0.78rem; font-weight: 800; color: var(--rx-navy);">Reviqx AI Console</span>';
        html += '  </div>';
        html += '  <span id="rfLiveBadge" style="background: var(--rx-ice-blue); color: var(--rx-deep-blue); font-size: 0.6rem; font-weight: 800; padding: 0.12rem 0.45rem; border-radius: 999px;"><i class="fa-solid fa-circle" style="font-size: 0.45rem; color: var(--rx-deep-blue);"></i> LIVE STREAM</span>';
        html += '</div>';

        // Live Scan Detection Toast
        html += '<div id="rfDashToast" style="background: var(--rx-navy); color: var(--rx-white); font-size: 0.68rem; font-weight: 700; padding: 0.45rem 0.7rem; border-radius: 9px; display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; margin-bottom: 0.65rem; opacity: 0; transform: translateY(-8px); transition: all 0.35s ease; box-shadow: 0 4px 14px rgba(15,23,42,0.25);">';
        html += '  <span style="display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-bolt" style="color: var(--rx-deep-blue);"></i> ' + (isHi ? 'Naya Scan: Table 4 NFC Standee!' : 'Live Event: Table 4 NFC Standee Scan!') + '</span>';
        html += '  <span style="color: var(--rx-deep-blue); font-size: 0.58rem;">1s ago</span>';
        html += '</div>';

        // Telemetry Metrics Grid
        html += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem; margin-bottom: 0.65rem;">';
        
        html += '  <div id="rfReviewMetricCard" style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 11px; padding: 0.55rem 0.65rem; transition: all 0.3s ease;">';
        html += '    <div style="font-size: 0.6rem; font-weight: 700; color: var(--rx-text-secondary); text-transform: uppercase;">Total Reviews</div>';
        html += '    <div id="rfReviewCount" style="font-size: 1.2rem; font-weight: 900; color: var(--rx-navy); margin: 0.1rem 0;">145</div>';
        html += '    <div id="rfReviewGrowth" style="font-size: 0.6rem; color: var(--rx-deep-blue); font-weight: 700;"><i class="fa-solid fa-arrow-trend-up"></i> +38% this month</div>';
        html += '  </div>';

        html += '  <div style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 11px; padding: 0.55rem 0.65rem;">';
        html += '    <div style="font-size: 0.6rem; font-weight: 700; color: var(--rx-text-secondary); text-transform: uppercase;">Rating Health</div>';
        html += '    <div style="font-size: 1.2rem; font-weight: 900; color: var(--rx-navy); margin: 0.1rem 0;">4.9 <i class="fa-solid fa-star" style="color: #FBBC05; font-size: 0.85rem;"></i></div>';
        html += '    <div style="font-size: 0.6rem; color: var(--rx-text-secondary);">99% 5-Star Share</div>';
        html += '  </div>';

        html += '</div>';

        // Live Feed Incoming Review Card
        html += '<div id="rfFeedCard" style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 12px; padding: 0.65rem 0.75rem; text-align: left; transition: all 0.35s ease;">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">';
        html += '    <span id="rfFeedTag" style="font-size: 0.65rem; font-weight: 800; color: var(--rx-text-secondary);">LAST REVIEW (2h ago)</span>';
        html += '    <span id="rfFeedStatus" style="font-size: 0.6rem; color: var(--rx-deep-blue);">Synced</span>';
        html += '  </div>';
        html += '  <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.2rem;">';
        html += '    <span id="rfFeedAuthor" style="font-size: 0.72rem; font-weight: 700; color: var(--rx-navy);">Rohan M.</span>';
        html += '    <span id="rfFeedStars" style="font-size: 0.65rem; color: #FBBC05;">⭐⭐⭐⭐⭐</span>';
        html += '    <span id="rfFeedOrigin" style="background: var(--rx-cloud-white); color: var(--rx-deep-blue); font-size: 0.58rem; font-weight: 700; padding: 0.08rem 0.35rem; border-radius: 4px;">Counter QR</span>';
        html += '  </div>';
        html += '  <p id="rfFeedSnippet" style="font-size: 0.66rem; color: var(--rx-deep-blue); margin: 0 0 0.35rem; line-height: 1.35;">"Great coffee and very quick checkout service."</p>';
        html += '  <div id="rfAutopilotTrigger" style="font-size: 0.6rem; font-weight: 800; color: var(--rx-deep-blue); background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 6px; padding: 0.25rem 0.5rem; display: none; align-items: center; gap: 0.35rem;">';
        html += '    <i class="fa-solid fa-robot"></i> ' + (isHi ? 'AI Autopilot Triggered: Generating Auto-Reply...' : 'AI Autopilot Triggered: Drafting Auto-Reply...');
        html += '  </div>';
        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        // Trigger Live Event Popup at 800ms
        addTimer(function() {
            var toast = document.getElementById('rfDashToast');
            if (toast) {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';
            }
        }, 800);

        // Increment Reviews count from 145 -> 146 (+1 NEW) at 1600ms
        addTimer(function() {
            var card = document.getElementById('rfReviewMetricCard');
            var count = document.getElementById('rfReviewCount');
            if (card) {
                card.style.background = '#F0FDF4';
                card.style.borderColor = '#34A853';
                card.style.boxShadow = '0 4px 14px rgba(52,168,83,0.15)';
            }
            if (count) {
                count.innerHTML = '146 <span style="font-size: 0.65rem; color: var(--rx-deep-blue); font-weight: 900; background: var(--rx-ice-blue); padding: 0.1rem 0.4rem; border-radius: 999px;">+1 NEW</span>';
            }
        }, 1600);

        // Update Live Feed Item to Ananya's verified review at 2400ms
        addTimer(function() {
            var feedCard = document.getElementById('rfFeedCard');
            var feedTag = document.getElementById('rfFeedTag');
            var feedStatus = document.getElementById('rfFeedStatus');
            var feedAuthor = document.getElementById('rfFeedAuthor');
            var feedOrigin = document.getElementById('rfFeedOrigin');
            var feedSnippet = document.getElementById('rfFeedSnippet');
            var autoTrig = document.getElementById('rfAutopilotTrigger');

            if (feedCard) {
                feedCard.style.borderColor = '#34A853';
                feedCard.style.boxShadow = '0 4px 16px rgba(52,168,83,0.12)';
            }
            if (feedTag) {
                feedTag.style.color = '#15803D';
                feedTag.textContent = 'NEW VERIFIED REVIEW (Just now)';
            }
            if (feedStatus) {
                feedStatus.innerHTML = '<span style="color:var(--rx-deep-blue); font-weight:800;">✓ Synced</span>';
            }
            if (feedAuthor) feedAuthor.textContent = 'Ananya S.';
            if (feedOrigin) feedOrigin.textContent = 'Table #4 NFC';
            if (feedSnippet) feedSnippet.textContent = '"Priya took great care of us with super friendly service, and the Hazelnut Cold Brew was top quality..."';
            if (autoTrig) autoTrig.style.display = 'flex';
        }, 2400);
    }

    /* ── STEP 7: AI AUTOPILOT REVIEW REPLY (LIVE WRITTEN ANIMATION) ── */
    function renderStep7_AutopilotReply(isHi) {
        var fullReply = isHi
            ? "Thank you so much, Ananya! Hum khush hain ki aapko Hazelnut Cold Brew pasand aaya aur Priya ne aapko acchi service di. Cafe Bella par aapka fir se intezar rahega! ☕✨"
            : "Thank you so much, Ananya! We are delighted you loved our Hazelnut Cold Brew and that Priya made your visit special. Looking forward to welcoming you back to Cafe Bella soon! ☕✨";

        var html = '<div class="rf-anim-fade-up" style="padding: 0.85rem 0.8rem;">';

        // Autopilot Header
        html += '<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--rx-ice-blue); padding-bottom: 0.45rem; margin-bottom: 0.65rem;">';
        html += '  <div style="display: flex; align-items: center; gap: 0.35rem;">';
        html += '    <div style="width: 22px; height: 22px; border-radius: 6px; background: var(--rx-deep-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-size: 0.7rem;"><i class="fa-solid fa-robot"></i></div>';
        html += '    <span style="font-size: 0.78rem; font-weight: 800; color: var(--rx-navy);">24/7 AI Review Autopilot</span>';
        html += '  </div>';
        html += '  <span id="rfAutopilotBadge" style="background: #FEF3C7; color: #B45309; font-size: 0.6rem; font-weight: 800; padding: 0.12rem 0.45rem; border-radius: 999px;"><i class="fa-solid fa-spinner fa-spin"></i> ' + (isHi ? 'Analyzing...' : 'Analyzing...') + '</span>';
        html += '</div>';

        // Incoming Review Card
        html += '<div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 11px; padding: 0.55rem 0.7rem; margin-bottom: 0.65rem; text-align: left;">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.15rem;">';
        html += '    <span style="font-size: 0.7rem; font-weight: 700; color: var(--rx-navy);">Ananya S. <span style="color:#FBBC05;">⭐⭐⭐⭐⭐</span></span>';
        html += '    <span style="font-size: 0.6rem; color: var(--rx-deep-blue);">1 min ago</span>';
        html += '  </div>';
        html += '  <div style="font-size: 0.66rem; color: var(--rx-deep-blue); line-height: 1.35;">"Priya took great care of us with super friendly service, and the Hazelnut Cold Brew was top quality!"</div>';
        html += '</div>';

        // AI Autopilot Generating Response Box (Live Typing Animation!)
        html += '<div id="rfReplyCard" style="background: var(--rx-white); border: 1.5px solid var(--rx-deep-blue); border-radius: 12px; padding: 0.65rem 0.75rem; box-shadow: 0 4px 14px rgba(52,168,83,0.1); text-align: left; transition: all 0.3s ease;">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">';
        html += '    <span style="font-size: 0.68rem; font-weight: 800; color: var(--rx-deep-blue); display: flex; align-items: center; gap: 0.3rem;"><i class="fa-solid fa-sparkles" style="color: var(--rx-deep-blue);"></i> Response from Cafe Bella (Owner)</span>';
        html += '    <span id="rfReplyStatusPill" style="background: var(--rx-ice-blue); color: var(--rx-deep-blue); font-size: 0.58rem; font-weight: 800; padding: 0.08rem 0.4rem; border-radius: 999px;">AI DRAFTING</span>';
        html += '  </div>';
        html += '  <p id="rfReplyText" class="rf-typing-caret" style="font-size: 0.68rem; color: var(--rx-navy); line-height: 1.4; margin: 0 0 0.4rem; min-height: 44px;"></p>';
        html += '  <div id="rfReplyFooter" style="font-size: 0.62rem; color: var(--rx-text-secondary); font-weight: 700; display: flex; align-items: center; gap: 0.3rem; border-top: 1px solid var(--rx-cloud-white); padding-top: 0.35rem;">';
        html += '    <i class="fa-solid fa-bolt" style="color: var(--rx-deep-blue);"></i> <span id="rfReplyFooterText">' + (isHi ? 'Personalized reply ready kiya ja raha hai...' : 'AI synthesizing tone & context...') + '</span>';
        html += '  </div>';
        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;

        // Start live typewriter on reply at 400ms
        addTimer(function() {
            var apBadge = document.getElementById('rfAutopilotBadge');
            if (apBadge) {
                apBadge.style.background = '#E0F2FE';
                apBadge.style.color = '#0369A1';
                apBadge.innerHTML = '<i class="fa-solid fa-pen-nib"></i> ' + (isHi ? 'Writing...' : 'Writing Response...');
            }

            typeWriter('rfReplyText', fullReply, 12, function() {
                var rText = document.getElementById('rfReplyText');
                if (rText) rText.classList.remove('rf-typing-caret');

                var rBadge = document.getElementById('rfAutopilotBadge');
                if (rBadge) {
                    rBadge.style.background = '#DCFCE7';
                    rBadge.style.color = '#15803D';
                    rBadge.innerHTML = '<i class="fa-solid fa-check"></i> ' + (isHi ? 'Auto-Published' : 'Auto-Published');
                }

                var pill = document.getElementById('rfReplyStatusPill');
                if (pill) {
                    pill.style.background = '#15803D';
                    pill.style.color = '#FFFFFF';
                    pill.textContent = '✓ REPLIED ON GOOGLE';
                }

                var footerText = document.getElementById('rfReplyFooterText');
                if (footerText) {
                    footerText.innerHTML = '<strong style="color: var(--rx-deep-blue);">' + (isHi ? 'Google Business Profile par 38s mein live ho gaya!' : 'Published to Google Business Profile in 38s') + '</strong>';
                }
            });
        }, 400);
    }

    /* ── STEP 8: TOP 3 LOCAL GOOGLE RANKING & CALLS ── */
    function renderStep8_GooglePack(isHi) {
        var html = '<div class="rf-anim-fade-up" style="padding: 0.95rem 0.85rem;">';

        // Google Local 3-Pack Header
        html += '<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--rx-ice-blue); padding-bottom: 0.55rem; margin-bottom: 0.75rem;">';
        html += '  <div style="display: flex; align-items: center; gap: 0.4rem;">';
        html += '    <i class="fa-brands fa-google" style="color: var(--rx-deep-blue); font-size: 1rem;"></i>';
        html += '    <span style="font-size: 0.78rem; font-weight: 800; color: var(--rx-navy);">Google Maps 3-Pack Rank</span>';
        html += '  </div>';
        html += '  <span style="background: #FEF3C7; color: #B45309; font-size: 0.62rem; font-weight: 800; padding: 0.12rem 0.45rem; border-radius: 999px;">🏆 RANK #1</span>';
        html += '</div>';

        // Simulated Local 3-Pack Listings
        html += '<div style="background: var(--rx-white); border: 1.5px solid var(--rx-deep-blue); border-radius: 11px; padding: 0.6rem 0.7rem; margin-bottom: 0.45rem; text-align: left; box-shadow: 0 4px 12px rgba(52,168,83,0.1);">';
        html += '  <div style="display: flex; align-items: center; justify-content: space-between;">';
        html += '    <span style="font-size: 0.75rem; font-weight: 800; color: var(--rx-navy);">#1 Cafe Bella &amp; Bakery</span>';
        html += '    <span style="background: var(--rx-deep-blue); color: var(--rx-white); font-size: 0.6rem; font-weight: 800; padding: 0.08rem 0.35rem; border-radius: 4px;">TOP RESULT</span>';
        html += '  </div>';
        html += '  <div style="font-size: 0.66rem; color: #FBBC05; margin: 2px 0;">4.9 ★★★★★ <span style="color: var(--rx-text-secondary);">(146 reviews)</span></div>';
        html += '  <div style="font-size: 0.62rem; color: var(--rx-deep-blue); font-weight: 700;">Open Now • Bakery &amp; Cafe • MG Road</div>';
        html += '</div>';

        html += '<div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 9px; padding: 0.45rem 0.7rem; margin-bottom: 0.75rem; text-align: left; opacity: 0.65;">';
        html += '  <div style="font-size: 0.72rem; font-weight: 700; color: var(--rx-deep-blue);">#2 City Corner Cafe</div>';
        html += '  <div style="font-size: 0.63rem; color: var(--rx-text-secondary);">4.1 ★★★★☆ (82 reviews)</div>';
        html += '</div>';

        // Verified Growth Metric Cards
        html += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">';
        
        html += '  <div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 10px; padding: 0.55rem 0.45rem; text-align: center;">';
        html += '    <div style="font-size: 1.1rem; font-weight: 900; color: var(--rx-deep-blue);">+42%</div>';
        html += '    <div style="font-size: 0.62rem; font-weight: 700; color: var(--rx-deep-blue);">More Phone Calls</div>';
        html += '  </div>';

        html += '  <div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 10px; padding: 0.55rem 0.45rem; text-align: center;">';
        html += '    <div style="font-size: 1.1rem; font-weight: 900; color: var(--rx-deep-blue);">+58%</div>';
        html += '    <div style="font-size: 0.62rem; font-weight: 700; color: var(--rx-deep-blue);">Walk-in Directions</div>';
        html += '  </div>';

        html += '</div>';

        html += '</div>';
        screenAreaEl.innerHTML = html;
    }

    /* ---------- STEP SWITCHING FUNCTION ---------- */
    function goToStep(s) {
        if (s < 1) s = TOTAL_STEPS;
        if (s > TOTAL_STEPS) s = 1;
        currentStep = s;
        elapsed = 0;

        if (stepListEl) {
            var cards = stepListEl.querySelectorAll('.rf-step-card');
            cards.forEach(function(card) {
                var cNum = parseInt(card.getAttribute('data-step'), 10);
                if (cNum === currentStep) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });
        }

        updateProgressBars();
        renderScreen();
    }

    /* ---------- RENDER HEADERS ON LANGUAGE CHANGE ---------- */
    function renderHeaders() {
        var d = DICTIONARY[currentLang];
        if (badgeTextEl) badgeTextEl.textContent = d.badge;
        if (mainTitleEl) mainTitleEl.innerHTML = d.title;
        if (mainSubEl) mainSubEl.textContent = d.sub;
    }

    /* ---------- EVENT LISTENERS ---------- */
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            goToStep(currentStep - 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            goToStep(currentStep + 1);
        });
    }

    if (playPauseBtn) {
        playPauseBtn.addEventListener('click', function() {
            isPaused = !isPaused;
            if (pauseIcon && playIcon) {
                if (isPaused) {
                    pauseIcon.style.display = 'none';
                    playIcon.style.display = 'inline-block';
                } else {
                    pauseIcon.style.display = 'inline-block';
                    playIcon.style.display = 'none';
                }
            }
        });
    }

    if (langEnBtn) {
        langEnBtn.addEventListener('click', function() {
            if (currentLang === 'en') return;
            currentLang = 'en';
            langEnBtn.classList.add('active');
            if (langHiBtn) langHiBtn.classList.remove('active');
            renderHeaders();
            renderStepList();
            renderScreen();
        });
    }

    if (langHiBtn) {
        langHiBtn.addEventListener('click', function() {
            if (currentLang === 'hi') return;
            currentLang = 'hi';
            langHiBtn.classList.add('active');
            if (langEnBtn) langEnBtn.classList.remove('active');
            renderHeaders();
            renderStepList();
            renderScreen();
        });
    }

    var isVisible = true;
    if ('IntersectionObserver' in window) {
        var sectionEl = document.getElementById('how-it-works');
        if (sectionEl) {
            new IntersectionObserver(function(entries) {
                isVisible = entries[0].isIntersecting;
            }, { threshold: 0.15 }).observe(sectionEl);
        }
    }

    var loopInterval = setInterval(function() {
        if (isPaused || !isVisible) return;
        elapsed += TICK_MS;
        if (elapsed >= STEP_DURATION) {
            goToStep(currentStep < TOTAL_STEPS ? currentStep + 1 : 1);
        } else {
            updateProgressBars();
        }
    }, TICK_MS);

    window.addEventListener('beforeunload', function() {
        clearInterval(loopInterval);
        clearTimers();
    });

    /* ---------- INITIALIZATION ---------- */
    renderHeaders();
    renderStepList();
    renderProgressSegments();
    goToStep(1);

})();
</script>

<!-- ═══════ 3-STEP VISUAL ROADMAP ═══════ -->
<section class="roadmap-section">
    <div class="section-intro">
        <h2>How It Works In 3 Simple Steps</h2>
        <p>A friction-free mobile review flow that turns satisfied in-store visitors into published 5-star Google Business reviews on autopilot.</p>
    </div>

    <div class="steps-container">

        <!-- STEP 1 -->
        <div class="step-card">
            <div class="step-info">
                <div class="step-number-tag"><i class="fa-solid fa-qrcode"></i> Step 1: Scan &amp; Launch</div>
                <h3>Customer Scans Your Google Business Review QR</h3>
                <p>Display your designer <strong>Google Business Review QR</strong> standee on dining tables, checkout counters, reception desks, or invoices. The customer points their phone camera — no app download or sign-up needed.</p>
                <ul class="step-bullets">
                    <li><i class="fa-solid fa-circle-check"></i> Instant browser launch in under 1 second on both iOS and Android</li>
                    <li><i class="fa-solid fa-circle-check"></i> Tailored with your business branding, logo, and friendly custom greeting</li>
                    <li><i class="fa-solid fa-circle-check"></i> Supports 24+ languages with instant language selection for international and regional patrons</li>
                </ul>
            </div>
            <div class="step-preview">
                <div class="phone-mockup">
                    <div class="mockup-header">
                        <div class="mockup-avatar"><i class="fa-solid fa-store"></i></div>
                        <div>
                            <div class="mockup-biz-name">Your Google Business Profile</div>
                            <div class="mockup-biz-sub">Google Maps Verified Listing</div>
                        </div>
                    </div>
                    <div style="text-align: center; padding: 0.5rem 0;">
                        <p style="font-size: 0.9rem; font-weight: 700; color: var(--rx-navy); margin-bottom: 0.25rem;">How was your visit today?</p>
                        <span style="font-size: 0.75rem; color: var(--rx-text-secondary);">Tap stars to share feedback</span>
                        <div class="mockup-stars">
                            <span class="mockup-star active">★</span>
                            <span class="mockup-star active">★</span>
                            <span class="mockup-star active">★</span>
                            <span class="mockup-star active">★</span>
                            <span class="mockup-star active">★</span>
                        </div>
                    </div>
                    <div class="mockup-btn" style="background:var(--rx-cloud-white); color:var(--rx-deep-blue); box-shadow:none;">
                        <i class="fa-solid fa-hand-pointer"></i> Customer taps 5 Stars
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 2 -->
        <div class="step-card reverse">
            <div class="step-info">
                <div class="step-number-tag"><i class="fa-solid fa-wand-magic-sparkles"></i> Step 2: AI Magic Reviews</div>
                <h3>AI-Powered Review Generation &amp; Smart Filter</h3>
                <p><strong>Reviqx AI</strong> instantly solves customer writer's block while shielding your business reputation:</p>
                <ul class="step-bullets">
                    <li><i class="fa-solid fa-circle-check"></i> <strong>Happy Customers (4–5 Stars):</strong> Given 3 personalized, human-like AI review options infused with your target SEO keywords (friendly staff, speedy service, signature products).</li>
                    <li><i class="fa-solid fa-circle-check"></i> <strong>Unhappy Customers (1–3 Stars):</strong> Safely guided to a private internal feedback form sent straight to you, solving grievances before a public negative review hits Google.</li>
                </ul>
            </div>
            <div class="step-preview">
                <div class="phone-mockup">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--rx-deep-blue); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                        <i class="fa-solid fa-sparkles"></i> AI Generated Review Suggestions:
                    </div>
                    <div class="mockup-draft-chip">
                        "Outstanding service and very polite staff! Everything was quick and high quality. Will definitely return! ⭐⭐⭐⭐⭐"
                    </div>
                    <div class="mockup-draft-chip" style="background:var(--rx-cloud-white); border-color:var(--rx-ice-blue); color:var(--rx-deep-blue);">
                        "Superb experience from start to finish. Clean atmosphere and very professional team. Highly recommend!"
                    </div>
                    <div class="mockup-shield-box" style="margin-top: 0.75rem;">
                        <i class="fa-solid fa-shield-halved" style="color:#D97706; margin-right: 0.35rem;"></i>
                        <strong>Private Feedback Shield:</strong> 1-3 star ratings stay private for your eyes only.
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 3 -->
        <div class="step-card">
            <div class="step-info">
                <div class="step-number-tag"><i class="fa-brands fa-google"></i> Step 3: Google Maps 1-Tap Post</div>
                <h3>1-Tap Copy &amp; Publish to Google My Business</h3>
                <p>The chosen review is automatically copied to the customer's phone clipboard. With one tap on "Continue to Google", Google Maps opens with 5 stars selected — the customer simply taps "Paste" and "Post"!</p>
                <ul class="step-bullets">
                    <li><i class="fa-solid fa-circle-check"></i> Automatically opens Google Maps on their logged-in Google account</li>
                    <li><i class="fa-solid fa-circle-check"></i> Injected service keywords boost your Google Business Profile local search rank</li>
                    <li><i class="fa-solid fa-circle-check"></i> Your monthly review velocity climbs, outranking competitors in the Google Maps 3-Pack</li>
                </ul>
            </div>
            <div class="step-preview">
                <div class="phone-mockup">
                    <div style="text-align: center; padding: 0.5rem 0 1rem;">
                        <div style="display: inline-flex; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 50%; background: var(--rx-cloud-white); color: var(--rx-deep-blue); font-size: 1.4rem; margin-bottom: 0.5rem;">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <div style="font-weight: 800; color: var(--rx-navy); font-size: 1.05rem;">Review Copied!</div>
                        <p style="font-size: 0.78rem; color: var(--rx-text-secondary); margin: 0.25rem 0 1rem;">Click below to open Google Maps and paste your review in 1 tap.</p>
                        <div class="mockup-btn" style="background:var(--rx-deep-blue); box-shadow: 0 4px 14px rgba(26, 115, 232, 0.3);">
                            <i class="fa-brands fa-google"></i> Continue to Google Reviews
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ═══════ TRADITIONAL VS REVIEWFLOW ═══════ -->
<section class="compare-section">
    <div class="section-intro">
        <h2>Normal QR Code vs Google Magic Review QR</h2>
        <p>Why standard Google QR codes fail to produce results, and how our <strong>Google Magic Review QR</strong> delivers 300%+ more reviews.</p>
    </div>

    <div class="compare-grid">
        <!-- Bad Way -->
        <div class="compare-card compare-bad">
            <h4><i class="fa-solid fa-circle-xmark"></i> Standard Google Review QR</h4>
            <ul class="compare-list">
                <li><i class="fa-solid fa-xmark"></i> Forces patrons to write reviews in an intimidating blank box (70%+ abandonment rate).</li>
                <li><i class="fa-solid fa-xmark"></i> Zero defense against unhappy guests posting instant 1-star ratings publicly.</li>
                <li><i class="fa-solid fa-xmark"></i> Short reviews lack the keywords required to climb Google Maps rankings.</li>
                <li><i class="fa-solid fa-xmark"></i> No scan tracking, copy metrics, or funnel conversion visibility.</li>
            </ul>
        </div>

        <!-- Good Way -->
        <div class="compare-card compare-good">
            <h4><i class="fa-solid fa-circle-check"></i> Reviqx AI – Magic Review QR</h4>
            <ul class="compare-list">
                <li><i class="fa-solid fa-check"></i> Instant, human-like AI written reviews eliminate writer's block in 10 seconds.</li>
                <li><i class="fa-solid fa-check"></i> Private sentiment filter routes 1-3 star feedback internally before Google sees it.</li>
                <li><i class="fa-solid fa-check"></i> Automatically embeds your target business services and location SEO keywords.</li>
                <li><i class="fa-solid fa-check"></i> Comprehensive dashboard tracks scans, AI generations, and clipboard copies.</li>
            </ul>
        </div>
    </div>
</section>



<!-- ═══════ CALL TO ACTION ═══════ -->
<section class="works-cta">
    <div class="works-cta-container">
        <h2>Ready to Skyrocket Your Google Business Reviews?</h2>
        <p>Deploy your <strong>Google Magic Review QR</strong> today with zero technical hassle and total review flow optimization.</p>
        <div class="cta-actions">
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="btn btn-primary btn-lg" style="box-shadow: 0 6px 20px rgba(52, 168, 83, 0.4);">
                Get QR
                <i class="fa-solid fa-arrow-right" style="margin-left: 8px;"></i>
            </a>
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/pricing/" class="btn btn-secondary btn-lg">
                View Pricing Plans
            </a>
        </div>
    </div>
</section>



<?php
include __DIR__ . '/footer.php';
?>
