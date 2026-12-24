<?php
/**
 * about.php
 * Public page providing platform company information, mission, and technology.
 */
$seo_title = "About Reviqx AI | The Google Magic Review QR Platform";
$seo_description = "Learn how Reviqx AI empowers local businesses to collect 5-star Google Business reviews and dominate local SEO using Google Magic Review QR technology.";
$seo_keywords = "Reviqx AI, Google Magic Review QR, Google My Business Review QR, Google Business Review QR, AI-Powered Review QR, about Reviqx AI, reputation management platform";
$canonical_url = "/about/";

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
            "name" => "About Us",
            "item" => $config['app_url'] . "/about/"
        ]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

include __DIR__ . '/header.php';
?>

    <style>
        .about-hero {
            padding: 8.5rem 1.5rem 3.5rem;
            text-align: center;
            max-width: 880px;
            margin: 0 auto;
        }
        .about-hero h1 {
            font-family: var(--font-heading);
            font-size: 3.4rem;
            font-weight: 900;
            line-height: 1.15;
            letter-spacing: -0.03em;
            color: var(--gray-900);
            margin-bottom: 1.25rem;
        }
        .about-hero h1 span {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-steel-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .about-hero p {
            font-size: 1.15rem;
            color: var(--rx-deep-blue);
            line-height: 1.7;
            max-width: 720px;
            margin: 0 auto;
        }

        /* About Sections */
        .about-grid-section {
            padding: 3.5rem 1.5rem 5rem;
            max-width: 1140px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        .about-content h2 {
            font-family: var(--font-heading);
            font-size: 2.3rem;
            font-weight: 900;
            color: var(--gray-900);
            margin-top: 0;
            margin-bottom: 1.25rem;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }
        .about-content h2 span {
            color: var(--green-600);
        }
        .about-content p {
            color: var(--rx-deep-blue);
            font-size: 1.02rem;
            line-height: 1.7;
            margin-bottom: 1.25rem;
        }
        .about-card-box {
            background: var(--white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            position: relative;
        }
        .about-stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
            margin-top: 2rem;
        }
        .about-stat-item {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-md);
            padding: 1.35rem 1rem;
            text-align: center;
        }
        .about-stat-number {
            font-family: var(--font-heading);
            font-size: 2.2rem;
            font-weight: 900;
            color: var(--rx-deep-blue);
            margin-bottom: 0.2rem;
            display: block;
        }
        .about-stat-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--rx-text-secondary);
            letter-spacing: 0.05em;
        }

        /* Pillars Section */
        .about-tech-section {
            background: var(--white);
            border-top: 1px solid var(--rx-ice-blue);
            border-bottom: 1px solid var(--rx-ice-blue);
            padding: 5rem 1.5rem;
        }
        .about-tech-container {
            max-width: 1140px;
            margin: 0 auto;
        }
        .section-header-centered {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 3rem;
        }
        .section-header-centered h2 {
            font-family: var(--font-heading);
            font-size: 2.2rem;
            font-weight: 900;
            color: var(--gray-900);
            margin-bottom: 0.75rem;
            letter-spacing: -0.02em;
        }
        .section-header-centered p {
            color: var(--rx-text-secondary);
            font-size: 1rem;
            line-height: 1.6;
        }

        .tech-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        .tech-card {
            border: 1px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 2.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            background: var(--rx-white);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
            transition: all 0.25s ease;
        }
        .tech-card:hover {
            transform: translateY(-3px);
            border-color: var(--rx-soft-blue);
            box-shadow: 0 12px 28px rgba(52, 168, 83, 0.09);
        }
        .tech-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            border: 1px solid var(--rx-ice-blue);
        }
        .tech-card h3 {
            font-family: var(--font-heading);
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--gray-900);
            margin: 0;
        }
        .tech-card p {
            color: var(--rx-text-secondary);
            font-size: 0.92rem;
            line-height: 1.6;
            margin: 0;
        }

        /* Bottom Callout */
        .about-cta-banner {
            max-width: 1140px;
            margin: 4.5rem auto 5rem;
            padding: 3rem 2rem;
            background: radial-gradient(circle at 100% 0%, rgba(52, 168, 83, 0.3) 0%, transparent 60%), linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-navy) 100%);
            border-radius: 20px;
            text-align: center;
            color: var(--rx-white);
        }
        .about-cta-banner h2 {
            font-size: 2.2rem;
            font-weight: 900;
            margin-bottom: 0.75rem;
            color: var(--rx-white);
            letter-spacing: -0.02em;
        }
        .about-cta-banner p {
            font-size: 1.05rem;
            color: var(--rx-ice-blue);
            max-width: 620px;
            margin: 0 auto 1.75rem;
            line-height: 1.6;
        }

        @media (max-width: 900px) {
            .about-grid-section {
                grid-template-columns: 1fr;
                gap: 2.5rem;
                padding: 2.5rem 1rem 3.5rem;
            }
            .tech-cards-grid {
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }
            .about-tech-section {
                padding: 3.5rem 1rem;
            }
        }
        @media (max-width: 640px) {
            .about-hero {
                padding: 6.5rem 1rem 2.5rem;
            }
            .about-hero h1 {
                font-size: 2.2rem;
            }
            .about-hero p {
                font-size: 1rem;
            }
            .about-content h2 {
                font-size: 1.65rem;
            }
            .about-stat-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }
            .about-cta-banner {
                margin: 2.5rem 1rem 3.5rem;
                padding: 2.25rem 1.25rem;
            }
            .about-cta-banner h2 {
                font-size: 1.6rem;
            }
        }
    </style>

    <!-- ═══════ HERO SECTION ═══════ -->
    <section class="about-hero">
        <div class="hero-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            About Reviqx AI
        </div>
        <h1>Empowering Businesses with <span>Google Magic Review QR</span> Technology</h1>
        <p><strong>Reviqx AI</strong> was founded to solve a massive challenge faced by local storefronts, restaurants, clinics, and service providers: turning everyday happy visitors into published 5-star Google reviews consistently.</p>
    </section>

    <!-- ═══════ ABOUT STORY & MISSION ═══════ -->
    <section class="about-grid-section">
        <div class="about-content">
            <h2>The Story Behind Our <span>AI-Powered Review QR</span></h2>
            <p>
                Every business owner knows that 95% of satisfied customers walk out without reviewing. It isn't because they were unhappy—it's because typing a paragraph on a tiny phone screen creates immediate writer's block.
            </p>
            <p>
                Meanwhile, normal static QR codes simply redirect customers to an empty text box. That's why we created <strong>Reviqx AI</strong> and the <strong>Google Magic Review QR</strong>: a smart, interactive review funnel that crafts authentic, human-like drafts in 24+ languages, weaves in high-ranking SEO keywords, and guides customers to post in just 10 seconds.
            </p>
            <p>
                We also built an intelligent negative sentiment filter that routes 1–3 star ratings privately to management—protecting your Google Maps ranking while delivering real actionable insights.
            </p>
            
            <div class="about-stat-grid">
                <div class="about-stat-item">
                    <span class="about-stat-number">300%+</span>
                    <span class="about-stat-label">Higher Review Velocity</span>
                </div>
                <div class="about-stat-item">
                    <span class="about-stat-number">10 Sec</span>
                    <span class="about-stat-label">Average Review Time</span>
                </div>
            </div>
        </div>

        <div class="about-card-box">
            <h3 style="font-family: var(--font-heading); margin-top:0; font-size:1.35rem; font-weight:800; color:var(--gray-900);">Our Mission &amp; Ethics</h3>
            <p style="color:var(--rx-text-secondary); font-size:0.95rem; line-height:1.65; margin-bottom:1.15rem;">
                At Reviqx AI, we believe genuine customer reviews should be earned effortlessly through exceptional real-world customer service. We never generate fake reviews or automated bots.
            </p>
            <p style="color:var(--rx-text-secondary); font-size:0.95rem; line-height:1.65; margin-bottom:1.15rem;">
                Our <strong>Google Business Review QR</strong> technology empowers your real in-store patrons to express their positive experiences clearly and authentically on your verified Google My Business profile.
            </p>
            <div style="background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); border-radius:10px; padding:0.85rem 1rem; font-size:0.85rem; color:var(--rx-deep-blue); font-weight:600;">
                <i class="fa-solid fa-check" style="margin-right:6px;"></i> 100% compliant with Google Business review guidelines.
            </div>
        </div>
    </section>

    <!-- ═══════ 3 CORE PILLARS ═══════ -->
    <section class="about-tech-section">
        <div class="about-tech-container">
            <div class="section-header-centered">
                <h2>Why Businesses Trust <span>Reviqx AI</span></h2>
                <p>Designed from the ground up to give local brands the unfair local SEO advantage on Google Maps.</p>
            </div>

            <div class="tech-cards-grid">
                <!-- Pillar 1 -->
                <div class="tech-card">
                    <div class="tech-card-icon">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <h3>Google Magic Review QR</h3>
                    <p>Dynamic QR standees with integrated brand styling, customized flyers (A6, tent cards), and direct frictionless mobile routing.</p>
                </div>

                <!-- Pillar 2 -->
                <div class="tech-card">
                    <div class="tech-card-icon">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <h3>AI-Powered Review Generation</h3>
                    <p>Natural, authentic drafting in 24+ languages that automatically weaves in your priority services, products, and staff names.</p>
                </div>

                <!-- Pillar 3 -->
                <div class="tech-card">
                    <div class="tech-card-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h3>Reputation Shield &amp; Analytics</h3>
                    <p>Internal routing for critical 1–3 star ratings, full scan tracking, draft copy metrics, and real-time conversion insights.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ BOTTOM CTA BANNER ═══════ -->
    <section class="about-cta-banner">
        <h2>Ready to Scale Your Google Business Reviews?</h2>
        <p>Deploy your personalized <strong>Google Magic Review QR</strong> standees and start turning daily visitors into glowing 5-star Google reviews.</p>
        <div style="display:flex; justify-content:center; gap:1rem; flex-wrap:wrap;">
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="btn btn-primary btn-lg" style="box-shadow: 0 4px 16px rgba(0,0,0,0.2);">
                Get QR <i class="fa-solid fa-arrow-right" style="margin-left:6px;"></i>
            </a>
            <a href="<?php echo htmlspecialchars($config['app_url']); ?>/how-it-works/" class="btn btn-secondary btn-lg" style="background:var(--rx-white); color:var(--rx-deep-blue); border:none;">
                See How It Works
            </a>
        </div>
    </section>

<?php
include __DIR__ . '/footer.php';
?>

