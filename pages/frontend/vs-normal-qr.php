<?php
/**
 * vs-normal-qr.php
 * Dedicated Comparison Page: ReviewFlow AI vs Traditional / Basic Google Review QR Codes.
 * Clearly explains the differences, capabilities, and SEO advantages.
 */

$seo_title       = "Google Magic Review QR vs Normal QR | Reviqx AI";
$seo_description = "Compare Google Magic Review QR by Reviqx AI vs standard normal QR codes. Discover how our AI-Powered Review QR eliminates customer writer's block and multiplies 5-star Google Business reviews.";
$seo_keywords    = "Reviqx AI, Google Magic Review QR, Google My Business Review QR, Google Business Review QR, AI-Powered Review QR, smart review qr vs normal qr, Reviqx AI vs normal qr";
$canonical_url   = "/vs-normal-qr/";

$schema_json = json_encode([
    "@context"        => "https://schema.org",
    "@type"           => "WebPage",
    "name"            => "Google Magic Review QR vs Normal QR - Reviqx AI",
    "description"     => "Comprehensive comparison between Google Magic Review QR / AI-Powered Review QR funnels and traditional static Google review QR codes.",
    "publisher"       => [
        "@type" => "Organization",
        "name"  => "Reviqx AI",
        "url"   => $config['app_url']
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

include __DIR__ . '/header.php';
?>

<style>
/* ── COMPARISON HERO ── */
.vs-hero {
    padding: 8rem 1.5rem 3.5rem;
    text-align: center;
    max-width: 960px;
    margin: 0 auto;
    position: relative;
}
.vs-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.35rem 0.95rem;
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
.vs-hero h1 {
    font-size: 3.1rem;
    font-weight: 900;
    line-height: 1.12;
    letter-spacing: -0.04em;
    color: var(--gray-900);
    margin-bottom: 1.15rem;
}
.vs-hero h1 span {
    background: var(--green-gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.vs-hero p {
    font-size: 1.05rem;
    color: var(--rx-text-secondary);
    max-width: 760px;
    margin: 0 auto 2rem;
    line-height: 1.7;
}

/* ── SIDE-BY-SIDE SUMMARY CARDS ── */
.vs-summary-grid {
    display: grid;
    grid-template-columns: 1fr 1.08fr;
    gap: 1.75rem;
    max-width: 1140px;
    margin: 0 auto 4.5rem;
    padding: 0 1.5rem;
}
@media (max-width: 820px) {
    .vs-summary-grid { grid-template-columns: 1fr; }
    .vs-hero h1 { font-size: 2.2rem; }
}

.summary-card {
    border-radius: 22px;
    padding: 2.25rem 2rem;
    position: relative;
    border: 1.5px solid var(--rx-ice-blue);
    background: var(--rx-white);
    box-shadow: var(--shadow-sm);
}
.summary-card.traditional {
    background: var(--rx-cloud-white);
    border-color: var(--rx-ice-blue);
}
.summary-card.reviewflow {
    background: radial-gradient(circle at 100% 0%, rgba(52,168,83,0.08), transparent 45%), var(--rx-white);
    border: 2px solid var(--rx-deep-blue);
    box-shadow: 0 12px 36px rgba(52, 168, 83, 0.12);
}
.summary-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.75rem;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 1.15rem;
}
.summary-chip.bad { background: #FEE2E2; color: #DC2626; border: 1px solid #FECACA; }
.summary-chip.good { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
.summary-card h3 { font-size: 1.4rem; font-weight: 900; margin-bottom: 0.5rem; color: var(--rx-navy); }
.summary-card p.card-desc { font-size: 0.88rem; color: var(--rx-text-secondary); line-height: 1.55; margin-bottom: 1.5rem; }

.summary-points { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.85rem; }
.summary-points li { display: flex; align-items: flex-start; gap: 0.65rem; font-size: 0.86rem; color: var(--rx-deep-blue); line-height: 1.45; }
.summary-points li i { margin-top: 3px; font-size: 0.85rem; flex-shrink: 0; }
.summary-points.bad li i { color: #EF4444; }
.summary-points.good li i { color: var(--rx-deep-blue); }

/* ── DETAILED COMPARISON TABLE ── */
.vs-table-section {
    max-width: 1140px;
    margin: 0 auto 5rem;
    padding: 0 1.5rem;
}
.vs-table-heading {
    text-align: center;
    margin-bottom: 2.5rem;
}
.vs-table-kicker {
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--rx-deep-blue);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 0.35rem;
}
.vs-table-heading h2 {
    font-size: 2.1rem;
    font-weight: 900;
    color: var(--gray-900);
    letter-spacing: -0.03em;
    margin-bottom: 0.4rem;
}
.vs-table-heading p { color: var(--rx-text-secondary); font-size: 0.95rem; }

.vs-table-wrapper {
    background: var(--rx-white);
    border: 1.5px solid var(--rx-ice-blue);
    border-radius: 20px;
    overflow-x: auto;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}
.vs-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
    text-align: left;
}
.vs-table th, .vs-table td {
    padding: 1.15rem 1.4rem;
    border-bottom: 1px solid var(--rx-cloud-white);
    font-size: 0.86rem;
    vertical-align: middle;
}
.vs-table th {
    background: var(--rx-cloud-white);
    font-weight: 800;
    color: var(--rx-navy);
}
.vs-table th.rf-col {
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    border-left: 2px solid var(--rx-ice-blue);
    border-right: 2px solid var(--rx-ice-blue);
}
.vs-table td.rf-col {
    background: rgba(52, 168, 83, 0.03);
    border-left: 2px solid var(--rx-ice-blue);
    border-right: 2px solid var(--rx-ice-blue);
    font-weight: 600;
    color: var(--rx-deep-blue);
}
.vs-table tbody tr:last-child td { border-bottom: none; }
.vs-table tbody tr:hover td { background: var(--rx-cloud-white); }
.vs-table tbody tr:hover td.rf-col { background: var(--rx-cloud-white); }

.feature-title-cell {
    font-weight: 800;
    color: var(--rx-navy);
}
.feature-title-cell small {
    display: block;
    font-weight: 500;
    color: var(--rx-text-secondary);
    font-size: 0.76rem;
    margin-top: 0.15rem;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.28rem 0.65rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
}
.status-pill.no { background: #FEE2E2; color: #991B1B; }
.status-pill.yes { background: var(--rx-ice-blue); color: var(--rx-deep-blue); }

/* ── DEEP DIVE HIGHLIGHT CARDS ── */
.vs-deep-dive {
    max-width: 1140px;
    margin: 0 auto 5rem;
    padding: 0 1.5rem;
}
.deep-dive-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
}
@media (max-width: 900px) { .deep-dive-grid { grid-template-columns: 1fr; } }

.deep-dive-card {
    background: var(--rx-white);
    border: 1.5px solid var(--rx-ice-blue);
    border-radius: 18px;
    padding: 1.75rem 1.5rem;
    box-shadow: var(--shadow-sm);
    transition: transform 0.2s, box-shadow 0.2s;
}
.deep-dive-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(52,168,83,0.08);
    border-color: var(--rx-deep-blue);
}
.deep-dive-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
    font-size: 1.15rem;
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
    border: 1px solid var(--rx-ice-blue);
}
.deep-dive-card h4 {
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--rx-navy);
    margin-bottom: 0.4rem;
}
.deep-dive-card p {
    font-size: 0.83rem;
    color: var(--rx-text-secondary);
    line-height: 1.55;
}

/* ── CTA BANNER (GREEN THEME) ── */
.vs-cta-banner {
    max-width: 1140px;
    margin: 0 auto 6rem;
    padding: 3.5rem 2rem;
    background: radial-gradient(circle at 100% 0%, rgba(52,168,83,0.3) 0%, transparent 60%), linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-navy) 100%);
    border-radius: 24px;
    text-align: center;
    color: var(--rx-white);
    position: relative;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(22,101,52,0.25);
}
.vs-cta-banner h2 {
    font-size: 2.3rem;
    font-weight: 900;
    margin-bottom: 0.75rem;
    letter-spacing: -0.03em;
    color: var(--rx-white);
}
.vs-cta-banner p {
    font-size: 1rem;
    color: var(--rx-ice-blue);
    max-width: 640px;
    margin: 0 auto 2rem;
    line-height: 1.6;
}
.vs-cta-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.85rem 2.2rem;
    background: var(--rx-white);
    color: var(--rx-deep-blue);
    font-size: 0.94rem;
    font-weight: 800;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.2s ease;
    box-shadow: 0 4px 18px rgba(0,0,0,0.15);
}
.vs-cta-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
    background: var(--rx-cloud-white);
    color: var(--rx-deep-blue);
}

