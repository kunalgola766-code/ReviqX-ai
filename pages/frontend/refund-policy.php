<?php
/**
 * refund-policy.php
 * Public website No Refund and Cancellation policy page for ReviewFlow AI.
 * Compliant with Indian Consumer Protection (E-Commerce) Rules, 2020 & Payment Gateway standards.
 */
$seo_title = "No Refund & Cancellation Policy | Reviqx AI";
$seo_description = "Reviqx AI operates a strict No Refund Policy. Learn about subscription cancellation terms and our digital product policy.";
$seo_keywords = "Reviqx AI refund policy, no refund policy, subscription cancellation, subscription terms";
$canonical_url = "/refund-policy/";

include __DIR__ . '/header.php';
?>

    <style>
        .legal-page-container {
            max-width: 860px;
            margin: 8rem auto 5rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 3.5rem;
            box-sizing: border-box;
        }
        .legal-page-header {
            border-bottom: 1px solid var(--gray-200);
            padding-bottom: 1.75rem;
            margin-bottom: 2.25rem;
        }
        .legal-page-container h1 {
            font-family: var(--font-heading);
            font-size: 2.3rem;
            font-weight: 900;
            color: var(--gray-900);
            margin: 0 0 0.75rem;
            letter-spacing: -0.03em;
            line-height: 1.2;
        }
        .legal-update-date {
            font-size: 0.82rem;
            color: var(--gray-500);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .legal-badge-pill {
            display: inline-block;
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .legal-content-body {
            font-size: 0.95rem;
            color: var(--gray-700);
            line-height: 1.75;
        }
        .legal-content-body h2 {
            font-family: var(--font-heading);
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-top: 2.25rem;
            margin-bottom: 0.85rem;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .legal-content-body h2::before {
            content: '';
            width: 4px;
            height: 1.2rem;
            background: #DC2626;
            border-radius: 2px;
            display: inline-block;
        }
        .legal-content-body p {
            margin-bottom: 1.25rem;
        }
        .legal-content-body ul {
            padding-left: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .legal-content-body li {
            margin-bottom: 0.6rem;
        }
        .legal-callout-warning {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            margin: 1.5rem 0;
            color: #991B1B;
        }
        .legal-callout-warning strong {
            color: #7F1D1D;
        }
        .legal-callout-info {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            margin: 1.5rem 0;
            color: var(--rx-deep-blue);
        }
        .legal-callout-info strong {
            color: var(--rx-deep-blue);
        }
        .legal-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
            font-size: 0.9rem;
        }
        .legal-table th, .legal-table td {
            border: 1px solid var(--gray-200);
            padding: 0.75rem 1rem;
            text-align: left;
        }
        .legal-table th {
            background: var(--gray-50);
            font-weight: 700;
            color: var(--gray-900);
        }

        @media (max-width: 860px) {
            .legal-page-container {
                margin: 7rem 1.5rem 3rem;
                padding: 2.5rem 2rem;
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
                font-size: 1.15rem;
            }
            .legal-content-body {
                font-size: 0.88rem;
            }
        }
    </style>

    <div class="legal-page-container">
        <div class="legal-page-header">
            <span class="legal-badge-pill">Billing Terms &amp; Policies</span>
            <h1>No Refund &amp; Cancellation Policy</h1>
            <span class="legal-update-date"><i class="fa-regular fa-clock"></i> Last Updated: October 27, 2026</span>
        </div>
        
        <div class="legal-content-body">
            <div class="legal-callout-warning">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> Strict No Refund Policy:</strong> Reviqx AI maintains a strict <strong>No Refund Policy</strong> across all paid subscription plans, renewals, add-ons, and digital source code licenses. Once a payment is completed, all sales are final and non-refundable.
            </div>

            <div class="legal-callout-info">
                <strong>Subscription access:</strong> New accounts select a paid subscription before activating the review tools.
            </div>

            <p>At <strong>Reviqx AI</strong> (operated under WebPressHub), we operate under clear, unambiguous billing guidelines in accordance with the <strong>Consumer Protection Act, 2019</strong> and applicable Indian e-commerce standards. Please review our complete policy below before subscribing or completing any transaction.</p>

            <h2>1. Strict No Refund Policy</h2>
            <p>Because Reviqx AI provides immediate, full digital access to its software, APIs, QR code generators, AI drafting tools, and marketing collaterals:</p>
            <ul>
                <li><strong>All Payments Are Final:</strong> All subscription payments (monthly, annual) and commercial licenses are strictly non-refundable and non-creditable.</li>
                <li><strong>No Prorated Refunds:</strong> We do not issue partial, prorated, or mid-cycle refunds for accounts that are cancelled before the end of an active subscription period.</li>
                <li><strong>No Refunds for Lack of Usage:</strong> If you purchase a subscription but choose not to use the features or services during the billing period, no refund will be granted.</li>
            </ul>

            <h2>2. Digital Products &amp; Source Code Licenses</h2>
            <p>Commercial Source Code licenses and white-label packages grant immediate access to proprietary, unencrypted source code, database architectures, and assets. Because digital goods and source code files cannot be returned, reclaimed, or deactivated once accessed or downloaded:</p>
            <ul>
                <li>Source code sales are strictly non-refundable under any circumstances.</li>
                <li>Our technical engineering team provides full setup guidance, documentation, and bug fix assistance to ensure smooth self-hosting and deployment.</li>
            </ul>

            <h2>3. Subscription Cancellation Terms</h2>
            <p>While payments are non-refundable, you retain complete control over your subscription and may cancel at any time:</p>
            <?php
            global $config, $db;
            $policyHost = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
            $policyEmail = 'support@' . $policyHost;
            $policyWa = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
            ?>
            <ul>
                <li><strong>Self-Service 1-Click Cancellation:</strong> You can cancel future renewals at any time by navigating to <em>Settings &rarr; Subscription &amp; Billing</em> in your dashboard.</li>
                <li><strong>Support-Assisted Cancellation:</strong> You can also request cancellation by emailing <strong><?php echo htmlspecialchars($policyEmail); ?></strong><?php if (!empty($policyWa)): ?> or contacting WhatsApp Support at <strong>+<?php echo htmlspecialchars($policyWa); ?></strong><?php endif; ?> from your registered account email.</li>
                <li><strong>Continued Access:</strong> When you cancel your subscription, your account remains active and accessible until the end of your currently paid billing period. No future recurring charges will occur.</li>
                <li><strong>No Cancellation Penalties:</strong> There are no cancellation fees, exit penalties, or termination charges.</li>
            </ul>

            <h2>4. Sole Exception: Technical Duplicate Debits</h2>
            <p>The only circumstance in which a refund will be considered and processed is in the rare event of a technical payment gateway failure causing a verified <strong>duplicate charge</strong> for the same billing cycle or invoice.</p>
            <p>If you observe a duplicate charge:</p>
            <ul>
                <li>Email us at <strong><?php echo htmlspecialchars($policyEmail); ?></strong> within <strong>48 hours</strong> of the transaction with both payment transaction IDs (Razorpay Payment ID, UPI UTR reference, or bank statement proof).</li>
                <li>Upon verification that two payments were captured for a single billing period, our billing team will issue a 100% refund of the duplicate amount within <strong>5 to 7 business days</strong> back to your original payment method.</li>
            </ul>

            <h2>5. Chargebacks &amp; Dispute Policy</h2>
            <p>Customers are requested to contact our support team directly regarding any billing discrepancy or duplicate payment inquiry. Filing an unjustified bank chargeback or payment gateway dispute without prior communication constitutes a breach of our Terms of Service and will result in immediate suspension of your Reviqx AI account and connected review funnels.</p>

            <h2>6. Contact &amp; Billing Support</h2>
            <p>If you have any questions or require assistance regarding your account or billing, our team is available to assist:</p>
            <ul>
                <li><strong>Billing Support Email:</strong> <a href="mailto:<?php echo htmlspecialchars($policyEmail); ?>" style="color:var(--green-700); font-weight:700;"><?php echo htmlspecialchars($policyEmail); ?></a></li>
                <?php if (!empty($policyWa)): ?>
                <li><strong>WhatsApp Business Desk:</strong> <a href="https://wa.me/<?php echo htmlspecialchars($policyWa); ?>" target="_blank" style="color:var(--green-700); font-weight:700;">+<?php echo htmlspecialchars($policyWa); ?></a></li>
                <?php endif; ?>
                <li><strong>Operating Entity:</strong> <?php echo htmlspecialchars($config['app_name'] ?? 'Reviqx AI'); ?></li>
            </ul>
        </div>
    </div>

<?php
include __DIR__ . '/footer.php';
?>
