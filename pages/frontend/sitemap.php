<?php
/**
 * sitemap.php
 * HTML sitemap directory page.
 */
$seo_title = "HTML Sitemap & Navigation Directory | Reviqx AI";
$seo_description = "Browse all public pages, features, pricing tiers, AI vs normal QR comparison, and legal policies on Reviqx AI.";
$seo_keywords = "Reviqx AI sitemap, website navigation directory, local review pages index";
$canonical_url = "/sitemap/";

include __DIR__ . '/header.php';
?>

    <style>
        .sitemap-container {
            max-width: 960px;
            margin: 8.5rem auto 6rem;
            padding: 0 1.5rem;
        }
        .sitemap-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 3.5rem;
            box-shadow: var(--shadow-sm);
        }
        .sitemap-card h1 {
            font-family: var(--font-heading);
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--gray-900);
            margin-top: 0;
            margin-bottom: 0.75rem;
            letter-spacing: -0.03em;
        }
        .sitemap-intro {
            color: var(--gray-500);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 2.5rem;
        }
        .sitemap-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2.5rem;
        }
        .sitemap-col h2 {
            font-family: var(--font-heading);
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--gray-900);
            border-bottom: 2px solid var(--green-500);
            padding-bottom: 0.5rem;
            margin-top: 0;
            margin-bottom: 1.15rem;
            letter-spacing: -0.01em;
        }
        .sitemap-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .sitemap-list a {
            font-size: 0.88rem;
            color: var(--gray-600);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .sitemap-list a:hover {
            color: var(--green-600);
            text-decoration: underline;
        }
        .sitemap-list a i {
            color: var(--green-500);
            font-size: 0.75rem;
        }

        @media (max-width: 640px) {
            .sitemap-container {
                margin: 6.5rem auto 3rem;
                padding: 0 1rem;
            }
            .sitemap-card {
                padding: 1.75rem 1.25rem;
            }
            .sitemap-card h1 {
                font-size: 1.85rem;
            }
            .sitemap-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
        }
    </style>

    <div class="sitemap-container">
        <div class="sitemap-card">
            <h1>Sitemap Directory</h1>
            <p class="sitemap-intro">Explore all public pages, tools, comparisons, and documentation available across the Reviqx AI platform.</p>
            
            <div class="sitemap-grid">
                
                <!-- Col 1: Core Pages & Features -->
                <div class="sitemap-col">
                    <h2>Platform &amp; Solutions</h2>
                    <ul class="sitemap-list">
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/"><i class="fa-solid fa-chevron-right"></i> Homepage</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/vs-normal-qr/"><i class="fa-solid fa-chevron-right"></i> Reviqx AI vs Normal QR Codes</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/features/"><i class="fa-solid fa-chevron-right"></i> Platform Features Overview</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/business-analyzer/"><i class="fa-solid fa-chevron-right"></i> AI SEO Business Analyzer</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/pricing/"><i class="fa-solid fa-chevron-right"></i> Pricing</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/how-it-works/"><i class="fa-solid fa-chevron-right"></i> How the 4-Step Funnel Works</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/growing-businesses/"><i class="fa-solid fa-chevron-right"></i> Growing Businesses Spotlight</a></li>
                    </ul>
                </div>

                <!-- Col 2: Resources, Account & Legal -->
                <div class="sitemap-col">
                    <h2>Resources &amp; Legal</h2>
                    <ul class="sitemap-list">
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/about/"><i class="fa-solid fa-chevron-right"></i> About Us &amp; Company Mission</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/faq/"><i class="fa-solid fa-chevron-right"></i> Frequently Asked Questions (FAQ)</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/login/"><i class="fa-solid fa-chevron-right"></i> Operator Sign In</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/"><i class="fa-solid fa-chevron-right"></i> Get QR</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/forgot-password/"><i class="fa-solid fa-chevron-right"></i> Account Recovery &amp; Password Reset</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/privacy-policy/"><i class="fa-solid fa-chevron-right"></i> Privacy Policy</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/terms-of-service/"><i class="fa-solid fa-chevron-right"></i> Terms of Service</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/refund-policy/"><i class="fa-solid fa-chevron-right"></i> No Refund &amp; Cancellation Policy</a></li>
                        <li><a href="<?php echo htmlspecialchars($config['app_url']); ?>/cookie-policy/"><i class="fa-solid fa-chevron-right"></i> Cookie Policy</a></li>
                    </ul>
                </div>

            </div>
        </div>
    </div>

<?php
include __DIR__ . '/footer.php';
?>
