<?php
$seo_title = 'Features and QR Standees | ReviqX AI';
$seo_description = 'Explore review drafts, store analytics and printable QR designs.';
$canonical_url = '/features/';
?>
<?php require __DIR__.'/marketing-header.php'; ?>
<section class="page-intro"><span class="badge">REVIQX AI FEATURES</span>
<h1>Make feedback <em>easier to share.</em></h1>
<p>Give customers a simple way to write a review and see how they interact with your QR code.</p>
<?php require __DIR__.'/feature-cards.php'; ?>
</section>
<section id="qr-standees"><span class="badge">PRINTABLE QR DESIGNS</span><h2>Find a standee for <em>your space</em></h2>
<p>Place your QR where customers can scan it after their visit.</p>
<div class="grid cards stands">
<?php foreach ([['plastic_stand.png','Clear stand','For reception desks and checkout counters.'],['wooden_stand.png','Wooden stand','For cafes and retail displays.'],['paper_tent.png','Paper tent','For restaurant tables and waiting areas.']] as [$image,$name,$copy]): ?>
<article><img loading="lazy" src="<?= $base ?>/uploads/products/<?= $image ?>" alt="<?= $name ?> with a review QR"><h3><?= $name ?></h3><?= $copy ?></article>
<?php endforeach ?>
</div></section>
<?php require __DIR__.'/marketing-footer.php'; ?>
