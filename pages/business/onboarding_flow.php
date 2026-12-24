<?php
require_once __DIR__ . '/../../modules/business/OnboardingFlow.php';
require_once __DIR__ . '/onboarding_parts.php';
require_once __DIR__ . '/../../modules/ai/languages.php';
global $db, $config;
if (empty($_SESSION['user'])) redirect('/?route=login');
if (($_SESSION['user']['role'] ?? '') !== 'business') redirect('/?route=business/onboard');
$userId = (int)$_SESSION['user']['id'];
$user = $db->getUserById($userId);
if (!$user) redirect('/?route=login');
$step = $onboardingStep ?? 'business';
$draft = OnboardingFlow::draft($db, $userId);
$plan = PaymentController::proKey($_POST['plan'] ?? $_GET['plan'] ?? $draft['plan_key'] ?? $_SESSION['pro_selection']['key'] ?? '');
if (!$plan || PaymentController::getPlanDetails($db, $plan)['price'] === null) redirect('/pricing/');
if ($db->getBusinessByOwnerId($userId)) redirect('/?route=business/plan-payment&plan=' . urlencode($plan));
OnboardingFlow::start($db, $userId, $plan);
$draft = OnboardingFlow::draft($db, $userId);
$business = $draft['business'] ?? [];
$review = $draft['review'] ?? [];
if ($step === 'review' && empty($business['complete'])) redirect('/?route=business/onboard&plan=' . urlencode($plan));
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $errors[] = 'Your session expired. Refresh and try again.';
    } else {
        $action = $_POST['action'] ?? 'continue';
        try {
            if ($step === 'personal') {
                $plan = PaymentController::proKey($_POST['plan'] ?? '');
                if (!$plan || PaymentController::getPlanDetails($db, $plan)['price'] === null) throw new InvalidArgumentException('Choose an available plan.');
                $name = trim((string)($_POST['name'] ?? ''));
                $phone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
                if (mb_strlen($name) < 2 || mb_strlen($name) > 100) throw new InvalidArgumentException('Enter your full name.');
                if (strlen($phone) !== 10) throw new InvalidArgumentException('Enter a 10-digit mobile number.');
                $stmt = $db->getPdo()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
                $stmt->execute([$name, '+91 ' . $phone, $userId]);
                $_SESSION['user']['name'] = $name;
                OnboardingFlow::start($db, $userId, $plan);
                redirect('/?route=business/onboard&plan=' . urlencode($plan));
            } elseif ($step === 'business') {
                $mode = 'manual';
                $category = trim((string)($_POST['category'] ?? ''));
                $business = ['mode' => $mode, 'category' => $category, 'name' => trim((string)($_POST['name'] ?? '')),
                    'address' => trim((string)($_POST['address'] ?? '')), 'review_url' => trim((string)($_POST['review_url'] ?? '')),
                    'place_id' => '', 'latitude' => 0, 'longitude' => 0];
                if ($action === 'draft') {
                    $business['complete'] = false;
                    OnboardingFlow::saveBusiness($db, $userId, $business);
                } else {
                    if (!in_array($category, OnboardingFlow::categories(), true)) throw new InvalidArgumentException('Choose a business category.');
                    if ($business['name'] === '' || mb_strlen($business['name']) > 255 || $business['address'] === '' || mb_strlen($business['address']) > 1000)
                        throw new InvalidArgumentException('Enter a business name and address.');
                    if (!OnboardingFlow::validReviewUrl($business['review_url'])) throw new InvalidArgumentException('Enter a valid HTTPS Google Maps or review link.');
                    $old = $draft['business']['place_id'] ?? '';
                    $business['place_id'] = str_starts_with($old, 'manual_') ? $old : 'manual_' . bin2hex(random_bytes(16));
                    $claimed = $db->getBusinessByPlaceId($business['place_id']);
                    if ($claimed && (int)$claimed['owner_id'] !== $userId) throw new InvalidArgumentException('This business is already connected to another account.');
                    $business['complete'] = true;
                    OnboardingFlow::saveBusiness($db, $userId, $business);
                    redirect('/?route=business/review-setup&plan=' . urlencode($plan));
                }
            } else {
                $review = ['products' => OnboardingFlow::tags($_POST['products'] ?? ''),
                    'staff' => OnboardingFlow::tags($_POST['staff'] ?? ''),
                    'language' => (string)($_POST['language'] ?? 'English'), 'length' => (int)($review['length'] ?? 200)];
                if (!AILanguages::isValid($review['language'])) throw new InvalidArgumentException('Choose a supported language.');
                if ($review['length'] < 100 || $review['length'] > 1000) throw new InvalidArgumentException('Enter a target length between 100 and 1,000 characters.');
                $review['complete'] = $action !== 'draft';
                OnboardingFlow::saveReview($db, $userId, $review);
                if ($action !== 'draft') redirect('/?route=business/plan-payment&plan=' . urlencode($plan));
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}
require_once __DIR__ . '/../../modules/ai/languages.php';
$base = rtrim($config['app_url'], '/');
$e = 'onboardingEscape';
$number = ['personal' => 1, 'business' => 2, 'review' => 3][$step];
$titles = ['personal' => 'Personal information', 'business' => 'Set up your business', 'review' => 'Review personalization'];
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($titles[$step]) ?> | Reviqx AI</title>
<link rel="stylesheet" href="<?= $e($base) ?>/assets/css/design-system.css">
<link rel="stylesheet" href="<?= $e($base) ?>/assets/css/onboarding.css">
</head><body class="ob-body">
<header class="ob-header"><a href="<?= $e($base) ?>/">Reviqx AI</a><span>Business onboarding</span></header>
<main class="ob-shell">
<?php onboardingSteps($number); ?>
<div class="ob-grid<?= $step === 'review' ? ' ob-grid-single' : '' ?>">
<section class="ob-card">
<div class="ob-eyebrow">Step <?= $number ?> of 4</div>
<h1><?= $e($titles[$step]) ?></h1>
<p class="ob-muted"><?= $step === 'personal' ? 'Confirm your account details and billing period.' : ($step === 'business' ? 'Enter your business details.' : 'Choose how review drafts are personalized.') ?></p>
<?php if ($errors): ?><div class="ob-error" role="alert"><?php foreach ($errors as $error): ?><p><?= $e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
<form method="post" id="ob-form">
<?= Csrf::inputField() ?>
<?php if ($step === 'personal'): ?>
<label>Full name<input name="name" required maxlength="100" value="<?= $e($user['name'] ?? '') ?>" autocomplete="name"></label>
<label>Email address<input value="<?= $e($user['email'] ?? '') ?>" type="email" readonly></label>
<label>Mobile number<input name="phone" required type="tel" value="<?= $e(preg_replace('/^\+91\s*/', '', $user['phone'] ?? '')) ?>" autocomplete="tel-national"></label>
<label>Subscription plan<select name="plan" required id="ob-plan"><?php onboardingPlanOptions($db, $plan); ?></select></label>
<?php elseif ($step === 'business'): ?>
<label>Business name<input name="name" required maxlength="255" placeholder="e.g. Sunrise Cafe" autocomplete="organization" value="<?= $e($business['name'] ?? '') ?>"></label>
<label>Business address<input name="address" required maxlength="1000" placeholder="e.g. 12 Park Road, Jaipur, Rajasthan 302001" autocomplete="street-address" value="<?= $e($business['address'] ?? '') ?>"></label>
<label>Google review or Maps link<input name="review_url" required type="url" value="<?= $e($business['review_url'] ?? '') ?>" placeholder="https://search.google.com/local/writereview?..."></label>
<a id="ob-verify-link" href="#" target="_blank" rel="noopener noreferrer" hidden>Verify link in Google</a>
<label>Business category<select name="category" required><option value="">Select category</option>
<?php foreach (OnboardingFlow::categories() as $category): ?><option value="<?= $e($category) ?>" <?= ($business['category'] ?? '') === $category ? 'selected' : '' ?>><?= $e($category) ?></option><?php endforeach; ?>
</select></label>
<?php else: ?>
<?php foreach (['products' => 'Top products or services', 'staff' => 'Staff names (optional)'] as $field => $label): ?>
<label for="ob-<?= $field ?>-input"><?= $e($label) ?> (use comma) <small id="ob-<?= $field ?>-count"></small></label>
<div class="ob-tags" data-tags="<?= $field ?>"><div class="ob-tag-list"></div><input id="ob-<?= $field ?>-input" placeholder="<?= $field === 'products' ? 'Type a product or service...' : 'Type a staff name...' ?>">
<input type="hidden" name="<?= $field ?>" value="<?= $e(implode(', ', $review[$field] ?? [])) ?>"></div>
<?php endforeach; ?>
<label>Review language<select name="language"><?php foreach (AILanguages::getGrouped() as $group => $languages): ?>
<optgroup label="<?= $e($group) ?>"><?php foreach ($languages as $lang => $meta): ?>
<option value="<?= $e($lang) ?>" <?= ($review['language'] ?? 'English') === $lang ? 'selected' : '' ?>><?= $e($meta['name'] ?? $lang) ?></option>
<?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
<?php endif; ?>
<input type="hidden" name="plan" value="<?= $e($plan) ?>">
<div class="ob-actions">
<?php if ($step === 'personal'): ?>
<a class="ob-secondary" href="/pricing/">Back</a>
<?php else: ?><a class="ob-secondary" href="/?route=<?= $step === 'review' ? 'business/onboard' : 'business/personal-setup' ?>&amp;plan=<?= rawurlencode($plan) ?>">Back</a>
<?php endif; ?>
<button class="ob-primary" type="submit" name="action" value="continue"><?= $step === 'review' ? 'Proceed to Payment' : 'Continue' ?></button>
</div>
</form>
</section>
<?php if ($step !== 'review') onboardingSummary($db, $plan, $user, !empty($business['complete']) ? $business : null); ?>
</div>
</main>
<script src="<?= $e($base) ?>/assets/js/onboarding.js" defer></script>
</body></html>