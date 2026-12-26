<?php
$seo_title = 'Pro Plan Pricing | ReviqX AI';
$seo_description = 'Compare monthly, quarterly and annual billing for ReviqX AI Pro.';
$canonical_url = '/pricing/';
?>
<?php require __DIR__.'/marketing-header.php'; ?>
<?php
$billingView = false;
require __DIR__.'/pro_selector.php';
require __DIR__.'/subscription_notice.php';
?>
<section class="pricing-help"><h2>Questions about your plan?</h2>
<details><summary>How is the monthly price calculated?</summary>We divide the full price by the number of months. You pay the full amount for your chosen period at checkout.</details>
<details><summary>What happens after payment?</summary>Once your payment is verified, you can access your store dashboard and download your QR code.</details>
<details><summary>Can I apply a coupon?</summary>Enter your code at checkout to see the discount and final total before paying.</details>
</section>
<?php require __DIR__.'/marketing-footer.php'; ?>
