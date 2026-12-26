<?php
$navBase = htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= $navBase ?>/assets/css/navbar.css?v=21">
<header class="rx-navbar" id="rx-navbar">
    <a class="rx-brand-link" href="<?= $navBase ?>/" aria-label="ReviqX AI home"><span class="rx-symbol" aria-hidden="true"></span>REVIQX AI</a>
    <nav id="rx-menu" class="rx-menu" aria-label="Main navigation">
        <a href="<?= $navBase ?>/how-it-works/">How It Works</a>
        <a href="<?= $navBase ?>/pricing/">Pricing</a>
        <a href="<?= $navBase ?>/features/">Features</a>
    </nav>
    <div class="rx-actions">
        <a href="<?= $navBase ?>/login/">Log In</a>
        <a class="rx-qr" href="<?= $navBase ?>/pricing/?choose_plan=1#pro-plans">Get a QR Code</a>
    </div>
</header>
<div class="rx-navbar-spacer" aria-hidden="true"></div>
