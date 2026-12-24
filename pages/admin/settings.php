<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * settings.php
 * Administrative general platform settings panel.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $config, $db;
require_once __DIR__ . '/../../modules/payment/PaymentController.php';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh the page.';
    } elseif (($_POST['active_tab'] ?? '') === 'payments') {
        $planSettings = [];
        foreach (PaymentController::PRO_TERMS as $term) {
            $key = $term['setting'];
            $price = $_POST[$key] ?? '';
            if (!is_string($price) || !PaymentController::validPrice(trim($price))) {
                $error = 'Enter a positive whole-rupee discounted price for each billing option.';
                break;
            }
            $price = trim($price);
            $planSettings[$key] = $price;
            $originalKey = $term['original_setting'];
            $original = array_key_exists($originalKey, $_POST) ? $_POST[$originalKey] : $db->getAppSetting($originalKey, '');
            if (!is_string($original) || !PaymentController::validOriginalPrice(trim($original), $price)) {
                $error = 'Each original price must be a whole-rupee amount at least as high as its discounted price, or blank.';
                break;
            }
            if (array_key_exists($originalKey, $_POST)) {
                $planSettings[$originalKey] = trim($original);
            }
        }
        if ($error === '') {
            $connection = null;
            try {
                if (!method_exists($db, 'getPdo')) {
                    throw new RuntimeException('Payment settings require MySQL.');
                }
                $connection = $db->getPdo();
                $connection->beginTransaction();
                foreach ($planSettings as $key => $value) {
                    if (!$db->saveAppSetting($key, $value)) {
                        throw new RuntimeException('Plan update failed.');
                    }
                }
                $connection->commit();
                $success = 'Payment settings saved successfully!';
                SecurityHelper::logAdminAction('update_admin_settings', 'payment_settings');
            } catch (Exception $e) {
                if ($connection && $connection->inTransaction()) {
                    $connection->rollBack();
                }
                $error = 'Could not save payment settings. Check the database connection and try again.';
            }
        }
    } elseif (($_POST['active_tab'] ?? '') === 'database') {
        $dbAction = $_POST['database_action'] ?? '';
        $dbHost = trim((string)($_POST['db_host'] ?? ''));
        $dbName = trim((string)($_POST['db_name'] ?? ''));
        $dbUsername = trim((string)($_POST['db_username'] ?? ''));
        $dbPassword = (string)($_POST['db_password'] ?? '');
        $dbCurrent = $config['mysql'];
        $dbSameServer = $dbHost === $dbCurrent['host'] && $dbUsername === $dbCurrent['username'];
        if (!in_array($dbAction, ['test', 'save'], true)) {
            $error = 'Choose Test Connection or Save Connection.';
        } elseif (!preg_match('/^([a-zA-Z0-9_.-]+)(?::([0-9]{1,5}))?$/D', $dbHost, $dbParts)
            || (isset($dbParts[2]) && ((int)$dbParts[2] < 1 || (int)$dbParts[2] > 65535))) {
            $error = 'Enter a database host with an optional port between 1 and 65535.';
        } elseif ($dbUsername === '' || !preg_match('/^[a-zA-Z0-9_$-]{1,64}$/D', $dbName)) {
            $error = 'Enter a valid database name and username.';
        } elseif (!$dbSameServer && $dbPassword === '') {
            $error = 'Enter the database password for the new host or username.';
        } else {
            if ($dbPassword === '') {
                $dbPassword = $dbCurrent['password'];
            }
            try {
                // A plain PDO connection avoids the application driver?s automatic migrations.
                $dbDsn = 'mysql:host=' . $dbParts[1] . (isset($dbParts[2]) ? ';port=' . $dbParts[2] : '')
                    . ';dbname=' . $dbName . ';charset=utf8mb4';
                $dbProbe = new PDO($dbDsn, $dbUsername, $dbPassword, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                    PDO::MYSQL_ATTR_LOCAL_INFILE => false,
                ]);
                if ($dbAction === 'test') {
                    $success = 'Connection successful. No settings were changed.';
                } else {
                    $dbProbe->query('SELECT setting_key, setting_value FROM app_settings LIMIT 0');
                    $dbProbe->query('SELECT place_id FROM businesses LIMIT 0');
                    $dbAdmin = $dbProbe->prepare("SELECT email FROM users WHERE id = ? AND role = 'admin' AND status = 'active'");
                    $dbAdmin->execute([$_SESSION['user']['id']]);
                    if (strcasecmp((string)$dbAdmin->fetchColumn(), $_SESSION['user']['email']) !== 0) {
                        $error = 'The target database must contain your active administrator account with the same ID and email.';
                    } else {
                        $dbPath = dirname(__DIR__, 2) . '/config.local.php';
                        $dbSettings = is_file($dbPath) ? include $dbPath : [];
                        $dbSettings['mysql'] = array_replace($dbSettings['mysql'] ?? [], [
                            'host' => $dbHost, 'dbname' => $dbName, 'username' => $dbUsername, 'password' => $dbPassword,
                        ]);
                        $dbContents = "<?php
\nreturn " . var_export($dbSettings, true) . ";\n";
                        $dbTmp = $dbPath . '.' . bin2hex(random_bytes(12)) . '.php';
                        try {
                            if (@file_put_contents($dbTmp, $dbContents, LOCK_EX) !== strlen($dbContents)
                                || !@rename($dbTmp, $dbPath)) {
                                throw new RuntimeException();
                            }
                            if (function_exists('opcache_invalidate')) {
                                opcache_invalidate($dbPath, true);
                            }
                            $config['mysql'] = array_replace($dbCurrent, $dbSettings['mysql']);
                            $success = 'MySQL connection saved. Changes apply on the next request.';
                        } finally {
                            if (is_file($dbTmp)) @unlink($dbTmp);
                        }
                    }
                }
            } catch (Throwable $e) {
                $error = !isset($dbProbe) ? 'Connection failed. Check the database details and try again.'
                    : 'Could not save the connection. Check the application tables and configuration file permissions.';
            }
        }
        unset($dbPassword, $dbProbe, $dbContents, $dbSettings, $dbCurrent);
    } else {
    $dbProvider = isset($_POST['db_provider']) ? trim($_POST['db_provider']) : 'mysql';
    $appName = isset($_POST['app_name']) && trim($_POST['app_name']) !== '' ? trim($_POST['app_name']) : ($config['app_name'] ?? 'Reviqx AI');
    $appUrl = isset($_POST['app_url']) && trim($_POST['app_url']) !== '' ? trim($_POST['app_url']) : ($config['app_url'] ?? '');

    // Load existing settings to avoid overwriting API keys
    $localPath = __DIR__ . '/../../config.local.php';
    $existingSettings = [];
    if (file_exists($localPath)) {
        $existingSettings = include $localPath;
        if (!is_array($existingSettings)) {
            $existingSettings = [];
        }
    }

    $localSettings = [
        'db_provider' => $dbProvider,
        'app_name' => $appName,
        'app_url' => $appUrl
    ];

    // Merge recursively
    $mergedSettings = array_replace_recursive($existingSettings, $localSettings);

    try {
        $phpCode = "<?php
\n/**\n * Auto-generated local configuration overrides.\n */\nreturn " . var_export($mergedSettings, true) . ";\n";
        if (file_put_contents($localPath, $phpCode) !== false) {
            $success = 'Platform configurations updated successfully!';
            // Refresh local reference
            $config = array_replace_recursive($config, $localSettings);
        } else {
            $error = 'Failed to write configurations file. Check folder permissions.';
        }

        // Save WhatsApp and Firebase configurations in DB app_settings
        global $db;
        $waNum = isset($_POST['whatsapp_support_number']) ? trim($_POST['whatsapp_support_number']) : '';
        $waMsg = isset($_POST['whatsapp_support_message']) ? trim($_POST['whatsapp_support_message']) : '';
        $waEn = isset($_POST['whatsapp_support_enabled']) ? '1' : '0';
        
        $db->saveAppSetting('whatsapp_support_number', $waNum);
        $db->saveAppSetting('whatsapp_support_message', $waMsg);
        $db->saveAppSetting('whatsapp_support_enabled', $waEn);

        // Firebase Settings
        $fbApiKeyVal = isset($_POST['firebase_api_key']) ? trim($_POST['firebase_api_key']) : '';
        $fbAuthDomainVal = isset($_POST['firebase_auth_domain']) ? trim($_POST['firebase_auth_domain']) : '';
        $fbProjectIdVal = isset($_POST['firebase_project_id']) ? trim($_POST['firebase_project_id']) : '';
        $fbAppIdVal = isset($_POST['firebase_app_id']) ? trim($_POST['firebase_app_id']) : '';

        if (!empty($fbApiKeyVal) && strpos($fbApiKeyVal, '••••') === false) {
            $db->saveAppSetting('firebase_api_key', $fbApiKeyVal);
        }
        $db->saveAppSetting('firebase_auth_domain', $fbAuthDomainVal);
        $db->saveAppSetting('firebase_project_id', $fbProjectIdVal);
        $db->saveAppSetting('firebase_app_id', $fbAppIdVal);

        // Save Meta Pixel & Conversions API configurations
        $metaEnVal = isset($_POST['meta_pixel_enabled']) ? '1' : '0';
        $metaIdVal = isset($_POST['meta_pixel_id']) ? trim($_POST['meta_pixel_id']) : '';
        $metaTokenVal = isset($_POST['meta_capi_access_token']) ? trim($_POST['meta_capi_access_token']) : '';
        $metaTestCodeVal = isset($_POST['meta_capi_test_event_code']) ? trim($_POST['meta_capi_test_event_code']) : '';

        $db->saveAppSetting('meta_pixel_enabled', $metaEnVal);
        $db->saveAppSetting('meta_pixel_id', $metaIdVal);
        if (!empty($metaTokenVal) && strpos($metaTokenVal, '••••') === false) {
            $db->saveAppSetting('meta_capi_access_token', $metaTokenVal);
        } elseif (isset($_POST['meta_capi_access_token']) && $metaTokenVal === '') {
            $db->saveAppSetting('meta_capi_access_token', '');
        }
        $db->saveAppSetting('meta_capi_test_event_code', $metaTestCodeVal);

        // Checklist Item 12: Audit log admin settings update
        SecurityHelper::logAdminAction('update_admin_settings', 'system_configuration');
        
    } catch (Exception $e) {
        $error = 'Error writing config: ' . $e->getMessage();
    }
    }
}

