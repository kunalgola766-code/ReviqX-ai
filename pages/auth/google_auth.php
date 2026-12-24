<?php
/**
 * google_auth.php
 * Real Google OAuth initiation controller or GCP setup wizard if credentials are empty.
 */

global $config;

$clientId = isset($config['google']['oauth_client_id']) ? trim($config['google']['oauth_client_id']) : '';
$clientSecret = isset($config['google']['oauth_client_secret']) ? trim($config['google']['oauth_client_secret']) : '';

require_once __DIR__ . '/../../modules/auth/auth.php';

$redirectUri = AuthController::getRedirectUri();

// If credentials are fully configured, perform redirection to Google OAuth
if (!empty($clientId) && !empty($clientSecret) && $clientId !== 'YOUR_GOOGLE_CLIENT_ID' && $clientSecret !== 'YOUR_GOOGLE_CLIENT_SECRET') {
    $scopesStr = isset($config['google']['oauth_scopes']) ? trim($config['google']['oauth_scopes']) : 'openid email profile https://www.googleapis.com/auth/business.manage';
    $scopes = explode(' ', $scopesStr);
    
    // Pass state to callback to identify if it is user connection flow vs login flow vs onboard flow
    $state = isset($_GET['state']) ? trim($_GET['state']) : (isset($_SESSION['user']) ? 'connect' : 'login');
    
    $prompt = !empty($_GET['prompt']) ? trim($_GET['prompt']) : 'select_account consent';
    if (strpos($prompt, 'select_account') === false) {
        $prompt = 'select_account ' . $prompt;
    }
    
    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => implode(' ', $scopes),
        'access_type' => 'offline',
        'prompt' => $prompt,
        'state' => $state
    ]);
    
    header('Location: ' . $authUrl);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google OAuth Setup Required</title>
    <meta name="robots" content="noindex, nofollow">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url']); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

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
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 24px;
            --radius-full: 999px;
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

        /* ── Background decoration ── */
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

        body::after {
            content: '';
            position: fixed;
            bottom: -150px;
            left: -150px;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(251,188,5,0.03) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .setup-layout {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            width: 100%;
            position: relative;
            z-index: 1;
            padding: 2rem;
        }

        .setup-card {
            width: 100%;
            max-width: 640px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: 2.5rem;
            box-shadow: var(--shadow-sm);
        }

        /* ── Header ── */
        .setup-header {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .setup-header-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--amber-50);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid var(--amber-100);
        }

        .setup-header-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin-bottom: 0.3rem;
        }

        .setup-header-info p {
            font-size: 0.85rem;
            color: var(--gray-500);
            font-weight: 400;
            line-height: 1.5;
        }

        /* ── Steps ── */
        .step-list {
            list-style: none;
            padding: 0;
            margin: 0 0 1.5rem;
        }

        .step-item {
            position: relative;
            padding-left: 3rem;
            margin-bottom: 1.35rem;
            font-size: 0.875rem;
            color: var(--gray-700);
            line-height: 1.6;
        }

        .step-item:last-child {
            margin-bottom: 0;
        }

        .step-number {
            position: absolute;
            left: 0;
            top: 1px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: var(--green-gradient);
            color: var(--rx-white);
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(52,168,83,0.2);
        }

        .step-item strong {
            color: var(--gray-900);
            font-weight: 700;
        }

        .step-item a {
            color: var(--green-600);
            text-decoration: none;
            font-weight: 600;
        }

        .step-item a:hover {
            text-decoration: underline;
        }

        /* ── API list ── */
        .api-list {
            font-size: 0.82rem;
            color: var(--gray-700);
            margin-top: 0.35rem;
            line-height: 1.8;
            padding-left: 0.5rem;
        }

        .api-list span {
            display: block;
        }

        /* ── Copy Box ── */
        .copy-box {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.35rem;
        }

        .copy-box input {
            font-family: 'SF Mono', 'Fira Code', 'Consolas', monospace;
            font-size: 0.8rem;
            background: transparent;
            border: none;
            color: var(--gray-700);
            flex-grow: 1;
            padding: 0.4rem 0.5rem;
            outline: none;
            min-width: 0;
        }

        .btn-copy {
            padding: 0.4rem 0.85rem;
            font-size: 0.75rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
            background: var(--white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }

        .btn-copy:hover {
            border-color: var(--green-500);
            color: var(--green-600);
            background: var(--green-50);
        }

        /* ── Action Buttons ── */
        .setup-actions {
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-100);
            margin-top: 0.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.65rem 1.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            font-family: inherit;
            white-space: nowrap;
        }

        .btn-outline {
            background: var(--white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }

        .btn-outline:hover {
            border-color: var(--gray-400);
            color: var(--gray-900);
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
            border: none;
        }

        .btn-primary:hover {
            box-shadow: 0 4px 16px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.4s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="setup-layout">
        <div class="setup-card animate-fade">

            <!-- ═══════ HEADER ═══════ -->
            <div class="setup-header">
                <div class="setup-header-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber-600)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div class="setup-header-info">
                    <h1>Google OAuth Setup Required</h1>
                    <p>Google Business Profile integration requires configuring credentials inside the Google Cloud Platform (GCP) console. Follow the steps below to activate the integration.</p>
                </div>
            </div>

            <!-- ═══════ STEPS ═══════ -->
            <ul class="step-list">
                <li class="step-item">
                    <span class="step-number">1</span>
                    Go to the <a href="https://console.cloud.google.com/" target="_blank">Google Cloud Console</a> and create or select your project.
                </li>
                <li class="step-item">
                    <span class="step-number">2</span>
                    <strong>Enable the required APIs</strong> — navigate to <strong>APIs & Services > Library</strong> and enable:
                    <div class="api-list">
                        <span>• My Business Account Management API</span>
                        <span>• My Business Business Information API</span>
                        <span>• Google Business Profile API</span>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number">3</span>
                    Go to <strong>APIs & Services > Credentials</strong>, click <strong>Create Credentials</strong>, and select <strong>OAuth Client ID</strong>.
                </li>
                <li class="step-item">
                    <span class="step-number">4</span>
                    Choose <strong>Web Application</strong> as the application type and add this <strong>Authorized Redirect URI</strong>:
                    <div class="copy-box">
                        <input type="text" id="uri-input" readonly value="<?php echo htmlspecialchars($redirectUri); ?>">
                        <button type="button" class="btn-copy" onclick="copyUri()">Copy</button>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number">5</span>
                    Save the generated <strong>Client ID</strong> and <strong>Client Secret</strong>, then paste them in the <strong>API Settings</strong> page of your Admin Panel.
                </li>
            </ul>

            <!-- ═══════ ACTIONS ═══════ -->
            <div class="setup-actions">
                <a href="<?php echo htmlspecialchars($config['app_url']); ?>/" class="btn btn-outline">Return Home</a>
                <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
                    <a href="<?php echo htmlspecialchars($config['app_url']); ?>/?route=admin/api-settings" class="btn btn-primary">Configure API Settings</a>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($config['app_url']); ?>/login/" class="btn btn-primary">Admin Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function copyUri() {
            const input = document.getElementById('uri-input');
            input.select();
            input.setSelectionRange(0, 9999);
            navigator.clipboard.writeText(input.value).then(() => {
                const btn = document.querySelector('.btn-copy');
                const originalText = btn.textContent;
                btn.textContent = 'Copied!';
                btn.style.color = 'var(--green-600)';
                btn.style.borderColor = 'var(--green-500)';
                btn.style.background = 'var(--green-50)';
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.style.color = '';
                    btn.style.borderColor = '';
                    btn.style.background = '';
                }, 2000);
            });
        }
    </script>
</body>
</html>