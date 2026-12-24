<?php
/**
 * dashboard.php
 * Main dashboard view for Business Owners - Fully Responsive.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$placeId = $business['place_id'];
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'link_google_location') {
    $locName = isset($_POST['google_location_name']) ? trim($_POST['google_location_name']) : '';
    if (!empty($locName)) {
        if (strpos($locName, 'accounts/') === false) {
            $owner = $db->getUserById($ownerId);
            $accId = !empty($owner['google_id']) ? $owner['google_id'] : '';
            if ($accId) {
                $clean = preg_replace('#^locations/#', '', $locName);
                $locName = "accounts/{$accId}/locations/{$clean}";
            }
        }
        try {
            $db->updateBusiness($placeId, ['google_location_name' => $locName, 'google_connected' => 1]);
            $successMsg = 'Successfully linked your Google Business Profile location!';
            $business = $db->getBusinessByOwnerId($ownerId);
        } catch (Exception $e) {
            $errorMsg = 'Failed to link location: ' . $e->getMessage();
        }
    } else {
        $errorMsg = 'Please select a valid location.';
    }
}

$daily = $db->getDailyFunnelAnalytics($placeId, 7);
$reviewPreferences = json_decode($business['ai_review_info'] ?? '', true) ?: [];
$weekStats = [
    'QR scans' => 'qr_scan',
    'Reviews selected' => 'select_review',
    'Google redirects' => 'redirect',
    'Private feedback' => 'submit_feedback',
];
$visits = array_sum(array_column($daily, 'click'));
$drafts = array_sum(array_column($daily, 'generate_review'));
$peak = max(1, ...array_values(array_column($daily, 'click')), ...array_values(array_column($daily, 'generate_review')));
$account = $db->getUserById($ownerId);
$expiry = strtotime($account['plan_expires_at'] ?? '');
$hasPaidPlan = ($account['plan_status'] ?? '') === 'active'
    && !in_array($account['payment_plan'] ?? '', ['', 'Unpaid', 'Free Trial', 'Free Plan', 'trial', 'free'], true)
    && ($expiry === false || $expiry > time());
$planLabel = match ($account['payment_plan'] ?? '') {
    'Free Trial', 'Free Plan' => 'Complimentary access',
    'Unpaid' => 'Awaiting payment',
    'Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Pro_Lifetime' => 'Pro Plan',
    default => 'Subscription',
};
$monthlyCount = 0;
$rating = null;
$recent = [];
$pdo = $db->getPdo();
if ($pdo) {
    $summary = $pdo->prepare("SELECT AVG(rating), SUM(created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                              FROM reviews WHERE place_id = ?");
    $summary->execute([$placeId]);
    [$rating, $monthlyCount] = $summary->fetch(PDO::FETCH_NUM);
    $latest = $pdo->prepare("SELECT reviewer_name, rating, review_text, created_at FROM reviews
                             WHERE place_id = ? ORDER BY created_at DESC, id DESC LIMIT 4");
    $latest->execute([$placeId]);
    $recent = $latest->fetchAll(PDO::FETCH_ASSOC);
} else {
    $records = $db->getReviewsByPlaceId($placeId);
    $recent = array_slice($records, 0, 4);
    $rating = $records ? array_sum(array_column($records, 'rating')) / count($records) : null;
    foreach ($records as $record) {
        if (substr($record['created_at'] ?? '', 0, 7) === date('Y-m')) $monthlyCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Dashboard | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body { margin:0; background:var(--rx-cloud-white); color:var(--rx-navy); font: 15px/1.5 var(--rx-font-body); }
        .overview { flex:1; min-width:0; padding:clamp(20px,3vw,52px); }
        .overview h1, .overview h2, .overview p { margin:0; color:inherit; font-family:inherit; }
        .overview h1 { font-size:clamp(24px,3vw,38px); letter-spacing:-.04em; overflow-wrap:anywhere; }
        .overview h2 { font-size:19px; letter-spacing:-.02em; }
        .overview small, .overview p { color:var(--rx-text-secondary); }
        .overview-head, .overview-plan, .overview-row { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; }
        .overview-head { margin-bottom:26px; }
        .overview-head small { font-weight:600; color:var(--rx-deep-blue); text-transform:uppercase; letter-spacing:.09em; }
        .overview-grid { display:grid; grid-template-columns:1.2fr 1fr; gap:20px; }
        .overview-grid > * { min-width:0; }
        .overview-plan { margin-top:20px; }
        .overview-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-top:20px; }
        .overview-summary a { display:grid; gap:6px; border:1px solid var(--rx-ice-blue); border-radius:16px; padding:18px; background:white; overflow-wrap:anywhere; }
        .overview-summary a:hover { border-color:var(--rx-soft-blue); }
        .overview-summary small { font-size:13px; font-weight:400; }
        .overview-week { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-top:18px; padding-top:14px; border-top:1px solid var(--rx-cloud-white); }
        .overview-week strong { display:block; color:var(--rx-navy); font-size:19px; }
        @media(max-width:680px) {
            .overview-summary { grid-template-columns:1fr; gap:8px; }
            .overview-week { grid-template-columns:1fr 1fr; }
        }
        .overview a:not(.owner-button) { color:var(--rx-deep-blue); font-weight:600; text-decoration:none; }
        .overview-chart { display:flex; gap:5%; height:200px; margin:24px 0 8px; background:repeating-linear-gradient(to top,var(--rx-cloud-white) 0 1px,transparent 1px 25%); }
        .overview-day { flex:1; display:flex; align-items:end; justify-content:center; gap:4px; }
        .overview-day span { width:32%; max-width:24px; border-radius:6px 6px 0 0; background:var(--rx-steel-blue); }
        .overview-day span+span { background:var(--rx-deep-blue); }
        .overview-labels { display:flex; gap:5%; text-align:center; }
        .overview-labels small { flex:1; }
        .overview-key { display:flex; gap:18px; margin-top:15px; }
        .overview-key small::before { content:''; display:inline-block; width:9px; height:9px; margin-right:6px; background:var(--rx-steel-blue); border-radius:50%; }
        .overview-key small+small::before { background:var(--rx-deep-blue); }
        .overview-review { margin-top:14px; border-top:1px solid var(--rx-cloud-white); padding-top:12px; overflow-wrap:anywhere; }
        .overview-review p { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; font-size:14px; }
        .overview-row span { color:#995b00; }
        .overview-empty { padding:38px 0; }
        @media(max-width:1000px) { .overview-grid { grid-template-columns:1fr; } }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content overview">
        <header class="overview-head">
            <div><small>Dashboard</small><h1><?= htmlspecialchars($business['business_name']) ?></h1></div>
            <a class="owner-button" href="index.php?route=business/analytics">View analytics &rarr;</a>
        </header>
        <?php if ($successMsg || $errorMsg): ?><p role="status"><?= htmlspecialchars($successMsg ?: $errorMsg) ?></p><?php endif; ?>
        <section class="owner-stats" aria-label="Store highlights">
            <div class="owner-stat">Page visits<strong><?= number_format($visits) ?></strong><small>Last 7 days</small></div>
            <div class="owner-stat">Review generations<strong><?= number_format($drafts) ?></strong><small>Last 7 days</small></div>
            <div class="owner-stat">Reviews recorded<strong><?= number_format((int)$monthlyCount) ?></strong><small>This month</small></div>
            <div class="owner-stat">Average rating<strong><?= $rating === null ? '&mdash;' : number_format($rating, 1).' / 5' ?></strong><small>All recorded reviews</small></div>
        </section>
        <div class="overview-grid">
            <section class="owner-panel">
                <div class="overview-row"><h2>Customer activity</h2><small>Last 7 days</small></div>
                <div class="overview-key"><small>Visits</small><small>Generations</small></div>
                <?php if (!$visits && !$drafts): ?>
                    <p class="overview-empty">No visits or review generations in the last seven days.</p>
                <?php else: ?>
                    <div class="overview-chart">
                        <?php foreach ($daily as $day):
                            $caption = $day['date'].' / '.$day['click'].' visits / '.$day['generate_review'].' generations'; ?>
                            <div class="overview-day" role="img" aria-label="<?= htmlspecialchars($caption) ?>" title="<?= htmlspecialchars($caption) ?>">
                                <span style="height:<?= 100*$day['click']/$peak ?>%"></span>
                                <span style="height:<?= 100*$day['generate_review']/$peak ?>%"></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="overview-labels"><?php foreach ($daily as $day): ?><small><?= htmlspecialchars($day['label']) ?></small><?php endforeach; ?></div>
                <?php endif; ?>
                <div class="overview-week" aria-label="Last seven days">
                    <?php foreach ($weekStats as $label => $event): ?>
                        <small><strong><?= number_format(array_sum(array_column($daily, $event))) ?></strong><?= $label ?></small>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="owner-panel">
                <h2>Recent reviews</h2>
                <?php if (!$recent): ?><p class="overview-empty">Your latest reviews will appear here when recorded.</p><?php endif; ?>
                <?php foreach ($recent as $review): ?>
                    <article class="overview-review">
                        <div class="overview-row"><b><?= htmlspecialchars($review['reviewer_name'] ?: 'Customer') ?></b><span>&#9733; <?= (int)$review['rating'] ?>/5</span></div>
                        <p><?= htmlspecialchars($review['review_text'] ?? '') ?></p>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>
        <div class="overview-summary">
            <a href="index.php?route=business/profile">
                Review Settings &rarr;
                <small><?= htmlspecialchars($reviewPreferences['language'] ?? 'English') ?> &middot; <?= (int)($reviewPreferences['length'] ?? 200) ?> characters &middot; Emojis <?= ($reviewPreferences['use_emojis'] ?? true) ? 'on' : 'off' ?></small>
            </a>
            <a href="index.php?route=business/qr">
                Review QR &rarr;
                <small>A6 vertical standee &middot; Preview and print</small>
            </a>
            <a href="index.php?route=business/settings">
                Store settings &rarr;
                <small><?= htmlspecialchars($business['address'] ?: 'Update store details') ?></small>
            </a>
        </div>
        <section class="owner-panel overview-plan">
            <div>
                <small><?= $planLabel ?> &middot; <?= htmlspecialchars(ucfirst($account['plan_status'] ?? '')) ?></small>
                <h2>Plan expiry &middot; <?= $expiry === false ? 'No date set' : date('j F Y', $expiry) ?></h2>
            </div>
            <a class="owner-button" href="index.php?route=business/billing"><?= $hasPaidPlan ? 'Upgrade Plan' : 'Purchase' ?> &rarr;</a>
        </section>
    </main>
</div>
</body>
</html>
