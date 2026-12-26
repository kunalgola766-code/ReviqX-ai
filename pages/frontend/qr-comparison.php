<section id="how"><span class="badge">＋ WHY MAGIC QR WINS</span>
<h2>Normal QR Codes vs. <em>Google Magic Review QR</em></h2>
<p>See what happens after a customer scans your code.</p>
<div class="grid compare">
<?php foreach([['Static QR','Basic Google Review Link','Customers go directly to Google’s review form.',['Start with a blank review box','Write without guided prompts','No store-specific suggestions','No private feedback form','No scan analytics in the link']],['ReviqX AI Magic QR','AI-Powered Review QR Funnel','Customers can describe their experience and get help drafting a review.',['Guided prompts based on the visit','Multiple review languages','Personalized service and product tags','Private feedback for your team','AI-assisted review replies','Scan and engagement analytics']]] as [$label,$title,$intro,$items]): ?>
<article><i class="fa-solid fa-qrcode qr"></i><span class="badge"><?= $label ?></span><h3><?= $title ?></h3><?= $intro ?><ul><?php foreach($items as $item): ?><li><?= $item ?></li><?php endforeach ?></ul></article>
<?php endforeach ?></div></section>
