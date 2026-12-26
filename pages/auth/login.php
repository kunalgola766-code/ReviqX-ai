<?php
/**
 * login.php
 * Login page template and POST handler.
 * Agency-style Landing Page UI/UX with PC single-screen (non-scrollable) layout.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

$error = '';
$notice = $_SESSION['login_notice'] ?? '';
unset($_SESSION['login_notice']);
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__.'/../../modules/security/honeypot.php';
    $action = $_POST['action'] ?? 'login';
    if (!Csrf::validateRequest()) {
        $error = 'Security session expired. Refresh the page and try again.';
    } elseif ($action === 'cancel') {
        unset($_SESSION['login_challenge']);
        redirect('/login/');
    } else {
        try {
            if ($action === 'verify') {
                $result = GmailVerification::verify(trim((string)($_POST['code'] ?? '')));
            } elseif ($action === 'resend') {
                $result = GmailVerification::send();
            } elseif ($action === 'login') {
                $bot = Honeypot::validate('login_form', $_POST, $db);
                if (!SecurityHelper::checkRateLimit('login_ip', 15, 900)) {
                    $result = ['success'=>false,'error'=>'Too many attempts. Try again in 15 minutes.'];
                } elseif (!$bot['valid']) {
                    $result = ['success'=>false,'error'=>$bot['error']];
                } else {
                    $result = AuthController::login(trim((string)($_POST['email'] ?? '')), (string)($_POST['password'] ?? ''));
                }
            } else {
                $result = ['success'=>false,'error'=>'Invalid request.'];
            }
            if (!$result['success']) {
                $error = $result['error'];
            } elseif ($action === 'verify') {
                require_once __DIR__.'/../../modules/business/SubscriptionAccess.php';
                redirect(SubscriptionAccess::destination($db, $_SESSION['user']['id'], $_SESSION['pro_selection']['key'] ?? null));
            } else {
                redirect('/login/');
            }
        } catch (Throwable $exception) {
            $error = 'Unable to complete sign-in. Please try again.';
        }
    }
}
$pending = GmailVerification::pending();
$challenge = $_SESSION['login_challenge'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | Reviqx AI</title>
    <meta name="description" content="Log in to Reviqx AI to manage your review QR code, review settings and business analytics.">
    <link rel="canonical" href="<?php echo htmlspecialchars($config['app_url']); ?>/login/">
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
    
    <link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/navbar.css">
    <style>
        * { box-sizing: border-box; }
        html { min-height: 100%; }
        body.rx-auth-page {
            --login-ink: var(--rx-navy);
            --login-muted: var(--rx-text-secondary);
            --login-border: var(--rx-ice-blue);
            --login-accent: var(--rx-deep-blue);
            margin: 0;
            min-height: 100vh;
            background: radial-gradient(ellipse at 50% 0%, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 60%);
            color: var(--login-ink);
            font: 400 15px/1.5 var(--rx-font-body);
        }
        .login-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 474px) minmax(0, 1fr);
            grid-template-areas: "features login figures";
            gap: clamp(16px, 2.4vw, 30px);
            align-items: center;
            width: min(100% - 40px, 1140px);
            margin-inline: auto;
            padding: clamp(26px, 4vw, 52px) 0 36px;
        }
        .auth-card {
            grid-area: login;
            width: 100%;
            max-width: 474px;
            margin: 0 auto;
            padding: 32px 36px;
            border-radius: 24px;
            border: 1px solid var(--rx-cloud-white);
            background: var(--rx-white);
            box-shadow: 0 18px 54px rgba(40, 35, 92, .07);
        }
        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 5px;
            border-radius: 13px;
            background: var(--rx-cloud-white);
            margin-bottom: 25px;
        }
        .auth-tabs a {
            text-align: center;
            padding: 10px 8px;
            border-radius: 9px;
            color: var(--login-muted);
            font-weight: 600;
            text-decoration: none;
        }
        .auth-tabs a[aria-current="page"] {
            color: var(--login-ink);
            background: var(--rx-white);
            box-shadow: 0 3px 10px #1716390d;
        }
        .auth-tabs a:hover { color: var(--login-accent); }
        .card-header { margin: 0 0 23px; }
        .card-header h1 {
            margin: 0 0 5px;
            color: var(--login-ink);
            font-size: clamp(25px, 3vw, 30px);
            line-height: 1.2;
            letter-spacing: -.035em;
            font-weight: 700;
        }
        .card-header p { margin: 0; color: var(--login-muted); font-size: 14px; }
        .form-group { margin: 0 0 16px; }
        .form-label {
            display: block;
            margin: 0 0 6px;
            color: var(--rx-deep-blue);
            font-size: 13px;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            height: 47px;
            border: 1px solid var(--login-border);
            border-radius: 11px;
            padding: 0 14px;
            background: var(--rx-white);
            color: var(--login-ink);
            font: inherit;
        }
        .form-control::placeholder { color: var(--rx-text-secondary); }
        .form-control:focus {
            outline: 2px solid var(--rx-soft-blue) !important;
            outline-offset: 1px;
            border-color: var(--login-accent) !important;
        }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 53px; }
        .password-toggle {
            position: absolute;
            top: 0;
            right: 0;
            width: 46px;
            height: 47px;
            border: 0;
            color: var(--rx-text-secondary);
            background: transparent;
            cursor: pointer;
            font-size: 15px;
        }
        .form-extra-row {
            display:flex;
            align-items:center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            color: var(--login-muted);
            font-size: 13px;
            margin: 3px 0 14px;
        }
        .remember-label { display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .remember-label input { margin: 0; width: 15px; height: 15px; accent-color: var(--login-accent); }
        .forgot-link, .auth-card-footer a { color: var(--login-accent); text-decoration: none; font-weight: 600; }
        .forgot-link:hover, .auth-card-footer a:hover { text-decoration: underline; }
        .btn-submit, .btn-google {
            width: 100%;
            min-height: 50px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 12px;
            font: 600 15px/1.3 var(--rx-font-body);
            cursor: pointer;
        }
        .btn-submit { background: var(--rx-navy); color: var(--rx-white); border: 1px solid var(--rx-navy); }
        .btn-submit:hover { background: var(--rx-deep-blue); }
        .btn-google { background: var(--rx-white); color: var(--login-ink); border: 1px solid var(--login-border); text-decoration: none; }
        .btn-google:hover { background: var(--rx-cloud-white); }
        .auth-card :is(button, a, input):focus-visible { outline: 2px solid var(--rx-soft-blue); outline-offset: 3px; }
        .auth-divider { display: flex; align-items: center; gap: 13px; color: var(--rx-text-secondary); font-size: 13px; margin: 20px 0; }
        .auth-divider::before, .auth-divider::after { content: ''; flex: 1; height: 1px; background: var(--rx-ice-blue); }
        .auth-card-footer { text-align: center; font-size: 13px; color: var(--login-muted); margin-top: 20px; }
        .alert-error {
            border: 1px solid #f4c7c7;
            border-radius: 10px;
            background: #fff3f3;
            color: #942428;
            padding: 10px 12px;
            margin: 0 0 16px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 13px;
        }
        .login-side {
            min-width: 0;
            border: 1px solid var(--rx-ice-blue);
            border-radius: 18px;
            background: var(--rx-white);
            padding: 22px 20px;
        }
        .login-features { grid-area: features; }
        .login-figures { grid-area: figures; }
        .login-tools, .login-stats {
            display: grid;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .login-tools { gap: 22px; }
        .login-tools li {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--rx-deep-blue);
            font-weight: 600;
            font-size: 14px;
        }
        .login-tools i { color: var(--login-accent); font-size: 19px; flex: none; width: 24px; text-align: center; }
        .login-stats { text-align: center; }
        .login-stats div { display: flex; flex-direction: column-reverse; padding: 10px 0; }
        .login-stats div + div { border-top: 1px solid var(--rx-cloud-white); }
        .login-stats dt { color: var(--login-muted); font-size: 13px; }
        .login-stats dd { margin: 0 0 1px; font-size: 24px; font-weight: 700; color: var(--rx-navy); }
        .login-stats .star { color: #b37a10; font-size: 17px; vertical-align: 2px; }

        @media (max-width: 980px) {
            .login-main {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-template-areas: "login login" "features figures";
                width: min(100% - 32px, 680px);
                align-items: stretch;
                gap: 18px;
            }
            .login-tools { gap: 17px; }
        }
        @media (max-width: 640px) {
            .login-main {
                grid-template-columns: minmax(0, 1fr);
                grid-template-areas: "login" "features" "figures";
                width: min(100% - 24px, 474px);
                padding-top: 20px;
            }
            .auth-card { padding: 23px 20px; border-radius: 20px; }
            .form-control { font-size: 16px; }
            .login-side { padding: 16px; }
            .login-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .login-stats div { padding: 0; }
            .login-stats div + div { border-top: 0; border-left: 1px solid var(--rx-cloud-white); }
            .login-stats dd { font-size: 19px; }
            .login-stats dt { font-size: 12px; }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
<style>
body.rx-auth-page {
    --login-ink:#0b1525;
    --login-muted:#41564f;
    --login-border:#cbded6;
    --login-accent:#004631;
    background:radial-gradient(ellipse 52% 65% at 5% 55%,#d3faf1,transparent),
        radial-gradient(ellipse 50% 65% at 98% 62%,#f3ffad,transparent),white;
}
.rx-auth-page .login-main {
    display:flex;
    justify-content:center;
    align-items:center;
    width:min(100% - 32px, 500px);
    min-height:calc(100dvh - 76px);
    padding:40px 0 64px;
}
.rx-auth-page .auth-card {
    background:#fffffff2;
    border:1px solid #d5e5de;
    box-shadow:0 18px 55px #00463114;
    padding:clamp(24px,5vw,42px);
}
.rx-auth-page .card-header { text-align:center; margin-bottom:28px; }
.owner-badge {
    display:inline-flex;
    align-items:center;
    gap:8px;
    border-radius:40px;
    padding:6px 14px;
    background:#e3f7ed;
    border:1px solid #c3e5d5;
    color:#086343;
    font-size:14px;
    font-weight:500;
}
.rx-auth-page .card-header h1 { font-size:clamp(30px,4vw,38px); margin:16px 0 10px; }
.rx-auth-page .card-header p { font-size:15px; max-width:340px; margin:auto; }
.rx-auth-page .form-label { color:var(--login-ink); font-size:14px; }
.rx-auth-page .form-control { height:50px; border-radius:12px; }
.rx-auth-page .password-toggle { height:50px; }
.rx-auth-page .form-extra-row { margin:20px 0; }
.rx-auth-page .btn-submit { background:#004631; border-color:#004631; border-radius:40px; }
.rx-auth-page .btn-submit:hover { background:#087355; }
.rx-auth-page .auth-card :is(button,a,input):focus-visible { outline:2px solid #208454 !important; outline-offset:3px; }
@media(max-width:760px){.rx-auth-page .login-main{min-height:calc(100dvh - 106px);padding:24px 0}}
</style>
<style>.auth-card button.forgot-link{background:none;border:0;padding:6px 0;cursor:pointer;font:inherit;font-weight:600}.auth-card #code{letter-spacing:.4em;text-align:center;font-size:22px;margin-bottom:18px}</style>
</head>
<body class="rx-auth-page">
<?php include __DIR__ . '/../frontend/navbar.php'; ?>
<main class="login-main">
    <?php if (($_GET['panels'] ?? '') === 'test'): ?>
        <section class="auth-card" aria-labelledby="panel-heading">
            <header class="card-header">
                <h1 id="panel-heading">Choose a panel</h1>
                <p>Sign in with an account that has access to the selected panel.</p>
            </header>
            <a class="btn-submit panel-link" href="<?= htmlspecialchars($config['app_url']) ?>/?route=admin/dashboard">Super Admin Panel</a>
            <a class="btn-google panel-link" href="<?= htmlspecialchars($config['app_url']) ?>/?route=business/dashboard">Store Admin Panel</a>
            <a class="forgot-link" href="<?= htmlspecialchars($config['app_url']) ?>/login/">Back to login</a>
        </section>
    <?php else: ?>
    <section class="auth-card" aria-labelledby="login-heading">
        <header class="card-header">
            <span class="owner-badge"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Store owner login</span>
            <?php if ($pending): ?>
                <h1 id="login-heading">Verify your email</h1>
                <?php if (isset($challenge['hash'])): ?>
                    <p>Enter the six-digit code sent to <?= htmlspecialchars($challenge['email']) ?>. It expires in 10 minutes.</p>
                <?php else: ?>
                    <p>We could not deliver your code. Request another code or return to login.</p>
                <?php endif ?>
            <?php else: ?>
                <h1 id="login-heading">Welcome back</h1>
                <p>Only store owners who purchased a ReviqX AI QR code can log in here.</p>
            <?php endif ?>
            <?php if ($notice): ?><p role="status"><?= htmlspecialchars($notice) ?></p><?php endif ?>
        </header>
                <!-- Error alerts -->
                <?php if (isset($_SESSION['auth_error'])): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($_SESSION['auth_error']); unset($_SESSION['auth_error']); ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

        <?php if ($pending): ?>
            <form method="post">
                <?= Csrf::inputField() ?>
                <?php if (isset($challenge['hash'])): ?>
                    <label class="form-label" for="code">Verification code</label>
                    <input class="form-control" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
                    <button class="btn-submit" name="action" value="verify">Verify and log in</button>
                <?php endif ?>
                <div class="form-extra-row">
                    <button class="forgot-link" name="action" value="resend" formnovalidate>Resend code</button>
                    <button class="forgot-link" name="action" value="cancel" formnovalidate>Back to login</button>
                </div>
                <p>Wait 60 seconds before requesting another code.</p>
            </form>
        <?php else: ?>
                <form method="POST" action="">
                    <?php echo Csrf::inputField(); ?>
                    <?php 
                    require_once __DIR__ . '/../../modules/security/honeypot.php';
                    echo Honeypot::renderField('login_form'); 
                    ?>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control" type="email" id="email" name="email" required placeholder="you@example.com" autocomplete="username" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="password-wrap">
                            <input class="form-control" type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                            <button type="button" class="password-toggle" id="password-toggle" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye" id="pwd-icon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-extra-row">
                        <a href="<?php echo htmlspecialchars($config['app_url']); ?>/forgot-password/" class="forgot-link">Forgot Password?</a>
                    </div>

                    <button class="btn-submit" type="submit">
                        <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Send verification code
                    </button>
                    <a class="btn-google panel-link" href="?panels=test">Test Button</a>

                </form>
        <?php endif ?>
    </section>
    <?php endif ?>

</main>
<script>
    const passwordInput = document.getElementById('password');
    const toggleButton = document.getElementById('password-toggle');
    const pwdIcon = document.getElementById('pwd-icon');
    toggleButton?.addEventListener('click', function () {
        const showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        pwdIcon.className = showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        toggleButton.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        toggleButton.setAttribute('aria-pressed', String(showPassword));
    });
</script>
<?php include __DIR__ . '/../frontend/site-footer.php'; ?>
</body>
</html>
