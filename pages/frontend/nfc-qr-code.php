<?php
/**
 * nfc-qr-code.php
 * Dedicated Landing Page: AI-Powered NFC QR Code & Smart Acrylic Standee.
 * Explains how NFC tag stands and the AI Review QR work together,
 * highlights one-time purchase, universal plan compatibility, and
 * zero lock-in (continues working even without an active plan).
 */

$seo_title       = "AI-Powered NFC QR Code & Smart Standee | Reviqx AI";
$seo_description = "Tap or scan to 5-star Google reviews. Discover the Reviqx AI-Powered NFC QR Code standee. Buy once, use forever with any plan or even without an active subscription.";
$seo_keywords    = "AI-Powered NFC QR Code, Google review NFC standee, NFC review stand, tap to review Google, Reviqx AI NFC, smart NFC QR code, Google review standee";
$canonical_url   = "/ai-powered-nfc-qr-code/";

global $config, $db;
$waNumber = $db ? $db->getAppSetting('whatsapp_support_number', '') : '';
$waNumber = preg_replace('/[^0-9]/', '', $waNumber);

$schema_json = json_encode([
    "@context"        => "https://schema.org",
    "@type"           => "Product",
    "name"            => "AI-Powered NFC QR Code Smart Standee",
    "image"           => $config['app_url'] . "/uploads/img/icon.png",
    "description"     => "Ultra-durable physical acrylic NFC touch-to-review standee with integrated AI Review Flow QR code. One-time purchase, works with any plan or without an active plan.",
    "brand"           => [
        "@type" => "Brand",
        "name"  => "Reviqx AI"
    ],
    "offers"          => [
        "@type"         => "Offer",
        "priceCurrency" => "INR",
        "price"         => "999",
        "availability"  => "https://schema.org/InStock",
        "url"           => $config['app_url'] . "/ai-powered-nfc-qr-code/"
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

include __DIR__ . '/header.php';
?>

<style>
/* ── NFC PAGE STYLES ── */
.nfc-page-wrap {
    overflow-x: hidden;
}

/* ── Hero ── */
.nfc-hero {
    padding: 8.5rem 1.5rem 4rem;
    max-width: 1180px;
    margin: 0 auto;
    position: relative;
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    gap: 3.5rem;
    align-items: center;
}

.nfc-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.38rem 0.95rem;
    background: var(--rx-cloud-white);
    border: 1px solid var(--rx-ice-blue);
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
    color: var(--rx-deep-blue);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 1.25rem;
}

.nfc-hero h1 {
    font-size: 2.9rem;
    font-weight: 900;
    line-height: 1.14;
    letter-spacing: -0.035em;
    color: var(--gray-900);
    margin-bottom: 1.25rem;
}

.nfc-hero h1 span {
    background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 50%, var(--rx-steel-blue) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.nfc-hero-p {
    font-size: 1.05rem;
    color: var(--rx-deep-blue);
    line-height: 1.65;
    margin-bottom: 2rem;
    max-width: 580px;
}

.nfc-hero-cta-group {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 2.25rem;
}

.nfc-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
    color: var(--rx-white);
    font-weight: 800;
    font-size: 0.96rem;
    padding: 0.88rem 1.75rem;
    border-radius: 12px;
    text-decoration: none;
    box-shadow: 0 4px 16px rgba(22, 163, 74, 0.32);
    transition: all 0.22s ease;
}

.nfc-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(22, 163, 74, 0.42);
    color: var(--rx-white);
}

.nfc-btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    background: var(--rx-white);
    color: var(--gray-700);
    border: 1.5px solid var(--gray-300);
    font-weight: 700;
    font-size: 0.95rem;
    padding: 0.85rem 1.6rem;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.22s ease;
}

.nfc-btn-secondary:hover {
    background: var(--rx-cloud-white);
    border-color: var(--rx-deep-blue);
    color: var(--rx-deep-blue);
    transform: translateY(-2px);
}

.nfc-trust-micro {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
    font-size: 0.82rem;
    color: var(--rx-text-secondary);
    font-weight: 600;
}

