<?php
/**
 * terms-of-service.php
 * Public website terms of service page for ReviewFlow AI.
 */
$seo_title = "Terms of Service | Reviqx AI Reputation Platform";
$seo_description = "Review the terms and conditions for using the Reviqx AI platform, Google integration compliance, billing rules, and service guidelines.";
$seo_keywords = "Reviqx AI terms of service, reputation management terms, google business review software usage";
$canonical_url = "/terms-of-service/";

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
        <h1>Terms of Service</h1>
        <span class="legal-update-date">Last Updated: October 27, 2026</span>
        
        <div class="legal-content-body">
            <p>Welcome to <strong>Reviqx AI</strong> (operated by WebPressHub). These Terms of Service ("Terms") constitute a legally binding agreement between you (whether personally or on behalf of an entity) and Reviqx AI regarding your access to and use of our SaaS software, APIs, customer review funnels, and marketing collateral generators. By registering an account, purchasing a subscription, connecting Google Business Profiles, or accessing our platform, you signify your agreement to these Terms, our <a href="/privacy-policy/" style="color:var(--green-700); font-weight:700;">Privacy Policy</a>, and our <a href="/refund-policy/" style="color:var(--green-700); font-weight:700;">Cancellation &amp; Refund Policy</a>.</p>
            
            <h2>1. Platform License &amp; Permitted Use</h2>
            <p>Reviqx AI grants your business a non-exclusive, non-transferable, revocable license to access our cloud platform to:</p>
            <ul>
                <li>Deploy branded smart QR codes, contactless review cards, and mobile-optimized customer feedback funnels.</li>
                <li>Connect authorized Google My Business locations via official Google APIs.</li>
                <li>Draft AI-assisted customer review suggestions and automated owner replies.</li>
                <li>Download high-resolution print-ready standees, table tents, and counter flyers for physical in-store display.</li>
            </ul>

            <h2>2. Compliance with Google Policies &amp; Prohibited Conduct</h2>
            <p>Our platform is engineered to comply with Google Business Profile terms and global review guidelines. When using Reviqx AI, you explicitly agree that you shall not:</p>
            <ul>
                <li>Fabricate, purchase, or manipulate artificial ratings, bot reviews, or false customer testimonials.</li>
                <li>Prevent, prohibit, or forcefully block negative reviews from reaching public Google platforms. The Reviqx AI funnel routes ratings to provide customers with an immediate private offline channel to voice grievances, but retains optional links to Google.</li>
                <li>Violate Google's Anti-Review-Gating guidelines, the FTC Consumer Review Fairness Act, or the Indian Advertising Standards Council of India (ASCI) guidelines.</li>
                <li>Reverse-engineer, decompile, or attempt to extract source code from the hosted SaaS platform without possessing an authorized commercial source code license.</li>
            </ul>

            <h2>3. Service Delivery &amp; Instant Digital Fulfillment</h2>
            <p>Reviqx AI is a 100% digital cloud-hosted Software-as-a-Service (SaaS) solution. Upon registration or successful plan upgrade:</p>
            <ul>
                <li><strong>Instant Digital Access:</strong> Service provisioning, account activation, and feature access are fulfilled electronically and instantly upon transaction confirmation.</li>
                <li><strong>No Physical Shipping for Software Plans:</strong> Digital dashboard access, PDF vector standees, and AI generators are accessible immediately online. Any physical acrylic standees or NFC cards ordered separately are fulfilled by certified print partners and shipped with tracking information.</li>
            </ul>

            <h2>4. Pricing, Billing &amp; Strict No Refund Policy</h2>
            <p>Reviqx AI provides clear, upfront pricing with no hidden charges:</p>
            <ul>
                <li><strong>Strict No Refund Policy:</strong> All subscription fees, plan charges, and digital source code purchases are strictly non-refundable. Reviqx AI operates a firm <strong>No Refund Policy</strong>. New accounts require a paid subscription to access the review tools.</li>
                <li><strong>Currency &amp; Invoicing:</strong> Invoices for Indian customers are billed in Indian Rupees (INR) with applicable Goods and Services Tax (GST) compliant tax invoices.</li>
                <li><strong>Payment Processing:</strong> Payments are processed securely via authorized, RBI-compliant payment gateways (Razorpay, UPI, Net Banking, and Credit/Debit Cards). Reviqx AI never stores your confidential banking details or card CVV.</li>
                <li><strong>Cancellations:</strong> Monthly recurring subscriptions can be canceled at any time with 1-click in your dashboard without exit penalties. Cancelled accounts retain access until the end of the paid billing cycle, and no partial or prorated refunds are issued. For complete terms, please review our <a href="/refund-policy/" style="color:var(--green-700); font-weight:700;">No Refund &amp; Cancellation Policy</a>.</li>
            </ul>

            <h2>5. Disclaimer of Warranties &amp; Limitation of Liability</h2>
            <p>Reviqx AI provides the platform on an "AS IS" and "AS AVAILABLE" basis. While we maintain a 99.9% uptime track record, we do not guarantee specific Google search ranking increases or rating volume, as local SEO algorithms depend on numerous third-party factors. To the maximum extent permitted by Indian law, Reviqx AI shall not be liable for any indirect, incidental, or consequential damages resulting from platform downtime or Google API changes.</p>

            <h2>6. Governing Law &amp; Dispute Resolution (India)</h2>
            <p>These Terms of Service and any contractual disputes shall be governed by and construed in accordance with the <strong>laws of the Republic of India</strong>, including the <strong>Information Technology Act, 2000</strong> and the <strong>Consumer Protection Act, 2019</strong>. In the event of any legal dispute arising out of or in connection with these Terms, the parties submit to the exclusive jurisdiction of the competent courts of India.</p>

            <?php
            global $config, $db;
            $termsHost = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
            $termsEmail = 'support@' . $termsHost;
            $termsWa = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
            ?>
            <h2>7. Contact &amp; Grievances</h2>
            <p>For questions or support regarding these Terms of Service, please contact our Legal &amp; Compliance team at <strong><?php echo htmlspecialchars($termsEmail); ?></strong><?php if (!empty($termsWa)): ?> or WhatsApp Support at <strong>+<?php echo htmlspecialchars($termsWa); ?></strong><?php endif; ?>.</p>
        </div>
    </div>

<?php
include __DIR__ . '/footer.php';
?>