/* === REVIEWFLOW AI VS NORMAL QR UI/UX REFRESH === */
body{background:linear-gradient(180deg,var(--rx-white) 0%,var(--rx-white) 100%)}
.vs-hero{max-width:1040px!important;padding:6.6rem 1.25rem 2.6rem!important}.vs-badge{margin-bottom:.9rem!important;padding:.32rem .75rem!important;font-size:.7rem!important;letter-spacing:.05em!important}.vs-hero h1{font-size:2.65rem!important;line-height:1.08!important;margin-bottom:.9rem!important}.vs-hero p{font-size:.96rem!important;line-height:1.65!important;margin-bottom:1rem!important}
.vs-summary-grid,.vs-table-section,.vs-deep-dive{max-width:1180px!important;padding-left:1.25rem!important;padding-right:1.25rem!important}.vs-summary-grid{gap:1rem!important;margin-bottom:3.2rem!important}
.summary-card{padding:1.55rem!important;border-radius:17px!important}.summary-card.reviewflow{border-width:1.5px!important;box-shadow:0 10px 28px rgba(52,168,83,.09)!important}.summary-chip{margin-bottom:.8rem!important;font-size:.64rem!important;padding:.22rem .58rem!important}.summary-card h3{font-size:1.18rem!important}.summary-card p.card-desc{font-size:.81rem!important;margin-bottom:1rem!important}.summary-points{gap:.62rem!important}.summary-points li{font-size:.79rem!important;line-height:1.5!important}
.vs-table-section{margin-bottom:3.4rem!important}.vs-table-heading{margin-bottom:1.45rem!important}.vs-table-kicker{font-size:.68rem!important}.vs-table-heading h2{font-size:1.72rem!important}.vs-table-heading p{font-size:.85rem!important}
.vs-table-wrapper{border-radius:16px!important;box-shadow:0 6px 22px rgba(15,23,42,.035)!important}.vs-table th,.vs-table td{padding:.82rem .95rem!important;font-size:.79rem!important}.vs-table th{font-size:.74rem!important}.feature-title-cell small{font-size:.69rem!important;line-height:1.45!important}.status-pill{font-size:.68rem!important;padding:.23rem .52rem!important;white-space:nowrap}
.vs-deep-dive{margin-bottom:3.4rem!important}.deep-dive-grid{gap:1rem!important}.deep-dive-card{padding:1.25rem!important;border-radius:15px!important;box-shadow:0 3px 14px rgba(15,23,42,.03)!important}.deep-dive-card:hover{transform:translateY(-2px)!important;box-shadow:0 8px 22px rgba(52,168,83,.07)!important}.deep-dive-icon{width:40px!important;height:40px!important;border-radius:10px!important;margin-bottom:.75rem!important;font-size:1rem!important}.deep-dive-card h4{font-size:.96rem!important}.deep-dive-card p{font-size:.77rem!important;line-height:1.55!important}
.vs-cta-banner{max-width:1180px!important;margin-bottom:4rem!important;padding:2.6rem 1.5rem!important;border-radius:19px!important;box-shadow:0 12px 30px rgba(22,101,52,.18)!important}.vs-cta-banner h2{font-size:1.9rem!important}.vs-cta-banner p{font-size:.9rem!important;margin-bottom:1.45rem!important}.vs-cta-btn{padding:.72rem 1.55rem!important;font-size:.85rem!important;border-radius:10px!important}
@media(max-width:820px){.vs-hero{padding-top:5.8rem!important}.vs-hero h1{font-size:2rem!important}.vs-summary-grid{grid-template-columns:1fr!important}.deep-dive-grid{grid-template-columns:1fr!important}.vs-cta-banner h2{font-size:1.55rem!important}}
@media(max-width:560px){.vs-hero{padding:5.3rem .9rem 2rem!important}.vs-hero h1{font-size:1.72rem!important}.vs-hero p{font-size:.86rem!important}.vs-summary-grid,.vs-table-section,.vs-deep-dive{padding-left:.85rem!important;padding-right:.85rem!important}.summary-card{padding:1.15rem!important}.vs-table-heading h2{font-size:1.45rem!important}.vs-cta-banner{margin-left:.85rem!important;margin-right:.85rem!important;padding:2rem 1rem!important}.vs-cta-banner h2{font-size:1.4rem!important}}


