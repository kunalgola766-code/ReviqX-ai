<?php
// Shared by public pricing and the signed-in billing page.
require_once __DIR__ . '/../../modules/payment/PaymentController.php';
global $db, $config;
$terms = PaymentController::PRO_TERMS;
$initial = PaymentController::proKey($_GET['plan'] ?? '') ?? ($billingView ? PaymentController::proKey($currentPlan) : null) ?? 'Pro_Monthly';
$hasPurchasedPlan = $billingView && !in_array(strtolower(trim($currentPlan)), ['', 'unpaid', 'free trial', 'free plan', 'trial', 'free'], true);
$checkout = '/index.php?route=business/onboard&plan=';
$baseUrl = rtrim($config['app_url'], '/');
$proFeatures = [
    'AI review drafts',
    'Custom keywords, services and writing styles',
    'Personalized QR code and printable standee',
    'Review tracking and growth analytics',
    'Google Business Profile analysis',
    'Ad-free experience and priority support',
];
?>
<style>
.rx-pro {
    --accent: <?= $billingView ? '#16773c' : '#5d40e9' ?>;
    max-width: 1140px;
    margin: 0 auto;
    padding: clamp(32px, 5vw, 76px) 0;
    color: var(--rx-navy);
    text-align: center;
    container-type: inline-size;
}
.rx-pro * { box-sizing: border-box; }
.rx-pro h1, .rx-pro > h2 {
    margin: 0 0 12px;
    color: var(--rx-navy);
    font-size: clamp(32px, 4vw, 52px);
    line-height: 1.12;
    letter-spacing: -.05em;
    font-weight: 800;
}
.rx-pro > p { font-size: 16px; color: var(--rx-text-secondary); margin: 0 0 30px; }
.rx-pro .rx-plan-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: clamp(14px, 2vw, 24px); text-align: left; }
.rx-pro .rx-plan-card {
    display: flex;
    flex-direction: column;
    padding: clamp(18px, 2.3vw, 32px);
    border: 1px solid var(--rx-ice-blue);
    border-radius: 22px;
    background: var(--rx-white);
    box-shadow: 0 8px 28px #1723500b;
    scroll-margin-top: 100px;
}
.rx-pro .rx-plan-card.is-selected { border-color: var(--accent); box-shadow: 0 8px 30px #17235014; }
.rx-pro .rx-plan-card h2, .rx-pro .rx-plan-card h3 { margin: 0 0 8px; color: var(--rx-navy); font-size: clamp(20px, 2vw, 26px); line-height: 1.25; }
.rx-pro .rx-plan-duration { margin: 0; color: var(--rx-text-secondary); font-size: 14px; }
.rx-pro .rx-discount { display: flex; align-items: center; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
.rx-pro .rx-discount del { color: var(--rx-text-secondary); font-size: 16px; }
.rx-pro .rx-discount span { color: var(--accent); background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 99px; padding: 3px 9px; font-size: 13px; font-weight: 700; }
.rx-pro .rx-discount + .rx-plan-price { margin-top: 5px; }
.rx-pro .rx-plan-price { margin: 20px 0 3px; color: var(--rx-navy); font-size: clamp(28px, 3.4vw, 44px); font-weight: 800; letter-spacing: -.045em; line-height: 1.2; overflow-wrap: anywhere; }
.rx-pro .rx-buy { display: block; margin: 22px 0 0; padding: 13px 10px; border-radius: 12px; background: var(--accent); color: white; text-align: center; font-weight: 700; text-decoration: none; }
.rx-pro .rx-buy:hover { filter: brightness(.9); }
.rx-pro .rx-plan-features { list-style: none; padding: 17px 0 0; margin: 22px 0 0; border-top: 1px solid var(--rx-ice-blue); }
.rx-pro .rx-plan-features li { display: flex; align-items: baseline; gap: 9px; padding: 6px 0; color: var(--rx-deep-blue); font-size: 14px; line-height: 1.5; }
.rx-pro .rx-plan-features li::before { content: "✓"; color: var(--accent); font-weight: 800; flex: none; }
.rx-pro a:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }
@container (max-width: 690px) {
    .rx-pro .rx-plan-grid { grid-template-columns: 1fr; }
}
@media (max-width: 760px) {
    .rx-pro .rx-plan-grid { grid-template-columns: 1fr; }
}
</style>
<section class="rx-pro" id="pro-plans" aria-label="Pro Plan" data-initial-period="<?= $terms[$initial]['hash'] ?>">
    <?php if ($billingView): ?><h2><?= $hasPurchasedPlan ? 'Upgrade or Renew Plan' : 'Pro Plan' ?></h2><?php else: ?><h1>Pro Plan</h1><?php endif; ?>
    <p><?= $hasPurchasedPlan ? 'Compare billing periods to renew or upgrade your subscription.' : 'Compare billing periods. Every option includes the same Pro features.' ?></p>
    <div class="rx-plan-grid">
        <?php foreach ($terms as $key => $term):
            $info = PaymentController::getPlanDetails($db, $key);
            $buttonLabel = $hasPurchasedPlan ? ($currentPlan === $key ? 'Renew Plan' : 'Upgrade Plan') : ($billingView ? 'Purchase Plan' : 'Choose Pro');
        ?>
            <article class="rx-plan-card<?= $key === $initial ? ' is-selected' : '' ?>" data-period="<?= $term['hash'] ?>">
                <?php if ($billingView): ?><h3><?= $term['label'] ?></h3><?php else: ?><h2><?= $term['label'] ?></h2><?php endif; ?>
                <p class="rx-plan-duration"><?= ucfirst($info['period_label']) ?></p>
                <?php if ($info['price'] !== null): ?>
                    <?php if ($info['original_price'] !== null): ?>
                        <div class="rx-discount">
                            <del aria-label="Original price ₹<?= number_format($info['original_price']) ?>">₹<?= number_format($info['original_price']) ?></del>
                            <span><?= $info['discount_percent'] > 0 ? rtrim(rtrim(number_format($info['discount_percent'], 1), '0'), '.') . '%' : '&lt;0.1%' ?> off</span>
                        </div>
                    <?php endif; ?>
                    <div class="rx-plan-price">₹<?= number_format($info['price']) ?></div>
                    <p class="rx-plan-duration">₹<?= number_format((float)$info['price'] / (int)$term['months'], 2) ?> / month · Total for <?= $info['period_label'] ?></p>
                    <a class="rx-buy" data-price="<?= $info['price'] ?>" data-label="<?= $info['display_name'] ?>"
                       aria-label="<?= $buttonLabel ?> — <?= $term['label'] ?>"
                       href="<?= htmlspecialchars($baseUrl . $checkout . $key, ENT_QUOTES, 'UTF-8') ?>"><?= $buttonLabel ?> &rarr;</a>
                <?php else: ?>
                    <div class="rx-plan-price">Unavailable</div>
                    <p class="rx-plan-duration">This billing period is currently unavailable.</p>
                <?php endif; ?>
                <ul class="rx-plan-features" aria-label="Included Pro features">
                    <?php foreach ($proFeatures as $feature): ?><li><?= $feature ?></li><?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<script>
(() => {
    const root = document.querySelector('.rx-pro');
    const cards = [...root.querySelectorAll('[data-period]')];
    const aliases = {'monthly':'1-month', 'quarterly':'3-months', 'annual':'yearly'};
    function highlightPeriod() {
        const requested = location.hash.slice(1) || new URLSearchParams(location.search).get('tab');
        const period = aliases[requested] || requested || root.dataset.initialPeriod;
        const selected = cards.some(card => card.dataset.period === period) ? period : root.dataset.initialPeriod;
        cards.forEach(card => card.classList.toggle('is-selected', card.dataset.period === selected));
    }
    highlightPeriod();
    window.addEventListener('hashchange', highlightPeriod);
    root.querySelectorAll('.rx-buy').forEach(link => link.addEventListener('click', () => {
        if (typeof fbq === 'function') fbq('track', 'InitiateCheckout', {
            content_name: link.dataset.label, content_category:'Subscription', currency:'INR',
            value:Number(link.dataset.price), num_items:1
        });
    }));
})();
</script>