.nfc-trust-micro span {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.nfc-trust-micro i {
    color: var(--rx-deep-blue);
    font-size: 0.9rem;
}

/* ── Hero Standee Illustration Box ── */
.nfc-standee-visual {
    background: linear-gradient(145deg, var(--rx-cloud-white) 0%, var(--rx-ice-blue) 100%);
    border: 2px solid var(--rx-ice-blue);
    border-radius: 24px;
    padding: 2.5rem 2rem;
    position: relative;
    box-shadow: 0 20px 48px rgba(22, 163, 74, 0.12);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.nfc-standee-card {
    background: var(--rx-white);
    border-radius: 18px;
    padding: 2rem 1.75rem;
    box-shadow: 0 16px 36px rgba(15, 23, 42, 0.12);
    border: 1.5px solid rgba(226, 232, 240, 0.9);
    width: 100%;
    max-width: 320px;
    position: relative;
    overflow: hidden;
}

.nfc-standee-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--rx-deep-blue), var(--rx-steel-blue), var(--rx-deep-blue));
}

.nfc-chip-badge {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--rx-cloud-white);
    border: 2px solid var(--rx-soft-blue);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    color: var(--rx-deep-blue);
    margin-bottom: 0.75rem;
    box-shadow: 0 0 0 6px rgba(34, 197, 94, 0.12);
    animation: pulseRing 2.4s infinite;
}

@keyframes pulseRing {
    0%, 100% { box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.15); }
    50% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0.28); }
}

.nfc-standee-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--gray-900);
    letter-spacing: -0.01em;
}

.nfc-standee-sub {
    font-size: 0.78rem;
    color: var(--rx-text-secondary);
    margin-top: 0.2rem;
    margin-bottom: 1.25rem;
}

.nfc-standee-qr-frame {
    background: var(--rx-cloud-white);
    border: 2px dashed var(--rx-ice-blue);
    border-radius: 12px;
    padding: 1.25rem;
    display: inline-block;
    margin-bottom: 1.25rem;
    position: relative;
}

.nfc-standee-qr-frame i {
    font-size: 6rem;
    color: var(--rx-navy);
}

.nfc-tap-action-pill {
    background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
    color: var(--rx-white);
    font-size: 0.76rem;
    font-weight: 800;
    padding: 0.45rem 1rem;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    box-shadow: 0 4px 12px rgba(22, 163, 74, 0.28);
}

/* ── Section: The 3 Golden Promises ── */
.nfc-promises-section {
    padding: 4.5rem 1.5rem;
    background: var(--rx-cloud-white);
    border-top: 1px solid var(--rx-ice-blue);
    border-bottom: 1px solid var(--rx-ice-blue);
}

.nfc-container {
    max-width: 1180px;
    margin: 0 auto;
}

.nfc-section-head {
    text-align: center;
    max-width: 720px;
    margin: 0 auto 3.5rem;
}

.nfc-section-head h2 {
    font-size: 2.25rem;
    font-weight: 900;
    letter-spacing: -0.03em;
    color: var(--gray-900);
    margin-bottom: 0.75rem;
}

.nfc-section-head p {
    font-size: 1rem;
    color: var(--rx-text-secondary);
    line-height: 1.6;
}

.nfc-promises-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.75rem;
}

.nfc-promise-card {
    background: var(--rx-white);
    border: 2px solid var(--rx-ice-blue);
    border-radius: 18px;
    padding: 2rem 1.75rem;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    transition: all 0.24s ease;
    display: flex;
    flex-direction: column;
}

.nfc-promise-card:hover {
    transform: translateY(-4px);
    border-color: var(--rx-soft-blue);
    box-shadow: 0 12px 28px rgba(34, 197, 94, 0.12);
}

.nfc-promise-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    margin-bottom: 1.25rem;
}

.nfc-promise-icon.green {
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    border: 1px solid var(--rx-ice-blue);
}

.nfc-promise-icon.blue {
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    border: 1px solid var(--rx-ice-blue);
}