global $db;
$waNumber = $db->getAppSetting('whatsapp_support_number', '');
$waEnabled = $db->getAppSetting('whatsapp_support_enabled', '0');
$waMessage = $db->getAppSetting('whatsapp_support_message', 'Hi! I need help with Reviqx AI.');

$fbApiKey = $db->getAppSetting('firebase_api_key', '');
$displayFbApiKey = !empty($fbApiKey) ? SecurityHelper::maskApiKey($fbApiKey) : '';
$fbAuthDomain = $db->getAppSetting('firebase_auth_domain', '');
$fbProjectId = $db->getAppSetting('firebase_project_id', '');
$fbAppId = $db->getAppSetting('firebase_app_id', '');

// Meta Pixel & Conversions API Settings
$metaPixelEnabled = $db->getAppSetting('meta_pixel_enabled', '0');
$metaPixelId = $db->getAppSetting('meta_pixel_id', '');
$metaCapiAccessToken = $db->getAppSetting('meta_capi_access_token', '');
$displayMetaCapiToken = !empty($metaCapiAccessToken) ? SecurityHelper::maskApiKey($metaCapiAccessToken) : '';
$metaCapiTestEventCode = $db->getAppSetting('meta_capi_test_event_code', '');
$activeTab = isset($_POST['active_tab']) ? trim($_POST['active_tab']) : (isset($_GET['tab']) ? trim($_GET['tab']) : 'general');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Settings | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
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
            --amber-200: #FDE68A;
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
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
            --radius-lg: 16px;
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
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* ── Alerts ── */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            line-height: 1.5;
        }
        .alert-icon { flex-shrink: 0; margin-top: 1px; }
        .alert-content { flex: 1; }
        .alert-title { font-weight: 700; font-size: 0.875rem; margin-bottom: 0.15rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-success .alert-title { color: var(--green-700); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); }
        .alert-error .alert-title { color: var(--red-600); }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-sm);
        }

        .card h2 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            margin-bottom: 0.2rem;
        }

        .card .card-subtitle {
            font-size: 0.78rem;
            color: var(--gray-400);
            margin-bottom: 1.5rem;
        }

        /* ── Section Title ── */
        .section-title {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--green-700);
            border-bottom: 1px solid var(--green-100);
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            margin-top: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title:first-of-type { margin-top: 0; }

        /* ── Form Elements ── */
        .form-group {
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.85rem center;
            padding-right: 2.25rem;
        }

        .form-hint {
            font-size: 0.72rem;
            color: var(--gray-400);
            margin-top: 0.2rem;
            line-height: 1.4;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.65rem 1.3rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        .btn-full { width: 100%; margin-top: 1rem; }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </div>
                <div class="header-banner-info">
                    <h1>Platform Settings</h1>
                    <p class="header-subtitle">Configure storage providers and overall SaaS variables.</p>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php
if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Success</p>
                        <p><?php
echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <?php
if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Error</p>
                        <p><?php
echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <!-- ═══════ MAIN CARD ═══════ -->
            <div class="card animate-fade">
                <h2>General System Settings</h2>
                <p class="card-subtitle">Configure storage options and base URLs for the platform.</p>

                <form method="POST" action="index.php?route=admin/settings" enctype="multipart/form-data">
                    <?php
echo Csrf::inputField(); ?>
                    <input type="hidden" name="active_tab" id="active_tab" value="<?php
echo htmlspecialchars($activeTab); ?>">
                    <div class="tabs-container" style="display: flex; gap: 0.5rem; margin-bottom: 2rem; border-bottom: 2px solid var(--gray-200); padding-bottom: 0.5rem; flex-wrap: wrap;">
                        <button type="button" class="tab-btn active" data-tab="general" style="background: none; border: none; font-size: 0.9rem; font-weight: 700; color: var(--green-600); cursor: pointer; padding: 0.5rem 1.25rem; border-bottom: 3px solid var(--green-500); margin-bottom: -0.7rem; transition: all 0.2s; font-family: inherit;">General Settings</button>
                        <button type="button" class="tab-btn" data-tab="payments" style="background: none; border: none; font-size: 0.9rem; font-weight: 600; color: var(--gray-500); cursor: pointer; padding: 0.5rem 1.25rem; border-bottom: 3px solid transparent; margin-bottom: -0.7rem; transition: all 0.2s; font-family: inherit;">Payment Settings</button>
                        <button type="button" class="tab-btn" data-tab="meta-pixel" style="background: none; border: none; font-size: 0.9rem; font-weight: 600; color: var(--gray-500); cursor: pointer; padding: 0.5rem 1.25rem; border-bottom: 3px solid transparent; margin-bottom: -0.7rem; transition: all 0.2s; font-family: inherit;">Meta Pixels</button>
                        <button type="button" class="tab-btn" data-tab="database" style="background: none; border: none; font-size: 0.9rem; font-weight: 600; color: var(--gray-500); cursor: pointer; padding: 0.5rem 1.25rem; border-bottom: 3px solid transparent; margin-bottom: -0.7rem; transition: all 0.2s; font-family: inherit;">Database Control</button>
                    </div>

                    <div id="tab-general" class="tab-content">

                    <!-- Database Section -->
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                        Database Storage
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="db_provider">Active Database Adaptor</label>
                        <select class="form-control" id="db_provider" name="db_provider">
                            <option value="mysql" <?php
echo (($config['db_provider'] ?? '') === 'mysql') ? 'selected' : ''; ?>>MySQL (Local PDO Adapter)</option>
                            <option value="firebase" <?php
echo (($config['db_provider'] ?? '') === 'firebase') ? 'selected' : ''; ?>>Firebase Cloud Firestore (REST API)</option>
                        </select>
                        <p class="form-hint">Change the active database engine. Tables and rules must be configured in the selected engine.</p>
                    </div>

                    <!-- Platform Identifiers -->
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        Platform Identifiers
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="app_name">SaaS Product Name</label>
                        <input class="form-control" type="text" id="app_name" name="app_name" value="<?php
echo htmlspecialchars($config['app_name'] ?? 'Reviqx AI'); ?>" placeholder="Product Name" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="app_url">App Base URL</label>
                        <input class="form-control" type="url" id="app_url" name="app_url" value="<?php
echo htmlspecialchars($config['app_url'] ?? ''); ?>" placeholder="https://example.com" required>
                        <p class="form-hint">Used to format links and QR code targets. Must not end with a trailing slash.</p>
                    </div>

                    <!-- WhatsApp Chat Support -->
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        WhatsApp Support Widget
                    </div>

                    <div class="form-group" style="flex-direction: row; align-items: center; gap: 0.5rem; margin-bottom: 1.25rem;">
                        <input type="checkbox" id="whatsapp_support_enabled" name="whatsapp_support_enabled" value="1" <?php
echo ($waEnabled === '1') ? 'checked' : ''; ?> style="width: 16px; height: 16px; cursor: pointer;">
                        <label class="form-label" for="whatsapp_support_enabled" style="margin-bottom: 0; cursor: pointer;">Enable Floating WhatsApp Support Button</label>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_support_number">WhatsApp Number (with country code, e.g. 919876543210)</label>
                        <input class="form-control" type="text" id="whatsapp_support_number" name="whatsapp_support_number" value="<?php
echo htmlspecialchars($waNumber); ?>" placeholder="e.g. 919876543210">
                        <p class="form-hint">Must include country code, no space or plus symbol.</p>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_support_message">Pre-filled Message</label>
                        <input class="form-control" type="text" id="whatsapp_support_message" name="whatsapp_support_message" value="<?php
echo htmlspecialchars($waMessage); ?>" placeholder="Hi! I need help.">
                    </div>

                    <!-- Firebase Phone OTP Auth Integration -->
                    <div class="section-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                        Firebase Phone OTP Authentication
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="firebase_api_key">Firebase API Key</label>
                        <input class="form-control" type="text" id="firebase_api_key" name="firebase_api_key" value="<?php
echo htmlspecialchars($displayFbApiKey); ?>" placeholder="AIzaSy... (Enter new key to change)">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="firebase_auth_domain">Firebase Auth Domain</label>
                        <input class="form-control" type="text" id="firebase_auth_domain" name="firebase_auth_domain" value="<?php
echo htmlspecialchars($fbAuthDomain); ?>" placeholder="your-app.firebaseapp.com">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="firebase_project_id">Firebase Project ID</label>
                        <input class="form-control" type="text" id="firebase_project_id" name="firebase_project_id" value="<?php
echo htmlspecialchars($fbProjectId); ?>" placeholder="your-app-id">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="firebase_app_id">Firebase App ID</label>
                        <input class="form-control" type="text" id="firebase_app_id" name="firebase_app_id" value="<?php
echo htmlspecialchars($fbAppId); ?>" placeholder="1:xxxx:web:xxxx">
                        <p class="form-hint">Provides Firebase Phone Auth OTP verification code validation on user registrations. Leave blank to skip OTP verification.</p>
                    </div>

                    </div> <!-- End of tab-general -->

                    <!-- TAB: PAYMENTS -->
                    <div id="tab-payments" class="tab-content" style="display: none;">
                        <div class="section-title">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        Pro Plan pricing
                    </div>
                    <p class="form-hint">Set the original and discounted prices in INR. Leave the original price blank to hide the discount. The discounted price is charged at checkout. Changes apply to new orders only.</p>
                    <?php
foreach (PaymentController::PRO_TERMS as $key => $term):
                        $option = PaymentController::getPlanDetails($db, $key);
                        $original = $db->getAppSetting($term['original_setting'], '');
                    ?>
                        <div class="form-group" style="margin-top:1rem">
                            <label class="form-label" for="<?= $term['original_setting'] ?>"><?= $term['label'] ?> · Original price (₹)</label>
                            <input class="form-control" type="number" min="1" max="99999999" step="1"
                                id="<?= $term['original_setting'] ?>" name="<?= $term['original_setting'] ?>"
                                value="<?= htmlspecialchars((string)$original, ENT_QUOTES, 'UTF-8') ?>" placeholder="Optional">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="<?= $term['setting'] ?>"><?= $term['label'] ?> · Discounted price (₹)</label>
                            <input class="form-control" type="number" min="1" max="99999999" step="1"
                                id="<?= $term['setting'] ?>" name="<?= $term['setting'] ?>"
                                value="<?= htmlspecialchars((string)$option['price'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    <?php
endforeach; ?>

                    </div> <!-- End of tab-payments -->

                    <!-- ═══════ TAB: META PIXELS & CONVERSIONS API ═══════ -->
                    <div id="tab-meta-pixel" class="tab-content" style="display: none;">
                        <div class="section-title">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                            Meta Pixel & Conversions API (CAPI) Configuration
                        </div>
                        <p style="font-size: 0.82rem; color: var(--gray-500); margin-top: -0.5rem; margin-bottom: 1.25rem; line-height: 1.5;">
                            Connect Meta Ads Manager with dual-layer tracking (Browser Pixel + Server-Side Conversions API) to measure ad conversions, optimize campaigns, and build high-intent retargeting audiences.
                        </p>

                        <!-- Status Overview Pill -->
                        <div style="background: <?php
echo ($metaPixelEnabled === '1' && !empty($metaPixelId)) ? 'var(--green-50)' : 'var(--gray-100)'; ?>; border: 1px solid <?php
echo ($metaPixelEnabled === '1' && !empty($metaPixelId)) ? 'var(--green-200)' : 'var(--gray-300)'; ?>; border-radius: var(--radius-sm); padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                            <div style="display: flex; align-items: center; gap: 0.65rem;">
                                <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php
echo ($metaPixelEnabled === '1' && !empty($metaPixelId)) ? 'var(--green-500)' : 'var(--gray-400)'; ?>;"></span>
                                <div>
                                    <strong style="font-size: 0.85rem; color: var(--gray-900);">Meta Tracking Status:</strong>
                                    <span style="font-size: 0.85rem; font-weight: 700; color: <?php
echo ($metaPixelEnabled === '1' && !empty($metaPixelId)) ? 'var(--green-700)' : 'var(--gray-500)'; ?>;">
                                        <?php
echo ($metaPixelEnabled === '1' && !empty($metaPixelId)) ? 'Active (Dual Browser & CAPI Server Tracking)' : 'Disabled / Incomplete'; ?>
                                    </span>
                                </div>
                            </div>
                            <span style="font-size: 0.75rem; background: var(--rx-white); padding: 0.25rem 0.65rem; border-radius: 999px; border: 1px solid var(--gray-200); color: var(--gray-700); font-weight: 600;">
                                API Version: v19.0
                            </span>
                        </div>

                        <!-- Enable/Disable Switch -->
                        <div class="form-group" style="flex-direction: row; align-items: center; gap: 0.65rem; margin-bottom: 1.5rem; background: var(--rx-white); padding: 0.85rem 1rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm);">
                            <input type="checkbox" id="meta_pixel_enabled" name="meta_pixel_enabled" value="1" <?php
echo ($metaPixelEnabled === '1') ? 'checked' : ''; ?> style="width: 18px; height: 18px; cursor: pointer; accent-color: var(--green-600);">
                            <div>
                                <label class="form-label" for="meta_pixel_enabled" style="margin-bottom: 0; cursor: pointer; font-size: 0.88rem; font-weight: 700; color: var(--gray-900);">
                                    Enable Meta Pixel & Conversions API Tracking
                                </label>
                                <p style="font-size: 0.75rem; color: var(--gray-500); margin-top: 0.15rem;">
                                    When checked, tracking runs asynchronously on frontend marketing and authentication pages. Review funnels and referral pages remain completely isolated.
                                </p>
                            </div>
                        </div>

                        <!-- Meta Pixel / Dataset ID -->
                        <div class="form-group">
                            <label class="form-label" for="meta_pixel_id">
                                Meta Pixel ID / Dataset ID <span style="color: var(--red-500); font-weight: 700;">*</span>
                            </label>
                            <input class="form-control" type="text" id="meta_pixel_id" name="meta_pixel_id" value="<?php
echo htmlspecialchars($metaPixelId); ?>" placeholder="e.g. 123456789012345" pattern="[0-9]{10,20}" title="Must be a 10 to 20 digit numeric ID" style="font-family: monospace;">
                            <p class="form-hint">
                                The 15–16 digit numeric ID of your Web Dataset in Meta Events Manager. Look under <strong>Data Sources &gt; Settings &gt; Dataset ID</strong>.
                            </p>
                        </div>

                        <!-- Conversions API Access Token -->
                        <div class="form-group">
                            <label class="form-label" for="meta_capi_access_token">
                                Conversions API (CAPI) Access Token <span style="color: var(--red-500); font-weight: 700;">*</span>
                            </label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input class="form-control" type="password" id="meta_capi_access_token" name="meta_capi_access_token" value="<?php
echo htmlspecialchars($metaCapiAccessToken); ?>" placeholder="EAAB... (Paste your Meta Conversions API Access Token)" style="font-family: monospace; padding-right: 3rem;">
                                <button type="button" onclick="toggleMetaTokenVisibility()" style="position: absolute; right: 0.65rem; background: none; border: none; cursor: pointer; color: var(--gray-500); padding: 0.35rem;" title="Show or hide access token">
                                    <svg id="eyeIconOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg id="eyeIconClosed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                            <p class="form-hint">
                                System User access token generated under <strong>Events Manager &gt; Data Sources &gt; Settings &gt; Conversions API &gt; Generate access token</strong>. Enables direct server-to-server tracking immune to ad-blockers and iOS restrictions.
                            </p>
                        </div>

                        <!-- Test Event Code -->
                        <div class="form-group">
                            <label class="form-label" for="meta_capi_test_event_code">
                                Meta Test Event Code <span style="font-size: 0.72rem; color: var(--gray-400); font-weight: normal;">(Optional for live debugging)</span>
                            </label>
                            <input class="form-control" type="text" id="meta_capi_test_event_code" name="meta_capi_test_event_code" value="<?php
echo htmlspecialchars($metaCapiTestEventCode); ?>" placeholder="e.g. TEST12345" style="font-family: monospace; max-width: 320px;">
                            <p class="form-hint">
                                Found under the <strong>Test Events</strong> tab in Meta Events Manager. When present, CAPI events appear instantly in your Meta real-time stream. <em>Clear this field once live testing is complete.</em>
                            </p>
                        </div>

                        <!-- Test Connection Diagnostics Button -->
                        <div style="margin-top: 1.5rem; margin-bottom: 2rem; padding: 1.25rem; background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm);">
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                                <div>
                                    <strong style="font-size: 0.85rem; color: var(--gray-900);">Validate Meta API Setup</strong>
                                    <p style="font-size: 0.75rem; color: var(--gray-500); margin-top: 0.15rem;">
                                        Sends a real-time test event to Meta Graph API to verify your Pixel ID and Access Token before launching live ads.
                                    </p>
                                </div>
                                <button type="button" class="btn btn-secondary" id="btnTestMetaConnection" onclick="runMetaTest()" style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.55rem 1.25rem; font-size: 0.82rem; font-weight: 600;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                                    Test Meta API Connection
                                </button>
                            </div>
                            <div id="testMetaResult" style="display: none; margin-top: 1rem; padding: 0.85rem 1rem; border-radius: 8px; font-size: 0.82rem; line-height: 1.5;"></div>
                        </div>

                        <!-- ═══════ STEP-BY-STEP INSTRUCTIONS GUIDE CARD ═══════ -->
                        <div style="background: var(--rx-white); border: 1px solid var(--gray-200); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 2rem;">
                            <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem;">
                                <div style="width: 28px; height: 28px; border-radius: 6px; background: var(--blue-50); color: var(--blue-500); display: flex; align-items: center; justify-content: center;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                </div>
                                <div>
                                    <h3 style="font-size: 0.92rem; font-weight: 700; color: var(--gray-900); margin: 0;">How to Get Your Meta Credentials (Step-by-Step)</h3>
                                    <p style="font-size: 0.75rem; color: var(--gray-500); margin-top: 0.1rem;">Follow these 4 simple steps in Meta Events Manager:</p>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                                <!-- Step 1 -->
                                <div style="display: flex; gap: 0.85rem; padding: 0.85rem; background: var(--gray-50); border-radius: var(--radius-sm); border: 1px solid var(--gray-200);">
                                    <div style="flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; background: var(--green-600); color: var(--rx-white); font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; justify-content: center;">1</div>
                                    <div style="font-size: 0.8rem; color: var(--gray-700); line-height: 1.5;">
                                        <strong style="color: var(--gray-900);">Open Meta Events Manager:</strong><br>
                                        Log in to your <a href="https://business.facebook.com/events_manager2" target="_blank" rel="noopener noreferrer" style="color: var(--green-600); font-weight: 600; text-decoration: underline;">Meta Events Manager</a>. Ensure your primary business portfolio is selected in the top-left account switcher.
                                    </div>
                                </div>

                                <!-- Step 2 -->
                                <div style="display: flex; gap: 0.85rem; padding: 0.85rem; background: var(--gray-50); border-radius: var(--radius-sm); border: 1px solid var(--gray-200);">
                                    <div style="flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; background: var(--green-600); color: var(--rx-white); font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; justify-content: center;">2</div>
                                    <div style="font-size: 0.8rem; color: var(--gray-700); line-height: 1.5;">
                                        <strong style="color: var(--gray-900);">Copy Your Pixel / Dataset ID:</strong><br>
                                        In the left sidebar, click <strong>Data Sources</strong>. Select your Web dataset (or click <em>Connect data sources &gt; Web</em> to create one). Look right beneath your dataset title or open the <strong>Settings</strong> tab to find your <strong>15–16 digit Dataset ID</strong> (e.g. <code>760468298876123</code>). Copy and paste it into the <strong>Meta Pixel ID</strong> field.
                                    </div>
                                </div>

                                <!-- Step 3 -->
                                <div style="display: flex; gap: 0.85rem; padding: 0.85rem; background: var(--gray-50); border-radius: var(--radius-sm); border: 1px solid var(--gray-200);">
                                    <div style="flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; background: var(--green-600); color: var(--rx-white); font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; justify-content: center;">3</div>
                                    <div style="font-size: 0.8rem; color: var(--gray-700); line-height: 1.5;">
                                        <strong style="color: var(--gray-900);">Generate Conversions API Access Token:</strong><br>
                                        On your Dataset screen, click the <strong>Settings</strong> tab. Scroll down to the <strong>Conversions API</strong> section. Under <em>Set up direct integration</em>, click <strong>Generate access token</strong> under the manual setup heading. Copy the generated permanent token (starts with <code>EAAB...</code>) and paste it into the <strong>Conversions API Access Token</strong> field above.
                                    </div>
                                </div>

                                <!-- Step 4 -->
                                <div style="display: flex; gap: 0.85rem; padding: 0.85rem; background: var(--gray-50); border-radius: var(--radius-sm); border: 1px solid var(--gray-200);">
                                    <div style="flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; background: var(--green-600); color: var(--rx-white); font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; justify-content: center;">4</div>
                                    <div style="font-size: 0.8rem; color: var(--gray-700); line-height: 1.5;">
                                        <strong style="color: var(--gray-900);">Test in Real-Time:</strong><br>
                                        In Events Manager, click the <strong>Test Events</strong> tab. Copy the test code under <em>Confirm your server events are set up correctly</em> (e.g. <code>TEST12345</code>), paste it into <strong>Meta Test Event Code</strong> above, and click <strong>Test Meta API Connection</strong>. You will see the event appear in your Meta live stream within seconds.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ═══════ PLATFORM TRACKING & SPEED POLICY ═══════ -->
                        <div style="background: var(--green-50); border: 1px solid var(--green-200); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green-700)" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                                <strong style="font-size: 0.85rem; color: var(--green-800);">Active Meta-Standard Events & Parameters (100% Meta Compliant)</strong>
                            </div>
                            <ul style="font-size: 0.78rem; color: var(--green-900); padding-left: 1.25rem; line-height: 1.6; margin: 0;">
                                <li><strong>Page views (<code>PageView</code>):</strong> Automatically recorded on public marketing pages, auth pages, and Billing pages. Synchronized unique <code>event_id</code> keys guarantee deduplication across Browser Pixel and Conversions API.</li>
                                <li><strong>Signups (<code>CompleteRegistration</code>):</strong> Whenever a user creates an account (standard signup or Google OAuth), a <code>CompleteRegistration</code> event is fired with parameter <code>content_name: 'SignUp'</code>, <code>status: true</code>, and SHA-256 hashed user identifiers. <em>Recognized natively in Meta Ads Manager for Sign-Up conversions.</em></li>
                                <li><strong>Billing Pages (<code>ViewContent</code>):</strong> Viewing the Billing pages in both the Business Panel (<code>business/billing</code>) triggers <code>ViewContent</code> with parameters <code>content_name</code> and <code>content_category: 'Subscription'</code>.</li>
                                <li><strong>Plan Upgrade &amp; Renewal Buttons (<code>InitiateCheckout</code>):</strong> Clicking any plan button on the Billing pages or landing on the plan checkout page fires <code>InitiateCheckout</code> with plan name, category, currency (<code>INR</code>), and value.</li>
                                <li><strong>Payment Submission (<code>AddPaymentInfo</code>):</strong> Submitting payment on the checkout page triggers <code>AddPaymentInfo</code> with plan details and amount.</li>
                                <li><strong>Support &amp; Assistance (<code>Contact</code>):</strong> Clicking WhatsApp billing support links triggers the Meta standard <code>Contact</code> event.</li>
                                <li><strong>Strict Speed Isolation:</strong> Customer review funnels (<code>/review</code>, <code>/funnel</code>, <code>/feedback</code>) and QR standee scans remain 100% free of tracking scripts to ensure lightning-fast customer reviews.</li>
                                <li><strong>Referral Exclusion:</strong> Inbound referral links (<code>?ref=...</code>) and referral program pages are completely excluded from ad tracking.</li>
                            </ul>
                        </div>
                    </div> <!-- End of tab-meta-pixel -->

                    <button id="save-platform" class="btn btn-primary btn-full" type="submit">Save Settings</button>
                </form>
                <form id="tab-database" class="tab-content" style="display:none" method="POST" action="index.php?route=admin/settings&amp;tab=database" autocomplete="off">
                    <?php
echo Csrf::inputField(); ?>
                    <input type="hidden" name="active_tab" value="database">
                    <div class="section-title">Database Control</div>
                    <p class="form-hint" style="margin-bottom:1rem">Active provider: <?php
echo ($config['db_provider'] === 'mysql') ? 'MySQL' : 'Firebase'; ?>. These settings configure MySQL only. Saving does not copy your data.</p>
                    <div class="form-group">
                        <label class="form-label" for="db_host">Database Host</label>
                        <input class="form-control" id="db_host" name="db_host" type="text" required value="<?php
echo htmlspecialchars($dbHost ?? $config['mysql']['host'], ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="form-hint">Include the port if needed, for example 127.0.0.1:3307.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="db_name">Database Name</label>
                        <input class="form-control" id="db_name" name="db_name" type="text" required value="<?php
echo htmlspecialchars($dbName ?? $config['mysql']['dbname'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="db_username">Database Username</label>
                        <input class="form-control" id="db_username" name="db_username" type="text" required value="<?php
echo htmlspecialchars($dbUsername ?? $config['mysql']['username'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="db_password">Database Password</label>
                        <input class="form-control" id="db_password" name="db_password" type="password" autocomplete="new-password">
                        <p class="form-hint">Leave blank to keep the saved password for the same host and username. Re-enter a new password after testing.</p>
                    </div>
                    <div style="display:flex; gap:0.75rem; flex-wrap:wrap">
                        <button class="btn btn-primary" type="submit" name="database_action" value="test">Test Connection</button>
                        <button class="btn btn-primary" type="submit" name="database_action" value="save">Save Connection</button>
                    </div>
                </form>
            </div>

        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            const activeTabInput = document.getElementById('active_tab');

            function switchTab(target) {
                document.getElementById('save-platform').style.display = target === 'database' ? 'none' : '';
                tabs.forEach(t => {
                    t.classList.remove('active');
                    t.style.color = 'var(--gray-500)';
                    t.style.borderBottomColor = 'transparent';
                    t.style.fontWeight = '600';
                });

                const activeBtn = document.querySelector(`.tab-btn[data-tab="${target}"]`);
                if (activeBtn) {
                    activeBtn.classList.add('active');
                    activeBtn.style.color = 'var(--green-600)';
                    activeBtn.style.borderBottomColor = 'var(--green-500)';
                    activeBtn.style.fontWeight = '700';
                }

                tabContents.forEach(content => {
                    if (content.id === `tab-${target}`) {
                        content.style.display = 'block';
                    } else {
                        content.style.display = 'none';
                    }
                });

                if (activeTabInput) {
                    activeTabInput.value = target;
                }
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const target = tab.getAttribute('data-tab');
                    switchTab(target);
                });
            });

            // Activate initial tab if preserved from POST or GET
            const initialTab = activeTabInput ? activeTabInput.value : 'general';
            if (initialTab && initialTab !== 'general') {
                switchTab(initialTab);
            }
        });

        function toggleMetaTokenVisibility() {
            const input = document.getElementById('meta_capi_access_token');
            const eyeOpen = document.getElementById('eyeIconOpen');
            const eyeClosed = document.getElementById('eyeIconClosed');
            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                if (eyeOpen) eyeOpen.style.display = 'none';
                if (eyeClosed) eyeClosed.style.display = 'inline';
            } else {
                input.type = 'password';
                if (eyeOpen) eyeOpen.style.display = 'inline';
                if (eyeClosed) eyeClosed.style.display = 'none';
            }
        }

        function runMetaTest() {
            const btn = document.getElementById('btnTestMetaConnection');
            const resultBox = document.getElementById('testMetaResult');
            const pixelId = document.getElementById('meta_pixel_id').value.trim();
            const token = document.getElementById('meta_capi_access_token').value.trim();
            const testCode = document.getElementById('meta_capi_test_event_code').value.trim();

            if (!pixelId) {
                alert('Please enter your Meta Pixel / Dataset ID before running the test.');
                document.getElementById('meta_pixel_id').focus();
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span style="display:inline-block;animation:spin 0.8s linear infinite;width:13px;height:13px;border:2px solid var(--rx-soft-blue);border-top-color:var(--rx-deep-blue);border-radius:50%;margin-right:4px;"></span> Testing Meta API...';
            resultBox.style.display = 'none';

            const formData = new FormData();
            formData.append('pixel_id', pixelId);
            formData.append('token', token);
            formData.append('test_code', testCode);

            fetch('index.php?route=api/meta/test-connection', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg> Test Meta API Connection';
                resultBox.style.display = 'block';

                var respMsg = (data && (data.message || data.error)) ? (data.message || data.error) : 'Unexpected response received from server.';
                if (data && data.success) {
                    resultBox.style.background = '#ECFDF5';
                    resultBox.style.border = '1px solid #A7F3D0';
                    resultBox.style.color = '#065F46';
                    resultBox.innerHTML = `<strong>✅ Connection Successful!</strong><br>${respMsg}`;
                } else {
                    resultBox.style.background = '#FEF2F2';
                    resultBox.style.border = '1px solid #FECACA';
                    resultBox.style.color = '#991B1B';
                    resultBox.innerHTML = `<strong>❌ Connection Failed:</strong><br>${respMsg}`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg> Test Meta API Connection';
                resultBox.style.display = 'block';
                resultBox.style.background = '#FEF2F2';
                resultBox.style.border = '1px solid #FECACA';
                resultBox.style.color = '#991B1B';
                resultBox.innerHTML = `<strong>❌ Error testing connection:</strong> ${err.message}`;
            });
        }
    </script>
</body>
</html>