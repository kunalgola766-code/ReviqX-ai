<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviqx AI | Grow Your Google Reviews Automatically</title>
    <meta name="description" content="Turn happy customers into 5-star Google reviews. Smart funnels, AI drafts, and QR flyers — without lifting a finger.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>


    <style>
        :root {
            --green: var(--rx-deep-blue);
            --green-dark: var(--rx-deep-blue);
            --green-light: var(--rx-cloud-white);
            --green-mid: var(--rx-ice-blue);
            --green-border: var(--rx-ice-blue);
            --yellow: #FBBC05;
            --yellow-light: #FFFBEB;
            --white: var(--rx-white);
            --off-white: var(--rx-cloud-white);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --heading: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;

            --body:    'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 28px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04), 0 2px 8px rgba(0,0,0,0.03);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.06), 0 1px 4px rgba(0,0,0,0.04);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.09), 0 4px 16px rgba(0,0,0,0.05);
            --shadow-green: 0 8px 28px rgba(52,168,83,0.22);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--body);
            background: var(--white);
            color: var(--gray-900);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ════════════════════════════════════
           HEADER
        ════════════════════════════════════ */
        .site-header {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 68px;
            background: rgba(255,255,255,0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .site-header.scrolled {
            background: rgba(255,255,255,0.97);
            box-shadow: 0 2px 16px rgba(0,0,0,0.05);
        }
        .header-inner {
            margin: 0 auto;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            text-decoration: none;
        }
        .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 3px 10px rgba(52,168,83,0.28);
        }
        .brand-name {
            font-family: var(--heading);
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
        }
        .brand-name span { color: var(--green); }
        .nav-links {
            display: flex; list-style: none; gap: 1.75rem;
        }
        .nav-links a {
            font-size: 0.85rem; font-weight: 500;
            color: var(--gray-500); text-decoration: none;
            transition: color 0.2s;
        }
        .nav-links a:hover { color: var(--green); }
        .header-btns { display: flex; align-items: center; gap: 0.65rem; }

        /* ════════════════════════════════════
           HERO — centered single column
        ════════════════════════════════════ */
        .hero {
            padding: 8.5rem 1.5rem 5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        /* Subtle dot grid background */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle, var(--rx-border) 1px, transparent 1px);
            background-size: 28px 28px;
            opacity: 0.45;
            z-index: 0;
        }

        /* Top green glow blob */
        .hero::after {
            content: '';
            position: absolute;
            top: -160px; left: 50%;
            transform: translateX(-50%);
            width: 700px; height: 500px;
            background: radial-gradient(ellipse at center, rgba(52,168,83,0.1) 0%, transparent 68%);
            z-index: 0;
            pointer-events: none;
        }

        .hero-inner {
            position: relative;
            z-index: 1;
            max-width: 760px;
            margin: 0 auto;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--green-light);
            border: 1px solid var(--green-border);
            color: var(--rx-deep-blue);
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            padding: 0.38rem 0.9rem;
            border-radius: 999px;
            margin-bottom: 1.75rem;
            animation: fadeDown 0.5s ease both;
        }

        .hero-eyebrow-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--green);
            animation: pulse 2s ease infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(52,168,83,0.4); }
            50%       { box-shadow: 0 0 0 5px rgba(52,168,83,0); }
        }

        .hero h1 {
            font-family: var(--heading);
            font-size: clamp(2.4rem, 5vw, 3.8rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.04em;
            color: var(--gray-900);
            margin-bottom: 1.4rem;
            animation: fadeUp 0.5s ease 0.1s both;
        }

        .hero h1 em {
            font-style: normal;
            position: relative;
            color: var(--green);
        }

        /* Underline squiggle on highlighted word */
        .hero h1 em::after {
            content: '';
            position: absolute;
            left: 0; bottom: -4px;
            width: 100%; height: 4px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 8'%3E%3Cpath d='M0 4 Q15 0 30 4 Q45 8 60 4 Q75 0 90 4 Q105 8 120 4' fill='none' stroke='%2334A853' stroke-width='2.5' stroke-linecap='round'/%3E%3C/svg%3E") repeat-x center / 60px 4px;
            opacity: 0.7;
        }

        .hero-sub {
            font-size: 1.05rem;
            color: var(--gray-500);
            line-height: 1.7;
            max-width: 560px;
            margin: 0 auto 2.5rem;
            font-weight: 400;
            animation: fadeUp 0.5s ease 0.2s both;
        }

        .hero-ctas {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            flex-wrap: wrap;
            margin-bottom: 3.5rem;
            animation: fadeUp 0.5s ease 0.3s both;
        }

        /* Social proof strip */
        .hero-proof {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            flex-wrap: wrap;
            animation: fadeUp 0.5s ease 0.4s both;
        }

        .hero-proof-item {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-500);
        }

        .hero-proof-icon {
            color: var(--green);
        }

        .hero-proof-sep {
            width: 4px; height: 4px;
            border-radius: 50%;
            background: var(--gray-300);
        }

        /* Hero dashboard preview card */
        .hero-preview {
            margin-top: 4rem;
            position: relative;
            z-index: 1;
            animation: fadeUp 0.6s ease 0.5s both;
        }

        .hero-preview-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg), 0 0 0 1px rgba(52,168,83,0.04);
            padding: 1.5rem;
            max-width: 780px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        /* Gradient fade at bottom of preview card */
        .hero-preview-card::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 80px;
            background: linear-gradient(to bottom, transparent, rgba(255,255,255,0.95));
            pointer-events: none;
        }

        .preview-topbar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-100);
        }
        .preview-dot { width: 10px; height: 10px; border-radius: 50%; }
        .preview-dot.r { background: #FF5F56; }
        .preview-dot.y { background: #FFBD2E; }
        .preview-dot.g { background: var(--rx-deep-blue); }
        .preview-url-bar {
            flex: 1;
            height: 22px;
            background: var(--gray-100);
            border-radius: 6px;
            margin-left: 0.5rem;
        }

        /* Metric cards in preview */
        .preview-metrics {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .preview-metric {
            background: var(--gray-50);
            border: 1px solid var(--gray-100);
            border-radius: 12px;
            padding: 0.75rem;
        }
        .preview-metric-label {
            font-size: 0.6rem;
            font-weight: 700;
            color: var(--gray-400);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.25rem;
        }
        .preview-metric-value {
            font-family: var(--heading);
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.03em;
        }
        .preview-metric-value.green { color: var(--green); }
        .preview-metric-sub {
            font-size: 0.55rem;
            color: var(--gray-400);
            margin-top: 0.15rem;
        }

        /* Chart bars in preview */
        .preview-chart {
            background: var(--gray-50);
            border: 1px solid var(--gray-100);
            border-radius: 12px;
            padding: 1rem 1rem 0.5rem;
        }
        .preview-chart-label {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--gray-500);
            margin-bottom: 0.75rem;
        }
        .preview-chart-bars {
            display: flex;
            align-items: flex-end;
            gap: 5px;
            height: 60px;
        }
        .preview-bar {
            flex: 1;
            border-radius: 4px 4px 0 0;
            background: var(--green-mid);
        }
        .preview-bar.active {
            background: linear-gradient(to top, var(--green-dark), var(--green));
        }
        .preview-chart-days {
            display: flex;
            justify-content: space-between;
            padding-top: 0.4rem;
            font-size: 0.55rem;
            color: var(--gray-400);
            font-weight: 600;
        }

        /* Floating review card */
        .floating-review {
            position: absolute;
            bottom: -16px;
            right: -12px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            padding: 0.75rem 1rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            width: 210px;
            text-align: left;
            animation: floatCard 4s ease-in-out infinite alternate;
        }

        @keyframes floatCard {
            from { transform: translateY(0px); }
            to   { transform: translateY(-8px); }
        }

        .floating-review-stars {
            color: var(--yellow);
            font-size: 0.75rem;
            margin-bottom: 0.3rem;
        }

        .floating-review-text {
            font-size: 0.68rem;
            color: var(--gray-600);
            line-height: 1.4;
            font-style: italic;
        }

        .floating-review-ai {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            margin-top: 0.4rem;
            font-size: 0.58rem;
            font-weight: 700;
            color: var(--green);
            background: var(--green-light);
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
        }

        /* ════════════════════════════════════
           ANIMATIONS
        ════════════════════════════════════ */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ════════════════════════════════════
           SECTION COMMONS
        ════════════════════════════════════ */
        .section-label {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--green);
            margin-bottom: 0.75rem;
        }

        .section-heading {
            font-family: var(--heading);
            font-size: clamp(1.8rem, 3.5vw, 2.5rem);
            font-weight: 800;
            letter-spacing: -0.035em;
            color: var(--gray-900);
            line-height: 1.15;
            margin-bottom: 0.85rem;
        }

        .section-heading span {
            color: var(--green);
        }

        .section-sub {
            font-size: 0.95rem;
            color: var(--gray-500);
            line-height: 1.65;
            max-width: 520px;
        }

        .section-header-centered {
            text-align: center;
            margin-bottom: 3.5rem;
        }

        .section-header-centered .section-sub {
            margin: 0 auto;
        }

        /* ════════════════════════════════════
           TRUST BAR
        ════════════════════════════════════ */
        .trust-bar {
            background: var(--gray-50);
            border-top: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
            padding: 1.25rem 1.5rem;
        }
        .trust-bar-inner {
            max-width: 1160px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2.5rem;
            flex-wrap: wrap;
        }
        .trust-bar-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--gray-500);
        }
        .trust-bar-item svg { color: var(--green); flex-shrink: 0; }

        /* ════════════════════════════════════
           FEATURES
        ════════════════════════════════════ */
        .features-section {
            padding: 6rem 1.5rem;
            max-width: 1160px;
            margin: 0 auto;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
        }

        @media (max-width: 1024px) { .features-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px)  { .features-grid { grid-template-columns: 1fr; } }

        .feature-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem 1.5rem;
            transition: all 0.22s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--green), var(--rx-steel-blue));
            transform: scaleX(0);
            transition: transform 0.25s ease;
            transform-origin: left;
        }

        .feature-card:hover {
            border-color: var(--green-border);
            box-shadow: var(--shadow-md);
            transform: translateY(-3px);
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-emoji {
            font-size: 2rem;
            margin-bottom: 1rem;
            display: block;
            line-height: 1;
        }

        .feature-card h3 {
            font-family: var(--heading);
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            margin-bottom: 0.5rem;
        }

        .feature-card p {
            font-size: 0.84rem;
            color: var(--gray-500);
            line-height: 1.6;
        }

        /* ════════════════════════════════════
           HOW IT WORKS
        ════════════════════════════════════ */
        .how-section {
            padding: 6rem 1.5rem;
            background: var(--gray-50);
            border-top: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
        }
        .how-inner { max-width: 1160px; margin: 0 auto; }

        .how-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            position: relative;
        }

        @media (max-width: 900px) { .how-steps { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 540px) { .how-steps { grid-template-columns: 1fr; } }

        .how-steps::before {
            content: '';
            position: absolute;
            top: 25px;
            left: calc(12.5% + 25px);
            right: calc(12.5% + 25px);
            height: 1px;
            background: linear-gradient(90deg, var(--green-border), var(--green), var(--green-border));
            opacity: 0.6;
        }

        @media (max-width: 900px) { .how-steps::before { display: none; } }

        .how-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.85rem;
        }

        .how-step-num {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: var(--white);
            border: 2px solid var(--green-border);
            color: var(--green);
            font-family: var(--heading);
            font-size: 1.2rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
        }

        .how-step:hover .how-step-num {
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: var(--white);
            border-color: transparent;
            box-shadow: var(--shadow-green);
        }

        .how-step h3 {
            font-family: var(--heading);
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.02em;
        }

        .how-step p {
            font-size: 0.83rem;
            color: var(--gray-500);
            line-height: 1.55;
        }

        /* ════════════════════════════════════
           PRICING
        ════════════════════════════════════ */
        .pricing-section {
            padding: 6rem 1.5rem;
            max-width: 1160px;
            margin: 0 auto;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            align-items: stretch;
        }

        @media (max-width: 900px) {
            .pricing-grid { grid-template-columns: 1fr; max-width: 440px; margin: 0 auto; }
        }

        .pricing-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: 2rem 1.75rem;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all 0.2s ease;
        }

        .pricing-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-3px);
        }

        .pricing-card.pro {
            border-color: var(--green);
            box-shadow: var(--shadow-green);
        }

        .pricing-card.coming-soon {
            opacity: 0.72;
            border-style: dashed;
        }

        .pricing-popular-tag {
            position: absolute;
            top: -13px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: var(--rx-white);
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            padding: 0.28rem 0.85rem;
            border-radius: 999px;
            white-space: nowrap;
            box-shadow: 0 3px 10px rgba(52,168,83,0.3);
        }

        .coming-soon-tag {
            position: absolute;
            top: -13px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--yellow);
            color: #78350F;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            padding: 0.28rem 0.85rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .pricing-tier-label {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--gray-400);
            margin-bottom: 0.5rem;
        }

        .pricing-card.pro .pricing-tier-label { color: var(--green); }

        .pricing-name {
            font-family: var(--heading);
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.025em;
            margin-bottom: 0.5rem;
        }

        .pricing-price {
            display: flex;
            align-items: baseline;
            gap: 0.2rem;
            margin-bottom: 0.3rem;
        }

        .pricing-currency { font-size: 1.2rem; font-weight: 700; color: var(--gray-900); }
        .pricing-amount   {
            font-family: var(--heading);
            font-size: 2.75rem; font-weight: 800;
            color: var(--gray-900); letter-spacing: -0.05em;
        }
        .pricing-period   { font-size: 0.82rem; color: var(--gray-400); font-weight: 500; }
        .pricing-desc     { font-size: 0.8rem; color: var(--gray-400); margin-bottom: 1.5rem; }

        .pricing-divider { height: 1px; background: var(--gray-100); margin-bottom: 1.25rem; }

        .pricing-features {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
            flex: 1;
            margin-bottom: 1.75rem;
        }

        .pricing-feature {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            font-size: 0.83rem;
            color: var(--gray-600);
            line-height: 1.4;
        }

        .pricing-feature svg { flex-shrink: 0; margin-top: 1px; }
        .pricing-feature.check svg { color: var(--green); }
        .pricing-feature.cross { color: var(--gray-400); }
        .pricing-feature.cross svg { color: var(--gray-300); }
        .pricing-feature.warn { color: #92400E; }
        .pricing-feature.warn svg { color: var(--yellow); }

        /* ════════════════════════════════════
           FAQ
        ════════════════════════════════════ */
        .faq-section {
            padding: 6rem 1.5rem;
            background: var(--gray-50);
            border-top: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
        }
        .faq-inner { max-width: 700px; margin: 0 auto; }

        .faq-list { display: flex; flex-direction: column; gap: 0.75rem; }

        .faq-item {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            transition: border-color 0.2s;
        }

        .faq-item:hover { border-color: var(--green-border); }

        .faq-item.open {
            border-color: var(--green-border);
            box-shadow: 0 2px 12px rgba(52,168,83,0.08);
        }

        .faq-trigger {
            width: 100%;
            padding: 1.1rem 1.25rem;
            background: none;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            font-family: var(--heading);
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
            text-align: left;
            letter-spacing: -0.01em;
            transition: color 0.2s;
        }

        .faq-item.open .faq-trigger { color: var(--green); }

        .faq-icon {
            width: 22px; height: 22px;
            border: 1.5px solid var(--gray-300);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s;
            color: var(--gray-400);
            font-size: 0.85rem;
        }

        .faq-item.open .faq-icon {
            border-color: var(--green);
            color: var(--green);
            transform: rotate(45deg);
        }

        .faq-body {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .faq-body p {
            padding: 0 1.25rem 1.25rem;
            font-size: 0.85rem;
            color: var(--gray-500);
            line-height: 1.65;
        }

        /* ════════════════════════════════════
           FINAL CTA
        ════════════════════════════════════ */
        .final-cta-section {
            padding: 6rem 1.5rem;
            max-width: 1160px;
            margin: 0 auto;
        }

        .final-cta-card {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 60%, var(--rx-navy) 100%);
            border-radius: var(--radius-xl);
            padding: 4.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-green);
        }

        .final-cta-card::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border-radius: 50%;
            background: rgba(255,255,255,0.07);
        }

        .final-cta-card::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
        }

        .final-cta-card h2 {
            font-family: var(--heading);
            font-size: clamp(1.8rem, 4vw, 2.75rem);
            font-weight: 800;
            color: var(--white);
            letter-spacing: -0.04em;
            margin-bottom: 0.85rem;
            position: relative;
            z-index: 1;
        }

        .final-cta-card p {
            font-size: 1rem;
            color: rgba(255,255,255,0.82);
            max-width: 520px;
            margin: 0 auto 2.5rem;
            line-height: 1.65;
            position: relative;
            z-index: 1;
        }

        .final-cta-btns {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            flex-wrap: wrap;
            position: relative;
            z-index: 1;
        }

        /* ════════════════════════════════════
           FOOTER
        ════════════════════════════════════ */
        .site-footer {
            background: var(--white);
            border-top: 1px solid var(--gray-100);
            padding: 4rem 1.5rem 2rem;
        }

        .footer-inner {
            max-width: 1160px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.8fr 1fr 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }

        @media (max-width: 900px) {
            .footer-inner { grid-template-columns: 1fr 1fr; gap: 2rem; }
        }
        @media (max-width: 540px) {
            .footer-inner { grid-template-columns: 1fr; }
        }

        .footer-brand-tagline {
            font-size: 0.82rem;
            color: var(--gray-400);
            margin-top: 0.75rem;
            max-width: 220px;
            line-height: 1.55;
        }

        .footer-col h4 {
            font-family: var(--heading);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--gray-400);
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .footer-links a {
            font-size: 0.84rem;
            color: var(--gray-500);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .footer-links a:hover { color: var(--green); }

        .footer-bottom {
            max-width: 1160px;
            margin: 0 auto;
            border-top: 1px solid var(--gray-100);
            padding-top: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .footer-copy { font-size: 0.78rem; color: var(--gray-400); }

        .footer-legal { display: flex; gap: 1.25rem; }
        .footer-legal a {
            font-size: 0.78rem;
            color: var(--gray-400);
            text-decoration: none;
            transition: color 0.2s;
        }
        .footer-legal a:hover { color: var(--green); }

        /* ════════════════════════════════════
           BUTTONS
        ════════════════════════════════════ */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.65rem 1.35rem;
            border-radius: var(--radius-sm);
            font-family: var(--body);
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.18s ease;
            white-space: nowrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--green) 0%, var(--green-dark) 100%);
            color: var(--white);
            box-shadow: 0 4px 14px rgba(52,168,83,0.28);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(52,168,83,0.38);
            transform: translateY(-1px);
        }

        .btn-primary:active { transform: scale(0.98); }

        .btn-ghost {
            background: var(--white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }

        .btn-ghost:hover {
            border-color: var(--green-border);
            color: var(--green);
            background: var(--green-light);
        }

        .btn-white {
            background: var(--white);
            color: var(--green-dark);
            box-shadow: 0 4px 14px rgba(0,0,0,0.1);
        }

        .btn-white:hover {
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }

        .btn-white-outline {
            background: transparent;
            color: rgba(255,255,255,0.9);
            border: 1.5px solid rgba(255,255,255,0.35);
        }

        .btn-white-outline:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.7);
            color: var(--white);
        }

        .btn-lg { padding: 0.85rem 2rem; font-size: 0.95rem; border-radius: var(--radius-sm); }

        /* Checkmark icon inline */
        .check-icon { flex-shrink: 0; }

        /* ════════════════════════════════════
           RESPONSIVE NAV
        ════════════════════════════════════ */
        @media (max-width: 768px) {
            .nav-links { display: none; }
            .hero { padding: 7.5rem 1.25rem 4rem; }
            .preview-metrics { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>

<!-- ═══════ HEADER ═══════ -->
<header class="site-header" id="site-header">
    <div class="header-inner">
        <a href="#" class="brand">
            <div class="brand-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span class="brand-name">Reviqx <span>AI</span></span>
        </a>

        <nav><ul class="nav-links">
            <li><a href="#features">Features</a></li>
            <li><a href="#how-it-works">How It Works</a></li>
            <li><a href="#pricing">Pricing</a></li>
            <li><a href="#faqs">FAQs</a></li>
        </ul></nav>

        <div class="header-btns">
            <a href="index.php?route=login" class="btn btn-ghost">Login</a>
            <a href="index.php?route=business/onboard" class="btn btn-primary">Start Free →</a>
        </div>
    </div>
</header>

<!-- ═══════ HERO ═══════ -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-eyebrow">
            <span class="hero-eyebrow-dot"></span>
            Trusted by 500+ Local Businesses
        </div>

        <h1>More Google Reviews,<br><em>Zero Extra Work</em></h1>

        <p class="hero-sub">
            A smart QR funnel guides happy customers to leave a Google review in 30 seconds — and quietly captures unhappy ones so you can fix it before it's public.
        </p>

        <div class="hero-ctas">
            <a href="index.php?route=business/onboard" class="btn btn-primary btn-lg">
                Start for Free
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a href="#how-it-works" class="btn btn-ghost btn-lg">See How It Works</a>
        </div>

        <div class="hero-proof">
            <div class="hero-proof-item">
                <svg class="hero-proof-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                No credit card needed
            </div>
            <div class="hero-proof-sep"></div>
            <div class="hero-proof-item">
                <svg class="hero-proof-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                Setup in 2 minutes
            </div>
            <div class="hero-proof-sep"></div>
            <div class="hero-proof-item">
                <svg class="hero-proof-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                Works on any device
            </div>
        </div>

        <!-- Hero dashboard preview -->
        <div class="hero-preview">
            <div class="hero-preview-card">
                <div class="preview-topbar">
                    <span class="preview-dot r"></span>
                    <span class="preview-dot y"></span>
                    <span class="preview-dot g"></span>
                    <div class="preview-url-bar"></div>
                </div>
                <div class="preview-metrics">
                    <div class="preview-metric">
                        <div class="preview-metric-label">Funnel Clicks</div>
                        <div class="preview-metric-value">1,482</div>
                        <div class="preview-metric-sub">This month</div>
                    </div>
                    <div class="preview-metric">
                        <div class="preview-metric-label">Redirects</div>
                        <div class="preview-metric-value green">342</div>
                        <div class="preview-metric-sub">Sent to Google</div>
                    </div>
                    <div class="preview-metric">
                        <div class="preview-metric-label">Conversion</div>
                        <div class="preview-metric-value green">84.6%</div>
                        <div class="preview-metric-sub">Click → review</div>
                    </div>
                    <div class="preview-metric">
                        <div class="preview-metric-label">Intercepted</div>
                        <div class="preview-metric-value">12</div>
                        <div class="preview-metric-sub">Neg. feedback</div>
                    </div>
                </div>
                <div class="preview-chart">
                    <div class="preview-chart-label">Weekly Review Generation</div>
                    <div class="preview-chart-bars">
                        <div class="preview-bar" style="height:38%"></div>
                        <div class="preview-bar" style="height:55%"></div>
                        <div class="preview-bar" style="height:48%"></div>
                        <div class="preview-bar active" style="height:82%"></div>
                        <div class="preview-bar" style="height:70%"></div>
                        <div class="preview-bar active" style="height:90%"></div>
                        <div class="preview-bar" style="height:75%"></div>
                    </div>
                    <div class="preview-chart-days">
                        <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                    </div>
                </div>

                <!-- Floating review card -->
                <div class="floating-review">
                    <div class="floating-review-stars">★★★★★</div>
                    <div class="floating-review-text">"Great food and friendly staff. Will definitely come back!"</div>
                    <div class="floating-review-ai">✨ Drafted by AI</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════ TRUST BAR ═══════ -->
<div class="trust-bar">
    <div class="trust-bar-inner">
        <div class="trust-bar-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Smart Review Funnels
        </div>
        <div class="trust-bar-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="5" height="5"/><rect x="16" y="3" width="5" height="5"/><rect x="3" y="16" width="5" height="5"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/></svg>
            Custom QR Flyers
        </div>
        <div class="trust-bar-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            AI Review Replies
        </div>
        <div class="trust-bar-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            Real-Time Analytics
        </div>
        <div class="trust-bar-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Negative Review Shield
        </div>
    </div>
</div>

<!-- ═══════ FEATURES ═══════ -->
<section class="features-section" id="features">
    <div class="section-header-centered">
        <span class="section-label">What It Does For You</span>
        <h2 class="section-heading">Everything a Business Owner<br><span>Actually Needs</span></h2>
        <p class="section-sub">No tech skills, no manual chasing. Reviqx AI handles the whole review loop so you can focus on running your business.</p>
    </div>

    <div class="features-grid">
        <div class="feature-card">
            <span class="feature-emoji">📲</span>
            <h3>Customers Scan & Review in 30 Seconds</h3>
            <p>Put a QR code on your table or counter. Customer scans it, picks a star rating, and posts a review to Google — faster than ordering a coffee.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">🛡️</span>
            <h3>Unhappy Customers Stay Private</h3>
            <p>When someone rates 1–3 stars, they're taken to a private feedback form instead of Google. You get to fix it before a bad review goes live.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">🤖</span>
            <h3>AI Writes the Review For Them</h3>
            <p>Customers pick from 3 ready-made review drafts — natural language, with typos and short forms included so it reads like a real human wrote it. They just copy and post.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">💬</span>
            <h3>Reply to Every Review Instantly</h3>
            <p>Get a professional, personalized reply drafted for every new Google review in one click. No more copy-pasting the same "Thank you!" response.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">🎨</span>
            <h3>Print-Ready QR Flyers in Your Branding</h3>
            <p>Design a beautiful table card or poster in minutes. Add your logo, pick a colour theme, and download or print it right from your dashboard.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">✍️</span>
            <h3>Reviews That Sound 100% Human</h3>
            <p>The AI drafts use everyday language, common abbreviations, natural emojis 😊, and the occasional small spelling variation — so Google never flags them.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">📊</span>
            <h3>See Exactly What's Working</h3>
            <p>Your dashboard shows how many people scanned, how many left a review, and how many complaints you caught privately — updated live every day.</p>
        </div>
        <div class="feature-card">
            <span class="feature-emoji">⭐</span>
            <h3>Climb Higher on Google Maps</h3>
            <p>More genuine reviews = higher local ranking = more customers finding you organically. Reviqx AI is the fastest legal way to grow your rating.</p>
        </div>
    </div>
</section>

<!-- ═══════ HOW IT WORKS ═══════ -->
<section class="how-section" id="how-it-works">
    <div class="how-inner">
        <div class="section-header-centered">
            <span class="section-label">The Process</span>
            <h2 class="section-heading">Set Up Once,<br><span>Reviews Keep Coming</span></h2>
            <p class="section-sub" style="margin:0 auto;">The whole thing runs on autopilot after your 2-minute setup.</p>
        </div>

        <div class="how-steps">
            <div class="how-step">
                <div class="how-step-num">1</div>
                <h3>Add Your Business</h3>
                <p>Search your business name, confirm your location, and you're in. Takes under 2 minutes.</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">2</div>
                <h3>Print Your QR Flyer</h3>
                <p>Customise and download a branded table card or counter poster. Place it anywhere customers see it.</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">3</div>
                <h3>Customer Scans & Rates</h3>
                <p>Happy customers go straight to Google with an AI draft ready to paste. Unhappy ones get a private form.</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">4</div>
                <h3>Watch Your Rating Grow</h3>
                <p>More 5-star reviews roll in, your Map ranking climbs, and you get more customers — automatically.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════ PRICING ═══════ -->
<section class="pricing-section" id="pricing">
    <div class="section-header-centered">
        <span class="section-label">Pricing</span>
        <h2 class="section-heading">Simple, Honest <span>Pricing</span></h2>
        <p class="section-sub" style="margin: 0 auto;">Start free. Upgrade when you're ready to grow faster.</p>
    </div>

    <div class="pricing-grid">

        <!-- FREE -->
        <div class="pricing-card">
            <div class="pricing-tier-label">Free Forever</div>
            <div class="pricing-name">Starter</div>
            <div class="pricing-price">
                <span class="pricing-currency">₹</span>
                <span class="pricing-amount">0</span>
                <span class="pricing-period">/month</span>
            </div>
            <div class="pricing-desc">Get started at no cost. No card needed.</div>
            <div class="pricing-divider"></div>
            <ul class="pricing-features">
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    1 business location
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Smart review funnel
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Standard QR flyer download
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Basic funnel analytics
                </li>
                <li class="pricing-feature warn">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    Ads may be shown on your funnel page
                </li>
                <li class="pricing-feature cross">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    No AI review replies
                </li>
                <li class="pricing-feature cross">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    No customer support
                </li>
                <li class="pricing-feature cross">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Bring your own AI key
                </li>
            </ul>
            <a href="index.php?route=business/onboard" class="btn btn-ghost" style="width:100%;justify-content:center;">Get Started Free</a>
        </div>

        <!-- PRO MONTHLY -->
        <div class="pricing-card pro">
            <div class="pricing-popular-tag">Most Popular</div>
            <div class="pricing-tier-label">Pro Monthly</div>
            <div class="pricing-name">Professional</div>
            <div class="pricing-price">
                <span class="pricing-currency">₹</span>
                <span class="pricing-amount">149</span>
                <span class="pricing-period">/month</span>
            </div>
            <div class="pricing-desc">Everything you need to grow your reviews fast.</div>
            <div class="pricing-divider"></div>
            <ul class="pricing-features">
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Up to 3 business locations
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Smart review funnel
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Custom branded QR flyers
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    AI review draft generation
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    AI-powered review replies
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Advanced analytics dashboard
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    No ads — ever
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Priority support
                </li>
            </ul>
            <a href="index.php?route=business/onboard" class="btn btn-primary" style="width:100%;justify-content:center;">Get QR</a>
        </div>

        <!-- PRO YEARLY — COMING SOON -->
        <div class="pricing-card coming-soon">
            <div class="coming-soon-tag">⏳ Coming Soon</div>
            <div class="pricing-tier-label">Best Value</div>
            <div class="pricing-name">Pro Yearly</div>
            <div class="pricing-price">
                <span class="pricing-currency">₹</span>
                <span class="pricing-amount">1,199</span>
                <span class="pricing-period">/year</span>
            </div>
            <div class="pricing-desc">Save ₹589 vs monthly — billed once a year.</div>
            <div class="pricing-divider"></div>
            <ul class="pricing-features">
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Everything in Pro Monthly
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Up to 5 business locations
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Unlimited AI review replies
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Custom branded flyers
                </li>
                <li class="pricing-feature check">
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Dedicated account manager
                </li>
            </ul>
            <button class="btn btn-ghost" style="width:100%;justify-content:center;cursor:not-allowed;opacity:0.6;" disabled>Notify Me When Live</button>
        </div>

    </div>
</section>

<!-- ═══════ FAQ ═══════ -->
<section class="faq-section" id="faqs">
    <div class="faq-inner">
        <div class="section-header-centered">
            <span class="section-label">FAQ</span>
            <h2 class="section-heading">Quick <span>Answers</span></h2>
        </div>

        <div class="faq-list">
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    How does the review funnel actually work?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>Customers scan your QR code, tap their star rating, and — if they're happy (4–5 stars) — they see an AI-drafted review ready to copy. They paste it on Google in one tap. If they're unhappy (1–3 stars), they're taken to a private feedback form instead, keeping bad reviews off Google.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    Will the AI-written reviews get flagged by Google?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>No. The drafts are written to sound like a real customer — with natural phrasing, casual language, relevant emojis, and minor imperfections. The customer also reads and chooses the one they like before posting, so it's genuinely their voice. Google has no issue with this.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    Do I need any technical knowledge to set this up?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>Not at all. Search your business name, confirm it from the dropdown, and you're done. Your QR code and funnel page are generated automatically. Printing your flyer takes another 2 minutes.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    What does "ads may be shown" on the Free plan mean?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>On the free plan, your funnel page may display a small Reviqx AI branding banner or partner ad at the bottom. It does not affect the customer experience or review flow. Upgrade to Pro to remove all ads and branding.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    Can I manage more than one business location?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>Yes. The Pro Monthly plan supports up to 3 locations, and the upcoming Pro Yearly plan will support up to 5. Each location gets its own QR code, funnel, and analytics dashboard.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-trigger" onclick="toggleFaq(this)">
                    What's included in the Pro plan that's not in Free?
                    <span class="faq-icon">+</span>
                </button>
                <div class="faq-body"><p>Pro gives you AI review reply generation, no ads on your funnel, up to 3 locations, priority support, custom branded flyers, and full access to advanced analytics. The free plan is designed for getting started — Pro is for growing.</p></div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════ FINAL CTA ═══════ -->
<section class="final-cta-section">
    <div class="final-cta-card">
        <h2>Start Getting More Reviews Today</h2>
        <p>Join hundreds of local businesses already using Reviqx AI to grow their Google ratings and attract more customers — automatically.</p>
        <div class="final-cta-btns">
            <a href="index.php?route=business/onboard" class="btn btn-white btn-lg">
                Start for Free
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a href="index.php?route=login" class="btn btn-white-outline btn-lg">Login</a>
        </div>
    </div>
</section>

<!-- ═══════ FOOTER ═══════ -->
<footer class="site-footer">
    <div class="footer-inner">
        <div>
            <a href="#" class="brand" style="margin-bottom:0.6rem;display:inline-flex;">
                <div class="brand-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
                <span class="brand-name" style="margin-left:0.55rem;">Reviqx <span>AI</span></span>
            </a>
            <p class="footer-brand-tagline">AI-Powered Google Review Growth System</p>
        </div>
        <div class="footer-col">
            <h4>Product</h4>
            <ul class="footer-links">
                <li><a href="#features">Features</a></li>
                <li><a href="#how-it-works">How It Works</a></li>
                <li><a href="#pricing">Pricing</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Support</h4>
            <ul class="footer-links">
                <li><a href="#faqs">FAQs</a></li>
                <li><a href="#">Contact Us</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Account</h4>
            <ul class="footer-links">
                <li><a href="index.php?route=login">Login</a></li>
                <li><a href="index.php?route=business/onboard">Sign Up Free</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p class="footer-copy">© 2026 Reviqx AI. All rights reserved.</p>
        <div class="footer-legal">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
        </div>
    </div>
</footer>

<script>
    // Scroll header
    window.addEventListener('scroll', () => {
        document.getElementById('site-header').classList.toggle('scrolled', window.scrollY > 40);
    });

    // FAQ accordion
    function toggleFaq(btn) {
        const item = btn.closest('.faq-item');
        const body = item.querySelector('.faq-body');
        const isOpen = item.classList.contains('open');

        document.querySelectorAll('.faq-item.open').forEach(el => {
            el.classList.remove('open');
            el.querySelector('.faq-body').style.maxHeight = null;
            el.querySelector('.faq-icon').textContent = '+';
        });

        if (!isOpen) {
            item.classList.add('open');
            body.style.maxHeight = body.scrollHeight + 'px';
            item.querySelector('.faq-icon').textContent = '+';
        }
    }
</script>
</body>
</html>