.nfc-promise-icon.purple {
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    border: 1px solid var(--rx-ice-blue);
}

.nfc-promise-title {
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--gray-900);
    letter-spacing: -0.015em;
    margin-bottom: 0.65rem;
}

.nfc-promise-desc {
    font-size: 0.9rem;
    color: var(--rx-deep-blue);
    line-height: 1.6;
}

.nfc-promise-tag {
    margin-top: auto;
    padding-top: 1.25rem;
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--rx-deep-blue);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

/* ── Section: How Standee & AI Review QR Work Together ── */
.nfc-how-section {
    padding: 5.5rem 1.5rem;
    background: var(--rx-white);
}

.nfc-steps-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    position: relative;
}

.nfc-step-card {
    background: var(--rx-white);
    border: 1.5px solid var(--rx-ice-blue);
    border-radius: 16px;
    padding: 1.75rem 1.35rem;
    position: relative;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}

.nfc-step-num {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--rx-deep-blue);
    color: var(--rx-white);
    font-weight: 900;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
}

.nfc-step-title {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--gray-900);
    margin-bottom: 0.5rem;
    line-height: 1.3;
}

.nfc-step-desc {
    font-size: 0.86rem;
    color: var(--rx-text-secondary);
    line-height: 1.55;
}

/* ── Section: Hardware Specs ── */
.nfc-specs-section {
    padding: 5rem 1.5rem;
    background: linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
    border-top: 1px solid var(--rx-ice-blue);
}

.nfc-specs-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    align-items: center;
}

.nfc-spec-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 1.15rem;
}

.nfc-spec-item {
    display: flex;
    align-items: flex-start;
    gap: 0.85rem;
}

.nfc-spec-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--rx-cloud-white);
    border: 1px solid var(--rx-ice-blue);
    color: var(--rx-deep-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 0.1rem;
    font-size: 0.95rem;
}

.nfc-spec-text strong {
    display: block;
    font-size: 0.98rem;
    color: var(--gray-900);
    margin-bottom: 0.15rem;
}

.nfc-spec-text span {
    font-size: 0.86rem;
    color: var(--rx-text-secondary);
    line-height: 1.48;
}

/* ── Section: Order Box & Pricing ── */
.nfc-order-card {
    background: linear-gradient(135deg, var(--rx-navy) 0%, var(--rx-navy) 100%);
    border-radius: 24px;
    padding: 3.5rem 2.5rem;
    color: var(--rx-white);
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 48px rgba(6, 78, 59, 0.28);
    margin: 2rem 0;
}

.nfc-order-card::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(52, 211, 153, 0.15) 0%, transparent 65%);
    pointer-events: none;
}

.nfc-order-content {
    position: relative;
    z-index: 1;
    max-width: 680px;
    margin: 0 auto;
}

.nfc-order-price {
    display: flex;
    align-items: baseline;
    justify-content: center;
    gap: 0.4rem;
    margin: 1.5rem 0 0.75rem;
}

.nfc-order-price .curr {
    font-size: 1.85rem;
    font-weight: 700;
    color: var(--rx-soft-blue);
}

.nfc-order-price .amt {
    font-size: 3.8rem;
    font-weight: 900;
    letter-spacing: -0.04em;
    color: var(--rx-white);
}

.nfc-order-price .sub {
    font-size: 1rem;
    color: var(--rx-soft-blue);
    font-weight: 600;
}

.nfc-btn-order-wa {
    display: inline-flex;
    align-items: center;
    gap: 0.65rem;
    background: var(--rx-deep-blue);
    color: var(--rx-navy);
    font-weight: 800;
    font-size: 1.08rem;
    padding: 1rem 2.2rem;
    border-radius: 14px;
    text-decoration: none;
    box-shadow: 0 8px 24px rgba(37, 211, 102, 0.35);
    transition: all 0.22s ease;
    margin-top: 1.25rem;
}

