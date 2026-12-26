<?php
$seo_title = 'How It Works | ReviqX AI';
$seo_description = 'See how customers use your QR code to write and share a Google review.';
$canonical_url = '/how-it-works/';
?>
<?php require __DIR__.'/marketing-header.php'; ?>
<section class="page-intro"><span class="badge">HOW IT WORKS</span>
<h1>One scan. <em>A personal review.</em></h1>
<p>Connect your Google review link, personalize your QR and display it at your store.</p>
<div class="grid cards">
<article><i class="fa-solid fa-link"></i><h3>Connect your listing</h3>Enter your business details and paste your Google Maps or review link.</article>
<article><i class="fa-solid fa-sliders"></i><h3>Choose your prompts</h3>Add products, services or staff names and select a review language.</article>
<article><i class="fa-solid fa-print"></i><h3>Print your QR</h3>Download your design from the dashboard and place it where customers can scan it.</article>
</div></section>
<?php require __DIR__.'/walkthrough.php'; ?>
<?php require __DIR__.'/qr-comparison.php'; ?>
<div class="actions"><a class="pill dark" href="<?= $buy ?>">Get a QR Code ↗</a><a class="pill" href="<?= $base ?>/features/">Explore Features</a></div>
<?php require __DIR__.'/marketing-footer.php'; ?>
