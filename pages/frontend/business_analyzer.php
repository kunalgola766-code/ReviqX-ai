<?php
/**
 * business_analyzer.php
 * Dedicated AI Business Analyzer Frontend Page for ReviewFlow AI.
 */

global $config;

$seo_title = "AI SEO Analyzer | Instant Google Business Profile SEO Audit & Health Score";
$seo_description = "Scan and optimize your Google Business Profile with our AI SEO Analyzer. Get instant health scores, audits, and automated local SEO recommendations.";
$seo_keywords = "AI SEO Analyzer, Google Business Profile Audit, GMB SEO Audit, Local SEO Score, Business Health Score, Google Maps Audit Tool";
$canonical_url = "/business-analyzer/";

$schema_json = json_encode([
    "@context" => "https://schema.org",
    "@type" => "BreadcrumbList",
    "itemListElement" => [
        ["@type" => "ListItem", "position" => 1, "name" => "Home", "item" => $config['app_url'] . "/"],
        ["@type" => "ListItem", "position" => 2, "name" => "AI SEO Analyzer", "item" => $config['app_url'] . "/business-analyzer/"]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

include __DIR__ . '/header.php';
?>

<style>
:root {
    --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue); --green-300: var(--rx-soft-blue);
    --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
    --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
    --amber-400: #FBBC05; --amber-500: #F59E0B;
    --red-500: #EA4335; --red-600: #DC2626;
    --blue-50: var(--rx-cloud-white); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
    --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
    --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue);
    --gray-800: var(--rx-navy); --gray-900: var(--rx-navy);
    --white: var(--rx-white);
    --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 4px 16px rgba(0,0,0,0.07);
    --shadow-lg: 0 12px 40px rgba(0,0,0,0.10); --shadow-xl: 0 20px 60px rgba(52,168,83,0.15);
    --shadow-glow: 0 0 0 1px rgba(52,168,83,0.15), 0 8px 32px rgba(52,168,83,0.18);
    --radius-sm: 10px; --radius-md: 14px; --radius-lg: 20px; --radius-xl: 28px; --radius-full: 999px;
    --transition: all 0.22s cubic-bezier(0.4,0,0.2,1);
    --font-heading: var(--rx-font-body);
    --font-body: var(--rx-font-body);
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: var(--font-body); background: var(--rx-white); color: var(--gray-900); line-height: 1.6; }

/* ── BUTTONS ── */
.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
    padding: 0.75rem 1.6rem; border-radius: var(--radius-sm); font-size: 0.9rem; font-weight: 700;
    text-decoration: none; cursor: pointer; transition: var(--transition); border: none;
    font-family: inherit; white-space: nowrap; letter-spacing: -0.01em;
}
.btn-primary { background: var(--green-gradient); color: var(--rx-white); box-shadow: 0 4px 14px rgba(52,168,83,0.25); }
.btn-primary:hover { box-shadow: 0 6px 20px rgba(52,168,83,0.4); transform: translateY(-2px); }
.btn-secondary { background: var(--rx-white); color: var(--gray-700); border: 1.5px solid var(--gray-200); box-shadow: var(--shadow-sm); }
.btn-secondary:hover { border-color: var(--green-300); color: var(--green-700); background: var(--green-50); }
.btn-lg { padding: 0.9rem 2rem; font-size: 0.95rem; border-radius: 14px; }
.btn-white { background: var(--rx-white); color: var(--green-700); box-shadow: 0 4px 20px rgba(0,0,0,0.10); font-weight: 800; }
.btn-white:hover { background: var(--green-50); transform: translateY(-2px); box-shadow: 0 8px 28px rgba(0,0,0,0.14); }
.btn-ghost-white { background: rgba(255,255,255,0.08); border: 1.5px solid rgba(255,255,255,0.28); color: var(--rx-white); backdrop-filter: blur(4px); }
.btn-ghost-white:hover { border-color: rgba(255,255,255,0.65); background: rgba(255,255,255,0.15); transform: translateY(-2px); }

