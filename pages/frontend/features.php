<?php
$seo_title = 'Product Features & QR Standees | Reviqx AI';
$seo_description = 'Explore Reviqx AI review drafting, QR designs, store analytics and QR standee styles.';
$canonical_url = '/features/';
$featureBase = htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8');
$featureItems = [
    ['qr-flyers', 'Review QR designs', 'Choose a design and download your QR as a PNG or print-ready PDF.', 'M3 8V3h5m8 0h5v5m0 8v5h-5m-8 0H3v-5M8 8h8v8H8z'],
    ['ai-generator', 'AI review drafts', 'Help customers turn their own experience into a draft they can review and edit.', 'M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5z'],
    ['google-integration', 'Store analytics', 'See QR activity and review trends in your store dashboard.', 'M3 20h18M6 17v-5m6 5V7m6 10V3'],
    ['review-settings', 'Review settings', 'Customize your business details, review language and draft preferences.', 'M4 7h16M4 17h16M9 4v6m6 4v6'],
];
$standeeStyles = [
    ['plastic_stand.png', 'Clear stand', 'A clean, upright display for counters and desks.'],
    ['wooden_stand.png', 'Wooden stand', 'A warm tabletop holder for a printed QR card.'],
    ['paper_tent.png', 'Paper tent', 'A folded display for tables and reception areas.'],
];
include __DIR__ . '/header.php';
?>
<style>
.rx-features { color: var(--rx-navy); font-family: var(--rx-font-body); }
.rx-features * { box-sizing: border-box; }
.rx-features .rf-wrap { width: min(1120px, calc(100% - 48px)); margin-inline: auto; }
.rx-features .rf-hero { background: linear-gradient(125deg, var(--rx-white), var(--rx-cloud-white) 52%, #e5f2fc); padding: clamp(32px, 5vw, 72px) 0; }
.rx-features .rf-hero-grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: clamp(28px, 5vw, 76px); align-items: center; }
.rx-features .rf-kicker { display: inline-block; padding: 6px 12px; border: 1px solid var(--rx-ice-blue); border-radius: 99px; color: var(--rx-deep-blue); background: var(--rx-white); font-size: 13px; font-weight: 650; }
.rx-features h1, .rx-features h2 { font-family: var(--rx-font-display); color: var(--rx-navy); line-height: 1.2; letter-spacing: -.035em; }
.rx-features h1 { font-size: clamp(32px, 4.1vw, 58px); margin: 18px 0; }
.rx-features h2 { font-size: clamp(26px, 3vw, 40px); margin: 0 0 12px; }
.rx-features h3 { font-size: 19px; color: var(--rx-navy); margin: 0 0 8px; }
.rx-features p { color: var(--rx-text-secondary); font-size: 16px; line-height: 1.65; margin: 0; }
.rx-features .rf-hero-image { margin: 0; border-radius: 24px; overflow: hidden; border: 1px solid var(--rx-border); box-shadow: var(--rx-shadow); background: var(--rx-white); }
.rx-features .rf-hero-image img, .rx-features .rf-standee img { display: block; width: 100%; height: auto; aspect-ratio: 1; object-fit: cover; }
.rx-features .rf-hero-image img { max-height: 420px; object-fit: contain; background: #f2f2f1; }
.rx-features .rf-section { padding: clamp(42px, 6vw, 88px) 0; }
.rx-features .rf-section + .rf-section { border-top: 1px solid var(--rx-border); background: var(--rx-cloud-white); }
.rx-features .rf-section-intro { margin-bottom: 26px; }
.rx-features .rf-cards { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 16px; }
.rx-features .rf-card, .rx-features .rf-standee { border: 1px solid var(--rx-border); background: var(--rx-white); border-radius: 18px; overflow: hidden; }
.rx-features .rf-card { padding: 22px; }
.rx-features .rf-card svg { width: 25px; height: 25px; color: var(--rx-deep-blue); margin-bottom: 14px; }
.rx-features .rf-card p, .rx-features .rf-standee p { font-size: 14px; }
.rx-features .rf-gallery { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 18px; }
.rx-features .rf-standee { margin: 0; }
.rx-features .rf-standee figcaption { padding: 18px; }
.rx-features [id] { scroll-margin-top: 100px; }
@media (max-width: 850px) {
    .rx-features .rf-cards { grid-template-columns: repeat(2, minmax(0,1fr)); }
    .rx-features .rf-hero-grid { gap: 24px; }
}
@media (max-width: 640px) {
    .rx-features .rf-wrap { width: calc(100% - 32px); }
    .rx-features .rf-hero-grid, .rx-features .rf-gallery { grid-template-columns: 1fr; }
    .rx-features .rf-hero-image { max-width: 390px; width: 100%; margin-inline: auto; }
    .rx-features .rf-cards { grid-template-columns: 1fr; }
    .rx-features .rf-standee img { max-height: 340px; object-fit: contain; background: #f2f2f1; }
}
</style>
<div class="rx-features">
    <section class="rf-hero">
        <div class="rf-wrap rf-hero-grid">
            <div>
                <span class="rf-kicker">Reviqx AI Toolkit</span>
                <h1>Product features for Google reviews</h1>
                <p>Create a review QR, help customers draft feedback and follow activity from your store dashboard.</p>
            </div>
            <figure class="rf-hero-image">
                <img src="<?= $featureBase ?>/uploads/products/plastic_stand.png" alt="Clear QR review standee" width="1024" height="1024">
            </figure>
        </div>
    </section>
    <section class="rf-section" aria-labelledby="product-features-heading">
        <div class="rf-wrap">
            <div class="rf-section-intro">
                <h2 id="product-features-heading">Product features</h2>
                <p>Tools for setting up and managing your review experience.</p>
            </div>
            <div class="rf-cards">
                <?php foreach ($featureItems as [$id, $title, $description, $iconPath]): ?>
                    <article class="rf-card" id="<?= $id ?>">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $iconPath ?>"/></svg>
                        <h3><?= $title ?></h3>
                        <p><?= $description ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <section class="rf-section" id="qr-standees" aria-labelledby="standee-heading">
        <div class="rf-wrap">
            <div class="rf-section-intro">
                <h2 id="standee-heading">QR standee styles</h2>
                <p>See display examples for placing your printed review QR in your store.</p>
            </div>
            <div class="rf-gallery">
                <?php foreach ($standeeStyles as [$image, $title, $description]): ?>
                    <figure class="rf-standee">
                        <img src="<?= $featureBase ?>/uploads/products/<?= $image ?>" alt="<?= $title ?> QR review standee example" width="1024" height="1024" loading="lazy">
                        <figcaption><h3><?= $title ?></h3><p><?= $description ?></p></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>

        </div>
    </section>
</div>
<?php include __DIR__ . '/footer.php'; ?>