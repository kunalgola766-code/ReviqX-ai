<?php
$notice = $_SESSION['subscription_notice'] ?? '';
$choosePlanPrompt = !$billingView && (($_GET['choose_plan'] ?? '') === '1');
$expected = $billingView ? 'renewal' : ($choosePlanPrompt ? 'selection' : 'welcome');
if ($notice !== $expected && !($choosePlanPrompt && $notice === '')) return;
if ($notice === $expected) unset($_SESSION['subscription_notice']);
?>
<style>
.rx-notice{border:1px solid #c1e8ff;border-radius:22px;padding:clamp(24px,5vw,40px);width:min(440px,calc(100% - 32px));color:#021024;background:#fff;box-shadow:0 24px 75px #02102430;font:16px/1.55 var(--rx-font-body,Arial,sans-serif)}
.rx-notice{position:relative}.rx-notice-close{position:absolute;top:12px;right:12px;width:34px;height:34px;border:1px solid #c1e8ff;border-radius:50%;background:#f5faff;color:#052659;font-size:21px;line-height:1;cursor:pointer}
.rx-notice::backdrop{background:#02102477;backdrop-filter:blur(4px)}
.rx-notice h2{font:700 clamp(25px,5vw,32px)/1.2 var(--rx-font-heading,Georgia,serif);margin:0 0 12px}
.rx-notice p{color:#36516c;margin:0 0 22px}
.rx-notice-actions{display:flex;gap:10px;flex-wrap:wrap}
.rx-notice-actions a,.rx-notice-actions button{font:600 14px/1.4 var(--rx-font-body,Arial,sans-serif);border:1px solid #c1e8ff;border-radius:11px;padding:11px 15px;text-decoration:none;color:#052659;background:#fff;cursor:pointer}
.rx-notice-actions .primary{background:#052659;border-color:#052659;color:#fff}
</style>
<dialog class="rx-notice" id="subscription-notice" aria-labelledby="subscription-notice-title">
<button class="rx-notice-close" type="button" aria-label="Close welcome message" data-close>&times;</button>
<h2 id="subscription-notice-title"><?= $notice === 'welcome' ? 'Welcome to ReviqX AI!' : ($notice === 'renewal' ? 'Renew your subscription' : 'Choose your plan') ?></h2>
<p><?= $notice === 'welcome' ? 'Activate your business with a smart QR code and start simplifying customer feedback.' : ($notice === 'renewal' ? 'Choose a plan to restore access to your store dashboard. Your QR code and history are preserved.' : 'Select a billing period to continue with your Reviqx AI QR code setup.') ?></p>
<div class="rx-notice-actions">
<?php if ($notice === 'welcome'): ?>
<a class="primary" href="#pro-plans">Get Your QR Code</a>
<button type="button" data-explore>Explore Plans</button>
<?php elseif ($notice === 'renewal'): ?>
<button type="button" class="primary" data-explore>Renew Subscription</button>
<?php else: ?>
<button type="button" class="primary" data-explore>View billing options</button>
<?php endif; ?>
</div>
</dialog>
<script>
(()=>{const d=document.getElementById('subscription-notice');
if(!d||typeof d.showModal!=='function')return;
d.querySelector('[data-explore]')?.addEventListener('click',()=>{d.close();document.getElementById('pro-plans')?.scrollIntoView({behavior:'smooth',block:'start'});});
d.querySelector('[data-close]')?.addEventListener('click',()=>d.close());
d.showModal();})();
</script>