/* ── SECTION HEADERS ── */
.section-header { text-align: center; max-width: 680px; margin: 0 auto 3rem; }
.section-badge {
    display: inline-flex; align-items: center; gap: 0.45rem;
    background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700);
    font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em;
    padding: 0.32rem 0.85rem; border-radius: var(--radius-full); margin-bottom: 1rem;
}
.section-badge-dot { width: 5px; height: 5px; background: var(--green-500); border-radius: 50%; animation: pulse-dot 2s ease-in-out infinite; }
@keyframes pulse-dot { 0%,100% { opacity: 0.5; transform: scale(0.85); } 50% { opacity: 1; transform: scale(1.15); } }
.section-header h2 { font-size: 2.2rem; font-weight: 800; letter-spacing: -0.03em; color: var(--gray-900); margin-bottom: 0.6rem; line-height: 1.15; }
.section-header h2 span { background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.section-header p { color: var(--gray-500); font-size: 0.95rem; line-height: 1.65; }

/* ── HERO ── */
.analyzer-hero {
    padding: 7rem 1.5rem 4rem; text-align: center; max-width: 850px; margin: 0 auto;
    position: relative; overflow: hidden;
}
.analyzer-hero::before {
    content: ''; position: absolute; top: -180px; left: 50%; transform: translateX(-50%);
    width: 800px; height: 500px;
    background: radial-gradient(ellipse at center, rgba(52,168,83,0.07) 0%, transparent 65%);
    z-index: 0; pointer-events: none;
}
.hero-inner { position: relative; z-index: 1; }
.hero-pill-badge {
    display: inline-flex; align-items: center; gap: 0.5rem;
    padding: 0.4rem 1rem; background: rgba(52,168,83,0.08);
    border: 1px solid rgba(52,168,83,0.2); border-radius: var(--radius-full);
    font-size: 0.72rem; font-weight: 800; color: var(--green-700);
    margin-bottom: 1.5rem; letter-spacing: 0.06em; text-transform: uppercase;
}
.hero-pill-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--green-500); box-shadow: 0 0 0 3px rgba(52,168,83,0.25); animation: pulse-dot 2s ease-in-out infinite; }
.analyzer-hero h1 { font-size: 3.2rem; font-weight: 900; line-height: 1.12; letter-spacing: -0.04em; color: var(--gray-900); margin-bottom: 1.25rem; }
.analyzer-hero h1 span { background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.analyzer-hero .hero-desc { font-size: 1.05rem; color: var(--gray-500); line-height: 1.7; margin-bottom: 2rem; max-width: 620px; margin-left: auto; margin-right: auto; }
.hero-actions { display: flex; align-items: center; justify-content: center; gap: 0.85rem; flex-wrap: wrap; }

/* ── PAGE SECTION ── */
.page-section { padding: 5rem 1.5rem; max-width: 1160px; margin: 0 auto; }

/* ── FEATURES GRID ── */
.features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.15rem; }
.feature-card {
    background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
    padding: 1.75rem; transition: var(--transition); position: relative; overflow: hidden;
}
.feature-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: var(--green-gradient); transform: scaleX(0); transform-origin: left;
    transition: transform 0.28s ease; border-radius: 3px 3px 0 0;
}
.feature-card:hover { border-color: var(--green-200); box-shadow: var(--shadow-md); transform: translateY(-3px); }
.feature-card:hover::before { transform: scaleX(1); }
.card-icon {
    width: 44px; height: 44px; border-radius: 12px;
    background: linear-gradient(135deg, rgba(52,168,83,0.1) 0%, rgba(52,168,83,0.02) 100%);
    border: 1px solid rgba(52,168,83,0.2); display: flex; align-items: center; justify-content: center;
    color: var(--green-600); margin-bottom: 1rem; transition: var(--transition);
}
.feature-card:hover .card-icon { transform: scale(1.08); }
.feature-card h3 { font-size: 1rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem; letter-spacing: -0.01em; }
.feature-card p { font-size: 0.83rem; color: var(--gray-500); line-height: 1.6; }

/* ── HEALTH SCORE DEMO ── */
.score-demo {
    background: linear-gradient(135deg, var(--rx-navy) 0%, var(--rx-navy) 100%); border-radius: 24px;
    padding: 3rem; color: var(--rx-white); display: grid; grid-template-columns: 1fr 1fr; gap: 2.5rem;
    align-items: center; box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}
