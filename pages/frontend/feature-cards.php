<?php
$features=[
['qrcode','Google Magic Review QR','Give customers a direct path from your counter to a guided review page.'],
['print','Print-ready QR designs','Download a branded QR card for your counter, table or reception desk.'],
['wand-magic-sparkles','AI review drafts','Turn a customer’s own experience into editable text in their preferred language.'],
['comments','AI-assisted replies','Draft a personal reply to customer reviews from your connected business profile.'],
['shield-halved','Private feedback','Give customers a private way to share concerns with your team.'],
['chart-line','Business insights','Track scans, draft requests and clicks to Google across your locations.']];
?>
<div class="grid cards"><?php foreach($features as [$symbol,$title,$copy]): ?><article><i class="fa-solid fa-<?= $symbol ?>"></i><h3><?= $title ?></h3><?= $copy ?></article><?php endforeach ?></div>
