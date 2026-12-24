<?php
global $config, $db;
$root = rtrim($config['app_url'], '/');
$base = htmlspecialchars($root, ENT_QUOTES, 'UTF-8');
$siteHost = parse_url($root, PHP_URL_HOST);
$contactDomain = in_array($siteHost, ['localhost', '127.0.0.1', '::1'], true) ? 'reviqxai.com' : $siteHost;
$waNumber = preg_replace('/\D/', '', (string)($db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
$title = 'RevIQX AI | Google Review QR Codes for Local Businesses';
$description = 'Let customers scan your QR code, draft a review from their experience with AI, and post it on Google.';
$industries = [
    ['coffee', 'Cafes', 'Cafes & Restaurants'], ['cut', 'Salons', 'Salons & Spas'],
    ['clinic', 'Clinics', 'Clinics & Hospitals'], ['bag', 'Retail Stores', 'Retail Shops'],
    ['gym', 'Gyms', 'Gyms & Fitness'], ['bed', 'Hotels', 'Hotels & Homestays'],
];
$benefits = [
    ['bolt', 'Super Simple', 'Set up in minutes, no technical skills needed.'],
    ['shield', 'Customer Control', 'Customers can edit every word before posting.'],
    ['chart', 'Boost Visibility', 'Help new customers find and compare your business.'],
    ['spark', 'AI-Powered', 'Turn customer feedback into a personal review draft.'],
];
$reviews = [
    [130, 'Rohit Mehra', 'Cafe Owner, Noida', 'Super easy to use! We got 3× more Google reviews in just 2 weeks.'],
    [422, 'Sneha Kapoor', 'Salon Owner, Delhi', 'Customers love it. The AI review feature is simple and works perfectly.'],
    [714, 'Dr. Arjun Verma', 'Clinic Owner, Gurgaon', 'A great tool to build trust and bring more patients to our clinic.'],
];
$faqs = [
    'Is it compliant with Google’s policies?' => 'Ask all customers for honest feedback about a real visit. Avoid incentives or requesting only positive reviews. Customers should check that the draft reflects their own experience before they post.',
    'Do I need any technical skills to set it up?' => 'No. Create an account, add your business details and Google listing, then download your QR code and display it where customers can scan it.',
    'Can I use it for multiple store locations?' => 'Each QR code points to a specific Google business listing. Use a separate account and QR code for each location.',
    'How does the AI generate reviews?' => 'Customers share details of their visit. AI uses those details to suggest wording. Customers can edit the draft or write their own review before posting on Google.',
];
$icons = [
    'coffee'=>'M3 8h14v6a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z M17 9h2a3 3 0 0 1 0 6h-2 M6 2v3m4-3v3m4-3v3',
    'cut'=>'M9 16 19 3M5 3l14 13M9 18a3 3 0 1 1-6 0 3 3 0 1 1 6 0m12 0a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
    'clinic'=>'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
    'bag'=>'M5 7h14l1 14H4z M9 10V6a3 3 0 0 1 6 0v4',
    'gym'=>'M2 10v4m3-7v10m3-8v6m8-6v6m3-8v10m3-7v4M2 12h20',
    'bed'=>'M2 4v16m20 0v-9a3 3 0 0 0-3-3h-8v7M2 15h20M9 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0',
    'bolt'=>'M14 2 3 14h8l-1 8 11-13h-8z',
    'shield'=>'M12 2 3 6v5q0 7 9 11 9-4 9-11V6z M8 12l3 3 5-6',
    'chart'=>'M3 14h4v7H3zM10 9h4v12h-4zM17 3h4v18h-4z',
    'spark'=>'M11 4q1 8 9 9-8 1-9 9-1-8-9-9 8-1 9-9zM19 2v6m-3-3h6M4 3v4M2 5h4',
    'scan'=>'M3 8V3h5m8 0h5v5m0 8v5h-5m-8 0H3v-5M8 8h8v8H8zM6 18 18 6',
    'user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0z',
    'arrow'=>'M3 12h17m-7-7 7 7-7 7',
];
$icon = static function ($key) use ($icons) {
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$icons[$key].'"/></svg>';
};
$logo = '<span class="wordmark"><span class="brand-mark" aria-hidden="true"></span>RevIQX AI</span>';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?></title>
<meta name="description" content="<?= $description ?>">
<link rel="canonical" href="<?= $base ?>/">
<meta property="og:title" content="<?= $title ?>">
<meta property="og:description" content="<?= $description ?>">
<meta property="og:url" content="<?= $base ?>/">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= $base ?>/uploads/img/icon.png">
<meta name="twitter:card" content="summary">
<link rel="icon" href="<?= $base ?>/assets/img/favicon.png">
<link rel="preload" as="image" href="<?= $base ?>/assets/img/reviqx-hero-reference.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link rel="stylesheet" href="<?= $base ?>/assets/css/home.css?v=3">
<link rel="stylesheet" href="<?= $base ?>/assets/css/font-awesome.min.css">
<script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'Organization','name'=>'RevIQX AI','url'=>$root.'/','logo'=>$root.'/uploads/img/icon.png'],
    ['@type'=>'WebSite','name'=>'RevIQX AI','url'=>$root.'/'],
    ['@type'=>'SoftwareApplication','name'=>'RevIQX AI','applicationCategory'=>'BusinessApplication','operatingSystem'=>'Web','description'=>$description],
]], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body id="top">
<?php include __DIR__ . '/navbar.php'; ?>
<main>
<section class="hero reference-hero" id="hero">
    <div class="hero-inner">
        <div class="hero-copy">
            <div class="eyebrow"><span class="google" aria-hidden="true"></span>Google Reviews &bull; Powered by AI</div>
            <h1>Turn Happy Customers<br class="hero-desktop-break"> into Google Reviews <em>with AI.<span aria-hidden="true" class="hero-sparkle">&#10022;</span></em></h1>
            <p>A simple QR solution that helps your customers write genuine, high-quality Google reviews in seconds.</p>
            <div class="hero-actions">
                <a class="watch" href="<?= $base ?>/pricing/?choose_plan=1#pro-plans"><i class="fa-solid fa-qrcode" aria-hidden="true"></i>Get QR Code</a>
            </div>
            <div class="hero-proof"><span aria-hidden="true" class="hero-star">&#9733;</span><span><strong>4.9</strong> rating based on 10,000+ businesses &bull; Google Partner</span></div>
        </div>
        <div class="product" role="img" aria-label="A clear Google review QR stand, mobile AI review draft, and review growth illustration"></div>
    </div>