.score-info h3 { font-size: 1.8rem; font-weight: 900; color: var(--rx-white); margin-bottom: 0.75rem; line-height: 1.2; }
.score-info p { font-size: 0.95rem; color: rgba(255,255,255,0.75); line-height: 1.65; margin-bottom: 1.5rem; }
.score-pills { display: flex; flex-direction: column; gap: 0.7rem; }
.score-pill {
    display: flex; align-items: center; gap: 0.75rem; background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.1); padding: 0.65rem 0.9rem; border-radius: 12px;
    font-size: 0.84rem; color: rgba(255,255,255,0.85); font-weight: 500;
}
.score-pill strong { flex-shrink: 0; min-width: 60px; }
.score-meter {
    background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12);
    border-radius: 20px; padding: 2rem; text-align: center;
}
.score-ring {
    width: 130px; height: 130px; border-radius: 50%; border: 7px solid var(--green-500);
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    margin: 0 auto 1.25rem; box-shadow: 0 0 30px rgba(52,168,83,0.35);
}
.score-ring-num { font-size: 2.5rem; font-weight: 900; color: var(--rx-white); line-height: 1; }
.score-ring-lbl { font-size: 0.68rem; color: rgba(255,255,255,0.55); font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; }
.score-meter h4 { font-size: 1rem; font-weight: 800; color: var(--rx-white); margin-bottom: 0.4rem; }
.score-meter .score-detail { font-size: 0.8rem; color: rgba(255,255,255,0.6); margin-bottom: 0.85rem; }
.badge-success { display: inline-block; padding: 0.3rem 0.75rem; background: rgba(52,168,83,0.2); border: 1px solid rgba(52,168,83,0.4); color: var(--rx-deep-blue); font-size: 0.7rem; font-weight: 800; border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.05em; }

/* ── WORKFLOW ── */
.workflow-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem; margin-top: 2.5rem; }
.step-card {
    background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
    padding: 1.5rem; position: relative; transition: var(--transition);
}
.step-card:hover { border-color: var(--green-200); box-shadow: var(--shadow-md); transform: translateY(-2px); }
.step-number { font-size: 0.72rem; font-weight: 800; color: var(--green-700); background: var(--green-50); padding: 0.22rem 0.6rem; border-radius: var(--radius-full); display: inline-block; margin-bottom: 0.75rem; border: 1px solid var(--green-200); }
.step-card h4 { font-size: 0.95rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.4rem; }
.step-card p { font-size: 0.82rem; color: var(--gray-500); line-height: 1.55; }

/* ── BOTTOM CTA ── */
.bottom-cta {
    background: var(--green-gradient); border-radius: var(--radius-xl); padding: 4rem 2rem;
    text-align: center; color: var(--rx-white); box-shadow: var(--shadow-xl);
    position: relative; overflow: hidden;
}
.bottom-cta::before { content: ''; position: absolute; top: -100px; right: -100px; width: 300px; height: 300px; background: rgba(255,255,255,0.06); border-radius: 50%; pointer-events: none; }
.bottom-cta::after { content: ''; position: absolute; bottom: -80px; left: -80px; width: 250px; height: 250px; background: rgba(255,255,255,0.04); border-radius: 50%; pointer-events: none; }
.bottom-cta-inner { position: relative; z-index: 1; }
.bottom-cta h2 { font-size: 2.2rem; font-weight: 900; color: var(--rx-white); margin-bottom: 0.75rem; letter-spacing: -0.03em; }
.bottom-cta p { font-size: 1rem; color: rgba(255,255,255,0.85); max-width: 550px; margin: 0 auto 2rem; line-height: 1.65; }
.bottom-cta .cta-buttons { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }

/* ── SCROLL REVEAL ── */
@media (prefers-reduced-motion: no-preference) {
    .reveal { opacity: 0; transform: translateY(18px); transition: opacity 0.55s ease, transform 0.55s ease; }
    .reveal.visible { opacity: 1; transform: translateY(0); }
    .reveal-delay-1 { transition-delay: 0.08s; }
    .reveal-delay-2 { transition-delay: 0.16s; }
    .reveal-delay-3 { transition-delay: 0.24s; }
    .reveal-delay-4 { transition-delay: 0.32s; }
}