.nfc-btn-order-wa:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 32px rgba(37, 211, 102, 0.5);
    background: var(--rx-steel-blue);
    color: var(--rx-navy);
}

/* ── FAQ Grid ── */
.nfc-faq-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.35rem;
    margin-top: 2.5rem;
}

.nfc-faq-item {
    background: var(--rx-cloud-white);
    border: 1px solid var(--rx-ice-blue);
    border-radius: 14px;
    padding: 1.25rem 1.45rem;
}

.nfc-faq-q {
    font-size: 0.98rem;
    font-weight: 800;
    color: var(--gray-900);
    margin-bottom: 0.45rem;
    display: flex;
    align-items: flex-start;
    gap: 0.45rem;
}

.nfc-faq-q i {
    color: var(--rx-deep-blue);
    margin-top: 0.2rem;
}

.nfc-faq-a {
    font-size: 0.88rem;
    color: var(--rx-deep-blue);
    line-height: 1.6;
    padding-left: 1.25rem;
}

/* ── Responsive ── */
@media (max-width: 960px) {
    .nfc-hero {
        grid-template-columns: 1fr;
        padding-top: 7rem;
        gap: 2.5rem;
        text-align: center;
    }
    .nfc-hero-p { margin-left: auto; margin-right: auto; }
    .nfc-hero-cta-group { justify-content: center; }
    .nfc-trust-micro { justify-content: center; }
    .nfc-promises-grid { grid-template-columns: 1fr; }
    .nfc-steps-grid { grid-template-columns: 1fr 1fr; }
    .nfc-specs-grid { grid-template-columns: 1fr; }
    .nfc-faq-grid { grid-template-columns: 1fr; }
}

@media (max-width: 640px) {
    .nfc-hero h1 { font-size: 2.2rem; }
    .nfc-steps-grid { grid-template-columns: 1fr; }
    .nfc-order-card { padding: 2.5rem 1.25rem; }
    .nfc-order-price .amt { font-size: 2.8rem; }
}
</style>