/* === MODERN STRUCTURAL REFRESH === */
.vs-hero{position:relative;isolation:isolate;overflow:hidden;max-width:1180px!important;margin:0 auto 1.4rem!important;padding:7.2rem 1.5rem 3rem!important}
.vs-hero:before{content:"";position:absolute;inset:5.3rem 1rem .2rem;border:1px solid var(--rx-border);border-radius:28px;background:linear-gradient(135deg,rgba(255,255,255,.96),rgba(246,251,247,.96));box-shadow:0 18px 50px rgba(18,38,25,.055);z-index:-2}
.vs-hero:after{content:"";position:absolute;inset:auto 8% 0;height:1px;background:linear-gradient(90deg,transparent,var(--rx-ice-blue),transparent)}
.vs-hero-orb{position:absolute;border-radius:50%;filter:blur(2px);z-index:-1;pointer-events:none}.vs-hero-orb-one{width:240px;height:240px;right:-20px;top:70px;background:radial-gradient(circle,rgba(52,168,83,.16),rgba(52,168,83,0) 70%)}.vs-hero-orb-two{width:190px;height:190px;left:0;bottom:-25px;background:radial-gradient(circle,rgba(251,188,5,.11),rgba(251,188,5,0) 72%)}
.vs-hero h1{max-width:900px;margin-left:auto!important;margin-right:auto!important}.vs-hero h1 span{background:linear-gradient(135deg,var(--rx-deep-blue),var(--rx-deep-blue))!important;-webkit-background-clip:text!important;background-clip:text!important}
.vs-hero-metrics{display:grid;grid-template-columns:repeat(4,1fr);gap:.65rem;max-width:760px;margin:1.65rem auto 0}.vs-hero-metrics div{padding:.8rem .65rem;border:1px solid var(--rx-border);border-radius:12px;background:rgba(255,255,255,.78);box-shadow:0 4px 14px rgba(18,38,25,.025)}.vs-hero-metrics strong{display:block;font-size:1rem;color:var(--rx-deep-blue);font-weight:900}.vs-hero-metrics span{display:block;margin-top:.1rem;font-size:.66rem;color:var(--rx-text-secondary);font-weight:700}
.vs-section-intro{max-width:760px;margin:0 auto 1.25rem;text-align:center;padding:0 1rem}.vs-section-intro>span{display:inline-block;font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--rx-deep-blue);margin-bottom:.3rem}.vs-section-intro h2{font-size:1.7rem;line-height:1.2;letter-spacing:-.03em;color:var(--rx-navy);margin:0}.vs-section-intro p{font-size:.82rem;color:var(--rx-text-secondary);margin:.38rem auto 0;line-height:1.55}
.vs-summary-grid{align-items:stretch!important;grid-template-columns:1fr 1fr!important}.summary-card{overflow:hidden!important}.summary-card.traditional{background:linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%)!important}.summary-card.reviewflow{background:radial-gradient(circle at 100% 0%,rgba(52,168,83,.10),transparent 38%),linear-gradient(180deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%)!important}
.card-topline{display:flex;align-items:center;gap:.5rem;margin:-.3rem 0 .9rem;padding:.48rem .65rem;border-radius:9px;background:var(--rx-cloud-white);color:var(--rx-text-secondary);font-size:.65rem;font-weight:800}.card-topline.smart{background:var(--rx-cloud-white);color:var(--rx-deep-blue)}.card-topline i{font-size:.58rem;opacity:.75}
.summary-card h3{letter-spacing:-.025em!important}.summary-points li{padding:.45rem .5rem;border-radius:9px;background:rgba(255,255,255,.62)}.summary-card.reviewflow .summary-points li{background:rgba(240,253,244,.78)}
.vs-table-heading{max-width:720px;margin-left:auto!important;margin-right:auto!important}.vs-table-wrapper{position:relative}.vs-table-wrapper:before{content:"Detailed Feature Matrix";display:block;padding:.72rem .95rem;background:linear-gradient(90deg,var(--rx-cloud-white),var(--rx-cloud-white));border-bottom:1px solid var(--rx-border);font-size:.7rem;font-weight:900;letter-spacing:.06em;text-transform:uppercase;color:var(--rx-deep-blue)}
.vs-table tbody tr:nth-child(even) td:not(.rf-col){background:var(--rx-cloud-white)}.vs-table td.rf-col,.vs-table th.rf-col{position:relative}
.deep-dive-grid{grid-template-columns:repeat(3,1fr)!important}.deep-dive-card{position:relative;overflow:hidden}.deep-dive-card:after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:linear-gradient(90deg,var(--rx-deep-blue),#FBBC05);transform:scaleX(0);transform-origin:left;transition:transform .2s ease}.deep-dive-card:hover:after{transform:scaleX(1)}
.vs-cta-banner{background:radial-gradient(circle at 100% 0%,rgba(52,168,83,.32),transparent 46%),linear-gradient(135deg,var(--rx-navy) 0%,var(--rx-navy) 100%)!important}.vs-cta-btn{min-width:210px;justify-content:center}
@media(max-width:820px){.vs-summary-grid{grid-template-columns:1fr!important}.vs-hero-metrics{grid-template-columns:repeat(2,1fr)}.deep-dive-grid{grid-template-columns:1fr!important}}
@media(max-width:560px){.vs-hero:before{inset:4.8rem .5rem .1rem;border-radius:20px}.vs-hero-metrics{gap:.45rem;margin-top:1.25rem}.vs-hero-metrics div{padding:.65rem .45rem}.vs-section-intro h2{font-size:1.4rem}.card-topline{flex-wrap:wrap}}


/* === HERO + SUMMARY POINTS FIX === */
.vs-hero{max-width:1180px!important;padding:6.8rem 1.25rem 2.4rem!important;margin:0 auto 1.6rem!important;text-align:left!important}
.vs-hero:before,.vs-hero:after,.vs-hero-orb{display:none!important}
.vs-hero-shell{display:grid;grid-template-columns:1.08fr .92fr;align-items:center;gap:2rem;padding:2.1rem;border:1px solid var(--rx-ice-blue);border-radius:24px;background:radial-gradient(circle at 90% 10%,rgba(52,168,83,.10),transparent 32%),linear-gradient(135deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%);box-shadow:0 18px 45px rgba(18,38,25,.06)}
.vs-hero-copy{max-width:650px}.vs-hero .vs-badge{margin:0 0 .85rem!important}.vs-hero h1{font-size:2.55rem!important;line-height:1.08!important;margin:0 0 .9rem!important;text-align:left!important;max-width:none!important}.vs-hero p{font-size:.93rem!important;line-height:1.65!important;margin:0!important;max-width:650px!important;text-align:left!important}
.vs-hero-actions{display:flex;gap:.7rem;flex-wrap:wrap;margin-top:1.25rem}.vs-primary-hero-btn,.vs-secondary-hero-btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:44px;padding:.66rem 1rem;border-radius:10px;font-size:.8rem;font-weight:800;text-decoration:none;transition:.18s ease}.vs-primary-hero-btn{background:linear-gradient(135deg,var(--rx-deep-blue),var(--rx-deep-blue));color:var(--rx-white);box-shadow:0 6px 16px rgba(52,168,83,.22)}.vs-primary-hero-btn:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(52,168,83,.28);color:var(--rx-white)}.vs-secondary-hero-btn{background:var(--rx-white);color:var(--rx-deep-blue);border:1px solid var(--rx-border)}.vs-secondary-hero-btn:hover{border-color:var(--rx-soft-blue);background:var(--rx-cloud-white);color:var(--rx-deep-blue)}
.vs-hero-visual{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:.7rem}.compare-flow-card{min-height:210px;padding:1rem;border-radius:16px;border:1px solid var(--rx-border);background:var(--rx-white);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;box-shadow:0 8px 20px rgba(18,38,25,.04)}.basic-flow{background:linear-gradient(180deg,var(--rx-white),var(--rx-cloud-white))}.smart-flow{border-color:var(--rx-soft-blue);background:linear-gradient(180deg,var(--rx-white),var(--rx-cloud-white));box-shadow:0 10px 24px rgba(52,168,83,.09)}.flow-label{font-size:.62rem;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:var(--rx-text-secondary);margin-bottom:.6rem}.smart-flow .flow-label{color:var(--rx-deep-blue)}.flow-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.05rem;background:var(--rx-cloud-white);color:var(--rx-deep-blue);margin-bottom:.65rem}.smart-flow .flow-icon{background:var(--rx-cloud-white);color:var(--rx-deep-blue)}.compare-flow-card strong{font-size:.84rem;color:var(--rx-navy)}.compare-flow-card>span{font-size:.7rem;color:var(--rx-text-secondary);margin-top:.2rem}.flow-arrow{color:var(--rx-text-secondary);font-size:.85rem}.mini-feature-row{display:flex;flex-wrap:wrap;justify-content:center;gap:.3rem;margin-top:.7rem}.mini-feature-row span{font-size:.56rem!important;font-weight:800;color:var(--rx-deep-blue)!important;background:var(--rx-cloud-white);border:1px solid var(--rx-ice-blue);padding:.16rem .35rem;border-radius:999px}
.summary-points.good{gap:.55rem!important}.summary-points.good li{display:grid!important;grid-template-columns:28px 1fr!important;gap:.6rem!important;align-items:flex-start!important;padding:.6rem!important;border:1px solid var(--rx-ice-blue)!important;background:var(--rx-cloud-white)!important;border-radius:10px!important}.summary-points.good li .point-icon{width:28px;height:28px;border-radius:8px;background:var(--rx-ice-blue);color:var(--rx-deep-blue);display:flex;align-items:center;justify-content:center;flex-shrink:0}.summary-points.good li .point-icon i{margin:0!important;font-size:.72rem!important;color:var(--rx-deep-blue)!important}.summary-points.good li div{min-width:0}.summary-points.good li strong{display:block;font-size:.76rem;line-height:1.35;color:var(--rx-navy);margin-bottom:.12rem}.summary-points.good li div>span{display:block;font-size:.69rem;line-height:1.45;color:var(--rx-text-secondary)}
@media(max-width:900px){.vs-hero-shell{grid-template-columns:1fr!important}.vs-hero-visual{max-width:620px;width:100%;margin:0 auto}.vs-hero h1{font-size:2.1rem!important}.vs-hero-copy{text-align:center;margin:auto}.vs-hero h1,.vs-hero p{text-align:center!important}.vs-hero-actions{justify-content:center}}
@media(max-width:560px){.vs-hero{padding:5.4rem .8rem 1.7rem!important}.vs-hero-shell{padding:1.2rem;border-radius:18px;gap:1.4rem}.vs-hero h1{font-size:1.65rem!important}.vs-hero p{font-size:.83rem!important}.vs-hero-actions{flex-direction:column}.vs-primary-hero-btn,.vs-secondary-hero-btn{width:100%}.vs-hero-visual{grid-template-columns:1fr!important}.flow-arrow{transform:rotate(90deg)}.compare-flow-card{min-height:155px}.summary-points.good li{grid-template-columns:26px 1fr!important;padding:.52rem!important}}


