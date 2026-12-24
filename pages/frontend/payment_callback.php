<?php
/**
 * payment_callback.php
 * Customer payment completion & status page for WebPress Pay.
 */
global $config, $db;

if ($orderStatus === 'COMPLETED' && !empty($payment['order_id']) && ($_SESSION['user']['role'] ?? '') === 'business') {
    require_once __DIR__ . '/../../modules/business/OnboardingFlow.php';
    $paid = $db->getPaymentByOrderId($payment['order_id']);
    $ownerId = (int)$_SESSION['user']['id'];
    $ready = $paid && ($paid['status'] ?? '') === 'completed' && (int)$paid['user_id'] === $ownerId
        && (!OnboardingFlow::hasOrder($db, $payment['order_id']) || OnboardingFlow::isProvisionedFor($db, $payment['order_id'], $ownerId));
    if ($ready && $db->getBusinessByOwnerId($ownerId)) {
        $_SESSION['user'] = $db->getUserById($ownerId);
        unset($_SESSION['pro_selection']);
        redirect('/?route=business/dashboard');
    }
}

$seo_title       = "Payment Status | Reviqx AI";
$seo_description = "Check the status of your subscription payment.";

include __DIR__ . '/header.php';

$isSuccess = ($orderStatus === 'COMPLETED');
$isFailure = ($orderStatus === 'FAILURE');
$isPending = !$isSuccess && !$isFailure;
?>

<style>
    :root {
        --green-50: var(--rx-cloud-white);
        --green-100: var(--rx-ice-blue);
        --green-500: var(--rx-deep-blue);
        --green-600: var(--rx-deep-blue);
        --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
        --gray-50: var(--rx-cloud-white);
        --gray-100: var(--rx-cloud-white);
        --gray-200: var(--rx-border);
        --gray-500: var(--rx-text-secondary);
        --gray-700: var(--rx-deep-blue);
        --gray-900: var(--rx-navy);
        --white: var(--rx-white);
        --radius-md: 14px;
        --radius-lg: 20px;
    }

    .callback-container {
        max-width: 600px;
        margin: 7rem auto 4rem;
        padding: 0 1.5rem;
        font-family: var(--rx-font-body);
    }

    .callback-card {
        background: var(--rx-white);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-lg);
        padding: 2.5rem 2rem;
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.06);
        text-align: center;
    }

    .status-icon-box {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
    }

    .status-icon-box.success {
        background: var(--rx-ice-blue);
        color: var(--rx-deep-blue);
    }

    .status-icon-box.pending {
        background: #FEF3C7;
        color: #B45309;
    }

    .status-icon-box.failure {
        background: #FEE2E2;
        color: #B91C1C;
    }

    .status-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--gray-900);
        margin-bottom: 0.5rem;
    }

    .status-desc {
        font-size: 0.95rem;
        color: var(--gray-500);
        line-height: 1.5;
        margin-bottom: 2rem;
    }

    .summary-box {
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md);
        padding: 1.25rem 1.5rem;
        text-align: left;
        margin-bottom: 2rem;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.6rem 0;
        border-bottom: 1px dashed var(--gray-200);
        font-size: 0.88rem;
    }

    .summary-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .summary-label {
        color: var(--gray-500);
        font-weight: 500;
    }

    .summary-val {
        color: var(--gray-900);
        font-weight: 700;
        font-family: inherit;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.65rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .badge-status.completed {
        background: var(--rx-ice-blue);
        color: var(--rx-deep-blue);
    }

    .badge-status.pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .badge-status.failed {
        background: #FEE2E2;
        color: #991B1B;
    }

    .btn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 100%;
        padding: 0.9rem 1.5rem;
        border-radius: 12px;
        font-size: 0.95rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-action-primary {
        background: var(--green-gradient);
        color: var(--rx-white);
        box-shadow: 0 4px 14px rgba(52, 168, 83, 0.3);
        border: none;
    }

    .btn-action-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(52, 168, 83, 0.4);
    }

    .btn-action-secondary {
        background: var(--gray-100);
        color: var(--gray-700);
        margin-top: 0.75rem;
    }

    .btn-action-secondary:hover {
        background: var(--gray-200);
    }
</style>

<div class="callback-container">
    <div class="callback-card">
        
        <?php if ($isSuccess): ?>
            <div class="status-icon-box success">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h1 class="status-title">Payment Successful!</h1>
            <p class="status-desc">Thank you! Your UPI transaction was verified instantly. Your subscription plan is now active.</p>
        <?php elseif ($isPending): ?>
            <div class="status-icon-box pending">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <h1 class="status-title">Payment Processing</h1>
            <p class="status-desc">We are awaiting confirmation from your UPI app. If you have completed payment, it will activate automatically within 1-2 minutes.</p>
        <?php else: ?>
            <div class="status-icon-box failure">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </div>
            <h1 class="status-title">Payment Incomplete</h1>
            <p class="status-desc">The transaction was cancelled or timed out. No funds were charged. You may retry payment below.</p>
        <?php endif; ?>

        <div class="summary-box">
            <div class="summary-row">
                <span class="summary-label">Plan</span>
                <span class="summary-val"><?php echo htmlspecialchars($planName); ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Amount Paid</span>
                <span class="summary-val">₹<?php echo number_format($amount, 2); ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Order ID</span>
                <span class="summary-val" style="font-family: monospace; font-size: 0.8rem;"><?php echo htmlspecialchars($orderId); ?></span>
            </div>
            <?php if (!empty($utr)): ?>
                <div class="summary-row">
                    <span class="summary-label">Bank UTR / Ref</span>
                    <span class="summary-val" style="font-family: monospace; font-size: 0.85rem; color: var(--rx-deep-blue);"><?php echo htmlspecialchars($utr); ?></span>
                </div>
            <?php endif; ?>
            <div class="summary-row">
                <span class="summary-label">Status</span>
                <span class="summary-val">
                    <?php if ($isSuccess): ?>
                        <span class="badge-status completed">● Completed</span>
                    <?php elseif ($isPending): ?>
                        <span class="badge-status pending">● Awaiting Confirmation</span>
                    <?php else: ?>
                        <span class="badge-status failed">● Incomplete</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <?php if ($isSuccess): ?>
            <a href="index.php?route=business/dashboard" class="btn-action btn-action-primary">
                Go to Business Dashboard →
            </a>
            <a href="index.php?route=business/billing" class="btn-action btn-action-secondary">
                View Subscription Details
            </a>
        <?php elseif ($isPending): ?>
            <button onclick="window.location.reload()" class="btn-action btn-action-primary">
                🔄 Check Payment Status Again
            </button>
            <a href="index.php?route=business/billing" class="btn-action btn-action-secondary">
                Return to Billing Panel
            </a>
        <?php else: ?>
            <a href="index.php?route=business/plan-payment&plan=<?php echo urlencode($payment['plan'] ?? 'Individual'); ?>" class="btn-action btn-action-primary">
                Retry Payment
            </a>
            <a href="index.php?route=business/billing" class="btn-action btn-action-secondary">
                Back to Billing Console
            </a>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
