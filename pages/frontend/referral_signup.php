<?php
/**
 * referral_signup.php
 * Dedicated Referral Program Sign Up page (completely separate from normal business users).
 * Styled with the exact Business Panel authentication design system (no top header).
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/security/security_helper.php';

// If already logged in as a referral partner, redirect to partner dashboard
if (isset($_SESSION['referral_partner'])) {
    redirect('/?route=referral/dashboard');
}

global $db, $config;
if (empty($config) || !is_array($config)) {
    $config = require __DIR__ . '/../../config.php';
}
$appUrl = !empty($config['app_url']) ? rtrim($config['app_url'], '/') : '';

$error = '';
$success = '';
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../modules/security/honeypot.php';

    // 1. Rate Limiting Check (Max 10 registrations per hour per IP)
    if (!SecurityHelper::checkRateLimit('referral_reg_ip', 10, 3600)) {
        $error = 'Too many registration attempts. Please try again later.';
    }

    // 2. Anti-bot Honeypot & CAPTCHA validation
    if (empty($error)) {
        $botCheck = Honeypot::validate('referral_signup_form', $_POST, $db);
        if (!$botCheck['valid']) {
            $error = $botCheck['error'];
        }
    }
    if (empty($error)) {
        $captchaCheck = Honeypot::validateCaptcha('referral_signup_form', $_POST, $db);
        if (!$captchaCheck['valid']) {
            $error = $captchaCheck['error'];
        }
    }

    // 3. CSRF Validation
    $submittedCsrf = $_POST['csrf_token'] ?? '';
    if (empty($error) && !Csrf::validateToken($submittedCsrf)) {
        $error = 'Security session expired. Please refresh the page and try again.';
    }

    if (empty($error)) {
        $name     = trim($_POST['name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please fill in all required fields (Name, Email, and Password).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match. Please re-enter.';
        } elseif (!$db) {
            $error = 'Database service is currently unavailable. Please try again later.';
        } else {
            // Check if partner already exists
            $existing = $db->getReferralPartnerByEmail($email);
            if ($existing) {
                $error = 'An account with this email already exists in our Referral Partner Program. Please sign in instead.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $partnerId = $db->createReferralPartner($name, $email, $passwordHash, $phone);

                if ($partnerId) {
                    $partner = $db->getReferralPartnerById($partnerId);
                    $_SESSION['referral_partner'] = [
                        'id'            => (int)$partner['id'],
                        'name'          => $partner['name'],
                        'email'         => $partner['email'],
                        'phone'         => $partner['phone'],
                        'referral_code' => $partner['referral_code']
                    ];

                    write_debug_log('Partner Registration', "New referral partner registered: {$name} ({$email}), Code: {$partner['referral_code']}");
                    redirect('/?route=referral/dashboard');
                } else {
                    $error = 'Failed to create partner account. Please try again.';
                }
            }
        }
    }
}

$csrfToken = Csrf::getToken();
$seo_title = "Join Referral Partner Program | Earn 40% Commission — Reviqx AI";
$seo_description = "Sign up for the Reviqx AI Referral Partner Program. Earn 40% commission on every business subscription. Instant payouts and dedicated partner dashboard.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($seo_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($seo_description); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($appUrl); ?>/referral/signup/">
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($appUrl); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($appUrl); ?>/assets/css/font-awesome.min.css">
    
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-400: #FBBC05;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-ice-blue);
            --gray-300: var(--rx-ice-blue);
            --gray-400: var(--rx-steel-blue);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white);
            color: var(--gray-900);
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }

        /* Ambient background glow matching Business Panel */
        .ambient-bg {
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(circle at 15% 15%, rgba(52, 168, 83, 0.09) 0%, transparent 45%),
                radial-gradient(circle at 85% 85%, rgba(22, 101, 52, 0.06) 0%, transparent 50%),
                radial-gradient(var(--rx-ice-blue) 1.2px, transparent 1.2px);
            background-size: 100% 100%, 100% 100%, 28px 28px;
            pointer-events: none;
            z-index: 0;
            opacity: 0.75;
        }

        .auth-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2.5rem 1.5rem;
        }

        .auth-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            gap: 2.5rem;
            align-items: center;
            max-width: 1250px;
            width: 100%;
            margin: 0 auto;
        }

        /* Left Column: Showcase */
        .landing-showcase {
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
        }

        .auth-back-nav {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: var(--gray-600);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 600;
            transition: color 0.15s ease, transform 0.15s ease;
            width: fit-content;
        }
        .auth-back-nav:hover {
            color: var(--green-700);
            transform: translateX(-3px);
        }

        .brand-header-wrap {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .brand-logo-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.3);
            flex-shrink: 0;
            color: var(--rx-white);
            font-size: 1.1rem;
        }

        .brand-titles {
            display: flex;
            flex-direction: column;
        }

        .brand-name {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--gray-900);
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .brand-name span { color: var(--green-500); }

        .brand-motto {
            font-size: 0.6rem;
            font-weight: 700;
            color: var(--green-700);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .showcase-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            padding: 0.3rem 0.85rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            width: fit-content;
        }
        .showcase-badge span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--rx-deep-blue);
            box-shadow: 0 0 8px var(--rx-deep-blue);
        }

        .showcase-title {
            font-size: clamp(1.85rem, 2.5vw, 2.4rem);
            font-weight: 900;
            line-height: 1.18;
            letter-spacing: -0.03em;
            color: var(--gray-900);
        }
        .showcase-title span {
            background: var(--green-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .showcase-desc {
            font-size: 0.88rem;
            color: var(--gray-600);
            line-height: 1.55;
            margin: 0;
        }

        /* 4 Key Perks */
        .showcase-perks {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }

        .perk-card {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            background: var(--rx-white);
            border: 1px solid var(--gray-200);
            padding: 0.75rem 0.85rem;
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .perk-card:hover {
            transform: translateY(-2px);
            border-color: var(--rx-ice-blue);
        }

        .perk-icon-wrap {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .perk-text h4 {
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 0.12rem;
            line-height: 1.2;
        }
        .perk-text p {
            font-size: 0.7rem;
            color: var(--gray-500);
            line-height: 1.35;
            margin: 0;
        }

        .showcase-trust {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            padding-top: 0.55rem;
            border-top: 1px solid var(--gray-200);
            font-size: 0.74rem;
            color: var(--gray-600);
            font-weight: 600;
        }
        .showcase-trust span {
            display: flex;
            align-items: center;
            gap: 0.38rem;
        }
        .showcase-trust i { color: var(--rx-deep-blue); }

        /* Right Column: Auth Card */
        .auth-card {
            background: var(--rx-white);
            border: 1.5px solid var(--gray-200);
            border-radius: 20px;
            padding: 1.85rem 2rem;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.05);
            position: relative;
        }

        .card-header {
            margin-bottom: 1.15rem;
        }
        .card-header h2 {
            font-size: 1.45rem;
            font-weight: 900;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            margin-bottom: 0.25rem;
        }
        .card-header p {
            font-size: 0.82rem;
            color: var(--gray-500);
        }

        .alert-error {
            background: #FEF2F2;
            border: 1px solid #F87171;
            color: #991B1B;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.15rem;
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }

        .form-group {
            margin-bottom: 0.95rem;
        }
        .form-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 0.35rem;
        }

        .input-wrap {
            position: relative;
        }
        .input-wrap i.field-icon {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            font-size: 0.85rem;
            pointer-events: none;
        }
        .input-wrap input {
            width: 100%;
            padding: 0.65rem 0.95rem 0.65rem 2.45rem;
            border: 1.5px solid var(--gray-200);
            border-radius: 10px;
            font-size: 0.84rem;
            font-family: inherit;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .input-wrap input:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12);
        }

        .toggle-password {
            position: absolute;
            right: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            cursor: pointer;
            font-size: 0.85rem;
            background: none;
            border: none;
            padding: 0;
        }
        .toggle-password:hover { color: var(--gray-700); }

        .btn-submit {
            width: 100%;
            padding: 0.78rem 1rem;
            border-radius: 10px;
            border: none;
            background: var(--green-gradient);
            color: var(--rx-white);
            font-size: 0.88rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(52, 168, 83, 0.28);
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        .btn-submit:hover {
            box-shadow: 0 8px 24px rgba(52, 168, 83, 0.35);
            transform: translateY(-1px);
        }

        .auth-card-footer {
            margin-top: 1.15rem;
            text-align: center;
            font-size: 0.8rem;
            color: var(--gray-500);
        }
        .auth-card-footer a {
            color: var(--green-700);
            font-weight: 800;
            text-decoration: none;
        }
        .auth-card-footer a:hover { text-decoration: underline; }

        .auth-security-strip {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            margin-top: 0.95rem;
            padding-top: 0.75rem;
            border-top: 1px dashed var(--gray-200);
            font-size: 0.68rem;
            color: var(--gray-400);
            font-weight: 600;
        }
        .auth-security-strip span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        @media (max-width: 991px) {
            .auth-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
                max-width: 520px;
            }
            .showcase-perks {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 540px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .auth-wrapper { padding: 1.5rem 1rem; }
            .auth-card { padding: 1.45rem 1.25rem; }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body class="rx-auth-page">
<?php include __DIR__ . '/navbar.php'; ?>
    <div class="ambient-bg"></div>

    <div class="auth-wrapper">
        <div class="auth-grid">

            <!-- LEFT COLUMN: VALUE PROPOSITION SHOWCASE -->
            <div class="landing-showcase">
                
                <a href="<?php echo htmlspecialchars($appUrl); ?>/" class="auth-back-nav">
                    <i class="fa-solid fa-arrow-left"></i> Back to Homepage
                </a>

                <div class="brand-header-wrap">
                    <div class="brand-logo-icon">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div class="brand-titles">
                        <span class="brand-name">Reviqx <span>AI</span></span>
                        <span class="brand-motto">Referral Partner Portal</span>
                    </div>
                </div>

                <div class="showcase-badge">
                    <span></span> Instant Setup &bull; 40% Recurring Payout
                </div>

                <h1 class="showcase-title">
                    Earn 40% Commission with <span>India's #1 Review Affiliate Program</span>
                </h1>

                <p class="showcase-desc">
                    Partner accounts are completely independent from business accounts with zero subscription fees, no onboarding requirements, and direct payout options.
                </p>

                <!-- 4 Perks -->
                <div class="showcase-perks">
                    <div class="perk-card">
                        <div class="perk-icon-wrap"><i class="fa-solid fa-bolt"></i></div>
                        <div class="perk-text">
                            <h4>Instant Unique Partner Code</h4>
                            <p>Unique alphanumeric referral code generated automatically for you to share immediately.</p>
                        </div>
                    </div>
                    <div class="perk-card">
                        <div class="perk-icon-wrap"><i class="fa-solid fa-percent"></i></div>
                        <div class="perk-text">
                            <h4>Highest 40% Commission</h4>
                            <p>Earn 40% on every single business subscription and monthly/annual renewal.</p>
                        </div>
                    </div>
                    <div class="perk-card">
                        <div class="perk-icon-wrap"><i class="fa-solid fa-money-bill-wave"></i></div>
                        <div class="perk-text">
                            <h4>Direct UPI &amp; Bank Payouts</h4>
                            <p>Fast payouts directly to your UPI ID (GPay/PhonePe) or Indian Bank Account.</p>
                        </div>
                    </div>
                    <div class="perk-card">
                        <div class="perk-icon-wrap"><i class="fa-solid fa-handshake-angle"></i></div>
                        <div class="perk-text">
                            <h4>100% Free Forever</h4>
                            <p>Zero partner signup fees, zero software costs, and no purchase required to join.</p>
                        </div>
                    </div>
                </div>

                <!-- Trust Strip -->
                <div class="showcase-trust">
                    <span><i class="fa-solid fa-check"></i> Instant Approval</span>
                    <span><i class="fa-solid fa-bolt"></i> 40% Commission</span>
                    <span><i class="fa-solid fa-lock"></i> Direct Bank/UPI Payout</span>
                </div>

            </div>

            <!-- RIGHT COLUMN: AUTH CARD -->
            <div class="auth-card">

                <div class="card-header">
                    <h2>Join Partner Program</h2>
                    <p>Create your free affiliate partner account in 30 seconds</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <?php 
                    require_once __DIR__ . '/../../modules/security/honeypot.php';
                    echo Honeypot::renderField('referral_signup_form'); 
                    ?>

                    <div class="form-group">
                        <label class="form-label" for="name">Full Name / Organization</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user field-icon"></i>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required autofocus placeholder="John Doe or Digital Agency" autocomplete="name">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-envelope field-icon"></i>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required placeholder="name@agency.com" autocomplete="email">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone">WhatsApp / Mobile</label>
                            <div class="input-wrap">
                                <i class="fa-brands fa-whatsapp field-icon"></i>
                                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" placeholder="e.g. 9876543210" autocomplete="tel">
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-lock field-icon"></i>
                                <input type="password" id="password" name="password" required placeholder="Min 6 characters" autocomplete="new-password">
                                <button type="button" class="toggle-password" onclick="togglePasswordVisibility('password', this)" title="Show/Hide password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-shield-halved field-icon"></i>
                                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password" autocomplete="new-password">
                                <button type="button" class="toggle-password" onclick="togglePasswordVisibility('confirm_password', this)" title="Show/Hide password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php echo Honeypot::renderCaptcha('referral_signup_form', 'Human Verification'); ?>

                    <button type="submit" class="btn-submit">
                        <span>Create Free Partner Account</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-card-footer">
                    <div>
                        Already registered as a Referral Partner?
                        <a href="<?php echo htmlspecialchars($appUrl); ?>/referral/login/">Partner Sign In</a>
                    </div>
                    <div style="margin-top: 0.65rem; font-size: 0.75rem; color: var(--gray-400);">
                        Looking for the business owner console?
                        <a href="<?php echo htmlspecialchars($appUrl); ?>/login/" style="color: var(--gray-600);">Business Sign In</a>
                    </div>
                </div>

                <div class="auth-security-strip">
                    <span><i class="fa-solid fa-shield-halved"></i> 256-Bit SSL Secured</span>
                    <span>&bull;</span>
                    <span>Reviqx AI Affiliate System</span>
                </div>

            </div>

        </div>
    </div>

    <script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    </script>
<?php include __DIR__ . '/public-footer.php'; ?>
</body>
</html>
