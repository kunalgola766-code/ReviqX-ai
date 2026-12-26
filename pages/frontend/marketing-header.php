<?php
global $config, $db;
$root = rtrim($config['app_url'], '/');
$base = htmlspecialchars($root, ENT_QUOTES, 'UTF-8');
$siteHost = parse_url($root, PHP_URL_HOST);
$waNumber = preg_replace('/\D/', '', (string)($db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
$title = $seo_title ?? 'RevIQX AI | Google Review QR Codes for Local Businesses';
$description = $seo_description ?? 'Let customers scan your QR code, draft a review from their experience with AI, and post it on Google.';
$canonical = $base.($canonical_url ?? '/');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?></title>
<meta name="description" content="<?= $description ?>">
<link rel="canonical" href="<?= $canonical ?>">
<meta property="og:title" content="<?= $title ?>">
<meta property="og:description" content="<?= $description ?>">
<meta property="og:url" content="<?= $canonical ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= $base ?>/uploads/img/icon.png">
<meta name="twitter:card" content="summary">
<link rel="icon" href="<?= $base ?>/assets/img/favicon.png">
<link rel="stylesheet" href="<?= $base ?>/assets/css/font-awesome.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/css/home.css?v=17">
</head><body>
<?php
$buy=$base.'/pricing/?choose_plan=1#pro-plans';
?>
<?php require __DIR__."/navbar.php"; ?>
<main id="hero">
