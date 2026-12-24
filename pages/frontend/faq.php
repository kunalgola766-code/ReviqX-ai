<?php
/**
 * faq.php
 * Public frequently asked questions page for ReviewFlow AI.
 */
global $config;

$seo_title = "Frequently Asked Questions | Reviqx AI Help Center";
$seo_description = "Find answers to common questions about Reviqx AI, Google Review generation, smart flyers, custom integrations, and billing options.";
$seo_keywords = "Reviqx AI faq, Google review software support, reputation management questions, qr review flyer setup";
$canonical_url = "/faq/";

// Schema Markup - FAQPage
$schema_json = json_encode([
    "@context" => "https://schema.org",
    "@type" => "FAQPage",
    "mainEntity" => [
        [
            "@type" => "Question",
            "name" => "How does Reviqx AI help my business get more Google reviews?",
            "acceptedAnswer" => [
                "@type" => "Answer",
                "text" => "Reviqx AI automates the review invitation loop. By placing printable QR codes (like A6 flyers) in key customer touchpoints, customers scan to open a mobile-friendly funnel. Happy customers receive AI review drafts to bypass writer's block, making it easy to post high-quality reviews on Google."
            ]
        ],
        [
            "@type" => "Question",
            "name" => "What is the smart review filtering system?",
            "acceptedAnswer" => [
                "@type" => "Answer",
                "text" => "To protect your business from negative public reviews, the funnel pre-filters experiences. If a customer rates their experience 4 or 5 stars, they are instantly guided to Google. If they rate 1 to 3 stars, they are routed to a private feedback form so they can express complaints directly to you, keeping constructive criticism offline."
            ]
        ],
        [
            "@type" => "Question",
            "name" => "Do customers have to write reviews from scratch?",
            "acceptedAnswer" => [
                "@type" => "Answer",
                "text" => "No! Reviqx AI generates five tailored review suggestions containing industry-specific keywords and appropriate emojis. Customers can select one, copy it with a single tap, and paste it directly into your Google Maps page."
            ]
        ],
        [
            "@type" => "Question",
            "name" => "Can I customize the print-ready flyers?",
            "acceptedAnswer" => [
                "@type" => "Answer",
                "text" => "Yes. Our dashboard includes a flyer customizer. You can modify background designs, rating incentive texts, primary branding colors, border styling, and download the print-ready PDF files instantly."
            ]
        ]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

include __DIR__ . '/header.php';
?>

    <style>
        html, body {
            overflow-x: hidden !important;
            max-width: 100%;
        }
        section {
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
        }
        .faq-hero {
            padding: 9rem 1.5rem 4rem;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        .faq-hero h1 {
            font-family: var(--font-heading);
            font-size: 3.5rem;
            font-weight: 900;
            line-height: 1.15;
            letter-spacing: -0.03em;
            color: var(--gray-900);
            margin-bottom: 1.5rem;
        }
        .faq-hero h1 span {
            background: var(--green-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .faq-hero p {
            font-size: 1.1rem;
            color: var(--gray-500);
            line-height: 1.7;
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto 6rem;
            padding: 0 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .faq-item {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }
        .faq-item:hover {
            border-color: var(--green-200);
            box-shadow: var(--shadow-md);
        }
        .faq-trigger {
            width: 100%;
            padding: 1.75rem 2rem;
            background: none;
            border: none;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            font-family: var(--font-heading);
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--gray-900);
            transition: color 0.2s ease;
        }
        .faq-trigger:focus {
            outline: none;
        }
        .faq-trigger span {
            margin-right: 1.5rem;
        }
        .faq-icon {
            font-size: 1.25rem;
            color: var(--green-500);
            transition: transform 0.3s ease;
            font-weight: 800;
            flex-shrink: 0;
        }
        .faq-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .faq-content-inner {
            padding: 0 2rem 2rem;
            color: var(--gray-500);
            font-size: 0.95rem;
            line-height: 1.7;
        }
        .faq-item.active .faq-trigger {
            color: var(--green-600);
        }
        .faq-item.active .faq-icon {
            transform: rotate(45deg);
        }
        .faq-item.active .faq-content {
            max-height: 500px;
        }

        .faq-cta {
            background: var(--white);
            border-top: 1px solid var(--gray-100);
            padding: 5rem 1.5rem;
            text-align: center;
        }
        .faq-cta-inner {
            max-width: 600px;
            margin: 0 auto;
        }
        .faq-cta-inner h2 {
            font-family: var(--font-heading);
            font-size: 2.25rem;
            font-weight: 800;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        .faq-cta-inner p {
            color: var(--gray-500);
            margin-bottom: 2.5rem;
            font-size: 1rem;
        }

        /* ── Mobile Responsive ── */
        @media (max-width: 640px) {
            .faq-hero {
                padding: 6.5rem 1rem 2.5rem;
            }
            .faq-hero h1 {
                font-size: 2.25rem;
            }
            .faq-hero p {
                font-size: 0.95rem;
            }
            .faq-container {
                padding: 0 1rem;
                margin-bottom: 3rem;
                gap: 1rem;
            }
            .faq-trigger {
                padding: 1.25rem 1.25rem;
                font-size: 1rem;
            }
            .faq-content-inner {
                padding: 0 1.25rem 1.5rem;
                font-size: 0.9rem;
            }
            .faq-cta {
                padding: 3.5rem 1rem;
            }
            .faq-cta-inner h2 {
                font-size: 1.65rem;
            }
            .btn {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
        }
        @media (max-width: 400px) {
            .faq-hero { padding: 6.2rem 0.75rem 2rem; }
            .faq-hero h1 { font-size: 1.85rem; }
        }
    </style>

    <!-- ═══════ HERO SECTION ═══════ -->
    <section class="faq-hero">
        <div class="hero-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            Frequently Asked Questions
        </div>
        <h1>Got Questions? We Have <span>Answers</span></h1>
        <p>Everything you need to know about setting up your Google Review funnel, customizing QR flyer designs, and managing your online reputation.</p>
    </section>

    <!-- ═══════ FAQ ACCORDION ═══════ -->
    <section class="faq-container">
        
        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>How does Reviqx AI help my business get more Google reviews?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    Reviqx AI automates the review invitation loop. By placing printable QR codes (like A6 flyers) in key customer touchpoints, customers scan to open a mobile-friendly funnel. Happy customers receive AI review drafts to bypass writer's block, making it easy to post high-quality reviews on Google.
                </div>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>What is the smart review filtering system?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    To protect your business from negative public reviews, the funnel pre-filters experiences. If a customer rates their experience 4 or 5 stars, they are instantly guided to Google. If they rate 1 to 3 stars, they are routed to a private feedback form so they can express complaints directly to you, keeping constructive criticism offline.
                </div>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>Do customers have to write reviews from scratch?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    No! Reviqx AI generates five tailored review suggestions containing industry-specific keywords and appropriate emojis. Customers can select one, copy it with a single tap, and paste it directly into your Google Maps page.
                </div>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>Can I customize the print-ready flyers?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    Yes. Our dashboard includes a flyer customizer. You can modify background designs, rating incentive texts, primary branding colors, border styling, and download the print-ready PDF files instantly.
                </div>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>Is there a contract or commitment?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    No. Our subscription services (like Pro Monthly) operate on a month-to-month basis. You can cancel, upgrade, or downgrade directly from your profile settings at any time without penalty.
                </div>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-trigger" onclick="toggleFaq(this)">
                <span>Will this improve my Google Maps ranking?</span>
                <span class="faq-icon">+</span>
            </button>
            <div class="faq-content">
                <div class="faq-content-inner">
                    Yes. Freshness, frequency, and keyword richness of reviews are primary ranking factors for the Google Local Pack (Google Maps). By consistently acquiring positive, keyword-rich reviews, your listing gains maximum visibility.
                </div>
            </div>
        </div>

    </section>

    <!-- ═══════ FAQ CTA ═══════ -->
    <section class="faq-cta">
        <div class="faq-cta-inner">
            <h2>Still have questions?</h2>
            <p>Our support team is happy to help you with your account setup, flyer printing, or general queries.</p>
            <a href="mailto:support@reviqxai.com" class="btn btn-primary btn-lg">Contact Our Support Team</a>
        </div>
    </section>

    <!-- Accordion Script -->
    <script>
        function toggleFaq(button) {
            const item = button.parentElement;
            const content = button.nextElementSibling;
            
            // Toggle active class
            if (item.classList.contains('active')) {
                item.classList.remove('active');
                content.style.maxHeight = null;
            } else {
                // Close others
                document.querySelectorAll('.faq-item').forEach(el => {
                    el.classList.remove('active');
                    el.querySelector('.faq-content').style.maxHeight = null;
                });
                
                item.classList.add('active');
                content.style.maxHeight = content.scrollHeight + "px";
            }
        }
    </script>

<?php
include __DIR__ . '/footer.php';
?>
