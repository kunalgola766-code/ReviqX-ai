<?php
$footerBase = htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= $footerBase ?>/assets/css/site-footer.css?v=1">
<footer class="rx-marketing-footer"><div class="columns"><div><a class="brand" href="<?= $footerBase ?>/#hero"><span class="rx-symbol" aria-hidden="true"></span>REVIQX AI</a><p>Turn customer experiences into Google reviews with AI.</p><a href="https://aeltrox.com/">Developed By Aeltrox</a></div>
<?php foreach(['Features'=>['Review QR'=>'features/','QR standees'=>'features/#qr-standees','Magic QR'=>'#how'],'Plans'=>['Pricing'=>'pricing/','Monthly'=>'pricing/#1-month','Quarterly'=>'pricing/#3-months','Annual'=>'pricing/#yearly'],'Resources'=>['How It Works'=>'how-it-works/','FAQ'=>'#faq','Sitemap'=>'sitemap/'],'Company'=>['About'=>'about/','Privacy Policy'=>'privacy-policy/','Terms of Service'=>'terms-of-service/']] as $heading=>$links): ?><div><strong><?= $heading ?></strong><?php foreach($links as $label=>$link): ?><a href="<?= $footerBase.'/'.$link ?>"><?= $label ?></a><?php endforeach ?></div><?php endforeach ?></div>
<div class="legal">© <?= date('Y') ?> ReviqX AI. All rights reserved. <a href="<?= $footerBase ?>/refund-policy/">Refund Policy</a><a href="<?= $footerBase ?>/cookie-policy/">Cookie Policy</a></div></footer>