/* ── RESPONSIVE ── */
@media (max-width: 1024px) {
    .features-grid { grid-template-columns: 1fr 1fr; }
    .workflow-grid { grid-template-columns: 1fr 1fr; }
    .score-demo { grid-template-columns: 1fr; padding: 2rem; }
    .analyzer-hero h1 { font-size: 2.4rem; }
}
@media (max-width: 768px) {
    .analyzer-hero { padding: 6.5rem 1.25rem 3rem; }
    .features-grid { grid-template-columns: 1fr; }
    .workflow-grid { grid-template-columns: 1fr; }
    .analyzer-hero h1 { font-size: 1.8rem; }
    .analyzer-hero .hero-desc { font-size: 0.9rem; }
    .hero-actions { flex-direction: column; }
    .hero-actions .btn { width: 100%; }
    .bottom-cta h2 { font-size: 1.6rem; }
    .section-header h2 { font-size: 1.6rem; }
}
@media (max-width: 480px) {
    .analyzer-hero { padding: 6.2rem 1rem 2.5rem; }
}
</style>

<!-- ═══════ HERO ═══════ -->
<section class="analyzer-hero">
    <div class="hero-inner">
        <div class="hero-pill-badge reveal">
            <span class="hero-pill-dot"></span>
            AI-Powered Google Maps & GMB Auditor
        </div>
        <h1 class="reveal">Instant <span>AI SEO Analyzer</span> & Local SEO Audit</h1>
        <p class="hero-desc reveal">Diagnose profile completeness, keyword optimization, review sentiment, NAP consistency, and competitive authority in seconds with an automated 0–100 Health Score.</p>
        <div class="hero-actions reveal">
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-magnifying-glass-chart"></i> Run Free Business Audit
            </a>
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/login/" class="btn btn-secondary btn-lg">
                <i class="fa-solid fa-right-to-bracket"></i> Operator Login
            </a>
        </div>
    </div>
</section>

<!-- ═══════ WHAT IT ANALYZES ═══════ -->
<section class="page-section">
    <div class="section-header reveal">
        <span class="section-badge"><span class="section-badge-dot"></span> Diagnostic Coverage</span>
        <h2>Comprehensive 6-Category <span>Diagnostic Scan</span></h2>
        <p>Our AI Analyzer checks over 20 critical Google Business Profile variables to identify search visibility bottlenecks and ranking growth opportunities.</p>
    </div>

    <div class="features-grid">
        <div class="feature-card reveal">
            <div class="card-icon"><i class="fa-solid fa-user-check"></i></div>
            <h3>Profile Completeness & Accuracy</h3>
            <p>Audits display name for spam keywords, verifies primary category specificity, checks secondary category count (3–5 ideal), and measures business description length.</p>
        </div>
        <div class="feature-card reveal reveal-delay-1">
            <div class="card-icon"><i class="fa-solid fa-images"></i></div>
            <h3>Visual Content & Assets</h3>
            <p>Monitors uploaded photo volume, cover photo presence, recent photo updates within 90 days, and video assets that drive higher user engagement.</p>
        </div>
        <div class="feature-card reveal reveal-delay-2">
            <div class="card-icon"><i class="fa-solid fa-star"></i></div>
            <h3>Reviews & Sentiment Reputation</h3>
            <p>Evaluates average review rating (≥4.0 target), total review count, recent review recency (last 90 days), and recurring negative complaint patterns.</p>
        </div>
        <div class="feature-card reveal">
            <div class="card-icon"><i class="fa-solid fa-map-pin"></i></div>
            <h3>NAP (Name, Address, Phone) Consistency</h3>
            <p>Cross-references phone digits and physical street address against your official website HTML to eliminate rank-killing location discrepancies.</p>
        </div>
        <div class="feature-card reveal reveal-delay-1">
            <div class="card-icon"><i class="fa-solid fa-globe"></i></div>
            <h3>Website & Technical SEO</h3>
            <p>Checks website HTTP status response codes and inspects homepage HTML for structured LocalBusiness (JSON-LD) schema markup.</p>
        </div>
        <div class="feature-card reveal reveal-delay-2">
            <div class="card-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h3>Trust & Compliance Verification</h3>
            <p>Verifies Google operational status and checks for duplicate listings at the same physical address that dilute domain authority.</p>
        </div>
    </div>