</section>
<div class="wrap">
    <section class="trusted">
        <h2>Trusted by Local Businesses</h2>
        <ul><?php foreach ($industries as [$symbol,$short]): ?><li><?= $icon($symbol) ?><?= $short ?></li><?php endforeach; ?></ul>
    </section>
    <section id="how" class="section">
        <span class="tag">How It Works</span>
        <h2>Get More Google Reviews in <span>3 Simple Steps</span></h2>
        <ol class="steps">
            <li>
                <div class="preview scan" aria-hidden="true"><div><i class="fa-solid fa-qrcode"></i></div></div>
                <h3>Scan</h3><p>Customer scans your QR code at your store.</p></li>
            <li>
                <div class="preview generate" aria-hidden="true"><div><?= $icon('spark') ?><b></b><b></b><b></b></div></div>
                <h3>Generate</h3><p>AI drafts a review based on their experience.</p></li>
            <li>
                <div class="preview post" aria-hidden="true"><div><span class="google"></span><span class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span><?= $icon('arrow') ?></div></div>
                <h3>Post</h3><p>Customer edits and posts it directly on Google.</p></li>
        </ol>
    </section>
    <section class="audience section">
        <div><span class="tag">Who It’s For</span><h2>Perfect for Every <br>Customer-Focused Business</h2></div>
        <ul><?php foreach ($industries as [$symbol,$short,$full]): ?><li><?= $icon($symbol) ?><?= $full ?></li><?php endforeach; ?></ul>
    </section>
    <section class="section">
        <span class="tag">Why Choose Us</span>
        <h2>More Reviews. More Trust. More Growth.</h2>
        <div class="benefits grid"><?php foreach ($benefits as [$symbol,$label,$copy]): ?>
            <article><?= $icon($symbol) ?><h3><?= $label ?></h3><p><?= $copy ?></p></article>
        <?php endforeach; ?></div>
    </section>
    <section class="section voices">
        <span class="tag">Reviews</span><h2>Loved by Business Owners</h2>
        <div class="reviews grid"><?php foreach ($reviews as [$x,$person,$role,$quote]): ?>
            <article>
                <div class="reviewer"><span class="avatar" style="--x:<?= $x ?>"></span>
                    <div><h3><?= $person ?></h3><p><?= $role ?></p><div class="stars" aria-label="5 out of 5 stars">★★★★★</div></div>
                </div><blockquote>“<?= $quote ?>”</blockquote>
            </article>
        <?php endforeach; ?></div>
    </section>
    <section class="faq section" id="faq">
        <div><span class="tag">FAQ</span><h2>Frequently <br>Asked Questions</h2></div>
        <div><?php foreach ($faqs as $question=>$answer): ?>
            <details><summary><?= $question ?></summary><p><?= $answer ?></p></details>
        <?php endforeach; ?></div>
    </section>
</div>
</main>
<?php include __DIR__ . '/public-footer.php'; ?>
<?php if ($waNumber && $db->getAppSetting('whatsapp_support_enabled', '0') === '1'): ?>
<a class="support" aria-label="WhatsApp support" href="https://wa.me/<?= $waNumber ?>?text=<?= rawurlencode($db->getAppSetting('whatsapp_support_message','Hi! I need help with RevIQX AI.')) ?>"><i class="fa-brands fa-whatsapp"></i></a>
<?php endif; ?>

</body>
</html>
