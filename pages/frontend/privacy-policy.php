<?php
/**
 * privacy-policy.php
 * Public website privacy guidelines page for ReviewFlow AI.
 */
$seo_title = "Privacy Policy | Reviqx AI Reputation Automation";
$seo_description = "Review our privacy guidelines, data practices, GDPR compliance details, and CCPA customer information protection standards at Reviqx AI.";
$seo_keywords = "Reviqx AI privacy policy, gdpr review software data compliance, client feedback protection privacy";
$canonical_url = "/privacy-policy/";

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
        <h1>Privacy Policy</h1>
        <span class="legal-update-date">Last Updated: October 27, 2026</span>
        
        <div class="legal-content-body">
            <p>At <strong>Reviqx AI</strong> (operated under WebPressHub), we are committed to upholding the privacy and security of your personal and business data. This Privacy Policy details our data practices, information collection, user rights, and regulatory compliance under the <strong>Digital Personal Data Protection Act, 2023 (DPDP Act)</strong>, the <strong>Information Technology Act, 2000</strong>, the <strong>Information Technology (Reasonable Security Practices and Procedures and Sensitive Personal Data or Information) Rules, 2011 (SPDI Rules)</strong>, GDPR, and other applicable data protection regulations.</p>
            
            <h2>1. Information We Collect</h2>
            <p>To deliver automated Google review funnels, flyer generation, and AI reputation management, we collect the following categories of data:</p>
            <ul>
                <li><strong>Account &amp; Identity Data:</strong> Name, business name, business email address, phone/WhatsApp contact number, and login credentials provided during registration.</li>
                <li><strong>Google Business Profile Data:</strong> With your authorized consent, we connect via official Google APIs to fetch your verified location name, address, Google Place ID, public reviews, and existing owner replies. We do not store or access your Google account password.</li>
                <li><strong>Customer Funnel Interaction Data:</strong> Star ratings, selected experience chips, language preferences, and private feedback comments submitted by your customers through your smart review funnel.</li>
                <li><strong>Technical &amp; Billing Logs:</strong> IP address, browser type, device information, session timestamps, and payment transaction IDs (via authorized PCI-DSS compliant payment gateways such as Razorpay). We do not store credit/debit card numbers or net banking credentials.</li>
            </ul>

            <h2>2. Purpose &amp; Legal Basis of Processing</h2>
            <p>We process your personal and business data strictly for legitimate operational purposes:</p>
            <ul>
                <li>To provision and host your branded Google review landing page and QR funnels.</li>
                <li>To generate tailored AI review suggestions and AI automatic replies using Google Gemini / OpenAI APIs without using your proprietary data to train generalized public AI models.</li>
                <li>To send immediate email/SMS alerts to business operators when a dissatisfied customer submits private offline feedback.</li>
                <li>To process subscription billing, generate GST-compliant tax invoices, and maintain platform security audits.</li>
                <li>To comply with statutory legal obligations under Indian law and prevent unauthorized fraudulent use.</li>
            </ul>

            <h2>3. Compliance with Indian Data Protection Laws (DPDP Act, 2023)</h2>
            <p>Under the <strong>Digital Personal Data Protection Act, 2023</strong>, Indian users and business owners (Data Principals) possess specific statutory rights regarding their digital personal data:</p>
            <ul>
                <li><strong>Right to Access Information:</strong> You may request a complete summary of personal data processed by Reviqx AI and details of third-party service providers with whom data has been shared.</li>
                <li><strong>Right to Correction &amp; Erasure:</strong> You have the right to correct inaccurate or outdated information and request the deletion of your account and associated feedback records.</li>
                <li><strong>Right to Grievance Redressal:</strong> You have access to our designated Grievance Officer to address any privacy concerns, data handling questions, or complaints.</li>
                <li><strong>Right to Nominate:</strong> You may designate an individual who, in the event of death or incapacity, can exercise your rights under the DPDP Act.</li>
                <li><strong>Right to Withdraw Consent:</strong> You may disconnect your Google Business Profile or delete your Reviqx AI account at any time, terminating ongoing data synchronization.</li>
            </ul>

            <h2>4. Data Storage &amp; Security Measures</h2>
            <p>We implement stringent technical and organizational measures aligned with <strong>Rule 8 of the IT (Reasonable Security Practices and Procedures and Sensitive Personal Data or Information) Rules, 2011</strong>. All database transactions are encrypted in transit using Transport Layer Security (TLS 1.3/HTTPS) and protected with strong hashing algorithms (bcrypt/Argon2) at rest. Data is stored on secure cloud servers with role-based access restrictions and automated backups.</p>

            <h2>5. Third-Party Disclosures &amp; Subprocessors</h2>
            <p>Reviqx AI does not sell, rent, or trade your personal data to third-party advertisers. Data is shared strictly on a need-to-know basis with trusted subprocessors essential for service delivery:</p>
            <ul>
                <li><strong>Google APIs:</strong> For Google Business Profile review retrieval and posting official responses.</li>
                <li><strong>Razorpay:</strong> RBI-licensed, PCI-DSS compliant payment gateway for processing subscription payments.</li>
                <li><strong>Cloud Infrastructure &amp; AI Engine:</strong> Secure server hosting and encrypted AI processing endpoints.</li>
            </ul>

            <h2>6. Statutory Grievance Redressal Officer (India)</h2>
            <p>In accordance with <strong>Section 5(9) of the Information Technology (SPDI) Rules, 2011</strong> and the <strong>Digital Personal Data Protection Act, 2023</strong>, Reviqx AI has appointed a designated Grievance Officer. If you have any questions, concerns, or grievances regarding your data, you may reach out directly:</p>
            <?php
            global $config, $db;
            $privHost = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
            $privEmail = 'support@' . $privHost;
            $privWa = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
            ?>
            <div style="background:var(--gray-50); border:1px solid var(--gray-200); border-radius:12px; padding:1.25rem 1.5rem; margin:1.25rem 0;">
                <p style="margin:0 0 0.35rem;"><strong>Grievance Officer:</strong> Data Protection &amp; Legal Redressal Desk</p>
                <p style="margin:0 0 0.35rem;"><strong>Operating Entity:</strong> <?php echo htmlspecialchars($config['app_name'] ?? 'Reviqx AI'); ?></p>
                <p style="margin:0 0 0.35rem;"><strong>Grievance Email:</strong> <a href="mailto:<?php echo htmlspecialchars($privEmail); ?>" style="color:var(--green-700); font-weight:700;"><?php echo htmlspecialchars($privEmail); ?></a></p>
                <?php if (!empty($privWa)): ?>
                <p style="margin:0 0 0.35rem;"><strong>Support Desk:</strong> +<?php echo htmlspecialchars($privWa); ?></p>
                <?php endif; ?>
                <p style="margin:0; font-size:0.85rem; color:var(--gray-500);">Statutory Resolution Timeline: Acknowledgement within 48 hours; resolution within 30 days as prescribed under the Information Technology Act.</p>
            </div>
        </div>
    </div>

<?php
include __DIR__ . '/footer.php';
?>