</section>

<!-- ═══════ HEALTH SCORE DEMO ═══════ -->
<section class="page-section reveal" style="padding-top: 0;">
    <div class="score-demo">
        <div class="score-info">
            <h3>0–100% Business Health Score</h3>
            <p>Our algorithm compiles passed automated checks into a weighted Health Score. Unverifiable manual checkpoints are excluded from score penalties so your profile achieves a true reflection of optimization readiness.</p>
            <div class="score-pills">
                <div class="score-pill">
                    <strong style="color:var(--rx-deep-blue);">✓ 80–100%</strong>
                    <span>High Authority — Profile is fully optimized for top 3-pack Map rankings.</span>
                </div>
                <div class="score-pill">
                    <strong style="color:#FBBC05;">⚡ 50–79%</strong>
                    <span>Moderate Optimization — Action items required in secondary categories or NAP consistency.</span>
                </div>
                <div class="score-pill">
                    <strong style="color:#F87171;">⚠ 0–49%</strong>
                    <span>Critical Issues — Profile suffers from missing description, low reviews, or broken site links.</span>
                </div>
            </div>
        </div>
        <div class="score-meter">
            <div class="score-ring">
                <span class="score-ring-num">92%</span>
                <span class="score-ring-lbl">Health Score</span>
            </div>
            <h4>Sample Business Scan</h4>
            <p class="score-detail">Checked 22 parameters · 18 Passed · 2 Warnings · 0 Critical</p>
            <span class="badge-success">Optimized for Maps Pack</span>
        </div>
    </div>
</section>

<!-- ═══════ HOW IT WORKS ═══════ -->
<section class="page-section">
    <div class="section-header reveal">
        <span class="section-badge"><span class="section-badge-dot"></span> Workflow</span>
        <h2>Simple 4-Step <span>Audit Workflow</span></h2>
        <p>From initial connection to prioritized action steps, getting an in-depth diagnosis takes less than 30 seconds.</p>
    </div>

    <div class="workflow-grid">
        <div class="step-card reveal">
            <span class="step-number">Step 01</span>
            <h4>Connect Profile</h4>
            <p>Link your Google Business Profile during onboarding via official Google Places integration.</p>
        </div>
        <div class="step-card reveal reveal-delay-1">
            <span class="step-number">Step 02</span>
            <h4>Instant AI Scan</h4>
            <p>Our background scanner fetches Places API details, inspects review sentiment, and validates website HTML.</p>
        </div>
        <div class="step-card reveal reveal-delay-2">
            <span class="step-number">Step 03</span>
            <h4>View Diagnosis</h4>
            <p>Review your Health Score, 5 key metric cards, and categorized checklist in your interactive dashboard.</p>
        </div>
        <div class="step-card reveal reveal-delay-3">
            <span class="step-number">Step 04</span>
            <h4>Execute & Scale</h4>
            <p>Follow prioritized recommendations to fix critical warnings and accelerate your local customer leads.</p>
        </div>
    </div>

    <!-- ═══════ BOTTOM CTA ═══════ -->
    <div class="bottom-cta reveal" style="margin-top: 3.5rem;">
        <div class="bottom-cta-inner">
            <h2>Ready to Audit Your Google Business Profile?</h2>
            <p>Join thousands of business owners and agencies using Reviqx AI to eliminate SEO bottlenecks and dominate local search.</p>
            <div class="cta-buttons">
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="btn btn-white btn-lg">
                    <i class="fa-solid fa-rocket"></i> Get QR
                </a>
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/pricing/" class="btn btn-ghost-white btn-lg">
                    <i class="fa-solid fa-tag"></i> View Subscriptions
                </a>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    const els = document.querySelectorAll('.reveal');
    if (!window.IntersectionObserver) { els.forEach(el => el.classList.add('visible')); return; }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(el => observer.observe(el));
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>