<section id="walkthrough">
<span class="badge">＋ HOW IT WORKS</span>
<h2>From QR Scan to <em>5-Star Google Review</em> in 10 Seconds</h2>
<p>See how a customer can share their experience without downloading an app.</p>
<div class="grid tour">
<div>
<?php foreach([
['Scan the QR code','Open the review page with your phone camera.','qrcode','Scan to review','Your visit at Sunrise Cafe'],
['Share your experience','Choose a rating and highlight what stood out.','star','★★★★★','Friendly service · Cold brew'],
['Personalize your draft','Use AI to turn your highlights into a review you can edit.','wand-magic-sparkles','Your review draft','The cold brew was delicious, and the team made me feel welcome.'],
['Post on Google','Copy the draft, open Google and choose what to post.','google','Review on Google','You choose the final wording and rating.']
] as $i=>[$label,$description,$symbol,$title,$sample]): ?>
<button type="button" aria-pressed="<?= $i===0?'true':'false' ?>" data-title="<?= $title ?>" data-sample="<?= $sample ?>" data-icon="<?= $symbol ?>"><b><?= $i+1 ?></b><span><strong><?= $label ?></strong><?= $description ?></span></button>
<?php endforeach ?>
</div>
<article aria-live="polite"><div class="phone"><small>Sunrise Cafe</small><i class="fa-solid fa-qrcode"></i><h3>Scan to review</h3><p>Your visit at Sunrise Cafe</p></div></article>
</div>
</section>
<script>
const tour = document.querySelector('.tour');
const buttons = tour.querySelectorAll('button');
buttons.forEach(button => button.addEventListener('click', () => {
    buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    const {title, sample, icon} = button.dataset;
    tour.querySelector('.phone i').className = (icon === 'google' ? 'fa-brands' : 'fa-solid') + ' fa-' + icon;
    tour.querySelector('.phone h3').textContent = title;
    tour.querySelector('.phone p').textContent = sample;
}));
</script>