<div class="nfc-page-wrap">

    <!-- ═══════ HERO SECTION ═══════ -->
    <section class="nfc-hero">
        <div>
            <div class="nfc-badge-pill">
                <i class="fa-solid fa-nfc-symbol"></i> One-Time Hardware Purchase · Zero Lock-In
            </div>
            <h1>Tap, Scan &amp; Collect <span>5-Star Google Reviews</span> on Autopilot</h1>
            <p class="nfc-hero-p">
                Turn your in-store footfall into genuine 5-star Google Business ratings. Customers simply tap their phone or scan the high-resolution QR code on this crystal-clear acrylic standee to unlock Reviqx AI's smart review generator.
            </p>
            <div class="nfc-hero-cta-group">
                <a href="<?php echo !empty($waNumber) ? 'https://wa.me/' . htmlspecialchars($waNumber) . '?text=' . urlencode("Hi! I would like to order the AI-Powered NFC QR Code Standee for Reviqx AI.") : htmlspecialchars('mailto:support@reviqxai.com?subject=QR%20standee%20order', ENT_QUOTES, 'UTF-8'); ?>" <?php echo !empty($waNumber) ? 'target="_blank"' : ''; ?> class="nfc-btn-primary">
                    <i class="<?= !empty($waNumber) ? 'fa-brands fa-whatsapp' : 'fa-regular fa-envelope' ?>" style="font-size:1.15rem;"></i> <?= !empty($waNumber) ? 'Order NFC Standee' : 'Email about NFC Standee' ?>
                </a>
                <a href="#how-it-works" class="nfc-btn-secondary">
                    <i class="fa-solid fa-circle-play"></i> How It Works
                </a>
            </div>
            <div class="nfc-trust-micro">
                <span><i class="fa-solid fa-check"></i> Pay Once, Own Forever</span>
                <span><i class="fa-solid fa-check"></i> Works Without Subscription</span>
                <span><i class="fa-solid fa-check"></i> Free Express Delivery</span>
            </div>
        </div>

        <div class="nfc-standee-visual">
            <div class="nfc-standee-card">
                <div class="nfc-chip-badge">
                    <i class="fa-solid fa-tower-broadcast"></i>
                </div>
                <div class="nfc-standee-title">Reviqx AI Smart Standee</div>
                <div class="nfc-standee-sub">Tap phone on top or scan QR below</div>

                <div class="nfc-standee-qr-frame">
                    <i class="fa-solid fa-qrcode"></i>
                </div>

                <div>
                    <span class="nfc-tap-action-pill">
                        <i class="fa-solid fa-mobile-screen"></i> Instant NFC Touch &amp; Scan
                    </span>
                </div>
            </div>
            <div style="margin-top:1.25rem; font-size:0.78rem; color:var(--rx-deep-blue); font-weight:700;">
                <i class="fa-solid fa-shield-halved"></i> Commercial-Grade Shatterproof Acrylic
            </div>
        </div>
    </section>

    <!-- ═══════ THE 3 GOLDEN PROMISES ═══════ -->
    <section class="nfc-promises-section">
        <div class="nfc-container">
            <div class="nfc-section-head">
                <div class="nfc-badge-pill"><i class="fa-solid fa-gem"></i> Built For Business Owners</div>
                <h2>Zero Hardware Lock-In. Total Freedom.</h2>
                <p>We designed the Reviqx AI NFC Standee with customer-first principles. Transparent, permanent, and flexible.</p>
            </div>

            <div class="nfc-promises-grid">
                <!-- Promise 1 -->
                <div class="nfc-promise-card">
                    <div class="nfc-promise-icon green">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div class="nfc-promise-title">Purchase Just Once</div>
                    <div class="nfc-promise-desc">
                        Customers only need to purchase the physical NFC QR Code standee once. There are <strong>no mandatory monthly hardware subscriptions</strong>, no device rental charges, and no hidden maintenance fees. Once you buy it, it is 100% yours forever.
                    </div>
                    <div class="nfc-promise-tag">
                        <i class="fa-solid fa-circle-check"></i> One-Time Investment
                    </div>
                </div>

                <!-- Promise 2 -->
                <div class="nfc-promise-card">
                    <div class="nfc-promise-icon blue">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="nfc-promise-title">Works With Any Active Plan</div>
                    <div class="nfc-promise-desc">
                        Your NFC Standee works with monthly, quarterly and annual Pro billing and existing subscriptions. It routes customers to your smart review generator.
                    </div>
                    <div class="nfc-promise-tag">
                        <i class="fa-solid fa-circle-check"></i> Universal Compatibility
                    </div>
                </div>

                <!-- Promise 3 -->
                <div class="nfc-promise-card">
                    <div class="nfc-promise-icon purple">
                        <i class="fa-solid fa-infinity"></i>
                    </div>
                    <div class="nfc-promise-title">Keeps Working Without a Plan</div>
                    <div class="nfc-promise-desc">
                        Even if your subscription expires or you choose not to renew, <strong>your NFC Standee will never stop working</strong>. It automatically continues functioning as a direct high-speed bridge to your Google Business review page. Zero dead hardware, ever!
                    </div>
                    <div class="nfc-promise-tag">
                        <i class="fa-solid fa-circle-check"></i> Lifetime Physical Utility
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ HOW STANDEE & AI REVIEW QR WORK TOGETHER ═══════ -->
    <section class="nfc-how-section" id="how-it-works">
        <div class="nfc-container">
            <div class="nfc-section-head">
                <div class="nfc-badge-pill"><i class="fa-solid fa-microchip"></i> Hardware + AI Software</div>
                <h2>How the NFC Tag Stand &amp; AI Review QR Work Together</h2>
                <p>A flawless customer journey from the counter tap to your official 5-star Google review listing.</p>
            </div>

            <div class="nfc-steps-grid">
                <!-- Step 1 -->
                <div class="nfc-step-card">
                    <div class="nfc-step-num">1</div>
                    <div class="nfc-step-title">Customer Taps or Scans</div>
                    <div class="nfc-step-desc">
                        Placed on your checkout desk or dining table. The customer simply holds their phone against the NFC chip or scans the QR code with their camera. No apps to install.
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="nfc-step-card">
                    <div class="nfc-step-num">2</div>
                    <div class="nfc-step-title">AI Generates Authentic Drafts</div>
                    <div class="nfc-step-desc">
                        The customer is greeted by your branded Reviqx AI interface. They select their favorite service or experience, and our AI crafts a human-like, multi-language review in seconds.
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="nfc-step-card">
                    <div class="nfc-step-num">3</div>
                    <div class="nfc-step-title">Negative Shield Filters 1-3 Stars</div>
                    <div class="nfc-step-desc">
                        Unsatisfied customers (1–3 stars) are routed to a private resolution form directly to your management desk, protecting your public Google Business Profile score.
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="nfc-step-card">
                    <div class="nfc-step-num">4</div>
                    <div class="nfc-step-title">1-Tap Google Post &amp; Autopilot Reply</div>
                    <div class="nfc-step-desc">
                        Happy customers copy and paste their 5-star draft into Google with 1 click. If you're on a Pro plan, our system automatically replies on Google 24/7.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ HARDWARE SPECIFICATIONS ═══════ -->
    <section class="nfc-specs-section">
        <div class="nfc-container">
            <div class="nfc-specs-grid">
                <div>
                    <div class="nfc-badge-pill"><i class="fa-solid fa-shield"></i> Premium Craftsmanship</div>
                    <h2 style="font-size:2.2rem; font-weight:900; letter-spacing:-0.03em; color:var(--gray-900); margin-bottom:1rem;">
                        Engineered for Busy Counters &amp; Daily Traffic
                    </h2>
                    <p style="font-size:0.95rem; color:var(--rx-text-secondary); line-height:1.6; margin-bottom:2rem;">
                        Every standee is manufactured from premium cast acrylic, equipped with enterprise-grade NTAG chips with high magnetic permeability for lightning-fast reads through thick phone cases.
                    </p>

                    <ul class="nfc-spec-list">
                        <li class="nfc-spec-item">
                            <div class="nfc-spec-icon"><i class="fa-solid fa-microchip"></i></div>
                            <div class="nfc-spec-text">
                                <strong>High-Performance NTAG Chip</strong>
                                <span>Rated for 100,000+ reads. Instant trigger within 2–4 cm range on iOS and Android.</span>
                            </div>
                        </li>
                        <li class="nfc-spec-item">
                            <div class="nfc-spec-icon"><i class="fa-solid fa-droplet-slash"></i></div>
                            <div class="nfc-spec-text">
                                <strong>Water, Spill &amp; UV Resistant</strong>
                                <span>High-density acrylic with sealed internal circuitry. Spill-proof for cafes, bars &amp; salons.</span>
                            </div>
                        </li>
                        <li class="nfc-spec-item">
                            <div class="nfc-spec-icon"><i class="fa-solid fa-qrcode"></i></div>
                            <div class="nfc-spec-text">
                                <strong>High-Contrast Permanent QR Print</strong>
                                <span>Laser-sharp contrast ensures instant camera focus even in dim evening ambient lighting.</span>
                            </div>
                        </li>
                        <li class="nfc-spec-item">
                            <div class="nfc-spec-icon"><i class="fa-solid fa-arrows-spin"></i></div>
                            <div class="nfc-spec-text">
                                <strong>Reprogrammable Cloud Routing</strong>
                                <span>Your standee links to your cloud profile, meaning you can update review destinations anytime without changing hardware.</span>
                            </div>
                        </li>
                    </ul>
                </div>

                <div>
                    <!-- Order Card -->
                    <div class="nfc-order-card">
                        <div class="nfc-order-content">
                            <span style="background:rgba(255,255,255,0.2); padding:0.3rem 0.85rem; border-radius:999px; font-size:0.75rem; font-weight:800; text-transform:uppercase; letter-spacing:0.04em;">
                                Special Launch Pricing
                            </span>
                            <h3 style="font-size:2rem; font-weight:900; margin-top:1rem;">Physical Smart Standee</h3>
                            <p style="font-size:0.92rem; color:var(--rx-ice-blue); margin-top:0.35rem;">
                                Includes 1x Pre-Configured Acrylic NFC Standee + Free Doorstep Delivery
                            </p>

                            <div class="nfc-order-price">
                                <span class="curr">₹</span>
                                <span class="amt">999</span>
                                <span class="sub">/ unit · One-Time</span>
                            </div>

                            <div style="font-size:0.82rem; color:var(--rx-soft-blue); margin-bottom:1.5rem;">
                                <i class="fa-solid fa-truck-fast"></i> Ships within 24 hours · All India Delivery
                            </div>

                            <a href="<?php echo !empty($waNumber) ? 'https://wa.me/' . htmlspecialchars($waNumber) . '?text=' . urlencode("Hi! I would like to order the AI-Powered NFC QR Code Standee (₹999) for Reviqx AI. Please confirm availability and delivery details.") : htmlspecialchars('mailto:support@reviqxai.com?subject=QR%20standee%20order', ENT_QUOTES, 'UTF-8'); ?>" <?php echo !empty($waNumber) ? 'target="_blank"' : ''; ?> class="nfc-btn-order-wa">
                                <i class="<?= !empty($waNumber) ? 'fa-brands fa-whatsapp' : 'fa-regular fa-envelope' ?>" style="font-size:1.25rem;"></i> <?= !empty($waNumber) ? 'Order on WhatsApp' : 'Email about standee' ?>
                            </a>

                            <div style="margin-top:1.5rem; font-size:0.76rem; color:var(--rx-soft-blue);">
                                Compatible with any active plan or without any plan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ FREQUENTLY ASKED QUESTIONS ═══════ -->
    <section class="nfc-how-section">
        <div class="nfc-container">
            <div class="nfc-section-head">
                <div class="nfc-badge-pill"><i class="fa-solid fa-circle-question"></i> Clear Answers</div>
                <h2>Frequently Asked Questions</h2>
                <p>Everything you need to know about the AI-Powered NFC QR Code standee.</p>
            </div>

            <div class="nfc-faq-grid">
                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> Do I need an active subscription to use the standee?</div>
                    <div class="nfc-faq-a">No! You can use the NFC standee even without an active subscription. It will permanently point directly to your verified Google Business review page. When you activate a subscription, it automatically upgrades to the AI review drafting and negative shield experience.</div>
                </div>

                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> Do I have to pay recurring fees for the standee?</div>
                    <div class="nfc-faq-a">Absolutely not. The physical NFC standee is a one-time purchase. There are no monthly hardware fees, no device renewal charges, and no hidden costs.</div>
                </div>

                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> Which phones can tap the NFC standee?</div>
                    <div class="nfc-faq-a">Over 98% of modern smartphones in use today. All iPhones from iPhone 7 and above, and virtually all Android phones equipped with NFC support instant tap-to-review without downloading any app. For older devices, the high-contrast printed QR code works instantly with any smartphone camera.</div>
                </div>

                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> How does it work with different Reviqx AI plans?</div>
                    <div class="nfc-faq-a">Every Pro billing period includes the same features. Existing subscriptions keep their purchased features.</div>
                </div>

                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> Can I order multiple standees for different branches?</div>
                    <div class="nfc-faq-a">Yes! If you manage multiple tables, checkout counters, or regional branches, you can order multiple standees. Each standee can be linked to a specific location.</div>
                </div>

                <div class="nfc-faq-item">
                    <div class="nfc-faq-q"><i class="fa-solid fa-chevron-right"></i> How fast is shipping?</div>
                    <div class="nfc-faq-a">We dispatch standees within 24 business hours. Express doorstep delivery across India typically takes 3 to 5 business days, and full tracking details are sent directly to your WhatsApp.</div>
                </div>
            </div>
        </div>
    </section>

</div>

<?php
include __DIR__ . '/footer.php';
?>

