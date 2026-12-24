<?php
global $config, $db;
$seo_title = 'Pro Plan Pricing | Reviqx AI';
$seo_description = 'Choose monthly, quarterly or annual billing for the same Reviqx AI Pro features.';
$canonical_url = '/pricing/';
$billingView = false;
include __DIR__ . '/header.php';
?>
<main style="background:linear-gradient(145deg,var(--rx-cloud-white),var(--rx-cloud-white));padding:0 5%">
    <?php include __DIR__ . '/pro_selector.php'; include __DIR__ . '/subscription_notice.php'; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
