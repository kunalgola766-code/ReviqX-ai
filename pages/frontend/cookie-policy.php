<?php
/**
 * cookie-policy.php
 * Public website cookie policy and tracking disclosure page for ReviewFlow AI.
 */
$seo_title = "Cookie Policy | Reviqx AI Reputation Automation";
$seo_description = "Learn how Reviqx AI uses cookies to deliver seamless Google review funnels, personalized review assistance, and secure account management.";
$seo_keywords = "Reviqx AI cookie policy, website cookies, session security, gdpr cookie disclosure, tracking preferences";
$canonical_url = "/cookie-policy/";

include __DIR__ . '/header.php';
?>

    <style>
        .legal-page-container {
            max-width: 800px;
            margin: 9rem auto 5rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 3.5rem;
            box-sizing: border-box;
        }
        .legal-page-container h1 {
            font-family: var(--font-heading);
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--gray-900);
            margin-top: 0;
            margin-bottom: 1.5rem;
            letter-spacing: -0.03em;
        }
        .legal-update-date {
            font-size: 0.85rem;
            color: var(--gray-400);
            font-weight: 700;
            margin-bottom: 2.5rem;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .legal-content-body {
            font-size: 0.95rem;
            color: var(--gray-700);
            line-height: 1.7;
        }
        .legal-content-body h2 {
            font-family: var(--font-heading);
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-top: 2.5rem;
            margin-bottom: 1rem;
            letter-spacing: -0.01em;
        }
        .legal-content-body p {
            margin-bottom: 1.25rem;
        }
        .legal-content-body ul {
            padding-left: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .legal-content-body li {
            margin-bottom: 0.5rem;
        }

        @media (max-width: 860px) {
            .legal-page-container {
                margin: 7rem 1.5rem 3rem;
                border-radius: 16px;
            }
        }
        @media (max-width: 640px) {
            .legal-page-container {
                margin: 6.5rem 1rem 2.5rem;
                padding: 1.75rem 1.25rem;
                border-radius: 12px;
            }
            .legal-page-container h1 {
                font-size: 1.75rem;
            }
            .legal-content-body h2 {
                font-size: 1.2rem;
            }
            .legal-content-body {
                font-size: 0.88rem;
            }
        }
        @media (max-width: 400px) {
            .legal-page-container {
                margin: 6.2rem 0.75rem 2rem;
                padding: 1.35rem 1rem;
            }
        }
    </style>

    <div class="legal-page-container">
        <h1>Cookie Policy</h1>
        <span class="legal-update-date">Last Updated: June 6, 2026</span>
        
        <div class="legal-content-body">
            <p>This Cookie Policy explains how Reviqx AI uses cookies and similar tracking technologies when you visit our website, use our software dashboards, or interact with our smart customer review funnels.</p>
            
            <h2>1. What Are Cookies?</h2>
            <p>Cookies are small data files placed on your computer or mobile device when you visit a website. They are widely used by web platforms to make websites work efficiently, provide personalized experiences, maintain session security, and report usage metrics.</p>

            <h2>2. Cookies We Use</h2>
            <p>Reviqx AI uses the following categories of cookies:</p>
            <ul>
                <li><strong>Essential Authentication &amp; Session Cookies:</strong> Required to keep you securely signed in to your admin or business portal and ensure platform security (e.g., persistent login tokens and CSRF protection).</li>
                <li><strong>Performance &amp; Analytics Cookies:</strong> Help us understand how visitors navigate the platform, which features are most popular, and how to improve speed and responsiveness.</li>
                <li><strong>Functional Cookies:</strong> Remember your user interface preferences, active businesses, and temporary state during customer review generation and onboarding.</li>
                <li><strong>Third-Party Integration Cookies:</strong> Used when interacting with integrated third-party services such as Google OAuth, Google Maps Platform APIs, and payment gateways.</li>
            </ul>

            <h2>3. Managing Cookie Preferences</h2>
            <p>Most modern web browsers allow you to control and manage cookies through their settings. You can choose to block, delete, or receive notifications before cookies are stored. Please note that disabling essential cookies may impact the functionality and accessibility of your account dashboard.</p>

            <h2>4. Policy Updates</h2>
            <p>We may update this Cookie Policy from time to time to reflect changes in technical standards, operational practices, or legal requirements. Any modifications will be posted here with an updated revision date.</p>

            <?php global $config; $cookieHost = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com'; ?>
            <h2>5. Contact Us</h2>
            <p>If you have any questions or concerns regarding our use of cookies, please reach out to us at <strong>support@<?php echo htmlspecialchars($cookieHost); ?></strong>.</p>
        </div>
    </div>

<?php
include __DIR__ . '/footer.php';
?>
