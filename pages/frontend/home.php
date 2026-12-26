<?php require __DIR__.'/marketing-header.php'; ?>
<?php
$questions=[
'How does ReviqX AI help customers write reviews?'=>'Customers scan your code, describe their visit and choose whether to use an AI draft. They can edit it before posting on Google.',
'Can I customize my QR code and standee?'=>'Choose a print layout and personalize it with your business name and branding.',
'How does private feedback work?'=>'Customers can send feedback directly to your store. Your team can read it in the owner dashboard.',
'Who controls what appears on Google?'=>'Customers choose their rating and wording and decide whether to post. ReviqX AI does not post on their behalf.',
'Can I manage multiple locations?'=>'Yes. Each location has its own QR code. Switch locations from your owner dashboard.',
'How do I get started?'=>'Choose a plan, enter your business details and Google review link, then download your QR code after activation.'];
?>
<section class="hero">
<?php foreach(['chart-column'=>'Track customer activity in real time','google'=>'Collect Google reviews across locations','comment-dots'=>'Draft replies and reviews with AI','arrow-trend-up'=>'Discover trends in customer feedback'] as $symbol=>$caption): ?>
<aside><b><i class="fa-<?= $symbol==='google'?'brands':'solid' ?> fa-<?= $symbol ?>"></i><?php if($symbol==='google'): ?><small>★★★★★</small><?php endif ?></b><?= $caption ?></aside>
<?php endforeach ?>
<span class="badge">✨ Google AI-powered review intelligence</span>
<h1>Turn scans into<br>Google reviews with <span class="orb"><i class="mark"></i></span> <em>AI.</em></h1>
<p>Help customers write Google reviews, draft thoughtful replies,<br> and discover what people value about your business.</p>
<div class="actions"><a class="pill dark" href="<?= $buy ?>">Get QR <b>↗</b></a><a class="pill" href="<?= $base ?>/how-it-works/">How It Works</a></div>
</section>
<section id="solutions">FOR LOCAL BUSINESSES ACROSS INDUSTRIES
<div class="industries"><?php foreach(['mug-hot'=>'Cafes','scissors'=>'Salons','utensils'=>'Restaurants','store'=>'Retail Stores','bell-concierge'=>'Hotels','calendar-check'=>'Service Providers'] as $symbol=>$label): ?><span class="pill"><i class="fa-solid fa-<?= $symbol ?>"></i><?= $label ?></span><?php endforeach ?></div></section>
<section id="features"><span class="badge">＋ CORE SYSTEM FEATURES</span><h2>Why Businesses Choose <em>ReviqX AI</em></h2><p>From the first scan to your reply, manage customer feedback in one place.</p>
<?php require __DIR__.'/feature-cards.php'; ?>
<div class="actions"><a class="pill dark" href="<?= $buy ?>">Get QR ↗</a><a class="pill" href="<?= $base ?>/features/">Explore Platform</a></div></section>
<?php require __DIR__.'/qr-comparison.php'; ?>
<?php require __DIR__.'/walkthrough.php'; ?>
<section id="faq"><span class="badge">＋ FAQ</span><h2>Frequently Asked Questions</h2><p>Answers to common questions about your review QR.</p>
<?php foreach($questions as $question=>$answer): ?><details name="faq" <?= $question===array_key_first($questions)?'open':'' ?>><summary><?= $question ?></summary><?= $answer ?></details><?php endforeach ?></section>
<?php require __DIR__.'/marketing-footer.php'; ?>
