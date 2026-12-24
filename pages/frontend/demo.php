<?php
/**
 * demo.php
 * Public blank demo page for the platform.
 */
$seo_title = "Product Demo | Reviqx AI";
$seo_description = "Experience the Reviqx AI Google Review growth system in action. View our interactive live demo.";
$seo_keywords = "Google review system demo, interactive review funnel demo, review flow demo";
$canonical_url = "/demo/";

include __DIR__ . '/header.php';
?>

<main class="demo-page-container" style="padding: 7.5rem 1.5rem 5rem; min-height: 80vh; background: var(--rx-cloud-white);">
    <div style="max-width: 960px; margin: 0 auto;">
        
        <!-- Hero Header -->
        <div style="text-align: center; max-width: 720px; margin: 0 auto 3.5rem;">
            <span style="display: inline-block; padding: 0.35rem 0.95rem; background: var(--green-50); border: 1px solid var(--green-200); border-radius: 999px; color: var(--green-700); font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 1.25rem;">
                ✦ Product Walkthrough &amp; Live Experience
            </span>
            <h1 style="font-size: 2.75rem; font-weight: 900; color: var(--gray-900); margin-bottom: 1rem; letter-spacing: -0.03em; line-height: 1.15;">
                Explore Reviqx <span style="background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">AI In Action</span>
            </h1>
            <p style="color: var(--gray-500); font-size: 1.05rem; line-height: 1.65; margin-bottom: 1.75rem;">
                See firsthand how smart QR standees, multi-language AI review drafting, and private feedback redirection help local businesses collect 3x more 5-star Google reviews.
            </p>
            <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/" class="btn btn-primary" style="padding: 0.85rem 2rem; border-radius: 12px; font-weight: 700; text-decoration: none; box-shadow: 0 4px 14px rgba(52,168,83,0.3);">
                    Get QR <i class="fa-solid fa-arrow-right" style="margin-left: 0.5rem; font-size: 0.8rem;"></i>
                </a>
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/vs-normal-qr/" class="btn btn-secondary" style="padding: 0.85rem 1.75rem; border-radius: 12px; font-weight: 700; text-decoration: none; background: var(--rx-white); border: 1.5px solid var(--gray-200); color: var(--gray-700);">
                    AI vs Normal QR <i class="fa-solid fa-code-compare" style="margin-left: 0.4rem;"></i>
                </a>
            </div>
        </div>

        <!-- 4 Interactive Steps Preview Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 4rem;">
            
            <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 1.75rem; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--green-50); border: 1px solid var(--green-200); display: flex; align-items: center; justify-content: center; color: var(--green-600); font-size: 1.15rem; margin-bottom: 1rem;">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem;">1. Instant QR Scan</h3>
                <p style="color: var(--gray-500); font-size: 0.88rem; line-height: 1.55; margin: 0;">
                    Customers scan the printable branded QR code on counter standees, flyers, or bills using any camera or Google Lens without installing any app.
                </p>
            </div>

            <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 1.75rem; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--green-50); border: 1px solid var(--green-200); display: flex; align-items: center; justify-content: center; color: var(--green-600); font-size: 1.15rem; margin-bottom: 1rem;">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem;">2. AI Review Generator</h3>
                <p style="color: var(--gray-500); font-size: 0.88rem; line-height: 1.55; margin: 0;">
                    Customers select star ratings and key tags (service, product, staff). AI instantly writes 3 unique, human-sounding 5-star drafts in 24+ languages.
                </p>
            </div>

            <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 1.75rem; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--green-50); border: 1px solid var(--green-200); display: flex; align-items: center; justify-content: center; color: var(--green-600); font-size: 1.15rem; margin-bottom: 1rem;">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem;">3. Smart Sentiment Routing</h3>
                <p style="color: var(--gray-500); font-size: 0.88rem; line-height: 1.55; margin: 0;">
                    4 &amp; 5-star ratings copy with one tap and redirect to Google Maps. 1–3 star ratings route to an internal private feedback form to protect your rating.
                </p>
            </div>

            <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 16px; padding: 1.75rem; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--green-50); border: 1px solid var(--green-200); display: flex; align-items: center; justify-content: center; color: var(--green-600); font-size: 1.15rem; margin-bottom: 1rem;">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.5rem;">4. Real-Time Analytics</h3>
                <p style="color: var(--gray-500); font-size: 0.88rem; line-height: 1.55; margin: 0;">
                    Track QR scans, AI generation counts, copy conversions, and customer satisfaction metrics in your unified business operator console.
                </p>
            </div>

        </div>

        <!-- Demonstration Highlights & FAQ Section -->
        <div style="background: var(--rx-white); border: 1.5px solid var(--rx-ice-blue); border-radius: 20px; padding: 2.5rem; box-shadow: 0 4px 20px rgba(0,0,0,0.04); margin-bottom: 3.5rem;">
            <h2 style="font-size: 1.6rem; font-weight: 900; color: var(--gray-900); margin-bottom: 1.25rem;">Frequently Asked Questions About the Live Demo</h2>
            
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div>
                    <h4 style="font-size: 1rem; font-weight: 800; color: var(--rx-navy); margin-bottom: 0.35rem;">When can I use the review tools?</h4>
                    <p style="font-size: 0.88rem; color: var(--rx-text-secondary); line-height: 1.6; margin: 0;">
                        Choose a subscription and complete payment to activate your review tools.
                    </p>
                </div>
                <div style="border-top: 1px solid var(--rx-cloud-white); padding-top: 1.25rem;">
                    <h4 style="font-size: 1rem; font-weight: 800; color: var(--rx-navy); margin-bottom: 0.35rem;">Does the funnel work on both iOS and Android smartphones?</h4>
                    <p style="font-size: 0.88rem; color: var(--rx-text-secondary); line-height: 1.6; margin: 0;">
                        Reviqx AI is 100% web-based and optimized for every mobile browser (Safari, Chrome, Edge, Firefox). No customer download or login is ever needed.
                    </p>
                </div>
                <div style="border-top: 1px solid var(--rx-cloud-white); padding-top: 1.25rem;">
                    <h4 style="font-size: 1rem; font-weight: 800; color: var(--rx-navy); margin-bottom: 0.35rem;">How quickly does the AI generate review suggestions?</h4>
                    <p style="font-size: 0.88rem; color: var(--rx-text-secondary); line-height: 1.6; margin: 0;">
                        Our high-speed AI inference pipeline produces 3 personalized, keyword-optimized review options within 1.2 seconds, ensuring zero customer drop-off.
                    </p>
                </div>
            </div>
        </div>

    </div>
</main>

<?php
include __DIR__ . '/footer.php';
?>