/* === FULL-WIDTH HERO + BASIC QR POINTS FIX === */
.vs-hero{max-width:none!important;width:100%!important;margin:0 0 2.6rem!important;padding:6.6rem 1.5rem 3.4rem!important;background:linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 55%,var(--rx-cloud-white) 100%)!important;border-bottom:1px solid var(--rx-border)!important}
.vs-hero-shell{max-width:1180px!important;margin:0 auto!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;grid-template-columns:1.08fr .92fr!important}
.vs-hero-visual{padding:1.1rem 0 1.1rem 1.2rem!important;border-left:1px solid var(--rx-border)!important}
.compare-flow-card{min-height:auto!important;padding:.8rem .65rem!important;border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important}
.basic-flow,.smart-flow{background:transparent!important;box-shadow:none!important;border:0!important}
.flow-icon{box-shadow:none!important}.mini-feature-row span{box-shadow:none!important}
.summary-points.bad{gap:.55rem!important}
.summary-points.bad li{display:grid!important;grid-template-columns:28px minmax(0,1fr)!important;gap:.6rem!important;align-items:flex-start!important;padding:.6rem!important;border:1px solid #F1E3E3!important;background:#FFFBFB!important;border-radius:10px!important}
.summary-points.bad li .point-icon{width:28px!important;height:28px!important;border-radius:8px!important;background:#FEE2E2!important;color:#DC2626!important;display:flex!important;align-items:center!important;justify-content:center!important;flex:0 0 28px!important}
.summary-points.bad li .point-icon i{margin:0!important;font-size:.72rem!important;color:#DC2626!important}
.summary-points.bad li div{display:block!important;min-width:0!important}
.summary-points.bad li strong{display:block!important;font-size:.76rem!important;line-height:1.35!important;color:#3F2525!important;margin:0 0 .12rem!important}
.summary-points.bad li div>span{display:block!important;font-size:.69rem!important;line-height:1.45!important;color:var(--rx-text-secondary)!important;overflow-wrap:anywhere!important}
@media(max-width:900px){.vs-hero-shell{grid-template-columns:1fr!important}.vs-hero-visual{padding:1.1rem 0 0!important;border-left:0!important;border-top:1px solid var(--rx-border)!important}}
@media(max-width:560px){.vs-hero{padding:6.2rem .9rem 2.3rem!important}.summary-points.bad li{grid-template-columns:26px minmax(0,1fr)!important;padding:.52rem!important}.summary-points.bad li .point-icon{width:26px!important;height:26px!important;flex-basis:26px!important}}

</style>

<!-- ═══════ HERO ═══════ -->
<section class="vs-hero">
    <div class="vs-hero-shell">
        <div class="vs-hero-copy">
            <div class="vs-badge"><i class="fa-solid fa-code-compare"></i> Google Magic Review QR vs Normal QR</div>
            <h1>Standard QR Codes Only Redirect.<br><span>Reviqx AI Helps Customers Write 5-Star Reviews.</span></h1>
            <p>Compare a standard, static <strong>Google Business Review QR</strong> with the <strong>Google Magic Review QR</strong> powered by <strong>Reviqx AI</strong>. Discover how an <strong>AI-Powered Review QR</strong> guides customers, personalizes authentic review drafts, supports 24+ languages, and boosts your <strong>Google My Business Review QR</strong> conversion rate by 300%.</p>
            <div class="vs-hero-actions">
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="vs-primary-hero-btn">Get QR <i class="fa-solid fa-arrow-right"></i></a>
                <a href="#comparison-table" class="vs-secondary-hero-btn"><i class="fa-solid fa-table-columns"></i> View Full Comparison</a>
            </div>
        </div>
        <div class="vs-hero-visual">
            <div class="compare-flow-card basic-flow">
                <div class="flow-label">Normal QR Code</div>
                <div class="flow-icon"><i class="fa-solid fa-qrcode"></i></div>
                <strong>Scan → Google Box</strong>
                <span>Blank screen &amp; writer's block</span>
            </div>
            <div class="flow-arrow"><i class="fa-solid fa-arrow-right"></i></div>
            <div class="compare-flow-card smart-flow">
                <div class="flow-label">Google Magic Review QR</div>
                <div class="flow-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                <strong>Scan → AI Review Flow</strong>
                <span>Instant personalized drafts</span>
                <div class="mini-feature-row">
                    <span>24+ Languages</span><span>Keyword SEO</span><span>1-Tap Copy</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════ SUMMARY COMPARISON CARDS ═══════ -->
<section class="vs-section-intro">
    <span>Side-by-Side Comparison</span>
    <h2>Normal QR Code vs Google Magic Review QR</h2>
    <p>The difference isn't the QR code itself—it is the frictionless experience that happens the second your customer scans it.</p>
</section>
<section class="vs-summary-grid">
    <!-- Traditional QR Card -->
    <div class="summary-card traditional"><div class="card-topline"><span>Traditional Normal QR</span><i class="fa-solid fa-arrow-right"></i><span>Empty Google Form</span></div>
        <div class="summary-chip bad"><i class="fa-solid fa-xmark"></i> Standard Static QR</div>
        <h3>Standard Google Review QR Code</h3>
        <p class="card-desc">A generic barcode that dumps customers directly into an intimidating, empty Google review text box with zero help or direction.</p>
        <ul class="summary-points bad">
            <li><span class="point-icon"><i class="fa-solid fa-xmark"></i></span><div><strong>Customer Writer's Block</strong><span>Customers stare at a blank text box, struggle to find words, and over 70% give up without posting anything.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-xmark"></i></span><div><strong>Weak Local SEO Value</strong><span>Reviews often end up as 1-word comments like "Good" or "Nice", missing your target keywords, services, and staff names.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-xmark"></i></span><div><strong>No Multi-Language Assistance</strong><span>Cannot adapt to international tourists or regional language speakers who prefer reviewing in their native tongue.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-xmark"></i></span><div><strong>Unfiltered Negative Public Reviews</strong><span>Unhappy customers post directly to Google Maps, damaging your public rating without giving you a chance to resolve issues.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-xmark"></i></span><div><strong>Zero Funnel Analytics</strong><span>You have no data on how many patrons scanned, how many copied drafts, or where drop-offs occurred.</span></div></li>
        </ul>
    </div>

    <!-- ReviewFlow AI Card -->
    <div class="summary-card reviewflow"><div class="card-topline smart"><span>Google Magic Review QR</span><i class="fa-solid fa-arrow-right"></i><span>Smart AI Funnel</span></div>
        <div class="summary-chip good"><i class="fa-solid fa-wand-magic-sparkles"></i> Reviqx AI Magic QR</div>
        <h3>AI-Powered Review QR by Reviqx AI</h3>
        <p class="card-desc">An intelligent <strong>Google Magic Review QR</strong> funnel that crafts human-like, keyword-optimized review options ready to publish in 10 seconds.</p>
        <ul class="summary-points good">
            <li><span class="point-icon"><i class="fa-solid fa-check"></i></span><div><strong>3 Human-Like AI Drafts</strong><span>Customers pick from 3 genuine, natural review variations tailored to their positive experience. Zero writer's block.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-check"></i></span><div><strong>Injected Google Business Review QR Keywords</strong><span>Drafts naturally incorporate your specific dishes, treatments, staff names, and local business SEO keywords.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-check"></i></span><div><strong>24+ Native Languages</strong><span>Customers choose English, Hindi, Spanish, Arabic, or regional languages with effortless 1-tap switching.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-check"></i></span><div><strong>Smart Negative Review Shield</strong><span>1 to 3 star ratings are directed to a private management feedback form, keeping your public Google score safe.</span></div></li>
            <li><span class="point-icon"><i class="fa-solid fa-check"></i></span><div><strong>Real-Time Conversion Tracking</strong><span>Measure scan counts, generated reviews, clipboard copies, and actual Google My Business Review QR growth.</span></div></li>
        </ul>
    </div>
</section>

<!-- ═══════ DETAILED COMPARISON TABLE ═══════ -->
<section class="vs-table-section" id="comparison-table">
    <div class="vs-table-heading">
        <div class="vs-table-kicker">Feature Breakdown</div>
        <h2>Side-by-Side Capabilities</h2>
        <p>A detailed point-by-point comparison between basic QR codes and Reviqx AI.</p>
    </div>

    <div class="vs-table-wrapper">
        <table class="vs-table">
            <thead>
                <tr>
                    <th style="width: 38%;">Feature / Capability</th>
                    <th style="width: 31%;">Basic Review QR Code</th>
                    <th style="width: 31%;" class="rf-col">Reviqx AI</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="feature-title-cell">
                        AI Review Draft Suggestions
                        <small>Helps customers draft authentic feedback without writer's block</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Blank Text Box</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> 3 Instant AI Drafts</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Language Support &amp; Reviewer Chooser
                        <small>Multi-language generation with on-screen language dropdown</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Single Language Only</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> 24+ Languages + Chooser</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        SEO Keyword, Staff &amp; Service Injection
                        <small>Injects your high-ranking business keywords into review drafts</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> None (Generic Text)</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Custom Keywords &amp; Staff</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Natural Human-Style Writing &amp; Emojis
                        <small>Drafts written with natural conversational tone and appropriate emojis</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Plain / None</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Human Tone + Emojis</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Negative Feedback Interceptor (1–3 Stars)
                        <small>Routes poor customer ratings to private manager feedback</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Goes Public on Google</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Private Offline Form</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        1-Tap Copy &amp; Auto-Redirect
                        <small>Copies AI review draft to clipboard and opens Google Review popup</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Manual Typing</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> 1-Tap Copy &amp; Open Google</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Review Customization &amp; Length Limits
                        <small>Configure review character count, tone, and active services</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Not Configurable</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Full Business Controls</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Real-Time Interaction Tracking
                        <small>Track QR scans, generated drafts, clicks, and copied reviews</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Zero Tracking</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Deep Activity Metrics</span></td>
                </tr>
                <tr>
                    <td class="feature-title-cell">
                        Printable Designer Standees
                        <small>Custom A6 flyers and table tent cards ready for print</small>
                    </td>
                    <td><span class="status-pill no"><i class="fa-solid fa-xmark"></i> Raw Square QR Only</span></td>
                    <td class="rf-col"><span class="status-pill yes"><i class="fa-solid fa-check"></i> Ready-to-Print Standees</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- ═══════ DEEP DIVE HIGHLIGHTS ═══════ -->
<section class="vs-deep-dive">
    <div class="deep-dive-grid">
        <div class="deep-dive-card">
            <div class="deep-dive-icon">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <h4>Bypasses Writer's Block Instantly</h4>
            <p>Most satisfied customers genuinely want to leave 5 stars, but abandon when forced to compose a paragraph from scratch. Our <strong>Google Magic Review QR</strong> creates 3 distinct, authentic drafts ready to copy and post in seconds.</p>
        </div>

        <div class="deep-dive-card">
            <div class="deep-dive-icon">
                <i class="fa-solid fa-language"></i>
            </div>
            <h4>24+ Native Languages &amp; On-Screen Chooser</h4>
            <p>Customers can select their preferred language directly on the review screen. The <strong>AI-Powered Review QR</strong> generates natural regional idioms and phrases, unlocking reviews from diverse demographic segments.</p>
        </div>

        <div class="deep-dive-card">
            <div class="deep-dive-icon">
                <i class="fa-solid fa-magnifying-glass-chart"></i>
            </div>
            <h4>Supercharges Google Maps SEO</h4>
            <p>Google’s algorithm heavily ranks listings whose reviews mention specific high-intent keywords. Reviqx AI seamlessly integrates your target services, menu items, and staff names into your <strong>Google My Business Review QR</strong> flow.</p>
        </div>
    </div>
</section>

<!-- ═══════ BOTTOM CTA BANNER ═══════ -->
<section class="vs-cta-banner">
    <h2>Upgrade to Google Magic Review QR Today</h2>
    <p>Join smart business owners using <strong>Reviqx AI</strong> to transform daily foot traffic into genuine, high-converting 5-star Google Business reviews effortlessly.</p>
    <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="vs-cta-btn">
        Get QR <i class="fa-solid fa-arrow-right"></i>
    </a>
</section>

<?php include __DIR__ . '/footer.php'; ?>
