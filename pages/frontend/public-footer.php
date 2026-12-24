<?php
// Shared by the homepage and public account and information pages.
$footerRoot = rtrim($config['app_url'], '/');
$footerBase = htmlspecialchars($footerRoot, ENT_QUOTES, 'UTF-8');
$footerHost = parse_url($footerRoot, PHP_URL_HOST);
$footerDomain = !$footerHost || in_array($footerHost, ['localhost', '127.0.0.1', '::1'], true) ? 'reviqxai.com' : $footerHost;
?>
<footer class="rx-site-footer">
    <div class="rx-footer-wrap">
        <div class="rx-footer-grid">
            <div class="rx-footer-brand">
                <a class="rx-footer-wordmark" href="<?= $footerBase ?>/#hero"><span class="rx-footer-mark" aria-hidden="true"></span>RevIQX AI</a>
                <p>Turn customer happiness into Google reviews with AI.</p>
                <a class="rx-footer-credit" href="https://aeltrox.com/">Developed By Aeltrox</a>
            </div>
            <div><h3>Product</h3><a href="<?= $footerBase ?>/#how">How It Works</a><a href="<?= $footerBase ?>/pricing/">Pricing</a><a href="<?= $footerBase ?>/register/">Purchase</a></div>
            <div><h3>Company</h3><a href="<?= $footerBase ?>/about/">About Us</a><a href="<?= $footerBase ?>/features/">Features</a></div>
            <div><h3>Support</h3><a href="<?= $footerBase ?>/#faq">FAQ</a><a href="<?= $footerBase ?>/privacy-policy/">Privacy Policy</a><a href="<?= $footerBase ?>/terms-of-service/">Terms &amp; Conditions</a></div>
            <div class="rx-footer-updates"><h3>Stay Updated</h3>
                <form class="rx-footer-form" data-to="support@<?= htmlspecialchars($footerDomain, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="email" autocomplete="email" placeholder="Enter your email" aria-label="Email for updates" required>
                    <button aria-label="Request updates by email"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-7-7 7 7-7 7"/></svg></button>
                </form>
                <small>Opens your email app</small>
            </div>
        </div>
        <div class="rx-footer-legal"><span>© <?= date('Y') ?> RevIQX AI. All rights reserved.</span><a href="<?= $footerBase ?>/refund-policy/">Refund Policy</a><a href="<?= $footerBase ?>/cookie-policy/">Cookie Policy</a><a href="<?= $footerBase ?>/sitemap/">Sitemap</a></div>
    </div>
</footer>
<script>
document.querySelector('.rx-footer-form').addEventListener('submit', e => {
    e.preventDefault();
    const form = e.currentTarget;
    const message = 'Please send RevIQX AI updates to ' + form.querySelector('input').value;
    location.href = 'mailto:' + form.dataset.to + '?subject=RevIQX%20AI%20updates&body=' + encodeURIComponent(message);
});
</script>
