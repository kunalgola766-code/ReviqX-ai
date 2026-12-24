<?php
/**
 * register.php
 * Registration page template and POST handler.
 * Agency-style Landing Page UI/UX with PC single-screen (non-scrollable) layout.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

global $db, $config;
// Batch load all app settings in one query
$_regSettings = $db->getAllAppSettings();
$fbApiKey     = $_regSettings['firebase_api_key']    ?? '';
$fbAuthDomain = $_regSettings['firebase_auth_domain'] ?? '';
$fbProjectId  = $_regSettings['firebase_project_id'] ?? '';
$fbAppId      = $_regSettings['firebase_app_id']      ?? '';
$firebaseEnabled = !empty($fbApiKey) && !empty($fbAuthDomain) && !empty($fbProjectId) && !empty($fbAppId);

// Feature flag for SMS OTP Verification
$enablePhoneOtp = false;

require_once __DIR__ . '/../../modules/payment/PaymentController.php';
$onboardingPlan = PaymentController::proKey($_POST['plan'] ?? $_GET['plan'] ?? '');
$guidedSignup = $onboardingPlan !== null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../modules/security/honeypot.php';

    // 1. Rate Limiting Check (Max 10 registrations per hour per IP)
    if (!SecurityHelper::checkRateLimit('register_ip', 10, 3600)) {
        $error = 'Too many registration attempts. Please try again later.';
    }

    // 2. Anti-bot Honeypot validation
    if (empty($error)) {
        $botCheck = Honeypot::validate('register_form', $_POST, $db);
        if (!$botCheck['valid']) {
            $error = $botCheck['error'];
        }
    }
    // 3. CSRF Validation
    if (empty($error)) {
        if (!Csrf::validateRequest()) {
            $error = 'Security session expired. Please refresh the page and try again.';
        }
    }

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
    $rawPhone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : '';
    $rawPhone = preg_replace('/[\s-]+/', '', $rawPhone);
    if (str_starts_with($rawPhone, '+91')) {
        $rawPhone = substr($rawPhone, 3);
    }
    $phone = '+91 ' . $rawPhone;
    $phone_verified = $enablePhoneOtp ? (isset($_POST['phone_verified']) && $_POST['phone_verified'] == '1') : true;
    
    // Server-side validation
    $emailRegex = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
    if (!empty($error)) {
        // error already set above
    } elseif ($guidedSignup && PaymentController::getPlanDetails($db, $onboardingPlan)['price'] === null) {
        $error = 'This billing option is unavailable. Choose another plan.';
    } elseif (!preg_match('/^[0-9]{10}$/', $rawPhone)) {
        $error = 'Enter a 10-digit mobile number.';
    } elseif ($enablePhoneOtp && !$phone_verified) {
        $error = 'Mobile number verification via SMS OTP is required to create an account. Please verify your phone number.';
    } elseif (!preg_match($emailRegex, $email)) {
        $error = 'Please enter a valid email address (e.g., name@domain.com).';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        $res = AuthController::register($name, $email, $password, $phone, $phone_verified);
        if ($res['success']) {
            if ($guidedSignup) $_SESSION['pro_selection'] = ['key' => $onboardingPlan];
            // Track signup event (CompleteRegistration - never Lead)
            require_once __DIR__ . '/../../modules/analytics/meta_pixel.php';
            $newUserId = $_SESSION['user']['id'] ?? ($res['user_id'] ?? 0);
            $regEventId = 'reg_' . $newUserId . '_' . time() . '_' . bin2hex(random_bytes(4));

            if (MetaPixelTracker::isEnabled()) {
                MetaPixelTracker::trackSignup($newUserId, $email, $name, $phone, $regEventId);
                $pixelId = MetaPixelTracker::getPixelId();
                $safePixelId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');
                $safeRegEventId = htmlspecialchars($regEventId, ENT_QUOTES, 'UTF-8');
                $onboardUrl = $config['app_url'] . '/?route=business/onboard' . ($guidedSignup ? '&plan=' . urlencode($onboardingPlan) : '');
                ?>
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <title>Account Created | Reviqx AI</title>
                    <script>
                    !function(f,b,e,v,n,t,s)
                    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
                    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
                    n.queue=[];t=b.createElement(e);t.async=!0;
                    t.src=v;s=b.getElementsByTagName(e)[0];
                    s.parentNode.insertBefore(t,s)}(window, document,'script',
                    'https://connect.facebook.net/en_US/fbevents.js');
                    fbq('init', '<?php echo $safePixelId; ?>');
                    fbq('track', 'CompleteRegistration', {
                        content_name: 'SignUp',
                        status: true,
                        currency: 'INR',
                        value: 0
                    }, {eventID: '<?php echo $safeRegEventId; ?>'});
                    setTimeout(function() {
                        window.location.href = '<?php echo $onboardUrl; ?>';
                    }, 400);
                    </script>
                    <noscript><img height="1" width="1" style="display:none"
                    src="https://www.facebook.com/tr?id=<?php echo $safePixelId; ?>&ev=CompleteRegistration&noscript=1" alt=""/></noscript>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: var(--rx-cloud-white); color: var(--rx-navy); }
                        .success-card { background: var(--rx-white); padding: 2.25rem 2.5rem; border-radius: 14px; border: 1px solid var(--rx-border); text-align: center; max-width: 420px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
                        .spinner { width: 36px; height: 36px; border: 3px solid var(--rx-border); border-top-color: var(--rx-deep-blue); border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 1.25rem; }
                        @keyframes spin { to { transform: rotate(360deg); } }
                    </style>
                <link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
                <body>
                    <div class="success-card">
                        <div class="spinner"></div>
                        <h3 style="margin-bottom: 0.5rem; color: var(--rx-deep-blue); font-size: 1.15rem; font-weight: 700;">Account Created Successfully!</h3>
                        <p style="font-size: 0.88rem; color: var(--rx-text-secondary); margin: 0; line-height: 1.5;">Preparing your account, redirecting to onboarding...</p>
                    </div>
                </body>
                </html>
                <?php
                exit;
            } else {
                redirect('/?route=business/onboard' . ($guidedSignup ? '&plan=' . urlencode($onboardingPlan) : ''));
            }
        } else {
            $error = $res['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Reviqx AI</title>
    <meta name="description" content="Create your Reviqx AI account and get your Google review QR code.">
    <link rel="canonical" href="<?php echo htmlspecialchars($config['app_url']); ?>/register/">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url']); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Preload Critical First-Party Font -->
    <link rel="preload" as="font" type="font/woff2" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/webfonts/fa-solid-900.woff2" crossorigin>

    <!-- Google Fonts Non-Blocking -->




    <!-- Font Awesome (Local Self-Hosted & Non-Blocking) -->
    <link rel="preload" as="style" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url']); ?>/assets/css/font-awesome.min.css"></noscript>

    <?php if ($firebaseEnabled): ?>
    <!-- Firebase SDK (Compat version) -->
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-auth-compat.js" defer></script>
    <script>
      window.addEventListener('DOMContentLoaded', function() {
        const firebaseConfig = {
          apiKey: "<?php echo str_replace('"', '\\"', $fbApiKey); ?>",
          authDomain: "<?php echo str_replace('"', '\\"', $fbAuthDomain); ?>",
          projectId: "<?php echo str_replace('"', '\\"', $fbProjectId); ?>",
          appId: "<?php echo str_replace('"', '\\"', $fbAppId); ?>"
        };
        if (typeof firebase !== 'undefined') {
          firebase.initializeApp(firebaseConfig);
        }
      });
    </script>
    <?php endif; ?>

    <link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
    <style>
        * { box-sizing: border-box; }
        body.rx-auth-page {
            --ink: var(--rx-navy);
            --muted: var(--rx-text-secondary);
            --border: var(--rx-ice-blue);
            --accent: var(--rx-deep-blue);
            margin: 0;
            min-height: 100vh;
            background: var(--rx-cloud-white);
            color: var(--ink);
            font: 400 15px/1.5 var(--rx-font-body);
        }
        .purchase-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 500px);
            gap: clamp(28px, 6vw, 100px);
            align-items: center;
            width: min(100% - 40px, 1080px);
            min-height: calc(100vh - 71px);
            margin-inline: auto;
            padding: 36px 0;
        }
        .purchase-intro h1 {
            font-size: clamp(34px, 4.2vw, 54px);
            line-height: 1.1;
            font-weight: 700;
            letter-spacing: -.045em;
            margin: 0 0 18px;
            color: var(--ink);
        }
        .purchase-intro h1 span { color: var(--accent); }
        .purchase-intro p { color: var(--muted); font-size: 18px; max-width: 420px; margin: 0; }
        .auth-card {
            padding: 32px;
            background: var(--rx-white);
            border: 1px solid var(--border);
            border-radius: 24px;
            box-shadow: 0 14px 48px #201a550a;
        }
        .card-header { margin-bottom: 24px; }
        .card-header h2 { margin: 0 0 5px; font-size: 26px; color: var(--ink); line-height: 1.2; letter-spacing: -.035em; }
        .card-header p { margin: 0; font-size: 14px; color: var(--muted); }
        .form-row { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; }
        .form-group { margin-bottom: 16px; min-width: 0; }
        .form-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: var(--rx-deep-blue); }
        .form-control {
            display: block;
            width: 100%;
            height: 46px;
            background: white;
            color: var(--ink);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 0 12px;
            font: inherit;
        }
        .form-control::placeholder { color: var(--rx-text-secondary); }
        .form-control:focus { outline: 2px solid var(--rx-soft-blue); outline-offset: 1px; border-color: var(--accent); }
        .phone-input-wrap { display: flex; align-items: stretch; gap: 7px; }
        .country-prefix {
            display: grid;
            place-items: center;
            background: var(--rx-cloud-white);
            border: 1px solid var(--border);
            border-radius: 10px;
            font-weight: 600;
            padding: 0 12px;
        }
        .phone-input-wrap input[type="tel"] { flex: 1; min-width: 0; }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 40px; }
        .password-toggle {
            position: absolute;
            top: 0;
            right: 0;
            width: 40px;
            height: 46px;
            border: 0;
            color: var(--rx-text-secondary);
            background: transparent;
            cursor: pointer;
        }
        .btn-submit {
            display: block;
            width: 100%;
            min-height: 50px;
            border: 0;
            border-radius: 11px;
            background: var(--rx-navy);
            color: var(--rx-white);
            font: 600 15px/1.3 var(--rx-font-body);
            cursor: pointer;
        }
        .btn-submit:hover { background: var(--rx-deep-blue); }
        .btn-submit:disabled { cursor: wait; opacity: .75; }
        .auth-card :is(button, a, input):focus-visible { outline: 2px solid var(--rx-soft-blue); outline-offset: 3px; }
        .auth-card-footer { text-align: center; font-size: 13px; color: var(--muted); margin: 19px 0 0; }
        .auth-card-footer a { color: var(--accent); font-weight: 600; text-decoration: none; }
        .auth-card-footer a:hover { text-decoration: underline; }
        .field-validation-error { display: none; color: #aa2929; font-size: 12px; margin-top: 4px; }
        .alert-error { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; margin-bottom: 15px; border: 1px solid #efc8c8; border-radius: 10px; background: #fff5f5; color: #a12525; font-size: 13px; }
        @media (max-width: 900px) {
            .purchase-main { grid-template-columns: minmax(0,1fr); max-width: 520px; gap: 24px; align-content: start; }
            .purchase-intro h1 { font-size: 34px; margin-bottom: 8px; }
            .purchase-intro p { font-size: 15px; }
        }
        @media (max-width: 520px) {
            .purchase-main { width: calc(100% - 24px); padding: 25px 0; }
            .auth-card { padding: 22px 18px; border-radius: 18px; }
            .form-row { grid-template-columns: minmax(0,1fr); gap: 0; }
            .form-control { font-size: 16px; }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body class="rx-auth-page">
<?php include __DIR__ . '/../frontend/navbar.php'; ?>
<?php if ($guidedSignup): require_once __DIR__ . '/../business/onboarding_parts.php'; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/')) ?>/assets/css/onboarding.css">
<?php endif; ?>
<main class="purchase-main<?= $guidedSignup ? ' ob-auth' : '' ?>">
    <?php if ($guidedSignup): onboardingSteps(1); ?>
    <section class="purchase-intro ob-auth-summary" aria-label="Order summary">
        <?php onboardingSummary($db, $onboardingPlan, ['name' => 'New account']); ?>
    </section>
    <?php else: ?>
    <section class="purchase-intro" aria-labelledby="purchase-title">
        <h1 id="purchase-title">Get your <span>Google Review QR</span></h1>
        <p>Create a review page and download your QR code.</p>
    </section>
    <?php endif; ?>
    <section class="auth-card" aria-labelledby="signup-title">
        <div class="card-header">
            <h2 id="signup-title"><?= $guidedSignup ? 'Personal information' : 'Get your QR' ?></h2>
            <p><?= $guidedSignup ? 'Create your account and confirm your billing period.' : 'Create an account to continue to checkout.' ?></p>
        </div>
                <!-- Error alert -->
                <?php if (!empty($error)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm">
                    <?php echo Csrf::inputField(); ?>
                    <?php 
                    require_once __DIR__ . '/../../modules/security/honeypot.php';
                    echo Honeypot::renderField('register_form'); 
                    ?>
                    <input type="hidden" name="phone_verified" id="phone_verified" value="<?php echo $enablePhoneOtp ? '0' : '1'; ?>">
                    <?php if ($guidedSignup): ?>
                    <div class="form-group">
                        <label class="form-label" for="ob-plan">Subscription plan</label>
                        <select class="form-control" name="plan" id="ob-plan" required><?php onboardingPlanOptions($db, $onboardingPlan); ?></select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="plan" value="<?= htmlspecialchars($_SESSION['pro_selection']['key'] ?? '') ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="name">Full Name</label>
                            <input class="form-control" type="text" id="name" name="name" required placeholder="John Doe" autocomplete="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone">Mobile Number</label>
                            <div class="phone-input-wrap">
                                <span class="country-prefix" aria-label="Country code">+91</span>
                                <input type="hidden" name="country_code" value="+91">
                                <input class="form-control" type="tel" id="phone" name="phone" required placeholder="9876543210" inputmode="numeric" autocomplete="tel-national" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($rawPhone ?? ''); ?>">
                            </div>
                            <div class="field-validation-error" id="phone-validation-error"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Business Email</label>
                        <input class="form-control" type="email" id="email" name="email" required placeholder="name@business.com" autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <div class="field-validation-error" id="email-validation-error"></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Password</label>
                            <div class="password-wrap">
                                <input class="form-control" type="password" id="password" name="password" required placeholder="At least 8 characters" minlength="8" autocomplete="new-password">
                                <button type="button" class="password-toggle" data-target="password" aria-label="Toggle password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm Password</label>
                            <div class="password-wrap">
                                <input class="form-control" type="password" id="confirm_password" name="confirm_password" required placeholder="Repeat password" minlength="8" autocomplete="new-password">
                                <button type="button" class="password-toggle" data-target="confirm_password" aria-label="Toggle password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="field-validation-error" id="password-match-error" style="margin-bottom:0.4rem;"></div>

                    <button class="btn-submit" type="submit" id="btnSubmitForm">
                        <?= $guidedSignup ? 'Continue' : 'Get' ?>
                    </button>

                </form>

        <?php
        $waRegNum = preg_replace('/[^0-9]/', '', (string) $db->getAppSetting('whatsapp_support_number', ''));
        if ($db->getAppSetting('whatsapp_support_enabled', '0') === '1' && $waRegNum !== ''):
        ?>
            <p class="auth-card-footer"><a href="https://wa.me/<?= htmlspecialchars($waRegNum) ?>" target="_blank" rel="noopener">Contact support</a></p>
        <?php endif; ?>
    </section>
</main>
    <?php if ($guidedSignup): ?><script src="<?= htmlspecialchars(rtrim($config['app_url'], '/')) ?>/assets/js/onboarding.js" defer></script><?php endif; ?>
    <script>
        // Password visibility toggles
        document.querySelectorAll('.password-toggle').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                if (!input || !icon) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                icon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
                this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            });
        });

        // Form Validation Logic
        const registerForm = document.getElementById('registerForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const emailValidationError = document.getElementById('email-validation-error');
        const passwordMatchError = document.getElementById('password-match-error');

        // Phone input filter (digits only)
        const phoneEl = document.getElementById('phone');
        if (phoneEl) {
            phoneEl.addEventListener('input', function() {
                const input = this.value.trim();
                this.value = (input.startsWith('+91') ? input.slice(3) : input).replace(/[^0-9]/g, '');
            });
        }

        registerForm.addEventListener('submit', function(e) {
            let isValid = true;

            // Reset error states
            emailValidationError.style.display = 'none';
            passwordMatchError.style.display = 'none';
            emailInput.style.borderColor = '';
            confirmPasswordInput.style.borderColor = '';

            // Validate Email format
            const emailVal = emailInput.value.trim();
            const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            if (!emailRegex.test(emailVal)) {
                emailValidationError.textContent = 'Please enter a valid email address.';
                emailValidationError.style.display = 'block';
                emailInput.style.borderColor = '#DC2626';
                isValid = false;
            }

            // Validate Phone
            const phoneVal = phoneEl ? phoneEl.value.trim() : '';
            const phoneError = document.getElementById('phone-validation-error');
            if (phoneVal === '' || !/^[0-9]{10}$/.test(phoneVal)) {
                phoneError.textContent = 'Enter a 10-digit mobile number.';
                phoneError.style.display = 'block';
                if (phoneEl) phoneEl.style.borderColor = '#DC2626';
                isValid = false;
            }

            // Validate Password match
            if (passwordInput.value !== confirmPasswordInput.value) {
                passwordMatchError.textContent = 'Passwords do not match.';
                passwordMatchError.style.display = 'block';
                confirmPasswordInput.style.borderColor = '#DC2626';
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                return;
            }

            // Prevent duplicate clicks & simultaneous double-submission
            const submitBtn = document.getElementById('btnSubmitForm');
            if (submitBtn) {
                if (submitBtn.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                submitBtn.dataset.submitting = '1';
                setTimeout(() => {
                    submitBtn.disabled = true;
                }, 10);
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating Account...';
            }
        });

</script>
<?php include __DIR__ . '/../frontend/public-footer.php'; ?>
</body>
</html>
