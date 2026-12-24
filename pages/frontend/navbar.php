<?php $navBase = htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8'); ?>
<header class="rx-navbar" id="rx-navbar"><div class="rx-nav-wrap rx-nav-bar">
    <a class="rx-brand-link" href="<?= $navBase ?>/?route=home#hero" aria-label="Reviqx AI home"><span class="rx-wordmark" aria-hidden="true"></span></a>
    <nav id="rx-menu" class="rx-menu" aria-label="Main navigation">
        <a href="<?= $navBase ?>/how-it-works/">How It Works</a><a href="<?= $navBase ?>/pricing/">Pricing</a>
        <a href="<?= $navBase ?>/about/">About</a><a href="<?= $navBase ?>/features/">Features</a>
    </nav>
    <a class="rx-login" href="<?= $navBase ?>/login/" aria-label="Log in" title="Log in"><svg class="rx-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></a>
    <button type="button" id="rx-toggle" aria-controls="rx-menu" aria-expanded="false" aria-label="Toggle navigation"><svg class="rx-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
</div></header><div class="rx-navbar-spacer" aria-hidden="true"></div>
<script>
(() => {
const toggle = document.getElementById('rx-toggle');
const menu = document.getElementById('rx-menu');
function setMenu(open) {
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('open', open);
}
toggle.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
menu.addEventListener('click', () => setMenu(false));
document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });
})();
</script>
