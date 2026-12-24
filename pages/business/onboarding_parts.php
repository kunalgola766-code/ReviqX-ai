<?php
require_once __DIR__ . '/../../modules/payment/PaymentController.php';
function onboardingEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function onboardingSteps($current) {
    $steps = ['Personal Information', 'Business Setup', 'Review Settings', 'Payment'];
    echo '<nav class="ob-progress" aria-label="Onboarding progress"><ol>';
    foreach ($steps as $i => $label) {
        $n = $i + 1;
        echo '<li' . ($n === $current ? ' aria-current="step" class="current"' : ($n < $current ? ' class="done"' : '')) . '><span>' . ($n < $current ? '✓' : $n) . '</span>' . onboardingEscape($label) . '</li>';
    }
    echo '</ol></nav>';
}
function onboardingSummary($db, $plan, $user, $business = null) {
    $info = PaymentController::getPlanDetails($db, $plan);
    echo '<aside class="ob-summary"><div class="ob-eyebrow">Your subscription</div><h2>Order summary</h2><dl>';
    echo '<div><dt>Customer</dt><dd>' . onboardingEscape($user['name'] ?? '') . '</dd></div>';
    if ($business) echo '<div><dt>Business</dt><dd>' . onboardingEscape($business['name'] ?? '') . '</dd></div>';
    echo '<div><dt>Plan</dt><dd>Pro Plan</dd></div><div><dt>Billing</dt><dd data-ob-period>' . onboardingEscape($info['period_label']) . '</dd></div>';
    echo '<div><dt>Subscription price</dt><dd data-ob-price>₹' . number_format((float)$info['price'], 2) . '</dd></div>';
    echo '<div class="ob-total"><dt>Payable amount</dt><dd data-ob-total>₹' . number_format((float)$info['price'], 2) . '</dd></div></dl>';
    echo '<p class="ob-muted">Final amount is confirmed at payment.</p></aside>';
}
function onboardingPlanOptions($db, $selected) {
    foreach (PaymentController::PRO_TERMS as $key => $term) {
        $info = PaymentController::getPlanDetails($db, $key);
        if ($info['price'] === null) continue;
        echo '<option value="' . $key . '" data-price="' . $info['price'] . '" data-period="' . onboardingEscape($info['period_label']) . '"' .
            ($key === $selected ? ' selected' : '') . '>Pro · ' . onboardingEscape($term['label']) . ' · ₹' . number_format($info['price']) . ' / ' . onboardingEscape($info['period_label']) . '</option>';
    }
}