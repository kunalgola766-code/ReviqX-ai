<?php
/**
 * forgot_password.php
 * Forgot Password and One-Time Password (OTP) login flow.
 * Includes increasing backend-enforced cooldowns and instant password update.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        redirect('/?route=admin/dashboard');
    } else {
        redirect('/?route=business/dashboard');
    }
}

global $config, $db;

$error = '';
$success = '';
$step = 'request'; // 'request' or 'verify'
$email = isset($_GET['email']) ? trim($_GET['email']) : (isset($_POST['email']) ? trim($_POST['email']) : '');
$cooldown = 0;

// Check existing cooldown on GET request if email is provided
if (!empty($email)) {
    $otpStatus = AuthController::getOtpStatus($email);
    if ($otpStatus['remaining_cooldown'] > 0) {
        $cooldown = $otpStatus['remaining_cooldown'];
        $step = 'verify';
    } elseif ($otpStatus['has_active']) {
        $step = 'verify';
    }
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../modules/security/security_helper.php';
    require_once __DIR__ . '/../../modules/security/honeypot.php';

    // 1. Rate Limiting Check (Max 10 OTP requests per 15 mins per IP)
    if (!SecurityHelper::checkRateLimit('forgot_pwd_ip', 10, 900)) {
        $error = 'Too many password reset attempts. Please wait a few minutes before trying again.';
    }

    // 2. Anti-bot Honeypot & CAPTCHA validation (for initial OTP request)
    if (empty($error)) {
        $botCheck = Honeypot::validate('forgot_password_form', $_POST, $db);
        if (!$botCheck['valid']) {
            $error = $botCheck['error'];
        }
    }
    $postedAction = isset($_POST['action']) ? trim($_POST['action']) : 'request';
    if (empty($error) && $postedAction === 'request_otp') {
        $captchaCheck = Honeypot::validateCaptcha('forgot_password_form', $_POST, $db);
        if (!$captchaCheck['valid']) {
            $error = $captchaCheck['error'];
        }
    }

    // 3. CSRF Validation
    if (empty($error)) {
        if (!Csrf::validateRequest()) {
            $error = 'Security session expired. Please refresh the page and try again.';
        }
    }

    $action = isset($_POST['action']) ? trim($_POST['action']) : 'request';

    if (!empty($error)) {
        // error already set
    } elseif ($action === 'request_otp' || $action === 'resend_otp') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $res = AuthController::requestOtp($email);

        if ($res['success']) {
            $success = $res['message'];
            $cooldown = $res['cooldown'] ?? 30;
            $step = 'verify';
        } else {
            $error = $res['error'];
            $cooldown = $res['cooldown'] ?? 0;
            if (!empty($email) && $cooldown > 0) {
                $step = 'verify';
            }
        }
    } elseif ($action === 'verify_otp') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $otpCode = isset($_POST['otp_code']) ? trim($_POST['otp_code']) : '';
        $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $confirmPassword = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

        if (!empty($newPassword) && $newPassword !== $confirmPassword) {
            $error = 'Passwords do not match. Please re-enter your new password.';
            $step = 'verify';
        } else {
            $res = AuthController::verifyOtpAndLogin($email, $otpCode, $newPassword);
            if ($res['success']) {
                // Redirect user to their respective dashboard
                $role = $_SESSION['user']['role'] ?? 'business';
                if ($role === 'admin') {
                    redirect('/?route=admin/dashboard');
                } else {
                    $userId = $_SESSION['user']['id'];
                    $user = $db ? $db->getUserById($userId) : null;
                        $business = $db ? $db->getBusinessByOwnerId($userId) : null;
                        if (!empty($user['onboarding_completed']) || !empty($business)) {
                            redirect('/?route=business/dashboard');
                        } else {
                            redirect('/?route=business/onboard');
                        }
                }
            } else {
                $error = $res['error'];
                $step = 'verify';
                $otpStatus = AuthController::getOtpStatus($email);
                $cooldown = $otpStatus['remaining_cooldown'] ?? 0;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Reviqx AI</title>
    <meta name="description" content="Reset your Reviqx AI password securely with an instant One-Time Password (OTP) verification to regain access to your review dashboard.">
    <link rel="canonical" href="<?php echo htmlspecialchars($config['app_url']); ?>/forgot-password/">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url']); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">

    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/style.css">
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
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        body::before {
            content: '';
            position: fixed;
            top: -200px;
            right: -200px;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(52,168,83,0.04) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .auth-container {
            width: 100%;
            max-width: 480px;
            padding: 2rem 1rem;
            position: relative;
            z-index: 1;
        }

        .auth-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 2.25rem 2rem;
            box-shadow: 0 6px 24px rgba(0,0,0,0.05);
        }

        .auth-brand {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .auth-brand-icon {
            width: 48px;
            height: 48px;
            background: var(--green-gradient);
            border-radius: var(--radius-md);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .auth-brand h1 {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--gray-900);
        }

        .brand-ai {
            color: var(--green-600);
        }

        .brand-tagline {
            font-size: 0.85rem;
            color: var(--gray-500);
            margin-top: 0.25rem;
        }

        .alert {
            padding: 0.75rem 1rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-error {
            background: var(--red-50);
            color: var(--red-500);
            border: 1px solid var(--red-100);
        }

        .alert-success {
            background: var(--green-50);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }

        .form-group {
            margin-bottom: 1.15rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            font-size: 0.82rem;
            margin-bottom: 0.4rem;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.65rem 0.9rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.9rem;
            color: var(--gray-900);
            background: var(--white);
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.12);
        }

        .otp-input {
            letter-spacing: 6px;
            font-family: monospace;
            font-size: 1.3rem !important;
            font-weight: 800;
            text-align: center;
        }

        .btn-primary {
            width: 100%;
            padding: 0.8rem 1rem;
            background: var(--green-gradient);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(52,168,83,0.25);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(52,168,83,0.35);
        }

        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
            padding: 0.55rem 1rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-secondary:hover:not(:disabled) {
            background: var(--gray-200);
            color: var(--gray-900);
        }

        .btn-secondary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .auth-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.85rem;
            color: var(--gray-500);
        }

        .auth-footer a {
            color: var(--green-600);
            text-decoration: none;
            font-weight: 600;
        }

        .auth-footer a:hover {
            color: var(--green-700);
        }

        .email-badge {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            color: var(--green-700);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.4rem 0.75rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 1.15rem;
        }

        .step-info {
            font-size: 0.85rem;
            color: var(--gray-600);
            margin-bottom: 1.25rem;
            line-height: 1.5;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body class="rx-auth-page">
<?php include __DIR__ . '/../frontend/navbar.php'; ?>
    <div class="auth-container">
        <div class="auth-card">

            <!-- ═══════ BRAND ═══════ -->
            <div class="auth-brand">
                <div class="auth-brand-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h1>Reviqx <span class="brand-ai">AI</span></h1>
                <p class="brand-tagline">Forgot Password &amp; OTP Login</p>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($step === 'request'): ?>
                <!-- ═══════ STEP 1: REQUEST OTP ═══════ -->
                <p class="step-info">Enter your registered email address. We'll send you a 6-digit One-Time Password (OTP) to log in and set a new password.</p>
                <form method="POST" action="">
                    <?php echo Csrf::inputField(); ?>
                    <?php 
                    require_once __DIR__ . '/../../modules/security/honeypot.php';
                    echo Honeypot::renderField('forgot_password_form'); 
                    ?>
                    <input type="hidden" name="action" value="request_otp">
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Registered Email Address</label>
                        <input class="form-control" type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required placeholder="name@domain.com" autocomplete="email" autofocus>
                    </div>

                    <?php echo Honeypot::renderCaptcha('forgot_password_form', 'Human Verification'); ?>

                    <button class="btn-primary" type="submit" style="margin-top: 1.25rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Send One-Time Password
                    </button>
                </form>

            <?php else: ?>
                <!-- ═══════ STEP 2: VERIFY OTP & SET PASSWORD ═══════ -->
                <div class="email-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    <span>Code sent to: <strong><?php echo htmlspecialchars($email); ?></strong></span>
                </div>

                <form method="POST" action="">
                    <?php echo Csrf::inputField(); ?>
                    <?php echo Honeypot::renderField('forgot_password_form'); ?>
                    <input type="hidden" name="action" value="verify_otp">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">

                    <div class="form-group">
                        <label class="form-label" for="otp_code">Enter 6-Digit OTP Code</label>
                        <input class="form-control otp-input" type="text" id="otp_code" name="otp_code" required maxlength="6" pattern="[0-9]{6}" placeholder="••••••" autocomplete="one-time-code" autofocus>
                        <div style="font-size:0.75rem; color:var(--gray-500); margin-top:0.35rem; text-align:center;">Valid for 10 minutes from receipt.</div>
                    </div>

                    <div class="form-group" style="margin-top: 1.25rem;">
                        <label class="form-label" for="new_password">Create New Password <span style="font-weight:400;color:var(--gray-500);">(Optional)</span></label>
                        <input class="form-control" type="password" id="new_password" name="new_password" minlength="6" placeholder="Enter new password (min 6 chars)" autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="6" placeholder="Confirm new password" autocomplete="new-password">
                    </div>

                    <?php echo Honeypot::renderCaptcha('forgot_password_form', 'Human Verification'); ?>

                    <button class="btn-primary" type="submit" style="margin-top: 1.25rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Verify OTP &amp; Sign In
                    </button>
                </form>

                <!-- Resend OTP Form with Cooldown Countdown -->
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1.5rem; padding-top:1rem; border-top:1px solid var(--gray-200);">
                    <a href="<?php echo htmlspecialchars($config['app_url']); ?>/forgot-password/" style="color:var(--gray-500); font-size:0.8rem; text-decoration:none;">Change Email</a>

                    <form method="POST" action="" id="resend-form" style="display:inline;">
                        <?php echo Csrf::inputField(); ?>
                        <input type="hidden" name="action" value="resend_otp">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                        <button type="submit" class="btn-secondary" id="btn-resend" <?php echo ($cooldown > 0) ? 'disabled' : ''; ?>>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                            <span id="resend-label"><?php echo ($cooldown > 0) ? "Resend OTP ({$cooldown}s)" : 'Resend OTP'; ?></span>
                        </button>
                    </form>
                </div>

                <script>
                    (function() {
                        var cooldownSeconds = <?php echo (int)$cooldown; ?>;
                        var btn = document.getElementById('btn-resend');
                        var label = document.getElementById('resend-label');

                        if (cooldownSeconds > 0 && btn && label) {
                            btn.disabled = true;
                            var timer = setInterval(function() {
                                cooldownSeconds--;
                                if (cooldownSeconds > 0) {
                                    label.textContent = 'Resend OTP (' + cooldownSeconds + 's)';
                                } else {
                                    clearInterval(timer);
                                    btn.disabled = false;
                                    label.textContent = 'Resend OTP';
                                }
                            }, 1000);
                        }
                    })();
                </script>
            <?php endif; ?>

            <!-- ═══════ ACCOUNT RECOVERY GUIDELINES (SEO & USER SUPPORT) ═══════ -->
            <div style="margin-top: 1.5rem; padding: 1.15rem; background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 12px; font-size: 0.78rem; color: var(--rx-deep-blue); line-height: 1.55; text-align: left;">
                <div style="font-weight: 700; color: var(--rx-navy); margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    Password Reset &amp; Verification Guidance
                </div>
                <p style="margin-bottom: 0.35rem;">• <strong>Instant OTP Delivery:</strong> Your 6-digit verification code is generated immediately and sent via our encrypted mail server. Please allow 15–60 seconds for delivery.</p>
                <p style="margin-bottom: 0.35rem;">• <strong>Spam or Promotions Folder:</strong> If the message does not appear in your primary inbox, please check your spam, junk, or promotions folder.</p>
                <p style="margin-bottom: 0.35rem;">• <strong>10-Minute Validity:</strong> For security against unauthorized access, each OTP code remains active for 10 minutes. A cooldown timer prevents duplicate request spam.</p>
                <p style="margin: 0;">• <strong>Need Personal Help?</strong> If you have changed your email address or encounter any issues, reach out to our dedicated support team directly.</p>
            </div>

            <!-- ═══════ FOOTER ═══════ -->
            <div class="auth-footer">
                Remember your password? <a href="<?php echo htmlspecialchars($config['app_url']); ?>/login/">Sign In</a>
                &nbsp;·&nbsp;
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/register/">Register</a>
            </div>

        </div>
    </div>
<?php include __DIR__ . '/../frontend/public-footer.php'; ?>
</body>
</html>
